<?php
use App\Auth;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'QR Attendance System', ENT_QUOTES) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="app-header">
    <div class="container header-inner">
        <div class="brand">
            <a href="index.php">QR Attendance</a>
        </div>
        <?php if (Auth::check()): ?>
            <nav class="nav-links">
                <a href="index.php">Dashboard</a>
                <a href="index.php?action=students">Students</a>
                <a href="index.php?action=sessions">Sessions</a>
                <a href="index.php?action=logout" class="logout">Logout (<?= htmlspecialchars($_SESSION['admin_username'] ?? 'admin', ENT_QUOTES) ?>)</a>
            </nav>
        <?php endif; ?>
    </div>
</header>
<main class="container">
    <?php if (!empty($flashMessages)): ?>
        <div class="flash-container">
            <?php foreach ($flashMessages as $message): ?>
                <div class="flash <?= htmlspecialchars($message['type'], ENT_QUOTES) ?>">
                    <?= htmlspecialchars($message['message'], ENT_QUOTES) ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
