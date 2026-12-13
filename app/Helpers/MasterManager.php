<?php
/**
 * Master Control Center Helper & System Manager
 * Handles Master role schema, system settings, feature switches, granular role permissions,
 * soft-delete recycle bin, IP blocklist, storage inspection, orphan cleanup, and backups.
 * NVTI Baddegama National Diploma Portal
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

class MasterManager {

    private static bool $schemaEnsured = false;
    private static ?array $settingsCache = null;
    private static array $permissionCache = [];

    /**
     * Default system settings
     */
    public static function getDefaultSettings(): array {
        return [
            'maintenance_mode'         => '0',
            'maintenance_message'      => 'The NVTI Baddegama LMS is currently undergoing scheduled maintenance. Please check back shortly.',
            'allow_registration'       => '1',
            'allow_applications'       => '1',
            'allow_monitor_attendance' => '1',
            'allow_student_docs'       => '1',
            'allow_project_edits'      => '1',
            'institute_name'           => 'NVTI Baddegama National Diploma',
            'academic_year'            => '2026/2027',
            'attendance_benchmark'     => '80',
            'max_material_mb'          => '25',
            'max_project_zip_mb'       => '100',
            'global_banner_enabled'    => '0',
            'global_banner_type'       => 'info',
            'global_banner_text'       => '',
            'seasonal_theme'           => 'christmas',
            'seasonal_scope'           => 'all',
            'seasonal_popup_enabled'   => '0',
            'seasonal_popup_title'     => "Season's Greetings from NVTI Baddegama!",
            'seasonal_popup_message'   => 'Wishing all ICT National Diploma (NVQ Level 5) students and lecturers a joyful festive season!',
            'default_color_mode'       => 'light',
        ];
    }

    /**
     * Built-in seasonal visual theme catalog
     */
    public static function getAvailableSeasons(): array {
        return [
            'none' => [
                'label' => 'Off (Default)',
                'short' => 'Off',
                'icon'  => 'bi-slash-circle',
                'desc'  => 'Standard clean NVTI Baddegama theme with no seasonal animations.',
            ],
            'christmas' => [
                'label' => 'Christmas Season',
                'short' => 'Christmas',
                'icon'  => 'bi-snow',
                'desc'  => 'Falling snowflakes + pine garland, red ribbons & glowing colorful Christmas lights on navbar.',
            ],
            'new_year' => [
                'label' => 'New Year Celebration',
                'short' => 'New Year',
                'icon'  => 'bi-stars',
                'desc'  => 'Golden confetti sparkles + twinkling golden fairy lights along the navbar.',
            ],
            'avurudu' => [
                'label' => 'Sinhala & Tamil New Year (Avurudu)',
                'short' => 'Avurudu',
                'icon'  => 'bi-brightness-high-fill',
                'desc'  => 'Drifting golden marigold & erabadu petals + festive gold-maroon navbar border.',
            ],
            'vesak' => [
                'label' => 'Vesak / Poson Festival',
                'short' => 'Vesak',
                'icon'  => 'bi-lamp-fill',
                'desc'  => 'Glowing lotus petals & warm embers + colorful glowing Vesak lanterns along the navbar.',
            ],
        ];
    }

    /**
     * Resolve active seasonal & color mode configuration for layout rendering
     */
    public static function getActiveSeasonalConfig(bool $isPublicPage = false): array {
        $theme = 'none';
        $scope = 'all';
        $popupEnabled = false;
        $popupTitle = '';
        $popupMessage = '';
        $defaultColorMode = 'light';

        try {
            $theme = self::getSetting('seasonal_theme', 'christmas');
            $scope = self::getSetting('seasonal_scope', 'all');
            $popupEnabled = self::isEnabled('seasonal_popup_enabled', false);
            $popupTitle = trim(self::getSetting('seasonal_popup_title', ''));
            $popupMessage = trim(self::getSetting('seasonal_popup_message', ''));
            $defaultColorMode = self::getSetting('default_color_mode', 'light');
        } catch (Throwable $e) {
            $theme = 'none';
        }

        $validThemes = array_keys(self::getAvailableSeasons());
        if (!in_array($theme, $validThemes, true)) {
            $theme = 'none';
        }
        if (!in_array($defaultColorMode, ['light', 'dark'], true)) {
            $defaultColorMode = 'light';
        }

        $isActiveHere = ($theme !== 'none') && ($scope === 'all' || $isPublicPage);

        return [
            'theme'              => $theme,
            'scope'              => $scope,
            'active_here'        => $isActiveHere,
            'popup_enabled'      => $isActiveHere && $popupEnabled && ($popupTitle !== '' || $popupMessage !== ''),
            'popup_title'        => $popupTitle,
            'popup_message'      => $popupMessage,
            'default_color_mode' => $defaultColorMode,
        ];
    }

    /**
     * Granular permission definitions for Admins & Teachers
     */
    public static function getPermissionDefinitions(): array {
        return [
            'manage_students'     => ['label' => 'Manage Students', 'desc' => 'View, approve, suspend, and move student batches'],
            'delete_students'     => ['label' => 'Delete Students', 'desc' => 'Remove student accounts (sent to Recycle Bin)'],
            'manage_applications' => ['label' => 'Online Applications', 'desc' => 'Sync, review, and enroll new applicants'],
            'manage_teachers'     => ['label' => 'Manage Teachers & Admins', 'desc' => 'Create or edit lecturer/co-admin accounts'],
            'manage_attendance'   => ['label' => 'Attendance & Monitors', 'desc' => 'Mark daily attendance and appoint class monitors'],
            'unlock_attendance'   => ['label' => 'Unlock Attendance', 'desc' => 'Unlock finalized/locked attendance sheets'],
            'manage_materials'    => ['label' => 'Materials & Classroom Hub', 'desc' => 'Upload, hide/unhide, and organize study modules'],
            'delete_any_content'  => ['label' => 'Override Creator Delete Lock', 'desc' => 'Delete materials/papers created by other admins'],
            'manage_papers'       => ['label' => 'Past & Model Papers', 'desc' => 'Upload, edit, and delete exam papers'],
            'manage_projects'     => ['label' => 'Final Projects Tracker', 'desc' => 'Review student final projects and manage tracks'],
            'manage_email'        => ['label' => 'Email & SMTP Settings', 'desc' => 'Configure SMTP, toggle delivery, send broadcasts'],
            'view_logs'           => ['label' => 'View Security & Audit Logs', 'desc' => 'Inspect login attempts and activity history'],
        ];
    }

    /**
     * Default permission set based on user role & admin_level when no custom matrix row exists
     */
    public static function getDefaultPermissionsForUser(string $role, string $adminLevel = 'co_admin'): array {
        $allKeys = array_keys(self::getPermissionDefinitions());
        if ($role === 'master') {
            return array_fill_keys($allKeys, true);
        }
        if ($role === 'admin') {
            if ($adminLevel === 'main_admin') {
                $perms = array_fill_keys($allKeys, true);
                $perms['delete_any_content'] = false; // Creator ownership still respected unless Master grants override
                return $perms;
            }
            // co_admin defaults (matches AdminAccess behavior)
            return [
                'manage_students'     => true,
                'delete_students'     => true,
                'manage_applications' => false,
                'manage_teachers'     => true,
                'manage_attendance'   => false,
                'unlock_attendance'   => false,
                'manage_materials'    => true,
                'delete_any_content'  => false,
                'manage_papers'       => true,
                'manage_projects'     => true,
                'manage_email'        => true,
                'view_logs'           => true,
            ];
        }
        if ($role === 'teacher') {
            return [
                'manage_students'     => false,
                'delete_students'     => false,
                'manage_applications' => false,
                'manage_teachers'     => false,
                'manage_attendance'   => true,
                'unlock_attendance'   => true,
                'manage_materials'    => true,
                'delete_any_content'  => false,
                'manage_papers'       => false,
                'manage_projects'     => true,
                'manage_email'        => false,
                'view_logs'           => false,
            ];
        }
        return array_fill_keys($allKeys, false);
    }

    /**
     * Idempotently ensure Master Control schema & default master account exist
     */
    public static function ensureSchema(): void {
        if (self::$schemaEnsured) {
            return;
        }
        self::$schemaEnsured = true;

        try {
            $db = Database::getConnection();

            // 1. Expand users.role ENUM to include 'master'
            $roleCol = $db->query("SHOW COLUMNS FROM `users` LIKE 'role'")->fetch(PDO::FETCH_ASSOC);
            if ($roleCol && stripos((string)($roleCol['Type'] ?? ''), "'master'") === false) {
                $db->exec("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('master','admin','teacher','student') NOT NULL DEFAULT 'student'");
            }

            // 2. Ensure system_settings table & updated_by column (self-healing for legacy EmailSettings table)
            $db->exec("CREATE TABLE IF NOT EXISTS `system_settings` (
              `setting_key` VARCHAR(100) PRIMARY KEY,
              `setting_value` TEXT DEFAULT NULL,
              `updated_by` INT DEFAULT NULL,
              `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

            $updByCol = $db->query("SHOW COLUMNS FROM `system_settings` LIKE 'updated_by'")->fetch(PDO::FETCH_ASSOC);
            if (!$updByCol) {
                $db->exec("ALTER TABLE `system_settings` ADD COLUMN `updated_by` INT DEFAULT NULL AFTER `setting_value`");
            }

            $defaults = self::getDefaultSettings();
            $insSetting = $db->prepare("INSERT IGNORE INTO `system_settings` (`setting_key`, `setting_value`) VALUES (?, ?)");
            foreach ($defaults as $k => $v) {
                $insSetting->execute([$k, $v]);
            }

            // 3. Ensure role_permissions table
            $db->exec("CREATE TABLE IF NOT EXISTS `role_permissions` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `user_id` INT NOT NULL UNIQUE,
              `permissions_json` TEXT NOT NULL,
              `updated_by` INT DEFAULT NULL,
              `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

            // 4. Ensure system_recycle_bin table
            $db->exec("CREATE TABLE IF NOT EXISTS `system_recycle_bin` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `entity_type` VARCHAR(40) NOT NULL,
              `entity_id` INT NOT NULL,
              `title` VARCHAR(255) NOT NULL,
              `metadata_json` LONGTEXT NOT NULL,
              `file_backup_path` VARCHAR(255) DEFAULT NULL,
              `original_file_path` VARCHAR(255) DEFAULT NULL,
              `deleted_by` INT DEFAULT NULL,
              `deleted_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
              INDEX `idx_recycle_type` (`entity_type`),
              INDEX `idx_recycle_date` (`deleted_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

            // 5. Ensure blocked_ips table
            $db->exec("CREATE TABLE IF NOT EXISTS `blocked_ips` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `ip_address` VARCHAR(64) NOT NULL UNIQUE,
              `reason` VARCHAR(255) DEFAULT NULL,
              `blocked_by` INT DEFAULT NULL,
              `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

            // 6. Seed default Master Controller account if none exists
            $masterCount = (int)$db->query("SELECT COUNT(*) FROM `users` WHERE `role` = 'master'")->fetchColumn();
            if ($masterCount === 0) {
                $masterEmail = 'master@nvti.edu.lk';
                $chkEmail = $db->prepare("SELECT id FROM `users` WHERE `email` = ? LIMIT 1");
                $chkEmail->execute([$masterEmail]);
                if (!$chkEmail->fetchColumn()) {
                    $hash = password_hash('MasterNVTI@2026!', PASSWORD_BCRYPT);
                    $insMaster = $db->prepare("INSERT INTO `users` (`name`, `email`, `password`, `role`, `status`, `created_at`) VALUES (?, ?, ?, 'master', 'active', NOW())");
                    $insMaster->execute(['Master System Controller', $masterEmail, $hash]);
                }
            }
        } catch (Throwable $e) {
            error_log('MasterManager::ensureSchema error: ' . $e->getMessage());
        }
    }

    /**
     * Get all system settings merged with defaults
     */
    public static function getAllSettings(bool $fresh = false): array {
        if (self::$settingsCache !== null && !$fresh) {
            return self::$settingsCache;
        }
        self::ensureSchema();
        $settings = self::getDefaultSettings();
        try {
            $db = Database::getConnection();
            $rows = $db->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $settings[$r['setting_key']] = (string)($r['setting_value'] ?? '');
            }
        } catch (Throwable $e) {
            // fallback to defaults
        }
        self::$settingsCache = $settings;
        return $settings;
    }

    /**
     * Get a single setting value
     */
    public static function getSetting(string $key, string $default = ''): string {
        $all = self::getAllSettings();
        return $all[$key] ?? $default;
    }

    /**
     * Check boolean feature flag
     */
    public static function isEnabled(string $key, bool $default = true): bool {
        $val = self::getSetting($key, $default ? '1' : '0');
        return $val === '1' || strtolower($val) === 'true';
    }

    /**
     * Save multiple settings
     */
    public static function saveSettings(array $pairs, int $updatedBy): void {
        self::ensureSchema();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            INSERT INTO system_settings (setting_key, setting_value, updated_by)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by), updated_at = CURRENT_TIMESTAMP
        ");
        foreach ($pairs as $k => $v) {
            $stmt->execute([(string)$k, (string)$v, $updatedBy]);
        }
        self::$settingsCache = null;
    }

    /**
     * Get effective permissions for a user
     */
    public static function getUserPermissions(int $userId): array {
        if (isset(self::$permissionCache[$userId])) {
            return self::$permissionCache[$userId];
        }
        self::ensureSchema();
        try {
            $db = Database::getConnection();
            $uStmt = $db->prepare("SELECT role, admin_level FROM users WHERE id = ? LIMIT 1");
            $uStmt->execute([$userId]);
            $user = $uStmt->fetch(PDO::FETCH_ASSOC);
            if (!$user) {
                return [];
            }

            $role = (string)$user['role'];
            $adminLevel = (string)($user['admin_level'] ?? 'co_admin');
            $defaults = self::getDefaultPermissionsForUser($role, $adminLevel);

            if ($role === 'master') {
                self::$permissionCache[$userId] = $defaults;
                return $defaults;
            }

            $pStmt = $db->prepare("SELECT permissions_json FROM role_permissions WHERE user_id = ? LIMIT 1");
            $pStmt->execute([$userId]);
            $json = $pStmt->fetchColumn();
            if ($json) {
                $decoded = json_decode((string)$json, true);
                if (is_array($decoded)) {
                    foreach ($defaults as $k => $defVal) {
                        if (array_key_exists($k, $decoded)) {
                            $defaults[$k] = (bool)$decoded[$k];
                        }
                    }
                }
            }
            self::$permissionCache[$userId] = $defaults;
            return $defaults;
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Check if user has a specific permission
     */
    public static function hasPermission(string $permKey, ?int $userId = null): bool {
        $uid = $userId ?? (int)(Auth::id() ?? 0);
        if ($uid <= 0) {
            return false;
        }
        if ($userId === null && Auth::role() === 'master') {
            return true;
        }
        $perms = self::getUserPermissions($uid);
        return !empty($perms[$permKey]);
    }

    /**
     * Save custom permissions for a user
     */
    public static function saveUserPermissions(int $targetUserId, array $grantedKeys, int $updatedBy): void {
        self::ensureSchema();
        $db = Database::getConnection();
        $allKeys = array_keys(self::getPermissionDefinitions());
        $matrix = [];
        foreach ($allKeys as $k) {
            $matrix[$k] = in_array($k, $grantedKeys, true);
        }
        $json = json_encode($matrix);
        $stmt = $db->prepare("
            INSERT INTO role_permissions (user_id, permissions_json, updated_by)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE permissions_json = VALUES(permissions_json), updated_by = VALUES(updated_by), updated_at = CURRENT_TIMESTAMP
        ");
        $stmt->execute([$targetUserId, $json, $updatedBy]);
        unset(self::$permissionCache[$targetUserId]);
    }

    /**
     * Check if an IP is blocked
     */
    public static function isIpBlocked(?string $ip = null): bool {
        $clientIp = $ip ?? ($_SERVER['REMOTE_ADDR'] ?? '');
        if ($clientIp === '') {
            return false;
        }
        self::ensureSchema();
        try {
            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT id FROM blocked_ips WHERE ip_address = ? LIMIT 1");
            $stmt->execute([$clientIp]);
            return (bool)$stmt->fetchColumn();
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Move a deleted item & its physical file into the System Recycle Bin
     */
    public static function archiveToRecycleBin(
        string $entityType,
        int $entityId,
        string $title,
        array $metadata,
        ?string $sourceFileFullPath = null,
        ?string $originalRelPath = null
    ): void {
        self::ensureSchema();
        try {
            $db = Database::getConnection();
            $trashRelPath = null;

            if ($sourceFileFullPath && file_exists($sourceFileFullPath) && is_file($sourceFileFullPath)) {
                $trashDir = UPLOAD_PATH . DIRECTORY_SEPARATOR . '_trash';
                if (!is_dir($trashDir)) {
                    @mkdir($trashDir, 0755, true);
                }
                $trashName = $entityType . '_' . $entityId . '_' . time() . '_' . basename($sourceFileFullPath);
                $trashDest = $trashDir . DIRECTORY_SEPARATOR . $trashName;
                if (@rename($sourceFileFullPath, $trashDest)) {
                    $trashRelPath = $trashName;
                } elseif (@copy($sourceFileFullPath, $trashDest)) {
                    @unlink($sourceFileFullPath);
                    $trashRelPath = $trashName;
                }
            }

            $stmt = $db->prepare("
                INSERT INTO system_recycle_bin (entity_type, entity_id, title, metadata_json, file_backup_path, original_file_path, deleted_by)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $entityType,
                $entityId,
                mb_substr($title, 0, 255),
                json_encode($metadata, JSON_UNESCAPED_UNICODE),
                $trashRelPath,
                $originalRelPath,
                Auth::id(),
            ]);
        } catch (Throwable $e) {
            error_log('MasterManager::archiveToRecycleBin error: ' . $e->getMessage());
        }
    }

    /**
     * Restore an item from Recycle Bin
     */
    public static function restoreFromRecycleBin(int $trashId): array {
        self::ensureSchema();
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM system_recycle_bin WHERE id = ? LIMIT 1");
        $stmt->execute([$trashId]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            return ['success' => false, 'error' => 'Recycle bin item not found.'];
        }

        $meta = json_decode((string)$item['metadata_json'], true);
        if (!is_array($meta)) {
            return ['success' => false, 'error' => 'Corrupted snapshot metadata.'];
        }

        $type = $item['entity_type'];
        $restoreFile = function (?string $targetFolder) use ($item): bool {
            if (empty($item['file_backup_path']) || empty($item['original_file_path']) || !$targetFolder) {
                return true;
            }
            $src = UPLOAD_PATH . DIRECTORY_SEPARATOR . '_trash' . DIRECTORY_SEPARATOR . basename($item['file_backup_path']);
            if (!file_exists($src)) {
                return false;
            }
            if (!is_dir($targetFolder)) {
                @mkdir($targetFolder, 0755, true);
            }
            $dst = $targetFolder . DIRECTORY_SEPARATOR . basename($item['original_file_path']);
            return @rename($src, $dst);
        };

        $db->beginTransaction();
        try {
            if ($type === 'material') {
                $restoreFile(MATERIAL_UPLOAD_PATH);
                $ins = $db->prepare("
                    INSERT INTO materials (teacher_id, class_id, subject_id, category_id, title, description, material_type, file_path, original_filename, external_url, file_size_bytes, download_count, is_hidden, created_by, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $ins->execute([
                    (int)($meta['teacher_id'] ?? Auth::id()),
                    (int)($meta['class_id'] ?? 1),
                    (int)($meta['subject_id'] ?? 1),
                    (int)($meta['category_id'] ?? 1),
                    $meta['title'] ?? $item['title'],
                    $meta['description'] ?? null,
                    $meta['material_type'] ?? 'file',
                    $meta['file_path'] ?? null,
                    $meta['original_filename'] ?? null,
                    $meta['external_url'] ?? null,
                    (int)($meta['file_size_bytes'] ?? 0),
                    (int)($meta['download_count'] ?? 0),
                    (int)($meta['is_hidden'] ?? 0),
                    isset($meta['created_by']) ? (int)$meta['created_by'] : null,
                    $meta['created_at'] ?? date('Y-m-d H:i:s'),
                ]);
            } elseif ($type === 'paper') {
                $restoreFile(MATERIAL_UPLOAD_PATH);
                $ins = $db->prepare("
                    INSERT INTO exam_papers (title, semester, module_code, paper_type, year, file_path, original_filename, file_size, uploaded_by, created_by, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $ins->execute([
                    $meta['title'] ?? $item['title'],
                    (int)($meta['semester'] ?? 1),
                    $meta['module_code'] ?? 'ICT501',
                    $meta['paper_type'] ?? 'past_paper',
                    (int)($meta['year'] ?? date('Y')),
                    $meta['file_path'] ?? '',
                    $meta['original_filename'] ?? '',
                    (int)($meta['file_size'] ?? 0),
                    isset($meta['uploaded_by']) ? (int)$meta['uploaded_by'] : Auth::id(),
                    isset($meta['created_by']) ? (int)$meta['created_by'] : null,
                    $meta['created_at'] ?? date('Y-m-d H:i:s'),
                ]);
            } elseif ($type === 'assignment') {
                $ins = $db->prepare("
                    INSERT INTO assignments (teacher_id, class_id, subject_id, title, instructions, reference_file, total_marks, deadline, status, created_by, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $ins->execute([
                    (int)($meta['teacher_id'] ?? Auth::id()),
                    (int)($meta['class_id'] ?? 1),
                    (int)($meta['subject_id'] ?? 1),
                    $meta['title'] ?? $item['title'],
                    $meta['instructions'] ?? '',
                    $meta['reference_file'] ?? null,
                    (float)($meta['total_marks'] ?? 100),
                    $meta['deadline'] ?? date('Y-m-d H:i:s', strtotime('+7 days')),
                    $meta['status'] ?? 'active',
                    isset($meta['created_by']) ? (int)$meta['created_by'] : null,
                    $meta['created_at'] ?? date('Y-m-d H:i:s'),
                ]);
            } elseif ($type === 'student') {
                $userMeta = $meta['user'] ?? [];
                $profMeta = $meta['profile'] ?? [];
                if (empty($userMeta['email'])) {
                    throw new Exception('Student email snapshot missing.');
                }
                $chk = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                $chk->execute([$userMeta['email']]);
                if ($chk->fetchColumn()) {
                    throw new Exception('A user with email ' . $userMeta['email'] . ' already exists.');
                }
                $insU = $db->prepare("
                    INSERT INTO users (name, email, password, role, status, profile_image, created_at)
                    VALUES (?, ?, ?, 'student', ?, ?, ?)
                ");
                $insU->execute([
                    $userMeta['name'] ?? $item['title'],
                    $userMeta['email'],
                    $userMeta['password'] ?? password_hash('StudentPassword123!', PASSWORD_BCRYPT),
                    $userMeta['status'] ?? 'active',
                    $userMeta['profile_image'] ?? null,
                    $userMeta['created_at'] ?? date('Y-m-d H:i:s'),
                ]);
                $newUid = (int)$db->lastInsertId();

                if (!empty($profMeta)) {
                    $insP = $db->prepare("
                        INSERT INTO student_profiles (user_id, student_code, mis_number, phone, whatsapp_number, nic, address, emergency_contact, guardian_name, guardian_address, guardian_phone, course_id, class_id)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $insP->execute([
                        $newUid,
                        $profMeta['student_code'] ?? ('NVTI-RESTORED-' . $newUid),
                        $profMeta['mis_number'] ?? null,
                        $profMeta['phone'] ?? null,
                        $profMeta['whatsapp_number'] ?? null,
                        $profMeta['nic'] ?? null,
                        $profMeta['address'] ?? null,
                        $profMeta['emergency_contact'] ?? null,
                        $profMeta['guardian_name'] ?? null,
                        $profMeta['guardian_address'] ?? null,
                        $profMeta['guardian_phone'] ?? null,
                        isset($profMeta['course_id']) ? (int)$profMeta['course_id'] : 1,
                        isset($profMeta['class_id']) ? (int)$profMeta['class_id'] : 1,
                    ]);
                    $cid = (int)($profMeta['class_id'] ?? 1);
                    $db->prepare("INSERT IGNORE INTO enrollments (student_id, class_id, status) VALUES (?, ?, 'active')")
                       ->execute([$newUid, $cid]);
                }
            } else {
                throw new Exception('Unsupported entity type for restoration.');
            }

            $db->prepare("DELETE FROM system_recycle_bin WHERE id = ?")->execute([$trashId]);
            $db->commit();
            return ['success' => true, 'title' => $item['title'], 'type' => $type];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Permanently purge an item from Recycle Bin
     */
    public static function purgeFromRecycleBin(int $trashId): bool {
        self::ensureSchema();
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT file_backup_path FROM system_recycle_bin WHERE id = ? LIMIT 1");
        $stmt->execute([$trashId]);
        $backupFile = $stmt->fetchColumn();
        if ($backupFile) {
            $path = UPLOAD_PATH . DIRECTORY_SEPARATOR . '_trash' . DIRECTORY_SEPARATOR . basename((string)$backupFile);
            if (file_exists($path) && is_file($path)) {
                @unlink($path);
            }
        }
        $del = $db->prepare("DELETE FROM system_recycle_bin WHERE id = ?");
        return $del->execute([$trashId]);
    }

    /**
     * Calculate directory size and file count
     */
    public static function getDirectoryStats(string $dir, array $excludeDirNames = []): array {
        $bytes = 0;
        $files = 0;
        if (!is_dir($dir)) {
            return ['bytes' => 0, 'files' => 0];
        }
        try {
            $dirIter = new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS);
            $filterIter = new RecursiveCallbackFilterIterator($dirIter, function ($current) use ($excludeDirNames) {
                if ($current->isDir() && in_array($current->getFilename(), $excludeDirNames, true)) {
                    return false;
                }
                return true;
            });
            $it = new RecursiveIteratorIterator($filterIter, RecursiveIteratorIterator::LEAVES_ONLY);
            foreach ($it as $file) {
                if ($file->isFile() && $file->getFilename() !== '.htaccess') {
                    $sz = @$file->getSize();
                    if ($sz !== false) {
                        $bytes += (int)$sz;
                        $files++;
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('MasterManager::getDirectoryStats error: ' . $e->getMessage());
        }
        return ['bytes' => $bytes, 'files' => $files];
    }

    /**
     * Get live MySQL/MariaDB database size and per-table breakdown
     */
    public static function getDatabaseStorageStats(int $topTablesLimit = 10): array {
        $totalBytes = 0;
        $totalRows = 0;
        $tables = [];
        $dbVersion = 'N/A';

        try {
            $db = Database::getConnection();
            $dbVersion = (string)($db->query("SELECT VERSION()")->fetchColumn() ?: 'N/A');
            $stmt = $db->query("
                SELECT TABLE_NAME AS table_name,
                       COALESCE(TABLE_ROWS, 0) AS table_rows,
                       COALESCE(DATA_LENGTH, 0) + COALESCE(INDEX_LENGTH, 0) AS total_bytes
                FROM information_schema.TABLES
                WHERE TABLE_SCHEMA = DATABASE()
                ORDER BY total_bytes DESC
            ");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $b = (int)($r['total_bytes'] ?? 0);
                $rc = (int)($r['table_rows'] ?? 0);
                $totalBytes += $b;
                $totalRows += $rc;
                if (count($tables) < $topTablesLimit) {
                    $tables[] = [
                        'name'  => (string)$r['table_name'],
                        'rows'  => $rc,
                        'bytes' => $b,
                    ];
                }
            }
        } catch (Throwable $e) {
            error_log('MasterManager::getDatabaseStorageStats error: ' . $e->getMessage());
        }

        return [
            'db_version'   => $dbVersion,
            'total_bytes'  => $totalBytes,
            'total_rows'   => $totalRows,
            'table_count'  => count($tables),
            'top_tables'   => $tables,
        ];
    }

    /**
     * Find top N largest files across uploads & website media
     */
    public static function getLargestPortalFiles(int $limit = 10): array {
        $files = [];
        $scanDirs = [
            'Final Projects'      => PROJECT_UPLOAD_PATH,
            'Materials & Papers'  => MATERIAL_UPLOAD_PATH,
            'Submissions'         => SUBMISSION_UPLOAD_PATH,
            'Assignments'         => ASSIGNMENT_UPLOAD_PATH,
            'Student Docs'        => DOCUMENT_UPLOAD_PATH,
            'Profiles'            => PROFILE_UPLOAD_PATH,
            'Recycle Bin'         => UPLOAD_PATH . DIRECTORY_SEPARATOR . '_trash',
            'Website Media'       => BASE_PATH . DIRECTORY_SEPARATOR . 'assets',
        ];

        foreach ($scanDirs as $label => $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            try {
                $it = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::LEAVES_ONLY
                );
                foreach ($it as $f) {
                    if (!$f->isFile() || $f->getFilename() === '.htaccess') {
                        continue;
                    }
                    $sz = @$f->getSize();
                    if ($sz === false || $sz <= 0) {
                        continue;
                    }
                    $files[] = [
                        'category' => $label,
                        'name'     => $f->getFilename(),
                        'size'     => (int)$sz,
                        'modified' => @$f->getMTime() ?: 0,
                    ];
                }
            } catch (Throwable $e) {
                // ignore unreadable path
            }
        }

        // Also check large top-level media files in BASE_PATH (e.g. hero MP4 video)
        $rootEntries = @scandir(BASE_PATH);
        if (is_array($rootEntries)) {
            foreach ($rootEntries as $entry) {
                if ($entry === '.' || $entry === '..' || str_starts_with($entry, '.')) {
                    continue;
                }
                $full = BASE_PATH . DIRECTORY_SEPARATOR . $entry;
                if (is_file($full)) {
                    $sz = @filesize($full);
                    if ($sz !== false && $sz >= 1048576) { // >= 1 MB
                        $files[] = [
                            'category' => 'Website Root',
                            'name'     => $entry,
                            'size'     => (int)$sz,
                            'modified' => @filemtime($full) ?: 0,
                        ];
                    }
                }
            }
        }

        usort($files, static fn(array $a, array $b): int => $b['size'] <=> $a['size']);
        return array_slice($files, 0, $limit);
    }

    /**
     * Comprehensive Live VPS + Website + Database Storage Summary
     * Shared across Master Dashboard, Master Storage Center, and Admin Dashboard.
     */
    public static function getServerStorageSummary(bool $includeDeepDetails = false): array {
        $uploads = self::getStorageBreakdown();

        // Measure entire website footprint excluding storage/uploads (counted in $uploads) & .git metadata separately
        $webCore = self::getDirectoryStats(BASE_PATH, ['.git', 'uploads']);
        $gitMeta = self::getDirectoryStats(BASE_PATH . DIRECTORY_SEPARATOR . '.git');
        $webUploadsBytes = (int)$uploads['total_bytes'];
        $webCoreBytes    = (int)$webCore['bytes'];
        $webGitBytes     = (int)$gitMeta['bytes'];
        $webTotalBytes   = $webCoreBytes + $webUploadsBytes + $webGitBytes;
        $webTotalFiles   = (int)$webCore['files'] + (int)$uploads['total_files'];

        $dbStats = self::getDatabaseStorageStats($includeDeepDetails ? 12 : 5);
        $dbBytes = (int)$dbStats['total_bytes'];
        $portalCombinedBytes = $webTotalBytes + $dbBytes;

        // VPS / Server Disk Partition Space
        $diskTotalRaw = @disk_total_space(BASE_PATH);
        $diskFreeRaw  = @disk_free_space(BASE_PATH);
        $diskTotal    = ($diskTotalRaw !== false && $diskTotalRaw > 0) ? (float)$diskTotalRaw : 0.0;
        $diskFree     = ($diskFreeRaw !== false && $diskFreeRaw >= 0) ? (float)$diskFreeRaw : 0.0;
        $diskUsed     = max(0.0, $diskTotal - $diskFree);
        $osOtherBytes = max(0.0, $diskUsed - $portalCombinedBytes);

        $diskUsedPct = $diskTotal > 0 ? round(($diskUsed / $diskTotal) * 100, 1) : 0.0;
        $diskFreePct = $diskTotal > 0 ? round(($diskFree / $diskTotal) * 100, 1) : 0.0;

        // Stacked progress bar percentages relative to total VPS disk
        $pctUploads = $diskTotal > 0 ? round(($webUploadsBytes / $diskTotal) * 100, 2) : 0.0;
        $pctWebCore = $diskTotal > 0 ? round((($webCoreBytes + $webGitBytes) / $diskTotal) * 100, 2) : 0.0;
        $pctDb      = $diskTotal > 0 ? round(($dbBytes / $diskTotal) * 100, 2) : 0.0;
        $pctOsOther = $diskTotal > 0 ? round(($osOtherBytes / $diskTotal) * 100, 2) : 0.0;

        // Health Level & Warning Alerts
        if ($diskUsedPct >= 85.0) {
            $healthStatus = 'critical';
            $healthLabel  = 'Critical — Low Disk Space';
            $healthBadge  = 'bg-danger-subtle text-danger border-danger-subtle';
            $healthBar    = 'bg-danger';
            $healthAlert  = 'CRITICAL: Server disk usage is above 85% (' . $diskUsedPct . '%). Please clean orphaned files, empty the Recycle Bin, or expand VPS storage immediately.';
        } elseif ($diskUsedPct >= 70.0) {
            $healthStatus = 'warning';
            $healthLabel  = 'Warning — Monitor Space';
            $healthBadge  = 'bg-warning-subtle text-warning-emphasis border-warning-subtle';
            $healthBar    = 'bg-warning';
            $healthAlert  = 'Notice: Server disk usage is at ' . $diskUsedPct . '%. Monitor remaining space and periodically clean Recycle Bin / orphaned files.';
        } else {
            $healthStatus = 'healthy';
            $healthLabel  = 'Healthy';
            $healthBadge  = 'bg-success-subtle text-success border-success-subtle';
            $healthBar    = 'bg-success';
            $healthAlert  = '';
        }

        // Smart Upload Capacity Estimator (reserves 1 GB OS safety buffer)
        $safetyBuffer = 1073741824.0; // 1 GB
        $usableFree   = max(0.0, $diskFree - $safetyBuffer);
        $maxProjMb    = max(10, (int)self::getSetting('max_project_zip_mb', '100'));

        $capacity = [
            'safety_buffer_bytes' => $safetyBuffer,
            'usable_free_bytes'   => $usableFree,
            'project_zip_mb'      => $maxProjMb,
            'est_projects'        => (int)floor($usableFree / ($maxProjMb * 1048576)),
            'est_materials_10mb'  => (int)floor($usableFree / (10 * 1048576)),
            'est_docs_2mb'        => (int)floor($usableFree / (2 * 1048576)),
        ];

        $result = [
            'disk_total'            => $diskTotal,
            'disk_used'             => $diskUsed,
            'disk_free'             => $diskFree,
            'disk_used_pct'         => $diskUsedPct,
            'disk_free_pct'         => $diskFreePct,
            'web_total_bytes'       => $webTotalBytes,
            'web_total_files'       => $webTotalFiles,
            'web_core_bytes'        => $webCoreBytes,
            'web_git_bytes'         => $webGitBytes,
            'web_uploads_bytes'     => $webUploadsBytes,
            'db_bytes'              => $dbBytes,
            'db_version'            => $dbStats['db_version'],
            'db_tables'             => $dbStats['top_tables'],
            'portal_combined_bytes' => $portalCombinedBytes,
            'os_other_bytes'        => $osOtherBytes,
            'pct_uploads'           => $pctUploads,
            'pct_web_core'          => $pctWebCore,
            'pct_db'                => $pctDb,
            'pct_os_other'          => $pctOsOther,
            'health_status'         => $healthStatus,
            'health_label'          => $healthLabel,
            'health_badge'          => $healthBadge,
            'health_bar'            => $healthBar,
            'health_alert'          => $healthAlert,
            'uploads'               => $uploads,
            'capacity'              => $capacity,
            'trash_bytes'           => (int)($uploads['folders']['_trash']['bytes'] ?? 0),
            'trash_files'           => (int)($uploads['folders']['_trash']['files'] ?? 0),
            'largest_files'         => $includeDeepDetails ? self::getLargestPortalFiles(10) : [],
        ];

        return $result;
    }

    /**
     * Collect storage breakdown across all upload folders
     */
    public static function getStorageBreakdown(): array {
        $folders = [
            'materials'   => ['label' => 'Study Materials & Exam Papers', 'path' => MATERIAL_UPLOAD_PATH, 'color' => '#2563eb'],
            'projects'    => ['label' => 'Final Projects (ZIP & Docs)', 'path' => PROJECT_UPLOAD_PATH, 'color' => '#7A1418'],
            'submissions' => ['label' => 'Assignment Submissions', 'path' => SUBMISSION_UPLOAD_PATH, 'color' => '#059669'],
            'assignments' => ['label' => 'Assignment References', 'path' => ASSIGNMENT_UPLOAD_PATH, 'color' => '#d97706'],
            'documents'   => ['label' => 'Student Verification Docs', 'path' => DOCUMENT_UPLOAD_PATH, 'color' => '#7c3aed'],
            'profiles'    => ['label' => 'Profile Pictures', 'path' => PROFILE_UPLOAD_PATH, 'color' => '#0891b2'],
            '_trash'      => ['label' => 'Recycle Bin Backup Files', 'path' => UPLOAD_PATH . DIRECTORY_SEPARATOR . '_trash', 'color' => '#64748b'],
        ];

        $totalBytes = 0;
        $totalFiles = 0;
        $breakdown = [];
        foreach ($folders as $key => $meta) {
            $stat = self::getDirectoryStats($meta['path']);
            $totalBytes += $stat['bytes'];
            $totalFiles += $stat['files'];
            $breakdown[$key] = [
                'key'   => $key,
                'label' => $meta['label'],
                'path'  => $meta['path'],
                'color' => $meta['color'],
                'bytes' => $stat['bytes'],
                'files' => $stat['files'],
            ];
        }

        return [
            'total_bytes' => $totalBytes,
            'total_files' => $totalFiles,
            'folders'     => $breakdown,
        ];
    }

    /**
     * Find orphaned files on disk not referenced in database tables
     */
    public static function findOrphanedFiles(): array {
        self::ensureSchema();
        $db = Database::getConnection();
        $orphans = [];

        $collectReferenced = function (string $sql) use ($db): array {
            try {
                $rows = $db->query($sql)->fetchAll(PDO::FETCH_COLUMN);
                $set = [];
                foreach ($rows as $r) {
                    if (!empty($r)) {
                        $set[basename((string)$r)] = true;
                    }
                }
                return $set;
            } catch (Throwable $e) {
                return [];
            }
        };

        $matRefs = $collectReferenced("SELECT file_path FROM materials WHERE file_path IS NOT NULL")
                 + $collectReferenced("SELECT file_path FROM exam_papers WHERE file_path IS NOT NULL");
        $projRefs = $collectReferenced("SELECT zip_filename FROM student_projects WHERE zip_filename IS NOT NULL")
                  + $collectReferenced("SELECT doc_filename FROM student_projects WHERE doc_filename IS NOT NULL");
        $subRefs  = $collectReferenced("SELECT file_path FROM submissions WHERE file_path IS NOT NULL");
        $docRefs  = $collectReferenced("SELECT file_path FROM student_documents WHERE file_path IS NOT NULL");
        $asgRefs  = $collectReferenced("SELECT reference_file FROM assignments WHERE reference_file IS NOT NULL");

        $scanMap = [
            'materials'   => ['path' => MATERIAL_UPLOAD_PATH, 'refs' => $matRefs],
            'projects'    => ['path' => PROJECT_UPLOAD_PATH, 'refs' => $projRefs],
            'submissions' => ['path' => SUBMISSION_UPLOAD_PATH, 'refs' => $subRefs],
            'documents'   => ['path' => DOCUMENT_UPLOAD_PATH, 'refs' => $docRefs],
            'assignments' => ['path' => ASSIGNMENT_UPLOAD_PATH, 'refs' => $asgRefs],
        ];

        foreach ($scanMap as $folderKey => $cfg) {
            if (!is_dir($cfg['path'])) {
                continue;
            }
            $entries = scandir($cfg['path']);
            if (!is_array($entries)) {
                continue;
            }
            foreach ($entries as $f) {
                if ($f === '.' || $f === '..' || $f === '.htaccess' || $f === 'tvec_curriculum_guide_k72t001.pdf') {
                    continue;
                }
                $full = $cfg['path'] . DIRECTORY_SEPARATOR . $f;
                if (is_file($full) && !isset($cfg['refs'][$f])) {
                    $orphans[] = [
                        'folder' => $folderKey,
                        'name'   => $f,
                        'path'   => $full,
                        'size'   => filesize($full),
                    ];
                }
            }
        }
        return $orphans;
    }

    /**
     * Format bytes for UI
     */
    public static function formatBytes(int|float $bytes): string {
        if ($bytes <= 0) return '0 KB';
        if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
        return number_format(max(1, round($bytes / 1024))) . ' KB';
    }

    /**
     * Generate SQL dump of the database
     */
    public static function generateSqlDump(): string {
        $db = Database::getConnection();
        $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

        $out  = "-- NVTI Baddegama LMS Database Backup\n";
        $out .= "-- Generated at: " . date('Y-m-d H:i:s') . "\n\n";
        $out .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

        foreach ($tables as $table) {
            $createRow = $db->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
            $createSql = $createRow['Create Table'] ?? '';
            $out .= "DROP TABLE IF EXISTS `{$table}`;\n";
            $out .= $createSql . ";\n\n";

            $rows = $db->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                $cols = array_map(fn($c) => "`{$c}`", array_keys($rows[0]));
                $colList = implode(', ', $cols);
                foreach ($rows as $row) {
                    $vals = [];
                    foreach ($row as $v) {
                        if ($v === null) {
                            $vals[] = 'NULL';
                        } else {
                            $vals[] = $db->quote((string)$v);
                        }
                    }
                    $out .= "INSERT INTO `{$table}` ({$colList}) VALUES (" . implode(', ', $vals) . ");\n";
                }
                $out .= "\n";
            }
        }

        $out .= "SET FOREIGN_KEY_CHECKS = 1;\n";
        return $out;
    }
}
