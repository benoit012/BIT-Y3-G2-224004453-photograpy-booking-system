<?php
$pageTitle = $title ?? 'Photography Booking';
$flashMessages = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
$signedInUser = current_user();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle) ?> · Lens & Light</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="?route=dashboard" aria-label="Lens and Light home">
        <span class="brand-mark">L</span>
        <span>lens <i>&</i> light</span>
    </a>
    <?php if ($signedInUser): ?>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav">Menu</button>
        <nav class="primary-nav" id="primary-nav" aria-label="Main navigation">
            <a href="?route=dashboard">Overview</a>
            <a href="?route=photographers">Photographers</a>
            <a href="?route=bookings">Bookings</a>
            <a href="?route=galleries">Galleries</a>
            <?php if ($signedInUser['role'] === 'admin'): ?><a href="?route=users">Users</a><?php endif; ?>
            <a href="?route=account">My account</a>
            <span class="nav-user"><?= e($signedInUser['username']) ?></span>
            <form method="post" action="?route=logout" class="inline-form">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <button class="nav-signout" type="submit">Sign out</button>
            </form>
        </nav>
    <?php endif; ?>
</header>
<main class="page-shell">
    <?php foreach ($flashMessages as $notice): ?>
        <div class="notice notice-<?= e($notice['type']) ?>" role="status"><?= e($notice['message']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>
<footer class="site-footer"><span>Lens & Light</span><span>Make room for the moments that matter.</span></footer>
<script src="assets/js/app.js" defer></script>
</body>
</html>
