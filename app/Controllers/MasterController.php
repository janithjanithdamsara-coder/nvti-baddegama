<?php
/**
 * Master Control Center Controller (God-Mode / Super Administrator)
 * Controls Admins, Teachers, Students, Permissions Matrix, Feature Switches,
 * Maintenance Mode, Impersonation, Storage & Backups, Recycle Bin, and Security.
 * NVTI Baddegama National Diploma Portal
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Helpers/Auth.php';
require_once __DIR__ . '/../Helpers/AdminAccess.php';
require_once __DIR__ . '/../Helpers/MasterManager.php';
require_once __DIR__ . '/../Helpers/ChatManager.php';
require_once __DIR__ . '/../Helpers/Uploader.php';
require_once __DIR__ . '/../Helpers/Csrf.php';
require_once __DIR__ . '/../Helpers/Flash.php';
require_once __DIR__ . '/../Helpers/Sanitizer.php';

class MasterController {

    public function __construct() {
        $page = $_GET['page'] ?? '';
        if ($page === 'master_stop_impersonate' && Auth::isImpersonating()) {
            Auth::requireLogin();
        } else {
            Auth::requireRole('master');
        }
        MasterManager::ensureSchema();
        AdminAccess::ensureSchema();
    }

    /**
     * Master Control Center Executive Dashboard
     */
    public function dashboard(): void {
        $db = Database::getConnection();
        $settings = MasterManager::getAllSettings(true);

        $counts = [
            'master'   => (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'master'")->fetchColumn(),
            'admin'    => (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn(),
            'teacher'  => (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'")->fetchColumn(),
            'student'  => (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'active'")->fetchColumn(),
            'pending'  => (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'pending'")->fetchColumn(),
            'batches'  => (int)$db->query("SELECT COUNT(*) FROM classes WHERE status = 'active'")->fetchColumn(),
            'materials'=> (int)$db->query("SELECT COUNT(*) FROM materials")->fetchColumn(),
            'trash'    => (int)$db->query("SELECT COUNT(*) FROM system_recycle_bin")->fetchColumn(),
            'blocked_ips' => (int)$db->query("SELECT COUNT(*) FROM blocked_ips")->fetchColumn(),
            'failed_24h'  => (int)$db->query("SELECT COUNT(*) FROM login_logs WHERE status = 'failed' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)")->fetchColumn(),
        ];

        $storageSummary = MasterManager::getServerStorageSummary(false);
        $storage = $storageSummary['uploads'];

        $recentLogs = $db->query("
            SELECT al.*, u.name AS user_name, u.role AS user_role, u.email AS user_email
            FROM audit_logs al
            LEFT JOIN users u ON al.user_id = u.id
            ORDER BY al.id DESC
            LIMIT 12
        ")->fetchAll(PDO::FETCH_ASSOC);

        $quickUsers = $db->query("
            SELECT id, name, email, role, admin_level, status
            FROM users
            WHERE status = 'active' AND id <> " . (int)Auth::id() . "
            ORDER BY FIELD(role, 'admin', 'teacher', 'student', 'master'), id ASC
            LIMIT 40
        ")->fetchAll(PDO::FETCH_ASSOC);

        $pageTitle = "Master Control Center";
        require_once __DIR__ . '/../Views/master/dashboard.php';
    }

    /**
     * All Users & Accounts Control (Create/Edit/Reset/Suspend/Impersonate)
     */
    public function users(): void {
        $db = Database::getConnection();
        $roleFilter = trim($_GET['role'] ?? 'all');
        $search = trim($_GET['search'] ?? '');

        $where = ["1=1"];
        $params = [];

        if (in_array($roleFilter, ['master', 'admin', 'teacher', 'student'], true)) {
            $where[] = "u.role = ?";
            $params[] = $roleFilter;
        }
        if ($search !== '') {
            $where[] = "(u.name LIKE ? OR u.email LIKE ? OR sp.mis_number LIKE ? OR sp.student_code LIKE ?)";
            $term = "%{$search}%";
            array_push($params, $term, $term, $term, $term);
        }

        $sql = "
            SELECT u.*, sp.student_code, sp.mis_number, c.class_name
            FROM users u
            LEFT JOIN student_profiles sp ON u.id = sp.user_id
            LEFT JOIN classes c ON sp.class_id = c.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY FIELD(u.role, 'master', 'admin', 'teacher', 'student'), u.id ASC
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $roleStats = [
            'all'     => (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn(),
            'master'  => (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'master'")->fetchColumn(),
            'admin'   => (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn(),
            'teacher' => (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'")->fetchColumn(),
            'student' => (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn(),
        ];

        $classes = $db->query("SELECT id, class_name, status FROM classes ORDER BY (status = 'active') DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);

        $pageTitle = "Master User & Role Control";
        require_once __DIR__ . '/../Views/master/users.php';
    }

    /**
     * Create or Update any User Account (Master / Admin / Teacher / Student)
     */
    public function saveUser(): void {
        Csrf::checkOrAbort();
        $db = Database::getConnection();

        $userId     = (int)($_POST['user_id'] ?? 0);
        $name       = trim($_POST['name'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $role       = trim($_POST['role'] ?? 'admin');
        $adminLevel = trim($_POST['admin_level'] ?? 'co_admin');
        $status     = trim($_POST['status'] ?? 'active');
        $password   = (string)($_POST['password'] ?? '');

        if (!in_array($role, ['master', 'admin', 'teacher', 'student'], true)) {
            $role = 'admin';
        }
        if (!in_array($adminLevel, ['main_admin', 'co_admin'], true)) {
            $adminLevel = 'co_admin';
        }
        if (!in_array($status, ['active', 'pending', 'suspended'], true)) {
            $status = 'active';
        }

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flash::error("Valid full name and email address are required.");
            header("Location: index.php?page=master_users");
            exit;
        }

        // Prevent removing own master role
        if ($userId === (int)Auth::id() && $role !== 'master') {
            Flash::error("You cannot downgrade your own currently logged-in Master account.");
            header("Location: index.php?page=master_users");
            exit;
        }

        // Duplicate email check
        $dupStmt = $db->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND id <> ? LIMIT 1");
        $dupStmt->execute([$email, $userId]);
        if ($dupStmt->fetchColumn()) {
            Flash::error("Another account with email '{$email}' already exists.");
            header("Location: index.php?page=master_users");
            exit;
        }

        if ($userId > 0) {
            $sql = "UPDATE users SET name = ?, email = ?, role = ?, admin_level = ?, status = ?";
            $params = [$name, $email, $role, $adminLevel, $status];
            if ($password !== '') {
                if (strlen($password) < 6) {
                    Flash::error("New password must be at least 6 characters.");
                    header("Location: index.php?page=master_users");
                    exit;
                }
                $sql .= ", password = ?";
                $params[] = password_hash($password, PASSWORD_BCRYPT);
            }
            $sql .= " WHERE id = ?";
            $params[] = $userId;
            $db->prepare($sql)->execute($params);

            Auth::logAudit(Auth::id(), 'MASTER_UPDATE_USER', "Updated user #{$userId} ({$email}) -> role: {$role}, level: {$adminLevel}, status: {$status}");
            Flash::success("User account <strong>" . htmlspecialchars($name) . "</strong> updated.");
        } else {
            if ($password === '' || strlen($password) < 6) {
                Flash::error("Password (at least 6 characters) is required when creating a new account.");
                header("Location: index.php?page=master_users");
                exit;
            }
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $ins = $db->prepare("INSERT INTO users (name, email, password, role, admin_level, status, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $ins->execute([$name, $email, $hash, $role, $adminLevel, $status]);
            $newId = (int)$db->lastInsertId();

            if ($role === 'teacher') {
                $tCode = 'NVTI-LEC-' . str_pad((string)$newId, 3, '0', STR_PAD_LEFT);
                $db->prepare("INSERT IGNORE INTO teacher_profiles (user_id, teacher_code) VALUES (?, ?)")->execute([$newId, $tCode]);
            } elseif ($role === 'student') {
                $classId = (int)($_POST['class_id'] ?? 1);
                $sCode = 'NVTI-ST-' . date('Y') . '-' . str_pad((string)$newId, 3, '0', STR_PAD_LEFT);
                $db->prepare("INSERT IGNORE INTO student_profiles (user_id, student_code, course_id, class_id) VALUES (?, ?, 1, ?)")->execute([$newId, $sCode, $classId]);
                $db->prepare("INSERT IGNORE INTO enrollments (student_id, class_id, status) VALUES (?, ?, 'active')")->execute([$newId, $classId]);
            }

            Auth::logAudit(Auth::id(), 'MASTER_CREATE_USER', "Created {$role} account #{$newId}: {$name} ({$email})");
            Flash::success("New <strong>" . strtoupper($role) . "</strong> account for <strong>" . htmlspecialchars($name) . "</strong> created!");
        }

        header("Location: index.php?page=master_users");
        exit;
    }

    /**
     * Quick Activate / Suspend User
     */
    public function toggleUserStatus(): void {
        Csrf::checkOrAbort();
        $db = Database::getConnection();
        $targetId = (int)($_POST['user_id'] ?? 0);

        if ($targetId === (int)Auth::id()) {
            Flash::error("You cannot suspend your own Master account.");
            header("Location: index.php?page=master_users");
            exit;
        }

        $stmt = $db->prepare("SELECT id, name, role, status FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$targetId]);
        $u = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($u) {
            $newStatus = ($u['status'] === 'active') ? 'suspended' : 'active';
            $db->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$newStatus, $targetId]);
            Auth::logAudit(Auth::id(), 'MASTER_TOGGLE_USER', "Changed user #{$targetId} ({$u['name']}) status to {$newStatus}");
            Flash::success("Account <strong>" . htmlspecialchars($u['name']) . "</strong> is now <strong>{$newStatus}</strong>.");
        }

        header("Location: index.php?page=master_users");
        exit;
    }

    /**
     * Delete User Account (with last-master safety & student recycle snapshot)
     */
    public function deleteUser(): void {
        Csrf::checkOrAbort();
        $db = Database::getConnection();
        $targetId = (int)($_POST['user_id'] ?? 0);

        if ($targetId === (int)Auth::id()) {
            Flash::error("You cannot delete your own active Master account.");
            header("Location: index.php?page=master_users");
            exit;
        }

        $stmt = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$targetId]);
        $u = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($u) {
            if ($u['role'] === 'master') {
                $mCount = (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'master'")->fetchColumn();
                if ($mCount <= 1) {
                    Flash::error("Cannot delete the only remaining Master System Controller account.");
                    header("Location: index.php?page=master_users");
                    exit;
                }
            }
            if ($u['role'] === 'student') {
                $pStmt = $db->prepare("SELECT * FROM student_profiles WHERE user_id = ? LIMIT 1");
                $pStmt->execute([$targetId]);
                $pRow = $pStmt->fetch(PDO::FETCH_ASSOC) ?: [];
                MasterManager::archiveToRecycleBin('student', $targetId, (string)$u['name'], ['user' => $u, 'profile' => $pRow]);
            }

            $db->prepare("DELETE FROM users WHERE id = ?")->execute([$targetId]);
            Auth::logAudit(Auth::id(), 'MASTER_DELETE_USER', "Deleted {$u['role']} account #{$targetId} ({$u['email']})");
            Flash::success("User <strong>" . htmlspecialchars($u['name']) . "</strong> deleted.");
        }

        header("Location: index.php?page=master_users");
        exit;
    }

    /**
     * Impersonate ("View As User")
     */
    public function impersonate(): void {
        Csrf::checkOrAbort();
        $db = Database::getConnection();
        $targetId = (int)($_POST['user_id'] ?? 0);

        $stmt = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$targetId]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$target) {
            Flash::error("Target account not found.");
            header("Location: index.php?page=master_users");
            exit;
        }
        if ($target['status'] !== 'active') {
            Flash::error("Cannot impersonate a non-active account (current status: {$target['status']}).");
            header("Location: index.php?page=master_users");
            exit;
        }

        if (Auth::startImpersonation($target)) {
            Flash::info("Now viewing portal as <strong>" . htmlspecialchars($target['name']) . "</strong> (" . strtoupper($target['role']) . "). Use the top banner to return to Master Control.");
            $dest = match ($target['role']) {
                'master'  => 'master_dashboard',
                'admin'   => 'admin_dashboard',
                'teacher' => 'teacher_dashboard',
                default   => 'student_dashboard',
            };
            header("Location: index.php?page={$dest}");
            exit;
        }

        Flash::error("Unable to start impersonation session.");
        header("Location: index.php?page=master_users");
        exit;
    }

    /**
     * Exit Impersonation & Return to Master Control Center
     */
    public function stopImpersonate(): void {
        Csrf::checkOrAbort();
        if (Auth::stopImpersonation()) {
            Flash::success("Returned to Master System Controller session.");
        }
        header("Location: index.php?page=master_dashboard");
        exit;
    }

    /**
     * Admin & Staff Granular Permission Matrix
     */
    public function permissions(): void {
        $db = Database::getConnection();
        $permDefs = MasterManager::getPermissionDefinitions();

        $staff = $db->query("
            SELECT id, name, email, role, admin_level, status
            FROM users
            WHERE role IN ('admin', 'teacher')
            ORDER BY FIELD(role, 'admin', 'teacher'), FIELD(admin_level, 'main_admin', 'co_admin'), id ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        foreach ($staff as &$u) {
            $u['permissions'] = MasterManager::getUserPermissions((int)$u['id']);
        }
        unset($u);

        $pageTitle = "Master Permission Matrix";
        require_once __DIR__ . '/../Views/master/permissions.php';
    }

    /**
     * Save Granular Permissions for a Staff/Admin User
     */
    public function savePermissions(): void {
        Csrf::checkOrAbort();
        $targetId = (int)($_POST['user_id'] ?? 0);
        $granted  = $_POST['perms'] ?? [];
        if (!is_array($granted)) {
            $granted = [];
        }

        if ($targetId > 0) {
            MasterManager::saveUserPermissions($targetId, $granted, (int)Auth::id());
            Auth::logAudit(Auth::id(), 'MASTER_SAVE_PERMISSIONS', "Updated permission matrix for user #{$targetId} (" . count($granted) . " permissions enabled)");
            Flash::success("Permissions updated for user #{$targetId}.");
        }

        header("Location: index.php?page=master_permissions");
        exit;
    }

    /**
     * System Settings, Feature Switches & Global Broadcast Banner
     */
    public function settings(): void {
        $settings = MasterManager::getAllSettings(true);
        $pageTitle = "System Settings & Feature Switches";
        require_once __DIR__ . '/../Views/master/settings.php';
    }

    /**
     * Save System Settings
     */
    public function saveSettings(): void {
        Csrf::checkOrAbort();

        $boolKeys = [
            'maintenance_mode',
            'allow_registration',
            'allow_applications',
            'allow_monitor_attendance',
            'allow_student_docs',
            'allow_project_edits',
            'allow_student_chat',
            'allow_chat_uploads',
            'allow_chat_dm',
            'allow_quizzes',
            'global_banner_enabled',
        ];

        $updates = [];
        foreach ($boolKeys as $bk) {
            $updates[$bk] = !empty($_POST[$bk]) ? '1' : '0';
        }

        $updates['maintenance_message']  = trim((string)($_POST['maintenance_message'] ?? ''));
        $updates['institute_name']       = trim((string)($_POST['institute_name'] ?? 'NVTI Baddegama National Diploma'));
        $updates['academic_year']        = trim((string)($_POST['academic_year'] ?? '2026/2027'));
        $updates['attendance_benchmark'] = (string)max(1, min(100, (int)($_POST['attendance_benchmark'] ?? 80)));
        $updates['max_material_mb']      = (string)max(1, min(200, (int)($_POST['max_material_mb'] ?? 25)));
        $updates['max_project_zip_mb']   = (string)max(10, min(500, (int)($_POST['max_project_zip_mb'] ?? 100)));

        $bannerType = trim((string)($_POST['global_banner_type'] ?? 'info'));
        $updates['global_banner_type'] = in_array($bannerType, ['info', 'warning', 'danger', 'success'], true) ? $bannerType : 'info';
        $updates['global_banner_text'] = trim((string)($_POST['global_banner_text'] ?? ''));

        MasterManager::saveSettings($updates, (int)Auth::id());
        Auth::logAudit(Auth::id(), 'MASTER_SAVE_SETTINGS', "Updated global system settings (maintenance=" . $updates['maintenance_mode'] . ")");
        Flash::success("System configuration and feature switches saved!");

        header("Location: index.php?page=master_settings");
        exit;
    }

    /**
     * Quick 1-click toggle for a boolean feature switch from Dashboard
     */
    public function quickToggleSetting(): void {
        Csrf::checkOrAbort();
        $key = trim((string)($_POST['setting_key'] ?? ''));
        $allowed = [
            'maintenance_mode',
            'allow_registration',
            'allow_applications',
            'allow_monitor_attendance',
            'allow_student_docs',
            'allow_project_edits',
            'allow_student_chat',
            'allow_chat_uploads',
            'allow_chat_dm',
            'allow_quizzes',
            'global_banner_enabled',
        ];

        if (in_array($key, $allowed, true)) {
            $current = MasterManager::isEnabled($key, false);
            $next = $current ? '0' : '1';
            MasterManager::saveSettings([$key => $next], (int)Auth::id());
            Auth::logAudit(Auth::id(), 'MASTER_QUICK_TOGGLE', "Toggled {$key} to " . ($next === '1' ? 'ON' : 'OFF'));
            Flash::success("Switch <strong>{$key}</strong> set to <strong>" . ($next === '1' ? 'ENABLED' : 'DISABLED') . "</strong>.");
        }

        header("Location: index.php?page=master_dashboard");
        exit;
    }

    /**
     * Storage Inspector, PHP Health & Backup Center
     */
    public function storage(): void {
        $storageSummary = MasterManager::getServerStorageSummary(true);
        $storage = $storageSummary['uploads'];
        $orphans = MasterManager::findOrphanedFiles();

        $serverHealth = [
            'php_version'         => PHP_VERSION,
            'os_family'           => PHP_OS_FAMILY,
            'db_version'          => $storageSummary['db_version'] ?? 'N/A',
            'db_size'             => MasterManager::formatBytes($storageSummary['db_bytes'] ?? 0),
            'upload_max_filesize' => ini_get('upload_max_filesize') ?: 'unknown',
            'post_max_size'       => ini_get('post_max_size') ?: 'unknown',
            'memory_limit'        => ini_get('memory_limit') ?: 'unknown',
            'max_execution_time'  => ini_get('max_execution_time') ?: 'unknown',
            'zip_extension'       => class_exists('ZipArchive'),
            'disk_free'           => $storageSummary['disk_total'] > 0 ? MasterManager::formatBytes($storageSummary['disk_free']) : 'N/A',
            'disk_total'          => $storageSummary['disk_total'] > 0 ? MasterManager::formatBytes($storageSummary['disk_total']) : 'N/A',
        ];

        // Tail error log if configured & readable
        $errorLogTail = [];
        $errLogPath = ini_get('error_log');
        if ($errLogPath && is_file($errLogPath) && is_readable($errLogPath)) {
            $lines = @file($errLogPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (is_array($lines)) {
                $errorLogTail = array_slice($lines, -30);
            }
        }

        $pageTitle = "Storage, Health & Backups";
        require_once __DIR__ . '/../Views/master/storage.php';
    }

    /**
     * Delete all orphaned files not referenced in DB
     */
    public function cleanOrphans(): void {
        Csrf::checkOrAbort();
        $orphans = MasterManager::findOrphanedFiles();
        $deleted = 0;
        $freedBytes = 0;

        foreach ($orphans as $o) {
            if (is_file($o['path']) && @unlink($o['path'])) {
                $deleted++;
                $freedBytes += (int)$o['size'];
            }
        }

        Auth::logAudit(Auth::id(), 'MASTER_CLEAN_ORPHANS', "Cleaned {$deleted} orphaned storage files (" . MasterManager::formatBytes($freedBytes) . ")");
        Flash::success("Cleaned <strong>{$deleted}</strong> orphaned file(s), freeing <strong>" . MasterManager::formatBytes($freedBytes) . "</strong>.");

        header("Location: index.php?page=master_storage");
        exit;
    }

    /**
     * Download 1-Click SQL Database Backup
     */
    public function backupDatabase(): void {
        Auth::logAudit(Auth::id(), 'MASTER_BACKUP_DB', "Downloaded full SQL database backup");
        $sql = MasterManager::generateSqlDump();
        $filename = 'nvti_lms_backup_' . date('Y-m-d_His') . '.sql';

        if (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($sql));
        echo $sql;
        exit;
    }

    /**
     * Download 1-Click Full Backup (SQL + Storage Uploads ZIP)
     */
    public function backupFullZip(): void {
        if (!class_exists('ZipArchive')) {
            Flash::error("PHP ZipArchive extension is not enabled on this server. Use SQL Database Backup instead.");
            header("Location: index.php?page=master_storage");
            exit;
        }

        $tmpZip = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'nvti_full_backup_' . time() . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            Flash::error("Failed to initialize backup ZIP archive.");
            header("Location: index.php?page=master_storage");
            exit;
        }

        $zip->addFromString('database_backup_' . date('Y-m-d_His') . '.sql', MasterManager::generateSqlDump());

        if (is_dir(UPLOAD_PATH)) {
            $baseLen = strlen(UPLOAD_PATH) + 1;
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(UPLOAD_PATH, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if ($file->isFile()) {
                    $relPath = 'uploads/' . str_replace('\\', '/', substr($file->getPathname(), $baseLen));
                    $zip->addFile($file->getPathname(), $relPath);
                }
            }
        }
        $zip->close();

        Auth::logAudit(Auth::id(), 'MASTER_BACKUP_FULL', "Downloaded full ZIP backup (SQL + Uploads)");

        if (ob_get_level()) {
            ob_end_clean();
        }
        $outName = 'nvti_full_backup_' . date('Y-m-d_His') . '.zip';
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $outName . '"');
        header('Content-Length: ' . filesize($tmpZip));
        readfile($tmpZip);
        @unlink($tmpZip);
        exit;
    }

    /**
     * System Recycle Bin View
     */
    public function recycleBin(): void {
        $db = Database::getConnection();
        $typeFilter = trim($_GET['type'] ?? 'all');

        $where = '1=1';
        $params = [];
        if (in_array($typeFilter, ['student', 'material', 'paper', 'assignment'], true)) {
            $where = 'rb.entity_type = ?';
            $params[] = $typeFilter;
        }

        $stmt = $db->prepare("
            SELECT rb.*, u.name AS deleted_by_name, u.role AS deleted_by_role
            FROM system_recycle_bin rb
            LEFT JOIN users u ON rb.deleted_by = u.id
            WHERE {$where}
            ORDER BY rb.id DESC
            LIMIT 150
        ");
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $pageTitle = "Master Recycle Bin";
        require_once __DIR__ . '/../Views/master/recycle_bin.php';
    }

    /**
     * Restore a soft-deleted item from Recycle Bin
     */
    public function restoreTrash(): void {
        Csrf::checkOrAbort();
        $trashId = (int)($_POST['trash_id'] ?? 0);
        $res = MasterManager::restoreFromRecycleBin($trashId);

        if ($res['success']) {
            Auth::logAudit(Auth::id(), 'MASTER_RESTORE_TRASH', "Restored {$res['type']} '{$res['title']}' from Recycle Bin");
            Flash::success("Restored <strong>" . htmlspecialchars($res['title']) . "</strong> successfully!");
        } else {
            Flash::error("Restore failed: " . htmlspecialchars($res['error'] ?? 'Unknown error'));
        }

        header("Location: index.php?page=master_recycle_bin");
        exit;
    }

    /**
     * Permanently purge item from Recycle Bin
     */
    public function purgeTrash(): void {
        Csrf::checkOrAbort();
        $trashId = (int)($_POST['trash_id'] ?? 0);
        if (MasterManager::purgeFromRecycleBin($trashId)) {
            Auth::logAudit(Auth::id(), 'MASTER_PURGE_TRASH', "Permanently purged recycle bin item #{$trashId}");
            Flash::success("Item permanently removed from Recycle Bin.");
        }
        header("Location: index.php?page=master_recycle_bin");
        exit;
    }

    /**
     * Master Security, Audit Logs & IP Blocklist
     */
    public function security(): void {
        $db = Database::getConnection();
        $roleFilter = trim($_GET['role'] ?? 'all');
        $search = trim($_GET['search'] ?? '');

        $where = ["1=1"];
        $params = [];
        if (in_array($roleFilter, ['master', 'admin', 'teacher', 'student'], true)) {
            $where[] = "u.role = ?";
            $params[] = $roleFilter;
        }
        if ($search !== '') {
            $where[] = "(al.action LIKE ? OR al.details LIKE ? OR u.name LIKE ? OR al.ip_address LIKE ?)";
            $term = "%{$search}%";
            array_push($params, $term, $term, $term, $term);
        }

        $logStmt = $db->prepare("
            SELECT al.*, u.name AS user_name, u.email AS user_email, u.role AS user_role
            FROM audit_logs al
            LEFT JOIN users u ON al.user_id = u.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY al.id DESC
            LIMIT 120
        ");
        $logStmt->execute($params);
        $auditLogs = $logStmt->fetchAll(PDO::FETCH_ASSOC);

        $failedLogins = $db->query("
            SELECT * FROM login_logs
            WHERE status = 'failed'
            ORDER BY id DESC
            LIMIT 40
        ")->fetchAll(PDO::FETCH_ASSOC);

        $blockedIps = $db->query("
            SELECT bi.*, u.name AS blocked_by_name
            FROM blocked_ips bi
            LEFT JOIN users u ON bi.blocked_by = u.id
            ORDER BY bi.id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $pageTitle = "Master Security & IP Firewall";
        require_once __DIR__ . '/../Views/master/security.php';
    }

    /**
     * Block an IP address
     */
    public function blockIp(): void {
        Csrf::checkOrAbort();
        $ip = trim((string)($_POST['ip_address'] ?? ''));
        $reason = trim((string)($_POST['reason'] ?? 'Blocked by Master Security'));

        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            Flash::error("Please provide a valid IPv4 or IPv6 address.");
            header("Location: index.php?page=master_security");
            exit;
        }
        if ($ip === ($_SERVER['REMOTE_ADDR'] ?? '')) {
            Flash::error("You cannot block your own current IP address.");
            header("Location: index.php?page=master_security");
            exit;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("INSERT IGNORE INTO blocked_ips (ip_address, reason, blocked_by) VALUES (?, ?, ?)");
        $stmt->execute([$ip, mb_substr($reason, 0, 255), Auth::id()]);

        Auth::logAudit(Auth::id(), 'MASTER_BLOCK_IP', "Blocked IP {$ip} ({$reason})");
        Flash::success("IP address <code>{$ip}</code> has been blocked.");
        header("Location: index.php?page=master_security");
        exit;
    }

    /**
     * Unblock an IP address
     */
    public function unblockIp(): void {
        Csrf::checkOrAbort();
        $id = (int)($_POST['ip_id'] ?? 0);
        if ($id > 0) {
            $db = Database::getConnection();
            $db->prepare("DELETE FROM blocked_ips WHERE id = ?")->execute([$id]);
            Auth::logAudit(Auth::id(), 'MASTER_UNBLOCK_IP', "Removed IP block ID #{$id}");
            Flash::success("IP address unblocked.");
        }
        header("Location: index.php?page=master_security");
        exit;
    }

    /**
     * Master-Only Student Chat Control Center
     */
    public function chatControl(): void {
        ChatManager::ensureSchema();
        $settings = MasterManager::getAllSettings(true);
        $stats = ChatManager::getMasterOverviewStats();

        $typeFilter = trim((string)($_GET['type'] ?? 'all'));
        if (!in_array($typeFilter, ['all', 'batch', 'subject', 'direct'], true)) {
            $typeFilter = 'all';
        }
        $roomSearch = trim((string)($_GET['room_search'] ?? ''));
        $msgSearch = trim((string)($_GET['msg_search'] ?? ''));

        $rooms = ChatManager::getMasterRooms($typeFilter, $roomSearch);
        $selectedRoomId = (int)($_GET['room'] ?? 0);
        if ($selectedRoomId === 0 && !empty($rooms)) {
            $selectedRoomId = (int)$rooms[0]['id'];
        }

        $roomDetail = $selectedRoomId > 0
            ? ChatManager::getMasterRoomMessages($selectedRoomId, 120, $msgSearch)
            : null;
        if ($roomDetail === null) {
            $selectedRoomId = 0;
        }

        $mutedList = ChatManager::getMasterMutedList();
        $activeStudents = ChatManager::getMasterActiveStudents();

        $pageTitle = "Student Chat Control Center";
        require_once __DIR__ . '/../Views/master/chat.php';
    }

    /**
     * Save Student Chat policy switches (Master only)
     */
    public function saveChatSwitches(): void {
        Csrf::checkOrAbort();
        $updates = [
            'allow_student_chat' => !empty($_POST['allow_student_chat']) ? '1' : '0',
            'allow_chat_uploads' => !empty($_POST['allow_chat_uploads']) ? '1' : '0',
            'allow_chat_dm'      => !empty($_POST['allow_chat_dm']) ? '1' : '0',
        ];
        MasterManager::saveSettings($updates, (int)Auth::id());
        Auth::logAudit(
            Auth::id(),
            'MASTER_CHAT_SWITCHES',
            "Updated Student Chat switches (chat={$updates['allow_student_chat']}, uploads={$updates['allow_chat_uploads']}, dm={$updates['allow_chat_dm']})"
        );
        Flash::success("Student Chat policy switches updated successfully.");
        $qs = $this->buildMasterChatRedirectQuery();
        header("Location: index.php?page=master_chat{$qs}");
        exit;
    }

    /**
     * Master moderation: delete any student chat message & attached file
     */
    public function deleteChatMessage(): void {
        Csrf::checkOrAbort();
        $messageId = (int)($_POST['message_id'] ?? 0);
        $res = ChatManager::masterDeleteMessage($messageId);
        if ($res['ok']) {
            Auth::logAudit(Auth::id(), 'MASTER_DELETE_CHAT_MSG', "Deleted chat message #{$messageId} in room #{$res['room_id']}");
            Flash::success("Message #{$messageId} deleted and any attached file removed.");
        } else {
            Flash::error($res['error'] ?? 'Could not delete message.');
        }
        $qs = $this->buildMasterChatRedirectQuery();
        header("Location: index.php?page=master_chat{$qs}");
        exit;
    }

    /**
     * Master moderation: clear all messages & attachments inside a room
     */
    public function clearChatRoom(): void {
        Csrf::checkOrAbort();
        $roomId = (int)($_POST['room_id'] ?? 0);
        if ($roomId > 0) {
            $res = ChatManager::masterClearRoom($roomId);
            Auth::logAudit(Auth::id(), 'MASTER_CLEAR_CHAT_ROOM', "Cleared room #{$roomId} ({$res['cleared_messages']} messages, {$res['cleared_files']} files)");
            Flash::success("Cleared <strong>{$res['cleared_messages']}</strong> message(s) and <strong>{$res['cleared_files']}</strong> attached file(s) from the room.");
        }
        $qs = $this->buildMasterChatRedirectQuery();
        header("Location: index.php?page=master_chat{$qs}");
        exit;
    }

    /**
     * Master moderation: mute a student from Student Chat
     */
    public function muteChatStudent(): void {
        Csrf::checkOrAbort();
        $studentId = (int)($_POST['student_id'] ?? 0);
        $durationRaw = (int)($_POST['duration_hours'] ?? 0);
        $durationHours = $durationRaw > 0 ? $durationRaw : null;
        $reason = trim((string)($_POST['reason'] ?? ''));

        $res = ChatManager::muteStudent($studentId, (int)Auth::id(), $reason, $durationHours);
        if ($res['ok']) {
            $durText = $res['muted_until'] ? ('until ' . date('M j, Y g:i A', strtotime($res['muted_until']))) : 'until unmuted';
            Auth::logAudit(Auth::id(), 'MASTER_MUTE_STUDENT', "Muted student #{$studentId} ({$res['student_name']}) {$durText}. Reason: {$reason}");
            Flash::success("Muted <strong>" . htmlspecialchars($res['student_name']) . "</strong> {$durText}.");
        } else {
            Flash::error($res['error'] ?? 'Could not mute student.');
        }
        $qs = $this->buildMasterChatRedirectQuery();
        header("Location: index.php?page=master_chat{$qs}");
        exit;
    }

    /**
     * Master moderation: unmute a student
     */
    public function unmuteChatStudent(): void {
        Csrf::checkOrAbort();
        $studentId = (int)($_POST['student_id'] ?? 0);
        if ($studentId > 0) {
            $res = ChatManager::unmuteStudent($studentId);
            Auth::logAudit(Auth::id(), 'MASTER_UNMUTE_STUDENT', "Unmuted student #{$studentId} ({$res['student_name']})");
            Flash::success("Unmuted <strong>" . htmlspecialchars($res['student_name']) . "</strong>.");
        }
        $qs = $this->buildMasterChatRedirectQuery();
        header("Location: index.php?page=master_chat{$qs}");
        exit;
    }

    /**
     * Stream any chat attachment securely for Master inspection/download
     */
    public function serveChatFile(bool $inline = false): void {
        $messageId = (int)($_GET['id'] ?? 0);
        $msg = ChatManager::getMessageForMasterFileAccess($messageId);
        if (!$msg || empty($msg['file_path'])) {
            http_response_code(404);
            die('Chat attachment not found.');
        }
        $uploadDir = defined('CHAT_UPLOAD_PATH') ? CHAT_UPLOAD_PATH : (UPLOAD_PATH . DIRECTORY_SEPARATOR . 'chat');
        $filePath = $uploadDir . DIRECTORY_SEPARATOR . basename((string)$msg['file_path']);
        $downloadName = !empty($msg['original_filename']) ? (string)$msg['original_filename'] : basename($filePath);

        if ($inline) {
            Uploader::streamInlineView($filePath, $downloadName);
        } else {
            Uploader::streamDownload($filePath, $downloadName);
        }
    }

    private function buildMasterChatRedirectQuery(): string {
        $parts = [];
        $room = (int)($_POST['redirect_room'] ?? $_POST['room_id'] ?? 0);
        $type = trim((string)($_POST['redirect_type'] ?? ''));
        if ($room > 0) {
            $parts[] = 'room=' . $room;
        }
        if (in_array($type, ['all', 'batch', 'subject', 'direct'], true)) {
            $parts[] = 'type=' . urlencode($type);
        }
        return empty($parts) ? '' : ('&' . implode('&', $parts));
    }
}
