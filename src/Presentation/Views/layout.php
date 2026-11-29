<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thông báo lớp học</title>
    <link rel="stylesheet" href="assets/css/auth.css">
    <script src="assets/js/login.js" defer></script>
</head>
<body class="<?= $user ? 'signed-in ' . ($route === 'profile' ? 'profile-page' : 'classroom-page') : 'auth-page' ?>">
<?php if ($user && $route === 'profile'): ?>
<header class="topbar">
    <a href="<?= e(page('classes')) ?>">Thông báo lớp học</a>
    <nav aria-label="Tài khoản">
        <span><?= e($user['full_name']) ?></span>
        <a href="<?= e(page('profile')) ?>">Hồ sơ cá nhân</a>
        <form method="post" action="<?= e(page('classes')) ?>">
            <?= csrf() ?>
            <button class="text-button" name="action" value="logout">Đăng xuất</button>
        </form>
    </nav>
</header>
<main class="workspace">
<?php elseif ($user): ?>
<main class="workspace">
<?php else: ?>
<main class="auth-shell">
    <header class="auth-brand"><span class="brand-mark" aria-hidden="true">📣︎</span><h1>Thông báo lớp học</h1></header>
<?php endif; ?>
<?php $messages = static function () use ($error, $notice): void { ?>
    <?php if ($error): ?><p class="feedback error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <?php if ($notice): ?><p class="feedback" role="status"><?= e($notice) ?></p><?php endif; ?>
<?php }; ?>
<?php if ($user): ?>
    <?php $messages(); require __DIR__ . '/' . $view . '.php'; ?>
<?php else: ?>
    <section id="<?= e($route) ?>" class="panel auth-card">
        <?php $messages(); require __DIR__ . '/' . $view . '.php'; ?>
    </section>
<?php endif; ?>
</main>
</body>
</html>
