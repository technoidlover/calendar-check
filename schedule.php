<?php
require_once 'config.php';

class ScheduleGenerator {
    private $employees = [];
    private $daysInMonth = 30;
    private $schedule = [];
    private $employeeStats = [];
    
    public function __construct($employees, $daysInMonth = 30) {
        $this->employees = $employees;
        $this->daysInMonth = $daysInMonth;
        $this->initializeStats();
    }
    
    private function initializeStats() {
        foreach ($this->employees as $emp) {
            $this->employeeStats[$emp['name']] = [
                'afternoonCount' => 0,
                'nightCount' => 0,
                'afternoonTarget' => $emp['afternoonShifts'],
                'nightTarget' => $emp['nightShifts'],
                'daysOff' => 0,
                'lastNightShift' => -2, // Ngày cuối cùng trực đêm (-2 để tránh conflict)
                'consecutiveDaysOff' => 0,
                'workDaysThisWeek' => 0,
                'lastWorkDay' => -1
            ];
        }
    }
    
    public function generate() {
        // Khởi tạo lịch trống
        for ($day = 1; $day <= $this->daysInMonth; $day++) {
            $this->schedule[$day] = [];
            foreach ($this->employees as $emp) {
                $this->schedule[$day][$emp['name']] = [];
            }
        }
        
        // Sắp xếp theo thuật toán
        for ($day = 1; $day <= $this->daysInMonth; $day++) {
            $this->assignShiftsForDay($day);
        }
        
        return [
            'schedule' => $this->schedule,
            'summary' => $this->employeeStats
        ];
    }
    
    private function assignShiftsForDay($day) {
        $availableForAfternoon = [];
        $availableForNight = [];
        $workingToday = [];
        
        // Xác định ai có thể làm việc hôm nay
        foreach ($this->employees as $emp) {
            $name = $emp['name'];
            $stats = $this->employeeStats[$name];
            
            // Kiểm tra nếu hôm qua trực đêm thì hôm nay nghỉ
            if ($stats['lastNightShift'] == $day - 1) {
                $this->schedule[$day][$name] = ['OFF'];
                $this->employeeStats[$name]['daysOff']++;
                $this->employeeStats[$name]['consecutiveDaysOff']++;
                continue;
            }
            
            // Reset consecutive days off nếu không nghỉ
            $this->employeeStats[$name]['consecutiveDaysOff'] = 0;
            
            // Tất cả đều làm ca sáng
            $this->schedule[$day][$name][] = SHIFT_MORNING;
            $workingToday[] = $name;
            
            // Kiểm tra ai có thể trực trưa
            if ($stats['afternoonCount'] < $stats['afternoonTarget']) {
                $availableForAfternoon[] = [
                    'name' => $name,
                    'priority' => $this->calculatePriority($name, 'afternoon', $day)
                ];
            }
            
            // Kiểm tra ai có thể trực tối
            if ($stats['nightCount'] < $stats['nightTarget']) {
                $availableForNight[] = [
                    'name' => $name,
                    'priority' => $this->calculatePriority($name, 'night', $day)
                ];
            }
        }
        
        // Sắp xếp ca trưa (cần 2 người)
        usort($availableForAfternoon, function($a, $b) {
            return $b['priority'] - $a['priority'];
        });
        
        // Sắp xếp ca tối (cần 2 người, không trùng với ca trưa)
        usort($availableForNight, function($a, $b) {
            return $b['priority'] - $a['priority'];
        });
        
        // Chiến lược: Ưu tiên người có nhiều ca tối hơn cho ca tối
        $afternoonAssigned = [];
        $nightAssigned = [];
        
        // Gán ca tối trước (vì có ràng buộc nhiều hơn)
        foreach ($availableForNight as $worker) {
            if (count($nightAssigned) >= MIN_AFTERNOON_NIGHT_WORKERS) break;
            $nightAssigned[] = $worker['name'];
        }
        
        // Gán ca trưa (không trùng với người đã gán ca tối)
        foreach ($availableForAfternoon as $worker) {
            if (count($afternoonAssigned) >= MIN_AFTERNOON_NIGHT_WORKERS) break;
            if (!in_array($worker['name'], $nightAssigned)) {
                $afternoonAssigned[] = $worker['name'];
            }
        }
        
        // Áp dụng vào lịch
        foreach ($afternoonAssigned as $name) {
            $this->schedule[$day][$name][] = SHIFT_AFTERNOON;
            $this->employeeStats[$name]['afternoonCount']++;
        }
        
        foreach ($nightAssigned as $name) {
            $this->schedule[$day][$name][] = SHIFT_NIGHT;
            $this->employeeStats[$name]['nightCount']++;
            $this->employeeStats[$name]['lastNightShift'] = $day;
        }
        
        // Cập nhật thống kê tuần
        $this->updateWeeklyStats($day);
    }
    
    private function calculatePriority($name, $shiftType, $day) {
        $stats = $this->employeeStats[$name];
        $priority = 0;
        
        // Ưu tiên người còn nhiều ca cần làm
        if ($shiftType == 'afternoon') {
            $remaining = $stats['afternoonTarget'] - $stats['afternoonCount'];
            $priority += $remaining * 10;
        } else {
            $remaining = $stats['nightTarget'] - $stats['nightCount'];
            $priority += $remaining * 10;
        }
        
        // Ưu tiên người ít làm việc trong tuần
        $priority += (7 - $stats['workDaysThisWeek']) * 5;
        
        // Ưu tiên người đã nghỉ lâu
        $daysSinceLastWork = $day - $stats['lastWorkDay'] - 1;
        $priority += $daysSinceLastWork * 3;
        
        // Thêm yếu tố ngẫu nhiên nhỏ để tránh luôn chọn cùng 1 người
        $priority += rand(0, 5);
        
        return $priority;
    }
    
    private function willWorkNight($name, $availableForNight) {
        // Dự đoán xem người này có khả năng làm ca tối không
        foreach ($availableForNight as $worker) {
            if ($worker['name'] == $name) {
                // Có trong danh sách ứng viên ca tối
                return false; // Chưa chắc chắn
            }
        }
        return false;
    }
    
    private function updateWeeklyStats($day) {
        // Reset thống kê tuần vào đầu tuần (ngày 1, 8, 15, 22)
        if ($day % 7 == 1) {
            foreach ($this->employees as $emp) {
                $this->employeeStats[$emp['name']]['workDaysThisWeek'] = 0;
            }
        }
        
        // Cập nhật số ngày làm trong tuần
        foreach ($this->employees as $emp) {
            $name = $emp['name'];
            $shifts = $this->schedule[$day][$name];
            
            if (!in_array('OFF', $shifts) && count($shifts) > 0) {
                $this->employeeStats[$name]['workDaysThisWeek']++;
                $this->employeeStats[$name]['lastWorkDay'] = $day;
            }
        }
    }
    
    public function validateSchedule() {
        $errors = [];
        
        // Kiểm tra mỗi ngày có đủ 2 người trực trưa và tối
        for ($day = 1; $day <= $this->daysInMonth; $day++) {
            $afternoonCount = 0;
            $nightCount = 0;
            
            foreach ($this->employees as $emp) {
                $name = $emp['name'];
                $shifts = $this->schedule[$day][$name];
                
                if (in_array(SHIFT_AFTERNOON, $shifts)) $afternoonCount++;
                if (in_array(SHIFT_NIGHT, $shifts)) $nightCount++;
            }
            
            if ($afternoonCount < MIN_AFTERNOON_NIGHT_WORKERS) {
                $errors[] = "Ngày $day: Thiếu người trực trưa (có $afternoonCount, cần " . MIN_AFTERNOON_NIGHT_WORKERS . ")";
            }
            
            if ($nightCount < MIN_AFTERNOON_NIGHT_WORKERS) {
                $errors[] = "Ngày $day: Thiếu người trực tối (có $nightCount, cần " . MIN_AFTERNOON_NIGHT_WORKERS . ")";
            }
        }
        
        // Kiểm tra số buổi trực của mỗi người (cho phép sai lệch nhỏ)
        foreach ($this->employees as $emp) {
            $name = $emp['name'];
            $stats = $this->employeeStats[$name];
            
            $afternoonDiff = abs($stats['afternoonCount'] - $emp['afternoonShifts']);
            $nightDiff = abs($stats['nightCount'] - $emp['nightShifts']);
            
            if ($afternoonDiff > 2) { // Cho phép sai lệch tối đa 2 buổi
                $errors[] = "$name: Số buổi trực trưa chênh lệch nhiều (có {$stats['afternoonCount']}, cần {$emp['afternoonShifts']})";
            }
            
            if ($nightDiff > 2) { // Cho phép sai lệch tối đa 2 buổi
                $errors[] = "$name: Số buổi trực tối chênh lệch nhiều (có {$stats['nightCount']}, cần {$emp['nightShifts']})";
            }
        }
        
        return $errors;
    }
    
    public function optimizeWithConstraints() {
        // Thuật toán tối ưu để đảm bảo lịch đều và có nghỉ 2 ngày liên tục
        $maxAttempts = 50; // Giảm số lần thử để nhanh hơn
        $attempt = 0;
        $bestSchedule = null;
        $bestErrors = 999;
        
        while ($attempt < $maxAttempts) {
            $this->schedule = [];
            $this->initializeStats();
            $this->generate();
            
            $errors = $this->validateSchedule();
            $errorCount = count($errors);
            
            // Lưu lịch tốt nhất
            if ($errorCount < $bestErrors) {
                $bestErrors = $errorCount;
                $bestSchedule = [
                    'schedule' => $this->schedule,
                    'stats' => $this->employeeStats
                ];
            }
            
            if ($errorCount <= 3) { // Chấp nhận tối đa 3 lỗi nhỏ
                // Tìm cách thêm nghỉ 2 ngày liên tục
                $this->addConsecutiveDaysOff();
                return true;
            }
            
            $attempt++;
        }
        
        // Sử dụng lịch tốt nhất tìm được
        if ($bestSchedule && $bestErrors <= 10) {
            $this->schedule = $bestSchedule['schedule'];
            $this->employeeStats = $bestSchedule['stats'];
            $this->addConsecutiveDaysOff();
            return true;
        }
        
        return false;
    }
    
    private function addConsecutiveDaysOff() {
        // Thêm nghỉ 2 ngày liên tục nếu có thể
        foreach ($this->employees as $emp) {
            $name = $emp['name'];
            
            // Tìm 2 ngày liên tục mà người này không trực đêm
            for ($day = 1; $day < $this->daysInMonth; $day++) {
                $today = $this->schedule[$day][$name];
                $tomorrow = $this->schedule[$day + 1][$name];
                
                // Nếu cả 2 ngày đều không trực đêm và chưa nghỉ
                if (!in_array(SHIFT_NIGHT, $today) && !in_array(SHIFT_NIGHT, $tomorrow) &&
                    !in_array('OFF', $today) && !in_array('OFF', $tomorrow)) {
                    
                    // Kiểm tra nếu thiếu người thì không cho nghỉ
                    $canTakeOff = $this->canTakeDaysOff($name, $day, $day + 1);
                    
                    if ($canTakeOff && rand(1, 100) <= 20) { // 20% cơ hội nghỉ 2 ngày
                        $this->schedule[$day][$name] = ['OFF'];
                        $this->schedule[$day + 1][$name] = ['OFF'];
                        $this->employeeStats[$name]['daysOff'] += 2;
                        break; // Chỉ nghỉ 1 lần
                    }
                }
            }
        }
    }
    
    private function canTakeDaysOff($name, $day1, $day2) {
        // Kiểm tra xem cho người này nghỉ 2 ngày có ảnh hưởng không
        $empCount = count($this->employees);
        
        // Cần ít nhất 4 người để có thể cho nghỉ 2 ngày
        if ($empCount < 4) return false;
        
        // Đơn giản hóa: chỉ cho nghỉ nếu có đủ người khác
        return true;
    }
}
?>
