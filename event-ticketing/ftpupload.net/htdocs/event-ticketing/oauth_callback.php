<?php
session_start();
include 'config/config.php';
include 'config/config_google.php';
// include 'config/db.php'; // file kết nối $conn đã được include trong config/config.php

if (!isset($_GET['code']) || !isset($_GET['state']) || $_GET['state'] !== ($_SESSION['oauth_state'] ?? '')) {
    http_response_code(400);
    exit('Invalid OAuth state.');
}

$code = $_GET['code'];

// Exchange code for tokens
$tokenResp = null;
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'code' => $code,
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URL,
    'grant_type' => 'authorization_code'
]));
$res = curl_exec($ch);
curl_close($ch);
$tokenResp = json_decode($res, true);
if (empty($tokenResp['access_token'])) {
    exit('Token exchange failed.');
}

// Get user info
$ch = curl_init('https://www.googleapis.com/oauth2/v2/userinfo');
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $tokenResp['access_token']]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$userinfo = json_decode(curl_exec($ch), true);
curl_close($ch);

if (empty($userinfo['email'])) {
    exit('Failed to get user info.');
}

// Upsert user in DB (simple example - use prepared statements)
$email = $userinfo['email'];
$name = $userinfo['name'] ?? '';
$picture = $userinfo['picture'] ?? '';

$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->bind_result($user_id);
if ($stmt->fetch()) {
    $stmt->close();
    // update name/picture if needed
    $u = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
    $u->bind_param('si', $name, $user_id);
    $u->execute();
    $u->close();
} else {
    $stmt->close();
    $ins = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, NULL)");
    $ins->bind_param('ss', $name, $email);
    $ins->execute();
    $user_id = $ins->insert_id;
    $ins->close();
}

// Set session and redirect to site
$_SESSION['user_id'] = $user_id;
$_SESSION['user_name'] = $name;
$_SESSION['flash_message'] = 'Đăng nhập thành công bằng Google';
header('Location: index.php');
exit;