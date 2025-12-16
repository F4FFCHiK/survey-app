<?php
require_once __DIR__ . '/auth.php';

function render_header(string $title = 'Survey App'): void
{
    $user = current_user();
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($title) ?></title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
        <link rel="stylesheet" href="<?= path_url('style.css') ?>">
    </head>
    <body class="bg-light">
    <div class="page-wrapper">
        <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
            <div class="container">
                <a class="navbar-brand" href="<?= path_url() ?>">Survey App</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto">
                        <?php if ($user): ?>
                            <li class="nav-item"><a class="nav-link" href="<?= path_url() ?>">Главная</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= path_url('surveys.php') ?>">Опросы</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= path_url('survey_create.php') ?>">Создать опрос</a></li>
                            <?php if (is_admin()): ?>
                                <li class="nav-item"><a class="nav-link" href="<?= path_url('admin.php') ?>">Админка</a></li>
                            <?php endif; ?>
                        <?php endif; ?>
                    </ul>
                    <ul class="navbar-nav align-items-center">
                        <?php if ($user): ?>
                            <li class="nav-item"><span class="navbar-text navbar-user-email"><?= htmlspecialchars($user['email']) ?></span></li>
                            <li class="nav-item"><a class="nav-link" href="<?= path_url('logout.php') ?>">Выход</a></li>
                        <?php else: ?>
                            <li class="nav-item"><a class="nav-link" href="<?= path_url('login.php') ?>">Вход</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= path_url('register.php') ?>">Регистрация</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>
        <main class="main-content">
            <div class="container">
    <?php
}

function render_footer(): void
{
    ?>
            </div>
        </main>
        <footer class="site-footer">
            <div class="container">
                <div class="footer-content">
                    <p class="footer-text">
                        &copy; 2025 Survey App. Все права защищены.
                    </p>
                    <p class="footer-subtext">
                        Система управления опросами и анкетированием
                    </p>
                </div>
            </div>
        </footer>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
}

