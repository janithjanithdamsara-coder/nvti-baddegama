/**
 * NVTI Baddegama — Online MCQ & CBT Quiz System JS
 * Handles Quiz Builder (Timed/Untimed toggles, Question Types, Edit-in-place)
 * and Student Exam Runner (Live Timer, Auto-Save, Flagging, Navigator, Tab-Switch Logging).
 */
(function () {
  'use strict';

  /* =====================================================================
     1. TIMER MODE TOGGLE (Works on Create & Edit Quiz Modals)
     ===================================================================== */
  function bindTimerModeToggles() {
    document.querySelectorAll('[data-timer-toggle-group]').forEach(function (group) {
      const targetId = group.getAttribute('data-timer-target');
      const wrap = targetId ? document.getElementById(targetId) : null;
      const input = wrap ? wrap.querySelector('input[name="time_limit_minutes"]') : null;

      function sync() {
        const checked = group.querySelector('input[name="is_timed"]:checked');
        const isTimed = checked && checked.value === '1';
        if (wrap) wrap.classList.toggle('d-none', !isTimed);
        if (input) input.required = isTimed;
      }

      group.querySelectorAll('input[name="is_timed"]').forEach(function (r) {
        r.addEventListener('change', sync);
      });
      sync();
    });
  }

  /* =====================================================================
     2. QUIZ BUILDER QUESTION TYPE SWITCHER & EDIT POPULATOR
     ===================================================================== */
  function initQuizBuilder() {
    const form = document.getElementById('quizQuestionForm');
    if (!form) return;

    const typeSel = document.getElementById('qTypeSelect');
    const codeWrap = document.getElementById('qCodeWrap');
    const optsWrap = document.getElementById('qOptionsWrap');
    const tfWrap = document.getElementById('qTfWrap');
    const shortWrap = document.getElementById('qShortWrap');
    const formTitle = document.getElementById('qFormHeading');
    const qIdInput = document.getElementById('qEditId');
    const cancelBtn = document.getElementById('qCancelEditBtn');
    const existingImgWrap = document.getElementById('qExistingImgWrap');
    const existingImgPreview = document.getElementById('qExistingImgPreview');
    const removeImgChk = document.getElementById('qRemoveImgChk');

    function syncTypeUI() {
      const t = typeSel.value;
      const isChoice = (t === 'mcq' || t === 'multi_select' || t === 'code_mcq');
      const isMulti = (t === 'multi_select');

      if (codeWrap) codeWrap.classList.toggle('d-none', t !== 'code_mcq');
      if (optsWrap) optsWrap.classList.toggle('d-none', !isChoice);
      if (tfWrap) tfWrap.classList.toggle('d-none', t !== 'true_false');
      if (shortWrap) shortWrap.classList.toggle('d-none', t !== 'short_answer');

      // Show single radio vs multi checkbox markers
      form.querySelectorAll('.js-corr-single-wrap').forEach(function (el) {
        el.classList.toggle('d-none', !isChoice || isMulti);
      });
      form.querySelectorAll('.js-corr-multi-wrap').forEach(function (el) {
        el.classList.toggle('d-none', !isMulti);
      });
    }

    if (typeSel) {
      typeSel.addEventListener('change', syncTypeUI);
      syncTypeUI();
    }

    function resetBuilderForm() {
      form.reset();
      if (qIdInput) qIdInput.value = '0';
      if (formTitle) formTitle.innerHTML = '<i class="bi bi-plus-circle-fill text-danger me-2"></i>Add New Question';
      if (cancelBtn) cancelBtn.classList.add('d-none');
      if (existingImgWrap) existingImgWrap.classList.add('d-none');
      if (removeImgChk) removeImgChk.checked = false;
      syncTypeUI();
    }

    if (cancelBtn) {
      cancelBtn.addEventListener('click', resetBuilderForm);
    }

    document.querySelectorAll('.js-edit-question').forEach(function (btn) {
      btn.addEventListener('click', function () {
        let q;
        try {
          q = JSON.parse(btn.getAttribute('data-question') || '{}');
        } catch (e) {
          return;
        }
        resetBuilderForm();
        if (qIdInput) qIdInput.value = String(q.id || 0);
        if (formTitle) formTitle.innerHTML = '<i class="bi bi-pencil-square text-primary me-2"></i>Edit Question #' + (q.display_num || q.id);
        if (cancelBtn) cancelBtn.classList.remove('d-none');

        if (typeSel) typeSel.value = q.question_type || 'mcq';
        syncTypeUI();

        const qTextEl = form.querySelector('[name="question_text"]');
        if (qTextEl) qTextEl.value = q.question_text || '';
        const marksEl = form.querySelector('[name="marks"]');
        if (marksEl) marksEl.value = q.marks || 1;
        const expEl = form.querySelector('[name="explanation"]');
        if (expEl) expEl.value = q.explanation || '';
        const bankEl = form.querySelector('[name="in_question_bank"]');
        if (bankEl) bankEl.checked = (parseInt(q.in_question_bank || 0, 10) === 1);

        const codeLangEl = form.querySelector('[name="code_lang"]');
        if (codeLangEl && q.code_lang) codeLangEl.value = q.code_lang;
        const codeEl = form.querySelector('[name="code_snippet"]');
        if (codeEl) codeEl.value = q.code_snippet || '';

        const opts = Array.isArray(q.options) ? q.options : [];
        const corr = Array.isArray(q.correct_answers) ? q.correct_answers : [];

        opts.forEach(function (o) {
          const optInput = form.querySelector('[name="options[' + o.key + ']"]');
          if (optInput) optInput.value = o.text || '';
        });

        if (q.question_type === 'multi_select') {
          corr.forEach(function (ck) {
            const cb = form.querySelector('[name="correct_multi[]"][value="' + ck + '"]');
            if (cb) cb.checked = true;
          });
        } else if (q.question_type === 'true_false') {
          const tf = corr[0] === 'F' ? 'F' : 'T';
          const rb = form.querySelector('[name="correct_tf"][value="' + tf + '"]');
          if (rb) rb.checked = true;
        } else if (q.question_type === 'short_answer') {
          const sa = form.querySelector('[name="correct_short"]');
          if (sa) sa.value = corr.join(', ');
        } else {
          const ck = corr[0] || 'A';
          const rb = form.querySelector('[name="correct_single"][value="' + ck + '"]');
          if (rb) rb.checked = true;
        }

        if (q.image_path && existingImgWrap && existingImgPreview) {
          existingImgPreview.src = 'index.php?page=quiz_image&id=' + q.id;
          existingImgWrap.classList.remove('d-none');
        }

        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    });

    // Check-all button inside Question Bank modal
    const bankCheckAll = document.getElementById('bankCheckAll');
    if (bankCheckAll) {
      bankCheckAll.addEventListener('change', function () {
        document.querySelectorAll('.js-bank-check').forEach(function (cb) {
          cb.checked = bankCheckAll.checked;
        });
      });
    }
  }

  /* =====================================================================
     3. STUDENT CBT / GOOGLE FORMS EXAM RUNNER
     ===================================================================== */
  function initQuizRunner() {
    const root = document.getElementById('nvtiQuizRunner');
    if (!root) return;

    const attemptId = parseInt(root.dataset.attemptId || '0', 10);
    const csrfToken = root.dataset.csrf || '';
    const trackTabs = root.dataset.trackTabs === '1';
    const isTimed = root.dataset.isTimed === '1';
    let remaining = (root.dataset.remaining !== '' && root.dataset.remaining !== undefined)
      ? parseInt(root.dataset.remaining, 10)
      : null;

    const timerEl = document.getElementById('quizCountdownPill');
    const timerTextEl = document.getElementById('quizCountdownText');
    const saveStatusEl = document.getElementById('quizSaveStatus');
    const tabBadgeEl = document.getElementById('quizTabWarningBadge');
    const tabCountEl = document.getElementById('quizTabWarningCount');
    const submitForm = document.getElementById('quizSubmitForm');
    const autoSubmitFlag = document.getElementById('quizAutoSubmitInput');
    const answeredCountEl = document.getElementById('quizAnsweredCount');
    const progressBarEl = document.getElementById('quizProgressBar');
    const modalSummaryEl = document.getElementById('quizSubmitSummary');

    const questionCards = Array.from(root.querySelectorAll('.gf-question-card'));
    const totalQuestions = questionCards.length;
    let isSubmitting = false;

    function formatTime(sec) {
      const s = Math.max(0, sec);
      const h = Math.floor(s / 3600);
      const m = Math.floor((s % 3600) / 60);
      const rem = s % 60;
      const pad = (n) => (n < 10 ? '0' + n : String(n));
      return h > 0 ? (pad(h) + ':' + pad(m) + ':' + pad(rem)) : (pad(m) + ':' + pad(rem));
    }

    function getSelectedAnswersForCard(card) {
      const qType = card.dataset.qtype || 'mcq';
      if (qType === 'short_answer') {
        const inp = card.querySelector('.js-short-answer');
        const v = inp ? inp.value.trim() : '';
        return v !== '' ? [v] : [];
      }
      if (qType === 'multi_select') {
        return Array.from(card.querySelectorAll('input[type="checkbox"].js-answer-input:checked')).map((c) => c.value);
      }
      const checked = card.querySelector('input[type="radio"].js-answer-input:checked');
      return checked ? [checked.value] : [];
    }

    function updateProgressAndNav() {
      let answeredCount = 0;
      let flaggedCount = 0;

      questionCards.forEach(function (card) {
        const qid = card.dataset.qid;
        const navBtn = document.querySelector('.quiz-nav-btn[data-qid="' + qid + '"]');
        const isAns = getSelectedAnswersForCard(card).length > 0;
        const isFlag = card.dataset.flagged === '1';

        if (isAns) answeredCount++;
        if (isFlag) flaggedCount++;

        card.classList.toggle('is-answered', isAns && !isFlag);
        card.classList.toggle('is-flagged', isFlag);

        if (navBtn) {
          navBtn.classList.toggle('answered', isAns);
          navBtn.classList.toggle('flagged', isFlag);
        }
      });

      const pct = totalQuestions > 0 ? Math.round((answeredCount / totalQuestions) * 100) : 0;
      if (answeredCountEl) answeredCountEl.textContent = answeredCount + ' / ' + totalQuestions;
      if (progressBarEl) progressBarEl.style.width = pct + '%';

      const unanswered = totalQuestions - answeredCount;
      if (modalSummaryEl) {
        modalSummaryEl.innerHTML =
          '<div class="row text-center g-2">' +
            '<div class="col-4"><div class="p-2 rounded bg-success-subtle text-success fw-bold fs-5">' + answeredCount + '</div><small class="text-muted">Answered</small></div>' +
            '<div class="col-4"><div class="p-2 rounded bg-secondary-subtle text-secondary fw-bold fs-5">' + unanswered + '</div><small class="text-muted">Unanswered</small></div>' +
            '<div class="col-4"><div class="p-2 rounded bg-warning-subtle text-warning-emphasis fw-bold fs-5">' + flaggedCount + '</div><small class="text-muted">Flagged</small></div>' +
          '</div>' +
          (unanswered > 0 ? '<div class="alert alert-warning small py-2 mt-3 mb-0"><i class="bi bi-exclamation-triangle-fill me-1"></i>You still have <strong>' + unanswered + '</strong> unanswered question(s).</div>' : '');
      }
    }

    function setSaveStatus(text, cls) {
      if (!saveStatusEl) return;
      saveStatusEl.className = 'small ' + (cls || 'text-muted');
      saveStatusEl.innerHTML = text;
    }

    async function saveDraft(card) {
      const qid = card.dataset.qid;
      const answers = getSelectedAnswersForCard(card);
      const isFlagged = card.dataset.flagged === '1' ? '1' : '0';

      const fd = new FormData();
      fd.append('csrf_token', csrfToken);
      fd.append('attempt_id', String(attemptId));
      fd.append('question_id', String(qid));
      fd.append('is_flagged', isFlagged);
      answers.forEach(function (val) { fd.append('answers[]', val); });

      setSaveStatus('<i class="bi bi-arrow-repeat me-1"></i>Saving...', 'text-primary');
      try {
        const resp = await fetch('index.php?page=quiz_save_answer', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'X-CSRF-Token': csrfToken },
          body: fd,
        });
        const data = await resp.json();
        if (data.expired) {
          isSubmitting = true;
          window.location.href = 'index.php?page=quiz_result&attempt=' + attemptId;
          return;
        }
        if (data.ok) {
          setSaveStatus('<i class="bi bi-cloud-check-fill me-1"></i>Saved ' + (data.saved_at || ''), 'text-success');
        } else {
          setSaveStatus('<i class="bi bi-exclamation-circle me-1"></i>Save issue', 'text-danger');
        }
      } catch (e) {
        setSaveStatus('<i class="bi bi-wifi-off me-1"></i>Offline — retrying on next change', 'text-warning-emphasis');
      }
    }

    // Bind choice inputs
    questionCards.forEach(function (card) {
      card.querySelectorAll('.js-answer-input').forEach(function (inp) {
        inp.addEventListener('change', function () {
          updateProgressAndNav();
          saveDraft(card);
        });
      });

      const shortInp = card.querySelector('.js-short-answer');
      if (shortInp) {
        let debounce = null;
        shortInp.addEventListener('input', function () {
          updateProgressAndNav();
          clearTimeout(debounce);
          debounce = setTimeout(function () { saveDraft(card); }, 450);
        });
      }

      const flagBtn = card.querySelector('.js-flag-btn');
      if (flagBtn) {
        flagBtn.addEventListener('click', function () {
          const next = card.dataset.flagged === '1' ? '0' : '1';
          card.dataset.flagged = next;
          flagBtn.classList.toggle('btn-warning', next === '1');
          flagBtn.classList.toggle('btn-outline-secondary', next !== '1');
          flagBtn.innerHTML = next === '1'
            ? '<i class="bi bi-flag-fill me-1"></i>Flagged'
            : '<i class="bi bi-flag me-1"></i>Flag';
          updateProgressAndNav();
          saveDraft(card);
        });
      }
    });

    // Question Navigator click -> smooth scroll
    document.querySelectorAll('.quiz-nav-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const qid = btn.dataset.qid;
        const card = root.querySelector('.gf-question-card[data-qid="' + qid + '"]');
        if (card) card.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    });

    // Live Countdown Timer (ONLY when quiz is timed & remaining !== null)
    if (isTimed && remaining !== null && !Number.isNaN(remaining) && timerTextEl) {
      function tick() {
        if (isSubmitting) return;
        timerTextEl.textContent = formatTime(remaining);
        if (timerEl) {
          timerEl.classList.toggle('warning', remaining <= 300 && remaining > 60);
          timerEl.classList.toggle('danger', remaining <= 60);
        }
        if (remaining <= 0) {
          isSubmitting = true;
          if (autoSubmitFlag) autoSubmitFlag.value = '1';
          if (submitForm) submitForm.submit();
          return;
        }
        remaining--;
        setTimeout(tick, 1000);
      }
      tick();
    }

    // Tab-switch anti-cheat detector
    if (trackTabs) {
      document.addEventListener('visibilitychange', async function () {
        if (document.visibilityState === 'hidden' && !isSubmitting) {
          const fd = new FormData();
          fd.append('csrf_token', csrfToken);
          fd.append('attempt_id', String(attemptId));
          try {
            const resp = await fetch('index.php?page=quiz_log_violation', {
              method: 'POST',
              credentials: 'same-origin',
              headers: { 'X-CSRF-Token': csrfToken },
              body: fd,
            });
            const data = await resp.json();
            if (data.ok && tabBadgeEl && tabCountEl) {
              tabCountEl.textContent = String(data.tab_switches || 0);
              tabBadgeEl.classList.remove('d-none');
            }
          } catch (e) {
            // silent
          }
        }
      });
    }

    // Warn before accidental page unload (unless submitting)
    window.addEventListener('beforeunload', function (e) {
      if (!isSubmitting) {
        e.preventDefault();
        e.returnValue = '';
      }
    });

    if (submitForm) {
      submitForm.addEventListener('submit', function () {
        isSubmitting = true;
      });
    }

    updateProgressAndNav();
  }

  document.addEventListener('DOMContentLoaded', function () {
    bindTimerModeToggles();
    initQuizBuilder();
    initQuizRunner();
  });
})();
