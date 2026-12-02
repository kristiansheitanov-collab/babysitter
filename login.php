<?php
require_once __DIR__ . '/src/Security.php';
require_once __DIR__ . '/src/Database.php';
Security::startSession();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Невалидна сесия (CSRF). Опитайте отново.';
    } else {
        $login = trim($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            header('Location: index.php');
            exit;
        } else {
            $error = 'Грешно потребителско име/имейл или парола.';
        }
    }
}
require_once __DIR__ . '/views/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="card-title mb-3 text-center">Вход в Грижа+</h3>
                <?php if (isset($_GET['registered'])): ?>
                    <div class="alert alert-success">Регистрацията е успешна! Моля, влезте в профила си.</div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= Security::e($error) ?></div>
                <?php endif; ?>
                <form method="POST" action="login.php">
                    <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                    <div class="mb-3">
                        <label class="form-label">Потребителско име или имейл</label>
                        <input type="text" name="login" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Парола</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Вход</button>
                </form>
                <div class="mt-3 p-2 bg-light rounded small text-muted">
                    <strong>Демо акаунти (парола: <code>password</code>):</strong><br>
                    Родител (Кристияна Шейтанова): <code>kristiyana_parent</code><br>
                    Детегледач (Симона Димитрова): <code>simona_sitter</code>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/views/footer.php'; ?>
