<?php
require_once __DIR__ . '/src/Security.php';
require_once __DIR__ . '/src/Database.php';
Security::requireLogin();
$pdo = Database::getConnection();
$userId = $_SESSION['user_id'];
$role = $_SESSION['role'];
if ($role === 'parent') {
    $cStmt = $pdo->prepare("SELECT * FROM children WHERE parent_id = ?");
    $cStmt->execute([$userId]);
} else {
    $cStmt = $pdo->prepare("SELECT c.* FROM children c JOIN parent_babysitter pb ON c.parent_id = pb.parent_id WHERE pb.babysitter_id = ? AND pb.status = 'accepted'");
    $cStmt->execute([$userId]);
}
$children = $cStmt->fetchAll();
if (empty($children)) {
    require_once __DIR__ . '/views/header.php';
    echo '<div class="card"><p>Нямате налични деца за преглед на календар.</p></div>';
    require_once __DIR__ . '/views/footer.php';
    exit;
}
$selectedChildId = isset($_GET['child_id']) ? (int)$_GET['child_id'] : (int)$children[0]['id'];
$selectedChild = null;
foreach ($children as $c) {
    if ((int)$c['id'] === $selectedChildId) { $selectedChild = $c; break; }
}
if (!$selectedChild) { header('Location: index.php'); exit; }
$selectedDate = $_GET['date'] ?? date('Y-m-d');
$filterType = isset($_GET['type_id']) ? (int)$_GET['type_id'] : 0;
$monthPrefix = substr($selectedDate, 0, 7);
$types = $pdo->query("SELECT * FROM activity_types ORDER BY id")->fetchAll();
$mStmt = $pdo->prepare("SELECT activity_date, COUNT(*) as cnt FROM activities WHERE child_id = ? AND activity_date LIKE ? GROUP BY activity_date");
$mStmt->execute([$selectedChildId, $monthPrefix . '%']);
$monthCounts = [];
foreach ($mStmt->fetchAll() as $row) { $monthCounts[$row['activity_date']] = $row['cnt']; }
$sql = "SELECT a.*, t.name AS type_name, t.color_code FROM activities a JOIN activity_types t ON a.activity_type_id = t.id WHERE a.child_id = ? AND a.activity_date = ?";
$params = [$selectedChildId, $selectedDate];
if ($filterType > 0) { $sql .= " AND a.activity_type_id = ?"; $params[] = $filterType; }
$dStmt = $pdo->prepare($sql);
$dStmt->execute($params);
$dayActivities = [];
foreach ($dStmt->fetchAll() as $act) { $dayActivities[substr($act['time_slot'], 0, 5)] = $act; }
$commentsByAct = [];
if (!empty($dayActivities)) {
    $actIds = array_column($dayActivities, 'id');
    $in = implode(',', array_fill(0, count($actIds), '?'));
    $comStmt = $pdo->prepare("SELECT cm.*, u.full_name FROM comments cm JOIN users u ON cm.user_id = u.id WHERE cm.activity_id IN ($in) ORDER BY cm.id ASC");
    $comStmt->execute($actIds);
    foreach ($comStmt->fetchAll() as $cm) { $commentsByAct[$cm['activity_id']][] = $cm; }
}
require_once __DIR__ . '/views/header.php';
?>
<div class="card">
    <h2>Календар за: <?= Security::e($selectedChild['full_name']) ?></h2>
    <form method="GET" style="display:flex; gap:15px; flex-wrap:wrap; align-items:end;">
        <div>
            <label>Дете:</label>
            <select name="child_id" class="form-select" onchange="this.form.submit()">
                <?php foreach ($children as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= (int)$c['id'] === $selectedChildId ? 'selected' : '' ?>><?= Security::e($c['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Избрана дата:</label>
            <input type="date" name="date" class="form-control" value="<?= Security::e($selectedDate) ?>" onchange="this.form.submit()">
        </div>
        <div>
            <label>Филтър по активност:</label>
            <select name="type_id" class="form-select" onchange="this.form.submit()">
                <option value="0">Всички активности</option>
                <?php foreach ($types as $t): ?>
                    <option value="<?= $t['id'] ?>" <?= (int)$t['id'] === $filterType ? 'selected' : '' ?>><?= Security::e($t['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
    <h4 style="margin-top:20px;">Месечен преглед (<?= Security::e($monthPrefix) ?>)</h4>
    <div style="display:grid; grid-template-columns: repeat(7, 1fr); gap:6px;">
        <?php
        $daysInMonth = (int)date('t', strtotime($selectedDate));
        for ($d = 1; $d <= $daysInMonth; $d++):
            $dayStr = $monthPrefix . '-' . str_pad((string)$d, 2, '0', STR_PAD_LEFT);
            $hasItems = $monthCounts[$dayStr] ?? 0;
            $isCurrent = ($dayStr === $selectedDate);
        ?>
            <a href="calendar.php?child_id=<?= $selectedChildId ?>&date=<?= $dayStr ?>&type_id=<?= $filterType ?>" style="padding:8px; border-radius:6px; text-align:center; text-decoration:none; border:1px solid #ced4da; background:<?= $isCurrent ? '#0d6efd' : ($hasItems ? '#e7f1ff' : '#fff') ?>; color:<?= $isCurrent ? '#fff' : '#212529' ?>;">
                <strong><?= $d ?></strong><br><small><?= $hasItems ? $hasItems . ' зап.' : '-' ?></small>
            </a>
        <?php endfor; ?>
    </div>
</div>
<div class="card">
    <h3>Дневен график за <?= Security::e($selectedDate) ?> (06:00 – 23:00 през 15 мин.)</h3>
    <table class="table">
        <thead><tr><th style="width:90px;">Час</th><th>Активност и описание</th><th style="width:320px;">Коментари</th></tr></thead>
        <tbody>
        <?php
        $isToday = ($selectedDate === date('Y-m-d'));
        for ($h = 6; $h <= 22; $h++):
            foreach ([0, 15, 30, 45] as $m):
                $slot = str_pad((string)$h, 2, '0', STR_PAD_LEFT) . ':' . str_pad((string)$m, 2, '0', STR_PAD_LEFT);
                $act = $dayActivities[$slot] ?? null;
                if ($filterType > 0 && !$act) continue;
        ?>
            <tr id="row-<?= str_replace(':', '', $slot) ?>">
                <td><strong><?= $slot ?></strong></td>
                <td class="activity-cell">
                    <div class="activity-display">
                        <?php if ($act): ?>
                            <span style="background:<?= Security::e($act['color_code']) ?>; color:#fff; padding:3px 8px; border-radius:5px; font-size:13px;"><?= Security::e($act['type_name']) ?></span>
                            <span style="margin-left:8px;"><?= Security::e($act['description']) ?></span>
                        <?php else: ?>
                            <span style="color:#adb5bd;">Няма запис</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($role === 'babysitter' && (!$act || $isToday)): ?>
                        <div style="margin-top:8px; display:flex; gap:6px; flex-wrap:wrap;">
                            <select class="form-select type-select" style="width:170px; padding:4px;">
                                <?php foreach ($types as $t): ?>
                                    <option value="<?= $t['id'] ?>" <?= ($act && (int)$act['activity_type_id'] === (int)$t['id']) ? 'selected' : '' ?>><?= Security::e($t['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" class="form-control desc-input" style="width:220px; padding:4px;" placeholder="Кратко описание..." value="<?= Security::e($act['description'] ?? '') ?>">
                            <button type="button" class="btn btn-primary btn-sm" onclick="saveSlot('<?= $slot ?>:00', this)">Запиши</button>
                        </div>
                    <?php endif; ?>
                </td>
                <td class="comments-cell">
                    <?php if ($act): ?>
                        <div class="comment-list" id="comments-<?= $act['id'] ?>">
                            <?php foreach ($commentsByAct[$act['id']] ?? [] as $cm): ?>
                                <div style="background:#f8f9fa; padding:5px 8px; border-radius:5px; margin-bottom:4px; font-size:13px;">
                                    <strong><?= Security::e($cm['full_name']) ?>:</strong> <?= Security::e($cm['comment_text']) ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div style="display:flex; gap:4px; margin-top:5px;">
                            <input type="text" class="form-control comment-input" style="padding:4px; font-size:13px;" placeholder="Напиши коментар...">
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="sendComment(<?= $act['id'] ?>, this)">Прати</button>
                        </div>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endfor; ?>
        </tbody>
    </table>
</div>
<script>
const csrfToken = <?= json_encode(Security::generateCsrfToken()) ?>;
const childId = <?= $selectedChildId ?>;
const activityDate = <?= json_encode($selectedDate) ?>;
function saveSlot(timeSlot, btn) {
    const box = btn.parentElement;
    const cell = box.parentElement;
    const typeId = box.querySelector('.type-select').value;
    const desc = box.querySelector('.desc-input').value.trim();
    if (!desc) { alert('Въведете описание.'); return; }
    const formData = new FormData();
    formData.append('csrf_token', csrfToken);
    formData.append('action', 'save_activity');
    formData.append('child_id', childId);
    formData.append('activity_date', activityDate);
    formData.append('time_slot', timeSlot);
    formData.append('activity_type_id', typeId);
    formData.append('description', desc);
    fetch('api_activity.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (!data.success) { alert(data.message); return; }
            const display = cell.querySelector('.activity-display');
            display.innerHTML = '<span style="background:' + data.color_code + '; color:#fff; padding:3px 8px; border-radius:5px; font-size:13px;">' + data.type_name + '</span> <span style="margin-left:8px;">' + data.description + '</span>';
        });
}
function sendComment(actId, btn) {
    const input = btn.parentElement.querySelector('.comment-input');
    const text = input.value.trim();
    if (!text) return;
    const formData = new FormData();
    formData.append('csrf_token', csrfToken);
    formData.append('action', 'add_comment');
    formData.append('activity_id', actId);
    formData.append('comment_text', text);
    fetch('api_activity.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (!data.success) { alert(data.message); return; }
            const list = document.getElementById('comments-' + actId);
            const div = document.createElement('div');
            div.style.cssText = 'background:#f8f9fa; padding:5px 8px; border-radius:5px; margin-bottom:4px; font-size:13px;';
            div.textContent = data.author + ': ' + data.comment_text;
            list.appendChild(div);
            input.value = '';
        });
}
</script>
<?php require_once __DIR__ . '/views/footer.php'; ?>
