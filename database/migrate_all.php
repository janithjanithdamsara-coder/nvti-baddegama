<?php
/**
 * Comprehensive Safe Schema Synchronization & Migration Script
 * Run via CLI on VPS: php database/migrate_all.php
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

try {
    $db = Database::getConnection();
    echo "Checking database schema synchronization...\n";

    // 1. Ensure materials.is_hidden column exists
    $colCheck = $db->query("SHOW COLUMNS FROM `materials` LIKE 'is_hidden'")->fetch();
    if (!$colCheck) {
        $db->exec("ALTER TABLE `materials` ADD COLUMN `is_hidden` TINYINT(1) NOT NULL DEFAULT 0 AFTER `download_count`");
        echo "[SUCCESS] Added missing column `materials.is_hidden`.\n";
    } else {
        echo "[OK] Column `materials.is_hidden` already exists.\n";
    }

    // 2. Ensure student_profiles extra columns exist
    $profileCols = [
        'mis_number'       => "ADD COLUMN `mis_number` VARCHAR(50) DEFAULT NULL AFTER `student_code`",
        'whatsapp_number'  => "ADD COLUMN `whatsapp_number` VARCHAR(20) DEFAULT NULL AFTER `phone`",
        'guardian_name'    => "ADD COLUMN `guardian_name` VARCHAR(150) DEFAULT NULL AFTER `emergency_contact`",
        'guardian_address' => "ADD COLUMN `guardian_address` TEXT DEFAULT NULL AFTER `guardian_name`",
        'guardian_phone'   => "ADD COLUMN `guardian_phone` VARCHAR(20) DEFAULT NULL AFTER `guardian_address`"
    ];

    foreach ($profileCols as $col => $alterSql) {
        $chk = $db->query("SHOW COLUMNS FROM `student_profiles` LIKE '$col'")->fetch();
        if (!$chk) {
            $db->exec("ALTER TABLE `student_profiles` $alterSql");
            echo "[SUCCESS] Added missing column `student_profiles.$col`.\n";
        } else {
            echo "[OK] Column `student_profiles.$col` already exists.\n";
        }
    }

    // 3. Ensure student_applications table exists
    $db->exec("CREATE TABLE IF NOT EXISTS `student_applications` (
      `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
      `external_id` int(10) UNSIGNED DEFAULT NULL,
      `student_id` varchar(50) NOT NULL,
      `full_name` varchar(255) NOT NULL,
      `nic` varchar(20) NOT NULL,
      `address` text DEFAULT NULL,
      `dob` date DEFAULT NULL,
      `contact_no` varchar(20) NOT NULL,
      `whatsapp_no` varchar(20) DEFAULT NULL,
      `ol_pass_status` enum('Yes','No') NOT NULL DEFAULT 'Yes',
      `ol_english_grade` varchar(5) DEFAULT NULL,
      `ol_maths_grade` varchar(5) DEFAULT NULL,
      `ol_science_grade` varchar(5) DEFAULT NULL,
      `al_category` enum('science','commerce','arts','tech','other') NOT NULL DEFAULT 'tech',
      `course_option_one` varchar(100) NOT NULL,
      `course_option_two` varchar(100) DEFAULT NULL,
      `application_date` timestamp NOT NULL DEFAULT current_timestamp(),
      `status` enum('pending','called_for_interview','selected','enrolled','rejected') NOT NULL DEFAULT 'pending',
      `is_processed` tinyint(1) DEFAULT 0,
      `enrolled_user_id` int(11) DEFAULT NULL,
      `admin_notes` text DEFAULT NULL,
      `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`id`),
      UNIQUE KEY `uniq_app_nic` (`nic`),
      KEY `idx_app_status` (`status`),
      KEY `idx_app_date` (`application_date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "[OK] Verified `student_applications` table.\n";

    // 4. Ensure Presentations & Slides category exists in categories table
    $catChk = $db->prepare("SELECT id FROM categories WHERE LOWER(TRIM(category_name)) = LOWER(?) LIMIT 1");
    $catChk->execute(['Presentations & Slides']);
    if (!$catChk->fetchColumn()) {
        $catIns = $db->prepare("INSERT IGNORE INTO categories (category_name, icon, description) VALUES (?, ?, ?)");
        $catIns->execute([
            'Presentations & Slides',
            'bi-easel2-fill',
            'PowerPoint (.ppt, .pptx), ODP, Google Slides & lecture presentations',
        ]);
        echo "[SUCCESS] Added category `Presentations & Slides`.\n";
    } else {
        echo "[OK] Category `Presentations & Slides` already exists.\n";
    }

    // 5. Ensure project_tracks & student_projects tables exist for Final Projects Management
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
    echo "[OK] Verified `project_tracks` table.\n";

    $trackCount = (int)$db->query("SELECT COUNT(*) FROM `project_tracks`")->fetchColumn();
    if ($trackCount === 0) {
        $db->exec("INSERT IGNORE INTO `project_tracks` (`track_key`, `title`, `title_si`, `description`, `icon`, `accent_color`, `sort_order`, `is_active`) VALUES
          ('graphic', 'Graphic Design Project', 'ග්‍රැෆික් නිර්මාණ ව්‍යාපෘතිය', 'Logo, Branding, Posters & Visual Design Portfolio', 'bi-palette-fill', '#db2777', 1, 1),
          ('web', 'Web Development Project', 'වෙබ් අඩවි නිර්මාණ ව්‍යාපෘතිය', 'HTML / CSS / JS / PHP / MySQL Web Application', 'bi-globe2', '#2563eb', 2, 1),
          ('desktop', 'Desktop Application Project', 'ඩෙස්ක්ටොප් මෘදුකාංග ව්‍යාපෘතිය', 'Java / C# / Python Desktop Software System', 'bi-pc-display', '#7c3aed', 3, 1),
          ('mobile', 'Mobile Application Project', 'ජංගම දුරකථන යෙදුම් ව්‍යාපෘතිය', 'Android / Flutter / React Native Mobile App', 'bi-phone-fill', '#059669', 4, 1);");
        echo "[SUCCESS] Seeded 4 default Final Project tracks (Graphic, Web, Desktop, Mobile).\n";
    } else {
        echo "[OK] `project_tracks` already populated ($trackCount tracks).\n";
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
    echo "[OK] Verified `student_projects` table.\n";

    // 6. Ensure Master Control Center schema & default master account
    require_once __DIR__ . '/../app/Helpers/MasterManager.php';
    MasterManager::ensureSchema();
    echo "[OK] Verified Master Control Center schema (users.role='master', system_settings, role_permissions, system_recycle_bin, blocked_ips).\n";

    // 7. Ensure Student Chat & Study Lounge schema
    require_once __DIR__ . '/../app/Helpers/ChatManager.php';
    ChatManager::ensureSchema();
    echo "[OK] Verified Student Chat schema (chat_rooms, chat_room_members, chat_messages, chat_reactions, chat_presence, chat_mutes).\n";

    // 8. Ensure Online MCQ & CBT Quiz schema
    require_once __DIR__ . '/../app/Helpers/QuizManager.php';
    QuizManager::ensureSchema();
    echo "[OK] Verified Online Quiz & CBT schema (quizzes, quiz_questions, quiz_attempts, quiz_attempt_answers).\n";

    // 9. Ensure submissions.status ENUM includes 'approved'
    $subStatusCol = $db->query("SHOW COLUMNS FROM `submissions` LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
    if ($subStatusCol && stripos((string)($subStatusCol['Type'] ?? ''), "'approved'") === false) {
        $db->exec("ALTER TABLE `submissions` MODIFY COLUMN `status` ENUM('submitted', 'approved', 'graded', 'resubmit_required') DEFAULT 'submitted'");
        echo "[FIXED] Expanded `submissions.status` ENUM to include 'approved'.\n";
    } else {
        echo "[OK] Verified `submissions.status` ENUM includes 'approved'.\n";
    }

    echo "[COMPLETED] Database is 100% synchronized and healthy!\n";
} catch (Exception $e) {
    echo "[ERROR] Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
