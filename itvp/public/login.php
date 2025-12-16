<?php
require_once __DIR__ . '/../core/layout.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        if (login($email, $password)) {
            header('Location: ' . path_url());
            exit;
        }
        $error = 'Неверный email или пароль.';
    } else {
        $error = 'Заполните все поля.';
    }
}

render_header('Вход');
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-3">Вход</h5>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <form method="post" novalidate>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" type="email" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Пароль</label>
                        <input class="form-control" type="password" id="password" name="password" required>
                    </div>
                    <button class="btn btn-primary" type="submit">Войти</button>
                    <a class="btn btn-link" href="<?= path_url('register.php') ?>">Регистрация</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?php
render_footer();

