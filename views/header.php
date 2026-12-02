<?php
require_once __DIR__ . '/../src/Security.php';
require_once __DIR__ . '/../src/Database.php';
Security::startSession();
$unreadCount = 0;
if (isset($_SESSION['user_id'])) {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$_SESSION['user_id']]);
    $unreadCount = (int)$stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Грижа+ | Дневник за родители и детегледачи</title>
    <link href="https://jsdelivr.net" rel="stylesheet">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0fdfa; margin: 0; color: #1e293b; }
        .navbar { background: #0f766e; padding: 14px 20px; color: #fff; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .navbar a { color: #fff; text-decoration: none; margin-right: 15px; font-weight: 500; }
        .navbar a:hover { text-decoration: underline; }
        .navbar-brand { font-size: 1.3rem; font-weight: bold; }
        .navbar-nav { list-style: none; display: flex; gap: 10px; margin: 0; padding: 0; align-items: center; }
        .container { max-width: 1100px; margin: 20px auto; padding: 0 15px; }
        .card, .bg-white { background: #fff; border-radius: 12px; padding: 25px; box-shadow: 0 3px 12px rgba(15, 118, 110, 0.08); margin-bottom: 20px; border-top: 4px solid #0f766e; }
        .btn { display: inline-block; padding: 10px 18px; border-radius: 6px; text-decoration: none; border: none; cursor: pointer; font-size: 15px; font-weight: 500; }
        .btn-primary { background: #0f766e; color: #fff; }
        .btn-primary:hover { background: #115e59; }
        .btn-outline-secondary { border: 1px solid #64748b; color: #334155; background: #fff; }
        .btn-success { background: #15803d; color: #fff; }
        .btn-danger { background: #be123c; color: #fff; }
        .btn-sm { padding: 5px 10px; font-size: 13px; }
        .form-control, .form-select { width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; margin-top: 4px; }
        .mb-3 { margin-bottom: 15px; }
        .badge { background: #e11d48; color: #fff; padding: 3px 8px; border-radius: 12px; font-size: 12px; }
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 15px; }
        .alert-danger { background: #ffe4e6; color: #9f1239; border: 1px solid #fecdd3; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .table th, .table td { border: 1px solid #e2e8f0; padding: 10px; text-align: left; }
        .table th { background: #f8fafc; }
        .text-center { text-align: center; }
        footer { text-align: center; padding: 15px; color: #64748b; font-size: 14px; border-top: 1px solid #e2e8f0; background: #fff; margin-top: 40px; }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="container" style="display:flex; justify-content:space-between; align-items:center; width:100%; margin:0 auto;">
        <a class="navbar-brand" href="index.php">🧸 Грижа+</a>
        <ul class="navbar-nav">
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($_SESSION['role'] === 'parent'): ?>
                    <li><a href="parent_dashboard.php">Деца и Детегледачи</a></li>
                    <li><a href="calendar.php">Календар</a></li>
                <?php elseif ($_SESSION['role'] === 'babysitter'): ?>
                    <li><a href="sitter_dashboard.php">Родители и Покани</a></li>
                    <li><a href="calendar.php">Календар</a></li>
                <?php endif; ?>
                <li><a href="notifications.php">Известия <span class="badge"><?= $unreadCount ?></span></a></li>
                <li><a href="profile.php">Профил (<?= Security::e($_SESSION['full_name']) ?>)</a></li>
                <li><a href="logout.php">Изход</a></li>
            <?php else: ?>
                <li><a href="login.php">Вход</a></li>
                <li><a href="register.php">Регистрация</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>
<main class="container">
