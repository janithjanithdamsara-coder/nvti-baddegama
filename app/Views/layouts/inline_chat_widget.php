<?php
/**
 * Floating Inline Student Chat Widget (Messenger-style Hybrid Drawer)
 * Strictly rendered ONLY for authenticated students on non-chat portal pages.
 */
if (!Auth::check() || Auth::role() !== 'student' || ($_GET['page'] ?? '') === 'student_chat') {
    return;
}

$widgetCsrf = Csrf::token();
$widgetUserId = (int)Auth::id();
?>

<!-- Floating Student Chat Launcher Button -->
<button type="button" id="nvtiChatFab" class="nvti-chat-fab" title="Student Chat &amp; Study Lounge" aria-label="Open Student Chat">
  <i class="bi bi-chat-dots-fill fs-5"></i>
  <span class="nvti-chat-fab-label">Student Chat</span>
  <span id="nvtiChatFabBadge" class="nvti-chat-fab-badge d-none">0</span>
</button>

<!-- Floating Inline Chat Drawer -->
<div id="nvtiChatWidget"
     class="nvti-chat-widget"
     data-chat-mode="widget"
     data-csrf="<?= e($widgetCsrf) ?>"
     data-user-id="<?= $widgetUserId ?>"
     role="dialog"
     aria-label="Student Inline Chat">

  <!-- Drawer Header -->
  <div class="nvti-chat-widget-header">
    <div class="d-flex align-items-center gap-2 min-w-0">
      <button type="button" class="nvti-chat-widget-icon-btn d-none" data-widget-back title="Back to rooms">
        <i class="bi bi-arrow-left"></i>
      </button>
      <div data-chat-room-avatar></div>
      <div class="min-w-0 lh-sm">
        <div class="fw-bold small text-truncate" data-chat-room-title>Student Chat</div>
        <div class="text-white text-opacity-75 text-truncate" style="font-size:0.68rem;" data-chat-room-sub>Batch, Subjects &amp; Private Messages</div>
      </div>
    </div>

    <div class="d-flex align-items-center gap-1 flex-shrink-0">
      <a href="index.php?page=student_chat" class="nvti-chat-widget-icon-btn" data-chat-expand title="Open Full-Screen Student Lounge">
        <i class="bi bi-arrows-angle-expand" style="font-size:0.85rem;"></i>
      </a>
      <button type="button" class="nvti-chat-widget-icon-btn" data-widget-close title="Close Chat">
        <i class="bi bi-x-lg" style="font-size:0.85rem;"></i>
      </button>
    </div>
  </div>

  <!-- Drawer Body -->
  <div class="nvti-chat-widget-body">

    <!-- VIEW 1: Rooms & Classmates -->
    <div class="d-flex flex-column flex-grow-1 min-h-0" data-widget-rooms-view>
      <div class="nvti-chat-widget-tabs">
        <button type="button" class="nvti-chat-wtab active" data-wtab="group">Groups</button>
        <button type="button" class="nvti-chat-wtab" data-wtab="direct">Direct</button>
        <button type="button" class="nvti-chat-wtab" data-wtab="people">People</button>
      </div>

      <div class="nvti-chat-rooms-list" data-chat-rooms>
        <div class="text-center text-muted small py-4">Loading rooms...</div>
      </div>

      <div class="d-none flex-column flex-grow-1 min-h-0" data-widget-people-wrap style="display:flex;">
        <div class="p-2 border-bottom bg-white flex-shrink-0">
          <input type="text" class="form-control form-control-sm rounded-pill px-3" data-widget-people-search placeholder="Find a classmate to chat...">
        </div>
        <div class="nvti-chat-rooms-list" data-widget-people-list></div>
      </div>
    </div>

    <!-- VIEW 2: Active Conversation -->
    <div class="d-none flex-column flex-grow-1 min-h-0" data-widget-conv-view style="display:flex;">
      <div class="nvti-chat-error-banner d-none" data-chat-error></div>
      <div class="nvti-chat-messages" data-chat-messages></div>

      <div class="nvti-chat-composer-wrap d-none" data-chat-composer-wrap>
        <div class="nvti-chat-strip d-none" data-chat-reply-strip></div>
        <div class="nvti-chat-strip d-none" data-chat-file-strip></div>

        <div class="nvti-chat-code-bar d-none" data-chat-code-bar>
          <span><i class="bi bi-code-slash me-1"></i>Code Mode</span>
          <select class="form-select form-select-sm bg-dark text-light border-secondary py-0" style="width:auto;" data-chat-code-lang>
            <option value="text">Text</option>
            <option value="html">HTML</option>
            <option value="css">CSS</option>
            <option value="javascript">JS</option>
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
          <button type="button" class="nvti-chat-tool-btn" data-chat-attach-btn title="Attach File / Image (Max 10MB)">
            <i class="bi bi-paperclip"></i>
          </button>
          <button type="button" class="nvti-chat-tool-btn" data-chat-code-toggle title="Share Code Snippet">
            <i class="bi bi-code-slash"></i>
          </button>
          <textarea rows="1" class="nvti-chat-input" data-chat-input placeholder="Message..."></textarea>
          <button type="button" class="nvti-chat-send-btn px-2.5" data-chat-send title="Send">
            <i class="bi bi-send-fill"></i>
          </button>
        </div>
      </div>
    </div>

  </div>
</div>

<!-- Shared Image Lightbox Modal for Inline Widget -->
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
