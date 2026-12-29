<?php
/**
 * Student-Only Inline Chat & Study Lounge Manager
 * Supports Batch Group Chat, Subject Study Rooms, and 1-on-1 Private Chats (DM)
 * Strictly restricted to users with role = 'student'.
 * NVTI Baddegama National Diploma Portal
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/AttendanceManager.php';
require_once __DIR__ . '/Uploader.php';
require_once __DIR__ . '/MasterManager.php';

class ChatManager {

    private static bool $schemaEnsured = false;

    public const ALLOWED_REACTIONS = ['👍', '❤️', '🔥', '😂', '🎉', '🙏'];
    public const ALLOWED_CODE_LANGS = [
        'text', 'html', 'css', 'javascript', 'php',
        'sql', 'python', 'java', 'csharp', 'bash', 'json'
    ];
    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];
    private const ONLINE_WINDOW_SECONDS = 75;

    /**
     * Self-healing schema initialization & upload directory creation.
     */
    public static function ensureSchema(): void {
        if (self::$schemaEnsured) {
            return;
        }
        self::$schemaEnsured = true;

        $uploadDir = defined('CHAT_UPLOAD_PATH') ? CHAT_UPLOAD_PATH : (UPLOAD_PATH . DIRECTORY_SEPARATOR . 'chat');
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $db = Database::getConnection();

        $db->exec("CREATE TABLE IF NOT EXISTS `chat_rooms` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `room_key` VARCHAR(80) NOT NULL UNIQUE,
            `room_type` ENUM('batch', 'subject', 'direct') NOT NULL,
            `class_id` INT DEFAULT NULL,
            `subject_id` INT DEFAULT NULL,
            `name` VARCHAR(180) NOT NULL,
            `description` VARCHAR(255) DEFAULT NULL,
            `created_by` INT DEFAULT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_chat_rooms_type` (`room_type`),
            INDEX `idx_chat_rooms_class` (`class_id`),
            FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $db->exec("CREATE TABLE IF NOT EXISTS `chat_room_members` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `room_id` INT NOT NULL,
            `user_id` INT NOT NULL,
            `last_read_message_id` INT NOT NULL DEFAULT 0,
            `joined_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `uniq_chat_room_member` (`room_id`, `user_id`),
            INDEX `idx_chat_member_user` (`user_id`),
            FOREIGN KEY (`room_id`) REFERENCES `chat_rooms`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $db->exec("CREATE TABLE IF NOT EXISTS `chat_messages` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `room_id` INT NOT NULL,
            `sender_id` INT NOT NULL,
            `reply_to_id` INT DEFAULT NULL,
            `message_type` ENUM('text', 'image', 'file', 'code') NOT NULL DEFAULT 'text',
            `body` TEXT DEFAULT NULL,
            `code_lang` VARCHAR(30) DEFAULT NULL,
            `file_path` VARCHAR(255) DEFAULT NULL,
            `original_filename` VARCHAR(255) DEFAULT NULL,
            `file_mime` VARCHAR(120) DEFAULT NULL,
            `file_size_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0,
            `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_chat_msg_room` (`room_id`, `id`),
            INDEX `idx_chat_msg_sender` (`sender_id`),
            FOREIGN KEY (`room_id`) REFERENCES `chat_rooms`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`reply_to_id`) REFERENCES `chat_messages`(`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $db->exec("CREATE TABLE IF NOT EXISTS `chat_reactions` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `message_id` INT NOT NULL,
            `user_id` INT NOT NULL,
            `emoji` VARCHAR(16) NOT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `uniq_chat_reaction` (`message_id`, `user_id`, `emoji`),
            FOREIGN KEY (`message_id`) REFERENCES `chat_messages`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $db->exec("CREATE TABLE IF NOT EXISTS `chat_presence` (
            `user_id` INT PRIMARY KEY,
            `last_seen_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_chat_presence_seen` (`last_seen_at`),
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $db->exec("CREATE TABLE IF NOT EXISTS `chat_mutes` (
            `user_id` INT PRIMARY KEY,
            `reason` VARCHAR(255) DEFAULT NULL,
            `muted_by` INT DEFAULT NULL,
            `muted_until` DATETIME DEFAULT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_chat_mutes_until` (`muted_until`),
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`muted_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }

    /**
     * Master-controlled feature flags for Student Chat
     */
    public static function isChatEnabled(): bool {
        return MasterManager::isEnabled('allow_student_chat', true);
    }

    public static function areUploadsEnabled(): bool {
        return MasterManager::isEnabled('allow_chat_uploads', true);
    }

    public static function areDmsEnabled(): bool {
        return MasterManager::isEnabled('allow_chat_dm', true);
    }

    /**
     * Return active mute row for a student, cleaning up expired mutes automatically.
     */
    public static function getActiveMute(int $studentId): ?array {
        if ($studentId <= 0) {
            return null;
        }
        self::ensureSchema();
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT `user_id`, `reason`, `muted_by`, `muted_until`, `created_at` FROM `chat_mutes` WHERE `user_id` = ? LIMIT 1");
        $stmt->execute([$studentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        if (!empty($row['muted_until']) && strtotime((string)$row['muted_until']) <= time()) {
            $db->prepare("DELETE FROM `chat_mutes` WHERE `user_id` = ?")->execute([$studentId]);
            return null;
        }
        return $row;
    }

    private static function formatMuteMessage(array $mute): string {
        $untilText = !empty($mute['muted_until'])
            ? ('until ' . date('M j, Y g:i A', strtotime((string)$mute['muted_until'])))
            : 'until unmuted by the Master Controller';
        $reason = trim((string)($mute['reason'] ?? ''));
        return 'You are currently muted from Student Chat ' . $untilText . ($reason !== '' ? (". Reason: {$reason}") : '.');
    }

    /**
     * Record student's live presence timestamp.
     */
    public static function touchPresence(int $studentId): void {
        if ($studentId <= 0) {
            return;
        }
        self::ensureSchema();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            INSERT INTO `chat_presence` (`user_id`, `last_seen_at`)
            VALUES (?, NOW())
            ON DUPLICATE KEY UPDATE `last_seen_at` = NOW()
        ");
        $stmt->execute([$studentId]);
    }

    /**
     * Resolve a student's class/batch ID.
     */
    public static function getStudentClassId(int $studentId): int {
        $db = Database::getConnection();

        $stmt = $db->prepare("SELECT `class_id` FROM `student_profiles` WHERE `user_id` = ? LIMIT 1");
        $stmt->execute([$studentId]);
        $classId = (int)$stmt->fetchColumn();
        if ($classId > 0) {
            return $classId;
        }

        $enrStmt = $db->prepare("
            SELECT `class_id` FROM `enrollments`
            WHERE `student_id` = ? AND `status` = 'active'
            ORDER BY `id` DESC LIMIT 1
        ");
        $enrStmt->execute([$studentId]);
        $classId = (int)$enrStmt->fetchColumn();
        if ($classId > 0) {
            return $classId;
        }

        return AttendanceManager::getActiveClassId();
    }

    /**
     * Auto-provision & enroll the student into their Batch Group room and Subject Study rooms.
     * Returns all rooms visible to the student.
     */
    public static function syncStudentRooms(int $studentId): array {
        self::ensureSchema();
        $db = Database::getConnection();

        $classId = self::getStudentClassId($studentId);

        // Fetch batch details
        $classStmt = $db->prepare("SELECT `id`, `class_name` FROM `classes` WHERE `id` = ? LIMIT 1");
        $classStmt->execute([$classId]);
        $classRow = $classStmt->fetch(PDO::FETCH_ASSOC);

        if ($classRow) {
            $classId = (int)$classRow['id'];
            $className = trim((string)$classRow['class_name']);

            // 1. Ensure Batch Group Room
            $batchRoomKey = "batch_{$classId}";
            $batchRoomName = $className . ' — Batch Lounge';
            $batchDesc = 'General batch discussion & sharing';

            $insRoom = $db->prepare("
                INSERT IGNORE INTO `chat_rooms` (`room_key`, `room_type`, `class_id`, `subject_id`, `name`, `description`, `created_by`)
                VALUES (?, 'batch', ?, NULL, ?, ?, ?)
            ");
            $insRoom->execute([$batchRoomKey, $classId, $batchRoomName, $batchDesc, $studentId]);

            $roomIdStmt = $db->prepare("SELECT `id` FROM `chat_rooms` WHERE `room_key` = ? LIMIT 1");
            $roomIdStmt->execute([$batchRoomKey]);
            $batchRoomId = (int)$roomIdStmt->fetchColumn();

            $insMember = $db->prepare("
                INSERT IGNORE INTO `chat_room_members` (`room_id`, `user_id`, `last_read_message_id`)
                VALUES (?, ?, 0)
            ");
            if ($batchRoomId > 0) {
                $insMember->execute([$batchRoomId, $studentId]);
            }

            // 2. Ensure Subject Study Rooms for active subjects linked to this batch
            $subStmt = $db->prepare("
                SELECT s.`id`, s.`subject_code`, s.`subject_name`
                FROM `class_subjects` cs
                JOIN `subjects` s ON cs.`subject_id` = s.`id`
                WHERE cs.`class_id` = ? AND s.`status` = 'active'
                ORDER BY s.`subject_name` ASC
            ");
            $subStmt->execute([$classId]);
            $subjects = $subStmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($subjects)) {
                AttendanceManager::syncBatchSubjects($db, $classId);
                $subStmt->execute([$classId]);
                $subjects = $subStmt->fetchAll(PDO::FETCH_ASSOC);
            }

            $insSubRoom = $db->prepare("
                INSERT IGNORE INTO `chat_rooms` (`room_key`, `room_type`, `class_id`, `subject_id`, `name`, `description`, `created_by`)
                VALUES (?, 'subject', ?, ?, ?, ?, ?)
            ");

            foreach ($subjects as $subj) {
                $subjectId = (int)$subj['id'];
                $subKey = "subject_{$classId}_{$subjectId}";
                $subName = trim((string)$subj['subject_name']);
                $subDesc = trim((string)$subj['subject_code']) . ' Study Room';

                $insSubRoom->execute([$subKey, $classId, $subjectId, $subName, $subDesc, $studentId]);
                $roomIdStmt->execute([$subKey]);
                $subRoomId = (int)$roomIdStmt->fetchColumn();
                if ($subRoomId > 0) {
                    $insMember->execute([$subRoomId, $studentId]);
                }
            }
        }

        return self::getRoomsForStudent($studentId);
    }

    /**
     * Fetch all rooms (Batch, Subject, Direct) belonging to a student, with unread counts and last message preview.
     */
    public static function getRoomsForStudent(int $studentId): array {
        self::ensureSchema();
        $db = Database::getConnection();
        $windowSec = self::ONLINE_WINDOW_SECONDS;

        $stmt = $db->prepare("
            SELECT
                r.`id`,
                r.`room_key`,
                r.`room_type`,
                r.`class_id`,
                r.`subject_id`,
                r.`name`,
                r.`description`,
                r.`updated_at`,
                m.`last_read_message_id`,
                (
                    SELECT COUNT(*)
                    FROM `chat_messages` cm_u
                    WHERE cm_u.`room_id` = r.`id`
                      AND cm_u.`id` > m.`last_read_message_id`
                      AND cm_u.`sender_id` != ?
                      AND cm_u.`is_deleted` = 0
                ) AS `unread_count`,
                (
                    SELECT COUNT(*)
                    FROM `chat_room_members` crm_c
                    JOIN `users` u_c ON u_c.`id` = crm_c.`user_id`
                    WHERE crm_c.`room_id` = r.`id`
                      AND u_c.`role` = 'student'
                      AND u_c.`status` = 'active'
                ) AS `member_count`,
                lm.`id` AS `last_msg_id`,
                lm.`sender_id` AS `last_msg_sender_id`,
                lu.`name` AS `last_msg_sender_name`,
                lm.`message_type` AS `last_msg_type`,
                lm.`body` AS `last_msg_body`,
                lm.`original_filename` AS `last_msg_filename`,
                lm.`is_deleted` AS `last_msg_deleted`,
                lm.`created_at` AS `last_msg_at`
            FROM `chat_room_members` m
            JOIN `chat_rooms` r ON r.`id` = m.`room_id`
            LEFT JOIN `chat_messages` lm ON lm.`id` = (
                SELECT MAX(cm_max.`id`) FROM `chat_messages` cm_max WHERE cm_max.`room_id` = r.`id`
            )
            LEFT JOIN `users` lu ON lu.`id` = lm.`sender_id`
            WHERE m.`user_id` = ?
            ORDER BY
                FIELD(r.`room_type`, 'batch', 'subject', 'direct'),
                CASE WHEN r.`room_type` = 'direct' THEN COALESCE(lm.`created_at`, r.`updated_at`) ELSE NULL END DESC,
                r.`name` ASC
        ");
        $stmt->execute([$studentId, $studentId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Collect direct room IDs to resolve peer student metadata in one query
        $directRoomIds = [];
        foreach ($rows as $row) {
            if ($row['room_type'] === 'direct') {
                $directRoomIds[] = (int)$row['id'];
            }
        }

        $peersByRoom = [];
        if (!empty($directRoomIds)) {
            $placeholders = implode(',', array_fill(0, count($directRoomIds), '?'));
            $peerSql = "
                SELECT
                    crm.`room_id`,
                    u.`id` AS `peer_id`,
                    u.`name` AS `peer_name`,
                    u.`profile_image` AS `peer_avatar`,
                    sp.`student_code` AS `peer_code`,
                    CASE WHEN cp.`last_seen_at` >= (NOW() - INTERVAL {$windowSec} SECOND) THEN 1 ELSE 0 END AS `peer_online`
                FROM `chat_room_members` crm
                JOIN `users` u ON u.`id` = crm.`user_id`
                LEFT JOIN `student_profiles` sp ON sp.`user_id` = u.`id`
                LEFT JOIN `chat_presence` cp ON cp.`user_id` = u.`id`
                WHERE crm.`room_id` IN ({$placeholders})
                  AND crm.`user_id` != ?
                  AND u.`role` = 'student'
            ";
            $peerParams = array_merge($directRoomIds, [$studentId]);
            $peerStmt = $db->prepare($peerSql);
            $peerStmt->execute($peerParams);
            foreach ($peerStmt->fetchAll(PDO::FETCH_ASSOC) as $peer) {
                $peersByRoom[(int)$peer['room_id']] = $peer;
            }
        }

        $rooms = [];
        foreach ($rows as $row) {
            $roomId = (int)$row['id'];
            $roomType = (string)$row['room_type'];

            $peer = null;
            $displayName = (string)$row['name'];
            $description = (string)($row['description'] ?? '');

            if ($roomType === 'direct') {
                // Strictly hide direct rooms if the peer is not a student
                if (!isset($peersByRoom[$roomId])) {
                    continue;
                }
                $p = $peersByRoom[$roomId];
                $displayName = (string)$p['peer_name'];
                $description = !empty($p['peer_code']) ? (string)$p['peer_code'] : 'Direct Student Chat';
                $peer = [
                    'id'     => (int)$p['peer_id'],
                    'name'   => (string)$p['peer_name'],
                    'code'   => (string)($p['peer_code'] ?? ''),
                    'avatar' => $p['peer_avatar'] ? (string)$p['peer_avatar'] : null,
                    'online' => ((int)$p['peer_online'] === 1),
                ];
            }

            $lastMessage = null;
            if (!empty($row['last_msg_id'])) {
                $lastMessage = [
                    'id'          => (int)$row['last_msg_id'],
                    'sender_id'   => (int)$row['last_msg_sender_id'],
                    'sender_name' => (string)($row['last_msg_sender_name'] ?? 'Student'),
                    'type'        => (string)$row['last_msg_type'],
                    'preview'     => self::formatPreviewText(
                        (string)$row['last_msg_type'],
                        (string)($row['last_msg_body'] ?? ''),
                        (string)($row['last_msg_filename'] ?? ''),
                        ((int)$row['last_msg_deleted'] === 1)
                    ),
                    'created_at'  => (string)$row['last_msg_at'],
                    'time_label'  => self::formatShortTime((string)$row['last_msg_at']),
                ];
            }

            $rooms[] = [
                'id'           => $roomId,
                'room_type'    => $roomType,
                'class_id'     => $row['class_id'] ? (int)$row['class_id'] : null,
                'subject_id'   => $row['subject_id'] ? (int)$row['subject_id'] : null,
                'name'         => $displayName,
                'description'  => $description,
                'unread_count' => (int)$row['unread_count'],
                'member_count' => (int)$row['member_count'],
                'peer'         => $peer,
                'last_message' => $lastMessage,
                'updated_at'   => (string)$row['updated_at'],
            ];
        }

        return $rooms;
    }

    /**
     * Check if a student is a member of a room.
     */
    public static function isMember(int $roomId, int $studentId): bool {
        if ($roomId <= 0 || $studentId <= 0) {
            return false;
        }
        self::ensureSchema();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT 1 FROM `chat_room_members` crm
            JOIN `users` u ON u.`id` = crm.`user_id`
            WHERE crm.`room_id` = ? AND crm.`user_id` = ? AND u.`role` = 'student'
            LIMIT 1
        ");
        $stmt->execute([$roomId, $studentId]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Fetch messages for a room (supports incremental after_id polling & before_id history loading).
     * Returns ['messages' => [...], 'has_more' => bool].
     */
    public static function getMessages(
        int $roomId,
        int $studentId,
        int $afterId = 0,
        int $beforeId = 0,
        int $limit = 50,
        bool $markRead = true
    ): array {
        if (!self::isMember($roomId, $studentId)) {
            return ['messages' => [], 'has_more' => false];
        }

        $db = Database::getConnection();
        $limit = max(1, min(100, $limit));
        $fetchLimit = $limit + 1;

        $baseSelect = "
            SELECT
                cm.*,
                u.`name` AS `sender_name`,
                u.`profile_image` AS `sender_avatar`,
                sp.`student_code` AS `sender_code`,
                rm.`sender_id` AS `reply_sender_id`,
                ru.`name` AS `reply_sender_name`,
                rm.`message_type` AS `reply_type`,
                rm.`body` AS `reply_body`,
                rm.`original_filename` AS `reply_filename`,
                rm.`is_deleted` AS `reply_deleted`
            FROM `chat_messages` cm
            JOIN `users` u ON u.`id` = cm.`sender_id`
            LEFT JOIN `student_profiles` sp ON sp.`user_id` = cm.`sender_id`
            LEFT JOIN `chat_messages` rm ON rm.`id` = cm.`reply_to_id`
            LEFT JOIN `users` ru ON ru.`id` = rm.`sender_id`
        ";

        $hasMore = false;
        if ($afterId > 0) {
            $sql = $baseSelect . " WHERE cm.`room_id` = ? AND cm.`id` > ? ORDER BY cm.`id` ASC LIMIT {$fetchLimit}";
            $stmt = $db->prepare($sql);
            $stmt->execute([$roomId, $afterId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (count($rows) > $limit) {
                $rows = array_slice($rows, 0, $limit);
                $hasMore = true;
            }
        } elseif ($beforeId > 0) {
            $sql = $baseSelect . " WHERE cm.`room_id` = ? AND cm.`id` < ? ORDER BY cm.`id` DESC LIMIT {$fetchLimit}";
            $stmt = $db->prepare($sql);
            $stmt->execute([$roomId, $beforeId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (count($rows) > $limit) {
                $hasMore = true;
                $rows = array_slice($rows, 0, $limit);
            }
            $rows = array_reverse($rows);
        } else {
            $sql = $baseSelect . " WHERE cm.`room_id` = ? ORDER BY cm.`id` DESC LIMIT {$fetchLimit}";
            $stmt = $db->prepare($sql);
            $stmt->execute([$roomId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (count($rows) > $limit) {
                $hasMore = true;
                $rows = array_slice($rows, 0, $limit);
            }
            $rows = array_reverse($rows);
        }

        // Load reactions in bulk
        $msgIds = array_map(static fn($r) => (int)$r['id'], $rows);
        $reactionsMap = self::loadReactionsForMessages($db, $msgIds, $studentId);

        $messages = [];
        $maxId = 0;
        foreach ($rows as $row) {
            $mid = (int)$row['id'];
            if ($mid > $maxId) {
                $maxId = $mid;
            }
            $messages[] = self::formatMessageRow($row, $studentId, $reactionsMap[$mid] ?? []);
        }

        if ($markRead && $maxId > 0) {
            $upd = $db->prepare("
                UPDATE `chat_room_members`
                SET `last_read_message_id` = GREATEST(`last_read_message_id`, ?)
                WHERE `room_id` = ? AND `user_id` = ?
            ");
            $upd->execute([$maxId, $roomId, $studentId]);
        }

        return [
            'messages' => $messages,
            'has_more' => $hasMore,
        ];
    }

    /**
     * Send a new text, code snippet, image, or file message.
     */
    public static function sendMessage(int $roomId, int $studentId, array $input, ?array $uploadedFile = null): array {
        if (!self::isChatEnabled()) {
            return ['ok' => false, 'error' => 'Student Chat is currently disabled by the Master Controller.'];
        }
        $activeMute = self::getActiveMute($studentId);
        if ($activeMute) {
            return ['ok' => false, 'error' => self::formatMuteMessage($activeMute)];
        }
        if (!self::isMember($roomId, $studentId)) {
            return ['ok' => false, 'error' => 'You are not a member of this chat room.'];
        }

        $db = Database::getConnection();
        $rtStmt = $db->prepare("SELECT `room_type` FROM `chat_rooms` WHERE `id` = ? LIMIT 1");
        $rtStmt->execute([$roomId]);
        $roomType = (string)($rtStmt->fetchColumn() ?: '');
        if ($roomType === 'direct' && !self::areDmsEnabled()) {
            return ['ok' => false, 'error' => 'Private Direct Messages are currently disabled by the Master Controller.'];
        }

        $requestedType = trim((string)($input['message_type'] ?? 'text'));
        $body = trim((string)($input['body'] ?? ''));
        $codeLang = strtolower(trim((string)($input['code_lang'] ?? 'text')));
        $replyToId = (int)($input['reply_to_id'] ?? 0);

        if ($replyToId > 0) {
            $chkReply = $db->prepare("SELECT `id` FROM `chat_messages` WHERE `id` = ? AND `room_id` = ? LIMIT 1");
            $chkReply->execute([$replyToId, $roomId]);
            if (!$chkReply->fetchColumn()) {
                $replyToId = 0;
            }
        }

        $hasUpload = is_array($uploadedFile)
            && isset($uploadedFile['error'])
            && $uploadedFile['error'] !== UPLOAD_ERR_NO_FILE;

        $msgType = 'text';
        $filePath = null;
        $origName = null;
        $fileMime = null;
        $fileSize = 0;
        $finalCodeLang = null;

        if ($hasUpload) {
            if (!self::areUploadsEnabled()) {
                return ['ok' => false, 'error' => 'File and image uploads in chat are currently disabled by the Master Controller.'];
            }
            $uploadDir = defined('CHAT_UPLOAD_PATH') ? CHAT_UPLOAD_PATH : (UPLOAD_PATH . DIRECTORY_SEPARATOR . 'chat');
            $allowedExts = defined('CHAT_ALLOWED_EXTENSIONS') ? CHAT_ALLOWED_EXTENSIONS : ALLOWED_FILE_EXTENSIONS;
            $maxSize = defined('MAX_CHAT_UPLOAD_SIZE') ? MAX_CHAT_UPLOAD_SIZE : (10 * 1024 * 1024);

            $res = Uploader::upload($uploadedFile, $uploadDir, $allowedExts, $maxSize);
            if (!$res['success']) {
                return ['ok' => false, 'error' => $res['error'] ?? 'File upload failed.'];
            }

            $ext = strtolower((string)($res['ext'] ?? ''));
            $msgType = in_array($ext, self::IMAGE_EXTENSIONS, true) ? 'image' : 'file';
            $filePath = (string)$res['filename'];
            $origName = (string)$res['original_filename'];
            $fileMime = (string)($res['mime'] ?? 'application/octet-stream');
            $fileSize = (int)($res['size'] ?? 0);

            if (mb_strlen($body) > 1500) {
                $body = mb_substr($body, 0, 1500);
            }
        } elseif ($requestedType === 'code') {
            if ($body === '') {
                return ['ok' => false, 'error' => 'Please enter a code snippet before sending.'];
            }
            if (mb_strlen($body) > 10000) {
                return ['ok' => false, 'error' => 'Code snippet is too long (maximum 10,000 characters).'];
            }
            $msgType = 'code';
            $finalCodeLang = in_array($codeLang, self::ALLOWED_CODE_LANGS, true) ? $codeLang : 'text';
        } else {
            if ($body === '') {
                return ['ok' => false, 'error' => 'Message cannot be empty.'];
            }
            if (mb_strlen($body) > 4000) {
                return ['ok' => false, 'error' => 'Message is too long (maximum 4,000 characters).'];
            }
            $msgType = 'text';
        }

        $ins = $db->prepare("
            INSERT INTO `chat_messages`
                (`room_id`, `sender_id`, `reply_to_id`, `message_type`, `body`, `code_lang`, `file_path`, `original_filename`, `file_mime`, `file_size_bytes`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ins->execute([
            $roomId,
            $studentId,
            $replyToId > 0 ? $replyToId : null,
            $msgType,
            $body !== '' ? $body : null,
            $finalCodeLang,
            $filePath,
            $origName,
            $fileMime,
            $fileSize,
        ]);
        $msgId = (int)$db->lastInsertId();

        // Update room activity timestamp & sender's last_read marker
        $db->prepare("UPDATE `chat_rooms` SET `updated_at` = NOW() WHERE `id` = ?")->execute([$roomId]);
        $db->prepare("
            UPDATE `chat_room_members`
            SET `last_read_message_id` = GREATEST(`last_read_message_id`, ?)
            WHERE `room_id` = ? AND `user_id` = ?
        ")->execute([$msgId, $roomId, $studentId]);

        self::touchPresence($studentId);

        $rowStmt = $db->prepare("
            SELECT
                cm.*,
                u.`name` AS `sender_name`,
                u.`profile_image` AS `sender_avatar`,
                sp.`student_code` AS `sender_code`,
                rm.`sender_id` AS `reply_sender_id`,
                ru.`name` AS `reply_sender_name`,
                rm.`message_type` AS `reply_type`,
                rm.`body` AS `reply_body`,
                rm.`original_filename` AS `reply_filename`,
                rm.`is_deleted` AS `reply_deleted`
            FROM `chat_messages` cm
            JOIN `users` u ON u.`id` = cm.`sender_id`
            LEFT JOIN `student_profiles` sp ON sp.`user_id` = cm.`sender_id`
            LEFT JOIN `chat_messages` rm ON rm.`id` = cm.`reply_to_id`
            LEFT JOIN `users` ru ON ru.`id` = rm.`sender_id`
            WHERE cm.`id` = ?
            LIMIT 1
        ");
        $rowStmt->execute([$msgId]);
        $row = $rowStmt->fetch(PDO::FETCH_ASSOC);

        return [
            'ok'      => true,
            'message' => $row ? self::formatMessageRow($row, $studentId, []) : null,
        ];
    }

    /**
     * Soft-delete a student's own message and remove any stored file.
     */
    public static function deleteMessage(int $messageId, int $studentId): array {
        self::ensureSchema();
        $db = Database::getConnection();

        $stmt = $db->prepare("SELECT `id`, `sender_id`, `file_path`, `is_deleted` FROM `chat_messages` WHERE `id` = ? LIMIT 1");
        $stmt->execute([$messageId]);
        $msg = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$msg) {
            return ['ok' => false, 'error' => 'Message not found.'];
        }
        if ((int)$msg['sender_id'] !== $studentId) {
            return ['ok' => false, 'error' => 'You can only delete your own messages.'];
        }
        if ((int)$msg['is_deleted'] === 1) {
            return ['ok' => true, 'message_id' => $messageId];
        }

        if (!empty($msg['file_path'])) {
            $uploadDir = defined('CHAT_UPLOAD_PATH') ? CHAT_UPLOAD_PATH : (UPLOAD_PATH . DIRECTORY_SEPARATOR . 'chat');
            $safeName = basename((string)$msg['file_path']);
            $fullPath = $uploadDir . DIRECTORY_SEPARATOR . $safeName;
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }

        $upd = $db->prepare("
            UPDATE `chat_messages`
            SET `is_deleted` = 1,
                `body` = NULL,
                `code_lang` = NULL,
                `file_path` = NULL,
                `original_filename` = NULL,
                `file_mime` = NULL,
                `file_size_bytes` = 0
            WHERE `id` = ? AND `sender_id` = ?
        ");
        $upd->execute([$messageId, $studentId]);

        $db->prepare("DELETE FROM `chat_reactions` WHERE `message_id` = ?")->execute([$messageId]);

        return ['ok' => true, 'message_id' => $messageId];
    }

    /**
     * Toggle an emoji reaction on a message.
     */
    public static function toggleReaction(int $messageId, int $studentId, string $emoji): array {
        if (!self::isChatEnabled()) {
            return ['ok' => false, 'error' => 'Student Chat is currently disabled by the Master Controller.'];
        }
        $activeMute = self::getActiveMute($studentId);
        if ($activeMute) {
            return ['ok' => false, 'error' => self::formatMuteMessage($activeMute)];
        }
        if (!in_array($emoji, self::ALLOWED_REACTIONS, true)) {
            return ['ok' => false, 'error' => 'Unsupported reaction emoji.'];
        }

        self::ensureSchema();
        $db = Database::getConnection();

        $stmt = $db->prepare("SELECT `id`, `room_id`, `is_deleted` FROM `chat_messages` WHERE `id` = ? LIMIT 1");
        $stmt->execute([$messageId]);
        $msg = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$msg || (int)$msg['is_deleted'] === 1) {
            return ['ok' => false, 'error' => 'Message not found or was deleted.'];
        }
        if (!self::isMember((int)$msg['room_id'], $studentId)) {
            return ['ok' => false, 'error' => 'Access denied.'];
        }

        $chk = $db->prepare("
            SELECT `id` FROM `chat_reactions`
            WHERE `message_id` = ? AND `user_id` = ? AND `emoji` = ?
            LIMIT 1
        ");
        $chk->execute([$messageId, $studentId, $emoji]);
        $existingId = (int)$chk->fetchColumn();

        if ($existingId > 0) {
            $db->prepare("DELETE FROM `chat_reactions` WHERE `id` = ?")->execute([$existingId]);
        } else {
            $db->prepare("
                INSERT IGNORE INTO `chat_reactions` (`message_id`, `user_id`, `emoji`)
                VALUES (?, ?, ?)
            ")->execute([$messageId, $studentId, $emoji]);
        }

        $reactionsMap = self::loadReactionsForMessages($db, [$messageId], $studentId);
        return [
            'ok'         => true,
            'message_id' => $messageId,
            'reactions'  => $reactionsMap[$messageId] ?? [],
        ];
    }

    /**
     * Search/list active fellow students (strictly role = 'student').
     */
    public static function getClassmates(int $studentId, string $query = ''): array {
        self::ensureSchema();
        $db = Database::getConnection();
        $myClassId = self::getStudentClassId($studentId);
        $windowSec = self::ONLINE_WINDOW_SECONDS;
        $query = trim($query);

        $sql = "
            SELECT
                u.`id`,
                u.`name`,
                u.`profile_image`,
                sp.`student_code`,
                sp.`class_id`,
                c.`class_name`,
                CASE WHEN sp.`class_id` = ? THEN 1 ELSE 0 END AS `same_batch`,
                CASE WHEN cp.`last_seen_at` >= (NOW() - INTERVAL {$windowSec} SECOND) THEN 1 ELSE 0 END AS `is_online`
            FROM `users` u
            LEFT JOIN `student_profiles` sp ON sp.`user_id` = u.`id`
            LEFT JOIN `classes` c ON c.`id` = sp.`class_id`
            LEFT JOIN `chat_presence` cp ON cp.`user_id` = u.`id`
            WHERE u.`role` = 'student'
              AND u.`status` = 'active'
              AND u.`id` != ?
        ";
        $params = [$myClassId, $studentId];

        if ($query !== '') {
            $like = '%' . $query . '%';
            $sql .= " AND (u.`name` LIKE ? OR sp.`student_code` LIKE ? OR c.`class_name` LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= " ORDER BY `same_batch` DESC, `is_online` DESC, u.`name` ASC LIMIT 80";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $peers = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $peers[] = [
                'id'            => (int)$r['id'],
                'name'          => (string)$r['name'],
                'student_code'  => (string)($r['student_code'] ?? ''),
                'class_name'    => (string)($r['class_name'] ?? 'Student'),
                'same_batch'    => ((int)$r['same_batch'] === 1),
                'profile_image' => $r['profile_image'] ? (string)$r['profile_image'] : null,
                'is_online'     => ((int)$r['is_online'] === 1),
            ];
        }
        return $peers;
    }

    /**
     * Start or open a 1-on-1 direct chat between two active students.
     */
    public static function startDirectChat(int $studentId, int $peerId): array {
        if (!self::isChatEnabled()) {
            return ['ok' => false, 'error' => 'Student Chat is currently disabled by the Master Controller.'];
        }
        if (!self::areDmsEnabled()) {
            return ['ok' => false, 'error' => 'Private Direct Messages are currently disabled by the Master Controller.'];
        }
        if (self::getActiveMute($studentId)) {
            return ['ok' => false, 'error' => 'You are currently muted and cannot start new private chats.'];
        }
        if ($peerId <= 0 || $peerId === $studentId) {
            return ['ok' => false, 'error' => 'Please select a valid classmate.'];
        }

        self::ensureSchema();
        $db = Database::getConnection();

        $peerStmt = $db->prepare("
            SELECT u.`id`, u.`name`
            FROM `users` u
            WHERE u.`id` = ? AND u.`role` = 'student' AND u.`status` = 'active'
            LIMIT 1
        ");
        $peerStmt->execute([$peerId]);
        $peer = $peerStmt->fetch(PDO::FETCH_ASSOC);
        if (!$peer) {
            return ['ok' => false, 'error' => 'Selected student account was not found or is inactive.'];
        }

        $minId = min($studentId, $peerId);
        $maxId = max($studentId, $peerId);
        $roomKey = "dm_{$minId}_{$maxId}";

        $db->prepare("
            INSERT IGNORE INTO `chat_rooms` (`room_key`, `room_type`, `class_id`, `subject_id`, `name`, `description`, `created_by`)
            VALUES (?, 'direct', NULL, NULL, 'Direct Chat', 'Private student conversation', ?)
        ")->execute([$roomKey, $studentId]);

        $rStmt = $db->prepare("SELECT `id` FROM `chat_rooms` WHERE `room_key` = ? LIMIT 1");
        $rStmt->execute([$roomKey]);
        $roomId = (int)$rStmt->fetchColumn();

        $insMem = $db->prepare("
            INSERT IGNORE INTO `chat_room_members` (`room_id`, `user_id`, `last_read_message_id`)
            VALUES (?, ?, 0)
        ");
        $insMem->execute([$roomId, $studentId]);
        $insMem->execute([$roomId, $peerId]);

        $rooms = self::getRoomsForStudent($studentId);
        foreach ($rooms as $room) {
            if ($room['id'] === $roomId) {
                return ['ok' => true, 'room' => $room];
            }
        }

        return ['ok' => false, 'error' => 'Could not initialize direct chat room.'];
    }

    /**
     * Fetch members (students only) and shared images/files for a room.
     */
    public static function getRoomDetails(int $roomId, int $studentId): array {
        if (!self::isMember($roomId, $studentId)) {
            return ['ok' => false, 'error' => 'Access denied.'];
        }

        $db = Database::getConnection();
        $windowSec = self::ONLINE_WINDOW_SECONDS;

        $memStmt = $db->prepare("
            SELECT
                u.`id`,
                u.`name`,
                u.`profile_image`,
                sp.`student_code`,
                CASE WHEN cp.`last_seen_at` >= (NOW() - INTERVAL {$windowSec} SECOND) THEN 1 ELSE 0 END AS `is_online`
            FROM `chat_room_members` crm
            JOIN `users` u ON u.`id` = crm.`user_id`
            LEFT JOIN `student_profiles` sp ON sp.`user_id` = u.`id`
            LEFT JOIN `chat_presence` cp ON cp.`user_id` = u.`id`
            WHERE crm.`room_id` = ?
              AND u.`role` = 'student'
              AND u.`status` = 'active'
            ORDER BY `is_online` DESC, u.`name` ASC
        ");
        $memStmt->execute([$roomId]);

        $members = [];
        foreach ($memStmt->fetchAll(PDO::FETCH_ASSOC) as $m) {
            $uid = (int)$m['id'];
            $members[] = [
                'id'            => $uid,
                'name'          => (string)$m['name'],
                'student_code'  => (string)($m['student_code'] ?? ''),
                'profile_image' => $m['profile_image'] ? (string)$m['profile_image'] : null,
                'is_online'     => ((int)$m['is_online'] === 1),
                'is_me'         => ($uid === $studentId),
            ];
        }

        $fileStmt = $db->prepare("
            SELECT
                cm.`id`,
                cm.`message_type`,
                cm.`original_filename`,
                cm.`file_mime`,
                cm.`file_size_bytes`,
                cm.`created_at`,
                u.`name` AS `sender_name`
            FROM `chat_messages` cm
            JOIN `users` u ON u.`id` = cm.`sender_id`
            WHERE cm.`room_id` = ?
              AND cm.`is_deleted` = 0
              AND cm.`message_type` IN ('image', 'file')
              AND cm.`file_path` IS NOT NULL
            ORDER BY cm.`id` DESC
            LIMIT 40
        ");
        $fileStmt->execute([$roomId]);

        $sharedFiles = [];
        foreach ($fileStmt->fetchAll(PDO::FETCH_ASSOC) as $f) {
            $fid = (int)$f['id'];
            $origName = (string)($f['original_filename'] ?? 'attachment');
            $sharedFiles[] = [
                'id'           => $fid,
                'type'         => (string)$f['message_type'],
                'filename'     => $origName,
                'ext'          => strtolower(pathinfo($origName, PATHINFO_EXTENSION)),
                'size_label'   => self::formatBytes((int)$f['file_size_bytes']),
                'sender_name'  => (string)$f['sender_name'],
                'created_at'   => (string)$f['created_at'],
                'date_label'   => date('M j, Y', strtotime((string)$f['created_at'])),
                'view_url'     => 'index.php?page=chat_file_view&id=' . $fid,
                'download_url' => 'index.php?page=chat_file_download&id=' . $fid,
            ];
        }

        return [
            'ok'           => true,
            'members'      => $members,
            'shared_files' => $sharedFiles,
        ];
    }

    /**
     * Authorize and fetch a message record for file preview/download streaming.
     */
    public static function getMessageForFileAccess(int $messageId, int $studentId): ?array {
        self::ensureSchema();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT cm.*
            FROM `chat_messages` cm
            JOIN `chat_room_members` crm ON crm.`room_id` = cm.`room_id` AND crm.`user_id` = ?
            JOIN `users` u ON u.`id` = crm.`user_id` AND u.`role` = 'student'
            WHERE cm.`id` = ?
              AND cm.`is_deleted` = 0
              AND cm.`file_path` IS NOT NULL
            LIMIT 1
        ");
        $stmt->execute([$studentId, $messageId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Fast total unread message count across all student chat rooms.
     */
    public static function getTotalUnreadCount(int $studentId): int {
        self::ensureSchema();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT COUNT(*)
            FROM `chat_room_members` crm
            JOIN `chat_messages` cm ON cm.`room_id` = crm.`room_id`
            WHERE crm.`user_id` = ?
              AND cm.`id` > crm.`last_read_message_id`
              AND cm.`sender_id` != ?
              AND cm.`is_deleted` = 0
        ");
        $stmt->execute([$studentId, $studentId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Per-room unread counts for lightweight heartbeat polling.
     */
    public static function getRoomUnreadCounts(int $studentId): array {
        self::ensureSchema();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT
                crm.`room_id`,
                COUNT(cm.`id`) AS `unread`
            FROM `chat_room_members` crm
            LEFT JOIN `chat_messages` cm
              ON cm.`room_id` = crm.`room_id`
             AND cm.`id` > crm.`last_read_message_id`
             AND cm.`sender_id` != ?
             AND cm.`is_deleted` = 0
            WHERE crm.`user_id` = ?
            GROUP BY crm.`room_id`
        ");
        $stmt->execute([$studentId, $studentId]);
        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $map[(int)$r['room_id']] = (int)$r['unread'];
        }
        return $map;
    }

    /**
     * Bulk-load aggregated reactions for a list of message IDs.
     */
    private static function loadReactionsForMessages(PDO $db, array $messageIds, int $currentUserId): array {
        if (empty($messageIds)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($messageIds), '?'));
        $sql = "
            SELECT
                `message_id`,
                `emoji`,
                COUNT(*) AS `cnt`,
                MAX(CASE WHEN `user_id` = ? THEN 1 ELSE 0 END) AS `me`
            FROM `chat_reactions`
            WHERE `message_id` IN ({$placeholders})
            GROUP BY `message_id`, `emoji`
            ORDER BY `cnt` DESC, MIN(`id`) ASC
        ";
        $params = array_merge([$currentUserId], $messageIds);
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $mid = (int)$r['message_id'];
            $map[$mid][] = [
                'emoji'         => (string)$r['emoji'],
                'count'         => (int)$r['cnt'],
                'reacted_by_me' => ((int)$r['me'] === 1),
            ];
        }
        return $map;
    }

    /**
     * Format a DB message row into a clean JSON-ready payload.
     */
    private static function formatMessageRow(array $row, int $currentUserId, array $reactions): array {
        $msgId = (int)$row['id'];
        $senderId = (int)$row['sender_id'];
        $isDeleted = ((int)($row['is_deleted'] ?? 0) === 1);
        $type = (string)$row['message_type'];
        $origName = (string)($row['original_filename'] ?? '');
        $createdAt = (string)$row['created_at'];
        $ts = strtotime($createdAt) ?: time();

        $replyTo = null;
        if (!empty($row['reply_to_id'])) {
            $replyDeleted = ((int)($row['reply_deleted'] ?? 0) === 1);
            $replyTo = [
                'id'          => (int)$row['reply_to_id'],
                'sender_name' => (string)($row['reply_sender_name'] ?? 'Student'),
                'type'        => (string)($row['reply_type'] ?? 'text'),
                'preview'     => self::formatPreviewText(
                    (string)($row['reply_type'] ?? 'text'),
                    (string)($row['reply_body'] ?? ''),
                    (string)($row['reply_filename'] ?? ''),
                    $replyDeleted
                ),
            ];
        }

        $fileData = null;
        if (!$isDeleted && !empty($row['file_path'])) {
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $fileData = [
                'filename'     => $origName !== '' ? $origName : 'attachment',
                'ext'          => $ext,
                'mime'         => (string)($row['file_mime'] ?? ''),
                'size_bytes'   => (int)($row['file_size_bytes'] ?? 0),
                'size_label'   => self::formatBytes((int)($row['file_size_bytes'] ?? 0)),
                'can_inline'   => ($type === 'image' || $ext === 'pdf'),
                'view_url'     => 'index.php?page=chat_file_view&id=' . $msgId,
                'download_url' => 'index.php?page=chat_file_download&id=' . $msgId,
            ];
        }

        return [
            'id'            => $msgId,
            'room_id'       => (int)$row['room_id'],
            'sender_id'     => $senderId,
            'sender_name'   => (string)($row['sender_name'] ?? 'Student'),
            'sender_code'   => (string)($row['sender_code'] ?? ''),
            'sender_avatar' => !empty($row['sender_avatar']) ? (string)$row['sender_avatar'] : null,
            'is_mine'       => ($senderId === $currentUserId),
            'type'          => $isDeleted ? 'deleted' : $type,
            'body'          => $isDeleted ? '' : (string)($row['body'] ?? ''),
            'code_lang'     => $isDeleted ? null : ($row['code_lang'] ? (string)$row['code_lang'] : null),
            'is_deleted'    => $isDeleted,
            'file'          => $fileData,
            'reply_to'      => $replyTo,
            'reactions'     => $isDeleted ? [] : $reactions,
            'created_at'    => $createdAt,
            'date_key'      => date('Y-m-d', $ts),
            'date_label'    => self::formatDateLabel($ts),
            'time_label'    => date('g:i A', $ts),
        ];
    }

    private static function formatPreviewText(string $type, string $body, string $filename, bool $isDeleted): string {
        if ($isDeleted) {
            return 'This message was deleted';
        }
        if ($type === 'image') {
            return $body !== '' ? ('📷 ' . self::truncate($body, 55)) : '📷 Photo';
        }
        if ($type === 'file') {
            return '📎 ' . self::truncate($filename !== '' ? $filename : 'Attachment', 55);
        }
        if ($type === 'code') {
            return '💻 Code snippet';
        }
        return self::truncate(preg_replace('/\s+/', ' ', $body) ?? $body, 65);
    }

    private static function truncate(string $text, int $max): string {
        return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 1) . '…' : $text;
    }

    private static function formatBytes(int $bytes): string {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }
        return round($bytes / (1024 * 1024), 2) . ' MB';
    }

    private static function formatShortTime(string $dateTime): string {
        $ts = strtotime($dateTime);
        if (!$ts) {
            return '';
        }
        $today = date('Y-m-d');
        $d = date('Y-m-d', $ts);
        if ($d === $today) {
            return date('g:i A', $ts);
        }
        if ($d === date('Y-m-d', strtotime('-1 day'))) {
            return 'Yesterday';
        }
        return date('M j', $ts);
    }

    private static function formatDateLabel(int $ts): string {
        $d = date('Y-m-d', $ts);
        if ($d === date('Y-m-d')) {
            return 'Today';
        }
        if ($d === date('Y-m-d', strtotime('-1 day'))) {
            return 'Yesterday';
        }
        return date('F j, Y', $ts);
    }

    /* =====================================================================
       MASTER-ONLY MODERATION, OVERSIGHT & STORAGE CONTROL METHODS
       ===================================================================== */

    /**
     * Mute a student from sending messages, reacting, or starting DMs.
     */
    public static function muteStudent(int $studentId, int $masterId, string $reason = '', ?int $durationHours = null): array {
        self::ensureSchema();
        $db = Database::getConnection();

        $st = $db->prepare("SELECT `id`, `name` FROM `users` WHERE `id` = ? AND `role` = 'student' LIMIT 1");
        $st->execute([$studentId]);
        $student = $st->fetch(PDO::FETCH_ASSOC);
        if (!$student) {
            return ['ok' => false, 'error' => 'Selected student account was not found.'];
        }

        $reason = mb_substr(trim($reason), 0, 255);
        $mutedUntil = ($durationHours !== null && $durationHours > 0)
            ? date('Y-m-d H:i:s', time() + ($durationHours * 3600))
            : null;

        $stmt = $db->prepare("
            INSERT INTO `chat_mutes` (`user_id`, `reason`, `muted_by`, `muted_until`, `created_at`)
            VALUES (?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                `reason` = VALUES(`reason`),
                `muted_by` = VALUES(`muted_by`),
                `muted_until` = VALUES(`muted_until`),
                `created_at` = NOW()
        ");
        $stmt->execute([$studentId, $reason !== '' ? $reason : null, $masterId, $mutedUntil]);

        return [
            'ok'           => true,
            'student_name' => (string)$student['name'],
            'muted_until'  => $mutedUntil,
        ];
    }

    /**
     * Remove an active mute from a student.
     */
    public static function unmuteStudent(int $studentId): array {
        self::ensureSchema();
        $db = Database::getConnection();

        $st = $db->prepare("SELECT `name` FROM `users` WHERE `id` = ? LIMIT 1");
        $st->execute([$studentId]);
        $name = (string)($st->fetchColumn() ?: ('Student #' . $studentId));

        $db->prepare("DELETE FROM `chat_mutes` WHERE `user_id` = ?")->execute([$studentId]);

        return [
            'ok'           => true,
            'student_name' => $name,
        ];
    }

    /**
     * Overview metrics for the Master Chat Control Center.
     */
    public static function getMasterOverviewStats(): array {
        self::ensureSchema();
        $db = Database::getConnection();
        $windowSec = self::ONLINE_WINDOW_SECONDS;

        $db->exec("DELETE FROM `chat_mutes` WHERE `muted_until` IS NOT NULL AND `muted_until` <= NOW()");

        $uploadDir = defined('CHAT_UPLOAD_PATH') ? CHAT_UPLOAD_PATH : (UPLOAD_PATH . DIRECTORY_SEPARATOR . 'chat');
        $disk = MasterManager::getDirectoryStats($uploadDir);

        return [
            'total_rooms'      => (int)$db->query("SELECT COUNT(*) FROM `chat_rooms`")->fetchColumn(),
            'group_rooms'      => (int)$db->query("SELECT COUNT(*) FROM `chat_rooms` WHERE `room_type` IN ('batch', 'subject')")->fetchColumn(),
            'direct_rooms'     => (int)$db->query("SELECT COUNT(*) FROM `chat_rooms` WHERE `room_type` = 'direct'")->fetchColumn(),
            'total_messages'   => (int)$db->query("SELECT COUNT(*) FROM `chat_messages` WHERE `is_deleted` = 0")->fetchColumn(),
            'messages_24h'     => (int)$db->query("SELECT COUNT(*) FROM `chat_messages` WHERE `is_deleted` = 0 AND `created_at` >= DATE_SUB(NOW(), INTERVAL 24 HOUR)")->fetchColumn(),
            'deleted_messages' => (int)$db->query("SELECT COUNT(*) FROM `chat_messages` WHERE `is_deleted` = 1")->fetchColumn(),
            'online_students'  => (int)$db->query("SELECT COUNT(*) FROM `chat_presence` WHERE `last_seen_at` >= DATE_SUB(NOW(), INTERVAL {$windowSec} SECOND)")->fetchColumn(),
            'muted_students'   => (int)$db->query("SELECT COUNT(*) FROM `chat_mutes`")->fetchColumn(),
            'files_count'      => (int)$disk['files'],
            'files_bytes'      => (int)$disk['bytes'],
        ];
    }

    /**
     * List all chat rooms (batch, subject, and direct) for Master oversight.
     */
    public static function getMasterRooms(string $typeFilter = 'all', string $search = ''): array {
        self::ensureSchema();
        $db = Database::getConnection();

        $where = '1=1';
        $params = [];
        if (in_array($typeFilter, ['batch', 'subject', 'direct'], true)) {
            $where = 'r.`room_type` = ?';
            $params[] = $typeFilter;
        }

        $stmt = $db->prepare("
            SELECT
                r.`id`,
                r.`room_key`,
                r.`room_type`,
                r.`name`,
                r.`description`,
                r.`updated_at`,
                (SELECT COUNT(*) FROM `chat_room_members` m WHERE m.`room_id` = r.`id`) AS `member_count`,
                (SELECT COUNT(*) FROM `chat_messages` cm WHERE cm.`room_id` = r.`id` AND cm.`is_deleted` = 0) AS `message_count`,
                (SELECT COUNT(*) FROM `chat_messages` cm WHERE cm.`room_id` = r.`id` AND cm.`is_deleted` = 0 AND cm.`file_path` IS NOT NULL) AS `file_count`,
                (SELECT MAX(cm.`created_at`) FROM `chat_messages` cm WHERE cm.`room_id` = r.`id` AND cm.`is_deleted` = 0) AS `last_message_at`,
                (SELECT cm.`id` FROM `chat_messages` cm WHERE cm.`room_id` = r.`id` AND cm.`is_deleted` = 0 ORDER BY cm.`id` DESC LIMIT 1) AS `last_msg_id`
            FROM `chat_rooms` r
            WHERE {$where}
            ORDER BY COALESCE(`last_message_at`, r.`updated_at`) DESC, r.`id` DESC
        ");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Bulk resolve DM participant names & last message previews
        $directRoomIds = [];
        $lastMsgIds = [];
        foreach ($rows as $row) {
            if ($row['room_type'] === 'direct') {
                $directRoomIds[] = (int)$row['id'];
            }
            if (!empty($row['last_msg_id'])) {
                $lastMsgIds[] = (int)$row['last_msg_id'];
            }
        }

        $dmNamesMap = [];
        if (!empty($directRoomIds)) {
            $ph = implode(',', array_fill(0, count($directRoomIds), '?'));
            $dmStmt = $db->prepare("
                SELECT crm.`room_id`, u.`name`
                FROM `chat_room_members` crm
                JOIN `users` u ON u.`id` = crm.`user_id`
                WHERE crm.`room_id` IN ({$ph})
                ORDER BY crm.`room_id`, u.`name` ASC
            ");
            $dmStmt->execute($directRoomIds);
            foreach ($dmStmt->fetchAll(PDO::FETCH_ASSOC) as $dm) {
                $dmNamesMap[(int)$dm['room_id']][] = (string)$dm['name'];
            }
        }

        $previewMap = [];
        if (!empty($lastMsgIds)) {
            $ph = implode(',', array_fill(0, count($lastMsgIds), '?'));
            $pStmt = $db->prepare("
                SELECT `id`, `message_type`, `body`, `original_filename`
                FROM `chat_messages`
                WHERE `id` IN ({$ph})
            ");
            $pStmt->execute($lastMsgIds);
            foreach ($pStmt->fetchAll(PDO::FETCH_ASSOC) as $pm) {
                $previewMap[(int)$pm['id']] = self::formatPreviewText(
                    (string)$pm['message_type'],
                    (string)($pm['body'] ?? ''),
                    (string)($pm['original_filename'] ?? ''),
                    false
                );
            }
        }

        $searchLower = mb_strtolower(trim($search));
        $result = [];
        foreach ($rows as $row) {
            $rid = (int)$row['id'];
            $displayName = (string)$row['name'];
            if ($row['room_type'] === 'direct' && !empty($dmNamesMap[$rid])) {
                $displayName = implode(' ↔ ', $dmNamesMap[$rid]);
            }
            $desc = (string)($row['description'] ?? '');
            if ($searchLower !== '') {
                $hay = mb_strtolower($displayName . ' ' . $desc);
                if (!str_contains($hay, $searchLower)) {
                    continue;
                }
            }
            $lastMsgId = !empty($row['last_msg_id']) ? (int)$row['last_msg_id'] : 0;
            $result[] = [
                'id'              => $rid,
                'room_type'       => (string)$row['room_type'],
                'display_name'    => $displayName,
                'description'     => $desc,
                'member_count'    => (int)$row['member_count'],
                'message_count'   => (int)$row['message_count'],
                'file_count'      => (int)$row['file_count'],
                'last_message_at' => $row['last_message_at'] ? (string)$row['last_message_at'] : null,
                'last_time_label' => !empty($row['last_message_at']) ? self::formatShortTime((string)$row['last_message_at']) : '',
                'last_preview'    => $lastMsgId > 0 ? ($previewMap[$lastMsgId] ?? '') : 'No messages yet',
            ];
        }

        return $result;
    }

    /**
     * Fetch room metadata & messages (newest first) for Master moderation.
     */
    public static function getMasterRoomMessages(int $roomId, int $limit = 120, string $search = ''): ?array {
        self::ensureSchema();
        $db = Database::getConnection();
        $db->exec("DELETE FROM `chat_mutes` WHERE `muted_until` IS NOT NULL AND `muted_until` <= NOW()");

        $rStmt = $db->prepare("
            SELECT
                r.*,
                (SELECT COUNT(*) FROM `chat_room_members` m WHERE m.`room_id` = r.`id`) AS `member_count`,
                (SELECT COUNT(*) FROM `chat_messages` cm WHERE cm.`room_id` = r.`id` AND cm.`is_deleted` = 0) AS `message_count`
            FROM `chat_rooms` r
            WHERE r.`id` = ?
            LIMIT 1
        ");
        $rStmt->execute([$roomId]);
        $room = $rStmt->fetch(PDO::FETCH_ASSOC);
        if (!$room) {
            return null;
        }

        $displayName = (string)$room['name'];
        if ($room['room_type'] === 'direct') {
            $dmStmt = $db->prepare("
                SELECT u.`name`
                FROM `chat_room_members` crm
                JOIN `users` u ON u.`id` = crm.`user_id`
                WHERE crm.`room_id` = ?
                ORDER BY u.`name` ASC
            ");
            $dmStmt->execute([$roomId]);
            $names = $dmStmt->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($names)) {
                $displayName = implode(' ↔ ', $names);
            }
        }
        $room['display_name'] = $displayName;

        $limit = max(10, min(300, $limit));
        $sql = "
            SELECT
                cm.*,
                u.`name` AS `sender_name`,
                u.`email` AS `sender_email`,
                sp.`student_code` AS `sender_code`,
                CASE WHEN m.`user_id` IS NOT NULL THEN 1 ELSE 0 END AS `sender_is_muted`
            FROM `chat_messages` cm
            JOIN `users` u ON u.`id` = cm.`sender_id`
            LEFT JOIN `student_profiles` sp ON sp.`user_id` = cm.`sender_id`
            LEFT JOIN `chat_mutes` m ON m.`user_id` = cm.`sender_id`
            WHERE cm.`room_id` = ?
        ";
        $params = [$roomId];
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= " AND (cm.`body` LIKE ? OR cm.`original_filename` LIKE ? OR u.`name` LIKE ? OR sp.`student_code` LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $sql .= " ORDER BY cm.`id` DESC LIMIT {$limit}";

        $mStmt = $db->prepare($sql);
        $mStmt->execute($params);
        $messages = $mStmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'room'     => $room,
            'messages' => $messages,
        ];
    }

    /**
     * Master moderation delete: soft-deletes any message and removes disk attachment.
     */
    public static function masterDeleteMessage(int $messageId): array {
        self::ensureSchema();
        $db = Database::getConnection();

        $stmt = $db->prepare("SELECT `id`, `room_id`, `sender_id`, `file_path`, `is_deleted` FROM `chat_messages` WHERE `id` = ? LIMIT 1");
        $stmt->execute([$messageId]);
        $msg = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$msg) {
            return ['ok' => false, 'error' => 'Message not found.'];
        }
        if ((int)$msg['is_deleted'] === 1) {
            return ['ok' => true, 'room_id' => (int)$msg['room_id'], 'message_id' => $messageId];
        }

        if (!empty($msg['file_path'])) {
            $uploadDir = defined('CHAT_UPLOAD_PATH') ? CHAT_UPLOAD_PATH : (UPLOAD_PATH . DIRECTORY_SEPARATOR . 'chat');
            $fullPath = $uploadDir . DIRECTORY_SEPARATOR . basename((string)$msg['file_path']);
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }

        $db->prepare("
            UPDATE `chat_messages`
            SET `is_deleted` = 1,
                `body` = NULL,
                `code_lang` = NULL,
                `file_path` = NULL,
                `original_filename` = NULL,
                `file_mime` = NULL,
                `file_size_bytes` = 0
            WHERE `id` = ?
        ")->execute([$messageId]);
        $db->prepare("DELETE FROM `chat_reactions` WHERE `message_id` = ?")->execute([$messageId]);

        return [
            'ok'         => true,
            'room_id'    => (int)$msg['room_id'],
            'message_id' => $messageId,
        ];
    }

    /**
     * Clear all non-deleted messages and attachments inside a chat room.
     */
    public static function masterClearRoom(int $roomId): array {
        self::ensureSchema();
        $db = Database::getConnection();

        $stmt = $db->prepare("SELECT `id`, `file_path` FROM `chat_messages` WHERE `room_id` = ? AND `is_deleted` = 0");
        $stmt->execute([$roomId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $uploadDir = defined('CHAT_UPLOAD_PATH') ? CHAT_UPLOAD_PATH : (UPLOAD_PATH . DIRECTORY_SEPARATOR . 'chat');
        $filesDeleted = 0;
        foreach ($rows as $row) {
            if (!empty($row['file_path'])) {
                $fullPath = $uploadDir . DIRECTORY_SEPARATOR . basename((string)$row['file_path']);
                if (is_file($fullPath) && @unlink($fullPath)) {
                    $filesDeleted++;
                }
            }
        }

        $cleared = count($rows);
        if ($cleared > 0) {
            $db->prepare("
                DELETE cr FROM `chat_reactions` cr
                JOIN `chat_messages` cm ON cm.`id` = cr.`message_id`
                WHERE cm.`room_id` = ?
            ")->execute([$roomId]);

            $db->prepare("
                UPDATE `chat_messages`
                SET `is_deleted` = 1,
                    `body` = NULL,
                    `code_lang` = NULL,
                    `file_path` = NULL,
                    `original_filename` = NULL,
                    `file_mime` = NULL,
                    `file_size_bytes` = 0
                WHERE `room_id` = ? AND `is_deleted` = 0
            ")->execute([$roomId]);
        }

        return [
            'ok'               => true,
            'cleared_messages' => $cleared,
            'cleared_files'    => $filesDeleted,
        ];
    }

    /**
     * Return all currently active student mutes for Master Control Center.
     */
    public static function getMasterMutedList(): array {
        self::ensureSchema();
        $db = Database::getConnection();
        $db->exec("DELETE FROM `chat_mutes` WHERE `muted_until` IS NOT NULL AND `muted_until` <= NOW()");

        return $db->query("
            SELECT
                m.`user_id`,
                m.`reason`,
                m.`muted_until`,
                m.`created_at`,
                u.`name` AS `student_name`,
                u.`email` AS `student_email`,
                sp.`student_code`,
                c.`class_name`,
                mb.`name` AS `muted_by_name`
            FROM `chat_mutes` m
            JOIN `users` u ON u.`id` = m.`user_id`
            LEFT JOIN `student_profiles` sp ON sp.`user_id` = u.`id`
            LEFT JOIN `classes` c ON c.`id` = sp.`class_id`
            LEFT JOIN `users` mb ON mb.`id` = m.`muted_by`
            ORDER BY m.`created_at` DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Active student list for Master Mute dropdown.
     */
    public static function getMasterActiveStudents(): array {
        self::ensureSchema();
        $db = Database::getConnection();
        return $db->query("
            SELECT u.`id`, u.`name`, sp.`student_code`, c.`class_name`
            FROM `users` u
            LEFT JOIN `student_profiles` sp ON sp.`user_id` = u.`id`
            LEFT JOIN `classes` c ON c.`id` = sp.`class_id`
            WHERE u.`role` = 'student' AND u.`status` = 'active'
            ORDER BY c.`class_name` ASC, u.`name` ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Fetch a chat attachment for Master inspection/download.
     */
    public static function getMessageForMasterFileAccess(int $messageId): ?array {
        self::ensureSchema();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT * FROM `chat_messages`
            WHERE `id` = ? AND `is_deleted` = 0 AND `file_path` IS NOT NULL
            LIMIT 1
        ");
        $stmt->execute([$messageId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}
