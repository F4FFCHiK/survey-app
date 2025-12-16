<?php
require_once __DIR__ . '/../core/layout.php';
require_auth();

$pdo = get_db();
$surveyId = (int)($_GET['id'] ?? 0);
$userId = current_user()['id'];

// Получаем опрос
$stmt = $pdo->prepare('SELECT s.*, u.email AS author FROM surveys s JOIN users u ON s.created_by = u.id WHERE s.id = ? LIMIT 1');
$stmt->execute([$surveyId]);
$survey = $stmt->fetch();

if (!$survey) {
    http_response_code(404);
    echo 'Опрос не найден';
    exit;
}

// Проверяем, проходил ли пользователь этот опрос
$responseStmt = $pdo->prepare('SELECT id, submitted_at FROM survey_responses WHERE survey_id = ? AND user_id = ? LIMIT 1');
$responseStmt->execute([$surveyId, $userId]);
$userResponse = $responseStmt->fetch();

if (!$userResponse) {
    header('Location: ' . path_url('surveys.php') . '?error=not_responded');
    exit;
}

// Получаем вопросы опроса
$questionsStmt = $pdo->prepare('SELECT * FROM questions WHERE survey_id = ? ORDER BY sort_order ASC, id ASC');
$questionsStmt->execute([$surveyId]);
$questions = $questionsStmt->fetchAll();

$questionOptions = [];
if ($questions) {
    $qIds = array_column($questions, 'id');
    $in = implode(',', array_fill(0, count($qIds), '?'));
    $optStmt = $pdo->prepare("SELECT * FROM question_options WHERE question_id IN ($in) ORDER BY sort_order ASC, id ASC");
    $optStmt->execute($qIds);
    foreach ($optStmt->fetchAll() as $opt) {
        $questionOptions[$opt['question_id']][] = $opt;
    }
}

// Получаем ответы пользователя
$answersStmt = $pdo->prepare('SELECT a.id, a.question_id, a.answer_text FROM answers a WHERE a.response_id = ?');
$answersStmt->execute([$userResponse['id']]);
$answers = $answersStmt->fetchAll();

$answersByQuestion = [];
foreach ($answers as $a) {
    $answersByQuestion[$a['question_id']] = $a;
}

// Получаем выбранные варианты ответов
$answerOptionStmt = $pdo->prepare('
    SELECT ao.answer_id, qo.id AS option_id, qo.title AS option_title, qo.question_id
    FROM answer_options ao
    JOIN question_options qo ON qo.id = ao.option_id
    WHERE ao.answer_id IN (SELECT id FROM answers WHERE response_id = ?)
');
$answerOptionStmt->execute([$userResponse['id']]);
$selectedOptions = $answerOptionStmt->fetchAll();

$optionsByAnswer = [];
foreach ($selectedOptions as $opt) {
    $optionsByAnswer[$opt['answer_id']][] = $opt;
}

render_header('Мои ответы: ' . $survey['title']);
?>
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4 class="mb-0">Мои ответы</h4>
                <div class="text-muted"><?= htmlspecialchars($survey['title']) ?></div>
            </div>
            <a class="btn btn-outline-secondary" href="<?= path_url('surveys.php') ?>">Назад к списку</a>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="mb-0"><?= htmlspecialchars($survey['title']) ?></h5>
                    <span class="badge bg-<?= $survey['is_active'] ? 'success' : 'secondary' ?>">
                        <?= $survey['is_active'] ? 'Активен' : 'Выключен' ?>
                    </span>
                </div>
                <p class="text-muted mb-2">Автор: <?= htmlspecialchars($survey['author']) ?></p>
                <?php if ($survey['description']): ?>
                    <p class="mb-0"><?= nl2br(htmlspecialchars($survey['description'])) ?></p>
                <?php endif; ?>
                <hr>
                <p class="mb-0"><strong>Дата прохождения:</strong> <?= htmlspecialchars($userResponse['submitted_at']) ?></p>
            </div>
        </div>

        <?php if ($questions): ?>
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-4">Ваши ответы</h5>
                    <?php foreach ($questions as $i => $q): ?>
                        <div class="mb-4 pb-3 <?= $i < count($questions) - 1 ? 'border-bottom' : '' ?>">
                            <div class="d-flex align-items-start mb-2">
                                <span class="badge bg-primary me-2" style="min-width: 30px; text-align: center;"><?= $i + 1 ?></span>
                                <div class="flex-grow-1">
                                    <h6 class="mb-2"><?= htmlspecialchars($q['title']) ?></h6>
                                    <?php
                                    $answer = $answersByQuestion[$q['id']] ?? null;
                                    if ($answer):
                                        if ($q['type'] === 'text'):
                                            ?>
                                            <div class="alert alert-light border">
                                                <p class="mb-0"><?= nl2br(htmlspecialchars($answer['answer_text'] ?: 'Нет ответа')) ?></p>
                                            </div>
                                        <?php elseif ($q['type'] === 'single' || $q['type'] === 'multiple'): ?>
                                            <?php
                                            $selectedOpts = $optionsByAnswer[$answer['id']] ?? [];
                                            if ($selectedOpts):
                                                ?>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <?php foreach ($selectedOpts as $opt): ?>
                                                        <span class="badge bg-info"><?= htmlspecialchars($opt['option_title']) ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <div class="text-muted">Ответ не выбран</div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="text-muted">Ответ не предоставлен</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-warning">В опросе нет вопросов.</div>
        <?php endif; ?>
    </div>
</div>
<?php
render_footer();

