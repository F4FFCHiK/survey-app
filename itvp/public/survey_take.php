<?php
require_once __DIR__ . '/../core/layout.php';
require_auth();

$pdo = get_db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT s.*, u.email AS author FROM surveys s JOIN users u ON s.created_by = u.id WHERE s.id = ? LIMIT 1');
$stmt->execute([$id]);
$survey = $stmt->fetch();

if (!$survey) {
    http_response_code(404);
    echo 'Опрос не найден';
    exit;
}

if (!$survey['is_active'] && !is_admin()) {
    http_response_code(403);
    echo 'Опрос выключен';
    exit;
}

// Проверка, проходил ли пользователь уже этот опрос
$userId = current_user()['id'];
$checkStmt = $pdo->prepare('SELECT id FROM survey_responses WHERE survey_id = ? AND user_id = ? LIMIT 1');
$checkStmt->execute([$id, $userId]);
$alreadyResponded = $checkStmt->fetch();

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

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$questions) {
        $error = 'Нет вопросов для ответа.';
    } else {
        $pdo->beginTransaction();
        try {
            $respStmt = $pdo->prepare('INSERT INTO survey_responses (survey_id, user_id) VALUES (?, ?)');
            $respStmt->execute([$survey['id'], current_user()['id']]);
            $responseId = (int)$pdo->lastInsertId();

            foreach ($questions as $q) {
                $qid = $q['id'];
                $type = $q['type'];
                $answerText = null;
                $selectedOptions = [];

                if ($type === 'text') {
                    $answerText = trim($_POST['q'][$qid] ?? '');
                } elseif ($type === 'single') {
                    $optId = (int)($_POST['q'][$qid] ?? 0);
                    if ($optId) {
                        $selectedOptions = [$optId];
                    }
                } elseif ($type === 'multiple') {
                    $selectedOptions = array_map('intval', $_POST['q'][$qid] ?? []);
                }

                $ansStmt = $pdo->prepare('INSERT INTO answers (response_id, question_id, answer_text) VALUES (?, ?, ?)');
                $ansStmt->execute([$responseId, $qid, $answerText]);
                $answerId = (int)$pdo->lastInsertId();

                if ($selectedOptions) {
                    // Validate options belong to question
                    $validOpts = array_column($questionOptions[$qid] ?? [], 'id');
                    foreach ($selectedOptions as $optId) {
                        if (in_array($optId, $validOpts, true)) {
                            $linkStmt = $pdo->prepare('INSERT INTO answer_options (answer_id, option_id) VALUES (?, ?)');
                            $linkStmt->execute([$answerId, $optId]);
                        }
                    }
                }
            }

            $pdo->commit();
            // Редирект на страницу со списком опросов после успешного сохранения
            header('Location: ' . path_url('surveys.php') . '?success=1');
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            $error = 'Ошибка сохранения: ' . $e->getMessage();
        }
    }
}

render_header('Опрос: ' . $survey['title']);
?>
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h4 class="mb-0"><?= htmlspecialchars($survey['title']) ?></h4>
                    <span class="badge bg-<?= $survey['is_active'] ? 'success' : 'secondary' ?>">
                        <?= $survey['is_active'] ? 'Активен' : 'Выключен' ?>
                    </span>
                </div>
                <p class="text-muted mb-0">Автор: <?= htmlspecialchars($survey['author']) ?></p>
                <?php if ($survey['description']): ?>
                    <p class="mt-2 mb-0"><?= nl2br(htmlspecialchars($survey['description'])) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($alreadyResponded): ?>
            <div class="alert alert-warning">
                <h5 class="alert-heading">Вы уже проходили этот опрос</h5>
                <p class="mb-0">Вы не можете пройти один и тот же опрос дважды.</p>
                <hr>
                <div class="d-flex gap-2">
                    <a href="<?= path_url('survey_my_result.php?id=' . $id) ?>" class="btn btn-primary">Посмотреть мои ответы</a>
                    <a href="<?= path_url('surveys.php') ?>" class="btn btn-outline-secondary">Вернуться к списку опросов</a>
                </div>
            </div>
        <?php elseif ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php elseif ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if (!$alreadyResponded && $questions): ?>
            <form method="post" class="card">
                <div class="card-body">
                    <?php foreach ($questions as $i => $q): ?>
                        <div class="mb-3">
                            <label class="form-label fw-bold"><?= ($i + 1) ?>. <?= htmlspecialchars($q['title']) ?></label>
                            <?php if ($q['type'] === 'text'): ?>
                                <textarea class="form-control" name="q[<?= $q['id'] ?>]" rows="3"></textarea>
                            <?php elseif ($q['type'] === 'single'): ?>
                                <?php foreach ($questionOptions[$q['id']] ?? [] as $opt): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="q[<?= $q['id'] ?>]" value="<?= $opt['id'] ?>" id="q<?= $q['id'] ?>_<?= $opt['id'] ?>">
                                        <label class="form-check-label" for="q<?= $q['id'] ?>_<?= $opt['id'] ?>"><?= htmlspecialchars($opt['title']) ?></label>
                                    </div>
                                <?php endforeach; ?>
                            <?php elseif ($q['type'] === 'multiple'): ?>
                                <?php foreach ($questionOptions[$q['id']] ?? [] as $opt): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="q[<?= $q['id'] ?>][]" value="<?= $opt['id'] ?>" id="q<?= $q['id'] ?>_<?= $opt['id'] ?>">
                                        <label class="form-check-label" for="q<?= $q['id'] ?>_<?= $opt['id'] ?>"><?= htmlspecialchars($opt['title']) ?></label>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <button class="btn btn-primary" type="submit">Отправить ответы</button>
                </div>
            </form>
        <?php else: ?>
            <div class="alert alert-warning">Нет вопросов.</div>
        <?php endif; ?>
    </div>
</div>
<?php
render_footer();

