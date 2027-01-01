<?php
/**
 * Main Front Controller & Router
 * NVTI Baddegama National Diploma Portal (ICT NVQ Level 5)
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/app/Helpers/Auth.php';
require_once __DIR__ . '/app/Helpers/AdminAccess.php';
require_once __DIR__ . '/app/Helpers/MasterManager.php';
require_once __DIR__ . '/app/Helpers/Sanitizer.php';
require_once __DIR__ . '/app/Helpers/Csrf.php';
require_once __DIR__ . '/app/Helpers/Flash.php';
require_once __DIR__ . '/app/Helpers/Uploader.php';
require_once __DIR__ . '/app/Helpers/Mailer.php';
require_once __DIR__ . '/app/Helpers/PreviewToken.php';
require_once __DIR__ . '/app/Helpers/ChatManager.php';
require_once __DIR__ . '/app/Helpers/QuizManager.php';

require_once __DIR__ . '/app/Controllers/AuthController.php';
require_once __DIR__ . '/app/Controllers/MasterController.php';
require_once __DIR__ . '/app/Controllers/AdminController.php';
require_once __DIR__ . '/app/Controllers/TeacherController.php';
require_once __DIR__ . '/app/Controllers/StudentController.php';
require_once __DIR__ . '/app/Controllers/ChatController.php';
require_once __DIR__ . '/app/Controllers/QuizController.php';

$page = $_GET['page'] ?? 'home';

// Master IP Firewall Check
if (MasterManager::isIpBlocked() && !Auth::isMaster()) {
    http_response_code(403);
    die("<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'><title>403 Access Blocked</title></head><body style='font-family:sans-serif;text-align:center;padding:60px;'><h2>Access Restricted</h2><p>Your IP address has been temporarily blocked by the System Master Firewall.</p></body></html>");
}

// Master Maintenance Mode Gate (Master accounts & impersonation sessions bypass cleanly)
$maintBypassPages = ['login', 'login_process', 'logout', 'reset_session', 'master_stop_impersonate'];
if (
    MasterManager::isEnabled('maintenance_mode', false)
    && !Auth::isMaster()
    && !Auth::isImpersonating()
    && !in_array($page, $maintBypassPages, true)
) {
    $maintMsg = htmlspecialchars(MasterManager::getSetting('maintenance_message', 'The portal is currently undergoing scheduled maintenance. Please check back shortly.'));
    http_response_code(503);
    die("<!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Scheduled Maintenance | NVTI Baddegama</title>
        <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'>
        <link href='https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css' rel='stylesheet'>
    </head>
    <body class='bg-light d-flex align-items-center justify-content-center' style='min-height:100vh;font-family:sans-serif;'>
        <div class='card border-0 shadow-sm rounded-4 p-4 p-md-5 text-center' style='max-width:520px;'>
            <div class='rounded-circle bg-warning-subtle text-warning mx-auto mb-3 d-flex align-items-center justify-content-center' style='width:72px;height:72px;'>
                <i class='bi bi-cone-striped fs-1'></i>
            </div>
            <h3 class='fw-bold text-dark mb-2'>Portal Under Scheduled Maintenance</h3>
            <p class='text-muted mb-4'>{$maintMsg}</p>
            <div class='d-flex justify-content-center gap-2'>
                <a href='index.php?page=login' class='btn btn-outline-danger rounded-pill px-4 fw-semibold'>Master Controller Sign In</a>
            </div>
        </div>
    </body>
    </html>");
}

// If user requests dashboard, route according to authenticated role
if ($page === 'dashboard') {
    if (!Auth::check()) {
        header('Location: index.php?page=login');
        exit;
    } else {
        switch (Auth::role()) {
            case 'master':
                $page = 'master_dashboard';
                break;
            case 'admin':
                $page = 'admin_dashboard';
                break;
            case 'teacher':
                $page = 'teacher_dashboard';
                break;
            case 'student':
            default:
                $page = 'student_dashboard';
                break;
        }
    }
}

// Router Dispatch
switch ($page) {
    // ---------------- HOME / LANDING ROUTE ----------------
    case 'home':
        $pageTitle = "Home - Official Learning Management System";
        require_once __DIR__ . '/app/Views/home.php';
        break;

    case 'reset_session':
        Auth::logout();
        header('Location: index.php?page=home');
        exit;
        break;
    // ---------------- AUTH ROUTES ----------------
    case 'login':
        (new AuthController())->showLogin();
        break;
    case 'login_process':
        (new AuthController())->handleLogin();
        break;
    case 'register':
        (new AuthController())->showRegister();
        break;
    case 'ajax_check_register':
        (new AuthController())->checkRegisterDuplicate();
        break;
    case 'register_process':
        (new AuthController())->handleRegister();
        break;
    case 'activate':
        (new AuthController())->showActivate();
        break;
    case 'activate_process':
        (new AuthController())->handleActivate();
        break;
    case 'change_password':
        (new AuthController())->showChangePassword();
        break;
    case 'change_password_process':
        (new AuthController())->handleChangePassword();
        break;
    case 'forgot_password':
        (new AuthController())->showForgotPassword();
        break;
    case 'forgot_password_process':
        (new AuthController())->handleForgotPassword();
        break;
    case 'reset_password':
        (new AuthController())->showResetPassword();
        break;
    case 'reset_password_process':
        (new AuthController())->handleResetPassword();
        break;
    case 'logout':
        (new AuthController())->logout();
        break;
    case 'profile':
        if (Auth::role() === 'student') {
            (new StudentController())->profile();
        } else {
            (new AuthController())->showChangePassword();
        }
        break;

    // ---------------- MASTER CONTROL ROUTES ----------------
    case 'master_dashboard':
        (new MasterController())->dashboard();
        break;
    case 'master_users':
        (new MasterController())->users();
        break;
    case 'master_save_user':
        (new MasterController())->saveUser();
        break;
    case 'master_toggle_user':
        (new MasterController())->toggleUserStatus();
        break;
    case 'master_delete_user':
        (new MasterController())->deleteUser();
        break;
    case 'master_impersonate':
        (new MasterController())->impersonate();
        break;
    case 'master_stop_impersonate':
        (new MasterController())->stopImpersonate();
        break;
    case 'master_permissions':
        (new MasterController())->permissions();
        break;
    case 'master_save_permissions':
        (new MasterController())->savePermissions();
        break;
    case 'master_settings':
        (new MasterController())->settings();
        break;
    case 'master_save_settings':
        (new MasterController())->saveSettings();
        break;
    case 'master_quick_toggle':
        (new MasterController())->quickToggleSetting();
        break;
    case 'master_storage':
        (new MasterController())->storage();
        break;
    case 'master_clean_orphans':
        (new MasterController())->cleanOrphans();
        break;
    case 'master_backup_db':
        (new MasterController())->backupDatabase();
        break;
    case 'master_backup_full':
        (new MasterController())->backupFullZip();
        break;
    case 'master_recycle_bin':
        (new MasterController())->recycleBin();
        break;
    case 'master_restore_trash':
        (new MasterController())->restoreTrash();
        break;
    case 'master_purge_trash':
        (new MasterController())->purgeTrash();
        break;
    case 'master_security':
        (new MasterController())->security();
        break;
    case 'master_block_ip':
        (new MasterController())->blockIp();
        break;
    case 'master_unblock_ip':
        (new MasterController())->unblockIp();
        break;
    case 'master_chat':
        (new MasterController())->chatControl();
        break;
    case 'master_chat_save_switches':
        (new MasterController())->saveChatSwitches();
        break;
    case 'master_chat_delete_message':
        (new MasterController())->deleteChatMessage();
        break;
    case 'master_chat_clear_room':
        (new MasterController())->clearChatRoom();
        break;
    case 'master_chat_mute_student':
        (new MasterController())->muteChatStudent();
        break;
    case 'master_chat_unmute_student':
        (new MasterController())->unmuteChatStudent();
        break;
    case 'master_chat_file_view':
        (new MasterController())->serveChatFile(true);
        break;
    case 'master_chat_file_download':
        (new MasterController())->serveChatFile(false);
        break;

    // ---------------- ADMIN ROUTES ----------------
    case 'admin_dashboard':
        (new AdminController())->dashboard();
        break;
    case 'admin_students':
        (new AdminController())->students();
        break;
    case 'admin_create_batch':
        (new AdminController())->createBatch();
        break;
    case 'admin_archive_batch':
        (new AdminController())->archiveBatch();
        break;
    case 'admin_restore_batch':
        (new AdminController())->restoreBatch();
        break;
    case 'admin_create_student':
        (new AdminController())->createStudent();
        break;
    case 'admin_update_student_status':
        (new AdminController())->updateStudentStatus();
        break;
    case 'admin_delete_student':
        (new AdminController())->deleteStudent();
        break;
    case 'admin_move_student_batch':
        (new AdminController())->moveStudentToBatch();
        break;
    case 'admin_download_mis_csv':
        (new AdminController())->downloadMisCsv();
        break;
    case 'admin_upload_mis_csv':
        (new AdminController())->uploadMisCsv();
        break;
    case 'admin_update_student_mis':
        (new AdminController())->updateStudentMis();
        break;
    case 'admin_applications':
        (new AdminController())->applications();
        break;
    case 'admin_sync_applications':
        (new AdminController())->syncApplications();
        break;
    case 'admin_application_status':
        (new AdminController())->updateApplicationStatus();
        break;
    case 'admin_enroll_applicant':
        (new AdminController())->enrollApplicant();
        break;
    case 'admin_save_application':
        (new AdminController())->saveApplication();
        break;
    case 'admin_export_applications_csv':
        (new AdminController())->exportApplicationsCsv();
        break;
    case 'admin_teachers':
        (new AdminController())->teachers();
        break;
    case 'admin_create_admin':
        (new AdminController())->createAdmin();
        break;
    case 'admin_update_admin_level':
        (new AdminController())->updateAdminLevel();
        break;
    case 'admin_create_teacher':
        (new AdminController())->createTeacher();
        break;
    case 'admin_update_teacher':
        (new AdminController())->updateTeacher();
        break;
    case 'admin_timetable':
        (new AdminController())->timetable();
        break;
    case 'admin_create_session':
        (new AdminController())->createSession();
        break;
    case 'admin_delete_session':
        (new AdminController())->deleteSession();
        break;
    case 'admin_courses':
        (new AdminController())->courses();
        break;
    case 'admin_update_curriculum_module':
        (new AdminController())->updateCurriculumModule();
        break;
    case 'admin_create_curriculum_module':
        (new AdminController())->createCurriculumModule();
        break;
    case 'admin_delete_curriculum_module':
        (new AdminController())->deleteCurriculumModule();
        break;
    case 'admin_create_course':
        (new AdminController())->createCourse();
        break;
    case 'admin_create_subject':
        (new AdminController())->createSubject();
        break;
    case 'admin_materials':
        (new AdminController())->materials();
        break;
    case 'admin_upload_material':
        (new AdminController())->uploadMaterial();
        break;
    case 'admin_create_assignment':
        (new AdminController())->createAssignment();
        break;
    case 'admin_update_assignment_deadline':
        (new AdminController())->updateAssignmentDeadline();
        break;
    case 'admin_delete_material':
        (new AdminController())->deleteMaterial();
        break;
    case 'admin_toggle_material_visibility':
        (new AdminController())->toggleMaterialVisibility();
        break;
    case 'admin_bulk_materials':
        (new AdminController())->bulkMaterials();
        break;
    case 'admin_module_materials_action':
        (new AdminController())->moduleMaterialsAction();
        break;
    case 'admin_global_materials_action':
        (new AdminController())->globalMaterialsAction();
        break;
    case 'admin_copy_batch_materials':
        (new AdminController())->copyBatchMaterials();
        break;
    case 'admin_delete_assignment':
        (new AdminController())->deleteAssignment();
        break;
    case 'admin_create_classroom':
        (new AdminController())->createClassroom();
        break;
    case 'admin_sync_curriculum_modules':
        (new AdminController())->syncAllCurriculumModules();
        break;
    case 'admin_delete_classroom':
        (new AdminController())->deleteClassroom();
        break;
    case 'admin_assignments':
        (new AdminController())->assignments();
        break;
    case 'admin_papers':
        (new AdminController())->papers();
        break;
    case 'admin_upload_paper':
        (new AdminController())->uploadPaper();
        break;
    case 'admin_update_paper':
        (new AdminController())->updatePaper();
        break;
    case 'admin_delete_paper':
        (new AdminController())->deletePaper();
        break;
    case 'admin_documents':
        (new AdminController())->documents();
        break;
    case 'admin_verify_document':
        (new AdminController())->verifyDocument();
        break;
    case 'admin_get_student_documents':
        (new AdminController())->getStudentDocumentsJson();
        break;
    case 'admin_projects':
        (new AdminController())->projects();
        break;
    case 'admin_review_project':
        (new AdminController())->reviewProject();
        break;
    case 'admin_save_project_track':
        (new AdminController())->saveProjectTrack();
        break;
    case 'admin_toggle_project_track':
        (new AdminController())->toggleProjectTrack();
        break;
    case 'admin_export_projects':
        (new AdminController())->exportProjectsCsv();
        break;
    case 'admin_logs':
        (new AdminController())->logs();
        break;
    case 'admin_email_settings':
        (new AdminController())->showEmailSettings();
        break;
    case 'admin_save_email_settings':
        (new AdminController())->saveEmailSettings();
        break;
    case 'admin_send_custom_email':
        (new AdminController())->sendCustomEmail();
        break;
    case 'admin_test_email':
        (new AdminController())->testEmail();
        break;
    case 'admin_resend_email':
        (new AdminController())->resendEmailLog();
        break;
    case 'admin_clear_email_logs':
        (new AdminController())->clearEmailLogs();
        break;

    // ---------------- TEACHER ROUTES ----------------
    case 'teacher_dashboard':
        (new TeacherController())->dashboard();
        break;
    case 'teacher_materials':
        (new TeacherController())->materials();
        break;
    case 'teacher_upload_material':
        (new TeacherController())->uploadMaterial();
        break;
    case 'teacher_delete_material':
        (new TeacherController())->deleteMaterial();
        break;
    case 'teacher_toggle_material_visibility':
        (new TeacherController())->toggleMaterialVisibility();
        break;
    case 'teacher_assignments':
        (new TeacherController())->assignments();
        break;
    case 'teacher_create_assignment':
        (new TeacherController())->createAssignment();
        break;
    case 'teacher_update_assignment_deadline':
        (new TeacherController())->updateAssignmentDeadline();
        break;
    case 'teacher_delete_assignment':
        (new TeacherController())->deleteAssignment();
        break;
    case 'teacher_submissions':
        (new TeacherController())->submissions();
        break;
    case 'teacher_grade_submission':
        (new TeacherController())->gradeSubmission();
        break;
    case 'teacher_timetable':
        (new TeacherController())->timetable();
        break;
    case 'teacher_attendance':
        (new TeacherController())->attendance();
        break;
    case 'teacher_attendance_save':
        (new TeacherController())->saveAttendance();
        break;
    case 'teacher_attendance_unlock':
        (new TeacherController())->unlockAttendance();
        break;
    case 'teacher_attendance_assign':
        (new TeacherController())->assignMonitor();
        break;
    case 'teacher_attendance_toggle':
        (new TeacherController())->toggleMonitor();
        break;
    case 'teacher_attendance_export':
        (new TeacherController())->exportAttendanceCsv();
        break;
    case 'teacher_declare_holiday':
        (new TeacherController())->declareHoliday();
        break;
    case 'teacher_remove_holiday':
        (new TeacherController())->removeHoliday();
        break;
    case 'teacher_documents':
        (new TeacherController())->documents();
        break;
    case 'teacher_verify_document':
        (new TeacherController())->verifyDocument();
        break;
    case 'teacher_projects':
        (new TeacherController())->projects();
        break;
    case 'teacher_review_project':
        (new TeacherController())->reviewProject();
        break;
    case 'teacher_export_projects':
        (new TeacherController())->exportProjectsCsv();
        break;

    // ---------------- STUDENT ROUTES ----------------
    case 'student_dashboard':
        (new StudentController())->dashboard();
        break;
    case 'student_materials':
        (new StudentController())->materials();
        break;
    case 'student_assignments':
        (new StudentController())->assignments();
        break;
    case 'student_submit_assignment':
        (new StudentController())->submitAssignment();
        break;
    case 'student_delete_submission':
        (new StudentController())->deleteSubmission();
        break;
    case 'student_timetable':
        (new StudentController())->timetable();
        break;
    case 'student_attendance':
        (new StudentController())->attendance();
        break;
    case 'student_batch_attendance':
        (new StudentController())->batchAttendance();
        break;
    case 'student_batch_attendance_save':
        (new StudentController())->saveBatchAttendance();
        break;
    case 'student_update_profile':
        (new StudentController())->updateProfile();
        break;
    case 'student_papers':
        (new StudentController())->pastPapers();
        break;
    case 'student_curriculum':
    case 'student_syllabus':
        (new StudentController())->curriculum();
        break;
    case 'student_documents':
        (new StudentController())->documents();
        break;
    case 'student_upload_document':
        (new StudentController())->uploadDocument();
        break;
    case 'student_projects':
        (new StudentController())->projects();
        break;
    case 'student_save_project':
        (new StudentController())->saveProject();
        break;
    // ---------------- STUDENT-ONLY HYBRID CHAT ROUTES ----------------
    case 'student_chat':
        (new ChatController())->page();
        break;
    case 'chat_init':
        (new ChatController())->init();
        break;
    case 'chat_heartbeat':
        (new ChatController())->heartbeat();
        break;
    case 'chat_messages':
        (new ChatController())->messages();
        break;
    case 'chat_send':
        (new ChatController())->send();
        break;
    case 'chat_delete':
        (new ChatController())->delete();
        break;
    case 'chat_react':
        (new ChatController())->react();
        break;
    case 'chat_peers':
        (new ChatController())->peers();
        break;
    case 'chat_start_dm':
        (new ChatController())->startDm();
        break;
    case 'chat_room_info':
        (new ChatController())->roomInfo();
        break;
    case 'chat_file_view':
        (new ChatController())->serveFile(true);
        break;
    case 'chat_file_download':
        (new ChatController())->serveFile(false);
        break;

    // ---------------- ONLINE MCQ & CBT QUIZ ROUTES ----------------
    case 'quiz_manage':
        (new QuizController())->manage();
        break;
    case 'quiz_save':
        (new QuizController())->saveQuiz();
        break;
    case 'quiz_builder':
        (new QuizController())->builder();
        break;
    case 'quiz_save_question':
        (new QuizController())->saveQuestion();
        break;
    case 'quiz_delete_question':
        (new QuizController())->deleteQuestion();
        break;
    case 'quiz_import_questions':
        (new QuizController())->importQuestions();
        break;
    case 'quiz_import_bank':
        (new QuizController())->importFromBank();
        break;
    case 'quiz_toggle_status':
        (new QuizController())->toggleStatus();
        break;
    case 'quiz_duplicate':
        (new QuizController())->duplicate();
        break;
    case 'quiz_delete':
        (new QuizController())->deleteQuiz();
        break;
    case 'quiz_responses':
        (new QuizController())->responses();
        break;
    case 'quiz_delete_attempt':
        (new QuizController())->deleteAttempt();
        break;
    case 'quiz_export_csv':
        (new QuizController())->exportCsv();
        break;
    case 'quiz_sample_csv':
        (new QuizController())->downloadSampleCsv();
        break;
    case 'student_quizzes':
        (new QuizController())->studentList();
        break;
    case 'quiz_start':
        (new QuizController())->start();
        break;
    case 'quiz_take':
        (new QuizController())->take();
        break;
    case 'quiz_save_answer':
        (new QuizController())->saveAnswer();
        break;
    case 'quiz_log_violation':
        (new QuizController())->logViolation();
        break;
    case 'quiz_submit':
        (new QuizController())->submit();
        break;
    case 'quiz_result':
        (new QuizController())->result();
        break;
    case 'quiz_image':
        (new QuizController())->serveImage();
        break;

    // ---------------- SECURE DOWNLOAD HANDLERS ----------------
    case 'download_material':
        Auth::requireLogin();
        $matId = (int)($_GET['id'] ?? 0);
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT file_path, original_filename, is_hidden FROM materials WHERE id = ?");
        $stmt->execute([$matId]);
        $row = $stmt->fetch();

        if (!$row || empty($row['file_path'])) {
            http_response_code(404);
            die("Study material file not found.");
        }

        if (Auth::role() === 'student' && !empty($row['is_hidden'])) {
            http_response_code(403);
            die("<div style='font-family:sans-serif;padding:30px;text-align:center;'><h3>Access Restricted</h3><p>This study material has been archived or hidden by the course instructor / administrator.</p><a href='index.php?page=student_materials'>Return to Classroom Hub</a></div>");
        }

        // Increment download counter
        $inc = $db->prepare("UPDATE materials SET download_count = download_count + 1 WHERE id = ?");
        $inc->execute([$matId]);

        $filePath = MATERIAL_UPLOAD_PATH . DIRECTORY_SEPARATOR . $row['file_path'];
        $fileName = $row['original_filename'] ?: basename($filePath);
        Uploader::streamDownload($filePath, $fileName);
        break;

    case 'view_material':
        Auth::requireLogin();
        $matId = (int)($_GET['id'] ?? 0);
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM materials WHERE id = ?");
        $stmt->execute([$matId]);
        $row = $stmt->fetch();

        if (!$row) {
            http_response_code(404);
            die("Study material not found.");
        }

        if (Auth::role() === 'student' && !empty($row['is_hidden'])) {
            http_response_code(403);
            die("<div style='font-family:sans-serif;padding:30px;text-align:center;'><h3>Access Restricted</h3><p>This study material has been archived or hidden by the course instructor / administrator.</p><a href='index.php?page=student_materials'>Return to Classroom Hub</a></div>");
        }

        if ($row['material_type'] === 'youtube' || $row['material_type'] === 'url') {
            header('Location: ' . $row['external_url']);
            exit;
        }

        if (empty($row['file_path'])) {
            http_response_code(404);
            die("File attachment not found.");
        }

        $filePath = MATERIAL_UPLOAD_PATH . DIRECTORY_SEPARATOR . $row['file_path'];
        $fileName = $row['original_filename'] ?: basename($filePath);
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if (empty($_GET['raw']) && (PreviewToken::isOfficeExt($ext) || PreviewToken::isTextExt($ext))) {
            PreviewToken::renderStandaloneViewer(
                $row['title'] ?? $fileName,
                'material',
                $matId,
                $filePath,
                $fileName,
                'index.php?page=download_material&id=' . $matId
            );
        }
        Uploader::streamInlineView($filePath, $fileName);
        break;

    case 'preview_meta':
        Auth::requireLogin();
        header('Content-Type: application/json; charset=UTF-8');
        $kind = trim($_GET['kind'] ?? 'material');
        $id   = (int)($_GET['id'] ?? 0);
        $db   = Database::getConnection();

        if (!in_array($kind, ['material', 'paper'], true) || $id <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Invalid preview request.']);
            exit;
        }

        if ($kind === 'material') {
            $stmt = $db->prepare("SELECT id, title, material_type, file_path, original_filename, is_hidden FROM materials WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row || (Auth::role() === 'student' && !empty($row['is_hidden'])) || empty($row['file_path'])) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Material not found.']);
                exit;
            }
            $downloadUrl = 'index.php?page=download_material&id=' . $id;
            $viewUrl     = 'index.php?page=view_material&id=' . $id;
        } else {
            $stmt = $db->prepare("SELECT id, title, file_path, original_filename FROM exam_papers WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row || empty($row['file_path'])) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Paper not found.']);
                exit;
            }
            $downloadUrl = 'index.php?page=download_paper&id=' . $id;
            $viewUrl     = 'index.php?page=view_paper&id=' . $id;
        }

        $filePath = MATERIAL_UPLOAD_PATH . DIRECTORY_SEPARATOR . $row['file_path'];
        $fileName = $row['original_filename'] ?: basename($filePath);
        $ext      = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $isPublic = PreviewToken::isPublicDomain();

        $payload = [
            'ok'               => true,
            'kind'             => $kind,
            'id'               => $id,
            'title'            => $row['title'] ?? $fileName,
            'filename'         => $fileName,
            'ext'              => $ext,
            'is_public_domain' => $isPublic,
            'view_url'         => $viewUrl,
            'download_url'     => $downloadUrl,
        ];

        if (PreviewToken::isOfficeExt($ext)) {
            $payload['mode'] = $isPublic ? 'office' : 'download';
            if ($isPublic) {
                $pubUrl = PreviewToken::makePublicFileUrl($kind, $id, 900);
                $payload['office_url'] = PreviewToken::getOfficeEmbedUrl($pubUrl);
                $payload['google_url'] = PreviewToken::getGoogleDocsEmbedUrl($pubUrl);
            }
        } elseif (PreviewToken::isTextExt($ext)) {
            $payload['mode'] = 'text';
            $payload['text_content'] = PreviewToken::readTextPreview($filePath);
        } elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            $payload['mode'] = 'image';
        } elseif ($ext === 'pdf') {
            $payload['mode'] = 'pdf';
        } else {
            $payload['mode'] = 'download';
        }

        echo json_encode($payload);
        exit;

    case 'public_preview_file':
        $kind = trim($_GET['kind'] ?? '');
        $id   = (int)($_GET['id'] ?? 0);
        $exp  = (int)($_GET['exp'] ?? 0);
        $sig  = trim($_GET['sig'] ?? '');

        if (!PreviewToken::verify($kind, $id, $exp, $sig)) {
            http_response_code(403);
            die("Invalid or expired preview token.");
        }

        $db = Database::getConnection();
        if ($kind === 'material') {
            $stmt = $db->prepare("SELECT file_path, original_filename, is_hidden FROM materials WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row || !empty($row['is_hidden']) || empty($row['file_path'])) {
                http_response_code(404);
                die("File not found.");
            }
            $filePath = MATERIAL_UPLOAD_PATH . DIRECTORY_SEPARATOR . $row['file_path'];
            $fileName = $row['original_filename'] ?: basename($filePath);
        } elseif ($kind === 'project_doc') {
            $stmt = $db->prepare("SELECT doc_filename, doc_original_name FROM student_projects WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row || empty($row['doc_filename'])) {
                http_response_code(404);
                die("File not found.");
            }
            $filePath = PROJECT_UPLOAD_PATH . DIRECTORY_SEPARATOR . basename($row['doc_filename']);
            $fileName = $row['doc_original_name'] ?: basename($filePath);
        } elseif ($kind === 'assignment_ref') {
            $stmt = $db->prepare("SELECT reference_file, title FROM assignments WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row || empty($row['reference_file'])) {
                http_response_code(404);
                die("File not found.");
            }
            $filePath = ASSIGNMENT_UPLOAD_PATH . DIRECTORY_SEPARATOR . basename($row['reference_file']);
            $fileName = basename($filePath);
        } elseif ($kind === 'submission') {
            $stmt = $db->prepare("SELECT file_path, original_filename FROM submissions WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row || empty($row['file_path'])) {
                http_response_code(404);
                die("File not found.");
            }
            $filePath = SUBMISSION_UPLOAD_PATH . DIRECTORY_SEPARATOR . basename($row['file_path']);
            $fileName = $row['original_filename'] ?: basename($filePath);
        } else {
            $stmt = $db->prepare("SELECT file_path, original_filename FROM exam_papers WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row || empty($row['file_path'])) {
                http_response_code(404);
                die("File not found.");
            }
            $filePath = MATERIAL_UPLOAD_PATH . DIRECTORY_SEPARATOR . $row['file_path'];
            $fileName = $row['original_filename'] ?: basename($filePath);
        }

        Uploader::streamInlineView($filePath, $fileName);
        break;

    case 'download_paper':
        Auth::requireLogin();
        $paperId = (int)($_GET['id'] ?? 0);
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT file_path, original_filename FROM exam_papers WHERE id = ?");
        $stmt->execute([$paperId]);
        $row = $stmt->fetch();

        if (!$row || empty($row['file_path'])) {
            http_response_code(404);
            die("Examination paper not found.");
        }

        $inc = $db->prepare("UPDATE exam_papers SET download_count = download_count + 1 WHERE id = ?");
        $inc->execute([$paperId]);

        $filePath = MATERIAL_UPLOAD_PATH . DIRECTORY_SEPARATOR . $row['file_path'];
        $fileName = $row['original_filename'] ?: basename($filePath);
        Uploader::streamDownload($filePath, $fileName);
        break;

    case 'view_paper':
        Auth::requireLogin();
        $paperId = (int)($_GET['id'] ?? 0);
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT title, file_path, original_filename FROM exam_papers WHERE id = ?");
        $stmt->execute([$paperId]);
        $row = $stmt->fetch();

        if (!$row || empty($row['file_path'])) {
            http_response_code(404);
            die("Examination paper not found.");
        }

        $filePath = MATERIAL_UPLOAD_PATH . DIRECTORY_SEPARATOR . $row['file_path'];
        $fileName = $row['original_filename'] ?: basename($filePath);
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if (empty($_GET['raw']) && (PreviewToken::isOfficeExt($ext) || PreviewToken::isTextExt($ext))) {
            PreviewToken::renderStandaloneViewer(
                $row['title'] ?? $fileName,
                'paper',
                $paperId,
                $filePath,
                $fileName,
                'index.php?page=download_paper&id=' . $paperId
            );
        }
        Uploader::streamInlineView($filePath, $fileName);
        break;

    case 'view_curriculum_guide':
        Auth::requireLogin();
        $guidePath = MATERIAL_UPLOAD_PATH . DIRECTORY_SEPARATOR . 'tvec_curriculum_guide_k72t001.pdf';
        if (!file_exists($guidePath)) {
            http_response_code(404);
            die("Curriculum guide book file not found.");
        }
        Uploader::streamInlineView($guidePath, 'TVEC_NVQ_L5_ICT_Curriculum_Guide_K72T001.pdf');
        break;

    case 'view_student_document':
        Auth::requireLogin();
        $docId = (int)($_GET['id'] ?? 0);
        require_once __DIR__ . '/app/Helpers/DocumentManager.php';
        $doc = DocumentManager::getDocumentById($docId);

        if (!$doc || empty($doc['file_path'])) {
            http_response_code(404);
            die("Verification document not found.");
        }

        $currentRole = Auth::role();
        $currentId   = Auth::id();
        $isOwner     = ($currentRole === 'student' && (int)$doc['student_id'] === $currentId);
        $isStaff     = in_array($currentRole, ['admin', 'teacher'], true);

        if (!$isOwner && !$isStaff) {
            http_response_code(403);
            die("Unauthorized access to this student verification document.");
        }

        $filePath = $doc['file_path'];
        $fileName = $doc['original_filename'] ?: basename($filePath);
        Uploader::streamInlineView($filePath, $fileName);
        break;

    case 'download_assignment_file':
    case 'view_assignment_file':
        Auth::requireLogin();
        $asgId = (int)($_GET['id'] ?? 0);
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, title, class_id, reference_file FROM assignments WHERE id = ? LIMIT 1");
        $stmt->execute([$asgId]);
        $asg = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$asg || empty($asg['reference_file'])) {
            http_response_code(404);
            die("Assignment brief file not found.");
        }

        $currentRole = Auth::role();
        $currentId   = (int)Auth::id();
        $allowed = in_array($currentRole, ['master', 'admin', 'teacher'], true);
        if (!$allowed && $currentRole === 'student') {
            $enr = $db->prepare("SELECT class_id FROM student_profiles WHERE user_id = ? LIMIT 1");
            $enr->execute([$currentId]);
            $stuClassId = (int)($enr->fetchColumn() ?: 0);
            $allowed = ($stuClassId > 0 && $stuClassId === (int)$asg['class_id']);
        }
        if (!$allowed) {
            http_response_code(403);
            die("Unauthorized access to this assignment brief.");
        }

        $filePath = ASSIGNMENT_UPLOAD_PATH . DIRECTORY_SEPARATOR . basename($asg['reference_file']);
        $fileName = basename($filePath);
        if ($page === 'download_assignment_file') {
            Uploader::streamDownload($filePath, $fileName);
        } else {
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            if (empty($_GET['raw']) && (PreviewToken::isOfficeExt($ext) || PreviewToken::isTextExt($ext))) {
                PreviewToken::renderStandaloneViewer(
                    $asg['title'] . ' — Assignment Brief',
                    'assignment_ref',
                    $asgId,
                    $filePath,
                    $fileName,
                    'index.php?page=download_assignment_file&id=' . $asgId
                );
            }
            Uploader::streamInlineView($filePath, $fileName);
        }
        break;

    case 'download_submission':
    case 'view_submission':
        Auth::requireLogin();
        $subId = (int)($_GET['id'] ?? 0);
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT sub.*, a.teacher_id, a.title AS assignment_title
            FROM submissions sub
            JOIN assignments a ON sub.assignment_id = a.id
            WHERE sub.id = ?
        ");
        $stmt->execute([$subId]);
        $sub = $stmt->fetch();

        if (!$sub || empty($sub['file_path'])) {
            http_response_code(404);
            die("Submitted coursework file not found.");
        }

        // Permission check: Master, Admin, Assigned Teacher, or Submitting Student
        $currentRole = Auth::role();
        $currentId   = (int)Auth::id();
        $isOwnerStudent = ($currentRole === 'student' && (int)$sub['student_id'] === $currentId);
        $isTeacherAssigned = ($currentRole === 'teacher' && (int)$sub['teacher_id'] === $currentId);
        $isAdmin = in_array($currentRole, ['master', 'admin'], true);

        if (!$isAdmin && !$isTeacherAssigned && !$isOwnerStudent) {
            http_response_code(403);
            die("Unauthorized access to this student submission.");
        }

        $filePath = SUBMISSION_UPLOAD_PATH . DIRECTORY_SEPARATOR . basename($sub['file_path']);
        $fileName = $sub['original_filename'] ?: basename($filePath);
        if ($page === 'download_submission') {
            Uploader::streamDownload($filePath, $fileName);
        } else {
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            if (empty($_GET['raw']) && (PreviewToken::isOfficeExt($ext) || PreviewToken::isTextExt($ext))) {
                PreviewToken::renderStandaloneViewer(
                    ($sub['assignment_title'] ?? 'Assignment') . ' — ' . $fileName,
                    'submission',
                    $subId,
                    $filePath,
                    $fileName,
                    'index.php?page=download_submission&id=' . $subId
                );
            }
            Uploader::streamInlineView($filePath, $fileName);
        }
        break;

    case 'download_project_file':
        Auth::requireLogin();
        require_once __DIR__ . '/app/Helpers/ProjectManager.php';
        $projectId = (int)($_GET['id'] ?? 0);
        $fileType  = trim((string)($_GET['type'] ?? 'zip')); // 'zip' or 'doc'
        $proj = ProjectManager::getProjectById($projectId);

        if (!$proj || !in_array($fileType, ['zip', 'doc'], true)) {
            http_response_code(404);
            die("Project file not found.");
        }

        $currentRole = Auth::role();
        $currentId   = Auth::id();
        $isOwner     = ($currentRole === 'student' && (int)$proj['student_id'] === $currentId);
        $isStaff     = in_array($currentRole, ['admin', 'teacher'], true);
        if (!$isOwner && !$isStaff) {
            http_response_code(403);
            die("Unauthorized access to this student project file.");
        }

        $storedName = ($fileType === 'zip') ? $proj['zip_filename'] : $proj['doc_filename'];
        $origName   = ($fileType === 'zip') ? $proj['zip_original_name'] : $proj['doc_original_name'];
        if (empty($storedName)) {
            http_response_code(404);
            die("Requested project file has not been uploaded.");
        }

        $filePath = PROJECT_UPLOAD_PATH . DIRECTORY_SEPARATOR . basename($storedName);
        $downloadName = $origName ?: basename($filePath);
        Uploader::streamDownload($filePath, $downloadName);
        break;

    case 'view_project_doc':
        Auth::requireLogin();
        require_once __DIR__ . '/app/Helpers/ProjectManager.php';
        $projectId = (int)($_GET['id'] ?? 0);
        $proj = ProjectManager::getProjectById($projectId);

        if (!$proj || empty($proj['doc_filename'])) {
            http_response_code(404);
            die("Project documentation file not found.");
        }

        $currentRole = Auth::role();
        $currentId   = Auth::id();
        $isOwner     = ($currentRole === 'student' && (int)$proj['student_id'] === $currentId);
        $isStaff     = in_array($currentRole, ['admin', 'teacher'], true);
        if (!$isOwner && !$isStaff) {
            http_response_code(403);
            die("Unauthorized access to this project document.");
        }

        $filePath = PROJECT_UPLOAD_PATH . DIRECTORY_SEPARATOR . basename($proj['doc_filename']);
        $fileName = $proj['doc_original_name'] ?: basename($filePath);
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if (empty($_GET['raw']) && (PreviewToken::isOfficeExt($ext) || PreviewToken::isTextExt($ext))) {
            PreviewToken::renderStandaloneViewer(
                ($proj['project_title'] ?: $proj['track_title']) . ' - ' . $proj['student_name'],
                'project_doc',
                $projectId,
                $filePath,
                $fileName,
                'index.php?page=download_project_file&id=' . $projectId . '&type=doc'
            );
        }
        Uploader::streamInlineView($filePath, $fileName);
        break;

    default:
        http_response_code(404);
        echo "<div style='font-family:sans-serif;padding:30px;text-align:center;'>
                <h2>404 - Page Not Found</h2>
                <p>The requested page <code>" . htmlspecialchars($page) . "</code> does not exist.</p>
                <a href='index.php'>Return to Home</a>
              </div>";
        break;
}
