/*
 * sacrament-program-site — admin screens.
 * Plain JavaScript, no inline handlers (the Content Security Policy forbids them).
 */
(function () {
  'use strict';

  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
  var el = function (tag, attrs, kids) {
    var n = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      if (k === 'text') { n.textContent = attrs[k]; } else if (k === 'class') { n.className = attrs[k]; } else if (attrs[k] !== null && attrs[k] !== undefined && attrs[k] !== false) { n.setAttribute(k, attrs[k] === true ? '' : attrs[k]); }
    });
    (kids || []).forEach(function (k) { if (k) { n.appendChild(typeof k === 'string' ? document.createTextNode(k) : k); } });
    return n;
  };

  // --- Toasts (with optional Undo) -----------------------------------------------------
  var toastBox = null;
  function toast(message, undo) {
    if (!toastBox) { toastBox = el('div', { class: 'toasts', 'aria-live': 'polite' }); document.body.appendChild(toastBox); }
    var t = el('div', { class: 'toast' }, [el('span', { text: message })]);
    if (undo) {
      var b = el('button', { type: 'button', class: 'link', text: 'Undo' });
      b.addEventListener('click', function () { undo(); t.remove(); });
      t.appendChild(b);
    }
    toastBox.appendChild(t);
    setTimeout(function () { t.remove(); }, 9000);
  }

  // --- Small shared behaviours --------------------------------------------------------
  var menu = $('.menu-toggle');
  if (menu) {
    menu.addEventListener('click', function () {
      var open = menu.getAttribute('aria-expanded') !== 'true';
      menu.setAttribute('aria-expanded', String(open));
      $('#mainnav').classList.toggle('open', open);
    });
  }

  var dirty = false;
  document.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-confirm], [data-unsaved-check]');
    if (!t) { return; }
    if (t.hasAttribute('data-unsaved-check') && dirty && !window.confirm('You have unsaved changes to this program. Continue without saving them?')) {
      ev.preventDefault();
      return;
    }
    if (t.hasAttribute('data-confirm') && !window.confirm(t.getAttribute('data-confirm'))) { ev.preventDefault(); }
  });
  $$('[data-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      navigator.clipboard.writeText(b.getAttribute('data-copy')).then(function () { toast('Copied.'); });
    });
  });

  // --- Meeting date check: one program per date --------------------------------------
  $$('[data-date-check]').forEach(function (input) {
    var form = input.form;
    var msg = $('[data-date-msg]', form);
    var typeSel = $('[data-type-select]', form);
    var submit = $('[data-create]', form) || $('button[type=submit]', form);
    var check = function () {
      if (!input.value) { return; }
      var url = input.getAttribute('data-check-url') + '?date=' + encodeURIComponent(input.value) + '&except=' + (input.getAttribute('data-except') || 0);
      fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
        msg.textContent = '';
        msg.className = 'full date-msg';
        if (!d.valid) { return; }
        if (d.taken) {
          msg.className = 'full date-msg error';
          msg.appendChild(document.createTextNode('A program for ' + d.label + ' already uses this date. '));
          msg.appendChild(el('a', { href: d.url, text: 'Open that program' }));
          if (submit) { submit.disabled = true; }
          return;
        }
        if (submit) { submit.disabled = false; }
        if (!d.sunday) { msg.textContent = 'Note: this date is not a Sunday.'; }
        if (typeSel && input.hasAttribute('data-auto-type')) {
          typeSel.value = d.firstSunday ? 'fast' : 'regular';
          if (d.firstSunday) { msg.textContent = (msg.textContent ? msg.textContent + ' ' : '') + 'First Sunday: set to Fast and Testimony Meeting.'; }
        }
      }).catch(function () { /* the server checks again on save */ });
    };
    input.addEventListener('change', check);
    if (input.hasAttribute('data-auto-type')) { check(); }
  });

  // --- Program editor -----------------------------------------------------------------
  var dataNode = $('#editor-data');
  var list = $('#items');
  if (dataNode && list) {
    var data = JSON.parse(dataNode.textContent);
    var items = data.items;
    var editable = list.getAttribute('data-editable') === '1';
    var form = $('[data-program-form]');
    var lastFocus = -1;
    var markDirty = function () {
      dirty = true;
      var note = $('[data-dirty-note]');
      if (note) { note.hidden = false; }
    };
    var defaults = {
      hymn: { label: 'Hymn', book: '1985' }, speaker: { label: 'Speaker' }, music: { label: 'Musical Number' },
      prayer: { label: 'Prayer' }, custom: { label: '' }, center: { label: '' }, business: { label: 'Ward Business' },
      sacrament: { label: 'Administration of the Sacrament' }, recitation: { label: data.recitation },
      testimonies: { label: 'Bearing of Testimonies', value: data.testimonyLine }
    };
    var blank = function (type) {
      var d = defaults[type] || {};
      return { type: type, label: d.label || '', value: d.value || '', book: d.book || null, number: null, extra: '' };
    };
    var hymnTitle = function (book, number) {
      var b = data.hymns[book || '1985'] || {};
      return number ? (b[String(number)] || '') : '';
    };

    var field = function (it, key, label, opts) {
      opts = opts || {};
      var input = el(opts.tag || 'input', { type: opts.type || (opts.tag ? null : 'text'), value: opts.tag ? null : (it[key] === null ? '' : it[key]), maxlength: opts.max || 255, placeholder: opts.placeholder || '', disabled: !editable, min: opts.min, inputmode: opts.inputmode });
      input.addEventListener('input', function () {
        it[key] = opts.type === 'number' ? (input.value === '' ? null : parseInt(input.value, 10)) : input.value;
        markDirty();
        if (opts.onInput) { opts.onInput(input); }
      });
      return el('label', { class: 'f f-' + key + (opts.cls ? ' ' + opts.cls : '') }, [el('span', { text: label }), input]);
    };

    var render = function () {
      list.textContent = '';
      items.forEach(function (it, i) {
        var li = el('li', { class: 'item item-' + it.type, 'data-i': i });
        li.appendChild(el('span', { class: 'handle', title: 'Drag to move', 'aria-hidden': 'true', text: '⋮⋮' }));
        li.appendChild(el('span', { class: 'kind', text: data.types[it.type] || it.type }));
        var fields = el('div', { class: 'fields' });
        var t = it.type;
        if (t === 'hymn') {
          fields.appendChild(field(it, 'label', 'Label', { max: 160 }));
          var bookSel = el('select', { disabled: !editable, 'aria-label': 'Hymnbook' });
          Object.keys(data.books).forEach(function (k) { bookSel.appendChild(el('option', { value: k, text: data.books[k], selected: (it.book || '1985') === k })); });
          var titleField = field(it, 'value', 'Title', { placeholder: hymnTitle(it.book, it.number) || 'Title' });
          var titleInput = $('input', titleField);
          var refresh = function () { titleInput.placeholder = hymnTitle(it.book, it.number) || 'Type the title'; };
          bookSel.addEventListener('change', function () { it.book = bookSel.value; refresh(); markDirty(); });
          fields.appendChild(el('label', { class: 'f f-book' }, [el('span', { text: 'Book' }), bookSel]));
          fields.appendChild(field(it, 'number', 'No.', { type: 'number', min: 1, max: 4, inputmode: 'numeric', onInput: refresh }));
          fields.appendChild(titleField);
          if (!it.book) { it.book = '1985'; }
        } else if (t === 'business' || t === 'sacrament') {
          fields.appendChild(field(it, 'label', 'Centered text', { max: 160, cls: 'wide' }));
        } else if (t === 'center') {
          fields.appendChild(field(it, 'value', 'Centered text', { cls: 'wide', placeholder: 'e.g. Primary Christmas Songs' }));
        } else if (t === 'testimonies') {
          fields.appendChild(field(it, 'label', 'Heading', { max: 160 }));
          fields.appendChild(field(it, 'value', 'Line below', { cls: 'wide' }));
        } else if (t === 'music') {
          fields.appendChild(field(it, 'label', 'Label', { max: 160 }));
          fields.appendChild(field(it, 'value', 'Performed by', {}));
          fields.appendChild(field(it, 'extra', 'Piece (optional)', {}));
        } else if (t === 'recitation') {
          fields.appendChild(field(it, 'label', 'Title', { max: 160, cls: 'wide' }));
          fields.appendChild(field(it, 'value', 'Presented by (person, group or empty)', {}));
        } else {
          fields.appendChild(field(it, 'label', t === 'custom' ? 'Left side' : 'Label', { max: 160, placeholder: t === 'custom' ? 'e.g. The Living Christ' : '' }));
          fields.appendChild(field(it, 'value', t === 'custom' ? 'Right side' : 'Name', {}));
        }
        li.appendChild(fields);
        if (editable) {
          var act = el('div', { class: 'item-actions' });
          var btn = function (txt, label, fn, disabled) {
            var b = el('button', { type: 'button', class: 'btn small', 'aria-label': label, title: label, text: txt, disabled: disabled });
            b.addEventListener('click', fn);
            act.appendChild(b);
          };
          btn('▲', 'Move up', function () { move(i, i - 1); }, i === 0);
          btn('▼', 'Move down', function () { move(i, i + 1); }, i === items.length - 1);
          btn('⧉', 'Duplicate', function () { items.splice(i + 1, 0, JSON.parse(JSON.stringify(it))); markDirty(); render(); focusItem(i + 1); });
          btn('✕', 'Delete', function () {
            var removed = items.splice(i, 1)[0];
            markDirty();
            render();
            toast('Deleted “' + (removed.label || removed.value || data.types[removed.type]) + '”.', function () { items.splice(i, 0, removed); render(); focusItem(i); });
          });
          li.appendChild(act);
        }
        li.addEventListener('focusin', function () { lastFocus = i; });
        list.appendChild(li);
      });
    };
    var focusItem = function (i) {
      var li = $('li[data-i="' + i + '"]', list);
      if (li) { var f = $('input, select', li); if (f) { f.focus(); } }
    };
    var move = function (from, to) {
      if (to < 0 || to >= items.length) { return; }
      items.splice(to, 0, items.splice(from, 1)[0]);
      markDirty();
      render();
      var b = $('li[data-i="' + to + '"] .item-actions button:' + (to < from ? 'first-child' : 'nth-child(2)'), list);
      if (b && !b.disabled) { b.focus(); } else { focusItem(to); }
    };

    // Drag to reorder with the ⋮⋮ handle. Pointer events work with a mouse, a pen and touch screens.
    var drag = null;
    var clearMarks = function () { $$('li.drop-before, li.drop-after', list).forEach(function (n) { n.classList.remove('drop-before', 'drop-after'); }); };
    list.addEventListener('pointerdown', function (ev) {
      var handle = ev.target.closest('.handle');
      if (!handle || !editable) { return; }
      var li = handle.closest('li.item');
      ev.preventDefault();
      handle.setPointerCapture(ev.pointerId);
      drag = { from: parseInt(li.getAttribute('data-i'), 10), to: null, li: li };
      li.classList.add('dragging');
    });
    list.addEventListener('pointermove', function (ev) {
      if (!drag) { return; }
      clearMarks();
      var rows = $$('li.item', list);
      var to = rows.length;
      for (var k = 0; k < rows.length; k++) {
        var r = rows[k].getBoundingClientRect();
        if (ev.clientY < r.top + r.height / 2) { to = k; break; }
      }
      drag.to = to;
      if (to < rows.length) { rows[to].classList.add('drop-before'); } else { rows[rows.length - 1].classList.add('drop-after'); }
    });
    var endDrag = function () {
      if (!drag) { return; }
      var d = drag;
      drag = null;
      clearMarks();
      d.li.classList.remove('dragging');
      if (d.to === null) { return; }
      var to = d.to > d.from ? d.to - 1 : d.to;
      if (to !== d.from) { move(d.from, to); }
    };
    list.addEventListener('pointerup', endDrag);
    list.addEventListener('pointercancel', function () { if (drag) { drag.to = null; } endDrag(); });

    $$('[data-add]').forEach(function (b) {
      b.addEventListener('click', function () {
        var at = lastFocus >= 0 ? lastFocus + 1 : items.length;
        items.splice(at, 0, blank(b.getAttribute('data-add')));
        markDirty();
        render();
        focusItem(at);
        lastFocus = at;
      });
    });

    var typeSel = $('[data-type-select]', form);
    if (typeSel) {
      typeSel.addEventListener('change', function () {
        if (typeSel.value === 'fast' && !items.some(function (it) { return it.type === 'testimonies'; })) {
          var at = items.findIndex(function (it) { return it.type === 'recitation'; });
          at = at >= 0 ? at + 1 : Math.max(0, items.length - 2);
          items.splice(at, 0, blank('testimonies'));
          render();
          toast('Added a “Bearing of Testimonies” row. Remove the speakers you no longer need.', function () { items.splice(at, 1); render(); });
        }
      });
    }

    if (form) {
      form.addEventListener('input', function (ev) { if (!list.contains(ev.target)) { markDirty(); } });
      form.addEventListener('change', function (ev) { if (!list.contains(ev.target)) { markDirty(); } });
      $$('[data-after]', form).forEach(function (b) { b.addEventListener('click', function () { form.elements.after.value = b.getAttribute('data-after'); }); });
      form.addEventListener('submit', function () { $('#items_json').value = JSON.stringify(items); dirty = false; });
    }
    window.addEventListener('beforeunload', function (ev) { if (dirty) { ev.preventDefault(); ev.returnValue = ''; } });
    render();
  }

  // --- Announcements: Quill editors and photo consent ---------------------------------
  if (window.Quill) {
    $$('[data-quill]').forEach(function (node) {
      // Stored HTML uses class="align-center"; Quill expects ql-align-center.
      $$('.align-center', node).forEach(function (n) { n.classList.remove('align-center'); n.classList.add('ql-align-center'); });
      var readOnly = node.hasAttribute('data-readonly');
      var q = new window.Quill(node, {
        theme: 'snow',
        readOnly: readOnly,
        modules: { toolbar: readOnly ? false : [['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['link'], [{ align: [] }], ['clean']] },
        formats: ['bold', 'italic', 'underline', 'list', 'link', 'align']
      });
      var f = node.closest('form');
      var hidden = f.elements.body_html;
      f.addEventListener('submit', function () { hidden.value = q.root.innerHTML; });
    });
  }
  $$('[data-photo]').forEach(function (input) {
    var box = $('[data-consent]', input.closest('form'));
    input.addEventListener('change', function () {
      var has = input.files && input.files.length > 0;
      box.hidden = !has;
      $('input', box).required = has;
      if (has && input.files[0].size > (parseInt(input.getAttribute('data-max'), 10) || 10485760)) {
        toast('That photo is larger than this server accepts. Choose a smaller one.');
        input.value = '';
        box.hidden = true;
        $('input', box).required = false;
      }
    });
  });

  // --- Editable row lists (missionaries) ----------------------------------------------
  $$('[data-rows-form]').forEach(function (form) {
    var body = $('[data-rows]', form);
    var tpl = $('[data-template]', body);
    var next = $$('tr', body).length + 1;
    tpl.remove();
    var add = function () {
      var row = tpl.cloneNode(true);
      row.removeAttribute('data-template');
      row.hidden = false;
      $$('input', row).forEach(function (i) { i.name = i.name.replace(/rows\[\d+\]/, 'rows[' + (next) + ']'); });
      next += 1;
      body.appendChild(row);
      $('input', row).focus();
    };
    $('[data-add-row]', form).addEventListener('click', add);
    body.addEventListener('click', function (ev) {
      var b = ev.target.closest('button');
      if (!b) { return; }
      var row = b.closest('tr');
      if (b.hasAttribute('data-remove')) {
        var after = row.nextSibling;
        row.remove();
        toast('Row removed. Save to keep the change.', function () { body.insertBefore(row, after); });
      } else if (b.hasAttribute('data-up') && row.previousElementSibling) {
        body.insertBefore(row, row.previousElementSibling);
      } else if (b.hasAttribute('data-down') && row.nextElementSibling) {
        body.insertBefore(row.nextElementSibling, row);
      }
    });
    if (!$$('tr', body).length) { add(); }
  });

  // --- Leadership: extra people for a calling, custom callings ------------------------
  $$('[data-leader-form]').forEach(function (form) {
    var next = 100000;
    form.addEventListener('click', function (ev) {
      var b = ev.target.closest('[data-add-same]');
      if (!b) { return; }
      var row = b.closest('.leader-row');
      var copy = row.cloneNode(true);
      $('[data-add-same]', copy).remove();
      $$('input', copy).forEach(function (i) { i.name = i.name.replace(/rows\[\d+\]/, 'rows[' + next + ']'); if (i.type !== 'hidden') { i.value = ''; } });
      next += 1;
      var last = row;
      while (last.nextElementSibling && last.nextElementSibling.getAttribute('data-calling') === row.getAttribute('data-calling')) { last = last.nextElementSibling; }
      last.parentNode.insertBefore(copy, last.nextSibling);
      $('input:not([type=hidden])', copy).focus();
    });
    var box = $('[data-custom-rows]', form);
    var tpl = $('[data-template]', box);
    tpl.remove();
    $('[data-add-custom]', form).addEventListener('click', function () {
      var row = tpl.cloneNode(true);
      row.removeAttribute('data-template');
      row.hidden = false;
      $$('input, select', row).forEach(function (i) { i.name = i.name.replace(/rows\[\d+\]/, 'rows[' + next + ']'); });
      next += 1;
      box.appendChild(row);
      $('input', row).focus();
    });
  });

  // --- Unit type: a district has only branches ---------------------------------------
  $$('[data-unit-pair]').forEach(function (box) {
    var unit = $('select[name=unit_type]', box);
    var parent = $('select[name=parent_type]', box);
    var sync = function () {
      var district = parent.value === 'district';
      if (district) { unit.value = 'branch'; }
      $('option[value=ward]', unit).disabled = district;
    };
    parent.addEventListener('change', sync);
    sync();
  });

  // --- Keep the session alive while someone is typing --------------------------------
  // The server signs people out after 30 quiet minutes. Writing a long program is not quiet,
  // so say hello every 5 minutes, but only if there was typing or clicking since last time.
  var ping = document.body.getAttribute('data-ping');
  if (ping) {
    var active = false;
    var warned = false;
    ['input', 'pointerdown', 'keydown'].forEach(function (n) { document.addEventListener(n, function () { active = true; }, { passive: true }); });
    setInterval(function () {
      if (!active) { return; }
      active = false;
      fetch(ping, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) {
        if ((r.redirected || !r.ok) && !warned) {
          warned = true;
          toast('You have been signed out. Copy anything you have not saved, then sign in again.');
        }
      }).catch(function () { /* offline: try again next time */ });
    }, 5 * 60 * 1000);
  }

  // --- Email settings: show SMTP fields only when SMTP is chosen ---------------------
  var mailForm = $('[data-mail-form]');
  if (mailForm) {
    var smtpBox = $('[data-smtp]', mailForm);
    var sync = function () { smtpBox.hidden = !$('input[name=mail_method][value=smtp]', mailForm).checked; };
    $$('input[name=mail_method]', mailForm).forEach(function (r) { r.addEventListener('change', sync); });
    sync();
  }
})();
