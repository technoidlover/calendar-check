<?php
// Cấu hình API Key Gemini
define('GEMINI_API_KEY', 'AIzaSyBymV480Vl-QuXhu6iEkYo4OmCm5RWgmvE');
define('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent');

// Các ca làm việc
define('SHIFT_MORNING', 'morning');
define('SHIFT_AFTERNOON', 'afternoon');
define('SHIFT_NIGHT', 'night');

// Tên ca làm việc
$SHIFT_NAMES = [
    SHIFT_MORNING => 'Sáng',
    SHIFT_AFTERNOON => 'Trưa',
    SHIFT_NIGHT => 'Tối'
];

// Quy tắc làm việc
define('MIN_AFTERNOON_NIGHT_WORKERS', 2); // Số người tối thiểu cho ca trưa/tối
define('DAYS_IN_MONTH', 30); // Số ngày trong tháng (có thể điều chỉnh)

// Timezone
date_default_timezone_set('Asia/Ho_Chi_Minh');
?>
