<?php
declare(strict_types=1);

$root = dirname(__DIR__);
foreach (['Data/Connection', 'Data/Store', 'Data/ClassCache', 'Data/MailDelivery', 'Business/Accounts', 'Business/Classroom', 'Business/Verification', 'Presentation/Controllers/WebController'] as $file) {
    require $root . '/src/' . $file . '.php';
}

header('Cache-Control: no-store');
$sessionDirectory = $root . '/var/sessions';
if (!is_dir($sessionDirectory) && !mkdir($sessionDirectory, 0700, true) && !is_dir($sessionDirectory)) {
    http_response_code(503);
    exit('Không tạo được thư mục phiên đăng nhập.');
}
session_save_path($sessionDirectory);
session_set_cookie_params([
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
if (!session_start()) {
    http_response_code(503);
    exit('Không mở được phiên đăng nhập.');
}
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
date_default_timezone_set('Asia/Ho_Chi_Minh');

try {
    $store = new Store(connectDatabase($root));
    $accounts = new Accounts($store);
    (new WebController($accounts, new Classroom($store, new ClassCache()), new Verification($store, $accounts, new MailDelivery($root))))->dispatch();
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(503);
    echo 'Ứng dụng tạm thời không khả dụng.';
}
