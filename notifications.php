<?php
require_once __DIR__ . '/src/Security.php';
require_once __DIR__ . '/src/Database.php';
Security::requireLogin();
$pdo = Database::getConnection();
$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 50");
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();
$upd = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
$upd->execute([$userId]);
require_once __DIR__ . '/views/header.php';
?>
<div class="card">
    <h2>Моите известия</h2>
    <?php if (empty($notifications)): ?>
        <p>Нямате известия.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Съобщение</th><th>Дата и час</th><th>Връзка</th></tr></thead>
            <tbody>
            <?php foreach ($notifications as $n): ?>
                <tr style="background:<?= $n['is_read'] ? '#fff' : '#e7f1ff' ?>;">
                    <td><?= Security::e($n['message']) ?></td>
                    <td><?= Security::e($n['created_at']) ?></td>
                    <td>
                        <?php if ($n['link']): ?>
                            <a href="<?= Security::e($n['link']) ?>" class="btn btn-primary btn-sm">Отвори</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/views/footer.php'; ?>
