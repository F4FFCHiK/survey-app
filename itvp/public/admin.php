<?php
require_once __DIR__ . '/../core/layout.php';
require_admin();

$pdo = get_db();
$currentUserId = current_user()['id'];
$error = '';
$success = '';

// Обработка удаления пользователя
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['delete'])) {
    $deleteUserId = (int)$_GET['delete'];
    
    if ($deleteUserId === $currentUserId) {
        $error = 'Вы не можете удалить самого себя.';
    } elseif ($deleteUserId <= 0) {
        $error = 'Неверный ID пользователя.';
    } else {
        // Проверяем, существует ли пользователь
        $checkStmt = $pdo->prepare('SELECT id, role FROM users WHERE id = ? LIMIT 1');
        $checkStmt->execute([$deleteUserId]);
        $userToDelete = $checkStmt->fetch();
        
        if (!$userToDelete) {
            $error = 'Пользователь не найден.';
        } else {
            $pdo->beginTransaction();
            try {
                // Удаляем связанные данные пользователя
                // 1. Удаляем ответы на опросы (survey_responses)
                $responseIdsStmt = $pdo->prepare('SELECT id FROM survey_responses WHERE user_id = ?');
                $responseIdsStmt->execute([$deleteUserId]);
                $responseIds = array_column($responseIdsStmt->fetchAll(), 'id');
                
                if ($responseIds) {
                    // Удаляем связи с вариантами ответов (answer_options)
                    $placeholders = implode(',', array_fill(0, count($responseIds), '?'));
                    $answerIdsStmt = $pdo->prepare("SELECT id FROM answers WHERE response_id IN ($placeholders)");
                    $answerIdsStmt->execute($responseIds);
                    $answerIds = array_column($answerIdsStmt->fetchAll(), 'id');
                    
                    if ($answerIds) {
                        $answerPlaceholders = implode(',', array_fill(0, count($answerIds), '?'));
                        $pdo->prepare("DELETE FROM answer_options WHERE answer_id IN ($answerPlaceholders)")->execute($answerIds);
                    }
                    
                    // Удаляем ответы (answers)
                    $pdo->prepare("DELETE FROM answers WHERE response_id IN ($placeholders)")->execute($responseIds);
                    
                    // Удаляем записи о прохождении опросов (survey_responses)
                    $pdo->prepare("DELETE FROM survey_responses WHERE id IN ($placeholders)")->execute($responseIds);
                }
                
                // 2. Для опросов, созданных пользователем, удаляем опросы и все связанные данные
                $surveysStmt = $pdo->prepare('SELECT id FROM surveys WHERE created_by = ?');
                $surveysStmt->execute([$deleteUserId]);
                $surveyIds = array_column($surveysStmt->fetchAll(), 'id');
                
                if ($surveyIds) {
                    foreach ($surveyIds as $surveyId) {
                        // Получаем ID вопросов
                        $questionsStmt = $pdo->prepare('SELECT id FROM questions WHERE survey_id = ?');
                        $questionsStmt->execute([$surveyId]);
                        $questionIds = array_column($questionsStmt->fetchAll(), 'id');
                        
                        if ($questionIds) {
                            // Удаляем варианты вопросов
                            $qPlaceholders = implode(',', array_fill(0, count($questionIds), '?'));
                            $pdo->prepare("DELETE FROM question_options WHERE question_id IN ($qPlaceholders)")->execute($questionIds);
                        }
                        
                        // Удаляем вопросы
                        $pdo->prepare('DELETE FROM questions WHERE survey_id = ?')->execute([$surveyId]);
                        
                        // Удаляем ответы на опрос
                        $responseIdsForSurveyStmt = $pdo->prepare('SELECT id FROM survey_responses WHERE survey_id = ?');
                        $responseIdsForSurveyStmt->execute([$surveyId]);
                        $responseIdsForSurvey = array_column($responseIdsForSurveyStmt->fetchAll(), 'id');
                        
                        if ($responseIdsForSurvey) {
                            $respPlaceholders = implode(',', array_fill(0, count($responseIdsForSurvey), '?'));
                            $answerIdsForSurveyStmt = $pdo->prepare("SELECT id FROM answers WHERE response_id IN ($respPlaceholders)");
                            $answerIdsForSurveyStmt->execute($responseIdsForSurvey);
                            $answerIdsForSurvey = array_column($answerIdsForSurveyStmt->fetchAll(), 'id');
                            
                            if ($answerIdsForSurvey) {
                                $ansPlaceholders = implode(',', array_fill(0, count($answerIdsForSurvey), '?'));
                                $pdo->prepare("DELETE FROM answer_options WHERE answer_id IN ($ansPlaceholders)")->execute($answerIdsForSurvey);
                            }
                            
                            $pdo->prepare("DELETE FROM answers WHERE response_id IN ($respPlaceholders)")->execute($responseIdsForSurvey);
                            $pdo->prepare("DELETE FROM survey_responses WHERE id IN ($respPlaceholders)")->execute($responseIdsForSurvey);
                        }
                        
                        // Удаляем опрос
                        $pdo->prepare('DELETE FROM surveys WHERE id = ?')->execute([$surveyId]);
                    }
                }
                
                // 3. Удаляем самого пользователя
                $deleteStmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
                $deleteStmt->execute([$deleteUserId]);
                
                $pdo->commit();
                $success = 'Пользователь успешно удален.';
            } catch (Throwable $e) {
                $pdo->rollBack();
                $error = 'Ошибка при удалении: ' . $e->getMessage();
            }
        }
    }
}

$users = $pdo->query('SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC')->fetchAll();

render_header('Админка — пользователи');
?>
<div class="card">
    <div class="card-body">
        <h5 class="card-title mb-3">Пользователи</h5>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Имя</th>
                    <th>Email</th>
                    <th>Роль</th>
                    <th>Создан</th>
                    <th>Действия</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= htmlspecialchars($u['id']) ?></td>
                        <td><?= htmlspecialchars($u['name']) ?></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td><span class="badge bg-<?= $u['role'] === 'admin' ? 'primary' : 'secondary' ?>"><?= htmlspecialchars($u['role']) ?></span></td>
                        <td><?= htmlspecialchars($u['created_at']) ?></td>
                        <td>
                            <?php if ($u['id'] != $currentUserId): ?>
                                <a href="<?= path_url('admin.php?delete=' . $u['id']) ?>" 
                                   class="btn btn-sm btn-outline-danger" 
                                   onclick="return confirm('Вы уверены, что хотите удалить пользователя <?= htmlspecialchars(addslashes($u['name'])) ?> (<?= htmlspecialchars(addslashes($u['email'])) ?>)?\n\nЭто действие удалит все опросы и ответы пользователя и не может быть отменено!');">
                                    Удалить
                                </a>
                            <?php else: ?>
                                <span class="text-muted">Вы</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php
render_footer();

