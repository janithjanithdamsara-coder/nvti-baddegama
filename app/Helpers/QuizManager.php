<?php
/**
 * Online MCQ & CBT Quiz Manager (Google Forms Style)
 * Supports Timed (countdown + auto-submit) and Untimed (self-paced) quizzes,
 * 5 question types (MCQ, Multi-Select, True/False, Short Answer, Code Snippet MCQ),
 * Question Bank, Bulk CSV / Quick-Text Import, Auto-Save Drafts, Tab-Switch Tracking,
 * Server-Side Auto-Grading, Analytics, and Excel/CSV Marksheet Export.
 * NVTI Baddegama National Diploma Portal
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/MasterManager.php';
require_once __DIR__ . '/Uploader.php';

class QuizManager {

    private static bool $schemaEnsured = false;

    public const QUESTION_TYPES = [
        'mcq'          => 'Single-Choice MCQ',
        'multi_select' => 'Multiple-Select (Checkboxes)',
        'true_false'   => 'True / False',
        'short_answer' => 'Short Answer (Exact Match)',
        'code_mcq'     => 'Code Snippet MCQ',
    ];

    public const QUIZ_TYPES = [
        'practice'    => 'Practice Quiz',
        'cbt_mock'    => 'Model CBT Exam',
        'graded_exam' => 'Graded Test',
    ];

    public const CODE_LANGS = [
        'php', 'sql', 'html', 'css', 'javascript', 'python', 'java', 'csharp', 'bash', 'json', 'text'
    ];

    public const IMAGE_ALLOWED_EXTS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    public const MAX_IMAGE_BYTES = 5 * 1024 * 1024; // 5 MB

    public static function getUploadDir(): string {
        return defined('QUIZ_UPLOAD_PATH') ? QUIZ_UPLOAD_PATH : (UPLOAD_PATH . DIRECTORY_SEPARATOR . 'quizzes');
    }

    public static function isEnabled(): bool {
        return MasterManager::isEnabled('allow_quizzes', true);
    }

    /**
     * Self-healing idempotent schema creation for Online Quiz & CBT system
     */
    public static function ensureSchema(): void {
        if (self::$schemaEnsured) {
            return;
        }
        self::$schemaEnsured = true;

        $uploadDir = self::getUploadDir();
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }

        $db = Database::getConnection();

        $db->exec("CREATE TABLE IF NOT EXISTS `quizzes` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(220) NOT NULL,
            `description` TEXT DEFAULT NULL,
            `quiz_type` ENUM('practice', 'cbt_mock', 'graded_exam') NOT NULL DEFAULT 'practice',
            `class_id` INT DEFAULT NULL,
            `subject_id` INT DEFAULT NULL,
            `created_by` INT NOT NULL,
            `is_timed` TINYINT(1) NOT NULL DEFAULT 0,
            `time_limit_minutes` INT DEFAULT NULL,
            `pass_percentage` DECIMAL(5,2) NOT NULL DEFAULT 50.00,
            `max_attempts` INT NOT NULL DEFAULT 1,
            `shuffle_questions` TINYINT(1) NOT NULL DEFAULT 0,
            `shuffle_options` TINYINT(1) NOT NULL DEFAULT 0,
            `track_tab_switches` TINYINT(1) NOT NULL DEFAULT 1,
            `show_results_mode` ENUM('immediate', 'score_only', 'after_close') NOT NULL DEFAULT 'immediate',
            `access_code` VARCHAR(40) DEFAULT NULL,
            `available_from` DATETIME DEFAULT NULL,
            `available_until` DATETIME DEFAULT NULL,
            `status` ENUM('draft', 'published', 'closed') NOT NULL DEFAULT 'draft',
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_quizzes_status` (`status`),
            INDEX `idx_quizzes_class` (`class_id`),
            INDEX `idx_quizzes_subject` (`subject_id`),
            INDEX `idx_quizzes_creator` (`created_by`),
            FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE SET NULL,
            FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE SET NULL,
            FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $db->exec("CREATE TABLE IF NOT EXISTS `quiz_questions` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `quiz_id` INT NOT NULL,
            `question_type` ENUM('mcq', 'multi_select', 'true_false', 'short_answer', 'code_mcq') NOT NULL DEFAULT 'mcq',
            `question_text` TEXT NOT NULL,
            `code_snippet` TEXT DEFAULT NULL,
            `code_lang` VARCHAR(30) DEFAULT NULL,
            `image_path` VARCHAR(255) DEFAULT NULL,
            `options_json` LONGTEXT DEFAULT NULL,
            `correct_answers_json` TEXT NOT NULL,
            `explanation` TEXT DEFAULT NULL,
            `marks` DECIMAL(6,2) NOT NULL DEFAULT 1.00,
            `sort_order` INT NOT NULL DEFAULT 0,
            `in_question_bank` TINYINT(1) NOT NULL DEFAULT 1,
            `subject_id` INT DEFAULT NULL,
            `created_by` INT DEFAULT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_qq_quiz` (`quiz_id`, `sort_order`),
            INDEX `idx_qq_bank` (`in_question_bank`, `subject_id`),
            FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $db->exec("CREATE TABLE IF NOT EXISTS `quiz_attempts` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `quiz_id` INT NOT NULL,
            `student_id` INT NOT NULL,
            `attempt_number` INT NOT NULL DEFAULT 1,
            `status` ENUM('in_progress', 'submitted', 'auto_submitted') NOT NULL DEFAULT 'in_progress',
            `question_order_json` LONGTEXT DEFAULT NULL,
            `option_order_json` LONGTEXT DEFAULT NULL,
            `total_questions` INT NOT NULL DEFAULT 0,
            `total_marks` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
            `obtained_marks` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
            `percentage` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            `passed` TINYINT(1) NOT NULL DEFAULT 0,
            `tab_switches` INT NOT NULL DEFAULT 0,
            `started_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `expires_at` DATETIME DEFAULT NULL,
            `submitted_at` DATETIME DEFAULT NULL,
            `time_spent_seconds` INT NOT NULL DEFAULT 0,
            INDEX `idx_qa_quiz_student` (`quiz_id`, `student_id`),
            INDEX `idx_qa_status` (`status`),
            FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $db->exec("CREATE TABLE IF NOT EXISTS `quiz_attempt_answers` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `attempt_id` INT NOT NULL,
            `question_id` INT NOT NULL,
            `selected_answers_json` TEXT DEFAULT NULL,
            `is_flagged` TINYINT(1) NOT NULL DEFAULT 0,
            `is_correct` TINYINT(1) DEFAULT NULL,
            `marks_awarded` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY `uniq_attempt_question` (`attempt_id`, `question_id`),
            FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`question_id`) REFERENCES `quiz_questions`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }

    /**
     * Check if a staff user can manage/edit/delete a given quiz
     */
    public static function canManageQuiz(array $quiz, int $userId, string $role): bool {
        if (in_array($role, ['master', 'admin'], true)) {
            return true;
        }
        return ($role === 'teacher' && (int)($quiz['created_by'] ?? 0) === $userId);
    }

    /**
     * List quizzes for Master / Admin / Teacher dashboard
     */
    public static function getQuizzesForStaff(int $userId, string $role, array $filters = []): array {
        self::ensureSchema();
        $db = Database::getConnection();

        $where = ['1=1'];
        $params = [];

        if ($role === 'teacher') {
            $where[] = 'q.`created_by` = ?';
            $params[] = $userId;
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['draft', 'published', 'closed'], true)) {
            $where[] = 'q.`status` = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['subject_id'])) {
            $where[] = 'q.`subject_id` = ?';
            $params[] = (int)$filters['subject_id'];
        }
        if (!empty($filters['class_id'])) {
            if ($filters['class_id'] === 'all_batches') {
                $where[] = 'q.`class_id` IS NULL';
            } else {
                $where[] = 'q.`class_id` = ?';
                $params[] = (int)$filters['class_id'];
            }
        }
        if (!empty($filters['search'])) {
            $like = '%' . trim((string)$filters['search']) . '%';
            $where[] = '(q.`title` LIKE ? OR q.`description` LIKE ?)';
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "
            SELECT
                q.*,
                c.`class_name`,
                s.`subject_name`,
                s.`subject_code`,
                u.`name` AS `creator_name`,
                (SELECT COUNT(*) FROM `quiz_questions` qq WHERE qq.`quiz_id` = q.`id`) AS `question_count`,
                (SELECT COALESCE(SUM(qq.`marks`), 0) FROM `quiz_questions` qq WHERE qq.`quiz_id` = q.`id`) AS `total_marks`,
                (SELECT COUNT(*) FROM `quiz_attempts` qa WHERE qa.`quiz_id` = q.`id` AND qa.`status` IN ('submitted', 'auto_submitted')) AS `attempt_count`,
                (SELECT ROUND(AVG(qa.`percentage`), 1) FROM `quiz_attempts` qa WHERE qa.`quiz_id` = q.`id` AND qa.`status` IN ('submitted', 'auto_submitted')) AS `avg_percentage`
            FROM `quizzes` q
            LEFT JOIN `classes` c ON c.`id` = q.`class_id`
            LEFT JOIN `subjects` s ON s.`id` = q.`subject_id`
            LEFT JOIN `users` u ON u.`id` = q.`created_by`
            WHERE " . implode(' AND ', $where) . "
            ORDER BY q.`created_at` DESC, q.`id` DESC
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get single quiz with summary counts
     */
    public static function getQuizById(int $quizId): ?array {
        self::ensureSchema();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT
                q.*,
                c.`class_name`,
                s.`subject_name`,
                s.`subject_code`,
                u.`name` AS `creator_name`,
                (SELECT COUNT(*) FROM `quiz_questions` qq WHERE qq.`quiz_id` = q.`id`) AS `question_count`,
                (SELECT COALESCE(SUM(qq.`marks`), 0) FROM `quiz_questions` qq WHERE qq.`quiz_id` = q.`id`) AS `total_marks`,
                (SELECT COUNT(*) FROM `quiz_attempts` qa WHERE qa.`quiz_id` = q.`id` AND qa.`status` IN ('submitted', 'auto_submitted')) AS `attempt_count`
            FROM `quizzes` q
            LEFT JOIN `classes` c ON c.`id` = q.`class_id`
            LEFT JOIN `subjects` s ON s.`id` = q.`subject_id`
            LEFT JOIN `users` u ON u.`id` = q.`created_by`
            WHERE q.`id` = ?
            LIMIT 1
        ");
        $stmt->execute([$quizId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Create or update a quiz (supports BOTH Timed & Untimed modes)
     */
    public static function saveQuiz(array $data, int $userId, string $role): array {
        self::ensureSchema();
        $db = Database::getConnection();

        $quizId = (int)($data['quiz_id'] ?? 0);
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '') {
            return ['ok' => false, 'error' => 'Quiz title is required.'];
        }
        $title = mb_substr($title, 0, 220);

        $description = trim((string)($data['description'] ?? ''));
        $quizType = trim((string)($data['quiz_type'] ?? 'practice'));
        if (!array_key_exists($quizType, self::QUIZ_TYPES)) {
            $quizType = 'practice';
        }

        $classIdRaw = trim((string)($data['class_id'] ?? ''));
        $classId = ($classIdRaw === '' || $classIdRaw === '0') ? null : (int)$classIdRaw;
        $subjectIdRaw = trim((string)($data['subject_id'] ?? ''));
        $subjectId = ($subjectIdRaw === '' || $subjectIdRaw === '0') ? null : (int)$subjectIdRaw;

        // Timed vs Untimed Mode
        $isTimed = !empty($data['is_timed']) && (string)$data['is_timed'] !== '0' ? 1 : 0;
        $timeLimit = null;
        if ($isTimed === 1) {
            $mins = (int)($data['time_limit_minutes'] ?? 30);
            $timeLimit = max(1, min(360, $mins));
        }

        $passPct = max(1.0, min(100.0, (float)($data['pass_percentage'] ?? 50)));
        $maxAttempts = max(0, min(50, (int)($data['max_attempts'] ?? 1))); // 0 = unlimited
        $shuffleQ = !empty($data['shuffle_questions']) ? 1 : 0;
        $shuffleO = !empty($data['shuffle_options']) ? 1 : 0;
        $trackTabs = !empty($data['track_tab_switches']) ? 1 : 0;

        $resultsMode = trim((string)($data['show_results_mode'] ?? 'immediate'));
        if (!in_array($resultsMode, ['immediate', 'score_only', 'after_close'], true)) {
            $resultsMode = 'immediate';
        }

        $accessCode = mb_substr(trim((string)($data['access_code'] ?? '')), 0, 40);
        $availableFrom = self::parseDateTimeLocal($data['available_from'] ?? '');
        $availableUntil = self::parseDateTimeLocal($data['available_until'] ?? '');

        if ($availableFrom && $availableUntil && strtotime($availableUntil) <= strtotime($availableFrom)) {
            return ['ok' => false, 'error' => 'End date/time must be after the start date/time.'];
        }

        $status = trim((string)($data['status'] ?? 'draft'));
        if (!in_array($status, ['draft', 'published', 'closed'], true)) {
            $status = 'draft';
        }

        if ($quizId > 0) {
            $existing = self::getQuizById($quizId);
            if (!$existing || !self::canManageQuiz($existing, $userId, $role)) {
                return ['ok' => false, 'error' => 'Quiz not found or permission denied.'];
            }
            if ($status === 'published' && (int)$existing['question_count'] === 0) {
                $status = 'draft';
            }

            $stmt = $db->prepare("
                UPDATE `quizzes` SET
                    `title` = ?,
                    `description` = ?,
                    `quiz_type` = ?,
                    `class_id` = ?,
                    `subject_id` = ?,
                    `is_timed` = ?,
                    `time_limit_minutes` = ?,
                    `pass_percentage` = ?,
                    `max_attempts` = ?,
                    `shuffle_questions` = ?,
                    `shuffle_options` = ?,
                    `track_tab_switches` = ?,
                    `show_results_mode` = ?,
                    `access_code` = ?,
                    `available_from` = ?,
                    `available_until` = ?,
                    `status` = ?
                WHERE `id` = ?
            ");
            $stmt->execute([
                $title, $description !== '' ? $description : null, $quizType,
                $classId, $subjectId, $isTimed, $timeLimit, $passPct, $maxAttempts,
                $shuffleQ, $shuffleO, $trackTabs, $resultsMode,
                $accessCode !== '' ? $accessCode : null,
                $availableFrom, $availableUntil, $status, $quizId
            ]);

            // Sync subject_id on questions if updated
            if ($subjectId !== null) {
                $db->prepare("UPDATE `quiz_questions` SET `subject_id` = ? WHERE `quiz_id` = ?")->execute([$subjectId, $quizId]);
            }

            return ['ok' => true, 'quiz_id' => $quizId, 'is_new' => false];
        }

        // New quiz always starts as draft until questions are added
        $stmt = $db->prepare("
            INSERT INTO `quizzes` (
                `title`, `description`, `quiz_type`, `class_id`, `subject_id`, `created_by`,
                `is_timed`, `time_limit_minutes`, `pass_percentage`, `max_attempts`,
                `shuffle_questions`, `shuffle_options`, `track_tab_switches`, `show_results_mode`,
                `access_code`, `available_from`, `available_until`, `status`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')
        ");
        $stmt->execute([
            $title, $description !== '' ? $description : null, $quizType,
            $classId, $subjectId, $userId,
            $isTimed, $timeLimit, $passPct, $maxAttempts,
            $shuffleQ, $shuffleO, $trackTabs, $resultsMode,
            $accessCode !== '' ? $accessCode : null,
            $availableFrom, $availableUntil
        ]);

        return ['ok' => true, 'quiz_id' => (int)$db->lastInsertId(), 'is_new' => true];
    }

    /**
     * Update quiz status (draft / published / closed)
     */
    public static function setQuizStatus(int $quizId, string $status): array {
        self::ensureSchema();
        if (!in_array($status, ['draft', 'published', 'closed'], true)) {
            return ['ok' => false, 'error' => 'Invalid quiz status.'];
        }
        $quiz = self::getQuizById($quizId);
        if (!$quiz) {
            return ['ok' => false, 'error' => 'Quiz not found.'];
        }
        if ($status === 'published' && (int)$quiz['question_count'] === 0) {
            return ['ok' => false, 'error' => 'Add at least 1 question before publishing this quiz.'];
        }
        $db = Database::getConnection();
        $db->prepare("UPDATE `quizzes` SET `status` = ? WHERE `id` = ?")->execute([$status, $quizId]);
        return ['ok' => true, 'status' => $status];
    }

    /**
     * Duplicate a quiz and all its questions as a new draft
     */
    public static function duplicateQuiz(int $quizId, int $userId, ?int $targetClassId = null): array {
        self::ensureSchema();
        $db = Database::getConnection();
        $src = self::getQuizById($quizId);
        if (!$src) {
            return ['ok' => false, 'error' => 'Source quiz not found.'];
        }

        $newClassId = $targetClassId !== null ? ($targetClassId > 0 ? $targetClassId : null) : $src['class_id'];
        $ins = $db->prepare("
            INSERT INTO `quizzes` (
                `title`, `description`, `quiz_type`, `class_id`, `subject_id`, `created_by`,
                `is_timed`, `time_limit_minutes`, `pass_percentage`, `max_attempts`,
                `shuffle_questions`, `shuffle_options`, `track_tab_switches`, `show_results_mode`,
                `access_code`, `available_from`, `available_until`, `status`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, NULL, 'draft')
        ");
        $ins->execute([
            mb_substr($src['title'] . ' (Copy)', 0, 220),
            $src['description'],
            $src['quiz_type'],
            $newClassId,
            $src['subject_id'],
            $userId,
            $src['is_timed'],
            $src['time_limit_minutes'],
            $src['pass_percentage'],
            $src['max_attempts'],
            $src['shuffle_questions'],
            $src['shuffle_options'],
            $src['track_tab_switches'],
            $src['show_results_mode'],
            $src['access_code'],
        ]);
        $newQuizId = (int)$db->lastInsertId();

        $questions = self::getQuestions($quizId);
        $qIns = $db->prepare("
            INSERT INTO `quiz_questions` (
                `quiz_id`, `question_type`, `question_text`, `code_snippet`, `code_lang`,
                `image_path`, `options_json`, `correct_answers_json`, `explanation`,
                `marks`, `sort_order`, `in_question_bank`, `subject_id`, `created_by`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $uploadDir = self::getUploadDir();
        foreach ($questions as $q) {
            $newImg = null;
            if (!empty($q['image_path'])) {
                $srcPath = $uploadDir . DIRECTORY_SEPARATOR . basename((string)$q['image_path']);
                if (is_file($srcPath)) {
                    $ext = pathinfo($srcPath, PATHINFO_EXTENSION);
                    $newImg = bin2hex(random_bytes(12)) . '_' . time() . '.' . $ext;
                    @copy($srcPath, $uploadDir . DIRECTORY_SEPARATOR . $newImg);
                }
            }
            $qIns->execute([
                $newQuizId, $q['question_type'], $q['question_text'], $q['code_snippet'], $q['code_lang'],
                $newImg, $q['options_json'], $q['correct_answers_json'], $q['explanation'],
                $q['marks'], $q['sort_order'], $q['in_question_bank'], $q['subject_id'], $userId
            ]);
        }

        return ['ok' => true, 'quiz_id' => $newQuizId];
    }

    /**
     * Delete a quiz and clean up its question diagram images
     */
    public static function deleteQuiz(int $quizId): bool {
        self::ensureSchema();
        $db = Database::getConnection();
        $imgs = $db->prepare("SELECT `image_path` FROM `quiz_questions` WHERE `quiz_id` = ? AND `image_path` IS NOT NULL");
        $imgs->execute([$quizId]);
        $uploadDir = self::getUploadDir();
        foreach ($imgs->fetchAll(PDO::FETCH_COLUMN) as $img) {
            $p = $uploadDir . DIRECTORY_SEPARATOR . basename((string)$img);
            if (is_file($p)) {
                @unlink($p);
            }
        }
        return $db->prepare("DELETE FROM `quizzes` WHERE `id` = ?")->execute([$quizId]);
    }

    /**
     * Fetch ordered questions for a quiz with decoded options & answers
     */
    public static function getQuestions(int $quizId): array {
        self::ensureSchema();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT * FROM `quiz_questions`
            WHERE `quiz_id` = ?
            ORDER BY `sort_order` ASC, `id` ASC
        ");
        $stmt->execute([$quizId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['options'] = !empty($r['options_json']) ? (json_decode((string)$r['options_json'], true) ?: []) : [];
            $r['correct_answers'] = !empty($r['correct_answers_json']) ? (json_decode((string)$r['correct_answers_json'], true) ?: []) : [];
        }
        unset($r);
        return $rows;
    }

    /**
     * Create or update a question (all 5 types)
     */
    public static function saveQuestion(int $quizId, array $data, ?array $imageFile, int $userId): array {
        self::ensureSchema();
        $db = Database::getConnection();

        $quiz = self::getQuizById($quizId);
        if (!$quiz) {
            return ['ok' => false, 'error' => 'Quiz not found.'];
        }

        $questionId = (int)($data['question_id'] ?? 0);
        $qType = trim((string)($data['question_type'] ?? 'mcq'));
        if (!array_key_exists($qType, self::QUESTION_TYPES)) {
            $qType = 'mcq';
        }

        $qText = trim((string)($data['question_text'] ?? ''));
        if ($qText === '') {
            return ['ok' => false, 'error' => 'Question text is required.'];
        }

        $marks = max(0.5, min(100.0, (float)($data['marks'] ?? 1)));
        $explanation = trim((string)($data['explanation'] ?? ''));
        $inBank = !empty($data['in_question_bank']) ? 1 : 0;

        $codeSnippet = null;
        $codeLang = null;
        if ($qType === 'code_mcq' || trim((string)($data['code_snippet'] ?? '')) !== '') {
            $rawCode = (string)($data['code_snippet'] ?? '');
            if (trim($rawCode) !== '') {
                $codeSnippet = $rawCode;
                $lang = strtolower(trim((string)($data['code_lang'] ?? 'php')));
                $codeLang = in_array($lang, self::CODE_LANGS, true) ? $lang : 'text';
            }
        }
        if ($qType === 'code_mcq' && $codeSnippet === null) {
            return ['ok' => false, 'error' => 'Please enter a code snippet for a Code Snippet MCQ question.'];
        }

        $options = [];
        $correct = [];

        if (in_array($qType, ['mcq', 'code_mcq', 'multi_select'], true)) {
            $keys = ['A', 'B', 'C', 'D', 'E', 'F'];
            $rawOpts = $data['options'] ?? [];
            foreach ($keys as $k) {
                $val = trim((string)($rawOpts[$k] ?? ''));
                if ($val !== '') {
                    $options[] = ['key' => $k, 'text' => $val];
                }
            }
            if (count($options) < 2) {
                return ['ok' => false, 'error' => 'Please provide at least 2 answer options.'];
            }
            $validKeys = array_column($options, 'key');

            if ($qType === 'multi_select') {
                $rawCorr = $data['correct_multi'] ?? [];
                if (!is_array($rawCorr)) {
                    $rawCorr = [$rawCorr];
                }
                foreach ($rawCorr as $ck) {
                    $ck = strtoupper(trim((string)$ck));
                    if (in_array($ck, $validKeys, true) && !in_array($ck, $correct, true)) {
                        $correct[] = $ck;
                    }
                }
                sort($correct);
                if (empty($correct)) {
                    return ['ok' => false, 'error' => 'Please check at least 1 correct option for Multiple-Select.'];
                }
            } else {
                $ck = strtoupper(trim((string)($data['correct_single'] ?? '')));
                if (!in_array($ck, $validKeys, true)) {
                    return ['ok' => false, 'error' => 'Please select the correct answer option.'];
                }
                $correct = [$ck];
            }
        } elseif ($qType === 'true_false') {
            $options = [
                ['key' => 'T', 'text' => 'True'],
                ['key' => 'F', 'text' => 'False'],
            ];
            $tf = strtoupper(trim((string)($data['correct_tf'] ?? 'T')));
            $correct = [$tf === 'F' ? 'F' : 'T'];
        } else { // short_answer
            $rawAns = (string)($data['correct_short'] ?? '');
            $parts = preg_split('/[,|\r\n]+/', $rawAns) ?: [];
            foreach ($parts as $p) {
                $p = trim($p);
                if ($p !== '') {
                    $correct[] = $p;
                }
            }
            if (empty($correct)) {
                return ['ok' => false, 'error' => 'Please provide at least one accepted short answer.'];
            }
            $options = [];
        }

        // Image handling
        $existingImg = null;
        if ($questionId > 0) {
            $eStmt = $db->prepare("SELECT `image_path` FROM `quiz_questions` WHERE `id` = ? AND `quiz_id` = ? LIMIT 1");
            $eStmt->execute([$questionId, $quizId]);
            $existingImg = $eStmt->fetchColumn() ?: null;
        }
        $finalImg = $existingImg;

        $uploadDir = self::getUploadDir();
        if (!empty($data['remove_image']) && $existingImg) {
            $oldP = $uploadDir . DIRECTORY_SEPARATOR . basename((string)$existingImg);
            if (is_file($oldP)) {
                @unlink($oldP);
            }
            $finalImg = null;
        }

        $hasImage = is_array($imageFile) && isset($imageFile['error']) && $imageFile['error'] !== UPLOAD_ERR_NO_FILE;
        if ($hasImage) {
            $res = Uploader::upload($imageFile, $uploadDir, self::IMAGE_ALLOWED_EXTS, self::MAX_IMAGE_BYTES);
            if (!$res['success']) {
                return ['ok' => false, 'error' => $res['error'] ?? 'Failed to upload question image.'];
            }
            if ($existingImg) {
                $oldP = $uploadDir . DIRECTORY_SEPARATOR . basename((string)$existingImg);
                if (is_file($oldP)) {
                    @unlink($oldP);
                }
            }
            $finalImg = (string)$res['filename'];
        }

        $optionsJson = !empty($options) ? json_encode($options, JSON_UNESCAPED_UNICODE) : null;
        $correctJson = json_encode($correct, JSON_UNESCAPED_UNICODE);

        if ($questionId > 0) {
            $upd = $db->prepare("
                UPDATE `quiz_questions` SET
                    `question_type` = ?,
                    `question_text` = ?,
                    `code_snippet` = ?,
                    `code_lang` = ?,
                    `image_path` = ?,
                    `options_json` = ?,
                    `correct_answers_json` = ?,
                    `explanation` = ?,
                    `marks` = ?,
                    `in_question_bank` = ?,
                    `subject_id` = ?
                WHERE `id` = ? AND `quiz_id` = ?
            ");
            $upd->execute([
                $qType, $qText, $codeSnippet, $codeLang, $finalImg,
                $optionsJson, $correctJson, $explanation !== '' ? $explanation : null,
                $marks, $inBank, $quiz['subject_id'], $questionId, $quizId
            ]);
            return ['ok' => true, 'question_id' => $questionId];
        }

        $nextSort = (int)$db->query("SELECT COALESCE(MAX(`sort_order`), 0) + 1 FROM `quiz_questions` WHERE `quiz_id` = " . (int)$quizId)->fetchColumn();
        $ins = $db->prepare("
            INSERT INTO `quiz_questions` (
                `quiz_id`, `question_type`, `question_text`, `code_snippet`, `code_lang`,
                `image_path`, `options_json`, `correct_answers_json`, `explanation`,
                `marks`, `sort_order`, `in_question_bank`, `subject_id`, `created_by`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ins->execute([
            $quizId, $qType, $qText, $codeSnippet, $codeLang, $finalImg,
            $optionsJson, $correctJson, $explanation !== '' ? $explanation : null,
            $marks, $nextSort, $inBank, $quiz['subject_id'], $userId
        ]);

        return ['ok' => true, 'question_id' => (int)$db->lastInsertId()];
    }

    /**
     * Delete a single question from a quiz
     */
    public static function deleteQuestion(int $questionId, int $quizId): bool {
        self::ensureSchema();
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT `image_path` FROM `quiz_questions` WHERE `id` = ? AND `quiz_id` = ? LIMIT 1");
        $stmt->execute([$questionId, $quizId]);
        $img = $stmt->fetchColumn();
        if ($img) {
            $p = self::getUploadDir() . DIRECTORY_SEPARATOR . basename((string)$img);
            if (is_file($p)) {
                @unlink($p);
            }
        }
        return $db->prepare("DELETE FROM `quiz_questions` WHERE `id` = ? AND `quiz_id` = ?")->execute([$questionId, $quizId]);
    }

    /**
     * Bulk import questions from uploaded CSV file
     * Expected columns: type,question,opt_a,opt_b,opt_c,opt_d,correct,marks,explanation[,code_lang,code_snippet]
     */
    public static function importFromCsv(int $quizId, array $csvFile, int $userId): array {
        self::ensureSchema();
        $quiz = self::getQuizById($quizId);
        if (!$quiz) {
            return ['ok' => false, 'error' => 'Quiz not found.'];
        }
        if (empty($csvFile['tmp_name']) || !is_uploaded_file($csvFile['tmp_name'])) {
            return ['ok' => false, 'error' => 'Please select a valid CSV file.'];
        }
        $ext = strtolower(pathinfo((string)($csvFile['name'] ?? ''), PATHINFO_EXTENSION));
        if ($ext !== 'csv') {
            return ['ok' => false, 'error' => 'Only .csv files are supported for bulk import.'];
        }

        $handle = @fopen($csvFile['tmp_name'], 'r');
        if (!$handle) {
            return ['ok' => false, 'error' => 'Unable to read uploaded CSV file.'];
        }

        $db = Database::getConnection();
        $nextSort = (int)$db->query("SELECT COALESCE(MAX(`sort_order`), 0) + 1 FROM `quiz_questions` WHERE `quiz_id` = " . (int)$quizId)->fetchColumn();
        $ins = $db->prepare("
            INSERT INTO `quiz_questions` (
                `quiz_id`, `question_type`, `question_text`, `code_snippet`, `code_lang`,
                `options_json`, `correct_answers_json`, `explanation`,
                `marks`, `sort_order`, `in_question_bank`, `subject_id`, `created_by`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)
        ");

        $imported = 0;
        $skipped = 0;
        $rowIdx = 0;

        while (($cols = fgetcsv($handle, 0, ',')) !== false) {
            $rowIdx++;
            if ($rowIdx === 1) {
                // Skip header if first column looks like 'type'
                $first = strtolower(ltrim(trim((string)($cols[0] ?? '')), "\xEF\xBB\xBF"));
                if (in_array($first, ['type', 'question_type'], true)) {
                    continue;
                }
            }
            if (count($cols) < 2) {
                continue;
            }
            $type = strtolower(trim((string)($cols[0] ?? 'mcq')));
            $qText = trim((string)($cols[1] ?? ''));
            $optA = trim((string)($cols[2] ?? ''));
            $optB = trim((string)($cols[3] ?? ''));
            $optC = trim((string)($cols[4] ?? ''));
            $optD = trim((string)($cols[5] ?? ''));
            $correctRaw = trim((string)($cols[6] ?? ''));
            $marks = max(0.5, min(100.0, (float)($cols[7] ?? 1) ?: 1.0));
            $explanation = trim((string)($cols[8] ?? ''));
            $codeLang = strtolower(trim((string)($cols[9] ?? '')));
            $codeSnippet = trim((string)($cols[10] ?? ''));

            if ($qText === '' || $correctRaw === '') {
                $skipped++;
                continue;
            }
            if (!array_key_exists($type, self::QUESTION_TYPES)) {
                $type = 'mcq';
            }

            $options = [];
            $correct = [];

            if (in_array($type, ['mcq', 'code_mcq', 'multi_select'], true)) {
                foreach (['A' => $optA, 'B' => $optB, 'C' => $optC, 'D' => $optD] as $k => $v) {
                    if ($v !== '') {
                        $options[] = ['key' => $k, 'text' => $v];
                    }
                }
                if (count($options) < 2) {
                    $skipped++;
                    continue;
                }
                $validKeys = array_column($options, 'key');
                if ($type === 'multi_select') {
                    foreach (preg_split('/[,\s;|]+/', strtoupper($correctRaw)) ?: [] as $ck) {
                        if (in_array($ck, $validKeys, true) && !in_array($ck, $correct, true)) {
                            $correct[] = $ck;
                        }
                    }
                    sort($correct);
                } else {
                    $ck = strtoupper(trim($correctRaw));
                    if (in_array($ck, $validKeys, true)) {
                        $correct = [$ck];
                    }
                }
                if (empty($correct)) {
                    $skipped++;
                    continue;
                }
            } elseif ($type === 'true_false') {
                $options = [['key' => 'T', 'text' => 'True'], ['key' => 'F', 'text' => 'False']];
                $u = strtoupper($correctRaw);
                $correct = [($u === 'F' || $u === 'FALSE') ? 'F' : 'T'];
            } else {
                foreach (preg_split('/[|;]+/', $correctRaw) ?: [] as $p) {
                    $p = trim($p);
                    if ($p !== '') {
                        $correct[] = $p;
                    }
                }
                if (empty($correct)) {
                    $skipped++;
                    continue;
                }
            }

            $ins->execute([
                $quizId,
                $type,
                $qText,
                $codeSnippet !== '' ? $codeSnippet : null,
                ($codeSnippet !== '' && in_array($codeLang, self::CODE_LANGS, true)) ? $codeLang : ($codeSnippet !== '' ? 'text' : null),
                !empty($options) ? json_encode($options, JSON_UNESCAPED_UNICODE) : null,
                json_encode($correct, JSON_UNESCAPED_UNICODE),
                $explanation !== '' ? $explanation : null,
                $marks,
                $nextSort++,
                $quiz['subject_id'],
                $userId,
            ]);
            $imported++;
        }
        fclose($handle);

        return ['ok' => true, 'imported' => $imported, 'skipped' => $skipped];
    }

    /**
     * Quick Copy-Paste Bulk Text Import
     * Format (blocks separated by blank line):
     * Q: Question text
     * A) Option A
     * B) Option B
     * C) Option C
     * D) Option D
     * ANS: B  (or ANS: A,C for multi-select)
     * MARKS: 2 (optional)
     * EXP: Explanation (optional)
     */
    public static function importFromQuickText(int $quizId, string $rawText, int $userId): array {
        self::ensureSchema();
        $quiz = self::getQuizById($quizId);
        if (!$quiz) {
            return ['ok' => false, 'error' => 'Quiz not found.'];
        }

        $normalized = str_replace(["\r\n", "\r"], "\n", trim($rawText));
        if ($normalized === '') {
            return ['ok' => false, 'error' => 'Please paste at least one formatted question block.'];
        }

        $blocks = preg_split('/\n\s*\n+/', $normalized) ?: [];
        $db = Database::getConnection();
        $nextSort = (int)$db->query("SELECT COALESCE(MAX(`sort_order`), 0) + 1 FROM `quiz_questions` WHERE `quiz_id` = " . (int)$quizId)->fetchColumn();
        $ins = $db->prepare("
            INSERT INTO `quiz_questions` (
                `quiz_id`, `question_type`, `question_text`, `options_json`, `correct_answers_json`,
                `explanation`, `marks`, `sort_order`, `in_question_bank`, `subject_id`, `created_by`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)
        ");

        $imported = 0;
        $skipped = 0;

        foreach ($blocks as $block) {
            $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), static fn($l) => $l !== ''));
            if (empty($lines)) {
                continue;
            }
            $qText = '';
            $options = [];
            $ansRaw = '';
            $marks = 1.0;
            $exp = '';

            foreach ($lines as $line) {
                if (preg_match('/^Q\s*[:\.\)]\s*(.+)$/iu', $line, $m)) {
                    $qText = trim($m[1]);
                } elseif (preg_match('/^([A-F])\s*[\)\.\:]\s*(.+)$/iu', $line, $m)) {
                    $options[] = ['key' => strtoupper($m[1]), 'text' => trim($m[2])];
                } elseif (preg_match('/^(?:ANS|ANSWER|CORRECT)\s*[:\=]\s*(.+)$/iu', $line, $m)) {
                    $ansRaw = trim($m[1]);
                } elseif (preg_match('/^MARKS?\s*[:\=]\s*([0-9]+(?:\.[0-9]+)?)$/iu', $line, $m)) {
                    $marks = max(0.5, min(100.0, (float)$m[1]));
                } elseif (preg_match('/^(?:EXP|EXPLANATION)\s*[:\=]\s*(.+)$/iu', $line, $m)) {
                    $exp = trim($m[1]);
                } elseif ($qText === '') {
                    $qText = $line;
                }
            }

            if ($qText === '' || count($options) < 2 || $ansRaw === '') {
                $skipped++;
                continue;
            }

            $validKeys = array_column($options, 'key');
            $parsedAns = [];
            foreach (preg_split('/[,\s;|]+/', strtoupper($ansRaw)) ?: [] as $ck) {
                if (in_array($ck, $validKeys, true) && !in_array($ck, $parsedAns, true)) {
                    $parsedAns[] = $ck;
                }
            }
            if (empty($parsedAns)) {
                $skipped++;
                continue;
            }
            sort($parsedAns);
            $qType = count($parsedAns) > 1 ? 'multi_select' : 'mcq';

            $ins->execute([
                $quizId,
                $qType,
                $qText,
                json_encode($options, JSON_UNESCAPED_UNICODE),
                json_encode($parsedAns, JSON_UNESCAPED_UNICODE),
                $exp !== '' ? $exp : null,
                $marks,
                $nextSort++,
                $quiz['subject_id'],
                $userId,
            ]);
            $imported++;
        }

        return ['ok' => true, 'imported' => $imported, 'skipped' => $skipped];
    }

    /**
     * Reusable Question Bank browser
     */
    public static function getQuestionBank(int $excludeQuizId = 0, ?int $subjectId = null, string $search = ''): array {
        self::ensureSchema();
        $db = Database::getConnection();
        $where = ['qq.`in_question_bank` = 1', 'qq.`quiz_id` != ?'];
        $params = [$excludeQuizId];

        if ($subjectId !== null && $subjectId > 0) {
            $where[] = 'qq.`subject_id` = ?';
            $params[] = $subjectId;
        }
        if (trim($search) !== '') {
            $where[] = 'qq.`question_text` LIKE ?';
            $params[] = '%' . trim($search) . '%';
        }

        $sql = "
            SELECT qq.*, q.`title` AS `quiz_title`, s.`subject_code`, s.`subject_name`
            FROM `quiz_questions` qq
            JOIN `quizzes` q ON q.`id` = qq.`quiz_id`
            LEFT JOIN `subjects` s ON s.`id` = qq.`subject_id`
            WHERE " . implode(' AND ', $where) . "
            ORDER BY qq.`id` DESC
            LIMIT 100
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Copy selected Question Bank rows into a target quiz
     */
    public static function copyFromQuestionBank(int $targetQuizId, array $questionIds, int $userId): int {
        self::ensureSchema();
        $quiz = self::getQuizById($targetQuizId);
        if (!$quiz || empty($questionIds)) {
            return 0;
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $questionIds), static fn($v) => $v > 0)));
        if (empty($ids)) {
            return 0;
        }

        $db = Database::getConnection();
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $db->prepare("SELECT * FROM `quiz_questions` WHERE `id` IN ({$ph})");
        $stmt->execute($ids);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $nextSort = (int)$db->query("SELECT COALESCE(MAX(`sort_order`), 0) + 1 FROM `quiz_questions` WHERE `quiz_id` = " . (int)$targetQuizId)->fetchColumn();
        $ins = $db->prepare("
            INSERT INTO `quiz_questions` (
                `quiz_id`, `question_type`, `question_text`, `code_snippet`, `code_lang`,
                `image_path`, `options_json`, `correct_answers_json`, `explanation`,
                `marks`, `sort_order`, `in_question_bank`, `subject_id`, `created_by`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)
        ");

        $uploadDir = self::getUploadDir();
        $copied = 0;
        foreach ($rows as $q) {
            $newImg = null;
            if (!empty($q['image_path'])) {
                $srcPath = $uploadDir . DIRECTORY_SEPARATOR . basename((string)$q['image_path']);
                if (is_file($srcPath)) {
                    $ext = pathinfo($srcPath, PATHINFO_EXTENSION);
                    $newImg = bin2hex(random_bytes(12)) . '_' . time() . '.' . $ext;
                    @copy($srcPath, $uploadDir . DIRECTORY_SEPARATOR . $newImg);
                }
            }
            $ins->execute([
                $targetQuizId, $q['question_type'], $q['question_text'], $q['code_snippet'], $q['code_lang'],
                $newImg, $q['options_json'], $q['correct_answers_json'], $q['explanation'],
                $q['marks'], $nextSort++, $quiz['subject_id'] ?? $q['subject_id'], $userId
            ]);
            $copied++;
        }
        return $copied;
    }

    /**
     * Get student's enrolled class_id
     */
    public static function getStudentClassId(int $studentId): int {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT `class_id` FROM `student_profiles` WHERE `user_id` = ? LIMIT 1");
        $stmt->execute([$studentId]);
        return (int)($stmt->fetchColumn() ?: 0);
    }

    /**
     * Auto-finalize any expired timed in_progress attempts (for a student or globally)
     */
    public static function autoFinalizeExpiredAttempts(?int $studentId = null): void {
        self::ensureSchema();
        $db = Database::getConnection();
        if ($studentId !== null && $studentId > 0) {
            $stmt = $db->prepare("
                SELECT `id` FROM `quiz_attempts`
                WHERE `student_id` = ? AND `status` = 'in_progress' AND `expires_at` IS NOT NULL AND `expires_at` <= NOW()
            ");
            $stmt->execute([$studentId]);
        } else {
            $stmt = $db->query("
                SELECT `id` FROM `quiz_attempts`
                WHERE `status` = 'in_progress' AND `expires_at` IS NOT NULL AND `expires_at` <= NOW()
            ");
        }
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $aid) {
            self::finalizeAttempt((int)$aid, true);
        }
    }

    /**
     * List available & completed quizzes for a student
     */
    public static function getQuizzesForStudent(int $studentId, array $filters = []): array {
        self::ensureSchema();
        self::autoFinalizeExpiredAttempts($studentId);
        $db = Database::getConnection();
        $classId = self::getStudentClassId($studentId);

        $where = [
            "(q.`class_id` IS NULL OR q.`class_id` = ?)",
            "(q.`status` = 'published' OR (q.`status` = 'closed' AND EXISTS (SELECT 1 FROM `quiz_attempts` qa2 WHERE qa2.`quiz_id` = q.`id` AND qa2.`student_id` = ?)))",
        ];
        $params = [$classId, $studentId];

        if (!empty($filters['subject_id'])) {
            $where[] = 'q.`subject_id` = ?';
            $params[] = (int)$filters['subject_id'];
        }
        if (!empty($filters['type']) && array_key_exists($filters['type'], self::QUIZ_TYPES)) {
            $where[] = 'q.`quiz_type` = ?';
            $params[] = $filters['type'];
        }

        $sql = "
            SELECT
                q.*,
                s.`subject_name`,
                s.`subject_code`,
                u.`name` AS `creator_name`,
                (SELECT COUNT(*) FROM `quiz_questions` qq WHERE qq.`quiz_id` = q.`id`) AS `question_count`,
                (SELECT COALESCE(SUM(qq.`marks`), 0) FROM `quiz_questions` qq WHERE qq.`quiz_id` = q.`id`) AS `total_marks`
            FROM `quizzes` q
            LEFT JOIN `subjects` s ON s.`id` = q.`subject_id`
            LEFT JOIN `users` u ON u.`id` = q.`created_by`
            WHERE " . implode(' AND ', $where) . "
            ORDER BY FIELD(q.`status`, 'published', 'closed'), q.`created_at` DESC
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $quizzes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch student's attempts summary
        $aStmt = $db->prepare("
            SELECT `id`, `quiz_id`, `status`, `percentage`, `passed`
            FROM `quiz_attempts`
            WHERE `student_id` = ?
            ORDER BY `id` DESC
        ");
        $aStmt->execute([$studentId]);
        $attemptsByQuiz = [];
        foreach ($aStmt->fetchAll(PDO::FETCH_ASSOC) as $a) {
            $attemptsByQuiz[(int)$a['quiz_id']][] = $a;
        }

        $now = time();
        foreach ($quizzes as &$q) {
            $qid = (int)$q['id'];
            $list = $attemptsByQuiz[$qid] ?? [];
            $submitted = array_filter($list, static fn($x) => $x['status'] !== 'in_progress');
            $active = null;
            foreach ($list as $x) {
                if ($x['status'] === 'in_progress') {
                    $active = (int)$x['id'];
                    break;
                }
            }
            $bestPct = null;
            $lastSubmittedId = null;
            foreach ($submitted as $s) {
                if ($lastSubmittedId === null) {
                    $lastSubmittedId = (int)$s['id'];
                }
                if ($bestPct === null || (float)$s['percentage'] > $bestPct) {
                    $bestPct = (float)$s['percentage'];
                }
            }

            $q['attempts_used'] = count($submitted);
            $q['active_attempt_id'] = $active;
            $q['best_percentage'] = $bestPct;
            $q['last_attempt_id'] = $lastSubmittedId;
            $q['requires_pin'] = !empty($q['access_code']);

            // Compute availability
            $maxAtt = (int)$q['max_attempts'];
            if ($active !== null) {
                $q['availability_state'] = 'in_progress';
            } elseif ($q['status'] !== 'published') {
                $q['availability_state'] = 'closed';
            } elseif (!empty($q['available_from']) && strtotime((string)$q['available_from']) > $now) {
                $q['availability_state'] = 'upcoming';
            } elseif (!empty($q['available_until']) && strtotime((string)$q['available_until']) < $now) {
                $q['availability_state'] = 'closed';
            } elseif ($maxAtt > 0 && count($submitted) >= $maxAtt) {
                $q['availability_state'] = 'maxed';
            } else {
                $q['availability_state'] = 'open';
            }
        }
        unset($q);

        return $quizzes;
    }

    /**
     * Start a new attempt or resume an existing active attempt
     */
    public static function startOrResumeAttempt(int $quizId, int $studentId, ?string $enteredPin = null): array {
        self::ensureSchema();
        if (!self::isEnabled()) {
            return ['ok' => false, 'error' => 'Online Quizzes are currently disabled by the Master Controller.'];
        }
        self::autoFinalizeExpiredAttempts($studentId);

        $db = Database::getConnection();
        $quiz = self::getQuizById($quizId);
        if (!$quiz || $quiz['status'] !== 'published') {
            return ['ok' => false, 'error' => 'This quiz is not currently available.'];
        }

        $studentClassId = self::getStudentClassId($studentId);
        if ($quiz['class_id'] !== null && (int)$quiz['class_id'] !== $studentClassId) {
            return ['ok' => false, 'error' => 'This quiz is not assigned to your batch.'];
        }

        // Check active attempt first (resume without re-checking PIN)
        $actStmt = $db->prepare("
            SELECT `id` FROM `quiz_attempts`
            WHERE `quiz_id` = ? AND `student_id` = ? AND `status` = 'in_progress'
            ORDER BY `id` DESC LIMIT 1
        ");
        $actStmt->execute([$quizId, $studentId]);
        $activeId = (int)($actStmt->fetchColumn() ?: 0);
        if ($activeId > 0) {
            return ['ok' => true, 'attempt_id' => $activeId, 'resumed' => true];
        }

        // Check schedule window
        $now = time();
        if (!empty($quiz['available_from']) && strtotime((string)$quiz['available_from']) > $now) {
            return ['ok' => false, 'error' => 'This quiz has not opened yet. Opens: ' . date('M j, Y g:i A', strtotime((string)$quiz['available_from']))];
        }
        if (!empty($quiz['available_until']) && strtotime((string)$quiz['available_until']) < $now) {
            return ['ok' => false, 'error' => 'This quiz deadline has passed.'];
        }

        // Check optional Exam PIN
        if (!empty($quiz['access_code'])) {
            if (!hash_equals(strtoupper(trim((string)$quiz['access_code'])), strtoupper(trim((string)($enteredPin ?? ''))))) {
                return ['ok' => false, 'error' => 'Incorrect Exam PIN / Access Code. Please check with your lecturer.'];
            }
        }

        // Check attempt limit
        $usedStmt = $db->prepare("
            SELECT COUNT(*) FROM `quiz_attempts`
            WHERE `quiz_id` = ? AND `student_id` = ? AND `status` IN ('submitted', 'auto_submitted')
        ");
        $usedStmt->execute([$quizId, $studentId]);
        $used = (int)$usedStmt->fetchColumn();
        $maxAtt = (int)$quiz['max_attempts'];
        if ($maxAtt > 0 && $used >= $maxAtt) {
            return ['ok' => false, 'error' => 'You have reached the maximum allowed attempts (' . $maxAtt . ') for this quiz.'];
        }

        $questions = self::getQuestions($quizId);
        if (empty($questions)) {
            return ['ok' => false, 'error' => 'This quiz currently has no questions.'];
        }

        $qIds = array_map(static fn($q) => (int)$q['id'], $questions);
        if ((int)$quiz['shuffle_questions'] === 1) {
            shuffle($qIds);
        }

        $optionOrder = [];
        $totalMarks = 0.0;
        foreach ($questions as $q) {
            $totalMarks += (float)$q['marks'];
            if (in_array($q['question_type'], ['mcq', 'multi_select', 'code_mcq'], true) && !empty($q['options'])) {
                $keys = array_column($q['options'], 'key');
                if ((int)$quiz['shuffle_options'] === 1) {
                    shuffle($keys);
                }
                $optionOrder[(int)$q['id']] = $keys;
            }
        }

        // Timed vs Untimed expires_at
        $expiresAt = null;
        if ((int)$quiz['is_timed'] === 1 && (int)$quiz['time_limit_minutes'] > 0) {
            $expiresAt = date('Y-m-d H:i:s', time() + ((int)$quiz['time_limit_minutes'] * 60));
        }

        $ins = $db->prepare("
            INSERT INTO `quiz_attempts` (
                `quiz_id`, `student_id`, `attempt_number`, `status`,
                `question_order_json`, `option_order_json`,
                `total_questions`, `total_marks`, `started_at`, `expires_at`
            ) VALUES (?, ?, ?, 'in_progress', ?, ?, ?, ?, NOW(), ?)
        ");
        $ins->execute([
            $quizId,
            $studentId,
            $used + 1,
            json_encode($qIds),
            json_encode($optionOrder),
            count($questions),
            $totalMarks,
            $expiresAt,
        ]);

        return ['ok' => true, 'attempt_id' => (int)$db->lastInsertId(), 'resumed' => false];
    }

    /**
     * Load active attempt payload for student runner.
     * STRICT SECURITY: NEVER includes correct_answers or explanation!
     */
    public static function getAttemptForRunner(int $attemptId, int $studentId): array {
        self::ensureSchema();
        $db = Database::getConnection();

        $stmt = $db->prepare("SELECT * FROM `quiz_attempts` WHERE `id` = ? AND `student_id` = ? LIMIT 1");
        $stmt->execute([$attemptId, $studentId]);
        $attempt = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$attempt) {
            return ['ok' => false, 'error' => 'Quiz attempt not found.'];
        }

        if ($attempt['status'] !== 'in_progress') {
            return ['ok' => false, 'finished' => true, 'attempt_id' => $attemptId];
        }

        $remainingSeconds = null;
        if (!empty($attempt['expires_at'])) {
            $remainingSeconds = strtotime((string)$attempt['expires_at']) - time();
            if ($remainingSeconds <= 0) {
                self::finalizeAttempt($attemptId, true);
                return ['ok' => false, 'expired' => true, 'attempt_id' => $attemptId];
            }
        }

        $quiz = self::getQuizById((int)$attempt['quiz_id']);
        $allQuestions = self::getQuestions((int)$attempt['quiz_id']);
        $qMap = [];
        foreach ($allQuestions as $q) {
            $qMap[(int)$q['id']] = $q;
        }

        $qOrder = json_decode((string)($attempt['question_order_json'] ?? '[]'), true) ?: array_keys($qMap);
        $optOrder = json_decode((string)($attempt['option_order_json'] ?? '{}'), true) ?: [];

        // Strip correct answers and explanations!
        $safeQuestions = [];
        foreach ($qOrder as $qid) {
            $qid = (int)$qid;
            if (!isset($qMap[$qid])) {
                continue;
            }
            $q = $qMap[$qid];
            $opts = $q['options'];
            if (isset($optOrder[$qid]) && is_array($optOrder[$qid]) && !empty($opts)) {
                $optByKey = [];
                foreach ($opts as $o) {
                    $optByKey[$o['key']] = $o;
                }
                $orderedOpts = [];
                foreach ($optOrder[$qid] as $ok) {
                    if (isset($optByKey[$ok])) {
                        $orderedOpts[] = $optByKey[$ok];
                    }
                }
                if (count($orderedOpts) === count($opts)) {
                    $opts = $orderedOpts;
                }
            }

            $safeQuestions[] = [
                'id'            => $qid,
                'question_type' => $q['question_type'],
                'question_text' => $q['question_text'],
                'code_snippet'  => $q['code_snippet'],
                'code_lang'     => $q['code_lang'],
                'image_path'    => $q['image_path'],
                'options'       => $opts,
                'marks'         => (float)$q['marks'],
            ];
        }

        // Load saved draft answers
        $ansStmt = $db->prepare("SELECT `question_id`, `selected_answers_json`, `is_flagged` FROM `quiz_attempt_answers` WHERE `attempt_id` = ?");
        $ansStmt->execute([$attemptId]);
        $savedAnswers = [];
        foreach ($ansStmt->fetchAll(PDO::FETCH_ASSOC) as $a) {
            $savedAnswers[(int)$a['question_id']] = [
                'selected'   => json_decode((string)($a['selected_answers_json'] ?? '[]'), true) ?: [],
                'is_flagged' => ((int)$a['is_flagged'] === 1),
            ];
        }

        return [
            'ok'                => true,
            'quiz'              => $quiz,
            'attempt'           => $attempt,
            'remaining_seconds' => $remainingSeconds,
            'questions'         => $safeQuestions,
            'saved_answers'     => $savedAnswers,
        ];
    }

    /**
     * Auto-save a student's draft answer and/or flag status
     */
    public static function saveAnswerDraft(int $attemptId, int $studentId, int $questionId, array $selectedAnswers, ?bool $isFlagged = null): array {
        self::ensureSchema();
        $db = Database::getConnection();

        $stmt = $db->prepare("SELECT `id`, `quiz_id`, `status`, `expires_at` FROM `quiz_attempts` WHERE `id` = ? AND `student_id` = ? LIMIT 1");
        $stmt->execute([$attemptId, $studentId]);
        $attempt = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$attempt) {
            return ['ok' => false, 'error' => 'Attempt not found.'];
        }
        if ($attempt['status'] !== 'in_progress') {
            return ['ok' => false, 'expired' => true, 'error' => 'This quiz attempt has already been submitted.'];
        }
        if (!empty($attempt['expires_at']) && strtotime((string)$attempt['expires_at']) <= time()) {
            self::finalizeAttempt($attemptId, true);
            return ['ok' => false, 'expired' => true, 'error' => 'Time is up! Your quiz has been auto-submitted.'];
        }

        // Verify question belongs to this quiz
        $qChk = $db->prepare("SELECT `id` FROM `quiz_questions` WHERE `id` = ? AND `quiz_id` = ? LIMIT 1");
        $qChk->execute([$questionId, (int)$attempt['quiz_id']]);
        if (!$qChk->fetchColumn()) {
            return ['ok' => false, 'error' => 'Invalid question.'];
        }

        $cleanAns = array_values(array_map(static fn($v) => trim((string)$v), $selectedAnswers));
        $ansJson = json_encode($cleanAns, JSON_UNESCAPED_UNICODE);

        if ($isFlagged === null) {
            $db->prepare("
                INSERT INTO `quiz_attempt_answers` (`attempt_id`, `question_id`, `selected_answers_json`)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE `selected_answers_json` = VALUES(`selected_answers_json`), `updated_at` = NOW()
            ")->execute([$attemptId, $questionId, $ansJson]);
        } else {
            $flagInt = $isFlagged ? 1 : 0;
            $db->prepare("
                INSERT INTO `quiz_attempt_answers` (`attempt_id`, `question_id`, `selected_answers_json`, `is_flagged`)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE `selected_answers_json` = VALUES(`selected_answers_json`), `is_flagged` = VALUES(`is_flagged`), `updated_at` = NOW()
            ")->execute([$attemptId, $questionId, $ansJson, $flagInt]);
        }

        return ['ok' => true, 'saved_at' => date('g:i:s A')];
    }

    /**
     * Increment tab-switch violation counter
     */
    public static function logTabSwitch(int $attemptId, int $studentId): array {
        self::ensureSchema();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            UPDATE `quiz_attempts`
            SET `tab_switches` = `tab_switches` + 1
            WHERE `id` = ? AND `student_id` = ? AND `status` = 'in_progress'
        ");
        $stmt->execute([$attemptId, $studentId]);

        $cStmt = $db->prepare("SELECT `tab_switches` FROM `quiz_attempts` WHERE `id` = ? AND `student_id` = ? LIMIT 1");
        $cStmt->execute([$attemptId, $studentId]);
        return ['ok' => true, 'tab_switches' => (int)($cStmt->fetchColumn() ?: 0)];
    }

    /**
     * Server-side auto-grading & finalization of an attempt
     */
    public static function finalizeAttempt(int $attemptId, bool $autoSubmitted = false): array {
        self::ensureSchema();
        $db = Database::getConnection();

        $db->beginTransaction();
        try {
            $stmt = $db->prepare("SELECT * FROM `quiz_attempts` WHERE `id` = ? FOR UPDATE");
            $stmt->execute([$attemptId]);
            $attempt = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$attempt) {
                $db->rollBack();
                return ['ok' => false, 'error' => 'Attempt not found.'];
            }
            if ($attempt['status'] !== 'in_progress') {
                $db->commit();
                return ['ok' => true, 'already_submitted' => true, 'attempt_id' => $attemptId];
            }

            $quiz = self::getQuizById((int)$attempt['quiz_id']);
            $questions = self::getQuestions((int)$attempt['quiz_id']);

            $ansStmt = $db->prepare("SELECT * FROM `quiz_attempt_answers` WHERE `attempt_id` = ?");
            $ansStmt->execute([$attemptId]);
            $ansMap = [];
            foreach ($ansStmt->fetchAll(PDO::FETCH_ASSOC) as $a) {
                $ansMap[(int)$a['question_id']] = json_decode((string)($a['selected_answers_json'] ?? '[]'), true) ?: [];
            }

            $totalMarks = 0.0;
            $obtainedMarks = 0.0;

            $updAns = $db->prepare("
                INSERT INTO `quiz_attempt_answers` (`attempt_id`, `question_id`, `selected_answers_json`, `is_correct`, `marks_awarded`)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE `is_correct` = VALUES(`is_correct`), `marks_awarded` = VALUES(`marks_awarded`)
            ");

            foreach ($questions as $q) {
                $qid = (int)$q['id'];
                $qMarks = (float)$q['marks'];
                $totalMarks += $qMarks;

                $selected = $ansMap[$qid] ?? [];
                $correct = $q['correct_answers'];
                $isCorrect = false;

                if (!empty($selected)) {
                    if ($q['question_type'] === 'multi_select') {
                        $sNorm = array_unique(array_map(static fn($v) => strtoupper(trim((string)$v)), $selected));
                        $cNorm = array_unique(array_map(static fn($v) => strtoupper(trim((string)$v)), $correct));
                        sort($sNorm);
                        sort($cNorm);
                        $isCorrect = (!empty($cNorm) && $sNorm === $cNorm);
                    } elseif ($q['question_type'] === 'short_answer') {
                        $userText = strtolower(preg_replace('/\s+/', ' ', trim((string)($selected[0] ?? ''))) ?? '');
                        if ($userText !== '') {
                            foreach ($correct as $acc) {
                                $accNorm = strtolower(preg_replace('/\s+/', ' ', trim((string)$acc)) ?? '');
                                if ($userText === $accNorm) {
                                    $isCorrect = true;
                                    break;
                                }
                            }
                        }
                    } else { // mcq, true_false, code_mcq
                        $uKey = strtoupper(trim((string)($selected[0] ?? '')));
                        $cKey = strtoupper(trim((string)($correct[0] ?? '')));
                        $isCorrect = ($uKey !== '' && $uKey === $cKey);
                    }
                }

                $awarded = $isCorrect ? $qMarks : 0.0;
                $obtainedMarks += $awarded;

                $updAns->execute([
                    $attemptId,
                    $qid,
                    json_encode(array_values($selected), JSON_UNESCAPED_UNICODE),
                    $isCorrect ? 1 : 0,
                    $awarded,
                ]);
            }

            $percentage = $totalMarks > 0 ? round(($obtainedMarks / $totalMarks) * 100, 2) : 0.0;
            $passThreshold = (float)($quiz['pass_percentage'] ?? 50.0);
            $passed = $percentage >= $passThreshold ? 1 : 0;

            $startedTs = strtotime((string)$attempt['started_at']) ?: time();
            $timeSpent = max(1, time() - $startedTs);
            if (!empty($attempt['expires_at'])) {
                $maxSec = max(1, strtotime((string)$attempt['expires_at']) - $startedTs);
                if ($timeSpent > $maxSec) {
                    $timeSpent = $maxSec;
                }
            }

            $finalStatus = $autoSubmitted ? 'auto_submitted' : 'submitted';
            $db->prepare("
                UPDATE `quiz_attempts` SET
                    `status` = ?,
                    `total_questions` = ?,
                    `total_marks` = ?,
                    `obtained_marks` = ?,
                    `percentage` = ?,
                    `passed` = ?,
                    `submitted_at` = NOW(),
                    `time_spent_seconds` = ?
                WHERE `id` = ?
            ")->execute([
                $finalStatus,
                count($questions),
                $totalMarks,
                $obtainedMarks,
                $percentage,
                $passed,
                $timeSpent,
                $attemptId,
            ]);

            $db->commit();
            return [
                'ok'             => true,
                'attempt_id'     => $attemptId,
                'obtained_marks' => $obtainedMarks,
                'total_marks'    => $totalMarks,
                'percentage'     => $percentage,
                'passed'         => (bool)$passed,
            ];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('QuizManager::finalizeAttempt error: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Failed to grade quiz attempt.'];
        }
    }

    /**
     * Get full result & optional answer review respecting show_results_mode
     */
    public static function getAttemptReview(int $attemptId, int $viewerId, string $viewerRole): ?array {
        self::ensureSchema();
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT qa.*, u.`name` AS `student_name`, u.`email` AS `student_email`,
                   sp.`student_code`, sp.`mis_number`, c.`class_name`
            FROM `quiz_attempts` qa
            JOIN `users` u ON u.`id` = qa.`student_id`
            LEFT JOIN `student_profiles` sp ON sp.`user_id` = qa.`student_id`
            LEFT JOIN `classes` c ON c.`id` = sp.`class_id`
            WHERE qa.`id` = ?
            LIMIT 1
        ");
        $stmt->execute([$attemptId]);
        $attempt = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$attempt) {
            return null;
        }

        $quiz = self::getQuizById((int)$attempt['quiz_id']);
        if (!$quiz) {
            return null;
        }

        $isStaff = in_array($viewerRole, ['master', 'admin'], true)
            || ($viewerRole === 'teacher' && (int)$quiz['created_by'] === $viewerId);

        if (!$isStaff && (int)$attempt['student_id'] !== $viewerId) {
            return null;
        }

        $mode = (string)$quiz['show_results_mode'];
        $quizClosed = ($quiz['status'] === 'closed')
            || (!empty($quiz['available_until']) && strtotime((string)$quiz['available_until']) < time());

        $showScore = $isStaff || $mode !== 'after_close' || $quizClosed;
        $showAnswers = $isStaff || $mode === 'immediate' || ($mode === 'after_close' && $quizClosed);

        $questions = [];
        if ($showAnswers) {
            $allQ = self::getQuestions((int)$attempt['quiz_id']);
            $qMap = [];
            foreach ($allQ as $q) {
                $qMap[(int)$q['id']] = $q;
            }
            $aStmt = $db->prepare("SELECT * FROM `quiz_attempt_answers` WHERE `attempt_id` = ?");
            $aStmt->execute([$attemptId]);
            $aMap = [];
            foreach ($aStmt->fetchAll(PDO::FETCH_ASSOC) as $a) {
                $aMap[(int)$a['question_id']] = $a;
            }
            $qOrder = json_decode((string)($attempt['question_order_json'] ?? '[]'), true) ?: array_keys($qMap);
            foreach ($qOrder as $qid) {
                $qid = (int)$qid;
                if (!isset($qMap[$qid])) {
                    continue;
                }
                $q = $qMap[$qid];
                $aRow = $aMap[$qid] ?? null;
                $q['student_answers'] = $aRow ? (json_decode((string)($aRow['selected_answers_json'] ?? '[]'), true) ?: []) : [];
                $q['is_correct'] = $aRow ? ((int)$aRow['is_correct'] === 1) : false;
                $q['marks_awarded'] = $aRow ? (float)$aRow['marks_awarded'] : 0.0;
                $questions[] = $q;
            }
        }

        // Can student retake?
        $canRetake = false;
        if (!$isStaff && $quiz['status'] === 'published') {
            $usedStmt = $db->prepare("SELECT COUNT(*) FROM `quiz_attempts` WHERE `quiz_id` = ? AND `student_id` = ? AND `status` IN ('submitted', 'auto_submitted')");
            $usedStmt->execute([(int)$quiz['id'], $viewerId]);
            $used = (int)$usedStmt->fetchColumn();
            $maxAtt = (int)$quiz['max_attempts'];
            $inWindow = (empty($quiz['available_until']) || strtotime((string)$quiz['available_until']) >= time());
            $canRetake = $inWindow && ($maxAtt === 0 || $used < $maxAtt);
        }

        return [
            'attempt'      => $attempt,
            'quiz'         => $quiz,
            'is_staff'     => $isStaff,
            'show_score'   => $showScore,
            'show_answers' => $showAnswers,
            'questions'    => $questions,
            'can_retake'   => $canRetake,
        ];
    }

    /**
     * Google Forms-style Responses & Analytics for a quiz
     */
    public static function getQuizAnalytics(int $quizId): array {
        self::ensureSchema();
        self::autoFinalizeExpiredAttempts();
        $db = Database::getConnection();

        $attStmt = $db->prepare("
            SELECT qa.*, u.`name` AS `student_name`, u.`email` AS `student_email`,
                   sp.`student_code`, sp.`mis_number`, c.`class_name`
            FROM `quiz_attempts` qa
            JOIN `users` u ON u.`id` = qa.`student_id`
            LEFT JOIN `student_profiles` sp ON sp.`user_id` = qa.`student_id`
            LEFT JOIN `classes` c ON c.`id` = sp.`class_id`
            WHERE qa.`quiz_id` = ?
            ORDER BY qa.`id` DESC
        ");
        $attStmt->execute([$quizId]);
        $attempts = $attStmt->fetchAll(PDO::FETCH_ASSOC);

        $submitted = array_filter($attempts, static fn($a) => $a['status'] !== 'in_progress');
        $totalSub = count($submitted);
        $uniqueStudents = [];
        $sumPct = 0.0;
        $sumTime = 0;
        $highest = null;
        $lowest = null;
        $passCount = 0;
        $tabFlagged = 0;
        $buckets = ['0-39%' => 0, '40-59%' => 0, '60-79%' => 0, '80-100%' => 0];

        foreach ($submitted as $a) {
            $uniqueStudents[(int)$a['student_id']] = true;
            $pct = (float)$a['percentage'];
            $sumPct += $pct;
            $sumTime += (int)$a['time_spent_seconds'];
            if ($highest === null || $pct > $highest) $highest = $pct;
            if ($lowest === null || $pct < $lowest) $lowest = $pct;
            if ((int)$a['passed'] === 1) $passCount++;
            if ((int)$a['tab_switches'] > 0) $tabFlagged++;

            if ($pct < 40) $buckets['0-39%']++;
            elseif ($pct < 60) $buckets['40-59%']++;
            elseif ($pct < 80) $buckets['60-79%']++;
            else $buckets['80-100%']++;
        }

        // Most missed questions
        $missStmt = $db->prepare("
            SELECT
                qq.`id`,
                qq.`question_text`,
                qq.`question_type`,
                qq.`marks`,
                COUNT(qaa.`id`) AS `answered_count`,
                SUM(CASE WHEN qaa.`is_correct` = 1 THEN 1 ELSE 0 END) AS `correct_count`,
                SUM(CASE WHEN qaa.`is_correct` = 0 THEN 1 ELSE 0 END) AS `wrong_count`
            FROM `quiz_questions` qq
            LEFT JOIN `quiz_attempt_answers` qaa ON qaa.`question_id` = qq.`id`
            LEFT JOIN `quiz_attempts` qa ON qa.`id` = qaa.`attempt_id` AND qa.`status` IN ('submitted', 'auto_submitted')
            WHERE qq.`quiz_id` = ?
            GROUP BY qq.`id`, qq.`question_text`, qq.`question_type`, qq.`marks`
            ORDER BY `wrong_count` DESC, qq.`sort_order` ASC
        ");
        $missStmt->execute([$quizId]);
        $questionStats = $missStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($questionStats as &$qs) {
            $tot = (int)$qs['correct_count'] + (int)$qs['wrong_count'];
            $qs['accuracy_pct'] = $tot > 0 ? round(((int)$qs['correct_count'] / $tot) * 100, 1) : 0.0;
        }
        unset($qs);

        return [
            'summary' => [
                'total_attempts'       => $totalSub,
                'unique_students'      => count($uniqueStudents),
                'avg_percentage'       => $totalSub > 0 ? round($sumPct / $totalSub, 1) : 0.0,
                'highest_percentage'   => $highest ?? 0.0,
                'lowest_percentage'    => $lowest ?? 0.0,
                'pass_count'           => $passCount,
                'pass_rate'            => $totalSub > 0 ? round(($passCount / $totalSub) * 100, 1) : 0.0,
                'avg_time_seconds'     => $totalSub > 0 ? (int)round($sumTime / $totalSub) : 0,
                'flagged_tab_attempts' => $tabFlagged,
            ],
            'buckets'        => $buckets,
            'question_stats' => $questionStats,
            'attempts'       => $attempts,
        ];
    }

    /**
     * Delete a student attempt (e.g., to allow a clean retake)
     */
    public static function deleteAttempt(int $attemptId, int $quizId): bool {
        self::ensureSchema();
        $db = Database::getConnection();
        return $db->prepare("DELETE FROM `quiz_attempts` WHERE `id` = ? AND `quiz_id` = ?")->execute([$attemptId, $quizId]);
    }

    /**
     * Export UTF-8 Excel-compatible CSV marksheet
     */
    public static function generateMarksheetCsv(int $quizId): string {
        $analytics = self::getQuizAnalytics($quizId);
        $fp = fopen('php://temp', 'r+');
        // UTF-8 BOM for Microsoft Excel compatibility
        fwrite($fp, "\xEF\xBB\xBF");
        fputcsv($fp, [
            'Student Code', 'MIS Number', 'Student Name', 'Batch',
            'Attempt #', 'Status', 'Marks Obtained', 'Total Marks',
            'Percentage (%)', 'Result', 'Time Spent', 'Tab Switches', 'Submitted At'
        ]);
        foreach ($analytics['attempts'] as $a) {
            fputcsv($fp, [
                $a['student_code'] ?? '',
                $a['mis_number'] ?? '',
                $a['student_name'] ?? '',
                $a['class_name'] ?? '',
                $a['attempt_number'],
                ucfirst(str_replace('_', ' ', (string)$a['status'])),
                $a['obtained_marks'],
                $a['total_marks'],
                $a['percentage'],
                $a['status'] === 'in_progress' ? 'Pending' : ((int)$a['passed'] === 1 ? 'PASS' : 'FAIL'),
                self::formatDuration((int)$a['time_spent_seconds']),
                $a['tab_switches'],
                $a['submitted_at'] ?? '',
            ]);
        }
        rewind($fp);
        $csv = stream_get_contents($fp) ?: '';
        fclose($fp);
        return $csv;
    }

    public static function formatDuration(int $seconds): string {
        if ($seconds <= 0) return '0s';
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;
        if ($h > 0) return sprintf('%dh %dm %ds', $h, $m, $s);
        if ($m > 0) return sprintf('%dm %ds', $m, $s);
        return sprintf('%ds', $s);
    }

    private static function parseDateTimeLocal(?string $val): ?string {
        $val = trim((string)$val);
        if ($val === '') {
            return null;
        }
        $ts = strtotime(str_replace('T', ' ', $val));
        return $ts ? date('Y-m-d H:i:s', $ts) : null;
    }
}
