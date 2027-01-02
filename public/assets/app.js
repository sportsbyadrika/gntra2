(function () {
  'use strict';

  const $ = (s, root) => (root || document).querySelector(s);
  const $$ = (s, root) => Array.from((root || document).querySelectorAll(s));
  const base = document.body.dataset.base || '';
  let csrf = document.body.dataset.csrf || '';
  let lastActivity = Date.now();

  // ---------- menu
  const drawer = $('[data-drawer]');
  const toggle = $('[data-menu-toggle]');
  function setDrawer(open) {
    drawer.classList.toggle('hidden', !open);
    toggle.setAttribute('aria-expanded', String(open));
    (open ? $('button', drawer) : toggle).focus();
  }
  if (drawer && toggle) {
    toggle.addEventListener('click', () => setDrawer(true));
    $$('[data-menu-close]').forEach((b) => b.addEventListener('click', () => setDrawer(false)));
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !drawer.classList.contains('hidden')) setDrawer(false);
    });
  }
  const userMenu = $('.user-menu');
  if (userMenu) {
    document.addEventListener('click', (e) => {
      if (!userMenu.contains(e.target)) userMenu.open = false;
    });
  }

  // ---------- confirmation box for forms with data-confirm
  const box = $('#confirm-box');
  let waiting = null;
  if (box) {
    document.addEventListener('submit', (e) => {
      const form = e.target;
      if (!form.dataset.confirm || form.dataset.confirmed) return;
      e.preventDefault();
      waiting = form;
      $('#confirm-title').textContent = form.dataset.confirm;
      $('#confirm-text').textContent = form.dataset.confirmText || '';
      box.showModal();
    });
    $('[data-confirm-no]').addEventListener('click', () => box.close());
    $('[data-confirm-yes]').addEventListener('click', async () => {
      const form = waiting;
      box.close();
      // Make sure the last typed remark is stored before the assessment is locked.
      if (form.hasAttribute('data-submit-form') && !(await flush())) return;
      form.dataset.confirmed = '1';
      const token = $('[name=_csrf]', form);
      if (token) token.value = csrf;
      form.requestSubmit();
    });
  }

  // ---------- printable report
  const print = $('[data-print]');
  if (print) print.addEventListener('click', () => window.print());

  // ---------- filters submit when a list is changed
  $$('[data-auto-submit]').forEach((form) => {
    form.addEventListener('change', (e) => {
      if (e.target.tagName === 'SELECT') form.requestSubmit();
    });
  });

  // ---------- list of temporary passwords: saved from the page, never stored on the server
  const issued = $('[data-download-issued]');
  if (issued) {
    issued.addEventListener('click', () => {
      const safe = (t) => '"' + (/^[=+\-@]/.test(t) ? "'" + t : t).replace(/"/g, '""') + '"';
      const lines = $$('[data-issued] tr').map((r) => $$('th,td', r).map((c) => safe(c.textContent.trim())).join(','));
      const link = document.createElement('a');
      link.href = URL.createObjectURL(new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv' }));
      link.download = 'team-lead-logins.csv';
      link.click();
      setTimeout(() => URL.revokeObjectURL(link.href), 1000);
    });
  }

  // ---------- exam scores: row totals, and a warning before unsaved marks are lost
  const marks = $('[data-marks]');
  if (marks) {
    const fields = $$('[name^="marks["]', marks);
    const first = fields.map((i) => i.defaultValue).join();
    const rejected = Boolean($('tr.bg-rose-50', marks));
    let unsaved = rejected;
    const total = (row) => {
      const values = $$('[name^="marks["]', row).map((i) => i.value.trim()).filter(Boolean);
      const sum = values.reduce((a, v) => a + Number(v), 0);
      $('[data-row-total]', row).textContent = !values.length ? '' : Number.isNaN(sum) ? '?' : String(Math.round(sum * 100) / 100);
    };
    $$('tbody tr', marks).forEach(total);
    marks.addEventListener('input', (e) => {
      total(e.target.closest('tr'));
      unsaved = rejected || fields.map((i) => i.value).join() !== first;
    });
    // Enter goes to the next box, so that a half-typed page is not saved by mistake.
    marks.addEventListener('keydown', (e) => {
      const at = fields.indexOf(e.target);
      if (e.key !== 'Enter' || at < 0) return;
      e.preventDefault();
      (fields[at + 1] || $('button', marks)).focus();
    });
    marks.addEventListener('submit', () => { unsaved = false; });
    window.addEventListener('beforeunload', (e) => { if (unsaved) e.preventDefault(); });
  }

  // ---------- personnel form
  const person = $('[data-person-form]');
  if (person) {
    const role = $('#role_id');
    const sub = $('#sub_module_id');
    const update = () => {
      const category = ($('[name=category]:checked', person) || {}).value;
      $$('option', role).forEach((o) => {
        if (!o.value) return;
        const allowed = !category || o.dataset[category] === '1';
        o.disabled = !allowed;
        o.hidden = !allowed;
        if (!allowed && o.selected) role.value = '';
      });
      $('[data-agency]').hidden = category === 'on_role';
      $('[data-code-label]').textContent = category === 'on_role' ? 'Employee ID' : 'Empanelment ID';
      const chosen = sub.selectedOptions[0];
      $('[data-lead-name]').textContent = (chosen && chosen.dataset.lead) || 'choose a sub-module';
    };
    person.addEventListener('change', update);
    update();
  }

  // ---------- assessment: every change is saved in order, one at a time
  const sheet = $('[data-assessment]');
  const queue = new Map(); // key -> {path, body}; a newer value replaces an older one
  const timers = new Map();
  let running = null;
  let failed = false;
  let flush = async () => true;

  if (sheet) {
    const state = $('[data-save-state]');
    const retry = $('[data-retry]');
    const show = (text, tone) => {
      state.textContent = text;
      state.className = 'text-xs ' + ({ ok: 'text-emerald-700', bad: 'font-medium text-rose-700' }[tone] || 'text-slate-500');
    };

    const post = async (path, body) => {
      const send = () => fetch(sheet.dataset.assessment + path, {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-Token': csrf },
        body: new URLSearchParams(body),
      });
      let res = await send();
      if (res.status === 401 || res.status === 403) {
        // The user may have signed in again in another tab.
        const t = await fetch(base + '/session/token', { headers: { Accept: 'application/json' } });
        if (t.ok) {
          csrf = (await t.json()).token;
          res = await send();
        }
      }
      const data = await res.json();
      if (!res.ok) throw new Error(data.message || 'Could not save.');
      return data;
    };

    const refresh = (d) => {
      $('[data-answered]').textContent = d.answered;
      $('[data-total]').textContent = d.total === null ? 'Incomplete' : 'Total ' + Number(d.total).toFixed(1) + ', ' + d.grade;
      $('[data-missing]').textContent = d.missing.length ? 'Still needed: ' + d.missing.join(', ') : 'Complete. Check the scores, then submit.';
      $('[data-submit]').disabled = d.missing.length > 0;
      const scores = $$('[data-question]:checked').map((i) => i.value);
      $('[data-evidence-required]').hidden = !scores.some((v) => ['1', '2', '5'].includes(v));
    };

    const work = async () => {
      failed = false;
      retry.classList.add('hidden');
      while (queue.size) {
        const [key, item] = queue.entries().next().value;
        show('Saving...');
        try {
          refresh(await post(item.path, item.body));
          if (queue.get(key) === item) queue.delete(key);
          lastActivity = Date.now();
        } catch (err) {
          failed = true;
          const offline = err instanceof TypeError || err instanceof SyntaxError;
          show('Not saved. ' + (offline ? 'Check the internet connection, then press Retry.' : err.message), 'bad');
          retry.classList.remove('hidden');
          return false;
        }
      }
      show('Saved', 'ok');
      return true;
    };
    const start = () => {
      running = (running || Promise.resolve()).then(() => (queue.size ? work() : !failed));
      return running;
    };
    const add = (key, path, body) => {
      queue.delete(key);
      queue.set(key, { path, body });
      start();
    };

    const saveRemark = (el) => {
      clearTimeout(timers.get(el));
      timers.delete(el);
      add(el.dataset.remark, '/remark', { field: el.dataset.remark, value: el.value });
    };

    sheet.addEventListener('change', (e) => {
      const el = e.target;
      if (el.dataset.question) {
        add('q' + el.dataset.question, '/answer', { number: el.dataset.question, value: el.value });
        if (el.dataset.question === '4') $('[data-integrity]').classList.toggle('hidden', el.value !== '1');
      } else if (el.dataset.remark && (el.tagName === 'SELECT' || timers.has(el))) {
        saveRemark(el);
      }
    });
    sheet.addEventListener('input', (e) => {
      const el = e.target;
      if (!el.dataset.remark || el.tagName === 'SELECT') return;
      show('Typing...');
      clearTimeout(timers.get(el));
      timers.set(el, setTimeout(() => saveRemark(el), 1000));
    });
    retry.addEventListener('click', start);

    flush = async () => {
      Array.from(timers.keys()).forEach(saveRemark);
      await start();
      return queue.size === 0;
    };
    window.addEventListener('beforeunload', (e) => {
      if (queue.size || timers.size) {
        Array.from(timers.keys()).forEach(saveRemark);
        e.preventDefault();
      }
    });
  }

  // ---------- warn before the automatic sign-out
  const idle = $('#idle');
  const limit = Number(document.body.dataset.idle || 0) * 1000;
  if (idle && limit) {
    const stay = async () => {
      try {
        const res = await fetch(base + '/session/keep-alive', { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-Token': csrf } });
        if (!res.ok) return location.reload();
        lastActivity = Date.now();
        idle.close();
      } catch (err) { /* offline: the box stays open */ }
    };
    $('[data-stay]').addEventListener('click', stay);
    setInterval(() => {
      const passed = Date.now() - lastActivity;
      if (passed > limit + 5000 && !queue.size && !timers.size) location.reload();
      else if (passed > limit - 120000 && !idle.open) idle.showModal();
    }, 10000);
  }
})();
