<?php
// GitHub OAuth Debug Tool cho InfinityFree
session_start();
include 'config/config.php';

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>GitHub OAuth Debug</title></head><body>";
echo "<h1>🔧 GitHub OAuth Debug Tool</h1>";
echo "<style>body{font-family:Arial,sans-serif;background:#0f0f10;color:#fff;padding:20px;} .test{background:#1a1d22;padding:15px;margin:10px 0;border-radius:8px;} .success{color:#00ff66;} .error{color:#ff6b6b;} .info{color:#4fa3ff;}</style>";

// Test 1: Kiểm tra cURL
echo "<div class='test'>";
echo "<h3>📡 Test 1: Kiểm tra cURL</h3>";
if (function_exists('curl_init')) {
    echo "<span class='success'>✅ cURL is available</span><br>";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.github.com');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_USERAGENT, 'EventTicketing-Debug');
    
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($result !== false) {
        echo "<span class='success'>✅ GitHub API accessible (HTTP $httpCode)</span><br>";
    } else {
        echo "<span class='error'>❌ GitHub API not accessible: $error</span><br>";
    }
} else {
    echo "<span class='error'>❌ cURL not available</span><br>";
}
echo "</div>";

// Test 2: Kiểm tra file_get_contents
echo "<div class='test'>";
echo "<h3>📁 Test 2: Kiểm tra file_get_contents</h3>";
$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => 'User-Agent: EventTicketing-Debug',
        'timeout' => 10
    ]
]);

$result = @file_get_contents('https://api.github.com', false, $context);
if ($result !== false) {
    echo "<span class='success'>✅ file_get_contents works with GitHub API</span><br>";
} else {
    echo "<span class='error'>❌ file_get_contents failed</span><br>";
}
echo "</div>";

// Test 3: Kiểm tra allow_url_fopen
echo "<div class='test'>";
echo "<h3>🔓 Test 3: Kiểm tra allow_url_fopen</h3>";
if (ini_get('allow_url_fopen')) {
    echo "<span class='success'>✅ allow_url_fopen is enabled</span><br>";
} else {
    echo "<span class='error'>❌ allow_url_fopen is disabled</span><br>";
}
echo "</div>";

// Test 4: Kiểm tra SSL
echo "<div class='test'>";
echo "<h3>🔒 Test 4: Kiểm tra SSL</h3>";
$context = stream_context_create([
    'ssl' => [
        'verify_peer' => false,
        'verify_peer_name' => false
    ],
    'http' => [
        'method' => 'GET',
        'header' => 'User-Agent: EventTicketing-Debug',
        'timeout' => 10
    ]
]);

$result = @file_get_contents('https://github.com/login/oauth/access_token', false, $context);
if ($result !== false) {
    echo "<span class='success'>✅ SSL connection to GitHub OAuth works</span><br>";
} else {
    echo "<span class='error'>❌ SSL connection failed</span><br>";
}
echo "</div>";

// Test 5: Test OAuth App
echo "<div class='test'>";
echo "<h3>🔑 Test 5: Kiểm tra OAuth App</h3>";
echo "<span class='info'>Client ID: Ov23liydSbngjwy7RzB6</span><br>";
echo "<span class='info'>Redirect URI: https://nguyenlong05052005.gamer.gd/event-ticketing/github_callback.php</span><br>";

// Test POST request
$tokenParams = [
    'client_id' => 'Ov23liydSbngjwy7RzB6',
    'client_secret' => '62437bc34bdd157eba07d23f86bb8e76eef4e612',
    'code' => 'test_code',
    'redirect_uri' => 'https://nguyenlong05052005.gamer.gd/event-ticketing/github_callback.php'
];

$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => [
            'Content-Type: application/x-www-form-urlencoded',
            'Accept: application/json',
            'User-Agent: EventTicketing-Debug'
        ],
        'content' => http_build_query($tokenParams),
        'timeout' => 10
    ]
]);

$result = @file_get_contents('https://github.com/login/oauth/access_token', false, $context);
if ($result !== false) {
    echo "<span class='success'>✅ OAuth endpoint accessible</span><br>";
    echo "<span class='info'>Response: " . htmlspecialchars(substr($result, 0, 200)) . "...</span><br>";
} else {
    echo "<span class='error'>❌ OAuth endpoint not accessible</span><br>";
}
echo "</div>";

// Test 6: Kiểm tra session
echo "<div class='test'>";
echo "<h3>🍪 Test 6: Kiểm tra Session</h3>";
if (session_status() === PHP_SESSION_ACTIVE) {
    echo "<span class='success'>✅ Session is active</span><br>";
    echo "<span class='info'>Session ID: " . session_id() . "</span><br>";
} else {
    echo "<span class='error'>❌ Session not active</span><br>";
}
echo "</div>";

// Test 7: Kiểm tra database
echo "<div class='test'>";
echo "<h3>🗄️ Test 7: Kiểm tra Database</h3>";
if ($conn) {
    echo "<span class='success'>✅ Database connection active</span><br>";
    
    // Kiểm tra bảng users
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if ($result && $result->num_rows > 0) {
        echo "<span class='success'>✅ Users table exists</span><br>";
        
        // Kiểm tra cột github_id
        $result = $conn->query("SHOW COLUMNS FROM users LIKE 'github_id'");
        if ($result && $result->num_rows > 0) {
            echo "<span class='success'>✅ github_id column exists</span><br>";
        } else {
            echo "<span class='error'>❌ github_id column missing</span><br>";
        }
    } else {
        echo "<span class='error'>❌ Users table not found</span><br>";
    }
} else {
    echo "<span class='error'>❌ Database connection failed</span><br>";
}
echo "</div>";

echo "<div class='test'>";
echo "<h3>🚀 Giải pháp đề xuất</h3>";
echo "<p>Dựa trên kết quả test trên, đây là các giải pháp:</p>";
echo "<ol>";
echo "<li><strong>Sử dụng file_get_contents:</strong> Thay vì cURL, sử dụng file_get_contents với stream_context_create</li>";
echo "<li><strong>Tắt SSL verification:</strong> Đặt verify_peer = false cho shared hosting</li>";
echo "<li><strong>Tăng timeout:</strong> Đặt timeout cao hơn (30s)</li>";
echo "<li><strong>Fallback mechanism:</strong> Có cả file_get_contents và cURL làm backup</li>";
echo "<li><strong>Better error handling:</strong> Log chi tiết lỗi để debug</li>";
echo "</ol>";
echo "</div>";

echo "<p><a href='login.php' style='color:#4fa3ff;'>🔙 Về trang đăng nhập</a></p>";
echo "</body></html>";
?>