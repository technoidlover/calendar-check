<?php
header('Content-Type: application/json; charset=utf-8');

require_once 'config.php';

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['employees']) || !isset($data['daysInMonth'])) {
    echo json_encode(['success' => false, 'error' => 'Dữ liệu không hợp lệ']);
    exit;
}

$employees = $data['employees'];
$daysInMonth = (int)$data['daysInMonth'];
$month = isset($data['month']) ? (int)$data['month'] : date('m');
$year = isset($data['year']) ? (int)$data['year'] : date('Y');
$lockedCells = isset($data['lockedCells']) ? $data['lockedCells'] : [];

// Validate
foreach ($employees as $emp) {
    if ($emp['total'] <= 0) {
        echo json_encode(['success' => false, 'error' => "{$emp['name']}: Total phải > 0"]);
        exit;
    }
    if ($emp['night'] > $emp['total']) {
        echo json_encode(['success' => false, 'error' => "{$emp['name']}: Night không được > Total"]);
        exit;
    }
    if ($emp['sat'] + $emp['sun'] > $emp['night']) {
        echo json_encode(['success' => false, 'error' => "{$emp['name']}: Sat+Sun không được > Night"]);
        exit;
    }
    if ($emp['sat'] + $emp['sun'] >= 4) {
        echo json_encode(['success' => false, 'error' => "{$emp['name']}: Sat+Sun phải < 4"]);
        exit;
    }
}

class ScheduleGeneratorV2 {
    private $employees, $daysInMonth, $month, $year, $lockedCells, $schedule, $employeeStats;
    
    public function __construct($employees, $daysInMonth, $month, $year, $lockedCells = []) {
        $this->employees = $employees;
        $this->daysInMonth = $daysInMonth;
        $this->month = $month;
        $this->year = $year;
        $this->lockedCells = $lockedCells;
        $this->schedule = [];
        $this->employeeStats = [];
        
        foreach ($employees as $empIdx => $emp) {
            $this->employeeWorkDays[$empIdx] = ['total' => 0, 'night' => 0, 'afternoon' => 0, 'sat' => 0, 'sun' => 0];
        }
    }
    
    public function generate() {
        $this->initializeSchedule();
        $this->countLockedDays();
        
        foreach ($this->employees as $empIdx => $emp) {
            $this->assignEmployeeShifts($empIdx, $emp);
        }
        
        // Đảm bảo mỗi ngày có đủ 2 người trực tối
        $this->ensureMinimumNightWorkers();
        
        // Đảm bảo mỗi ngày có ít nhất 1 người làm việc (nếu chưa có)
        $this->ensureDailyWorkers();
        
        return $this->schedule;
    }
    
    private function initializeSchedule() {
        foreach ($this->lockedCells as $cellId => $locked) {
            if ($locked) $this->schedule[$cellId] = true;
        }
    }
    
    private function countLockedDays() {
        foreach ($this->employees as $empIdx => $emp) {
            for ($day = 1; $day <= $this->daysInMonth; $day++) {
                $afternoonCell = "{$empIdx}_{$day}_Tr";
                $nightCell = "{$empIdx}_{$day}_T";
                
                $date = new DateTime("$this->year-$this->month-$day");
                $dayOfWeek = (int)$date->format('w');
                
                if (isset($this->schedule[$afternoonCell]) || isset($this->schedule[$nightCell])) {
                    $this->employeeWorkDays[$empIdx]['total']++;
                    
                    if (isset($this->schedule[$afternoonCell])) {
                        $this->employeeWorkDays[$empIdx]['afternoon']++;
                    }
                    
                    if (isset($this->schedule[$nightCell])) {
                        $this->employeeWorkDays[$empIdx]['night']++;
                        if ($dayOfWeek == 6) $this->employeeWorkDays[$empIdx]['sat']++;
                        if ($dayOfWeek == 0) $this->employeeWorkDays[$empIdx]['sun']++;
                    }
                }
            }
        }
    }
    
    private function assignEmployeeShifts($empIdx, $emp) {
        $targetNight = $emp['night'];
        $targetAfternoon = $emp['total'] - $targetNight;
        $targetSat = $emp['sat'];
        $targetSun = $emp['sun'];
        
        $currentStats = $this->employeeWorkDays[$empIdx];
        $nightNeeded = $targetNight - $currentStats['night'];
        $afternoonNeeded = $targetAfternoon - $currentStats['afternoon'];
        $satNeeded = $targetSat - $currentStats['sat'];
        $sunNeeded = $targetSun - $currentStats['sun'];
        
        $availableDays = $this->getAvailableDays($empIdx);
        
        // Sắp ca tối
        if ($nightNeeded > 0) {
            $nightDays = $this->selectDaysForNight($empIdx, $availableDays, $nightNeeded, $satNeeded, $sunNeeded);
            
            foreach ($nightDays as $day) {
                // KIỂM TRA: Không vượt quá Total
                if ($this->employeeWorkDays[$empIdx]['total'] >= $emp['total']) break;
                
                $date = new DateTime("$this->year-$this->month-$day");
                $dayOfWeek = (int)$date->format('w');
                $isWeekend = ($dayOfWeek == 6 || $dayOfWeek == 0);
                
                // KIỂM TRA: Không vượt giới hạn người/ngày
                if (!$this->canAddWorkerToDay($day, 'T', $isWeekend)) continue;
                
                // Ca tối
                $this->schedule["{$empIdx}_{$day}_T"] = true;
                $this->schedule["{$empIdx}_{$day}_S"] = true;
                
                // QUAN TRỌNG: Nếu là Thứ 7/CN, tự động thêm ca trưa (cùng người trực cả 2 ca)
                if ($isWeekend) {
                    $this->schedule["{$empIdx}_{$day}_Tr"] = true;
                    $this->employeeWorkDays[$empIdx]['afternoon']++;
                }
                
                $this->employeeWorkDays[$empIdx]['total']++;
                $this->employeeWorkDays[$empIdx]['night']++;
                
                if ($dayOfWeek == 6) $this->employeeWorkDays[$empIdx]['sat']++;
                if ($dayOfWeek == 0) $this->employeeWorkDays[$empIdx]['sun']++;
                
                if ($day < $this->daysInMonth) $this->markDayOff($empIdx, $day + 1);
                
                $availableDays = array_values(array_filter($availableDays, fn($d) => $d != $day && $d != $day + 1));
            }
        }
        
        // Sắp ca trưa
        if ($afternoonNeeded > 0) {
            $afternoonDays = $this->selectDaysForAfternoon($empIdx, $availableDays, $afternoonNeeded);
            
            foreach ($afternoonDays as $day) {
                // KIỂM TRA: Không vượt quá Total
                if ($this->employeeWorkDays[$empIdx]['total'] >= $emp['total']) break;
                
                $date = new DateTime("$this->year-$this->month-$day");
                $dayOfWeek = (int)$date->format('w');
                $isWeekend = ($dayOfWeek == 6 || $dayOfWeek == 0);
                
                // KIỂM TRA: Không vượt giới hạn người/ngày
                if (!$this->canAddWorkerToDay($day, 'Tr', $isWeekend)) continue;
                $this->schedule["{$empIdx}_{$day}_Tr"] = true;
                $this->schedule["{$empIdx}_{$day}_S"] = true;
                
                $this->employeeWorkDays[$empIdx]['total']++;
                $this->employeeWorkDays[$empIdx]['afternoon']++;
            }
        }
    }
    
    private function getAvailableDays($empIdx) {
        $available = [];
        
        for ($day = 1; $day <= $this->daysInMonth; $day++) {
            $hasLocked = false;
            foreach (['S', 'Tr', 'T'] as $shift) {
                if (isset($this->lockedCells["{$empIdx}_{$day}_{$shift}"]) && $this->lockedCells["{$empIdx}_{$day}_{$shift}"]) {
                    $hasLocked = true;
                    break;
                }
            }
            
            if ($hasLocked) continue;
            
            if (isset($this->schedule["{$empIdx}_{$day}_Tr"]) || isset($this->schedule["{$empIdx}_{$day}_T"])) continue;
            
            if ($day > 1 && isset($this->schedule["{$empIdx}_" . ($day-1) . "_T"])) continue;
            
            $available[] = $day;
        }
        
        return $available;
    }
    
    private function selectDaysForNight($empIdx, $availableDays, $needed, $satNeeded, $sunNeeded) {
        if ($needed <= 0 || empty($availableDays)) return [];
        
        $selected = [];
        $satCount = 0;
        $sunCount = 0;
        
        $satDays = [];
        $sunDays = [];
        $weekDays = [];
        
        foreach ($availableDays as $day) {
            if ($day >= $this->daysInMonth) continue;
            
            $date = new DateTime("$this->year-$this->month-$day");
            $dayOfWeek = (int)$date->format('w');
            
            if ($dayOfWeek == 6) $satDays[] = $day;
            else if ($dayOfWeek == 0) $sunDays[] = $day;
            else $weekDays[] = $day;
        }
        
        shuffle($satDays);
        foreach ($satDays as $day) {
            if ($satCount >= $satNeeded || count($selected) >= $needed) break;
            $selected[] = $day;
            $satCount++;
        }
        
        shuffle($sunDays);
        foreach ($sunDays as $day) {
            if ($sunCount >= $sunNeeded || count($selected) >= $needed) break;
            $selected[] = $day;
            $sunCount++;
        }
        
        shuffle($weekDays);
        foreach ($weekDays as $day) {
            if (count($selected) >= $needed) break;
            $selected[] = $day;
        }
        
        sort($selected);
        return $selected;
    }
    
    private function selectDaysForAfternoon($empIdx, $availableDays, $needed) {
        if ($needed <= 0 || empty($availableDays)) return [];
        
        shuffle($availableDays);
        $selected = array_slice($availableDays, 0, $needed);
        sort($selected);
        return $selected;
    }
    
    private function canAddWorkerToDay($day, $shift, $isWeekend) {
        // Kiểm tra xem có thể thêm người vào ngày này không
        $afternoonCount = 0;
        $nightCount = 0;
        
        foreach ($this->employees as $empIdx => $emp) {
            if (isset($this->schedule["{$empIdx}_{$day}_Tr"])) $afternoonCount++;
            if (isset($this->schedule["{$empIdx}_{$day}_T"])) $nightCount++;
        }
        
        if ($isWeekend) {
            // Cuối tuần: CHỈ 2 người (cùng trực cả trưa và tối)
            // Nếu đã có 2 người trực tối → KHÔNG thêm nữa
            return $nightCount < 2;
        } else {
            // Ngày thường: Tối đa 2 trưa + 2 tối
            if ($shift == 'Tr') {
                return $afternoonCount < 2;
            } else if ($shift == 'T') {
                return $nightCount < 2;
            }
        }
        
        return true;
    }
    
    private function markDayOff($empIdx, $day) {
        if ($day > $this->daysInMonth) return;
        
        foreach (['S', 'Tr', 'T'] as $shift) {
            $cellId = "{$empIdx}_{$day}_{$shift}";
            if (!isset($this->lockedCells[$cellId]) || !$this->lockedCells[$cellId]) {
                unset($this->schedule[$cellId]);
            }
        }
    }
    
    private function ensureMinimumNightWorkers() {
        for ($day = 1; $day <= $this->daysInMonth; $day++) {
            $nightWorkers = 0;
            
            foreach ($this->employees as $empIdx => $emp) {
                if (isset($this->schedule["{$empIdx}_{$day}_T"])) $nightWorkers++;
            }
            
            if ($nightWorkers < 2) {
                $this->addWorkersForNight($day, 2 - $nightWorkers);
            }
        }
    }
    
    private function addWorkersForNight($day, $needed) {
        $added = 0;
        
        // Chỉ thêm người nếu họ chưa đủ quota (tôn trọng Total)
        foreach ($this->employees as $empIdx => $emp) {
            if ($added >= $needed) break;
            
            $nightCell = "{$empIdx}_{$day}_T";
            $afternoonCell = "{$empIdx}_{$day}_Tr";
            
            if (isset($this->schedule[$nightCell])) continue;
            if (isset($this->lockedCells[$nightCell]) && $this->lockedCells[$nightCell]) continue;
            if (isset($this->schedule[$afternoonCell])) continue;
            
            if ($day > 1 && isset($this->schedule["{$empIdx}_" . ($day-1) . "_T"])) continue;
            
            // QUAN TRỌNG: Không vượt quá Total
            if ($this->employeeWorkDays[$empIdx]['total'] >= $emp['total']) continue;
            
            // QUAN TRỌNG: Không vượt quá Night
            if ($this->employeeWorkDays[$empIdx]['night'] >= $emp['night']) continue;
            
            $this->schedule[$nightCell] = true;
            $this->schedule["{$empIdx}_{$day}_S"] = true;
            $this->employeeWorkDays[$empIdx]['night']++;
            $this->employeeWorkDays[$empIdx]['total']++;
            
            $added++;
        }
    }
    
    private function ensureDailyWorkers() {
        // Đảm bảo mỗi ngày có đúng số người theo quy tắc
        for ($day = 1; $day <= $this->daysInMonth; $day++) {
            $date = new DateTime("$this->year-$this->month-$day");
            $dayOfWeek = (int)$date->format('w');
            $isWeekend = ($dayOfWeek == 6 || $dayOfWeek == 0);
            
            $afternoonWorkers = 0;
            $nightWorkers = 0;
            
            // Đếm số người làm việc
            foreach ($this->employees as $empIdx => $emp) {
                if (isset($this->schedule["{$empIdx}_{$day}_Tr"])) $afternoonWorkers++;
                if (isset($this->schedule["{$empIdx}_{$day}_T"])) $nightWorkers++;
            }
            
            if ($isWeekend) {
                // Thứ 7/CN: CHỈ 2 người, mỗi người trực CẢ TRƯA và TỐI
                if ($nightWorkers < 2) {
                    $this->addWorkersForWeekend($day, 2 - $nightWorkers);
                } else if ($nightWorkers > 2) {
                    // XÓA bớt nếu vượt quá 2 người
                    $this->removeExcessWeekendWorkers($day, $nightWorkers - 2);
                }
            } else {
                // Ngày thường: CHỈ 2 trưa + 2 tối (tối đa 4 người)
                if ($afternoonWorkers < 2) {
                    $this->addAfternoonWorkers($day, 2 - $afternoonWorkers);
                } else if ($afternoonWorkers > 2) {
                    $this->removeExcessAfternoonWorkers($day, $afternoonWorkers - 2);
                }
                
                if ($nightWorkers < 2) {
                    $this->addNightWorkers($day, 2 - $nightWorkers);
                } else if ($nightWorkers > 2) {
                    $this->removeExcessNightWorkers($day, $nightWorkers - 2);
                }
            }
        }
    }
    
    private function removeExcessWeekendWorkers($day, $excess) {
        // Xóa người thừa ở cuối tuần (giữ lại 2 người)
        $removed = 0;
        foreach ($this->employees as $empIdx => $emp) {
            if ($removed >= $excess) break;
            
            $nightCell = "{$empIdx}_{$day}_T";
            $afternoonCell = "{$empIdx}_{$day}_Tr";
            
            // Chỉ xóa nếu không bị khóa
            if (isset($this->schedule[$nightCell])) {
                if (!isset($this->lockedCells[$nightCell]) || !$this->lockedCells[$nightCell]) {
                    unset($this->schedule[$nightCell]);
                    unset($this->schedule[$afternoonCell]);
                    unset($this->schedule["{$empIdx}_{$day}_S"]);
                    
                    $this->employeeWorkDays[$empIdx]['night']--;
                    $this->employeeWorkDays[$empIdx]['afternoon']--;
                    $this->employeeWorkDays[$empIdx]['total']--;
                    $removed++;
                }
            }
        }
    }
    
    private function removeExcessAfternoonWorkers($day, $excess) {
        // Xóa người thừa ở ca trưa (giữ lại 2 người)
        $removed = 0;
        foreach ($this->employees as $empIdx => $emp) {
            if ($removed >= $excess) break;
            
            $afternoonCell = "{$empIdx}_{$day}_Tr";
            
            if (isset($this->schedule[$afternoonCell])) {
                if (!isset($this->lockedCells[$afternoonCell]) || !$this->lockedCells[$afternoonCell]) {
                    unset($this->schedule[$afternoonCell]);
                    unset($this->schedule["{$empIdx}_{$day}_S"]);
                    
                    $this->employeeWorkDays[$empIdx]['afternoon']--;
                    $this->employeeWorkDays[$empIdx]['total']--;
                    $removed++;
                }
            }
        }
    }
    
    private function removeExcessNightWorkers($day, $excess) {
        // Xóa người thừa ở ca tối (giữ lại 2 người)
        $removed = 0;
        foreach ($this->employees as $empIdx => $emp) {
            if ($removed >= $excess) break;
            
            $nightCell = "{$empIdx}_{$day}_T";
            
            if (isset($this->schedule[$nightCell])) {
                if (!isset($this->lockedCells[$nightCell]) || !$this->lockedCells[$nightCell]) {
                    unset($this->schedule[$nightCell]);
                    unset($this->schedule["{$empIdx}_{$day}_S"]);
                    
                    $this->employeeWorkDays[$empIdx]['night']--;
                    $this->employeeWorkDays[$empIdx]['total']--;
                    $removed++;
                }
            }
        }
    }
    
    private function addWorkersForWeekend($day, $needed) {
        // Thêm người cho cuối tuần (trực cả trưa và tối)
        // CHỈ thêm nếu chưa đủ 2 người
        $currentCount = 0;
        foreach ($this->employees as $empIdx => $emp) {
            if (isset($this->schedule["{$empIdx}_{$day}_T"])) $currentCount++;
        }
        
        if ($currentCount >= 2) return; // ĐÃ ĐỦ 2 NGƯỜI → DỪNG
        
        $added = 0;
        
        foreach ($this->employees as $empIdx => $emp) {
            if ($added >= $needed) break;
            if ($currentCount + $added >= 2) break; // GIỚI HẠN 2 NGƯỜI
            
            $nightCell = "{$empIdx}_{$day}_T";
            $afternoonCell = "{$empIdx}_{$day}_Tr";
            
            if (isset($this->schedule[$nightCell])) continue;
            if (isset($this->lockedCells[$nightCell]) && $this->lockedCells[$nightCell]) continue;
            
            if ($day > 1 && isset($this->schedule["{$empIdx}_" . ($day-1) . "_T"])) continue;
            
            // KIỂM TRA: Không vượt quá Total và Night
            if ($this->employeeWorkDays[$empIdx]['total'] >= $emp['total']) continue;
            if ($this->employeeWorkDays[$empIdx]['night'] >= $emp['night']) continue;
            
            // Thêm CẢ TRƯA và TỐI
            $this->schedule[$nightCell] = true;
            $this->schedule[$afternoonCell] = true;
            $this->schedule["{$empIdx}_{$day}_S"] = true;
            
            $this->employeeWorkDays[$empIdx]['night']++;
            $this->employeeWorkDays[$empIdx]['afternoon']++;
            $this->employeeWorkDays[$empIdx]['total']++;
            
            $added++;
        }
    }
    
    private function addAfternoonWorkers($day, $needed) {
        // Thêm người cho ca trưa (ngày thường, không trùng ca tối)
        // CHỈ thêm nếu chưa đủ 2 người
        $currentCount = 0;
        foreach ($this->employees as $empIdx => $emp) {
            if (isset($this->schedule["{$empIdx}_{$day}_Tr"])) $currentCount++;
        }
        
        if ($currentCount >= 2) return; // ĐÃ ĐỦ 2 NGƯỜI → DỪNG
        
        $added = 0;
        
        foreach ($this->employees as $empIdx => $emp) {
            if ($added >= $needed) break;
            if ($currentCount + $added >= 2) break; // GIỚI HẠN 2 NGƯỜI
            
            $afternoonCell = "{$empIdx}_{$day}_Tr";
            $nightCell = "{$empIdx}_{$day}_T";
            
            if (isset($this->schedule[$afternoonCell])) continue;
            if (isset($this->schedule[$nightCell])) continue; // Không trùng với ca tối
            if (isset($this->lockedCells[$afternoonCell]) && $this->lockedCells[$afternoonCell]) continue;
            
            if ($day > 1 && isset($this->schedule["{$empIdx}_" . ($day-1) . "_T"])) continue;
            
            // KIỂM TRA: Không vượt quá Total
            if ($this->employeeWorkDays[$empIdx]['total'] >= $emp['total']) continue;
            
            $afternoonTarget = $emp['total'] - $emp['night'];
            if ($this->employeeWorkDays[$empIdx]['afternoon'] >= $afternoonTarget) continue;
            
            $this->schedule[$afternoonCell] = true;
            $this->schedule["{$empIdx}_{$day}_S"] = true;
            $this->employeeWorkDays[$empIdx]['afternoon']++;
            $this->employeeWorkDays[$empIdx]['total']++;
            
            $added++;
        }
    }
    
    private function addNightWorkers($day, $needed) {
        // Thêm người cho ca tối (ngày thường, không trùng ca trưa)
        // CHỈ thêm nếu chưa đủ 2 người
        $currentCount = 0;
        foreach ($this->employees as $empIdx => $emp) {
            if (isset($this->schedule["{$empIdx}_{$day}_T"])) $currentCount++;
        }
        
        if ($currentCount >= 2) return; // ĐÃ ĐỦ 2 NGƯỜI → DỪNG
        
        $added = 0;
        
        foreach ($this->employees as $empIdx => $emp) {
            if ($added >= $needed) break;
            if ($currentCount + $added >= 2) break; // GIỚI HẠN 2 NGƯỜI
            
            $nightCell = "{$empIdx}_{$day}_T";
            $afternoonCell = "{$empIdx}_{$day}_Tr";
            
            if (isset($this->schedule[$nightCell])) continue;
            if (isset($this->schedule[$afternoonCell])) continue; // Không trùng với ca trưa
            if (isset($this->lockedCells[$nightCell]) && $this->lockedCells[$nightCell]) continue;
            
            if ($day > 1 && isset($this->schedule["{$empIdx}_" . ($day-1) . "_T"])) continue;
            
            // KIỂM TRA: Không vượt quá Total và Night
            if ($this->employeeWorkDays[$empIdx]['total'] >= $emp['total']) continue;
            if ($this->employeeWorkDays[$empIdx]['night'] >= $emp['night']) continue;
            
            $this->schedule[$nightCell] = true;
            $this->schedule["{$empIdx}_{$day}_S"] = true;
            $this->employeeWorkDays[$empIdx]['night']++;
            $this->employeeWorkDays[$empIdx]['total']++;
            
            $added++;
        }
    }
    
    private function addWorkersForDay($day, $needed) {
        $added = 0;
        
        // Ưu tiên thêm vào ca trưa (ít ảnh hưởng hơn)
        foreach ($this->employees as $empIdx => $emp) {
            if ($added >= $needed) break;
            
            $nightCell = "{$empIdx}_{$day}_T";
            $afternoonCell = "{$empIdx}_{$day}_Tr";
            
            if (isset($this->schedule[$nightCell]) || isset($this->schedule[$afternoonCell])) continue;
            if (isset($this->lockedCells[$nightCell]) && $this->lockedCells[$nightCell]) continue;
            if (isset($this->lockedCells[$afternoonCell]) && $this->lockedCells[$afternoonCell]) continue;
            
            // Kiểm tra hôm qua có trực đêm không
            if ($day > 1 && isset($this->schedule["{$empIdx}_" . ($day-1) . "_T"])) continue;
            
            // QUAN TRỌNG: Không vượt quá Total
            if ($this->employeeWorkDays[$empIdx]['total'] >= $emp['total']) continue;
            
            // QUAN TRỌNG: Không vượt quá Afternoon quota
            $afternoonTarget = $emp['total'] - $emp['night'];
            if ($this->employeeWorkDays[$empIdx]['afternoon'] >= $afternoonTarget) continue;
            
            // Thêm vào ca trưa
            $this->schedule[$afternoonCell] = true;
            $this->schedule["{$empIdx}_{$day}_S"] = true;
            $this->employeeWorkDays[$empIdx]['afternoon']++;
            $this->employeeWorkDays[$empIdx]['total']++;
            $added++;
        }
    }
}

try {
    $generator = new ScheduleGeneratorV2($employees, $daysInMonth, $month, $year, $lockedCells);
    $schedule = $generator->generate();
    
    echo json_encode(['success' => true, 'schedule' => $schedule]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
