<?php
/**
 * Final Projects Manager Helper
 * Manages dynamic project tracks, student multi-file submissions (ZIP/RAR + PDF/Word + Drive/GitHub Link),
 * anytime student editing/replacing, and Admin/Teacher tracking & review.
 * NVTI Baddegama National Diploma Portal
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/Uploader.php';

class ProjectManager {

    private static bool $schemaEnsured = false;

    /**
     * Ensure project_tracks and student_projects tables & upload directory exist.
     */
    public static function ensureSchema(): void {
        if (self::$schemaEnsured) {
            return;
        }
        self::$schemaEnsured = true;

        if (!is_dir(PROJECT_UPLOAD_PATH)) {
            @mkdir(PROJECT_UPLOAD_PATH, 0755, true);
        }

        $db = Database::getConnection();

        $db->exec("CREATE TABLE IF NOT EXISTS `project_tracks` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `track_key` VARCHAR(60) NOT NULL UNIQUE,
          `title` VARCHAR(150) NOT NULL,
          `title_si` VARCHAR(150) DEFAULT NULL,
          `description` VARCHAR(255) DEFAULT NULL,
          `icon` VARCHAR(60) NOT NULL DEFAULT 'bi-folder2-open',
          `accent_color` VARCHAR(30) NOT NULL DEFAULT '#7A1418',
          `sort_order` INT NOT NULL DEFAULT 0,
          `is_active` TINYINT(1) NOT NULL DEFAULT 1,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $count = (int)$db->query("SELECT COUNT(*) FROM `project_tracks`")->fetchColumn();
        if ($count === 0) {
            $db->exec("INSERT IGNORE INTO `project_tracks` (`track_key`, `title`, `title_si`, `description`, `icon`, `accent_color`, `sort_order`, `is_active`) VALUES
              ('graphic', 'Graphic Design Project', 'ග්‍රැෆික් නිර්මාණ ව්‍යාපෘතිය', 'Logo, Branding, Posters & Visual Design Portfolio', 'bi-palette-fill', '#db2777', 1, 1),
              ('web', 'Web Development Project', 'වෙබ් අඩවි නිර්මාණ ව්‍යාපෘතිය', 'HTML / CSS / JS / PHP / MySQL Web Application', 'bi-globe2', '#2563eb', 2, 1),
              ('desktop', 'Desktop Application Project', 'ඩෙස්ක්ටොප් මෘදුකාංග ව්‍යාපෘතිය', 'Java / C# / Python Desktop Software System', 'bi-pc-display', '#7c3aed', 3, 1),
              ('mobile', 'Mobile Application Project', 'ජංගම දුරකථන යෙදුම් ව්‍යාපෘතිය', 'Android / Flutter / React Native Mobile App', 'bi-phone-fill', '#059669', 4, 1);");
        }

        $db->exec("CREATE TABLE IF NOT EXISTS `student_projects` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `student_id` INT NOT NULL,
          `batch_id` INT DEFAULT NULL,
          `track_id` INT NOT NULL,
          `project_title` VARCHAR(200) DEFAULT NULL,
          `notes` TEXT DEFAULT NULL,
          `zip_filename` VARCHAR(255) DEFAULT NULL,
          `zip_original_name` VARCHAR(255) DEFAULT NULL,
          `zip_size` BIGINT UNSIGNED DEFAULT NULL,
          `doc_filename` VARCHAR(255) DEFAULT NULL,
          `doc_original_name` VARCHAR(255) DEFAULT NULL,
          `doc_size` BIGINT UNSIGNED DEFAULT NULL,
          `external_link` VARCHAR(500) DEFAULT NULL,
          `status` ENUM('submitted', 'approved', 'needs_revision') NOT NULL DEFAULT 'submitted',
          `reviewer_comment` TEXT DEFAULT NULL,
          `reviewed_by` INT DEFAULT NULL,
          `reviewed_at` TIMESTAMP NULL DEFAULT NULL,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          UNIQUE KEY `uniq_student_project_track` (`student_id`, `track_id`),
          KEY `idx_student_projects_batch` (`batch_id`),
          KEY `idx_student_projects_status` (`status`),
          FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
          FOREIGN KEY (`batch_id`) REFERENCES `classes`(`id`) ON DELETE SET NULL,
          FOREIGN KEY (`track_id`) REFERENCES `project_tracks`(`id`) ON DELETE CASCADE,
          FOREIGN KEY (`reviewed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }

    /**
     * Format byte count for human display
     */
    public static function formatBytes(?int $bytes): string {
        if (!$bytes || $bytes <= 0) {
            return '0 KB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        return number_format(max(1, round($bytes / 1024))) . ' KB';
    }

    /**
     * Curated safe Bootstrap icon options for project tracks
     */
    public static function getAvailableIcons(): array {
        return [
            'bi-palette-fill'      => 'Palette (Graphic Design)',
            'bi-globe2'            => 'Globe (Web Development)',
            'bi-pc-display'        => 'Desktop PC (Desktop App)',
            'bi-phone-fill'        => 'Smartphone (Mobile App)',
            'bi-database-fill'     => 'Database / Backend',
            'bi-cpu-fill'          => 'IoT / Hardware / AI',
            'bi-film'              => 'Multimedia / Video',
            'bi-diagram-3-fill'    => 'Networking / Systems',
            'bi-code-square'       => 'Software / Coding',
            'bi-folder2-open'      => 'General Project',
        ];
    }

    /**
     * Fetch project tracks
     */
    public static function getTracks(bool $activeOnly = true): array {
        self::ensureSchema();
        $db = Database::getConnection();
        $sql = "SELECT * FROM project_tracks";
        if ($activeOnly) {
            $sql .= " WHERE is_active = 1";
        }
        $sql .= " ORDER BY sort_order ASC, id ASC";
        return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Admin: Create or update a project track
     */
    public static function saveTrack(?int $id, array $data): array {
        self::ensureSchema();
        $db = Database::getConnection();

        $title = trim((string)($data['title'] ?? ''));
        $titleSi = trim((string)($data['title_si'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));
        $icon = trim((string)($data['icon'] ?? 'bi-folder2-open'));
        $accentColor = trim((string)($data['accent_color'] ?? '#7A1418'));
        $sortOrder = (int)($data['sort_order'] ?? 0);
        $isActive = isset($data['is_active']) ? (int)(bool)$data['is_active'] : 1;

        if ($title === '' || mb_strlen($title) > 150) {
            return ['success' => false, 'error' => 'Track title is required (max 150 characters).'];
        }

        $allowedIcons = array_keys(self::getAvailableIcons());
        if (!in_array($icon, $allowedIcons, true)) {
            $icon = 'bi-folder2-open';
        }

        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor)) {
            $accentColor = '#7A1418';
        }

        if ($id !== null && $id > 0) {
            $stmt = $db->prepare("
                UPDATE project_tracks
                SET title = ?, title_si = ?, description = ?, icon = ?, accent_color = ?, sort_order = ?, is_active = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $title,
                $titleSi !== '' ? $titleSi : null,
                $description !== '' ? mb_substr($description, 0, 255) : null,
                $icon,
                $accentColor,
                $sortOrder,
                $isActive,
                $id
            ]);
            return ['success' => true, 'id' => $id, 'action' => 'updated'];
        }

        // Generate unique track_key slug
        $baseSlug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $title), '_'));
        if ($baseSlug === '') {
            $baseSlug = 'track';
        }
        $baseSlug = substr($baseSlug, 0, 48);
        $slug = $baseSlug;
        $suffix = 1;
        $chk = $db->prepare("SELECT id FROM project_tracks WHERE track_key = ? LIMIT 1");
        while (true) {
            $chk->execute([$slug]);
            if (!$chk->fetchColumn()) {
                break;
            }
            $suffix++;
            $slug = substr($baseSlug, 0, 44) . '_' . $suffix;
        }

        if ($sortOrder <= 0) {
            $maxOrder = (int)$db->query("SELECT COALESCE(MAX(sort_order), 0) FROM project_tracks")->fetchColumn();
            $sortOrder = $maxOrder + 1;
        }

        $ins = $db->prepare("
            INSERT INTO project_tracks (track_key, title, title_si, description, icon, accent_color, sort_order, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ins->execute([
            $slug,
            $title,
            $titleSi !== '' ? $titleSi : null,
            $description !== '' ? mb_substr($description, 0, 255) : null,
            $icon,
            $accentColor,
            $sortOrder,
            $isActive
        ]);

        return ['success' => true, 'id' => (int)$db->lastInsertId(), 'action' => 'created'];
    }

    /**
     * Admin: Toggle active/hidden state of a project track
     */
    public static function toggleTrackStatus(int $trackId): array {
        self::ensureSchema();
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, title, is_active FROM project_tracks WHERE id = ? LIMIT 1");
        $stmt->execute([$trackId]);
        $track = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$track) {
            return ['success' => false, 'error' => 'Project track not found.'];
        }
        $newState = ((int)$track['is_active'] === 1) ? 0 : 1;
        $upd = $db->prepare("UPDATE project_tracks SET is_active = ? WHERE id = ?");
        $upd->execute([$newState, $trackId]);
        return ['success' => true, 'is_active' => $newState, 'title' => $track['title']];
    }

    /**
     * Fetch a student's projects indexed by track_id
     */
    public static function getStudentProjects(int $studentId): array {
        self::ensureSchema();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT sp.*, u.name AS reviewer_name
            FROM student_projects sp
            LEFT JOIN users u ON sp.reviewed_by = u.id
            WHERE sp.student_id = ?
        ");
        $stmt->execute([$studentId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $indexed = [];
        foreach ($rows as $row) {
            $indexed[(int)$row['track_id']] = $row;
        }
        return $indexed;
    }

    /**
     * Get student summary metrics across active tracks
     */
    public static function getStudentSummary(int $studentId): array {
        $tracks = self::getTracks(true);
        $projects = self::getStudentProjects($studentId);

        $totalTracks = count($tracks);
        $submittedCount = 0;
        $bothUploadedCount = 0;
        $approvedCount = 0;
        $revisionCount = 0;

        foreach ($tracks as $track) {
            $tid = (int)$track['id'];
            if (!isset($projects[$tid])) {
                continue;
            }
            $p = $projects[$tid];
            $hasZip = !empty($p['zip_filename']);
            $hasDoc = !empty($p['doc_filename']);
            $hasLink = !empty($p['external_link']);

            if ($hasZip || $hasDoc || $hasLink) {
                $submittedCount++;
            }
            if ($hasZip && $hasDoc) {
                $bothUploadedCount++;
            }
            if ($p['status'] === 'approved') {
                $approvedCount++;
            } elseif ($p['status'] === 'needs_revision') {
                $revisionCount++;
            }
        }

        $percent = $totalTracks > 0 ? (int)round(($submittedCount / $totalTracks) * 100) : 0;

        return [
            'tracks'              => $tracks,
            'projects'            => $projects,
            'total_tracks'        => $totalTracks,
            'submitted_count'     => $submittedCount,
            'both_uploaded_count' => $bothUploadedCount,
            'approved_count'      => $approvedCount,
            'revision_count'      => $revisionCount,
            'missing_count'       => max(0, $totalTracks - $submittedCount),
            'percent'             => $percent,
        ];
    }

    /**
     * Safely delete an uploaded project file from disk
     */
    private static function deleteStoredFile(?string $filename): void {
        if (!$filename) {
            return;
        }
        $safeBase = basename($filename);
        $path = PROJECT_UPLOAD_PATH . DIRECTORY_SEPARATOR . $safeBase;
        if (file_exists($path) && is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Save or Update (Edit / Replace anytime) a Student Project submission
     */
    public static function saveStudentProject(
        int $studentId,
        ?int $batchId,
        int $trackId,
        array $postData,
        ?array $zipFile,
        ?array $docFile
    ): array {
        self::ensureSchema();
        $db = Database::getConnection();

        $trackStmt = $db->prepare("SELECT * FROM project_tracks WHERE id = ? LIMIT 1");
        $trackStmt->execute([$trackId]);
        $track = $trackStmt->fetch(PDO::FETCH_ASSOC);
        if (!$track) {
            return ['success' => false, 'error' => 'Selected project track does not exist.'];
        }

        // Load existing submission if any
        $existingStmt = $db->prepare("SELECT * FROM student_projects WHERE student_id = ? AND track_id = ? LIMIT 1");
        $existingStmt->execute([$studentId, $trackId]);
        $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);

        if ((int)$track['is_active'] !== 1 && !$existing) {
            return ['success' => false, 'error' => 'This project track is currently inactive.'];
        }

        $projectTitle = trim((string)($postData['project_title'] ?? ''));
        $notes = trim((string)($postData['notes'] ?? ''));
        $externalLink = trim((string)($postData['external_link'] ?? ''));
        $removeZip = !empty($postData['remove_zip']);
        $removeDoc = !empty($postData['remove_doc']);

        if (mb_strlen($projectTitle) > 200) {
            $projectTitle = mb_substr($projectTitle, 0, 200);
        }

        if ($externalLink !== '') {
            if (!filter_var($externalLink, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $externalLink)) {
                return ['success' => false, 'error' => 'Drive / GitHub link must be a valid http:// or https:// URL.'];
            }
            if (mb_strlen($externalLink) > 500) {
                return ['success' => false, 'error' => 'External link URL is too long (max 500 characters).'];
            }
        } else {
            $externalLink = null;
        }

        // Current file values
        $zipFilename = $existing['zip_filename'] ?? null;
        $zipOrigName = $existing['zip_original_name'] ?? null;
        $zipSize     = $existing['zip_size'] ?? null;

        $docFilename = $existing['doc_filename'] ?? null;
        $docOrigName = $existing['doc_original_name'] ?? null;
        $docSize     = $existing['doc_size'] ?? null;

        $newZipUploaded = false;
        $newDocUploaded = false;
        $oldZipToDelete = null;
        $oldDocToDelete = null;

        // Handle ZIP / RAR upload (up to 100 MB)
        if ($zipFile && isset($zipFile['error']) && $zipFile['error'] !== UPLOAD_ERR_NO_FILE) {
            $res = Uploader::upload($zipFile, PROJECT_UPLOAD_PATH, ['zip', 'rar'], MAX_PROJECT_ZIP_SIZE);
            if (!$res['success']) {
                return ['success' => false, 'error' => 'Project Archive (ZIP/RAR): ' . $res['error']];
            }
            if ($zipFilename) {
                $oldZipToDelete = $zipFilename;
            }
            $zipFilename = $res['filename'];
            $zipOrigName = $res['original_filename'];
            $zipSize     = (int)$res['size'];
            $newZipUploaded = true;
        } elseif ($removeZip && $zipFilename) {
            $oldZipToDelete = $zipFilename;
            $zipFilename = null;
            $zipOrigName = null;
            $zipSize     = null;
        }

        // Handle Document upload (.pdf, .doc, .docx up to 25 MB)
        if ($docFile && isset($docFile['error']) && $docFile['error'] !== UPLOAD_ERR_NO_FILE) {
            $res = Uploader::upload($docFile, PROJECT_UPLOAD_PATH, ['pdf', 'doc', 'docx'], MAX_UPLOAD_SIZE);
            if (!$res['success']) {
                // Rollback newly uploaded ZIP if doc upload failed
                if ($newZipUploaded && $zipFilename) {
                    self::deleteStoredFile($zipFilename);
                }
                return ['success' => false, 'error' => 'Project Document (PDF/Word): ' . $res['error']];
            }
            if ($docFilename) {
                $oldDocToDelete = $docFilename;
            }
            $docFilename = $res['filename'];
            $docOrigName = $res['original_filename'];
            $docSize     = (int)$res['size'];
            $newDocUploaded = true;
        } elseif ($removeDoc && $docFilename) {
            $oldDocToDelete = $docFilename;
            $docFilename = null;
            $docOrigName = null;
            $docSize     = null;
        }

        // Ensure at least one artifact (ZIP, Document, or Drive/GitHub Link) is present
        if (empty($zipFilename) && empty($docFilename) && empty($externalLink)) {
            if ($newZipUploaded && $zipFilename) self::deleteStoredFile($zipFilename);
            if ($newDocUploaded && $docFilename) self::deleteStoredFile($docFilename);
            return ['success' => false, 'error' => 'Please upload a Project ZIP/RAR, a PDF/Word Document, or provide a Drive/GitHub Link.'];
        }

        if ($existing) {
            $newStatus = $existing['status'];
            $filesOrLinkChanged = $newZipUploaded || $newDocUploaded || $removeZip || $removeDoc
                || ($externalLink !== ($existing['external_link'] ?? null));
            if ($filesOrLinkChanged && in_array($existing['status'], ['needs_revision', 'approved'], true)) {
                $newStatus = 'submitted';
            }

            $upd = $db->prepare("
                UPDATE student_projects
                SET batch_id = ?, project_title = ?, notes = ?,
                    zip_filename = ?, zip_original_name = ?, zip_size = ?,
                    doc_filename = ?, doc_original_name = ?, doc_size = ?,
                    external_link = ?, status = ?
                WHERE id = ?
            ");
            $upd->execute([
                $batchId ?: $existing['batch_id'],
                $projectTitle !== '' ? $projectTitle : null,
                $notes !== '' ? $notes : null,
                $zipFilename,
                $zipOrigName,
                $zipSize,
                $docFilename,
                $docOrigName,
                $docSize,
                $externalLink,
                $newStatus,
                (int)$existing['id']
            ]);

            // Remove old replaced/deleted files from disk after DB succeeds
            if ($oldZipToDelete) self::deleteStoredFile($oldZipToDelete);
            if ($oldDocToDelete) self::deleteStoredFile($oldDocToDelete);

            return [
                'success'     => true,
                'action'      => 'updated',
                'track_title' => $track['title'],
                'project_id'  => (int)$existing['id']
            ];
        }

        $ins = $db->prepare("
            INSERT INTO student_projects (
                student_id, batch_id, track_id, project_title, notes,
                zip_filename, zip_original_name, zip_size,
                doc_filename, doc_original_name, doc_size,
                external_link, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'submitted')
        ");
        $ins->execute([
            $studentId,
            $batchId,
            $trackId,
            $projectTitle !== '' ? $projectTitle : null,
            $notes !== '' ? $notes : null,
            $zipFilename,
            $zipOrigName,
            $zipSize,
            $docFilename,
            $docOrigName,
            $docSize,
            $externalLink
        ]);

        return [
            'success'     => true,
            'action'      => 'created',
            'track_title' => $track['title'],
            'project_id'  => (int)$db->lastInsertId()
        ];
    }

    /**
     * Get single project submission with student & track metadata
     */
    public static function getProjectById(int $projectId): ?array {
        self::ensureSchema();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT sp.*, pt.title AS track_title, pt.track_key, u.name AS student_name
            FROM student_projects sp
            JOIN project_tracks pt ON sp.track_id = pt.id
            JOIN users u ON sp.student_id = u.id
            WHERE sp.id = ?
            LIMIT 1
        ");
        $stmt->execute([$projectId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Teacher / Admin: Review and update status + feedback comment
     */
    public static function reviewProject(int $projectId, string $status, string $comment, int $reviewerId): array {
        self::ensureSchema();
        if (!in_array($status, ['submitted', 'approved', 'needs_revision'], true)) {
            return ['success' => false, 'error' => 'Invalid review status.'];
        }
        $db = Database::getConnection();
        $chk = $db->prepare("SELECT id FROM student_projects WHERE id = ? LIMIT 1");
        $chk->execute([$projectId]);
        if (!$chk->fetchColumn()) {
            return ['success' => false, 'error' => 'Project submission not found.'];
        }

        $upd = $db->prepare("
            UPDATE student_projects
            SET status = ?, reviewer_comment = ?, reviewed_by = ?, reviewed_at = NOW()
            WHERE id = ?
        ");
        $upd->execute([$status, trim($comment) !== '' ? trim($comment) : null, $reviewerId, $projectId]);

        return ['success' => true];
    }

    /**
     * Build Admin / Teacher Final Projects Tracker Directory (includes students with 0 uploads)
     */
    public static function getTrackerDirectory(?int $classId = null, string $batchStatus = 'active'): array {
        self::ensureSchema();
        $db = Database::getConnection();

        $tracks = self::getTracks(true);
        $totalTracks = count($tracks);

        $sql = "
            SELECT u.id AS user_id, u.name, u.email, u.status AS account_status, u.profile_image,
                   sp.student_code, sp.mis_number, sp.phone, sp.class_id,
                   c.class_name, c.status AS class_status
            FROM users u
            JOIN student_profiles sp ON u.id = sp.user_id
            LEFT JOIN classes c ON sp.class_id = c.id
            WHERE u.role = 'student' AND u.status != 'pending'
        ";
        $params = [];
        if ($classId !== null) {
            $sql .= " AND sp.class_id = ?";
            $params[] = $classId;
        } elseif ($batchStatus === 'active') {
            $sql .= " AND (c.status = 'active' OR c.status IS NULL)";
        } elseif ($batchStatus === 'archived') {
            $sql .= " AND c.status = 'archived'";
        }
        $sql .= " ORDER BY COALESCE(NULLIF(sp.mis_number, ''), sp.student_code) ASC, u.name ASC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $projRows = $db->query("
            SELECT sp.*, rev.name AS reviewer_name
            FROM student_projects sp
            LEFT JOIN users rev ON sp.reviewed_by = rev.id
        ")->fetchAll(PDO::FETCH_ASSOC);

        $byStudent = [];
        foreach ($projRows as $row) {
            $byStudent[(int)$row['student_id']][(int)$row['track_id']] = $row;
        }

        $directory = [];
        $fullyCompletedStudents = 0;
        $partialStudents = 0;
        $notUploadedStudents = 0;
        $totalSubmissionsCount = 0;

        foreach ($students as $st) {
            $sId = (int)$st['user_id'];
            $stProjects = $byStudent[$sId] ?? [];

            $submittedCount = 0;
            $bothFilesCount = 0;
            $approvedCount  = 0;
            $revisionCount  = 0;

            foreach ($tracks as $t) {
                $tid = (int)$t['id'];
                if (!isset($stProjects[$tid])) {
                    continue;
                }
                $p = $stProjects[$tid];
                $hasZip  = !empty($p['zip_filename']);
                $hasDoc  = !empty($p['doc_filename']);
                $hasLink = !empty($p['external_link']);

                if ($hasZip || $hasDoc || $hasLink) {
                    $submittedCount++;
                    $totalSubmissionsCount++;
                }
                if ($hasZip && $hasDoc) {
                    $bothFilesCount++;
                }
                if ($p['status'] === 'approved') {
                    $approvedCount++;
                } elseif ($p['status'] === 'needs_revision') {
                    $revisionCount++;
                }
            }

            if ($totalTracks > 0 && $submittedCount >= $totalTracks) {
                $fullyCompletedStudents++;
                $overallState = 'completed';
            } elseif ($submittedCount > 0) {
                $partialStudents++;
                $overallState = 'partial';
            } else {
                $notUploadedStudents++;
                $overallState = 'none';
            }

            $directory[] = [
                'user_id'          => $sId,
                'name'             => $st['name'],
                'email'            => $st['email'],
                'student_code'     => $st['student_code'],
                'mis_number'       => $st['mis_number'],
                'phone'            => $st['phone'],
                'class_id'         => $st['class_id'],
                'class_name'       => $st['class_name'],
                'profile_image'    => $st['profile_image'],
                'submitted_count'  => $submittedCount,
                'both_files_count' => $bothFilesCount,
                'approved_count'   => $approvedCount,
                'revision_count'   => $revisionCount,
                'total_tracks'     => $totalTracks,
                'overall_state'    => $overallState,
                'projects'         => $stProjects,
            ];
        }

        return [
            'tracks'   => $tracks,
            'students' => $directory,
            'metrics'  => [
                'total_students'       => count($directory),
                'total_tracks'         => $totalTracks,
                'fully_completed'      => $fullyCompletedStudents,
                'partial_uploaded'     => $partialStudents,
                'not_uploaded_nothing' => $notUploadedStudents,
                'total_submissions'    => $totalSubmissionsCount,
            ],
        ];
    }

    /**
     * Filter tracker directory students by status tab, optional track missing/uploaded filter, and search query.
     */
    public static function filterTrackerStudents(
        array $students,
        string $statusFilter = 'all',
        string $search = '',
        int $trackId = 0,
        string $trackState = 'all'
    ): array {
        $q = strtolower(trim($search));
        $filtered = [];

        foreach ($students as $st) {
            if ($q !== '') {
                $nameMatch = str_contains(strtolower((string)$st['name']), $q);
                $codeMatch = str_contains(strtolower((string)($st['student_code'] ?? '')), $q);
                $misMatch  = str_contains(strtolower((string)($st['mis_number'] ?? '')), $q);
                $emailMatch = str_contains(strtolower((string)($st['email'] ?? '')), $q);
                if (!$nameMatch && !$codeMatch && !$misMatch && !$emailMatch) {
                    continue;
                }
            }

            if ($statusFilter === 'completed' && $st['overall_state'] !== 'completed') {
                continue;
            }
            if ($statusFilter === 'incomplete' && $st['overall_state'] === 'completed') {
                continue;
            }
            if ($statusFilter === 'none' && $st['overall_state'] !== 'none') {
                continue;
            }
            if ($statusFilter === 'needs_revision' && (int)$st['revision_count'] === 0) {
                continue;
            }

            if ($trackId > 0 && $trackState !== 'all') {
                $proj = $st['projects'][$trackId] ?? null;
                $hasZip = !empty($proj['zip_filename']);
                $hasDoc = !empty($proj['doc_filename']);
                $hasLink = !empty($proj['external_link']);
                $hasAny = ($hasZip || $hasDoc || $hasLink);

                if ($trackState === 'uploaded' && !$hasAny) {
                    continue;
                }
                if ($trackState === 'missing' && $hasAny) {
                    continue;
                }
                if ($trackState === 'both' && !($hasZip && $hasDoc)) {
                    continue;
                }
            }

            $filtered[] = $st;
        }

        return $filtered;
    }

    /**
     * Stream CSV export of Final Projects Tracker matrix
     */
    public static function streamTrackerCsv(array $tracks, array $students): void {
        $filename = 'NVTI_Final_Projects_Tracker_' . date('Y-m-d_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        // UTF-8 BOM for Excel compatibility
        fwrite($out, "\xEF\xBB\xBF");

        $headers = ['Student Name', 'MIS Number', 'Student Code', 'Batch', 'Completed Tracks'];
        foreach ($tracks as $t) {
            $headers[] = $t['title'] . ' (ZIP / DOC / Link / Status)';
        }
        fputcsv($out, $headers);

        foreach ($students as $st) {
            $row = [
                $st['name'],
                $st['mis_number'] ?: '-',
                $st['student_code'] ?: '-',
                $st['class_name'] ?: '-',
                $st['submitted_count'] . '/' . $st['total_tracks'],
            ];

            foreach ($tracks as $t) {
                $p = $st['projects'][(int)$t['id']] ?? null;
                if (!$p) {
                    $row[] = 'Not Uploaded';
                    continue;
                }
                $parts = [];
                $parts[] = !empty($p['zip_filename']) ? 'ZIP: Yes (' . self::formatBytes((int)$p['zip_size']) . ')' : 'ZIP: No';
                $parts[] = !empty($p['doc_filename']) ? 'DOC: Yes' : 'DOC: No';
                if (!empty($p['external_link'])) {
                    $parts[] = 'Link: ' . $p['external_link'];
                }
                $parts[] = 'Status: ' . ucfirst(str_replace('_', ' ', $p['status']));
                $row[] = implode(' | ', $parts);
            }
            fputcsv($out, $row);
        }

        fclose($out);
        exit;
    }

    /**
     * Prepare shared tracker view data for Admin & Teacher panels
     */
    public static function prepareTrackerViewData(array $query, string $defaultBatchStatus = 'active'): array {
        self::ensureSchema();
        $db = Database::getConnection();
        $classes = $db->query("SELECT id, class_name, status FROM classes ORDER BY status ASC, id DESC")->fetchAll(PDO::FETCH_ASSOC);

        $classFilter = (isset($query['class_id']) && $query['class_id'] !== '') ? (int)$query['class_id'] : null;
        $batchStatusFilter = trim((string)($query['batch_status'] ?? $defaultBatchStatus));
        if (!in_array($batchStatusFilter, ['active', 'archived', 'all'], true)) {
            $batchStatusFilter = $defaultBatchStatus;
        }
        $statusFilter = trim((string)($query['status'] ?? 'all'));
        $search = trim((string)($query['search'] ?? ''));
        $trackFilterId = (int)($query['track_id'] ?? 0);
        $trackState = trim((string)($query['track_state'] ?? 'all'));

        $directory = self::getTrackerDirectory($classFilter, $batchStatusFilter);
        $filteredStudents = self::filterTrackerStudents(
            $directory['students'],
            $statusFilter,
            $search,
            $trackFilterId,
            $trackState
        );

        return [
            'classes'           => $classes,
            'allTracks'         => self::getTracks(false),
            'tracks'            => $directory['tracks'],
            'metrics'           => $directory['metrics'],
            'students'          => $filteredStudents,
            'classFilter'       => $classFilter,
            'batchStatusFilter' => $batchStatusFilter,
            'statusFilter'      => $statusFilter,
            'search'            => $search,
            'trackFilterId'     => $trackFilterId,
            'trackState'        => $trackState,
        ];
    }
}
