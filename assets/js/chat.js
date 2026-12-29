/**
 * NVTI Baddegama — Student-Only Hybrid Inline Chat & Study Lounge JS
 * Supports both Full-Screen mode (data-chat-mode="full") and Floating Inline Widget (data-chat-mode="widget").
 */
(function () {
  'use strict';

  const STORAGE_ROOM_KEY = 'nvti_chat_active_room';
  const STORAGE_WIDGET_OPEN_KEY = 'nvti_chat_widget_open';
  const MAX_UPLOAD_BYTES = 10 * 1024 * 1024;
  const ALLOWED_EXTS = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'odp', 'xls', 'xlsx', 'zip', 'rar', 'jpg', 'jpeg', 'png', 'webp', 'txt', 'sql'];
  const DEFAULT_REACTIONS = ['👍', '❤️', '🔥', '😂', '🎉', '🙏'];
  const POLL_ACTIVE_MS = 3500;
  const POLL_IDLE_MS = 12000;

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function linkifyText(raw) {
    const escaped = escapeHtml(raw);
    const urlRegex = /(https?:\/\/[^\s<>"']+)/gi;
    return escaped
      .replace(urlRegex, function (url) {
        return `<a href="${url}" target="_blank" rel="noopener noreferrer">${url}</a>`;
      })
      .replace(/\n/g, '<br>');
  }

  function formatBytes(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
  }

  function getInitial(name) {
    const clean = String(name || 'S').trim();
    return clean ? clean.charAt(0).toUpperCase() : 'S';
  }

  function getFileIconClass(ext) {
    switch (String(ext || '').toLowerCase()) {
      case 'pdf': return 'bi-file-earmark-pdf-fill text-danger';
      case 'doc':
      case 'docx': return 'bi-file-earmark-word-fill text-primary';
      case 'xls':
      case 'xlsx': return 'bi-file-earmark-excel-fill text-success';
      case 'ppt':
      case 'pptx':
      case 'odp': return 'bi-file-earmark-ppt-fill text-warning';
      case 'zip':
      case 'rar': return 'bi-file-earmark-zip-fill text-secondary';
      case 'sql':
      case 'txt': return 'bi-file-earmark-code-fill text-info';
      default: return 'bi-file-earmark-text-fill';
    }
  }

  function updateGlobalBadges(total) {
    const count = Math.max(0, parseInt(total || 0, 10));
    const label = count > 99 ? '99+' : String(count);

    const sidebarBadge = document.getElementById('sidebarChatUnreadBadge');
    if (sidebarBadge) {
      sidebarBadge.textContent = label;
      sidebarBadge.classList.toggle('d-none', count <= 0);
    }

    const fabBadge = document.getElementById('nvtiChatFabBadge');
    if (fabBadge) {
      fabBadge.textContent = label;
      fabBadge.classList.toggle('d-none', count <= 0);
    }
  }

  function initChatInstance(root) {
    const mode = root.dataset.chatMode || 'widget'; // 'full' or 'widget'
    const csrfToken = root.dataset.csrf || '';
    const currentUserId = parseInt(root.dataset.userId || '0', 10);
    const initialRoomAttr = parseInt(root.dataset.initialRoom || '0', 10);

    const state = {
      isOpen: mode === 'full',
      rooms: [],
      roomFilter: 'all', // full: 'all'|'group'|'direct', widget: 'group'|'direct'|'people'
      roomSearch: '',
      activeRoomId: 0,
      messages: [],
      lastMessageId: 0,
      firstMessageId: 0,
      hasMore: false,
      loadingHistory: false,
      replyTo: null,
      codeMode: false,
      selectedFile: null,
      reactions: DEFAULT_REACTIONS,
      infoOpen: false,
      infoTab: 'media',
      peers: [],
      pollTimer: null,
      sending: false,
      initialized: false,
      lastRoomInfoAt: 0,
      openPickerMsgId: 0,
    };

    // Elements
    const fab = document.getElementById('nvtiChatFab');
    const el = (sel) => root.querySelector(sel);

    const roomsListEl = el('[data-chat-rooms]');
    const messagesEl = el('[data-chat-messages]');
    const roomSearchEl = el('[data-chat-search]');
    const roomTitleEl = el('[data-chat-room-title]');
    const roomSubEl = el('[data-chat-room-sub]');
    const roomAvatarEl = el('[data-chat-room-avatar]');
    const expandLinkEl = el('[data-chat-expand]');
    const composerWrapEl = el('[data-chat-composer-wrap]');
    const inputEl = el('[data-chat-input]');
    const fileInputEl = el('[data-chat-file-input]');
    const attachBtnEl = el('[data-chat-attach-btn]');
    const codeToggleEl = el('[data-chat-code-toggle]');
    const codeBarEl = el('[data-chat-code-bar]');
    const codeLangEl = el('[data-chat-code-lang]');
    const sendBtnEl = el('[data-chat-send]');
    const replyStripEl = el('[data-chat-reply-strip]');
    const fileStripEl = el('[data-chat-file-strip]');
    const errorBannerEl = el('[data-chat-error]');
    const infoBodyEl = el('[data-chat-info-body]');
    const emptyStateEl = el('[data-chat-empty]');

    // Widget specific
    const wRoomsViewEl = el('[data-widget-rooms-view]');
    const wConvViewEl = el('[data-widget-conv-view]');
    const wBackBtnEl = el('[data-widget-back]');
    const wCloseBtnEl = el('[data-widget-close]');
    const wPeopleSearchEl = el('[data-widget-people-search]');
    const wPeopleListEl = el('[data-widget-people-list]');
    const wPeopleWrapEl = el('[data-widget-people-wrap]');

    // Full-mode modal elements (outside root OK)
    const peerModalEl = document.getElementById('nvtiNewDmModal');
    const peerSearchEl = document.getElementById('nvtiPeerSearchInput');
    const peerListEl = document.getElementById('nvtiPeerList');
    const lightboxModalEl = document.getElementById('nvtiChatLightboxModal');
    const lightboxImgEl = document.getElementById('nvtiChatLightboxImg');
    const lightboxTitleEl = document.getElementById('nvtiChatLightboxTitle');
    const lightboxDlEl = document.getElementById('nvtiChatLightboxDownload');

    function showError(msg) {
      if (!errorBannerEl) return;
      errorBannerEl.innerHTML = `<span><i class="bi bi-exclamation-circle-fill me-1"></i>${escapeHtml(msg)}</span><button type="button" class="btn-close btn-close-sm" aria-label="Dismiss"></button>`;
      errorBannerEl.classList.remove('d-none');
      const closeBtn = errorBannerEl.querySelector('.btn-close');
      if (closeBtn) closeBtn.addEventListener('click', () => errorBannerEl.classList.add('d-none'));
    }

    function clearError() {
      if (errorBannerEl) errorBannerEl.classList.add('d-none');
    }

    async function apiGet(url) {
      const resp = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
      const data = await resp.json();
      if (!resp.ok && !data.error) throw new Error('Request failed');
      return data;
    }

    async function apiPost(url, formData) {
      if (!formData.has('csrf_token')) formData.append('csrf_token', csrfToken);
      const resp = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'X-CSRF-Token': csrfToken },
        body: formData,
      });
      return await resp.json();
    }

    function openLightbox(url, title, downloadUrl) {
      if (!lightboxModalEl || !lightboxImgEl) {
        window.open(url, '_blank', 'noopener');
        return;
      }
      lightboxImgEl.src = url;
      if (lightboxTitleEl) lightboxTitleEl.textContent = title || 'Image Preview';
      if (lightboxDlEl) lightboxDlEl.href = downloadUrl || url;
      if (window.bootstrap && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(lightboxModalEl).show();
      }
    }

    function renderAvatar(room, sizeClass) {
      const sz = sizeClass ? ` ${sizeClass}` : '';
      if (room.room_type === 'batch') {
        return `<div class="nvti-chat-avatar batch${sz}"><i class="bi bi-people-fill"></i></div>`;
      }
      if (room.room_type === 'subject') {
        return `<div class="nvti-chat-avatar subject${sz}"><i class="bi bi-journal-code"></i></div>`;
      }
      const peer = room.peer || {};
      const onlineDot = peer.online ? '<span class="nvti-chat-online-dot" title="Online"></span>' : '';
      if (peer.avatar) {
        return `<div class="nvti-chat-avatar round${sz}"><img src="${escapeHtml(peer.avatar)}" alt="">${onlineDot}</div>`;
      }
      return `<div class="nvti-chat-avatar round${sz}">${escapeHtml(getInitial(room.name))}${onlineDot}</div>`;
    }

    function getActiveRoom() {
      return state.rooms.find((r) => r.id === state.activeRoomId) || null;
    }

    function renderRooms() {
      if (!roomsListEl) return;
      const q = state.roomSearch.trim().toLowerCase();

      const filtered = state.rooms.filter((r) => {
        if (state.roomFilter === 'group' && r.room_type === 'direct') return false;
        if (state.roomFilter === 'direct' && r.room_type !== 'direct') return false;
        if (q !== '') {
          const hay = (r.name + ' ' + (r.description || '')).toLowerCase();
          return hay.includes(q);
        }
        return true;
      });

      if (filtered.length === 0) {
        const msg = state.roomFilter === 'direct'
          ? 'No private chats yet. Pick a classmate to message!'
          : 'No matching chat rooms found.';
        roomsListEl.innerHTML = `<div class="text-center text-muted small py-4 px-3">${escapeHtml(msg)}</div>`;
        return;
      }

      const batches = filtered.filter((r) => r.room_type === 'batch');
      const subjects = filtered.filter((r) => r.room_type === 'subject');
      const directs = filtered.filter((r) => r.room_type === 'direct');

      const buildGroup = (label, list) => {
        if (!list.length) return '';
        let html = `<div class="nvti-chat-section-label">${escapeHtml(label)}</div>`;
        list.forEach((r) => {
          const active = r.id === state.activeRoomId ? ' active' : '';
          const preview = r.last_message
            ? ((r.room_type !== 'direct' && r.last_message.sender_id === currentUserId ? 'You: ' : '') + r.last_message.preview)
            : (r.description || 'Start the conversation');
          const timeLbl = r.last_message ? r.last_message.time_label : '';
          const unreadBadge = r.unread_count > 0
            ? `<span class="nvti-chat-unread-pill">${r.unread_count > 99 ? '99+' : r.unread_count}</span>`
            : '';
          html += `
            <button type="button" class="nvti-chat-room-item${active}" data-room-id="${r.id}">
              ${renderAvatar(r)}
              <div class="nvti-chat-room-meta">
                <div class="nvti-chat-room-name">${escapeHtml(r.name)}</div>
                <div class="nvti-chat-room-preview">${escapeHtml(preview)}</div>
              </div>
              <div class="nvti-chat-room-right">
                <span class="nvti-chat-room-time">${escapeHtml(timeLbl)}</span>
                ${unreadBadge}
              </div>
            </button>
          `;
        });
        return html;
      };

      roomsListEl.innerHTML =
        buildGroup('Batch Lounge', batches) +
        buildGroup('Subject Study Rooms', subjects) +
        buildGroup('Private Chats', directs);

      roomsListEl.querySelectorAll('[data-room-id]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const rid = parseInt(btn.dataset.roomId || '0', 10);
          selectRoom(rid, true);
        });
      });
    }

    function updateRoomHeader() {
      const room = getActiveRoom();
      if (!room) {
        if (mode === 'widget') {
          if (roomTitleEl) roomTitleEl.textContent = 'Student Chat';
          if (roomSubEl) roomSubEl.textContent = 'Batch, Subjects & Private Messages';
          if (roomAvatarEl) roomAvatarEl.innerHTML = '';
        }
        return;
      }

      if (roomTitleEl) roomTitleEl.textContent = room.name;
      if (roomSubEl) {
        if (room.room_type === 'direct') {
          roomSubEl.textContent = (room.peer && room.peer.online) ? '● Online now' : (room.description || 'Direct student chat');
        } else {
          roomSubEl.textContent = `${room.member_count} student${room.member_count === 1 ? '' : 's'}${room.description ? ' • ' + room.description : ''}`;
        }
      }
      if (roomAvatarEl) roomAvatarEl.innerHTML = renderAvatar(room, 'sm');
      if (expandLinkEl) expandLinkEl.href = `index.php?page=student_chat&room=${room.id}`;
    }

    function buildMessageHtml(msg, showSender) {
      const rowCls = msg.is_mine ? 'mine' : 'other';
      const activeRoom = getActiveRoom();
      const showAvatarAndName = !msg.is_mine && activeRoom && activeRoom.room_type !== 'direct' && showSender;

      let avatarHtml = '';
      if (!msg.is_mine && activeRoom && activeRoom.room_type !== 'direct') {
        if (showSender) {
          avatarHtml = msg.sender_avatar
            ? `<div class="nvti-chat-avatar round sm"><img src="${escapeHtml(msg.sender_avatar)}" alt=""></div>`
            : `<div class="nvti-chat-avatar round sm">${escapeHtml(getInitial(msg.sender_name))}</div>`;
        } else {
          avatarHtml = '<div style="width:30px;flex-shrink:0;"></div>';
        }
      }

      const senderLabelHtml = showAvatarAndName
        ? `<div class="nvti-chat-sender-name">${escapeHtml(msg.sender_name)}</div>`
        : '';

      let bubbleContent = '';
      let bubbleExtraCls = '';

      if (msg.is_deleted) {
        bubbleExtraCls = ' deleted';
        bubbleContent = '<i class="bi bi-slash-circle me-1"></i>This message was deleted';
      } else {
        if (msg.reply_to) {
          bubbleContent += `
            <div class="nvti-chat-reply-quote">
              <div class="fw-bold">${escapeHtml(msg.reply_to.sender_name)}</div>
              <div class="text-truncate" style="max-width:240px;">${escapeHtml(msg.reply_to.preview)}</div>
            </div>
          `;
        }

        if (msg.type === 'image' && msg.file) {
          bubbleContent += `
            <img src="${escapeHtml(msg.file.view_url)}" alt="${escapeHtml(msg.file.filename)}"
                 class="nvti-chat-img-thumb"
                 data-lightbox-url="${escapeHtml(msg.file.view_url)}"
                 data-lightbox-dl="${escapeHtml(msg.file.download_url)}"
                 data-lightbox-title="${escapeHtml(msg.file.filename)}"
                 loading="lazy">
          `;
          if (msg.body) {
            bubbleContent += `<div class="mt-1">${linkifyText(msg.body)}</div>`;
          }
        } else if (msg.type === 'file' && msg.file) {
          const ic = getFileIconClass(msg.file.ext);
          const viewBtn = msg.file.can_inline
            ? `<a href="${escapeHtml(msg.file.view_url)}" target="_blank" rel="noopener" class="btn btn-sm btn-light border py-0 px-2" title="Preview"><i class="bi bi-eye"></i></a>`
            : '';
          bubbleContent += `
            <div class="nvti-chat-file-card">
              <div class="nvti-chat-file-icon"><i class="bi ${ic}"></i></div>
              <div class="min-w-0 flex-grow-1">
                <div class="fw-semibold small text-truncate">${escapeHtml(msg.file.filename)}</div>
                <div style="font-size:0.7rem;opacity:0.8;">${escapeHtml(msg.file.size_label)}</div>
              </div>
              <div class="d-flex gap-1 flex-shrink-0">
                ${viewBtn}
                <a href="${escapeHtml(msg.file.download_url)}" class="btn btn-sm btn-light border py-0 px-2" title="Download"><i class="bi bi-download"></i></a>
              </div>
            </div>
          `;
          if (msg.body) {
            bubbleContent += `<div class="mt-1">${linkifyText(msg.body)}</div>`;
          }
        } else if (msg.type === 'code') {
          const langLabel = escapeHtml((msg.code_lang || 'text').toUpperCase());
          bubbleContent += `
            <div class="nvti-chat-code-box">
              <div class="nvti-chat-code-head">
                <span>${langLabel}</span>
                <button type="button" class="nvti-chat-copy-btn" data-copy-code="${msg.id}">Copy</button>
              </div>
              <pre class="nvti-chat-code-pre"><code data-code-body="${msg.id}">${escapeHtml(msg.body)}</code></pre>
            </div>
          `;
        } else {
          bubbleContent += linkifyText(msg.body);
        }
      }

      // Reactions
      let reactionsHtml = '';
      if (!msg.is_deleted && Array.isArray(msg.reactions) && msg.reactions.length > 0) {
        reactionsHtml = '<div class="nvti-chat-reactions">' +
          msg.reactions.map((rx) => `
            <button type="button" class="nvti-chat-react-pill${rx.reacted_by_me ? ' me' : ''}" data-react-msg="${msg.id}" data-react-emoji="${escapeHtml(rx.emoji)}">
              <span>${escapeHtml(rx.emoji)}</span><span>${rx.count}</span>
            </button>
          `).join('') +
          '</div>';
      }

      // Hover actions
      let actionsHtml = '';
      if (!msg.is_deleted) {
        const deleteBtn = msg.is_mine
          ? `<button type="button" class="nvti-chat-action-btn danger" data-delete-msg="${msg.id}" title="Delete message"><i class="bi bi-trash3"></i></button>`
          : '';
        const pickerHtml = state.openPickerMsgId === msg.id
          ? `<div class="nvti-chat-reaction-picker">${state.reactions.map((em) =>
              `<button type="button" class="nvti-chat-emoji-opt" data-react-msg="${msg.id}" data-react-emoji="${escapeHtml(em)}">${escapeHtml(em)}</button>`
            ).join('')}</div>`
          : '';
        actionsHtml = `
          <div class="nvti-chat-actions">
            <button type="button" class="nvti-chat-action-btn" data-picker-msg="${msg.id}" title="React"><i class="bi bi-emoji-smile"></i></button>
            <button type="button" class="nvti-chat-action-btn" data-reply-msg="${msg.id}" title="Reply"><i class="bi bi-reply"></i></button>
            ${deleteBtn}
            ${pickerHtml}
          </div>
        `;
      }

      return `
        <div class="nvti-chat-msg-row ${rowCls}${state.openPickerMsgId === msg.id ? ' actions-pinned' : ''}" data-msg-id="${msg.id}">
          ${avatarHtml}
          <div class="nvti-chat-msg-wrap">
            ${senderLabelHtml}
            <div class="nvti-chat-bubble${bubbleExtraCls}">${bubbleContent}</div>
            ${reactionsHtml}
            <div class="nvti-chat-meta-line"><span>${escapeHtml(msg.time_label)}</span></div>
          </div>
          ${actionsHtml}
        </div>
      `;
    }

    function renderMessages(scrollMode) {
      if (!messagesEl) return;
      const prevScrollHeight = messagesEl.scrollHeight;
      const prevScrollTop = messagesEl.scrollTop;
      const wasNearBottom = (messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight) < 120;

      if (state.messages.length === 0) {
        messagesEl.innerHTML = `
          <div class="text-center text-muted my-auto py-5 px-3">
            <div class="mb-2" style="font-size:2rem;opacity:0.45;"><i class="bi bi-chat-square-dots"></i></div>
            <div class="fw-semibold text-dark small">No messages yet</div>
            <div class="small">Say hello, share notes, screenshots, or code snippets!</div>
          </div>
        `;
        return;
      }

      let html = '';
      if (state.hasMore) {
        html += `<div class="text-center mb-2"><button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-load-earlier ${state.loadingHistory ? 'disabled' : ''}>${state.loadingHistory ? 'Loading...' : 'Load earlier messages'}</button></div>`;
      }

      let lastDate = '';
      let lastSenderId = 0;
      state.messages.forEach((m) => {
        if (m.date_key !== lastDate) {
          html += `<div class="nvti-chat-date-sep"><span>${escapeHtml(m.date_label)}</span></div>`;
          lastDate = m.date_key;
          lastSenderId = 0;
        }
        const showSender = (m.sender_id !== lastSenderId);
        html += buildMessageHtml(m, showSender);
        lastSenderId = m.sender_id;
      });

      messagesEl.innerHTML = html;
      bindMessageEvents();

      if (scrollMode === 'bottom' || (scrollMode === 'auto' && wasNearBottom)) {
        messagesEl.scrollTop = messagesEl.scrollHeight;
      } else if (scrollMode === 'preserve') {
        messagesEl.scrollTop = messagesEl.scrollHeight - prevScrollHeight + prevScrollTop;
      }
    }

    function bindMessageEvents() {
      if (!messagesEl) return;

      const loadEarlierBtn = messagesEl.querySelector('[data-load-earlier]');
      if (loadEarlierBtn) {
        loadEarlierBtn.addEventListener('click', loadEarlierMessages);
      }

      messagesEl.querySelectorAll('[data-lightbox-url]').forEach((img) => {
        img.addEventListener('click', () => {
          openLightbox(img.dataset.lightboxUrl, img.dataset.lightboxTitle, img.dataset.lightboxDl);
        });
      });

      messagesEl.querySelectorAll('[data-copy-code]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          const mid = btn.dataset.copyCode;
          const codeEl = messagesEl.querySelector(`[data-code-body="${mid}"]`);
          if (!codeEl) return;
          try {
            await navigator.clipboard.writeText(codeEl.textContent || '');
            btn.textContent = 'Copied!';
            setTimeout(() => { btn.textContent = 'Copy'; }, 1500);
          } catch (e) {
            btn.textContent = 'Failed';
            setTimeout(() => { btn.textContent = 'Copy'; }, 1500);
          }
        });
      });

      messagesEl.querySelectorAll('[data-reply-msg]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const mid = parseInt(btn.dataset.replyMsg || '0', 10);
          const msg = state.messages.find((m) => m.id === mid);
          if (!msg) return;
          state.replyTo = msg;
          renderReplyStrip();
          if (inputEl) inputEl.focus();
        });
      });

      messagesEl.querySelectorAll('[data-picker-msg]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
          e.stopPropagation();
          const mid = parseInt(btn.dataset.pickerMsg || '0', 10);
          state.openPickerMsgId = (state.openPickerMsgId === mid) ? 0 : mid;
          renderMessages('none');
        });
      });

      messagesEl.querySelectorAll('[data-react-msg]').forEach((btn) => {
        btn.addEventListener('click', async (e) => {
          e.stopPropagation();
          const mid = parseInt(btn.dataset.reactMsg || '0', 10);
          const emoji = btn.dataset.reactEmoji || '';
          state.openPickerMsgId = 0;
          await toggleReaction(mid, emoji);
        });
      });

      messagesEl.querySelectorAll('[data-delete-msg]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          const mid = parseInt(btn.dataset.deleteMsg || '0', 10);
          if (!confirm('Delete this message for everyone?')) return;
          await deleteMessage(mid);
        });
      });
    }

    function renderReplyStrip() {
      if (!replyStripEl) return;
      if (!state.replyTo) {
        replyStripEl.classList.add('d-none');
        replyStripEl.innerHTML = '';
        return;
      }
      const preview = state.replyTo.type === 'image'
        ? '📷 Photo'
        : state.replyTo.type === 'file'
          ? ('📎 ' + (state.replyTo.file ? state.replyTo.file.filename : 'File'))
          : state.replyTo.type === 'code'
            ? '💻 Code snippet'
            : (state.replyTo.body || '');

      replyStripEl.innerHTML = `
        <div class="min-w-0">
          <div class="fw-bold" style="color:var(--chat-maroon);">Replying to ${escapeHtml(state.replyTo.sender_name)}</div>
          <div class="text-truncate" style="max-width:290px;">${escapeHtml(preview)}</div>
        </div>
        <button type="button" class="btn-close btn-close-sm" aria-label="Cancel reply"></button>
      `;
      replyStripEl.classList.remove('d-none');
      replyStripEl.querySelector('.btn-close').addEventListener('click', () => {
        state.replyTo = null;
        renderReplyStrip();
      });
    }

    function renderFileStrip() {
      if (!fileStripEl) return;
      if (!state.selectedFile) {
        fileStripEl.classList.add('d-none');
        fileStripEl.innerHTML = '';
        return;
      }
      fileStripEl.innerHTML = `
        <div class="min-w-0 d-flex align-items-center gap-2">
          <i class="bi bi-paperclip fw-bold" style="color:var(--chat-maroon);"></i>
          <div class="min-w-0">
            <div class="fw-semibold text-truncate" style="max-width:250px;">${escapeHtml(state.selectedFile.name)}</div>
            <div class="text-muted" style="font-size:0.7rem;">${escapeHtml(formatBytes(state.selectedFile.size))}</div>
          </div>
        </div>
        <button type="button" class="btn-close btn-close-sm" aria-label="Remove file"></button>
      `;
      fileStripEl.classList.remove('d-none');
      fileStripEl.querySelector('.btn-close').addEventListener('click', () => {
        state.selectedFile = null;
        if (fileInputEl) fileInputEl.value = '';
        renderFileStrip();
      });
    }

    function setCodeMode(enabled) {
      state.codeMode = !!enabled;
      if (codeToggleEl) codeToggleEl.classList.toggle('active', state.codeMode);
      if (codeBarEl) codeBarEl.classList.toggle('d-none', !state.codeMode);
      if (inputEl) {
        inputEl.classList.toggle('code-mode', state.codeMode);
        inputEl.placeholder = state.codeMode
          ? 'Paste or type your code snippet here...'
          : 'Type a message... (Enter to send, Ctrl+V image)';
      }
    }

    function handleFileSelected(file) {
      clearError();
      if (!file) return;
      const ext = (file.name.split('.').pop() || '').toLowerCase();
      if (!ALLOWED_EXTS.includes(ext)) {
        showError('File type .' + ext + ' is not allowed.');
        if (fileInputEl) fileInputEl.value = '';
        return;
      }
      if (file.size > MAX_UPLOAD_BYTES) {
        showError('File is too large. Maximum allowed size is 10 MB.');
        if (fileInputEl) fileInputEl.value = '';
        return;
      }
      state.selectedFile = file;
      setCodeMode(false);
      renderFileStrip();
    }

    async function loadInit(autoSelect) {
      try {
        const data = await apiGet('index.php?page=chat_init');
        if (!data.ok) return;
        state.rooms = data.rooms || [];
        if (Array.isArray(data.reactions)) state.reactions = data.reactions;
        updateGlobalBadges(data.total_unread);
        renderRooms();
        updateRoomHeader();
        state.initialized = true;

        if (autoSelect && mode === 'full') {
          let targetId = initialRoomAttr;
          if (!targetId || !state.rooms.some((r) => r.id === targetId)) {
            const saved = parseInt(sessionStorage.getItem(STORAGE_ROOM_KEY) || '0', 10);
            if (saved && state.rooms.some((r) => r.id === saved)) targetId = saved;
          }
          if (!targetId && state.rooms.length > 0) targetId = state.rooms[0].id;
          if (targetId) await selectRoom(targetId, false);
        }
      } catch (e) {
        console.error('Chat init failed:', e);
      }
    }

    async function selectRoom(roomId, isUserAction) {
      if (!roomId) return;
      clearError();
      state.activeRoomId = roomId;
      state.messages = [];
      state.lastMessageId = 0;
      state.firstMessageId = 0;
      state.hasMore = false;
      state.replyTo = null;
      state.openPickerMsgId = 0;
      renderReplyStrip();
      sessionStorage.setItem(STORAGE_ROOM_KEY, String(roomId));

      // Optimistically clear room unread
      const rm = getActiveRoom();
      if (rm) rm.unread_count = 0;

      if (emptyStateEl) emptyStateEl.classList.add('d-none');
      if (composerWrapEl) composerWrapEl.classList.remove('d-none');

      if (mode === 'full') {
        if (isUserAction) root.classList.add('mobile-room-open');
      } else {
        if (wRoomsViewEl) wRoomsViewEl.classList.add('d-none');
        if (wConvViewEl) wConvViewEl.classList.remove('d-none');
        if (wBackBtnEl) wBackBtnEl.classList.remove('d-none');
      }

      renderRooms();
      updateRoomHeader();
      if (messagesEl) {
        messagesEl.innerHTML = '<div class="text-center text-muted small py-5">Loading messages...</div>';
      }

      await fetchRoomMessages(false);
      if (mode === 'full' && state.infoOpen) {
        loadRoomInfo();
      }
      schedulePoll();
    }

    async function fetchRoomMessages(incremental) {
      if (!state.activeRoomId) return;
      const after = incremental ? state.lastMessageId : 0;
      const markRead = state.isOpen && document.visibilityState === 'visible' ? '1' : '0';
      try {
        const data = await apiGet(`index.php?page=chat_messages&room_id=${state.activeRoomId}&after_id=${after}&limit=50&mark_read=${markRead}`);
        if (!data.ok) return;
        updateGlobalBadges(data.total_unread);

        const incoming = data.messages || [];
        if (!incremental) {
          state.messages = incoming;
          state.hasMore = !!data.has_more;
          state.firstMessageId = incoming.length ? incoming[0].id : 0;
          state.lastMessageId = incoming.length ? incoming[incoming.length - 1].id : 0;
          renderMessages('bottom');
        } else if (incoming.length > 0) {
          const existingIds = new Set(state.messages.map((m) => m.id));
          let added = false;
          incoming.forEach((m) => {
            if (!existingIds.has(m.id)) {
              state.messages.push(m);
              added = true;
            }
            if (m.id > state.lastMessageId) state.lastMessageId = m.id;
          });
          if (added) {
            renderMessages('auto');
            // Update room preview
            const last = incoming[incoming.length - 1];
            const rm = getActiveRoom();
            if (rm) {
              rm.last_message = {
                id: last.id,
                sender_id: last.sender_id,
                sender_name: last.sender_name,
                type: last.type,
                preview: last.type === 'image' ? '📷 Photo' : (last.type === 'file' ? '📎 File' : (last.type === 'code' ? '💻 Code snippet' : last.body)),
                time_label: last.time_label,
              };
              renderRooms();
            }
          }
        }
      } catch (e) {
        console.error('Fetch messages error:', e);
      }
    }

    async function loadEarlierMessages() {
      if (!state.activeRoomId || !state.firstMessageId || state.loadingHistory) return;
      state.loadingHistory = true;
      renderMessages('none');
      try {
        const data = await apiGet(`index.php?page=chat_messages&room_id=${state.activeRoomId}&before_id=${state.firstMessageId}&limit=40&mark_read=0`);
        if (data.ok) {
          const older = data.messages || [];
          if (older.length > 0) {
            state.messages = older.concat(state.messages);
            state.firstMessageId = older[0].id;
          }
          state.hasMore = !!data.has_more;
        }
      } finally {
        state.loadingHistory = false;
        renderMessages('preserve');
      }
    }

    async function sendMessage() {
      if (state.sending || !state.activeRoomId) return;
      clearError();

      const text = inputEl ? inputEl.value.trim() : '';
      if (!text && !state.selectedFile) return;

      const fd = new FormData();
      fd.append('room_id', String(state.activeRoomId));
      fd.append('message_type', state.codeMode ? 'code' : 'text');
      fd.append('body', inputEl ? inputEl.value : '');
      if (state.codeMode && codeLangEl) fd.append('code_lang', codeLangEl.value);
      if (state.replyTo) fd.append('reply_to_id', String(state.replyTo.id));
      if (state.selectedFile) fd.append('attachment', state.selectedFile);

      state.sending = true;
      if (sendBtnEl) sendBtnEl.disabled = true;

      try {
        const data = await apiPost('index.php?page=chat_send', fd);
        if (!data.ok) {
          showError(data.error || 'Failed to send message.');
          return;
        }
        if (data.message) {
          state.messages.push(data.message);
          if (data.message.id > state.lastMessageId) state.lastMessageId = data.message.id;
          if (!state.firstMessageId) state.firstMessageId = data.message.id;

          const rm = getActiveRoom();
          if (rm) {
            rm.last_message = {
              id: data.message.id,
              sender_id: data.message.sender_id,
              sender_name: data.message.sender_name,
              type: data.message.type,
              preview: data.message.type === 'image' ? '📷 Photo' : (data.message.type === 'file' ? '📎 File' : (data.message.type === 'code' ? '💻 Code snippet' : data.message.body)),
              time_label: data.message.time_label,
            };
          }
        }
        if (inputEl) {
          inputEl.value = '';
          inputEl.style.height = '';
        }
        state.selectedFile = null;
        if (fileInputEl) fileInputEl.value = '';
        state.replyTo = null;
        setCodeMode(false);
        renderFileStrip();
        renderReplyStrip();
        renderRooms();
        renderMessages('bottom');
      } catch (e) {
        showError('Network error while sending message.');
      } finally {
        state.sending = false;
        if (sendBtnEl) sendBtnEl.disabled = false;
        if (inputEl) inputEl.focus();
      }
    }

    async function deleteMessage(messageId) {
      const fd = new FormData();
      fd.append('message_id', String(messageId));
      try {
        const data = await apiPost('index.php?page=chat_delete', fd);
        if (!data.ok) {
          showError(data.error || 'Could not delete message.');
          return;
        }
        const msg = state.messages.find((m) => m.id === messageId);
        if (msg) {
          msg.is_deleted = true;
          msg.type = 'deleted';
          msg.body = '';
          msg.file = null;
          msg.reactions = [];
          renderMessages('none');
        }
      } catch (e) {
        showError('Network error while deleting message.');
      }
    }

    async function toggleReaction(messageId, emoji) {
      const fd = new FormData();
      fd.append('message_id', String(messageId));
      fd.append('emoji', emoji);
      try {
        const data = await apiPost('index.php?page=chat_react', fd);
        if (!data.ok) return;
        const msg = state.messages.find((m) => m.id === messageId);
        if (msg) {
          msg.reactions = data.reactions || [];
          renderMessages('none');
        }
      } catch (e) {
        console.error('Reaction error:', e);
      }
    }

    async function loadPeers(query, targetListEl) {
      if (!targetListEl) return;
      targetListEl.innerHTML = '<div class="text-center text-muted small py-3">Loading classmates...</div>';
      try {
        const data = await apiGet(`index.php?page=chat_peers&q=${encodeURIComponent(query || '')}`);
        if (!data.ok) return;
        const peers = data.peers || [];
        if (!peers.length) {
          targetListEl.innerHTML = '<div class="text-center text-muted small py-4">No students found.</div>';
          return;
        }
        targetListEl.innerHTML = peers.map((p) => `
          <button type="button" class="nvti-chat-room-item" data-start-dm="${p.id}">
            <div class="nvti-chat-avatar round">
              ${p.profile_image ? `<img src="${escapeHtml(p.profile_image)}" alt="">` : escapeHtml(getInitial(p.name))}
              ${p.is_online ? '<span class="nvti-chat-online-dot" title="Online"></span>' : ''}
            </div>
            <div class="nvti-chat-room-meta">
              <div class="nvti-chat-room-name">${escapeHtml(p.name)}</div>
              <div class="nvti-chat-room-preview">${escapeHtml(p.student_code || p.class_name)}${p.same_batch ? ' • Your Batch' : ''}</div>
            </div>
            <span class="badge bg-light text-dark border small"><i class="bi bi-chat-dots me-1"></i>Chat</span>
          </button>
        `).join('');

        targetListEl.querySelectorAll('[data-start-dm]').forEach((btn) => {
          btn.addEventListener('click', () => startDm(parseInt(btn.dataset.startDm || '0', 10)));
        });
      } catch (e) {
        targetListEl.innerHTML = '<div class="text-center text-danger small py-3">Failed to load classmates.</div>';
      }
    }

    async function startDm(peerId) {
      if (!peerId) return;
      const fd = new FormData();
      fd.append('peer_id', String(peerId));
      try {
        const data = await apiPost('index.php?page=chat_start_dm', fd);
        if (!data.ok || !data.room) {
          showError(data.error || 'Could not start private chat.');
          return;
        }
        const existingIdx = state.rooms.findIndex((r) => r.id === data.room.id);
        if (existingIdx >= 0) state.rooms[existingIdx] = data.room;
        else state.rooms.push(data.room);

        if (peerModalEl && window.bootstrap && bootstrap.Modal) {
          const inst = bootstrap.Modal.getInstance(peerModalEl);
          if (inst) inst.hide();
        }
        await selectRoom(data.room.id, true);
      } catch (e) {
        showError('Network error starting private chat.');
      }
    }

    async function loadRoomInfo() {
      if (!infoBodyEl || !state.activeRoomId) return;
      infoBodyEl.innerHTML = '<div class="text-center text-muted small py-4">Loading...</div>';
      try {
        const data = await apiGet(`index.php?page=chat_room_info&room_id=${state.activeRoomId}`);
        if (!data.ok) return;
        const members = data.members || [];
        const files = data.shared_files || [];

        if (state.infoTab === 'media') {
          const images = files.filter((f) => f.type === 'image');
          const docs = files.filter((f) => f.type !== 'image');
          let html = '';

          if (images.length) {
            html += `<div class="nvti-chat-section-label px-0">Photos (${images.length})</div><div class="nvti-chat-media-grid">`;
            images.forEach((img) => {
              html += `<img src="${escapeHtml(img.view_url)}" alt="${escapeHtml(img.filename)}" data-info-lb="${escapeHtml(img.view_url)}" data-info-dl="${escapeHtml(img.download_url)}" data-info-title="${escapeHtml(img.filename)}" loading="lazy">`;
            });
            html += '</div>';
          }

          if (docs.length) {
            html += `<div class="nvti-chat-section-label px-0">Documents (${docs.length})</div><div class="d-flex flex-column gap-2">`;
            docs.forEach((d) => {
              html += `
                <a href="${escapeHtml(d.download_url)}" class="d-flex align-items-center gap-2 p-2 rounded-3 border bg-light text-decoration-none text-dark">
                  <i class="bi ${getFileIconClass(d.ext)} fs-5"></i>
                  <div class="min-w-0 flex-grow-1">
                    <div class="small fw-semibold text-truncate">${escapeHtml(d.filename)}</div>
                    <div class="text-muted" style="font-size:0.68rem;">${escapeHtml(d.size_label)} • ${escapeHtml(d.sender_name)}</div>
                  </div>
                  <i class="bi bi-download text-muted"></i>
                </a>
              `;
            });
            html += '</div>';
          }

          if (!images.length && !docs.length) {
            html = '<div class="text-center text-muted small py-5">No files or photos shared in this room yet.</div>';
          }

          infoBodyEl.innerHTML = html;
          infoBodyEl.querySelectorAll('[data-info-lb]').forEach((img) => {
            img.addEventListener('click', () => {
              openLightbox(img.dataset.infoLb, img.dataset.infoTitle, img.dataset.infoDl);
            });
          });
        } else {
          infoBodyEl.innerHTML = `<div class="nvti-chat-section-label px-0">Students (${members.length})</div>` +
            members.map((m) => `
              <div class="d-flex align-items-center gap-2 py-2 border-bottom">
                <div class="nvti-chat-avatar round sm">
                  ${m.profile_image ? `<img src="${escapeHtml(m.profile_image)}" alt="">` : escapeHtml(getInitial(m.name))}
                  ${m.is_online ? '<span class="nvti-chat-online-dot"></span>' : ''}
                </div>
                <div class="min-w-0 flex-grow-1">
                  <div class="small fw-semibold text-truncate">${escapeHtml(m.name)}${m.is_me ? ' <span class="text-muted">(You)</span>' : ''}</div>
                  <div class="text-muted" style="font-size:0.68rem;">${m.is_online ? '<span class="text-success fw-semibold">Online</span>' : escapeHtml(m.student_code || 'Student')}</div>
                </div>
                ${!m.is_me ? `<button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0 px-2" data-info-dm="${m.id}" title="Private chat"><i class="bi bi-chat-dots"></i></button>` : ''}
              </div>
            `).join('');

          infoBodyEl.querySelectorAll('[data-info-dm]').forEach((btn) => {
            btn.addEventListener('click', () => startDm(parseInt(btn.dataset.infoDm || '0', 10)));
          });
        }
      } catch (e) {
        infoBodyEl.innerHTML = '<div class="text-center text-danger small py-3">Failed to load room details.</div>';
      }
    }

    async function doHeartbeat() {
      try {
        const data = await apiGet('index.php?page=chat_heartbeat');
        if (!data.ok) return;
        updateGlobalBadges(data.total_unread);
        const map = data.room_unreads || {};
        let changed = false;
        state.rooms.forEach((r) => {
          const next = parseInt(map[r.id] || 0, 10);
          if (r.unread_count !== next && r.id !== state.activeRoomId) {
            r.unread_count = next;
            changed = true;
          }
        });
        if (changed) renderRooms();
      } catch (e) {
        // Silent background poll
      }
    }

    function schedulePoll() {
      if (state.pollTimer) clearTimeout(state.pollTimer);
      if (document.visibilityState === 'hidden') return;

      const interval = state.isOpen ? POLL_ACTIVE_MS : POLL_IDLE_MS;
      state.pollTimer = setTimeout(async () => {
        if (document.visibilityState === 'hidden') return;
        if (state.isOpen && state.activeRoomId) {
          await fetchRoomMessages(true);
          // Periodically refresh unread counts in other rooms
          if (Date.now() - state.lastRoomInfoAt > 12000) {
            state.lastRoomInfoAt = Date.now();
            await doHeartbeat();
          }
        } else {
          await doHeartbeat();
        }
        schedulePoll();
      }, interval);
    }

    function setWidgetOpen(open) {
      if (mode !== 'widget') return;
      state.isOpen = !!open;
      root.classList.toggle('is-open', state.isOpen);
      if (fab) fab.classList.toggle('is-open', state.isOpen);
      sessionStorage.setItem(STORAGE_WIDGET_OPEN_KEY, state.isOpen ? '1' : '0');

      if (state.isOpen) {
        if (!state.initialized) {
          loadInit(false);
        } else if (state.activeRoomId && !wConvViewEl.classList.contains('d-none')) {
          fetchRoomMessages(true);
        } else {
          loadInit(false);
        }
      }
      schedulePoll();
    }

    // Bind global events
    if (mode === 'widget' && fab) {
      fab.addEventListener('click', () => setWidgetOpen(!state.isOpen));
    }
    if (wCloseBtnEl) {
      wCloseBtnEl.addEventListener('click', () => setWidgetOpen(false));
    }
    if (wBackBtnEl) {
      wBackBtnEl.addEventListener('click', () => {
        state.activeRoomId = 0;
        if (wConvViewEl) wConvViewEl.classList.add('d-none');
        if (wRoomsViewEl) wRoomsViewEl.classList.remove('d-none');
        wBackBtnEl.classList.add('d-none');
        updateRoomHeader();
        loadInit(false);
      });
    }

    // Full-mode mobile back button
    const fullMobileBack = el('[data-full-back]');
    if (fullMobileBack) {
      fullMobileBack.addEventListener('click', () => root.classList.remove('mobile-room-open'));
    }

    // Room filter pills (Full)
    root.querySelectorAll('[data-room-filter]').forEach((btn) => {
      btn.addEventListener('click', () => {
        root.querySelectorAll('[data-room-filter]').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        state.roomFilter = btn.dataset.roomFilter || 'all';
        renderRooms();
      });
    });

    // Widget tabs (Groups / Direct / People)
    root.querySelectorAll('[data-wtab]').forEach((tab) => {
      tab.addEventListener('click', () => {
        root.querySelectorAll('[data-wtab]').forEach((t) => t.classList.remove('active'));
        tab.classList.add('active');
        const val = tab.dataset.wtab || 'group';
        if (val === 'people') {
          if (roomsListEl) roomsListEl.classList.add('d-none');
          if (wPeopleWrapEl) wPeopleWrapEl.classList.remove('d-none');
          loadPeers(wPeopleSearchEl ? wPeopleSearchEl.value : '', wPeopleListEl);
        } else {
          if (wPeopleWrapEl) wPeopleWrapEl.classList.add('d-none');
          if (roomsListEl) roomsListEl.classList.remove('d-none');
          state.roomFilter = val;
          renderRooms();
        }
      });
    });

    if (roomSearchEl) {
      roomSearchEl.addEventListener('input', () => {
        state.roomSearch = roomSearchEl.value || '';
        renderRooms();
      });
    }

    if (wPeopleSearchEl) {
      let t = null;
      wPeopleSearchEl.addEventListener('input', () => {
        clearTimeout(t);
        t = setTimeout(() => loadPeers(wPeopleSearchEl.value, wPeopleListEl), 220);
      });
    }

    // Info drawer toggle (Full)
    const infoToggleBtn = el('[data-info-toggle]');
    const infoCloseBtn = el('[data-info-close]');
    if (infoToggleBtn) {
      infoToggleBtn.addEventListener('click', () => {
        state.infoOpen = !state.infoOpen;
        root.classList.toggle('info-open', state.infoOpen);
        if (state.infoOpen) loadRoomInfo();
      });
    }
    if (infoCloseBtn) {
      infoCloseBtn.addEventListener('click', () => {
        state.infoOpen = false;
        root.classList.remove('info-open');
      });
    }
    root.querySelectorAll('[data-info-tab]').forEach((btn) => {
      btn.addEventListener('click', () => {
        root.querySelectorAll('[data-info-tab]').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        state.infoTab = btn.dataset.infoTab || 'media';
        loadRoomInfo();
      });
    });

    // Full-mode New DM modal
    if (peerModalEl) {
      peerModalEl.addEventListener('show.bs.modal', () => {
        loadPeers(peerSearchEl ? peerSearchEl.value : '', peerListEl);
      });
    }
    if (peerSearchEl) {
      let pt = null;
      peerSearchEl.addEventListener('input', () => {
        clearTimeout(pt);
        pt = setTimeout(() => loadPeers(peerSearchEl.value, peerListEl), 220);
      });
    }

    // Composer events
    if (attachBtnEl && fileInputEl) {
      attachBtnEl.addEventListener('click', () => fileInputEl.click());
      fileInputEl.addEventListener('change', () => {
        if (fileInputEl.files && fileInputEl.files[0]) {
          handleFileSelected(fileInputEl.files[0]);
        }
      });
    }

    if (codeToggleEl) {
      codeToggleEl.addEventListener('click', () => {
        setCodeMode(!state.codeMode);
        if (inputEl) inputEl.focus();
      });
    }

    if (sendBtnEl) {
      sendBtnEl.addEventListener('click', sendMessage);
    }

    if (inputEl) {
      inputEl.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey && !state.codeMode) {
          e.preventDefault();
          sendMessage();
        }
      });
      inputEl.addEventListener('input', () => {
        if (!state.codeMode) {
          inputEl.style.height = 'auto';
          inputEl.style.height = Math.min(inputEl.scrollHeight, 130) + 'px';
        }
      });
      // Paste screenshot directly from clipboard!
      inputEl.addEventListener('paste', (e) => {
        const items = (e.clipboardData || {}).items;
        if (!items) return;
        for (let i = 0; i < items.length; i++) {
          if (items[i].type && items[i].type.startsWith('image/')) {
            const file = items[i].getAsFile();
            if (file) {
              const ext = file.type.split('/')[1] === 'png' ? 'png' : 'jpg';
              const renamed = new File([file], `screenshot_${Date.now()}.${ext}`, { type: file.type });
              handleFileSelected(renamed);
              e.preventDefault();
              break;
            }
          }
        }
      });
    }

    // Close open emoji picker on outside click
    document.addEventListener('click', () => {
      if (state.openPickerMsgId !== 0) {
        state.openPickerMsgId = 0;
        renderMessages('none');
      }
    });

    // Pause polling when tab hidden, resume on focus
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'hidden') {
        if (state.pollTimer) clearTimeout(state.pollTimer);
      } else {
        if (state.isOpen && state.activeRoomId) fetchRoomMessages(true);
        else doHeartbeat();
        schedulePoll();
      }
    });

    // Initial boot
    if (mode === 'full') {
      loadInit(true);
      schedulePoll();
    } else {
      state.roomFilter = 'group';
      doHeartbeat();
      if (sessionStorage.getItem(STORAGE_WIDGET_OPEN_KEY) === '1') {
        setWidgetOpen(true);
      } else {
        schedulePoll();
      }
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    const fullRoot = document.getElementById('nvtiChatApp');
    const widgetRoot = document.getElementById('nvtiChatWidget');
    if (fullRoot) initChatInstance(fullRoot);
    if (widgetRoot) initChatInstance(widgetRoot);
  });
})();
