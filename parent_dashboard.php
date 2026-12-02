<?php
require_once __DIR__ . '/src/Security.php';
require_once __DIR__ . '/src/Database.php';
Security::requireRole('parent');

$pdo = Database::getConnection();
$parentId = $_SESSION['user_id'];
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $err = 'Невалидна сесия.';
    } else {
        $action = $_POST['action'] ?? '';

        // 1. Добавяне или редакция на дете
        if ($action === 'save_child') {
            $childId = (int)($_POST['child_id'] ?? 0);
            $name = trim($_POST['full_name'] ?? '');
            $birth = $_POST['birth_date'] ?? '';
            $health = trim($_POST['health_notes'] ?? '');
            $phone = trim($_POST['emergency_phone'] ?? '');

            if ($name === '' || $birth === '' || $phone === '') {
                $err = 'Име, дата на раждане и телефон за спешни случаи са задължителни.';
            } else {
                if ($childId > 0) {
                    $stmt = $pdo->prepare("UPDATE children SET full_name=?, birth_date=?, health_notes=?, emergency_phone=? WHERE id=? AND parent_id=?");
                    $stmt->execute([$name, $birth, $health, $phone, $childId, $parentId]);
                    $msg = 'Данните за детето са обновени.';
                } else {
                    $stmt = $pdo->prepare("INSERT INTO children (parent_id, full_name, birth_date, health_notes, emergency_phone) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$parentId, $name, $birth, $health, $phone]);
                    $msg = 'Детето е добавено успешно.';
                }
            }
        }

        // 2. Изпращане на покана към детегледач
        if ($action === 'invite_sitter') {
            $query = trim($_POST['sitter_query'] ?? '');
            $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE (username = ? OR email = ?) AND role = 'babysitter'");
            $stmt->execute([$query, $query]);
            $sitter = $stmt->fetch();

            if (!$sitter) {
                $err = 'Не е намерен детегледач с това потребителско име или имейл.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO parent_babysitter (parent_id, babysitter_id, status) VALUES (?, ?, 'pending') ON DUPLICATE KEY UPDATE status = 'pending'");
                $stmt->execute([$parentId, $sitter['id']]);

                $notif = $pdo->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?, ?, 'sitter_dashboard.php')");
                $notif->execute([$sitter['id'], "Нова покана от родител: " . $_SESSION['full_name']]);
                $msg = 'Поканата до ' . $sitter['full_name'] . ' е изпратена.';
            }
        }

        // 3. Прекратяване на достъп на детегледач
        if ($action === 'revoke_sitter') {
            $relId = (int)($_POST['rel_id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE parent_babysitter SET status = 'revoked' WHERE id = ? AND parent_id = ?");
            $stmt->execute([$relId, $parentId]);
            $msg = 'Достъпът на детегледача е прекратен.';
        }
    }
}

$editChild = null;
if (isset($_GET['edit_child'])) {
    $stmt = $pdo->prepare("SELECT * FROM children WHERE id = ? AND parent_id = ?");
    $stmt->execute([(int)$_GET['edit_child'], $parentId]);
    $editChild = $stmt->fetch();
}

$childrenStmt = $pdo->prepare("SELECT * FROM children WHERE parent_id = ? ORDER BY id DESC");
$childrenStmt->execute([$parentId]);
$children = $childrenStmt->fetchAll();

$sittersStmt = $pdo->prepare("
    SELECT pb.id AS rel_id, pb.status, u.full_name, u.username, u.phone 
    FROM parent_babysitter pb 
    JOIN users u ON pb.babysitter_id = u.id 
    WHERE pb.parent_id = ?
");
$sittersStmt->execute([$parentId]);
$sitters = $sittersStmt->fetchAll();

require_once __DIR__ . '/views/header.php';
?>

<h2>Родителско табло</h2>
<?php if ($msg): ?><div class="alert alert-success"><?= Security::e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= Security::e($err) ?></div><?php endif; ?>

<div class="card">
    <h3><?= $editChild ? 'Редактиране на дете' : 'Добавяне на дете' ?></h3>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
        <input type="hidden" name="action" value="save_child">
        <input type="hidden" name="child_id" value="<?= $editChild['id'] ?? 0 ?>">

        <div class="mb-3">
            <label>Име на детето</label>
            <input type="text" name="full_name" class="form-control" value="<?= Security::e($editChild['full_name'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
            <label>Дата на раждане</label>
            <input type="date" name="birth_date" class="form-control" value="<?= Security::e($editChild['birth_date'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
            <label>Алергии и здравни бележки</label>
            <textarea name="health_notes" class="form-control" rows="2"><?= Security::e($editChild['health_notes'] ?? '') ?></textarea>
        </div>
        <div class="mb-3">
            <label>Телефон за спешни случаи</label>
            <input type="text" name="emergency_phone" class="form-control" value="<?= Security::e($editChild['emergency_phone'] ?? '') ?>" required>
        </div>
        <button type="submit" class="btn btn-primary"><?= $editChild ? 'Запази промените' : 'Добави дете' ?></button>
        <?php if ($editChild): ?><a href="parent_dashboard.php" class="btn btn-outline-secondary">Отказ</a><?php endif; ?>
    </form>
</div>

<div class="card">
    <h3>Моите деца</h3>
    <?php if (empty($children)): ?>
        <p>Нямате добавени деца.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Име</th><th>Дата на раждане</th><th>Здравни бележки</th><th>Спешен тел.</th><th>Действия</th></tr></thead>
            <tbody>
            <?php foreach ($children as $c): ?>
                <tr>
                    <td><strong><?= Security::e($c['full_name']) ?></strong></td>
                    <td><?= Security::e($c['birth_date']) ?></td>
                    <td><?= Security::e($c['health_notes']) ?></td>
                    <td><?= Security::e($c['emergency_phone']) ?></td>
                    <td>
                        <a href="parent_dashboard.php?edit_child=<?= $c['id'] ?>" class="btn btn-outline-secondary btn-sm">Редактирай</a>
                        <a href="calendar.php?child_id=<?= $c['id'] ?>" class="btn btn-primary btn-sm">Календар</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Свързване с детегледач(ка)</h3>
    <form method="POST" style="display:flex; gap:10px; max-width:500px;">
        <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
        <input type="hidden" name="action" value="invite_sitter">
        <input type="text" name="sitter_query" class="form-control" placeholder="Потребителско име или имейл (напр. elena_sitter)" required>
        <button type="submit" class="btn btn-success">Покани</button>
    </form>

    <table class="table" style="margin-top:20px;">
        <thead><tr><th>Детегледач</th><th>Телефон</th><th>Статус</th><th>Действие</th></tr></thead>
        <tbody>
        <?php foreach ($sitters as $s): ?>
            <tr>
                <td><?= Security::e($s['full_name']) ?> (<?= Security::e($s['username']) ?>)</td>
                <td><?= Security::e($s['phone']) ?></td>
                <td>
                    <?php if ($s['status'] === 'accepted'): ?>✅ Активен достъп
                    <?php elseif ($s['status'] === 'pending'): ?>⏳ Чака потвърждение
                    <?php else: ?>❌ Прекратен достъп<?php endif; ?>
                </td>
                <td>
                    <?php if ($s['status'] !== 'revoked'): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                            <input type="hidden" name="action" value="revoke_sitter">
                            <input type="hidden" name="rel_id" value="<?= $s['rel_id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Прекрати достъп</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/views/footer.php'; ?>
