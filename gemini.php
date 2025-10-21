<?php
require_once 'config.php';

class GeminiAI {
    private $apiKey;
    private $apiUrl;
    
    public function __construct() {
        $this->apiKey = GEMINI_API_KEY;
        $this->apiUrl = GEMINI_API_URL . '?key=' . $this->apiKey;
    }
    
    /**
     * Gọi Gemini API để tối ưu hóa lịch làm việc
     */
    public function optimizeSchedule($employees, $daysInMonth, $currentSchedule = null) {
        $prompt = $this->buildOptimizationPrompt($employees, $daysInMonth, $currentSchedule);
        
        $data = [
            'contents' => [
                [
                    'parts' => [
                        [
                            'text' => $prompt
                        ]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.7,
                'topK' => 40,
                'topP' => 0.95,
                'maxOutputTokens' => 8192,
            ]
        ];
        
        $response = $this->callAPI($data);
        
        if ($response && isset($response['candidates'][0]['content']['parts'][0]['text'])) {
            $text = $response['candidates'][0]['content']['parts'][0]['text'];
            return $this->parseScheduleResponse($text);
        }
        
        return null;
    }
    
    /**
     * Xây dựng prompt cho Gemini
     */
    private function buildOptimizationPrompt($employees, $daysInMonth, $currentSchedule) {
        $prompt = "Bạn là một chuyên gia sắp xếp lịch làm việc. Hãy giúp tôi sắp xếp lịch làm việc cho $daysInMonth ngày với các quy tắc sau:\n\n";
        
        $prompt .= "QUY TẮC BẮT BUỘC:\n";
        $prompt .= "1. Mỗi ngày có 3 ca: Sáng (morning), Trưa (afternoon), Tối (night)\n";
        $prompt .= "2. Ca sáng là BẮT BUỘC cho tất cả mọi người đang làm việc trong ngày đó\n";
        $prompt .= "3. Ai trực TRƯA thì KHÔNG được trực TỐI cùng ngày\n";
        $prompt .= "4. Ai trực TỐI hôm nay thì NGHỈ HOÀN TOÀN ngày hôm sau (không làm ca nào)\n";
        $prompt .= "5. Ca TRƯA và ca TỐI mỗi ca PHẢI có ĐỦ 2 NGƯỜI\n";
        $prompt .= "6. Sắp xếp ĐỀU giữa các tuần và giữa các người\n";
        $prompt .= "7. Thi thoảng có thể nghỉ 2 ngày liên tục (ngoài nghỉ sau ca đêm) nếu thời gian cho phép\n\n";
        
        $prompt .= "DANH SÁCH NHÂN VIÊN:\n";
        foreach ($employees as $emp) {
            $prompt .= "- {$emp['name']}: Cần trực {$emp['afternoonShifts']} buổi TRƯA và {$emp['nightShifts']} buổi TỐI\n";
            $prompt .= "  (Tổng: {$emp['totalShifts']} buổi trực)\n";
        }
        
        $prompt .= "\nYÊU CẦU:\n";
        $prompt .= "Hãy trả về một JSON object với cấu trúc sau:\n";
        $prompt .= "{\n";
        $prompt .= "  \"schedule\": {\n";
        $prompt .= "    \"1\": {\n";
        $prompt .= "      \"Tên NV 1\": [\"morning\", \"afternoon\"],\n";
        $prompt .= "      \"Tên NV 2\": [\"morning\", \"night\"],\n";
        $prompt .= "      ...\n";
        $prompt .= "    },\n";
        $prompt .= "    \"2\": { ... },\n";
        $prompt .= "    ...\n";
        $prompt .= "  },\n";
        $prompt .= "  \"summary\": {\n";
        $prompt .= "    \"Tên NV 1\": {\n";
        $prompt .= "      \"afternoonCount\": 5,\n";
        $prompt .= "      \"nightCount\": 3,\n";
        $prompt .= "      \"daysOff\": 3\n";
        $prompt .= "    },\n";
        $prompt .= "    ...\n";
        $prompt .= "  }\n";
        $prompt .= "}\n\n";
        
        $prompt .= "Với:\n";
        $prompt .= "- Nếu nhân viên nghỉ ngày đó: [\"OFF\"]\n";
        $prompt .= "- Nếu làm việc: mảng các ca làm, ví dụ [\"morning\", \"afternoon\"] hoặc [\"morning\", \"night\"]\n";
        $prompt .= "- Lưu ý: KHÔNG được có cả \"afternoon\" và \"night\" cùng ngày cho 1 người\n\n";
        
        $prompt .= "CHỈ trả về JSON, KHÔNG thêm giải thích hay văn bản nào khác. JSON phải hợp lệ và có thể parse được.";
        
        return $prompt;
    }
    
    /**
     * Parse response từ Gemini
     */
    private function parseScheduleResponse($text) {
        // Loại bỏ markdown code block nếu có
        $text = preg_replace('/```json\s*/', '', $text);
        $text = preg_replace('/```\s*$/', '', $text);
        $text = trim($text);
        
        // Parse JSON
        $data = json_decode($text, true);
        
        if (json_last_error() === JSON_ERROR_NONE) {
            return $data;
        }
        
        // Thử tìm JSON trong text
        if (preg_match('/\{[\s\S]*\}/', $text, $matches)) {
            $data = json_decode($matches[0], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $data;
            }
        }
        
        return null;
    }
    
    /**
     * Gọi Gemini API
     */
    private function callAPI($data) {
        $ch = curl_init($this->apiUrl);
        
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_TIMEOUT => 60,
            CURLOPT_SSL_VERIFYPEER => true
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if ($error) {
            error_log("Gemini API Error: " . $error);
            return null;
        }
        
        if ($httpCode !== 200) {
            error_log("Gemini API HTTP Error: " . $httpCode . " - " . $response);
            return null;
        }
        
        return json_decode($response, true);
    }
    
    /**
     * Validate lịch làm việc từ AI
     */
    public function validateAISchedule($schedule, $employees, $daysInMonth) {
        $errors = [];
        
        // Kiểm tra có đủ số ngày không
        if (count($schedule) != $daysInMonth) {
            $errors[] = "Số ngày trong lịch không khớp";
        }
        
        // Kiểm tra từng ngày
        for ($day = 1; $day <= $daysInMonth; $day++) {
            if (!isset($schedule[$day])) {
                $errors[] = "Thiếu lịch cho ngày $day";
                continue;
            }
            
            $afternoonCount = 0;
            $nightCount = 0;
            
            foreach ($employees as $emp) {
                $name = $emp['name'];
                
                if (!isset($schedule[$day][$name])) {
                    $errors[] = "Ngày $day: Thiếu lịch cho nhân viên $name";
                    continue;
                }
                
                $shifts = $schedule[$day][$name];
                
                // Kiểm tra quy tắc: không được vừa trực trưa vừa trực tối
                if (in_array('afternoon', $shifts) && in_array('night', $shifts)) {
                    $errors[] = "Ngày $day: $name vi phạm quy tắc (vừa trực trưa vừa trực tối)";
                }
                
                if (in_array('afternoon', $shifts)) $afternoonCount++;
                if (in_array('night', $shifts)) $nightCount++;
                
                // Kiểm tra quy tắc: trực đêm hôm trước thì nghỉ hôm sau
                if ($day > 1 && isset($schedule[$day - 1][$name])) {
                    $yesterdayShifts = $schedule[$day - 1][$name];
                    if (in_array('night', $yesterdayShifts) && !in_array('OFF', $shifts)) {
                        $errors[] = "Ngày $day: $name vi phạm quy tắc (trực đêm hôm qua nhưng không nghỉ hôm nay)";
                    }
                }
            }
            
            // Kiểm tra đủ người cho ca trưa và tối
            if ($afternoonCount < MIN_AFTERNOON_NIGHT_WORKERS) {
                $errors[] = "Ngày $day: Không đủ người trực trưa ($afternoonCount/2)";
            }
            
            if ($nightCount < MIN_AFTERNOON_NIGHT_WORKERS) {
                $errors[] = "Ngày $day: Không đủ người trực tối ($nightCount/2)";
            }
        }
        
        return $errors;
    }
}
?>
