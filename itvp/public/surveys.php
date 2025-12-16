<?php
require_once __DIR__ . '/../core/layout.php';
require_auth();

$pdo = get_db();
$isAdmin = is_admin();

if ($isAdmin && isset($_GET['toggle'])) {
    $surveyId = (int)$_GET['toggle'];
    $stmt = $pdo->prepare('UPDATE surveys SET is_active = NOT is_active WHERE id = ?');
    $stmt->execute([$surveyId]);
    header('Location: ' . path_url('surveys.php'));
    exit;
}

// Определяем фильтр: все опросы для админа, только активные для обычных пользователей
// Но также показываем неактивные опросы, созданные самим пользователем
$userId = current_user()['id'];
if ($isAdmin) {
    $query = 'SELECT s.id, s.title, s.description, s.is_active, s.created_at, s.created_by, u.email AS author FROM surveys s JOIN users u ON s.created_by = u.id ORDER BY s.created_at DESC';
    $surveys = $pdo->query($query)->fetchAll();
} else {
    $query = 'SELECT s.id, s.title, s.description, s.is_active, s.created_at, s.created_by, u.email AS author FROM surveys s JOIN users u ON s.created_by = u.id WHERE s.is_active = 1 OR s.created_by = ? ORDER BY s.created_at DESC';
    $stmt = $pdo->prepare($query);
    $stmt->execute([$userId]);
    $surveys = $stmt->fetchAll();
}

// Проверяем, какие опросы уже пройдены текущим пользователем
$respondedStmt = $pdo->prepare('SELECT survey_id FROM survey_responses WHERE user_id = ?');
$respondedStmt->execute([$userId]);
$respondedSurveyIds = array_column($respondedStmt->fetchAll(), 'survey_id');

render_header('Опросы');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Опросы</h4>
    <a class="btn btn-primary" href="<?= path_url('survey_create.php') ?>">Создать опрос</a>
</div>

<?php if (isset($_GET['success']) && $_GET['success'] == '1'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <strong>Успешно!</strong> Ваши ответы сохранены. Спасибо за участие!
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (isset($_GET['created']) && $_GET['created'] == '1'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <strong>Успешно!</strong> Опрос успешно создан.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (!$surveys): ?>
    <div class="alert alert-info">Опросы отсутствуют.</div>
<?php endif; ?>

<div class="row">
    <?php foreach ($surveys as $survey): ?>
        <div class="col-md-6 mb-3">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title mb-2"><?= htmlspecialchars($survey['title']) ?></h5>
                    <p class="text-muted mb-2">
                        Автор: <?= htmlspecialchars($survey['author']) ?>
                        <?php if (isset($survey['created_by']) && $survey['created_by'] == $userId): ?>
                            <span class="badge bg-secondary ms-2">Мой опрос</span>
                        <?php endif; ?>
                    </p>
                    <p class="card-text flex-grow-1"><?= nl2br(htmlspecialchars($survey['description'] ?? '')) ?></p>
                    <div class="mt-3 pt-3 border-top">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex gap-2 align-items-center">
                                <span class="badge bg-<?= $survey['is_active'] ? 'success' : 'secondary' ?>">
                                    <?= $survey['is_active'] ? 'Активен' : 'Выключен' ?>
                                </span>
                                <?php if (in_array($survey['id'], $respondedSurveyIds)): ?>
                                    <span class="badge bg-info">Пройден</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="d-flex survey-actions mt-2">
                            <?php if (!in_array($survey['id'], $respondedSurveyIds)): ?>
                                <a class="btn btn-sm btn-survey-go" href="<?= path_url('survey_take.php?id=' . $survey['id']) ?>">Пройти</a>
                            <?php else: ?>
                                <a class="btn btn-sm btn-outline-primary" href="<?= path_url('survey_my_result.php?id=' . $survey['id']) ?>">Мои ответы</a>
                            <?php endif; ?>
                            <?php if ($isAdmin || (isset($survey['created_by']) && $survey['created_by'] == $userId)): ?>
                                <a class="btn btn-sm btn-survey-results" href="<?= path_url('survey_results.php?id=' . $survey['id']) ?>">Результаты</a>
                                <?php if ($isAdmin): ?>
                                    <a class="btn btn-sm btn-survey-status" href="<?= path_url('surveys.php?toggle=' . $survey['id']) ?>">Статус</a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php
render_footer();

