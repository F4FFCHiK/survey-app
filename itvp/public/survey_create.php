<?php
require_once __DIR__ . '/../core/layout.php';
require_auth();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $q_titles = $_POST['q_title'] ?? [];
    $q_types = $_POST['q_type'] ?? [];
    $q_options = $_POST['q_options'] ?? [];

    if (!$title) {
        $error = 'Введите название опроса.';
    } elseif (!is_array($q_titles) || count(array_filter($q_titles, 'strlen')) === 0) {
        $error = 'Добавьте хотя бы один вопрос.';
    }

    if (!$error) {
        $pdo = get_db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('INSERT INTO surveys (title, description, created_by) VALUES (?, ?, ?)');
            $stmt->execute([$title, $description ?: null, current_user()['id']]);
            $surveyId = (int)$pdo->lastInsertId();

            foreach ($q_titles as $idx => $qTitle) {
                $qTitle = trim($qTitle);
                if ($qTitle === '') {
                    continue;
                }
                $type = $q_types[$idx] ?? 'text';
                if (!in_array($type, ['text', 'single', 'multiple'], true)) {
                    $type = 'text';
                }
                $stmtQ = $pdo->prepare('INSERT INTO questions (survey_id, title, type, sort_order) VALUES (?, ?, ?, ?)');
                $stmtQ->execute([$surveyId, $qTitle, $type, $idx]);
                $questionId = (int)$pdo->lastInsertId();

                if ($type !== 'text') {
                    $optsRaw = $q_options[$idx] ?? '';
                    $opts = array_filter(array_map('trim', explode(',', $optsRaw)), 'strlen');
                    foreach ($opts as $optIdx => $optTitle) {
                        $stmtOpt = $pdo->prepare('INSERT INTO question_options (question_id, title, sort_order) VALUES (?, ?, ?)');
                        $stmtOpt->execute([$questionId, $optTitle, $optIdx]);
                    }
                }
            }
            $pdo->commit();
            // Редирект на страницу со списком опросов после успешного создания
            header('Location: ' . path_url('surveys.php') . '?created=1');
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            $error = 'Ошибка сохранения: ' . $e->getMessage();
        }
    }
}

render_header('Создать опрос');
?>
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="card-title mb-0">Новый опрос</h5>
                    <a class="btn btn-outline-secondary btn-sm" href="<?= path_url('surveys.php') ?>">Назад к списку</a>
                </div>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php elseif ($success): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                <form method="post" id="survey-form" novalidate>
                    <div class="mb-3">
                        <label class="form-label">Название</label>
                        <input class="form-control" type="text" name="title" required value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Описание</label>
                        <textarea class="form-control" name="description" rows="3"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="mb-0">Вопросы</h6>
                        <button class="btn btn-sm btn-outline-primary" type="button" id="add-question">Добавить вопрос</button>
                    </div>

                    <div id="questions-container">
                        <!-- question blocks -->
                    </div>

                    <button class="btn btn-success mt-3" type="submit">Сохранить опрос</button>
                </form>
            </div>
        </div>
    </div>
</div>

<template id="question-template">
    <div class="card mb-3 question-block">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong>Вопрос</strong>
                <button type="button" class="btn btn-sm btn-outline-danger remove-question">Удалить</button>
            </div>
            <div class="mb-2">
                <input class="form-control" type="text" name="q_title[]" placeholder="Текст вопроса" required>
            </div>
            <div class="row g-2">
                <div class="col-md-4">
                    <select class="form-select question-type" name="q_type[]">
                        <option value="text">Текстовый ответ</option>
                        <option value="single">Один вариант</option>
                        <option value="multiple">Несколько вариантов</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <input class="form-control options-input d-none" type="text" name="q_options[]" placeholder="Варианты через запятую">
                    <div class="form-text options-hint d-none">Для типов "один/несколько вариантов".</div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
    const container = document.getElementById('questions-container');
    const tpl = document.getElementById('question-template');
    const addBtn = document.getElementById('add-question');

    function addQuestion(prefill = null) {
        const node = tpl.content.cloneNode(true);
        const block = node.querySelector('.question-block');
        const typeSelect = node.querySelector('.question-type');
        const optionsInput = node.querySelector('.options-input');
        const optionsHint = node.querySelector('.options-hint');
        const titleInput = node.querySelector('input[name="q_title[]"]');

        function toggleOptions() {
            const type = typeSelect.value;
            const needsOptions = type === 'single' || type === 'multiple';
            optionsInput.classList.toggle('d-none', !needsOptions);
            optionsHint.classList.toggle('d-none', !needsOptions);
            if (!needsOptions) optionsInput.value = '';
        }

        typeSelect.addEventListener('change', toggleOptions);
        block.querySelector('.remove-question').addEventListener('click', () => block.remove());

        if (prefill) {
            titleInput.value = prefill.title || '';
            typeSelect.value = prefill.type || 'text';
            optionsInput.value = prefill.options || '';
        }

        toggleOptions();
        container.appendChild(node);
    }

    addBtn.addEventListener('click', () => addQuestion());

    // add one default question if none present
    addQuestion();
</script>
<?php
render_footer();

