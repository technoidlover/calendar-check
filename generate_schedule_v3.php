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
        echo json_encode(['success' => false, 'error' => "{$emp['name']}: Sat+Sun phải <= Night"]);
        exit;
    }
    if ($emp['sat'] + $emp['sun'] > 5) {
        echo json_encode(['success' => false, 'error' => "{$emp['name']}: Sat+Sun phải <= 5"]);
        exit;
    }
}

class ScheduleGenerator {
    private $employees, $daysInMonth, $month, $year, $lockedCells, $schedule, $stats;
    
    public function __construct($employees, $daysInMonth, $month, $year, $lockedCells = []) {
        $this->employees = $employees;
        $this->daysInMonth = $daysInMonth;
        $this->month = $month;
        $this->year = $year;
        $this->lockedCells = $lockedCells;
        $this->schedule = [];
        $this->stats = [];
        
        foreach ($employees as $idx => $emp) {
            $this->stats[$idx] = [
                'total' => 0,
                'afternoon' => 0,
                'night' => 0,
                'sat' => 0,
                'sun' => 0
            ];
        }
    }
    
    private function isWeekend($day) {
        $date = new DateTime("$this->year-$this->month-$day");
        $dayOfWeek = (int)$date->format('w');
        return ($dayOfWeek == 6 || $dayOfWeek == 0);
    }
    
    private function getDayOfWeek($day) {
        $date = new DateTime("$this->year-$this->month-$day");
        return (int)$date->format('w');
    }
    
    private function hasWorkOn($empIdx, $day) {
        foreach (['S', 'Tr', 'T'] as $shift) {
            if (isset($this->schedule["{$empIdx}_{$day}_{$shift}"])) {
                return true;
            }
        }
        return false;
    }
    
    private function getConsecutiveDaysOff($empIdx, $day) {
        $count = 0;
        for ($d = $day - 1; $d >= 1; $d--) {
            if ($this->hasWorkOn($empIdx, $d)) break;
            $count++;
        }
        return $count;
    }
    
    private function canWorkOn($empIdx, $day, $shift) {
        $emp = $this->employees[$empIdx];
        $dayOfWeek = $this->getDayOfWeek($day);
        $isWeekend = ($dayOfWeek == 6 || $dayOfWeek == 0);
        
        $nightRemaining = $emp['night'] - $this->stats[$empIdx]['night'];
        $satRemaining = $emp['sat'] - $this->stats[$empIdx]['sat'];
        $sunRemaining = $emp['sun'] - $this->stats[$empIdx]['sun'];
        
        
        // Kiểm tra locked
        $cellId = "{$empIdx}_{$day}_{$shift}";
        if (isset($this->lockedCells[$cellId]) && $this->lockedCells[$cellId]) {
            return isset($this->schedule[$cellId]);
        }
        
        // Kiểm tra Total
        if ($this->stats[$empIdx]['total'] >= $emp['total']) {
            return false;
        }
        
        // Kiểm tra Night quota
        if ($shift == 'T' && $this->stats[$empIdx]['night'] >= $emp['night']) {
            return false;
        }
        
        if ($shift == 'T') {
            if ($dayOfWeek == 6 && $satRemaining <= 0) return false;
            if ($dayOfWeek == 0 && $sunRemaining <= 0) return false;
            
            if (!$isWeekend) {
                $requiredWeekendNights = max(0, $satRemaining) + max(0, $sunRemaining);
                if ($nightRemaining <= $requiredWeekendNights) {
                    return false; // Giữ lại quota cho cuối tuần
                }
            }
        }
        
        // Kiểm tra ngày nghỉ sau ca đêm
        if ($day > 1) {
            $prevNight = "{$empIdx}_" . ($day - 1) . "_T";
            if (isset($this->schedule[$prevNight])) {
                // Hôm trước trực đêm → hôm nay PHẢI nghỉ (trừ khi đã nghỉ 3 ngày)
                $daysOff = $this->getConsecutiveDaysOff($empIdx, $day);
                if ($daysOff < 3) {
                    return false;
                }
            }
        }
        
        // Kiểm tra không trùng ca
        if ($shift == 'Tr') {
            if (isset($this->schedule["{$empIdx}_{$day}_T"])) return false;
        }
        if ($shift == 'T') {
            if (isset($this->schedule["{$empIdx}_{$day}_Tr"])) return false;
            if ($isWeekend && $nightRemaining <= 0) return false;
        }
        
        return true;
    }
    
    private function assignShift($empIdx, $day, $shift) {
        $emp = $this->employees[$empIdx];
        
        // KIỂM TRA NGHIÊM NGẶT: Không vượt Total
        if ($this->stats[$empIdx]['total'] >= $emp['total']) {
            return false; // Không gán nếu đã đủ
        }
        
        // KIỂM TRA: Không vượt Night quota
        if ($shift == 'T' && $this->stats[$empIdx]['night'] >= $emp['night']) {
            return false;
        }
        
        $dayOfWeek = $this->getDayOfWeek($day);
        
        $this->schedule["{$empIdx}_{$day}_S"] = true;
        $this->schedule["{$empIdx}_{$day}_{$shift}"] = true;
        
        $this->stats[$empIdx]['total']++;
        
        if ($shift == 'Tr') {
            $this->stats[$empIdx]['afternoon']++;
        } else if ($shift == 'T') {
            $this->stats[$empIdx]['night']++;
            if ($dayOfWeek == 6) $this->stats[$empIdx]['sat']++;
            if ($dayOfWeek == 0) $this->stats[$empIdx]['sun']++;
        }
        
        return true;
    }
    
    private function getDailyCount($day) {
        $afternoon = 0;
        $night = 0;
        
        foreach ($this->employees as $empIdx => $emp) {
            if (isset($this->schedule["{$empIdx}_{$day}_Tr"])) $afternoon++;
            if (isset($this->schedule["{$empIdx}_{$day}_T"])) $night++;
        }
        
        return ['afternoon' => $afternoon, 'night' => $night];
    }
    
    private function processLockedCells() {
        foreach ($this->lockedCells as $cellId => $locked) {
            if (!$locked) continue;
            
            $parts = explode('_', $cellId);
            if (count($parts) != 3) continue;
            
            list($empIdx, $day, $shift) = $parts;
            $empIdx = (int)$empIdx;
            $day = (int)$day;
            
            if (!isset($this->employees[$empIdx])) continue;
            if ($shift == 'S') continue;
            
            if (!isset($this->schedule[$cellId])) {
                $this->assignShift($empIdx, $day, $shift);
            }
        }
    }
    
    private function fillDay($day) {
        $isWeekend = $this->isWeekend($day);
        
        // Xử lý người BẮT BUỘC làm (nghỉ 3 ngày)
        foreach ($this->employees as $empIdx => $emp) {
            if ($this->hasWorkOn($empIdx, $day)) continue;
            
            $daysOff = $this->getConsecutiveDaysOff($empIdx, $day);
            if ($daysOff >= 3) {
                $remaining = $emp['total'] - $this->stats[$empIdx]['total'];
                if ($remaining > 0) {
                    $nightRemaining = $emp['night'] - $this->stats[$empIdx]['night'];
                    
                    if ($nightRemaining > 0 && $this->canWorkOn($empIdx, $day, 'T')) {
                        if ($isWeekend) {
                            $count = $this->getDailyCount($day);
                            if ($count['night'] < 2) {
                                if ($this->assignShift($empIdx, $day, 'Tr')) {
                                    $this->stats[$empIdx]['afternoon']--;
                                    if (!$this->assignShift($empIdx, $day, 'T')) {
                                        // Rollback if night shift fails
                                        unset($this->schedule["{$empIdx}_{$day}_Tr"]);
                                        unset($this->schedule["{$empIdx}_{$day}_S"]);
                                        $this->stats[$empIdx]['total']--;
                                    }
                                }
                            }
                        } else {
                            $this->assignShift($empIdx, $day, 'T');
                        }
                    } else if ($this->canWorkOn($empIdx, $day, 'Tr') && !$isWeekend) {
                        $this->assignShift($empIdx, $day, 'Tr');
                    }
                }
            }
        }
        
        if ($isWeekend) {
            $this->fillWeekend($day);
        } else {
            $this->fillWeekday($day);
        }
    }
    
    private function fillWeekend($day) {
        $count = $this->getDailyCount($day);
        if ($count['night'] >= 2) return;
        
        $needed = 2 - $count['night'];
        $dayOfWeek = $this->getDayOfWeek($day);
        
        // Tìm người có quota sat/sun VÀ night > 0
        $candidates = [];
        foreach ($this->employees as $empIdx => $emp) {
            if ($this->hasWorkOn($empIdx, $day)) continue;
            
            // BỎ QUA người có Night=0 (không thể trực cuối tuần)
            if ($emp['night'] == 0) continue;
            
            $remaining = $emp['total'] - $this->stats[$empIdx]['total'];
            $nightRemaining = $emp['night'] - $this->stats[$empIdx]['night'];
            
            if ($remaining <= 0 || $nightRemaining <= 0) continue;
            if (!$this->canWorkOn($empIdx, $day, 'T')) continue;
            if (!$this->canWorkOn($empIdx, $day, 'Tr')) continue;
            
            $satSunRemaining = 0;
            if ($dayOfWeek == 6) {
                $satSunRemaining = $emp['sat'] - $this->stats[$empIdx]['sat'];
            } else if ($dayOfWeek == 0) {
                $satSunRemaining = $emp['sun'] - $this->stats[$empIdx]['sun'];
            }
            
            $priority = $satSunRemaining > 0 ? 1 : 0;
            $candidates[] = ['empIdx' => $empIdx, 'priority' => $priority, 'remaining' => $remaining];
        }
        
        usort($candidates, function($a, $b) {
            if ($a['priority'] != $b['priority']) return $b['priority'] - $a['priority'];
            return $b['remaining'] - $a['remaining'];
        });
        
        $added = 0;
        foreach ($candidates as $candidate) {
            if ($added >= $needed) break;
            
            $empIdx = $candidate['empIdx'];
            
            // Gán CẢ TRƯA và TỐI - Kiểm tra kết quả
            if ($this->assignShift($empIdx, $day, 'Tr')) {
                $this->stats[$empIdx]['afternoon']--;
                if ($this->assignShift($empIdx, $day, 'T')) {
                    $added++;
                } else {
                    // Rollback nếu không gán được ca tối
                    unset($this->schedule["{$empIdx}_{$day}_Tr"]);
                    unset($this->schedule["{$empIdx}_{$day}_S"]);
                    $this->stats[$empIdx]['total']--;
                }
            }
        }
    }
    
    private function fillWeekday($day) {
        $count = $this->getDailyCount($day);
        
        // Ca trưa - Ưu tiên người CÒN QUOTA TRƯA
        if ($count['afternoon'] < 2) {
            $needed = 2 - $count['afternoon'];
            $candidates = [];
            
            foreach ($this->employees as $empIdx => $emp) {
                if ($this->hasWorkOn($empIdx, $day)) continue;
                
                $remaining = $emp['total'] - $this->stats[$empIdx]['total'];
                if ($remaining <= 0) continue;
                if (!$this->canWorkOn($empIdx, $day, 'Tr')) continue;
                
                // Tính số ca trưa còn lại (Total - Night - đã làm)
                $afternoonRemaining = $emp['total'] - $emp['night'] - $this->stats[$empIdx]['afternoon'];
                
                $candidates[] = [
                    'empIdx' => $empIdx,
                    'remaining' => $remaining,
                    'afternoonRemaining' => $afternoonRemaining,
                    'nightQuota' => $emp['night']
                ];
            }
            
            // Ưu tiên: Người có Night=0 (CHỈ làm trưa) → Người còn nhiều ca trưa
            usort($candidates, function($a, $b) {
                // Người có Night=0 ưu tiên cao nhất
                if ($a['nightQuota'] == 0 && $b['nightQuota'] > 0) return -1;
                if ($a['nightQuota'] > 0 && $b['nightQuota'] == 0) return 1;
                
                // Người còn nhiều ca trưa hơn
                if ($a['afternoonRemaining'] != $b['afternoonRemaining']) {
                    return $b['afternoonRemaining'] - $a['afternoonRemaining'];
                }
                
                return $b['remaining'] - $a['remaining'];
            });
            
            $added = 0;
            foreach ($candidates as $candidate) {
                if ($added >= $needed) break;
                if ($this->assignShift($candidate['empIdx'], $day, 'Tr')) {
                    $added++;
                }
            }
        }
        
        // Ca đêm - CHỈ người CÓ QUOTA NIGHT
        $count = $this->getDailyCount($day);
        if ($count['night'] < 2) {
            $needed = 2 - $count['night'];
            $candidates = [];
            
            foreach ($this->employees as $empIdx => $emp) {
                if ($this->hasWorkOn($empIdx, $day)) continue;
                
                $remaining = $emp['total'] - $this->stats[$empIdx]['total'];
                $nightRemaining = $emp['night'] - $this->stats[$empIdx]['night'];
                
                // BỎ QUA người có Night=0
                if ($emp['night'] == 0) continue;
                
                if ($remaining <= 0 || $nightRemaining <= 0) continue;
                if (!$this->canWorkOn($empIdx, $day, 'T')) continue;
                
                $candidates[] = ['empIdx' => $empIdx, 'remaining' => $remaining, 'nightRemaining' => $nightRemaining];
            }
            
            usort($candidates, function($a, $b) {
                if ($a['nightRemaining'] != $b['nightRemaining']) {
                    return $b['nightRemaining'] - $a['nightRemaining'];
                }
                return $b['remaining'] - $a['remaining'];
            });
            
            $added = 0;
            foreach ($candidates as $candidate) {
                if ($added >= $needed) break;
                if ($this->assignShift($candidate['empIdx'], $day, 'T')) {
                    $added++;
                }
            }
        }
    }
    
    private function fillRemaining() {
        $maxAttempts = 200;
        $attempt = 0;
        
        while ($attempt < $maxAttempts) {
            $attempt++;
            $progress = false;
            
            foreach ($this->employees as $empIdx => $emp) {
                $remaining = $emp['total'] - $this->stats[$empIdx]['total'];
                if ($remaining <= 0) continue;
                
                $nightRemaining = $emp['night'] - $this->stats[$empIdx]['night'];
                
                for ($day = 1; $day <= $this->daysInMonth; $day++) {
                    if ($this->stats[$empIdx]['total'] >= $emp['total']) break;
                    if ($this->hasWorkOn($empIdx, $day)) continue;
                    
                    $isWeekend = $this->isWeekend($day);
                    $count = $this->getDailyCount($day);
                    
                    // Ưu tiên ca đêm nếu còn quota VÀ emp có night > 0
                    if ($nightRemaining > 0 && $emp['night'] > 0 && $this->canWorkOn($empIdx, $day, 'T')) {
                        if ($isWeekend && $count['night'] < 2) {
                            $this->assignShift($empIdx, $day, 'Tr');
                            $this->stats[$empIdx]['afternoon']--;
                            $this->assignShift($empIdx, $day, 'T');
                            $nightRemaining--;
                            $progress = true;
                            break;
                        } else if (!$isWeekend && $count['night'] < 6) {
                            $this->assignShift($empIdx, $day, 'T');
                            $nightRemaining--;
                            $progress = true;
                            break;
                        }
                    } 
                    // Nếu không có night quota HOẶC đã đủ night, xếp ca trưa
                    else if ($this->canWorkOn($empIdx, $day, 'Tr') && !$isWeekend) {
                        if ($count['afternoon'] < 6) {
                            $this->assignShift($empIdx, $day, 'Tr');
                            $progress = true;
                            break;
                        }
                    }
                }
            }
            
            if (!$progress) break;
        }
    }
    
    public function generate() {
        try {
            $this->processLockedCells();

            // === THUẬT TOÁN CHIẾN LƯỢC 3 BƯỚC ===

            // Bước 1: Ưu tiên xếp tất cả các ca cuối tuần
            $this->assignWeekendShifts();

            // Bước 2: Lấp đầy ca đêm ngày thường
            $this->assignWeekdayNightShifts();

            // Bước 3: Dùng ca trưa để lấp đầy Total quota
            $this->assignWeekdayAfternoonShifts();

            // Bước 4: Kiểm tra và báo lỗi chi tiết
            $errors = [];
            
            foreach ($this->employees as $empIdx => $emp) {
                $actual = $this->stats[$empIdx]['total'];
                $expected = $emp['total'];
                
                if ($actual != $expected) {
                    $errors[] = "{$emp['name']}: Yêu cầu {$expected} ngày, thực tế {$actual} ngày";
                }
            }
            
            // Kiểm tra cuối tuần
            for ($day = 1; $day <= $this->daysInMonth; $day++) {
                if ($this->isWeekend($day)) {
                    $count = $this->getDailyCount($day);
                    if ($count['night'] != 2) {
                        $errors[] = "Ngày {$day} (cuối tuần): Phải có đúng 2 người, hiện có {$count['night']}";
                    }
                }
            }
            
            if (!empty($errors)) {
                // Tạo thông báo chi tiết
                $errorMessage = "❌ KHÔNG THỂ TẠO LỊCH - Các vấn đề:\n\n";
                foreach ($errors as $idx => $err) {
                    $errorMessage .= ($idx + 1) . ". " . $err . "\n";
                }
                
                // Thêm thống kê chi tiết
                $errorMessage .= "\n=== THỐNG KÊ CHI TIẾT ===\n";
                foreach ($this->employees as $empIdx => $emp) {
                    $stats = $this->stats[$empIdx];
                    $errorMessage .= "\n{$emp['name']}:\n";
                    $errorMessage .= "  - Total: {$stats['total']}/{$emp['total']}";
                    if ($stats['total'] != $emp['total']) {
                        $errorMessage .= " ❌ THIẾU " . ($emp['total'] - $stats['total']) . " NGÀY";
                    }
                    $errorMessage .= "\n  - Night: {$stats['night']}/{$emp['night']}\n";
                    $errorMessage .= "  - Afternoon: {$stats['afternoon']}\n";
                    $errorMessage .= "  - Sat: {$stats['sat']}/{$emp['sat']}\n";
                    $errorMessage .= "  - Sun: {$stats['sun']}/{$emp['sun']}\n";
                }
                
                // Kiểm tra xung đột
                $errorMessage .= "\n=== PHÂN TÍCH XUNG ĐỘT ===\n";
                
                // Đếm ngày nghỉ liên tục
                foreach ($this->employees as $empIdx => $emp) {
                    $maxConsecutiveOff = 0;
                    $currentOff = 0;
                    
                    for ($day = 1; $day <= $this->daysInMonth; $day++) {
                        if ($this->hasWorkOn($empIdx, $day)) {
                            $maxConsecutiveOff = max($maxConsecutiveOff, $currentOff);
                            $currentOff = 0;
                        } else {
                            $currentOff++;
                        }
                    }
                    $maxConsecutiveOff = max($maxConsecutiveOff, $currentOff);
                    
                    if ($maxConsecutiveOff > 3) {
                        $errorMessage .= "- {$emp['name']}: Nghỉ liên tục {$maxConsecutiveOff} ngày (> 3 ngày) ⚠️\n";
                    }
                }
                
                // Kiểm tra số ngày có thể làm việc
                $errorMessage .= "\n=== KHẢ NĂNG LÀM VIỆC ===\n";
                foreach ($this->employees as $empIdx => $emp) {
                    $availableDays = 0;
                    $blockedByNight = 0;
                    
                    for ($day = 1; $day <= $this->daysInMonth; $day++) {
                        if ($this->hasWorkOn($empIdx, $day)) continue;
                        
                        // Kiểm tra ngày nghỉ sau ca đêm
                        if ($day > 1) {
                            $prevNight = "{$empIdx}_" . ($day - 1) . "_T";
                            if (isset($this->schedule[$prevNight])) {
                                $blockedByNight++;
                                continue;
                            }
                        }
                        
                        $availableDays++;
                    }
                    
                    $workDays = $this->stats[$empIdx]['total'];
                    $totalPossible = $workDays + $availableDays;
                    
                    $errorMessage .= "- {$emp['name']}:\n";
                    $errorMessage .= "  + Đã làm: {$workDays} ngày\n";
                    $errorMessage .= "  + Còn có thể làm: {$availableDays} ngày\n";
                    $errorMessage .= "  + Bị chặn (sau ca đêm): {$blockedByNight} ngày\n";
                    $errorMessage .= "  + Tổng tối đa: {$totalPossible} ngày\n";
                    $errorMessage .= "  + Yêu cầu: {$emp['total']} ngày ";
                    
                    if ($totalPossible < $emp['total']) {
                        $errorMessage .= "❌ KHÔNG ĐỦ NGÀY!\n";
                    } else {
                        $errorMessage .= "✓\n";
                    }
                }
                
                return [
                    'success' => false,
                    'error' => $errorMessage,
                    'details' => $errors,
                    'stats' => $this->stats
                ];
            }
            
            return [
                'success' => true,
                'schedule' => $this->schedule,
                'stats' => $this->stats
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function assignWeekendShifts() {
        for ($day = 1; $day <= $this->daysInMonth; $day++) {
            if (!$this->isWeekend($day)) continue;

            $count = $this->getDailyCount($day);
            $needed = 2 - $count['night'];
            if ($needed <= 0) continue;

            $candidates = [];
            foreach ($this->employees as $empIdx => $emp) {
                if ($emp['night'] > 0 && $this->canWorkOn($empIdx, $day, 'T')) {
                    $candidates[] = ['empIdx' => $empIdx];
                }
            }

            // Sắp xếp ưu tiên (sẽ phức tạp hơn sau)
            // usort(...);

            $added = 0;
            foreach ($candidates as $candidate) {
                if ($added >= $needed) break;
                $empIdx = $candidate['empIdx'];

                if ($this->canWorkOn($empIdx, $day, 'Tr')) {
                    if ($this->assignShift($empIdx, $day, 'Tr')) {
                        $this->stats[$empIdx]['afternoon']--; // Trừ lại vì sẽ cộng khi gán T
                        if ($this->assignShift($empIdx, $day, 'T')) {
                            $added++;
                        } else {
                            // Rollback
                            unset($this->schedule["{$empIdx}_{$day}_Tr"], $this->schedule["{$empIdx}_{$day}_S"]);
                            $this->stats[$empIdx]['total']--;
                            $this->stats[$empIdx]['afternoon']++;
                        }
                    }
                }
            }
        }
    }

    private function assignWeekdayNightShifts() {
        for ($day = 1; $day <= $this->daysInMonth; $day++) {
            if ($this->isWeekend($day)) continue;

            $count = $this->getDailyCount($day);
            $needed = 2 - $count['night'];
            if ($needed <= 0) continue;

            $candidates = [];
            foreach ($this->employees as $empIdx => $emp) {
                if ($emp['night'] > 0 && $this->canWorkOn($empIdx, $day, 'T')) {
                    $candidates[] = [
                        'empIdx' => $empIdx,
                        'nightRemaining' => $emp['night'] - $this->stats[$empIdx]['night']
                    ];
                }
            }

            usort($candidates, function($a, $b) {
                return $b['nightRemaining'] - $a['nightRemaining'];
            });

            $added = 0;
            foreach ($candidates as $candidate) {
                if ($added >= $needed) break;
                if ($this->assignShift($candidate['empIdx'], $day, 'T')) {
                    $added++;
                }
            }
        }
    }

    private function assignWeekdayAfternoonShifts() {
        $employeePriority = [];
        foreach ($this->employees as $empIdx => $emp) {
            $employeePriority[] = [
                'empIdx' => $empIdx,
                'remaining' => $emp['total'] - $this->stats[$empIdx]['total']
            ];
        }

        usort($employeePriority, function($a, $b) {
            return $b['remaining'] - $a['remaining'];
        });

        foreach ($employeePriority as $p) {
            $empIdx = $p['empIdx'];
            $emp = $this->employees[$empIdx];

            for ($day = 1; $day <= $this->daysInMonth; $day++) {
                if ($this->stats[$empIdx]['total'] >= $emp['total']) break;
                if ($this->isWeekend($day)) continue;

                $count = $this->getDailyCount($day);
                if ($count['afternoon'] >= 2) {
                    // Nếu đã đủ 2, chỉ thêm nếu thực sự cần để đủ Total
                    $needsMore = false;
                    foreach($employeePriority as $item) {
                        if ($this->employees[$item['empIdx']]['total'] - $this->stats[$item['empIdx']]['total'] > 0) {
                            $needsMore = true;
                            break;
                        }
                    }
                    if (!$needsMore) continue;
                }

                if ($this->canWorkOn($empIdx, $day, 'Tr')) {
                    $this->assignShift($empIdx, $day, 'Tr');
                }
            }
        }
    }
}

$generator = new ScheduleGenerator($employees, $daysInMonth, $month, $year, $lockedCells);
$result = $generator->generate();

echo json_encode($result, JSON_UNESCAPED_UNICODE);
