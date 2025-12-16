<?php
require_once __DIR__ . '/../core/layout.php';
require_auth();

render_header('Главная');
$user = current_user();
?>
<div class="card">
    <div class="card-body">
        <h5 class="card-title mb-3">Добро пожаловать, <?= htmlspecialchars($user['name']) ?>!</h5>
        <p class="card-text">Создавайте опросы и собирайте ответы. Проходите опросы других пользователей и просматривайте свои результаты.</p>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary" href="<?= path_url('survey_create.php') ?>">Создать опрос</a>
            <a class="btn btn-outline-primary" href="<?= path_url('surveys.php') ?>">Список опросов</a>
            <?php if (is_admin()): ?>
                <a class="btn btn-outline-secondary" href="<?= path_url('admin.php') ?>">Админка пользователей</a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
render_footer();

