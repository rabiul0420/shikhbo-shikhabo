<?php
declare(strict_types=1);

// Standalone SMS Bangla diagnostic. No Laravel or Composer bootstrap.
ini_set('display_errors', '0');
header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
session_name('RawSmsCheck');
session_start(['cookie_secure' => true, 'cookie_httponly' => true, 'cookie_samesite' => 'Strict', 'use_strict_mode' => true]);
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

function result(array $data): never
{
    $_SESSION['result'] = $data;
    header('Location: /test.php', true, 303);
    exit;
}

$expires = filemtime(__FILE__) + 86400;
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    $last = $_SESSION['result'] ?? null;
    $_SESSION['nonce'] = bin2hex(random_bytes(24));
    ?>
    <!doctype html><html lang="bn"><meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Raw PHP SMS test</title>
    <style>
    *{box-sizing:border-box}body{margin:0;background:#eff6fb;color:#173047;font:16px/1.6 system-ui}
    main{max-width:460px;margin:8vh auto;padding:28px;background:white;border:1px solid #d9e5ee;border-radius:16px}
    h1{font-size:25px;margin:4px 0}small{color:#47637b}input,button{display:block;width:100%;padding:12px;font:inherit;border:1px solid #abc;border-radius:8px;margin:8px 0 14px}
    button{background:#0861c4;color:white;cursor:pointer;border:0}pre{white-space:pre-wrap;background:#eef4fa;padding:14px;font-size:14px}
    </style><main><small>SHIKHBO SHIKHABO · SMS BANGLA</small><h1>Raw PHP SMS test</h1>
    <p>নম্বর <b>018••••3530</b> · প্রতি ক্লিকে একটি টেস্ট SMS পাঠানোর চেষ্টা হবে। চার্জ প্রযোজ্য হতে পারে।</p>
    <?php if ($last): ?><strong>সর্বশেষ ফলাফল</strong>
    <pre><?= htmlspecialchars(json_encode($last, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?></pre><?php endif ?>
    <?php if (time() <= $expires): ?>
    <form method="post" action="/test.php">
    <input type="hidden" name="nonce" value="<?= $_SESSION['nonce'] ?>">
    <p>সবাই মিলে প্রতি মিনিটে একবার, মোট ৫ বার পরীক্ষা করা যাবে।</p>
    <button>Send Test SMS</button></form>
    <small>মেয়াদ <?= gmdate('d M Y, h:i A', $expires + 21600) ?> (বাংলাদেশ সময়)</small>
    <?php else: ?>টেস্টের সময় শেষ হয়েছে।<?php endif ?></main></html>
    <?php
    exit;
}

if (!isset($_SESSION['nonce']) || ($_POST['nonce'] ?? null) !== $_SESSION['nonce']) {
    result(['error' => 'ফর্মটি আবার খুলুন। SMS পাঠানো হয়নি।']);
}
unset($_SESSION['nonce']);
if (time() > $expires) {
    result(['error' => 'টেস্টের সময় শেষ হয়েছে।']);
}
$env = '/home/busksssn/shikhbo_shikhabo/.env';
$contents = (string) @file_get_contents($env);
$settings = [];
foreach (['ENABLED', 'API_KEY', 'SENDER_ID'] as $name) {
    if (preg_match("~(?:^|\\s)SMS_{$name}\\h*=\\h*[\"']?([A-Za-z0-9_-]+)~", $contents, $match)) {
        $settings[$name] = $match[1];
    }
}
$apiKey = $settings['API_KEY'] ?? '';
$sender = $settings['SENDER_ID'] ?? '';
$phone = '8801833683530';
if (($settings['ENABLED'] ?? '') !== 'true' || !$apiKey || !$sender || !function_exists('curl_init')) {
    result(['error' => 'SMS configuration or cURL unavailable']);
}

// Share a locked counter across browser sessions, outside the web root.
$limit = @fopen(dirname($env) . '/storage/app/.raw-sms-limit', 'c+');
if (!$limit || !flock($limit, LOCK_EX)) {
    result(['error' => 'টেস্টের সীমা যাচাই করা যায়নি। SMS পাঠানো হয়নি।']);
}
$attempts = array_filter(explode("\n", stream_get_contents($limit)), 'strlen');
if (count($attempts) >= 5) {
    result(['error' => '৫ বারের টেস্ট সীমা শেষ হয়েছে।']);
}
if ($attempts && time() < (int) end($attempts) + 60) {
    result(['error' => 'এক মিনিট অপেক্ষা করুন। নতুন SMS পাঠানো হয়নি।']);
}
$entry = time() . "\n";
if (fwrite($limit, $entry) !== strlen($entry) || !fflush($limit)) {
    result(['error' => 'SMS পাঠানো হয়নি।']);
}
fclose($limit);

$curl = curl_init('https://api.smsbangla.com.bd/smsapiv3');
curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'apikey' => $apiKey,
        'sender' => $sender,
        'msisdn' => $phone,
        'smstext' => 'Shikhbo Shikhabo: Raw PHP SMS test. No action required.',
    ]),
]);
$body = curl_exec($curl);
$row = json_decode((string) $body, true)['response'][0] ?? [];
$code = $row['status'] ?? null;
result([
    'result' => match (true) {
        in_array($code, [109, '109'], true) => '109 - API Access Not Allowed',
        in_array($code, [0, '0'], true) && !empty($row['id']) && curl_getinfo($curl, CURLINFO_HTTP_CODE) === 200 => 'Gateway accepted. Check your phone.',
        default => 'SMS acceptance not confirmed.',
    },
    'test' => 'Raw PHP SMS check',
    'http_status' => curl_getinfo($curl, CURLINFO_HTTP_CODE),
    'curl_error' => curl_errno($curl),
    'gateway_status' => is_numeric($code) ? (int) $code : null,
    'message_id_received' => !empty($row['id']),
]);
