<?php
require_once __DIR__ . '/src/Security.php';
require_once __DIR__ . '/src/Database.php';
Security::requireRole('babysitter');

$pdo = Database::getConnection();
$sitterId = $_SESSION['user_id'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && Security::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    if (($_POST['action'] ?? '') === 'accept_invite') {
        $relId = (int)($_POST['rel_id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE parent_babysitter SET status = 'accepted' WHERE id = ? AND babysitter_id = ?");
        $stmt->execute([$relId, $sitterId]);
        $msg = 'Поканата е приета!';
    }
}

$invitesStmt = $pdo->prepare("
    SELECT pb.id AS rel_id, pb.status, u.id AS parent_id, u.full_name, u.phone, u.address 
    FROM parent_babysitter pb 
    JOIN users u ON pb.parent_id = u.id 
    WHERE pb.babysitter_id = ? AND pb.status IN ('pending', 'accepted')
");
$invitesStmt->execute([$sitterId]);
$relations = $invitesStmt->fetchAll();

require_once __DIR__ . '/views/header.php';
?>

<h2>Табло на детегледача</h2>
<?php if ($msg): ?><div class="alert alert-success"><?= Security::e($msg) ?></div><?php endif; ?>

<div class="card">
    <h3>Свързани родители и нови покани</h3>
    <?php if (empty($relations)): ?>
        <p>Нямате покани или свързани родители.</p>
    <?php else: ?>
        <?php foreach ($relations as $rel): ?>
            <div style="border:1px solid #dee2e6; border-radius:8px; padding:15px; margin-bottom:15px;">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <strong>Родител: <?= Security::e($rel['full_name']) ?></strong> | Тел: <?= Security::e($rel['phone']) ?> | Адрес: <?= Security::e($rel['address']) ?>
                    </div>
                    <?php if ($rel['status'] === 'pending'): ?>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                            <input type="hidden" name="action" value="accept_invite">
                            <input type="hidden" name="rel_id" value="<?= $rel['rel_id'] ?>">
                            <button type="submit" class="btn btn-success btn-sm">Приеми поканата</button>
                        </form>
                    <?php endif; ?>
                </div>

                <?php if ($rel['status'] === 'accepted'): ?>
                    <?php
                    $cStmt = $pdo->prepare("SELECT * FROM children WHERE parent_id = ?");
                    $cStmt->execute([$rel['parent_id']]);
                    $kids = $cStmt->fetchAll();
                    ?>
                    <h4 style="margin-top:15px; font-size:16px;">Деца за отглеждане:</h4>
                    <?php if (empty($kids)): ?>
                        <p class="text-muted">Родителят все още не е въвел деца.</p>
                    <?php else: ?>
                        <table class="table">
                            <thead><tr><th>Дете</th><th>Здравни бележки / Алергии</th><th>Спешен телефон</th><th>Дневник</th></tr></thead>
                            <tbody>
                            <?php foreach ($kids as $k): ?>
                                <tr>
                                    <td><strong><?= Security::e($k['full_name']) ?></strong> (<?= Security::e($k['birth_date']) ?>)</td>
                                    <td style="color:#dc3545;"><?= Security::e($k['health_notes'] ?: 'Няма') ?></td>
                                    <td><strong><?= Security::e($k['emergency_phone']) ?></strong></td>
                                    <td><a href="calendar.php?child_id=<?= $k['id'] ?>" class="btn btn-primary btn-sm">Отвори календар (06:00 - 23:00)</a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/views/footer.php'; ?>
