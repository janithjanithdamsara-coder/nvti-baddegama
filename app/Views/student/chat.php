<?php
/**
 * Full-Screen Student Chat & Study Lounge Page
 * Strictly accessible only to students (role === 'student').
 */
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$csrfToken = Csrf::token();
$currentUserId = (int)Auth::id();
$initialRoomId = (int)($initialRoomId ?? 0);
?>

<div class="app-wrapper">
  <?php require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <main class="main-content">
    <div class="container-fluid px-2 px-md-3">
      <div class="nvti-chat-shell"
           id="nvtiChatApp"
           data-chat-mode="full"
           data-csrf="<?= e($csrfToken) ?>"
           data-user-id="<?= $currentUserId ?>"
           data-initial-room="<?= $initialRoomId ?>">

        <!-- LEFT: Rooms List Sidebar -->
        <aside class="nvti-chat-sidebar">
          <div class="nvti-chat-sidebar-head">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
              <div class="d-flex align-items-center gap-2 min-w-0">
                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:34px;height:34px;background:#fef2f2;color:#7A1418;">
                  <i class="bi bi-chat-heart-fill fs-6"></i>
                </div>
                <div class="min-w-0">
                  <h6 class="fw-bold mb-0 text-dark text-truncate">Student Lounge</h6>
                  <small class="text-muted" style="font-size:0.7rem;">Students Only &bull; Batch &amp; DMs</small>
                </div>
              </div>
              <button type="button" class="btn btn-sm rounded-pill px-2.5 fw-semibold text-white flex-shrink-0" style="background:#7A1418;" data-bs-toggle="modal" data-bs-target="#nvtiNewDmModal" title="Start New Private Chat">
                <i class="bi bi-plus-lg"></i> DM
              </button>
            </div>

            <div class="input-group input-group-sm">
              <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
              <input type="text" class="form-control bg-light border-start-0 shadow-none" placeholder="Search rooms or classmates..." data-chat-search>
            </div>

            <div class="nvti-chat-filter-pills">
              <button type="button" class="nvti-chat-pill active" data-room-filter="all">All</button>
              <button type="button" class="nvti-chat-pill" data-room-filter="group">Groups</button>
              <button type="button" class="nvti-chat-pill" data-room-filter="direct">Direct</button>
            </div>
          </div>

          <div class="nvti-chat-rooms-list" data-chat-rooms>
            <div class="text-center text-muted small py-4">Loading your chat rooms...</div>
          </div>
        </aside>

        <!-- CENTER: Conversation Pane -->
        <section class="nvti-chat-main">
          <div class="nvti-chat-main-header">
            <div class="d-flex align-items-center gap-2 min-w-0">
              <button type="button" class="btn btn-sm btn-light border d-lg-none rounded-circle flex-shrink-0" style="width:34px;height:34px;" data-full-back title="Back to Rooms">
                <i class="bi bi-arrow-left"></i>
              </button>
              <div data-chat-room-avatar></div>
              <div class="min-w-0">
                <div class="fw-bold text-dark text-truncate" data-chat-room-title>Select a chat room</div>
                <div class="small text-muted text-truncate" style="font-size:0.74rem;" data-chat-room-sub>Choose Batch Lounge, a Subject Room, or a classmate DM</div>
              </div>
            </div>

            <div class="d-flex align-items-center gap-1 flex-shrink-0">
              <button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5 d-inline-flex align-items-center gap-1" data-info-toggle title="Shared Files &amp; Members">
                <i class="bi bi-folder2-open"></i>
                <span class="d-none d-sm-inline small fw-semibold">Files &amp; Members</span>
              </button>
            </div>
          </div>

          <div class="nvti-chat-error-banner d-none" data-chat-error></div>

          <div class="nvti-chat-messages" data-chat-messages>
            <div class="text-center text-muted my-auto py-5 px-3" data-chat-empty>
              <div class="mb-2" style="font-size:2.4rem;color:#7A1418;opacity:0.35;"><i class="bi bi-chat-dots-fill"></i></div>
              <h6 class="fw-bold text-dark">Welcome to Student Study Lounge</h6>
              <p class="small mb-0">Chat with classmates, share lecture notes, screenshots, PDFs, ZIPs, and code snippets.</p>
            </div>
          </div>

          <div class="nvti-chat-composer-wrap d-none" data-chat-composer-wrap>
            <div class="nvti-chat-strip d-none" data-chat-reply-strip></div>
            <div class="nvti-chat-strip d-none" data-chat-file-strip></div>

            <div class="nvti-chat-code-bar d-none" data-chat-code-bar>
              <span><i class="bi bi-code-slash me-1"></i>Code Snippet Mode</span>
              <select class="form-select form-select-sm bg-dark text-light border-secondary py-0" style="width:auto;" data-chat-code-lang>
                <option value="text">Plain Text</option>
                <option value="html">HTML</option>
                <option value="css">CSS</option>
                <option value="javascript">JavaScript</option>
                <option value="php">PHP</option>
                <option value="sql">SQL</option>
                <option value="python">Python</option>
                <option value="java">Java</option>
                <option value="csharp">C#</option>
                <option value="bash">Bash</option>
                <option value="json">JSON</option>
              </select>
            </div>

            <div class="nvti-chat-composer-row">
              <input type="file" class="d-none" data-chat-file-input accept=".pdf,.doc,.docx,.ppt,.pptx,.odp,.xls,.xlsx,.zip,.rar,.jpg,.jpeg,.png,.webp,.txt,.sql">
              <button type="button" class="nvti-chat-tool-btn" data-chat-attach-btn title="Share File or Image (Max 10MB)">
                <i class="bi bi-paperclip fs-6"></i>
              </button>
              <button type="button" class="nvti-chat-tool-btn" data-chat-code-toggle title="Share Code Snippet">
                <i class="bi bi-code-slash"></i>
              </button>
              <textarea rows="1" class="nvti-chat-input" data-chat-input placeholder="Type a message... (Enter to send, Ctrl+V image)"></textarea>
              <button type="button" class="nvti-chat-send-btn" data-chat-send>
                <i class="bi bi-send-fill"></i>
                <span class="d-none d-sm-inline">Send</span>
              </button>
            </div>
          </div>
        </section>

        <!-- RIGHT: Shared Media & Members Panel -->
        <aside class="nvti-chat-info">
          <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
            <h6 class="fw-bold mb-0 small text-uppercase text-secondary">Room Details</h6>
            <button type="button" class="btn-close btn-close-sm" data-info-close aria-label="Close"></button>
          </div>
          <div class="nvti-chat-widget-tabs">
            <button type="button" class="nvti-chat-wtab active" data-info-tab="media">Media &amp; Docs</button>
            <button type="button" class="nvti-chat-wtab" data-info-tab="members">Members</button>
          </div>
          <div class="nvti-chat-info-body" data-chat-info-body>
            <div class="text-center text-muted small py-4">Select a room to view shared files &amp; members.</div>
          </div>
        </aside>

      </div>
    </div>
  </main>
</div>

<!-- New Private Chat (DM) Modal -->
<div class="modal fade" id="nvtiNewDmModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content rounded-4 border-0 shadow">
      <div class="modal-header border-bottom">
        <h6 class="modal-title fw-bold"><i class="bi bi-person-plus-fill me-2" style="color:#7A1418;"></i>Start a Private Chat</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-3">
        <input type="text" class="form-control form-control-sm mb-3 rounded-pill px-3" id="nvtiPeerSearchInput" placeholder="Search classmates by name, student ID, or batch...">
        <div id="nvtiPeerList" style="max-height:360px;overflow-y:auto;"></div>
      </div>
    </div>
  </div>
</div>

<!-- Image Lightbox Modal -->
<div class="modal fade" id="nvtiChatLightboxModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content rounded-4 border-0 shadow bg-dark text-white">
      <div class="modal-header border-secondary py-2 px-3">
        <span class="small fw-semibold text-truncate" id="nvtiChatLightboxTitle">Image Preview</span>
        <div class="d-flex align-items-center gap-2 ms-auto">
          <a href="#" id="nvtiChatLightboxDownload" class="btn btn-sm btn-outline-light rounded-pill px-3 py-0.5"><i class="bi bi-download me-1"></i>Download</a>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
      </div>
      <div class="modal-body text-center p-2">
        <img src="" id="nvtiChatLightboxImg" alt="Preview" class="img-fluid rounded" style="max-height:78vh;">
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
