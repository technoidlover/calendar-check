<?php
header('Content-Type: application/json; charset=utf-8');

require_once 'config.php';
require_once 'schedule.php';
require_once 'gemini.php';

// Đọc dữ liệu từ request
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['employees']) || !isset($data['daysInMonth'])) {
    echo json_encode([
        'success' => false,
        'error' => 'Dữ liệu không hợp lệ'
    ]);
    exit;
}

$employees = $data['employees'];
$daysInMonth = (int)$data['daysInMonth'];
$month = isset($data['month']) ? (int)$data['month'] : date('m');
$year = isset($data['year']) ? (int)$data['year'] : date('Y');

// Validate dữ liệu
if (count($employees) < 2) {
    echo json_encode([
        'success' => false,
        'error' => 'Cần ít nhất 2 nhân viên để sắp xếp lịch'
    ]);
    exit;
}

try {
    // Sử dụng Gemini AI để tối ưu lịch
    $gemini = new GeminiAI();
    $aiResult = $gemini->optimizeSchedule($employees, $daysInMonth);
    
    if ($aiResult && isset($aiResult['schedule']) && isset($aiResult['summary'])) {
        // Validate kết quả từ AI
        $errors = $gemini->validateAISchedule($aiResult['schedule'], $employees, $daysInMonth);
        
        if (empty($errors)) {
            // AI tạo lịch thành công
            echo json_encode([
                'success' => true,
                'schedule' => $aiResult['schedule'],
                'summary' => $aiResult['summary'],
                'method' => 'AI (Gemini)'
            ]);
            exit;
        } else {
            // AI tạo lịch có lỗi, fallback sang thuật toán thủ công
            error_log("Gemini AI validation errors: " . implode(", ", $errors));
        }
    }
    
    // Fallback: Sử dụng thuật toán PHP thủ công
    $generator = new ScheduleGenerator($employees, $daysInMonth);
    $success = $generator->optimizeWithConstraints();
    
    if ($success) {
        $result = $generator->generate();
        
        // Chuyển đổi key từ số sang chuỗi cho JavaScript
        $schedule = [];
        foreach ($result['schedule'] as $day => $daySchedule) {
            $schedule[(string)$day] = $daySchedule;
        }
        
        echo json_encode([
            'success' => true,
            'schedule' => $schedule,
            'summary' => $result['summary'],
            'method' => 'Algorithm (PHP)'
        ]);
    } else {
        // Thử lần cuối với thuật toán đơn giản hơn
        $result = $generator->generate();
        $errors = $generator->validateSchedule();
        
        if (count($errors) <= 5) { // Chấp nhận tối đa 5 lỗi nhỏ
            $schedule = [];
            foreach ($result['schedule'] as $day => $daySchedule) {
                $schedule[(string)$day] = $daySchedule;
            }
            
            echo json_encode([
                'success' => true,
                'schedule' => $schedule,
                'summary' => $result['summary'],
                'method' => 'Algorithm (PHP)',
                'warnings' => $errors
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Không thể tạo lịch thỏa mãn tất cả điều kiện. Vui lòng thử điều chỉnh số buổi trực.',
                'details' => $errors
            ]);
        }
    }
    
} catch (Exception $e) {
    error_log("Schedule generation error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Có lỗi xảy ra: ' . $e->getMessage()
    ]);
}
?>
