<?php
require_once __DIR__ . '/src/Security.php';
require_once __DIR__ . '/src/Database.php';
Security::startSession();

$errors = [];
$old = ['full_name' => '', 'address' => '', 'phone' => '', 'role' => 'parent', 'username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Невалидна сесия (CSRF). Опитайте отново.';
    } else {
        $old['full_name'] = trim($_POST['full_name'] ?? '');
        $old['address']   = trim($_POST['address'] ?? '');
        $old['phone']     = trim($_POST['phone'] ?? '');
        $old['role']      = $_POST['role'] ?? '';
        $old['username']  = trim($_POST['username'] ?? '');
        $old['email']     = trim($_POST['email'] ?? '');
        $password         = $_POST['password'] ?? '';

        if ($old['full_name'] === '' || $old['address'] === '' || $old['phone'] === '' || $old['username'] === '') {
            $errors[] = 'Всички полета са задължителни.';
        }
        if (!in_array($old['role'], ['parent', 'babysitter'], true)) {
            $errors[] = 'Изберете валидна роля.';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Въведете валиден имейл адрес.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Паролата трябва да бъде поне 8 знака.';
        }

        if (empty($errors)) {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$old['username'], $old['email']]);

            if ($stmt->fetch()) {
                $errors[] = 'Потребителското име или имейлът вече съществуват.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insert = $pdo->prepare(
                    "INSERT INTO users (full_name, address, phone, role, username, email, password_hash) 
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                );
                $insert->execute([
                    $old['full_name'], $old['address'], $old['phone'],
                    $old['role'], $old['username'], $old['email'], $hash
                ]);

                header('Location: login.php?registered=1');
                exit;
            }
        }
    }
}

require_once __DIR__ . '/views/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="card-title mb-3 text-center">Регистрация</h3>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $err): ?>
                                <li><?= Security::e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="register.php">
                    <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">

                    <div class="mb-3">
                        <label class="form-label">Аз съм:</label>
                        <select name="role" class="form-select" required>
                            <option value="parent" <?= $old['role'] === 'parent' ? 'selected' : '' ?>>Родител</option>
                            <option value="babysitter" <?= $old['role'] === 'babysitter' ? 'selected' : '' ?>>Детегледач(ка)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Три имена</label>
                        <input type="text" name="full_name" class="form-control" value="<?= Security::e($old['full_name']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Адрес</label>
                        <input type="text" name="address" class="form-control" value="<?= Security::e($old['address']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Телефон за контакт</label>
                        <input type="text" name="phone" class="form-control" value="<?= Security::e($old['phone']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Потребителско име</label>
                        <input type="text" name="username" class="form-control" value="<?= Security::e($old['username']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Електронна поща</label>
                        <input type="email" name="email" class="form-control" value="<?= Security::e($old['email']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Парола (поне 8 знака)</label>
                        <input type="password" name="password" class="form-control" minlength="8" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Създай акаунт</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/views/footer.php'; ?>
