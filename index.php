<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header("Content-Type: text/html; charset=UTF-8");
/* ========= CONFIG ========= */
$dataFile = __DIR__ . "/data.json";
$cooldownHours = 6;
$reactsList = ["ðŸ˜²","â ¤ï¸ ","ðŸ™ ","ðŸ‘ "];
$blockedChannelBase =
"https://whatsapp.com/channel/0029Vb6dpit2P59mmRv64A0u";
/* ========= INIT DATA ========= */
if (!file_exists($dataFile)) {
file_put_contents($dataFile, json_encode([
"users" => [], "cooldowns" => [], "blacklist" => [], "ip_users" => [], "ip_warnings" => []
], JSON_PRETTY_PRINT));
}
$data = json_decode(file_get_contents($dataFile), true);
if (!is_array($data)) die("data.json corrupted");
$userIP = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$responseMsg = "";
$now = time();
/* ========= BLACKLIST CHECK ========= */
if (isset($data['blacklist'][$userIP])) {
die("<h1 style='color:red;text-align:center;margin-top:120px'>ðŸš« You Are
Permanently Blocked</h1>");
}
/* ========= SIGNUP ========= */
if (isset($_POST['signup'])) {
$u = trim($_POST['username'] ?? '');
$p = trim($_POST['password'] ?? '');
if ($u === '' || $p === '') {
$responseMsg = "Fill all fields";
}
elseif (isset($data['ip_users'][$userIP]) && $data['ip_users'][$userIP] !== $u) {
$data['ip_warnings'][$userIP] = ($data['ip_warnings'][$userIP] ?? 0) + 1;
if ($data['ip_warnings'][$userIP] >= 2) {
$data['blacklist'][$userIP] = time();
file_put_contents($dataFile, json_encode($data, JSON_PRETTY_PRINT));
die("<h1 style='color:red;text-align:center;margin-top:120px'>ðŸš«
BLOCKED: Multiple Accounts From Same IP</h1>");
}
file_put_contents($dataFile, json_encode($data, JSON_PRETTY_PRINT));
$responseMsg = "âš Warning: 1 IP = 1 Account (Next = BLOCK)";
}
elseif (isset($data['users'][$u])) {
$responseMsg = "User already exists";
}
else {
$data['users'][$u] = password_hash($p, PASSWORD_DEFAULT);
$data['ip_users'][$userIP] = $u;
file_put_contents($dataFile, json_encode($data, JSON_PRETTY_PRINT));
$responseMsg = "Signup successful, login now";
}
}
/* ========= LOGIN ========= */
if (isset($_POST['login'])) {
$u = trim($_POST['username'] ?? '');
$p = trim($_POST['password'] ?? '');
if (isset($data['users'][$u]) && password_verify($p, $data['users'][$u])) {
$_SESSION['user'] = $u;
} else {
$responseMsg = "Invalid login";
}
}
/* ========= LOGOUT ========= */
if (isset($_GET['logout'])) {
session_destroy();
header("Location: reactportal.php");
exit;
}
/* ========= SEND REACT ========= */
if (isset($_POST['send']) && isset($_SESSION['user'])) {
$link = trim($_POST['link'] ?? '');
if (strpos($link, $blockedChannelBase) === 0) {
$data['blacklist'][$userIP] = time();
file_put_contents($dataFile, json_encode($data, JSON_PRETTY_PRINT));
die("<h1 style='color:red;text-align:center;margin-top:120px'>ðŸš« BLOCKED:
Channel Abuse</h1>");
}
$user = $_SESSION['user'];
$limit = $cooldownHours * 3600;
if (isset($data['cooldowns'][$user]) && ($now - $data['cooldowns'][$user]) <
$limit) {
$remain = ceil(($limit - ($now - $data['cooldowns'][$user])) / 60);
$responseMsg = "Wait $remain minutes";
}
elseif ($link === '') {
$responseMsg = "Invalid link";
}
else {
$react = $reactsList[array_rand($reactsList)];
$payload = json_encode([
"post_link" => $link, "reacts" => $react
], JSON_UNESCAPED_UNICODE);
$ch = curl_init("https://foreign-marna-sithaunarathnapromax- 9a005c2e.koyeb.app/api/channel/react-to-post");
curl_setopt_array($ch, [
CURLOPT_POST => true, CURLOPT_HTTPHEADER => [
"Content-Type: application/json", "Authorization: Bearer
b3eea5b9fe820568aeab7624a3fd6ddd15858fd4e062dc8f86d0b87b64f1c4e3"
],CURLOPT_POSTFIELDS => $payload, CURLOPT_RETURNTRANSFER => true
]);
$apiResponse = curl_exec($ch);
if ($apiResponse === false) $responseMsg = curl_error($ch);
else {
$data['cooldowns'][$user] = $now;
file_put_contents($dataFile, json_encode($data, JSON_PRETTY_PRINT));
$responseMsg = $apiResponse;
}
curl_close($ch);
}
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Abuzar React Portal</title>
<style>
body{background:#000;color:#00ffb3;font-family:Consolas}
.box{max-width:520px;margin:100px auto;padding:30px;border:2px solid
#00ffb3;border-radius:12px}
input,button{width:100%;padding:12px;margin:8px
0;background:#000;color:#00ffb3;border:2px solid #00ffb3;border-radius:6px}
button{background:#00ffb3;color:#000;font-weight:bold;cursor:pointer}
button:hover{transform:scale(1.03)}
pre{white-space:pre-wrap;border:1px solid #00ffb3;padding:10px;margin- top:10px;border-radius:6px}
</style>
</head>
<body>
<div class="box">
<h2 align="center">ðŸ”¥ Abuzar React Portal</h2>
<?php if(!isset($_SESSION['user'])): ?>
<form method="post">
<input name="username" placeholder="Username" required>
<input type="password" name="password" placeholder="Password" required>
<button name="login">LOGIN</button>
<button name="signup">SIGNUP</button>
</form>
<?php else: ?>
<form method="post">
<input name="link" placeholder="WhatsApp Post Link" required>
<button name="send">SEND REACT</button>
</form>
<a href="?logout=1" style="color:red;display:block;margin-top:10px;text- align:center">Logout</a>
<?php endif; ?>
<?php if($responseMsg): ?>
<pre><?=htmlspecialchars($responseMsg)?></pre>
<?php endif; ?>
</div>
</body>
</html>
