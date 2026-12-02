<?php
require_once __DIR__ . '/src/Security.php';
require_once __DIR__ . '/src/Database.php';
Security::requireLogin();

$pdo = Database::getConnection();
$userId = $_SESSION['user_id'];
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Невалидна сесия.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $address  = trim($_POST['address'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $newPass  = $_POST['new_password'] ?? '';

        if ($fullName === '' || $address === '' || $phone === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Моля, попълнете коректно всички полета.';
        } elseif ($newPass !== '' && strlen($newPass) < 8) {
            $error = 'Новата парола трябва да е поне 8 знака.';
        } else {
            if ($newPass !== '') {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, address = ?, phone = ?, email = ?, password_hash = ? WHERE id = ?");
                $stmt->execute([$fullName, $address, $phone, $email, $hash, $userId]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, address = ?, phone = ?, email = ? WHERE id = ?");
                $stmt->execute([$fullName, $address, $phone, $email, $userId]);
            }
            $_SESSION['full_name'] = $fullName;
            $success = 'Данните са обновени успешно.';
        }
    }
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

require_once __DIR__ . '/views/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="mb-3">Моят профил</h3>

                <?php if ($success): ?><div class="alert alert-success"><?= Security::e($success) ?></div><?php endif; ?>
                <?php if ($error): ?><div class="alert alert-danger"><?= Security::e($error) ?></div><?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">

                    <div class="mb-3">
                        <label class="form-label">Потребителско име (не се променя)</label>
                        <input type="text" class="form-control" value="<?= Security::e($user['username']) ?>" disabled>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Три имена</label>
                        <input type="text" name="full_name" class="form-control" value="<?= Security::e($user['full_name']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Адрес</label>
                        <input type="text" name="address" class="form-control" value="<?= Security::e($user['address']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Телефон</label>
                        <input type="text" name="phone" class="form-control" value="<?= Security::e($user['phone']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Имейл</label>
                        <input type="email" name="email" class="form-control" value="<?= Security::e($user['email']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Нова парола (оставете празно, ако не искате смяна)</label>
                        <input type="password" name="new_password" class="form-control" minlength="8">
                    </div>

                    <button type="submit" class="btn btn-primary">Запази промените</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/views/footer.php'; ?>
