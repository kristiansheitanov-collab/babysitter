<?php
require_once __DIR__ . '/src/Security.php';
Security::startSession();
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'parent') {
        header('Location: parent_dashboard.php');
    } else {
        header('Location: sitter_dashboard.php');
    }
    exit;
}
require_once __DIR__ . '/views/header.php';
?>
<div class="p-5 mb-4 bg-white rounded-3 shadow-sm text-center">
    <div class="container-fluid py-4">
        <h1 class="display-5 fw-bold" style="color:#0f766e;">Грижа+ | Дневник на детето</h1>
        <p class="col-md-8 fs-5 mx-auto text-muted mt-3">
            Сигурна уеб среда за връзка между родители и детегледачи. Следете дневния режим, храненето, съня и приема на лекарства в реално време.
        </p>
        <div class="d-grid gap-2 d-sm-flex justify-content-sm-center mt-4">
            <a href="register.php" class="btn btn-primary btn-lg px-4">Регистрация</a>
            <a href="login.php" class="btn btn-outline-secondary btn-lg px-4">Вход в системата</a>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/views/footer.php'; ?>
