<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

// Check if current page is inside dashboard
$isDashboard = strpos($_SERVER['REQUEST_URI'], '/dashboard/') !== false;
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars(SITE_NAME) ?></title>

    <link rel="stylesheet" href="<?= SITE_URL ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>assets/css/responsive.css">

    <?php if ($isDashboard): ?>
        <link rel="stylesheet" href="<?= SITE_URL ?>assets/css/dashboard.css">
    <?php endif; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

</head>

<body>
<?php if (!$isDashboard): ?>

    <?php include __DIR__ . '/navigation.php'; ?>

<?php endif; ?>