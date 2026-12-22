<?php

require_once dirname(__DIR__) . '/config.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

// Check if current page is inside dashboard
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$isDashboard = strpos($requestUri, '/admin/') !== false && basename(parse_url($requestUri, PHP_URL_PATH) ?? '') !== 'login.php';

$siteUrl = rtrim(SITE_URL, '/') . '/';
?>
<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars(SITE_NAME) ?></title>

    <link rel="stylesheet" href="<?= htmlspecialchars($siteUrl) ?>assets/css/style.css">
    <?php if ($isDashboard): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($siteUrl) ?>assets/css/dashboard.css">
        <link rel="stylesheet" href="<?= htmlspecialchars($siteUrl) ?>assets/css/admin.css">
    <?php endif; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

</head>

<body>
<?php if ($isDashboard): ?>
    <?php include __DIR__ . '/admin_sidebar.php'; ?>
<?php else: ?>
    <?php include __DIR__ . '/navigation.php'; ?>
<?php endif; ?>
<?= render_flash() ?>