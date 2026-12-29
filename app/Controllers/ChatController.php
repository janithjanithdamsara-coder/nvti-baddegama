<?php
/**
 * Student-Only Chat & Study Lounge Controller
 * Handles Full-Screen Student Chat view, Inline Floating Widget JSON APIs, and Secure File Streaming.
 * Strictly restricted to authenticated students (role === 'student').
 * NVTI Baddegama National Diploma Portal
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../Helpers/Auth.php';
require_once __DIR__ . '/../Helpers/Csrf.php';
require_once __DIR__ . '/../Helpers/Flash.php';
require_once __DIR__ . '/../Helpers/Uploader.php';
require_once __DIR__ . '/../Helpers/ChatManager.php';

class ChatController {

    private function requireStudentPage(): int {
        Auth::requireRole('student');
        if (!ChatManager::isChatEnabled()) {
            Flash::warning("Student Chat & Study Lounge is currently disabled by the Master Controller.");
            header("Location: index.php?page=student_dashboard");
            exit;
        }
        return (int)Auth::id();
    }

    private function requireStudentApi(bool $releaseSession = false): int {
        if (!Auth::check() || Auth::role() !== 'student') {
            $this->json(['ok' => false, 'error' => 'Student access only.'], 403);
        }
        if (!ChatManager::isChatEnabled()) {
            $this->json(['ok' => false, 'error' => 'Student Chat is currently disabled by the Master Controller.'], 403);
        }
        $studentId = (int)Auth::id();
        if ($releaseSession && session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        return $studentId;
    }

    private function verifyJsonCsrf(): void {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!Csrf::verify((string)$token)) {
            $this->json(['ok' => false, 'error' => 'Security token expired. Please refresh the page.'], 403);
        }
    }

    private function json(array $data, int $status = 200): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Full-Screen Student Chat & Study Lounge Page
     */
    public function page(): void {
        $studentId = $this->requireStudentPage();
        ChatManager::ensureSchema();
        ChatManager::touchPresence($studentId);
        ChatManager::syncStudentRooms($studentId);

        $initialRoomId = (int)($_GET['room'] ?? 0);
        $pageTitle = 'Student Chat & Study Lounge';
        require_once __DIR__ . '/../Views/student/chat.php';
    }

    /**
     * GET: Initial rooms list + current student info + unread totals
     */
    public function init(): void {
        $studentId = $this->requireStudentApi(true);
        $rooms = ChatManager::syncStudentRooms($studentId);
        ChatManager::touchPresence($studentId);

        $totalUnread = 0;
        foreach ($rooms as $r) {
            $totalUnread += (int)$r['unread_count'];
        }

        $this->json([
            'ok'           => true,
            'me'           => [
                'id'    => $studentId,
                'name'  => Auth::name(),
                'image' => Auth::user()['image'] ?? null,
            ],
            'rooms'           => $rooms,
            'total_unread'    => $totalUnread,
            'reactions'       => ChatManager::ALLOWED_REACTIONS,
            'code_langs'      => ChatManager::ALLOWED_CODE_LANGS,
            'uploads_enabled' => ChatManager::areUploadsEnabled(),
            'dm_enabled'      => ChatManager::areDmsEnabled(),
            'mute'            => ChatManager::getActiveMute($studentId),
        ]);
    }

    /**
     * GET: Lightweight presence + unread heartbeat
     */
    public function heartbeat(): void {
        $studentId = $this->requireStudentApi(true);
        ChatManager::touchPresence($studentId);
        $roomUnreads = ChatManager::getRoomUnreadCounts($studentId);
        $totalUnread = array_sum($roomUnreads);

        $this->json([
            'ok'           => true,
            'total_unread' => (int)$totalUnread,
            'room_unreads' => $roomUnreads,
        ]);
    }

    /**
     * GET: Fetch messages for a room (supports incremental after_id and history before_id)
     */
    public function messages(): void {
        $studentId = $this->requireStudentApi(true);
        $roomId = (int)($_GET['room_id'] ?? 0);
        $afterId = (int)($_GET['after_id'] ?? 0);
        $beforeId = (int)($_GET['before_id'] ?? 0);
        $limit = (int)($_GET['limit'] ?? 50);
        $markRead = ((string)($_GET['mark_read'] ?? '1') !== '0');

        if ($roomId <= 0 || !ChatManager::isMember($roomId, $studentId)) {
            $this->json(['ok' => false, 'error' => 'Room not found or access denied.'], 403);
        }

        ChatManager::touchPresence($studentId);
        $result = ChatManager::getMessages($roomId, $studentId, $afterId, $beforeId, $limit, $markRead);
        $totalUnread = ChatManager::getTotalUnreadCount($studentId);

        $this->json([
            'ok'           => true,
            'messages'     => $result['messages'],
            'has_more'     => $result['has_more'],
            'total_unread' => $totalUnread,
        ]);
    }

    /**
     * POST: Send text, code snippet, image, or document message
     */
    public function send(): void {
        $studentId = $this->requireStudentApi(false);
        $this->verifyJsonCsrf();

        $roomId = (int)($_POST['room_id'] ?? 0);
        if ($roomId <= 0) {
            $this->json(['ok' => false, 'error' => 'Please select a chat room.'], 400);
        }

        $file = isset($_FILES['attachment']) ? $_FILES['attachment'] : null;
        $res = ChatManager::sendMessage($roomId, $studentId, $_POST, $file);
        if (!$res['ok']) {
            $this->json($res, 400);
        }

        $this->json($res);
    }

    /**
     * POST: Delete own message
     */
    public function delete(): void {
        $studentId = $this->requireStudentApi(false);
        $this->verifyJsonCsrf();

        $messageId = (int)($_POST['message_id'] ?? 0);
        if ($messageId <= 0) {
            $this->json(['ok' => false, 'error' => 'Invalid message ID.'], 400);
        }

        $res = ChatManager::deleteMessage($messageId, $studentId);
        if (!$res['ok']) {
            $this->json($res, 403);
        }

        $this->json($res);
    }

    /**
     * POST: Toggle emoji reaction
     */
    public function react(): void {
        $studentId = $this->requireStudentApi(false);
        $this->verifyJsonCsrf();

        $messageId = (int)($_POST['message_id'] ?? 0);
        $emoji = trim((string)($_POST['emoji'] ?? ''));
        if ($messageId <= 0 || $emoji === '') {
            $this->json(['ok' => false, 'error' => 'Invalid reaction request.'], 400);
        }

        $res = ChatManager::toggleReaction($messageId, $studentId, $emoji);
        if (!$res['ok']) {
            $this->json($res, 400);
        }

        $this->json($res);
    }

    /**
     * GET: Search active fellow students for starting a DM
     */
    public function peers(): void {
        $studentId = $this->requireStudentApi(true);
        $query = trim((string)($_GET['q'] ?? ''));
        $peers = ChatManager::getClassmates($studentId, $query);

        $this->json([
            'ok'    => true,
            'peers' => $peers,
        ]);
    }

    /**
     * POST: Start or open a 1-on-1 private chat with another student
     */
    public function startDm(): void {
        $studentId = $this->requireStudentApi(false);
        $this->verifyJsonCsrf();

        $peerId = (int)($_POST['peer_id'] ?? 0);
        $res = ChatManager::startDirectChat($studentId, $peerId);
        if (!$res['ok']) {
            $this->json($res, 400);
        }

        $this->json($res);
    }

    /**
     * GET: Fetch room member list & shared media/documents
     */
    public function roomInfo(): void {
        $studentId = $this->requireStudentApi(true);
        $roomId = (int)($_GET['room_id'] ?? 0);
        $res = ChatManager::getRoomDetails($roomId, $studentId);
        if (!$res['ok']) {
            $this->json($res, 403);
        }

        $this->json($res);
    }

    /**
     * Stream an uploaded chat image/document securely to authorized room members only
     */
    public function serveFile(bool $inline = false): void {
        $studentId = $this->requireStudentPage();
        $messageId = (int)($_GET['id'] ?? 0);

        $msg = ChatManager::getMessageForFileAccess($messageId, $studentId);
        if (!$msg || empty($msg['file_path'])) {
            http_response_code(404);
            die('Chat attachment not found or access denied.');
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
}
