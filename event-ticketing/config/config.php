<?php
$host = 'sql312.infinityfree.com';
$dbname = 'if0_39870126_event_ticketing';
$username = 'if0_39870126';
$password = 'Longpromt123';

// Kết nối với charset UTF-8
$conn = mysqli_connect($host, $username, $password, $dbname);

if (!$conn) {
    die("❌ Kết nối thất bại: " . mysqli_connect_error());
}

// Đặt charset UTF-8 cho connection
mysqli_set_charset($conn, "utf8mb4");

// Đảm bảo charset đúng cho session
if (session_status() == PHP_SESSION_NONE) {
    ini_set('default_charset', 'UTF-8');
}

// Function tự động sửa encoding
function auto_fix_encoding($text) {
    if (empty($text)) return $text;
    
    $replacements = [
        'Nguyễn…n' => 'Nguyễn',
        'Nguyá»...n' => 'Nguyễn',
        'Nguyá»' => 'Nguyễn',
        'á»' => 'ễ',
        'áº' => 'ă',
        'áº' => 'â', 
        'áº' => 'ô',
        'áº' => 'ơ',
        'áº' => 'ư',
        'áº' => 'ê',
        'áº' => 'é',
        'áº' => 'è',
        'áº' => 'ẻ',
        'áº' => 'ẽ',
        'áº' => 'ẹ',
        'áº' => 'í',
        'áº' => 'ì',
        'áº' => 'ỉ',
        'áº' => 'ĩ',
        'áº' => 'ị',
        'áº' => 'ó',
        'áº' => 'ò',
        'áº' => 'ỏ',
        'áº' => 'õ',
        'áº' => 'ọ',
        'áº' => 'ú',
        'áº' => 'ù',
        'áº' => 'ủ',
        'áº' => 'ũ',
        'áº' => 'ụ',
        'áº' => 'ý',
        'áº' => 'ỳ',
        'áº' => 'ỷ',
        'áº' => 'ỹ',
        'áº' => 'ỵ',
        'áº' => 'đ',
        'áº' => 'Đ'
    ];
    
    $fixed_text = $text;
    foreach ($replacements as $wrong => $correct) {
        $fixed_text = str_replace($wrong, $correct, $fixed_text);
    }
    
    return $fixed_text;
}

// Function tự động sửa dữ liệu trong database khi cần
function auto_fix_database_encoding($conn) {
    // Chỉ sửa khi có dữ liệu thực sự bị lỗi
    $users_result = mysqli_query($conn, "SELECT id, name FROM users WHERE name LIKE '%á»%' OR name LIKE '%áº%' OR name LIKE '%Nguyễn…n%' LIMIT 10");
    
    if ($users_result && mysqli_num_rows($users_result) > 0) {
        while ($user = mysqli_fetch_assoc($users_result)) {
            $fixed_name = auto_fix_encoding($user['name']);
            if ($fixed_name !== $user['name']) {
                mysqli_query($conn, "UPDATE users SET name = '" . mysqli_real_escape_string($conn, $fixed_name) . "' WHERE id = {$user['id']}");
            }
        }
    }
}
?>
