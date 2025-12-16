<?php
require_once __DIR__ . '/../core/layout.php';
require_auth();

$pdo = get_db();
$id = (int)($_GET['id'] ?? 0);
$userId = current_user()['id'];
$isAdmin = is_admin();

$stmt = $pdo->prepare('SELECT s.*, u.email AS author FROM surveys s JOIN users u ON s.created_by = u.id WHERE s.id = ? LIMIT 1');
$stmt->execute([$id]);
$survey = $stmt->fetch();

if (!$survey) {
    http_response_code(404);
    echo 'Опрос не найден';
    exit;
}

// Проверяем права доступа: админ или создатель опроса
if (!$isAdmin && $survey['created_by'] != $userId) {
    http_response_code(403);
    echo 'Доступ запрещен. Вы можете просматривать результаты только своих опросов.';
    exit;
}

$questionsStmt = $pdo->prepare('SELECT * FROM questions WHERE survey_id = ? ORDER BY sort_order ASC, id ASC');
$questionsStmt->execute([$id]);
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

$cntStmt = $pdo->prepare('SELECT COUNT(*) FROM survey_responses WHERE survey_id = ?');
$cntStmt->execute([$id]);
$totalResponses = (int)$cntStmt->fetchColumn();

$optionStats = [];
foreach ($questions as $q) {
    if ($q['type'] === 'text') {
        continue;
    }
    $statStmt = $pdo->prepare('
        SELECT qo.id, qo.title, COUNT(ao.option_id) AS cnt
        FROM question_options qo
        LEFT JOIN answer_options ao ON ao.option_id = qo.id
        LEFT JOIN answers a ON a.id = ao.answer_id
        LEFT JOIN survey_responses sr ON sr.id = a.response_id
        WHERE qo.question_id = ? AND sr.survey_id = ?
        GROUP BY qo.id, qo.title
        ORDER BY qo.sort_order ASC
    ');
    $statStmt->execute([$q['id'], $survey['id']]);
    $optionStats[$q['id']] = $statStmt->fetchAll();
}

$responsesStmt = $pdo->prepare('SELECT sr.id, sr.submitted_at, u.email FROM survey_responses sr LEFT JOIN users u ON sr.user_id = u.id WHERE sr.survey_id = ? ORDER BY sr.submitted_at DESC');
$responsesStmt->execute([$survey['id']]);
$responses = $responsesStmt->fetchAll();

$answersStmt = $pdo->prepare('SELECT a.id, a.response_id, a.question_id, a.answer_text FROM answers a WHERE a.response_id IN (SELECT id FROM survey_responses WHERE survey_id = ?)');
$answersStmt->execute([$survey['id']]);
$answers = $answersStmt->fetchAll();

$answersByResponse = [];
foreach ($answers as $a) {
    $answersByResponse[$a['response_id']][$a['question_id']] = $a;
}

$answerOptionStmt = $pdo->prepare('
    SELECT ao.answer_id, qo.title
    FROM answer_options ao
    JOIN question_options qo ON qo.id = ao.option_id
    WHERE ao.answer_id IN (SELECT a.id FROM answers a JOIN survey_responses sr ON sr.id = a.response_id WHERE sr.survey_id = ?)
');
$answerOptionStmt->execute([$survey['id']]);
$aoRows = $answerOptionStmt->fetchAll();

$aoByAnswer = [];
foreach ($aoRows as $row) {
    $aoByAnswer[$row['answer_id']][] = $row['title'];
}

render_header('Результаты: ' . $survey['title']);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0">Результаты опроса</h4>
        <div class="text-muted"><?= htmlspecialchars($survey['title']) ?></div>
        <div class="text-muted">Автор: <?= htmlspecialchars($survey['author']) ?></div>
    </div>
    <a class="btn btn-outline-secondary" href="<?= path_url('surveys.php') ?>">Назад</a>
</div>

<div class="card mb-3">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div>
            <div class="fw-bold">Всего ответов: <?= $totalResponses ?></div>
            <div class="text-muted">Опрос <?= $survey['is_active'] ? 'активен' : 'выключен' ?></div>
        </div>
    </div>
<?php if ($questions): ?>
    <div class="card-body border-top">
        <?php foreach ($questions as $q): ?>
            <div class="mb-3">
                <div class="fw-bold mb-1"><?= htmlspecialchars($q['title']) ?> <small class="text-muted">(<?= $q['type'] ?>)</small></div>
                <?php if ($q['type'] === 'text'): ?>
                    <div class="text-muted">Открытые ответы. См. детальный список ниже.</div>
                <?php else: ?>
                    <?php foreach ($optionStats[$q['id']] ?? [] as $row): ?>
                        <div><?= htmlspecialchars($row['title']) ?> — <strong><?= (int)$row['cnt'] ?></strong></div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
</div>

<?php if ($responses): ?>
    <div class="card">
        <div class="card-body">
            <h5 class="card-title">Детальные ответы</h5>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                    <tr>
                        <th>Ответ</th>
                        <th>Email</th>
                        <th>Дата</th>
                        <th>Данные</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($responses as $resp): ?>
                        <tr>
                            <td>#<?= $resp['id'] ?></td>
                            <td><?= htmlspecialchars($resp['email'] ?? 'гость') ?></td>
                            <td><?= htmlspecialchars($resp['submitted_at']) ?></td>
                            <td>
                                <?php foreach ($questions as $q): ?>
                                    <?php $ans = $answersByResponse[$resp['id']][$q['id']] ?? null; ?>
                                    <div>
                                        <strong><?= htmlspecialchars($q['title']) ?>:</strong>
                                        <?php if (!$ans): ?>
                                            <span class="text-muted">—</span>
                                        <?php else: ?>
                                            <?php
                                            if ($q['type'] === 'text') {
                                                echo htmlspecialchars($ans['answer_text'] ?? '');
                                            } else {
                                                $opts = $aoByAnswer[$ans['id']] ?? [];
                                                echo htmlspecialchars(implode(', ', $opts));
                                            }
                                            ?>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-info">Ответов пока нет.</div>
<?php endif; ?>
<?php
render_footer();

