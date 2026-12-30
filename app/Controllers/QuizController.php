<?php
/**
 * Online MCQ & CBT Quiz Controller (Google Forms Style)
 * Handles Admin / Teacher / Master quiz building, bulk imports, question bank,
 * responses & analytics, CSV marksheet export, and Student timed/untimed exam runner.
 * NVTI Baddegama National Diploma Portal
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Helpers/Auth.php';
require_once __DIR__ . '/../Helpers/Csrf.php';
require_once __DIR__ . '/../Helpers/Flash.php';
require_once __DIR__ . '/../Helpers/Sanitizer.php';
require_once __DIR__ . '/../Helpers/Uploader.php';
require_once __DIR__ . '/../Helpers/QuizManager.php';

class QuizController {

    private function requireStaff(): array {
        Auth::requireRole(['master', 'admin', 'teacher']);
        return [(int)Auth::id(), (string)Auth::role()];
    }

    private function requireQuizAccess(int $quizId): array {
        [$uid, $role] = $this->requireStaff();
        $quiz = QuizManager::getQuizById($quizId);
        if (!$quiz || !QuizManager::canManageQuiz($quiz, $uid, $role)) {
            Flash::error("Quiz not found or you do not have permission to manage it.");
            header("Location: index.php?page=quiz_manage");
            exit;
        }
        return [$quiz, $uid, $role];
    }

    private function requireStudentPage(): int {
        Auth::requireRole('student');
        if (!QuizManager::isEnabled()) {
            Flash::warning("Online MCQ & CBT Quizzes are currently disabled by the Master Controller.");
            header("Location: index.php?page=student_dashboard");
            exit;
        }
        return (int)Auth::id();
    }

    private function json(array $data, int $status = 200): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /* =====================================================================
       STAFF / ADMIN / TEACHER / MASTER QUIZ MANAGEMENT
       ===================================================================== */

    public function manage(): void {
        [$uid, $role] = $this->requireStaff();
        QuizManager::ensureSchema();
        $db = Database::getConnection();

        $filters = [
            'status'     => trim((string)($_GET['status'] ?? '')),
            'subject_id' => trim((string)($_GET['subject_id'] ?? '')),
            'class_id'   => trim((string)($_GET['class_id'] ?? '')),
            'search'     => trim((string)($_GET['search'] ?? '')),
        ];

        $quizzes = QuizManager::getQuizzesForStaff($uid, $role, $filters);
        $classes = $db->query("
            SELECT c.id, c.class_name, c.status,
                   (SELECT COUNT(*) FROM student_profiles sp WHERE sp.class_id = c.id) AS student_count
            FROM classes c
            ORDER BY (c.status = 'active') DESC, c.id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
        $subjects = $db->query("SELECT id, subject_code, subject_name FROM subjects ORDER BY subject_code ASC, subject_name ASC")->fetchAll(PDO::FETCH_ASSOC);

        $pageTitle = "Online MCQ & CBT Quizzes";
        require_once __DIR__ . '/../Views/quiz/manage.php';
    }

    public function saveQuiz(): void {
        Csrf::checkOrAbort();
        [$uid, $role] = $this->requireStaff();

        $res = QuizManager::saveQuiz($_POST, $uid, $role);
        if (!$res['ok']) {
            Flash::error($res['error'] ?? 'Could not save quiz.');
            $backId = (int)($_POST['quiz_id'] ?? 0);
            $dest = ($backId > 0 && !empty($_POST['return_to_builder']))
                ? ("index.php?page=quiz_builder&id=" . $backId)
                : "index.php?page=quiz_manage";
            header("Location: {$dest}");
            exit;
        }

        $qid = (int)$res['quiz_id'];
        if (!empty($res['is_new'])) {
            Auth::logAudit($uid, 'QUIZ_CREATE', "Created quiz #{$qid}: " . trim((string)($_POST['title'] ?? '')));
            Flash::success("Quiz created! Now add questions or bulk-import from CSV / paste text.");
            header("Location: index.php?page=quiz_builder&id={$qid}");
            exit;
        }

        Auth::logAudit($uid, 'QUIZ_UPDATE', "Updated quiz #{$qid}: " . trim((string)($_POST['title'] ?? '')));
        Flash::success("Quiz settings updated successfully.");
        $dest = !empty($_POST['return_to_builder'])
            ? "index.php?page=quiz_builder&id={$qid}"
            : "index.php?page=quiz_manage";
        header("Location: {$dest}");
        exit;
    }

    public function builder(): void {
        $quizId = (int)($_GET['id'] ?? 0);
        [$quiz, $uid, $role] = $this->requireQuizAccess($quizId);
        $db = Database::getConnection();

        $questions = QuizManager::getQuestions($quizId);
        $classes = $db->query("
            SELECT c.id, c.class_name, c.status,
                   (SELECT COUNT(*) FROM student_profiles sp WHERE sp.class_id = c.id) AS student_count
            FROM classes c
            ORDER BY (c.status = 'active') DESC, c.id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
        $subjects = $db->query("SELECT id, subject_code, subject_name FROM subjects ORDER BY subject_code ASC, subject_name ASC")->fetchAll(PDO::FETCH_ASSOC);

        $bankSubject = isset($_GET['bank_subject']) && $_GET['bank_subject'] !== '' ? (int)$_GET['bank_subject'] : null;
        $bankSearch = trim((string)($_GET['bank_search'] ?? ''));
        $bankQuestions = QuizManager::getQuestionBank($quizId, $bankSubject, $bankSearch);

        $pageTitle = "Quiz Builder — " . $quiz['title'];
        require_once __DIR__ . '/../Views/quiz/builder.php';
    }

    public function saveQuestion(): void {
        Csrf::checkOrAbort();
        $quizId = (int)($_POST['quiz_id'] ?? 0);
        [$quiz, $uid, $role] = $this->requireQuizAccess($quizId);

        $img = $_FILES['question_image'] ?? null;
        $res = QuizManager::saveQuestion($quizId, $_POST, $img, $uid);
        if (!$res['ok']) {
            Flash::error($res['error'] ?? 'Could not save question.');
        } else {
            $isEdit = !empty($_POST['question_id']);
            Flash::success($isEdit ? "Question updated successfully." : "Question added to quiz!");
        }
        header("Location: index.php?page=quiz_builder&id={$quizId}");
        exit;
    }

    public function deleteQuestion(): void {
        Csrf::checkOrAbort();
        $quizId = (int)($_POST['quiz_id'] ?? 0);
        $questionId = (int)($_POST['question_id'] ?? 0);
        [$quiz, $uid, $role] = $this->requireQuizAccess($quizId);

        if ($questionId > 0 && QuizManager::deleteQuestion($questionId, $quizId)) {
            Flash::success("Question deleted.");
        } else {
            Flash::error("Could not delete question.");
        }
        header("Location: index.php?page=quiz_builder&id={$quizId}");
        exit;
    }

    public function importQuestions(): void {
        Csrf::checkOrAbort();
        $quizId = (int)($_POST['quiz_id'] ?? 0);
        [$quiz, $uid, $role] = $this->requireQuizAccess($quizId);

        $mode = trim((string)($_POST['import_mode'] ?? 'csv'));
        if ($mode === 'text') {
            $res = QuizManager::importFromQuickText($quizId, (string)($_POST['bulk_text'] ?? ''), $uid);
        } else {
            $res = QuizManager::importFromCsv($quizId, $_FILES['csv_file'] ?? [], $uid);
        }

        if (!$res['ok']) {
            Flash::error($res['error'] ?? 'Import failed.');
        } else {
            $msg = "Imported <strong>{$res['imported']}</strong> question(s)!";
            if (!empty($res['skipped'])) {
                $msg .= " ({$res['skipped']} row(s) skipped due to incomplete data.)";
            }
            Flash::success($msg);
        }
        header("Location: index.php?page=quiz_builder&id={$quizId}");
        exit;
    }

    public function importFromBank(): void {
        Csrf::checkOrAbort();
        $quizId = (int)($_POST['quiz_id'] ?? 0);
        [$quiz, $uid, $role] = $this->requireQuizAccess($quizId);

        $selectedIds = $_POST['bank_question_ids'] ?? [];
        if (!is_array($selectedIds) || empty($selectedIds)) {
            Flash::warning("Please select at least one question from the Question Bank.");
        } else {
            $copied = QuizManager::copyFromQuestionBank($quizId, $selectedIds, $uid);
            Flash::success("Copied <strong>{$copied}</strong> question(s) from the Question Bank!");
        }
        header("Location: index.php?page=quiz_builder&id={$quizId}");
        exit;
    }

    public function toggleStatus(): void {
        Csrf::checkOrAbort();
        $quizId = (int)($_POST['quiz_id'] ?? 0);
        $status = trim((string)($_POST['status'] ?? 'draft'));
        [$quiz, $uid, $role] = $this->requireQuizAccess($quizId);

        $res = QuizManager::setQuizStatus($quizId, $status);
        if (!$res['ok']) {
            Flash::error($res['error'] ?? 'Could not update quiz status.');
        } else {
            Auth::logAudit($uid, 'QUIZ_STATUS', "Set quiz #{$quizId} status to {$status}");
            Flash::success("Quiz status changed to <strong>" . strtoupper($status) . "</strong>.");
        }
        $dest = !empty($_POST['return_to_builder'])
            ? "index.php?page=quiz_builder&id={$quizId}"
            : "index.php?page=quiz_manage";
        header("Location: {$dest}");
        exit;
    }

    public function duplicate(): void {
        Csrf::checkOrAbort();
        $quizId = (int)($_POST['quiz_id'] ?? 0);
        [$quiz, $uid, $role] = $this->requireQuizAccess($quizId);

        $targetClassRaw = trim((string)($_POST['target_class_id'] ?? ''));
        $targetClassId = $targetClassRaw === '' ? null : (int)$targetClassRaw;
        $res = QuizManager::duplicateQuiz($quizId, $uid, $targetClassId);
        if ($res['ok']) {
            Auth::logAudit($uid, 'QUIZ_DUPLICATE', "Duplicated quiz #{$quizId} -> #{$res['quiz_id']}");
            Flash::success("Quiz duplicated as a new draft!");
            header("Location: index.php?page=quiz_builder&id=" . (int)$res['quiz_id']);
            exit;
        }
        Flash::error($res['error'] ?? 'Could not duplicate quiz.');
        header("Location: index.php?page=quiz_manage");
        exit;
    }

    public function deleteQuiz(): void {
        Csrf::checkOrAbort();
        $quizId = (int)($_POST['quiz_id'] ?? 0);
        [$quiz, $uid, $role] = $this->requireQuizAccess($quizId);

        if (QuizManager::deleteQuiz($quizId)) {
            Auth::logAudit($uid, 'QUIZ_DELETE', "Deleted quiz #{$quizId}: {$quiz['title']}");
            Flash::success("Quiz deleted successfully.");
        } else {
            Flash::error("Could not delete quiz.");
        }
        header("Location: index.php?page=quiz_manage");
        exit;
    }

    public function responses(): void {
        $quizId = (int)($_GET['id'] ?? 0);
        [$quiz, $uid, $role] = $this->requireQuizAccess($quizId);

        $analytics = QuizManager::getQuizAnalytics($quizId);
        $pageTitle = "Quiz Responses — " . $quiz['title'];
        require_once __DIR__ . '/../Views/quiz/responses.php';
    }

    public function deleteAttempt(): void {
        Csrf::checkOrAbort();
        $quizId = (int)($_POST['quiz_id'] ?? 0);
        $attemptId = (int)($_POST['attempt_id'] ?? 0);
        [$quiz, $uid, $role] = $this->requireQuizAccess($quizId);

        if ($attemptId > 0 && QuizManager::deleteAttempt($attemptId, $quizId)) {
            Auth::logAudit($uid, 'QUIZ_DELETE_ATTEMPT', "Deleted attempt #{$attemptId} on quiz #{$quizId}");
            Flash::success("Attempt deleted. The student may now retake the quiz.");
        } else {
            Flash::error("Could not delete attempt.");
        }
        header("Location: index.php?page=quiz_responses&id={$quizId}");
        exit;
    }

    public function exportCsv(): void {
        $quizId = (int)($_GET['id'] ?? 0);
        [$quiz, $uid, $role] = $this->requireQuizAccess($quizId);

        $csv = QuizManager::generateMarksheetCsv($quizId);
        $slug = preg_replace('/[^a-zA-Z0-9_-]+/', '_', (string)$quiz['title']) ?: 'quiz';
        $filename = $slug . '_marksheet_' . date('Y-m-d') . '.csv';

        if (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($csv));
        echo $csv;
        exit;
    }

    public function downloadSampleCsv(): void {
        $this->requireStaff();
        $fp = fopen('php://temp', 'r+');
        fwrite($fp, "\xEF\xBB\xBF");
        fputcsv($fp, ['type', 'question', 'opt_a', 'opt_b', 'opt_c', 'opt_d', 'correct', 'marks', 'explanation', 'code_lang', 'code_snippet']);
        fputcsv($fp, ['mcq', 'Which SQL command is used to remove a table permanently?', 'DELETE', 'DROP', 'REMOVE', 'TRUNCATE', 'B', '1', 'DROP TABLE removes both structure and data permanently.', '', '']);
        fputcsv($fp, ['multi_select', 'Which of the following are relational databases?', 'MySQL', 'PostgreSQL', 'HTML', 'CSS', 'A,B', '2', 'MySQL and PostgreSQL are RDBMS; HTML/CSS are markup/styling.', '', '']);
        fputcsv($fp, ['true_false', 'PHP executes on the client browser.', '', '', '', '', 'F', '1', 'PHP is a server-side scripting language.', '', '']);
        fputcsv($fp, ['short_answer', 'What does HTTP stand for?', '', '', '', '', 'HyperText Transfer Protocol', '1', 'Standard protocol for web communication.', '', '']);
        fputcsv($fp, ['code_mcq', 'What will be printed by the following PHP code?', '10', '20', '30', 'Error', 'C', '2', '$a + $b equals 30.', 'php', "<?php\n\$a = 10; \$b = 20;\necho \$a + \$b;\n?>"]);
        rewind($fp);
        $csv = stream_get_contents($fp) ?: '';
        fclose($fp);

        if (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="nvti_quiz_import_template.csv"');
        header('Content-Length: ' . strlen($csv));
        echo $csv;
        exit;
    }

    /* =====================================================================
       STUDENT ONLINE QUIZ & CBT EXAM RUNNER
       ===================================================================== */

    public function studentList(): void {
        $studentId = $this->requireStudentPage();
        $db = Database::getConnection();

        $filters = [
            'subject_id' => trim((string)($_GET['subject_id'] ?? '')),
            'type'       => trim((string)($_GET['type'] ?? '')),
        ];

        $quizzes = QuizManager::getQuizzesForStudent($studentId, $filters);
        $subjects = $db->query("SELECT id, subject_code, subject_name FROM subjects ORDER BY subject_code ASC, subject_name ASC")->fetchAll(PDO::FETCH_ASSOC);

        $pageTitle = "Online MCQ & CBT Quizzes";
        require_once __DIR__ . '/../Views/quiz/student_list.php';
    }

    public function start(): void {
        Csrf::checkOrAbort();
        $studentId = $this->requireStudentPage();
        $quizId = (int)($_POST['quiz_id'] ?? 0);
        $pin = trim((string)($_POST['access_code'] ?? ''));

        $res = QuizManager::startOrResumeAttempt($quizId, $studentId, $pin);
        if (!$res['ok']) {
            Flash::error($res['error'] ?? 'Could not start quiz.');
            header("Location: index.php?page=student_quizzes");
            exit;
        }
        header("Location: index.php?page=quiz_take&attempt=" . (int)$res['attempt_id']);
        exit;
    }

    public function take(): void {
        $studentId = $this->requireStudentPage();
        $attemptId = (int)($_GET['attempt'] ?? 0);

        $data = QuizManager::getAttemptForRunner($attemptId, $studentId);
        if (!$data['ok']) {
            if (!empty($data['expired']) || !empty($data['finished'])) {
                if (!empty($data['expired'])) {
                    Flash::warning("Your time limit has ended. Your quiz was automatically submitted and graded.");
                }
                header("Location: index.php?page=quiz_result&attempt={$attemptId}");
                exit;
            }
            Flash::error($data['error'] ?? 'Attempt not found.');
            header("Location: index.php?page=student_quizzes");
            exit;
        }

        $quiz = $data['quiz'];
        $attempt = $data['attempt'];
        $remainingSeconds = $data['remaining_seconds'];
        $questions = $data['questions'];
        $savedAnswers = $data['saved_answers'];
        $csrfToken = Csrf::token();

        $pageTitle = $quiz['title'];
        require_once __DIR__ . '/../Views/quiz/take.php';
    }

    public function saveAnswer(): void {
        if (!Auth::check() || Auth::role() !== 'student') {
            $this->json(['ok' => false, 'error' => 'Student access only.'], 403);
        }
        if (!QuizManager::isEnabled()) {
            $this->json(['ok' => false, 'error' => 'Quizzes are currently disabled.'], 403);
        }
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!Csrf::verify((string)$token)) {
            $this->json(['ok' => false, 'error' => 'Security token expired. Please refresh.'], 403);
        }

        $studentId = (int)Auth::id();
        $attemptId = (int)($_POST['attempt_id'] ?? 0);
        $questionId = (int)($_POST['question_id'] ?? 0);
        $selected = $_POST['answers'] ?? [];
        if (!is_array($selected)) {
            $selected = $selected !== '' ? [(string)$selected] : [];
        }
        $isFlagged = isset($_POST['is_flagged']) ? ((string)$_POST['is_flagged'] === '1') : null;

        $res = QuizManager::saveAnswerDraft($attemptId, $studentId, $questionId, $selected, $isFlagged);
        $this->json($res, $res['ok'] ? 200 : 400);
    }

    public function logViolation(): void {
        if (!Auth::check() || Auth::role() !== 'student') {
            $this->json(['ok' => false, 'error' => 'Student access only.'], 403);
        }
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!Csrf::verify((string)$token)) {
            $this->json(['ok' => false, 'error' => 'Invalid token.'], 403);
        }
        $attemptId = (int)($_POST['attempt_id'] ?? 0);
        $res = QuizManager::logTabSwitch($attemptId, (int)Auth::id());
        $this->json($res);
    }

    public function submit(): void {
        Csrf::checkOrAbort();
        $studentId = $this->requireStudentPage();
        $attemptId = (int)($_POST['attempt_id'] ?? 0);
        $isAuto = !empty($_POST['auto_submit']);

        $db = Database::getConnection();
        $chk = $db->prepare("SELECT `id` FROM `quiz_attempts` WHERE `id` = ? AND `student_id` = ? LIMIT 1");
        $chk->execute([$attemptId, $studentId]);
        if (!$chk->fetchColumn()) {
            Flash::error("Quiz attempt not found.");
            header("Location: index.php?page=student_quizzes");
            exit;
        }

        $res = QuizManager::finalizeAttempt($attemptId, $isAuto);
        if (!$res['ok']) {
            Flash::error($res['error'] ?? 'Could not submit quiz.');
            header("Location: index.php?page=student_quizzes");
            exit;
        }

        if ($isAuto) {
            Flash::warning("Time is up! Your quiz has been automatically submitted and graded.");
        } else {
            Flash::success("Quiz submitted successfully!");
        }
        header("Location: index.php?page=quiz_result&attempt={$attemptId}");
        exit;
    }

    public function result(): void {
        Auth::requireLogin();
        $attemptId = (int)($_GET['attempt'] ?? 0);
        $review = QuizManager::getAttemptReview($attemptId, (int)Auth::id(), (string)Auth::role());

        if (!$review) {
            Flash::error("Result not found or access denied.");
            $dest = Auth::role() === 'student' ? 'student_quizzes' : 'quiz_manage';
            header("Location: index.php?page={$dest}");
            exit;
        }

        $attempt = $review['attempt'];
        $quiz = $review['quiz'];
        $isStaff = $review['is_staff'];
        $showScore = $review['show_score'];
        $showAnswers = $review['show_answers'];
        $questions = $review['questions'];
        $canRetake = $review['can_retake'];

        $pageTitle = "Quiz Result — " . $quiz['title'];
        require_once __DIR__ . '/../Views/quiz/result.php';
    }

    /* =====================================================================
       SECURE QUESTION DIAGRAM IMAGE STREAMING
       ===================================================================== */

    public function serveImage(): void {
        Auth::requireLogin();
        $questionId = (int)($_GET['id'] ?? 0);
        if ($questionId <= 0) {
            http_response_code(404);
            die('Image not found.');
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT `image_path`, `quiz_id` FROM `quiz_questions` WHERE `id` = ? LIMIT 1");
        $stmt->execute([$questionId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || empty($row['image_path'])) {
            http_response_code(404);
            die('Image not found.');
        }

        $filePath = QuizManager::getUploadDir() . DIRECTORY_SEPARATOR . basename((string)$row['image_path']);
        Uploader::streamInlineView($filePath, basename($filePath));
    }
}
