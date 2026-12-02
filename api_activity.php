<?php
require_once __DIR__ . '/src/Security.php';
require_once __DIR__ . '/src/Database.php';
Security::startSession();
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Нямате достъп.']);
    exit;
}
if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Невалиден CSRF токен.']);
    exit;
}
$pdo = Database::getConnection();
$userId = $_SESSION['user_id'];
$role = $_SESSION['role'];
$action = $_POST['action'] ?? '';
if ($action === 'save_activity') {
    if ($role !== 'babysitter') {
        echo json_encode(['success' => false, 'message' => 'Само детегледач може да записва активности.']);
        exit;
    }
    $childId = (int)($_POST['child_id'] ?? 0);
    $date = $_POST['activity_date'] ?? '';
    $timeSlot = $_POST['time_slot'] ?? '';
    $typeId = (int)($_POST['activity_type_id'] ?? 0);
    $desc = trim($_POST['description'] ?? '');
    if ($desc === '' || $typeId <= 0 || $date === '' || $timeSlot === '') {
        echo json_encode(['success' => false, 'message' => 'Попълнете вид активност и описание.']);
        exit;
    }
    $perm = $pdo->prepare("SELECT c.parent_id, c.full_name FROM children c JOIN parent_babysitter pb ON c.parent_id = pb.parent_id WHERE c.id = ? AND pb.babysitter_id = ? AND pb.status = 'accepted'");
    $perm->execute([$childId, $userId]);
    $child = $perm->fetch();
    if (!$child) {
        echo json_encode(['success' => false, 'message' => 'Нямате права за това дете.']);
        exit;
    }
    $check = $pdo->prepare("SELECT id, activity_date FROM activities WHERE child_id = ? AND activity_date = ? AND time_slot = ?");
    $check->execute([$childId, $date, $timeSlot]);
    $existing = $check->fetch();
    if ($existing) {
        if ($existing['activity_date'] !== date('Y-m-d')) {
            echo json_encode(['success' => false, 'message' => 'Можете да редактирате записи само до края на същия ден!']);
            exit;
        }
        $upd = $pdo->prepare("UPDATE activities SET activity_type_id = ?, description = ?, babysitter_id = ? WHERE id = ?");
        $upd->execute([$typeId, $desc, $userId, $existing['id']]);
        $actId = $existing['id'];
    } else {
        $ins = $pdo->prepare("INSERT INTO activities (child_id, babysitter_id, activity_type_id, activity_date, time_slot, description) VALUES (?, ?, ?, ?, ?, ?)");
        $ins->execute([$childId, $userId, $typeId, $date, $timeSlot, $desc]);
        $actId = $pdo->lastInsertId();
    }
    $notif = $pdo->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)");
    $notif->execute([$child['parent_id'], "Нова/обновена активност за {$child['full_name']} ({$date} в " . substr($timeSlot, 0, 5) . ")", "calendar.php?child_id={$childId}&date={$date}"]);
    $tStmt = $pdo->prepare("SELECT name, color_code FROM activity_types WHERE id = ?");
    $tStmt->execute([$typeId]);
    $typeInfo = $tStmt->fetch();
    echo json_encode(['success' => true, 'activity_id' => $actId, 'type_name' => $typeInfo['name'], 'color_code' => $typeInfo['color_code'], 'description' => $desc]);
    exit;
}
if ($action === 'add_comment') {
    $actId = (int)($_POST['activity_id'] ?? 0);
    $text = trim($_POST['comment_text'] ?? '');
    if ($text === '' || $actId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Коментарът не може да е празен.']);
        exit;
    }
    $stmt = $pdo->prepare("SELECT a.id, a.child_id, a.activity_date, a.babysitter_id, c.parent_id FROM activities a JOIN children c ON a.child_id = c.id WHERE a.id = ?");
    $stmt->execute([$actId]);
    $act = $stmt->fetch();
    if (!$act) {
        echo json_encode(['success' => false, 'message' => 'Активността не е намерена.']);
        exit;
    }
    $ins = $pdo->prepare("INSERT INTO comments (activity_id, user_id, comment_text) VALUES (?, ?, ?)");
    $ins->execute([$actId, $userId, $text]);
    $targetUser = ($role === 'parent') ? $act['babysitter_id'] : $act['parent_id'];
    $notif = $pdo->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)");
    $notif->execute([$targetUser, "Нов коментар от " . $_SESSION['full_name'], "calendar.php?child_id={$act['child_id']}&date={$act['activity_date']}"]);
    echo json_encode(['success' => true, 'author' => $_SESSION['full_name'], 'comment_text' => $text, 'created_at' => date('H:i')]);
    exit;
}
