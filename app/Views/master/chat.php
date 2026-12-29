<?php
/**
 * Master Control Center — Student Chat Control & Moderation
 * Strictly accessible ONLY to Master System Controller (role === 'master').
 * Admin & Teacher portals have zero visibility or control over Student Chat.
 * NVTI Baddegama National Diploma Portal
 */

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$chatOn    = ($settings['allow_student_chat'] ?? '1') === '1';
$uploadsOn = ($settings['allow_chat_uploads'] ?? '1') === '1';
$dmOn      = ($settings['allow_chat_dm'] ?? '1') === '1';

$typeBadge = static function (string $roomType): string {
    return match ($roomType) {
        'batch'   => '<span class="badge rounded-pill text-white" style="background:#7A1418;">Batch</span>',
        'subject' => '<span class="badge rounded-pill bg-primary">Subject</span>',
        'direct'  => '<span class="badge rounded-pill bg-secondary">DM</span>',
        default   => '<span class="badge rounded-pill bg-light text-dark">Room</span>',
    };
};
?>

<div class="app-wrapper">
  <?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <main class="main-content">
    <div class="container-fluid">
      <?= Flash::render() ?>

      <!-- Hero Banner -->
      <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden text-white" style="background: linear-gradient(135deg, #1e1b4b 0%, #7A1418 100%);">
        <div class="card-body p-4">
          <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
            <div>
              <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                <span class="badge bg-warning text-dark fw-bold rounded-pill px-3 py-1">
                  <i class="bi bi-shield-lock-fill me-1"></i> MASTER ONLY
                </span>
                <?php if ($chatOn): ?>
                  <span class="badge bg-success text-white fw-bold rounded-pill px-3 py-1">
                    <i class="bi bi-broadcast me-1"></i> CHAT ACTIVE
                  </span>
                <?php else: ?>
                  <span class="badge bg-danger text-white fw-bold rounded-pill px-3 py-1">
                    <i class="bi bi-slash-circle me-1"></i> CHAT DISABLED
                  </span>
                <?php endif; ?>
              </div>
              <h3 class="fw-bold mb-1"><i class="bi bi-chat-dots-fill me-2"></i>Student Chat Control Center</h3>
              <p class="mb-0 text-white-50 small">
                Manage Student Chat switches, inspect rooms &amp; messages, remove unwanted content/files, mute/unmute students, and monitor chat storage.
              </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
              <a href="index.php?page=master_storage" class="btn btn-light btn-sm rounded-pill px-3 fw-bold">
                <i class="bi bi-hdd-stack me-1 text-primary"></i> Storage &amp; Backups
              </a>
              <a href="index.php?page=master_settings" class="btn btn-outline-light btn-sm rounded-pill px-3 fw-semibold">
                <i class="bi bi-gear me-1"></i> System Settings
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- KPI Summary Cards -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="text-muted small fw-semibold mb-1"><i class="bi bi-chat-left-text text-primary me-1"></i> Total Messages</div>
            <div class="h3 fw-bold text-dark mb-0"><?= number_format((int)$stats['total_messages']) ?></div>
            <small class="text-muted">+<?= number_format((int)$stats['messages_24h']) ?> in 24h &bull; <?= number_format((int)$stats['deleted_messages']) ?> deleted</small>
          </div>
        </div>
        <div class="col-6 col-xl-3">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="text-muted small fw-semibold mb-1"><i class="bi bi-collection text-danger me-1"></i> Chat Rooms</div>
            <div class="h3 fw-bold text-dark mb-0"><?= number_format((int)$stats['total_rooms']) ?></div>
            <small class="text-muted"><?= (int)$stats['group_rooms'] ?> Groups &bull; <?= (int)$stats['direct_rooms'] ?> Private DMs</small>
          </div>
        </div>
        <div class="col-6 col-xl-3">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="text-muted small fw-semibold mb-1"><i class="bi bi-people text-success me-1"></i> Live &amp; Muted</div>
            <div class="h3 fw-bold text-success mb-0"><?= number_format((int)$stats['online_students']) ?> <span class="fs-6 fw-semibold text-muted">Online</span></div>
            <small class="text-muted"><?= (int)$stats['muted_students'] ?> currently muted</small>
          </div>
        </div>
        <div class="col-6 col-xl-3">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="text-muted small fw-semibold mb-1"><i class="bi bi-paperclip text-warning me-1"></i> Chat Storage Used</div>
            <div class="h3 fw-bold text-dark mb-0"><?= e(MasterManager::formatBytes((int)$stats['files_bytes'])) ?></div>
            <small class="text-muted"><?= number_format((int)$stats['files_count']) ?> shared files/images</small>
          </div>
        </div>
      </div>

      <!-- Policy Switches Card -->
      <div class="card border-0 shadow-sm rounded-4 bg-white mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4">
          <h6 class="fw-bold text-dark mb-0"><i class="bi bi-toggles2 text-danger me-2"></i>Chat Policy Switches</h6>
        </div>
        <div class="card-body p-4">
          <form action="index.php?page=master_chat_save_switches" method="POST">
            <?= Csrf::field() ?>
            <input type="hidden" name="redirect_room" value="<?= (int)$selectedRoomId ?>">
            <input type="hidden" name="redirect_type" value="<?= e($typeFilter) ?>">

            <div class="row g-3 align-items-center">
              <div class="col-12 col-md-4">
                <div class="form-check form-switch p-3 rounded-3 border bg-light h-100">
                  <input class="form-check-input ms-0 me-2" type="checkbox" name="allow_student_chat" id="swAllowChat" value="1" <?= $chatOn ? 'checked' : '' ?>>
                  <label class="form-check-label fw-bold text-dark" for="swAllowChat">Enable Student Chat</label>
                  <div class="small text-muted mt-1">Turn Study Lounge &amp; inline chat widget ON/OFF for all students.</div>
                </div>
              </div>
              <div class="col-12 col-md-4">
                <div class="form-check form-switch p-3 rounded-3 border bg-light h-100">
                  <input class="form-check-input ms-0 me-2" type="checkbox" name="allow_chat_uploads" id="swAllowUploads" value="1" <?= $uploadsOn ? 'checked' : '' ?>>
                  <label class="form-check-label fw-bold text-dark" for="swAllowUploads">Allow Image &amp; File Sharing</label>
                  <div class="small text-muted mt-1">Disable to allow text and code snippet messages only.</div>
                </div>
              </div>
              <div class="col-12 col-md-4">
                <div class="form-check form-switch p-3 rounded-3 border bg-light h-100">
                  <input class="form-check-input ms-0 me-2" type="checkbox" name="allow_chat_dm" id="swAllowDm" value="1" <?= $dmOn ? 'checked' : '' ?>>
                  <label class="form-check-label fw-bold text-dark" for="swAllowDm">Allow Private 1-on-1 DMs</label>
                  <div class="small text-muted mt-1">Disable to restrict chat to Batch &amp; Subject rooms only.</div>
                </div>
              </div>
            </div>

            <div class="mt-3 text-end">
              <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold" style="background:#7A1418;border-color:#7A1418;">
                <i class="bi bi-check2-circle me-1"></i> Save Chat Policy
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- 2-Column Room Explorer & Message Moderation Workspace -->
      <div class="row g-4 mb-4">
        <!-- LEFT: All Rooms -->
        <div class="col-12 col-lg-4">
          <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
            <div class="card-header bg-white border-bottom py-3 px-3">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold text-dark mb-0"><i class="bi bi-door-open text-primary me-1"></i> All Chat Rooms</h6>
                <span class="badge bg-light text-dark border"><?= count($rooms) ?></span>
              </div>

              <!-- Filter Pills -->
              <div class="d-flex flex-wrap gap-1 mb-2">
                <?php foreach (['all' => 'All', 'batch' => 'Batch', 'subject' => 'Subject', 'direct' => 'Direct'] as $tf => $tl):
                  $qUrl = 'index.php?page=master_chat&type=' . urlencode($tf) . ($roomSearch !== '' ? '&room_search=' . urlencode($roomSearch) : '');
                ?>
                  <a href="<?= e($qUrl) ?>" class="btn btn-sm rounded-pill px-2.5 py-0.5 <?= $typeFilter === $tf ? 'btn-dark fw-bold' : 'btn-outline-secondary' ?>" style="font-size:0.75rem;">
                    <?= e($tl) ?>
                  </a>
                <?php endforeach; ?>
              </div>

              <!-- Room Search -->
              <form method="GET" action="index.php" class="input-group input-group-sm">
                <input type="hidden" name="page" value="master_chat">
                <input type="hidden" name="type" value="<?= e($typeFilter) ?>">
                <input type="text" class="form-control" name="room_search" value="<?= e($roomSearch) ?>" placeholder="Search room or student...">
                <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
              </form>
            </div>

            <div class="list-group list-group-flush" style="max-height:540px;overflow-y:auto;">
              <?php if (empty($rooms)): ?>
                <div class="text-center text-muted small py-5 px-3">
                  <i class="bi bi-chat-square-dots fs-2 opacity-50 d-block mb-2"></i>
                  No chat rooms found.
                </div>
              <?php else: ?>
                <?php foreach ($rooms as $r):
                  $isActive = ((int)$r['id'] === (int)$selectedRoomId);
                  $roomUrl = 'index.php?page=master_chat&room=' . (int)$r['id'] . '&type=' . urlencode($typeFilter) . ($roomSearch !== '' ? '&room_search=' . urlencode($roomSearch) : '');
                ?>
                  <a href="<?= e($roomUrl) ?>" class="list-group-item list-group-item-action px-3 py-2.5 <?= $isActive ? 'bg-danger-subtle border-start border-4 border-danger' : '' ?>">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                      <div class="min-w-0 flex-grow-1">
                        <div class="d-flex align-items-center gap-1 mb-1">
                          <?= $typeBadge($r['room_type']) ?>
                          <span class="fw-bold small text-dark text-truncate"><?= e($r['display_name']) ?></span>
                        </div>
                        <div class="small text-muted text-truncate"><?= e($r['last_preview']) ?></div>
                        <div class="text-muted mt-1" style="font-size:0.7rem;">
                          <i class="bi bi-people me-1"></i><?= (int)$r['member_count'] ?>
                          &bull; <i class="bi bi-chat-dots ms-1 me-1"></i><?= (int)$r['message_count'] ?>
                          <?php if ((int)$r['file_count'] > 0): ?>
                            &bull; <i class="bi bi-paperclip ms-1 me-1"></i><?= (int)$r['file_count'] ?>
                          <?php endif; ?>
                        </div>
                      </div>
                      <?php if (!empty($r['last_time_label'])): ?>
                        <small class="text-muted flex-shrink-0" style="font-size:0.68rem;"><?= e($r['last_time_label']) ?></small>
                      <?php endif; ?>
                    </div>
                  </a>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- RIGHT: Message Inspector & Moderation -->
        <div class="col-12 col-lg-8">
          <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
            <?php if (!$roomDetail): ?>
              <div class="card-body d-flex flex-column align-items-center justify-content-center text-muted py-5">
                <i class="bi bi-shield-check fs-1 opacity-25 mb-2"></i>
                <h6 class="fw-bold text-dark">Select a Chat Room to Inspect</h6>
                <p class="small mb-0">Choose any batch lounge, subject room, or private DM on the left to review and moderate messages.</p>
              </div>
            <?php else:
              $selRoom = $roomDetail['room'];
              $selMsgs = $roomDetail['messages'];
            ?>
              <div class="card-header bg-white border-bottom py-3 px-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
                  <div class="min-w-0">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                      <?= $typeBadge((string)$selRoom['room_type']) ?>
                      <h6 class="fw-bold text-dark mb-0 text-truncate"><?= e($selRoom['display_name']) ?></h6>
                    </div>
                    <small class="text-muted">
                      <?= (int)$selRoom['member_count'] ?> member(s) &bull; <?= (int)$selRoom['message_count'] ?> active message(s) (newest first)
                    </small>
                  </div>

                  <div class="d-flex flex-wrap align-items-center gap-2">
                    <form method="GET" action="index.php" class="input-group input-group-sm" style="width:210px;">
                      <input type="hidden" name="page" value="master_chat">
                      <input type="hidden" name="room" value="<?= (int)$selRoom['id'] ?>">
                      <input type="hidden" name="type" value="<?= e($typeFilter) ?>">
                      <input type="text" class="form-control" name="msg_search" value="<?= e($msgSearch) ?>" placeholder="Filter messages...">
                      <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
                    </form>

                    <form action="index.php?page=master_chat_clear_room" method="POST" class="m-0" onsubmit="return confirm('Clear ALL messages and delete ALL attached files in this room? This cannot be undone.');">
                      <?= Csrf::field() ?>
                      <input type="hidden" name="room_id" value="<?= (int)$selRoom['id'] ?>">
                      <input type="hidden" name="redirect_room" value="<?= (int)$selRoom['id'] ?>">
                      <input type="hidden" name="redirect_type" value="<?= e($typeFilter) ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold">
                        <i class="bi bi-trash3 me-1"></i> Clear Room
                      </button>
                    </form>
                  </div>
                </div>
              </div>

              <div class="card-body p-3" style="max-height:540px;overflow-y:auto;">
                <?php if (empty($selMsgs)): ?>
                  <div class="text-center text-muted small py-5">
                    <i class="bi bi-inbox fs-2 opacity-50 d-block mb-2"></i>
                    No messages found in this room<?= $msgSearch !== '' ? ' matching your search' : '' ?>.
                  </div>
                <?php else: ?>
                  <div class="d-flex flex-column gap-2">
                    <?php foreach ($selMsgs as $m):
                      $isDeleted = ((int)($m['is_deleted'] ?? 0) === 1);
                      $senderMuted = ((int)($m['sender_is_muted'] ?? 0) === 1);
                      $msgType = (string)$m['message_type'];
                    ?>
                      <div class="p-3 rounded-3 border <?= $isDeleted ? 'bg-light border-dashed text-muted' : 'bg-white' ?>">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                          <div class="min-w-0">
                            <span class="fw-bold small text-dark"><?= e($m['sender_name']) ?></span>
                            <?php if (!empty($m['sender_code'])): ?>
                              <span class="badge bg-light text-secondary border ms-1" style="font-size:0.68rem;"><?= e($m['sender_code']) ?></span>
                            <?php endif; ?>
                            <?php if ($senderMuted): ?>
                              <span class="badge bg-warning text-dark ms-1" style="font-size:0.68rem;"><i class="bi bi-mic-mute-fill"></i> Muted</span>
                            <?php endif; ?>
                            <div class="text-muted" style="font-size:0.72rem;">
                              #<?= (int)$m['id'] ?> &bull; <?= e(date('M j, Y g:i A', strtotime((string)$m['created_at']))) ?> &bull; <?= strtoupper(e($msgType)) ?>
                            </div>
                          </div>

                          <?php if (!$isDeleted): ?>
                            <div class="d-flex gap-1 flex-shrink-0">
                              <button type="button"
                                      class="btn btn-sm btn-outline-warning rounded-pill px-2.5 py-0.5 js-quick-mute"
                                      data-student-id="<?= (int)$m['sender_id'] ?>"
                                      data-student-name="<?= e($m['sender_name']) ?>"
                                      title="Mute this student">
                                <i class="bi bi-mic-mute"></i> Mute
                              </button>
                              <form action="index.php?page=master_chat_delete_message" method="POST" class="m-0" onsubmit="return confirm('Delete this message and remove any attached file?');">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="message_id" value="<?= (int)$m['id'] ?>">
                                <input type="hidden" name="redirect_room" value="<?= (int)$selRoom['id'] ?>">
                                <input type="hidden" name="redirect_type" value="<?= e($typeFilter) ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-0.5" title="Delete message">
                                  <i class="bi bi-trash3"></i>
                                </button>
                              </form>
                            </div>
                          <?php endif; ?>
                        </div>

                        <?php if ($isDeleted): ?>
                          <div class="small fst-italic"><i class="bi bi-slash-circle me-1"></i>Message deleted</div>
                        <?php else: ?>
                          <?php if ($msgType === 'code'): ?>
                            <pre class="bg-dark text-light p-2 rounded-2 small mb-0 mt-1" style="max-height:180px;overflow:auto;"><code><?= e((string)($m['body'] ?? '')) ?></code></pre>
                          <?php elseif ($msgType === 'image' && !empty($m['file_path'])): ?>
                            <div class="mt-2">
                              <a href="index.php?page=master_chat_file_view&amp;id=<?= (int)$m['id'] ?>" target="_blank" rel="noopener">
                                <img src="index.php?page=master_chat_file_view&amp;id=<?= (int)$m['id'] ?>" alt="<?= e((string)($m['original_filename'] ?? 'image')) ?>" class="img-thumbnail rounded-3" style="max-width:220px;max-height:160px;object-fit:cover;">
                              </a>
                              <div class="mt-1 small">
                                <a href="index.php?page=master_chat_file_download&amp;id=<?= (int)$m['id'] ?>" class="text-decoration-none">
                                  <i class="bi bi-download me-1"></i><?= e((string)($m['original_filename'] ?? 'image')) ?>
                                </a>
                                <span class="text-muted ms-1">(<?= e(MasterManager::formatBytes((int)$m['file_size_bytes'])) ?>)</span>
                              </div>
                            </div>
                            <?php if (!empty($m['body'])): ?>
                              <div class="small mt-1"><?= nl2br(e((string)$m['body'])) ?></div>
                            <?php endif; ?>
                          <?php elseif ($msgType === 'file' && !empty($m['file_path'])): ?>
                            <div class="mt-1 d-inline-flex align-items-center gap-2 p-2 rounded-2 bg-light border small">
                              <i class="bi bi-file-earmark-arrow-down text-primary fs-5"></i>
                              <div>
                                <div class="fw-semibold"><?= e((string)($m['original_filename'] ?? 'attachment')) ?></div>
                                <div class="text-muted" style="font-size:0.7rem;"><?= e(MasterManager::formatBytes((int)$m['file_size_bytes'])) ?></div>
                              </div>
                              <a href="index.php?page=master_chat_file_download&amp;id=<?= (int)$m['id'] ?>" class="btn btn-sm btn-outline-primary py-0 px-2 ms-2">Download</a>
                            </div>
                            <?php if (!empty($m['body'])): ?>
                              <div class="small mt-1"><?= nl2br(e((string)$m['body'])) ?></div>
                            <?php endif; ?>
                          <?php else: ?>
                            <div class="small mt-1" style="white-space:pre-wrap;word-break:break-word;"><?= e((string)($m['body'] ?? '')) ?></div>
                          <?php endif; ?>
                        <?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Muted Students Management Card -->
      <div class="card border-0 shadow-sm rounded-4 bg-white" id="mutedStudentsCard">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
          <h6 class="fw-bold text-dark mb-0"><i class="bi bi-mic-mute-fill text-warning me-2"></i>Muted Students Management</h6>
          <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle"><?= count($mutedList) ?> Active Mute(s)</span>
        </div>
        <div class="card-body p-4">
          <!-- Mute Student Form -->
          <form action="index.php?page=master_chat_mute_student" method="POST" class="row g-2 align-items-end mb-4 p-3 rounded-3 bg-light border">
            <?= Csrf::field() ?>
            <input type="hidden" name="redirect_room" value="<?= (int)$selectedRoomId ?>">
            <input type="hidden" name="redirect_type" value="<?= e($typeFilter) ?>">

            <div class="col-12 col-md-4">
              <label class="form-label small fw-bold mb-1">Student</label>
              <select name="student_id" id="muteStudentSelect" class="form-select form-select-sm" required>
                <option value="">-- Select Student --</option>
                <?php foreach ($activeStudents as $st): ?>
                  <option value="<?= (int)$st['id'] ?>">
                    <?= e($st['name']) ?><?= !empty($st['student_code']) ? ' (' . e($st['student_code']) . ')' : '' ?><?= !empty($st['class_name']) ? ' — ' . e($st['class_name']) : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6 col-md-2">
              <label class="form-label small fw-bold mb-1">Duration</label>
              <select name="duration_hours" class="form-select form-select-sm">
                <option value="1">1 Hour</option>
                <option value="6">6 Hours</option>
                <option value="24" selected>24 Hours</option>
                <option value="168">7 Days</option>
                <option value="0">Permanent</option>
              </select>
            </div>
            <div class="col-6 col-md-4">
              <label class="form-label small fw-bold mb-1">Reason (Optional)</label>
              <input type="text" name="reason" id="muteReasonInput" class="form-control form-control-sm" maxlength="255" placeholder="e.g., Spam / inappropriate content">
            </div>
            <div class="col-12 col-md-2 d-grid">
              <button type="submit" class="btn btn-sm btn-danger fw-bold rounded-pill py-1.5">
                <i class="bi bi-mic-mute-fill me-1"></i> Mute Student
              </button>
            </div>
          </form>

          <!-- Active Muted List Table -->
          <?php if (empty($mutedList)): ?>
            <div class="text-center text-muted small py-3">
              <i class="bi bi-check-circle text-success me-1"></i> No students are currently muted.
            </div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr class="small text-uppercase text-muted">
                    <th>Student</th>
                    <th>Code &amp; Batch</th>
                    <th>Reason</th>
                    <th>Expires</th>
                    <th>Muted By</th>
                    <th class="text-end">Action</th>
                  </tr>
                </thead>
                <tbody class="small">
                  <?php foreach ($mutedList as $ml): ?>
                    <tr>
                      <td class="fw-semibold text-dark"><?= e($ml['student_name']) ?></td>
                      <td>
                        <?= e($ml['student_code'] ?: '—') ?>
                        <div class="text-muted" style="font-size:0.7rem;"><?= e($ml['class_name'] ?: '—') ?></div>
                      </td>
                      <td><?= e($ml['reason'] ?: '—') ?></td>
                      <td>
                        <?php if (empty($ml['muted_until'])): ?>
                          <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Permanent</span>
                        <?php else: ?>
                          <?= e(date('M j, Y g:i A', strtotime((string)$ml['muted_until']))) ?>
                        <?php endif; ?>
                      </td>
                      <td class="text-muted"><?= e($ml['muted_by_name'] ?: 'Master') ?></td>
                      <td class="text-end">
                        <form action="index.php?page=master_chat_unmute_student" method="POST" class="d-inline">
                          <?= Csrf::field() ?>
                          <input type="hidden" name="student_id" value="<?= (int)$ml['user_id'] ?>">
                          <input type="hidden" name="redirect_room" value="<?= (int)$selectedRoomId ?>">
                          <input type="hidden" name="redirect_type" value="<?= e($typeFilter) ?>">
                          <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3 py-0.5 fw-semibold">
                            <i class="bi bi-volume-up-fill me-1"></i> Unmute
                          </button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </main>
</div>

<script>
  document.querySelectorAll('.js-quick-mute').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var sid = btn.getAttribute('data-student-id');
      var sel = document.getElementById('muteStudentSelect');
      var card = document.getElementById('mutedStudentsCard');
      var reason = document.getElementById('muteReasonInput');
      if (sel && sid) {
        sel.value = sid;
      }
      if (card) {
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
      if (reason) {
        setTimeout(function () { reason.focus(); }, 350);
      }
    });
  });
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
