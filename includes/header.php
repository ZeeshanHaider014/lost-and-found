<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' | Lost & Found' : 'Smart Lost & Found Portal' ?></title>
    <link rel="stylesheet" href="/lost_found/css/style.css">
</head>
<body>

<div class="navbar">
    <a href="/lost_found/index.php" class="logo">Lost<span>&</span>Found</a>
    <nav>
        <a href="/lost_found/index.php">Home</a>
        <a href="/lost_found/items.php">Browse Items</a>
        <a href="/lost_found/search.php">🔍 Live Search</a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="/lost_found/report.php" class="btn-post">+ Report Item</a>
            <a href="/lost_found/dashboard.php">My Dashboard</a>
            <a href="/lost_found/logout.php">Logout (<?= htmlspecialchars($_SESSION['user_name']) ?>)</a>
        <?php else: ?>
            <a href="/lost_found/login.php">Login</a>
            <a href="/lost_found/register.php">Register</a>
        <?php endif; ?>
    </nav>
</div>