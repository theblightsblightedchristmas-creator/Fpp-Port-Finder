<style>
#pf { max-width: 1100px; }
#pf h2 { margin-top: 0; }
#pf .pf-card { border: 1px solid #ccc; border-radius: 8px; padding: 14px; margin-bottom: 18px; }
#pf input[type=text], #pf input[type=number], #pf textarea { padding: 6px 8px; border: 1px solid #aaa; border-radius: 4px; }
#pf #pf-q { width: 100%; max-width: 520px; font-size: 1.2em; }
#pf table { border-collapse: collapse; width: 100%; margin-top: 10px; }
#pf th, #pf td { border-bottom: 1px solid #ddd; padding: 6px 8px; text-align: left; vertical-align: middle; }
#pf th { background: rgba(120,60,200,.12); }
#pf .pf-port { font-weight: bold; color: #6a2fd0; }
#pf .pf-muted { color: #888; font-size: .9em; }
#pf td input { width: 100%; box-sizing: border-box; }
#pf button { margin-right: 6px; }
#pf .pf-pill { display:inline-block; padding:1px 8px; border-radius:10px; font-size:.8em; background:#2b6cff22; }
</style>

<div id="pf">
<h2>Port Finder</h2>

<div class="pf-card">
  <input type="text" id="pf-q" placeholder="Type a prop name (e.g. Mega Tree) or a channel number (e.g. 3439)" autofocus>
  <div class="pf-muted" id="pf-status">Loading…</div>
  <table id="pf-results"><thead><tr><th>Prop</th><th>Controller</th><th>Port</th><th>Channels</th><th>Source</th></tr></thead><tbody></tbody></table>
</div>

<div class="pf-card">
  <h3>My Props (controller &amp; port list)</h3>
  <p class="pf-muted">FPP only knows ports on <i>its own</i> outputs. For Falcon, Kulp, LOR and other remote controllers, list them here (or import from CSV below). Start channel is 1-based like xLights; leave start/count at 0 if you only want a name&rarr;port lookup.</p>
  <table id="pf-props"><thead><tr><th>Prop</th><th>Controller</th><th>Port</th><th>Start ch</th><th>Channels</th><th>Notes</th><th></th></tr></thead><tbody></tbody></table>
  <p style="margin-top:10px">
    <button class="buttons" onclick="pfAddRow()">+ Add prop</button>
    <button class="buttons" onclick="pfSave()">Save</button>
    <span id="pf-saved" class="pf-muted"></span>
  </p>
</div>

<div class="pf-card">
  <h3>Import from CSV</h3>
  <p class="pf-muted">Paste or load a CSV / tab-separated table (for example an xLights models export saved as CSV). Columns are matched by header: name/model, controller, port/connection, start, end, channels/count. Imported rows are added to My Props &mdash; press Save afterwards.</p>
  <input type="file" id="pf-file" accept=".csv,.txt,.tsv"><br><br>
  <textarea id="pf-paste" rows="5" style="width:100%;max-width:700px" placeholder="Name,Controller,Port,Start Channel,End Channel"></textarea><br>
  <button class="buttons" onclick="pfImport()">Import</button>
  <span id="pf-import-msg" class="pf-muted"></span>
</div>
</div>

<script>
(function () {
  var API = 'plugin.php?plugin=fpp-PortFinder&page=api.php&nopage=1';
  var S = { models: [], local: [], props: [] };

  function el(t, txt, cls) { var e = document.createElement(t); if (txt !== undefined) e.textContent = txt; if (cls) e.className = cls; return e; }

  function load() {
    fetch(API + '&action=auto').then(function (r) { return r.json(); }).then(function (d) {
      S.models = d.models || []; S.local = d.local || []; S.props = d.props || [];
      document.getElementById('pf-status').textContent =
        S.models.length + ' FPP models, ' + S.local.length + ' local pixel strings, ' + S.props.length + ' saved props.';
      renderProps(); search();
    }).catch(function (e) { document.getElementById('pf-status').textContent = 'Could not load: ' + e; });
  }

  // Build one flat list of lookup entries
  function entries() {
    var out = [];
    S.props.forEach(function (p) {
      var s = +p.start || 0, c = +p.count || 0;
      out.push({ name: p.name, controller: p.controller, port: p.port, start: s, end: c ? s + c - 1 : 0, src: 'My Props', notes: p.notes });
    });
    S.local.forEach(function (l) {
      out.push({ name: l.name || '(unnamed string)', controller: l.controller, port: l.port, start: l.start, end: l.start + l.count - 1, src: 'FPP port' });
    });
    S.models.forEach(function (m) {
      var end = m.start + m.count - 1;
      var hits = S.local.filter(function (l) { return l.start <= end && (l.start + l.count - 1) >= m.start; });
      var ports = hits.map(function (h) { return h.port; }).filter(function (v, i, a) { return a.indexOf(v) === i; });
      out.push({ name: m.name, controller: hits.length ? hits[0].controller : '', port: ports.join(', '), start: m.start, end: end, src: 'FPP model' });
    });
    return out;
  }

  function search() {
    var q = document.getElementById('pf-q').value.trim().toLowerCase();
    var tb = document.querySelector('#pf-results tbody'); tb.innerHTML = '';
    var all = entries(), res;
    if (!q) { res = all.filter(function (e) { return e.src === 'My Props'; }); }
    else if (/^\d+$/.test(q)) {
      var n = parseInt(q, 10);
      res = all.filter(function (e) { return e.start && e.start <= n && e.end >= n; });
    } else {
      res = all.filter(function (e) { return (e.name + ' ' + e.controller + ' ' + e.port).toLowerCase().indexOf(q) >= 0; });
    }
    if (!res.length) {
      var tr = el('tr'); var td = el('td', q ? 'No match. Add it under My Props below.' : 'Start typing to search.', 'pf-muted'); td.colSpan = 5; tr.appendChild(td); tb.appendChild(tr); return;
    }
    res.slice(0, 300).forEach(function (e) {
      var tr = el('tr');
      var nameTd = el('td', e.name); if (e.notes) { nameTd.appendChild(el('div', e.notes, 'pf-muted')); }
      tr.appendChild(nameTd);
      tr.appendChild(el('td', e.controller || '—'));
      tr.appendChild(el('td', e.port || '—', 'pf-port'));
      tr.appendChild(el('td', e.start ? (e.start + (e.end ? ' – ' + e.end : '')) : '—'));
      var s = el('td'); s.appendChild(el('span', e.src, 'pf-pill')); tr.appendChild(s);
      tb.appendChild(tr);
    });
  }

  function renderProps() {
    var tb = document.querySelector('#pf-props tbody'); tb.innerHTML = '';
    S.props.forEach(function (p, i) {
      var tr = el('tr');
      [['name', 'text'], ['controller', 'text'], ['port', 'text'], ['start', 'number'], ['count', 'number'], ['notes', 'text']].forEach(function (f) {
        var td = el('td'), inp = el('input'); inp.type = f[1]; inp.value = p[f[0]] === undefined ? '' : p[f[0]];
        if (f[1] === 'number') inp.min = 0;
        inp.addEventListener('input', function () { p[f[0]] = f[1] === 'number' ? (parseInt(inp.value, 10) || 0) : inp.value; search(); });
        td.appendChild(inp); tr.appendChild(td);
      });
      var del = el('td'), b = el('button', '✕', 'buttons'); b.title = 'Remove';
      b.addEventListener('click', function () { S.props.splice(i, 1); renderProps(); search(); });
      del.appendChild(b); tr.appendChild(del); tb.appendChild(tr);
    });
  }

  window.pfAddRow = function () { S.props.push({ name: '', controller: '', port: '', start: 0, count: 0, notes: '' }); renderProps(); };

  window.pfSave = function () {
    var msg = document.getElementById('pf-saved'); msg.textContent = 'Saving…';
    fetch(API + '&action=save', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ props: S.props }) })
      .then(function (r) { return r.json(); })
      .then(function (d) { msg.textContent = d.ok ? 'Saved ' + d.saved + ' props.' : 'Save failed (check folder permissions).'; if (d.ok) load(); })
      .catch(function (e) { msg.textContent = 'Save failed: ' + e; });
  };

  function parseTable(text) {
    var first = text.split(/\r?\n/)[0] || '';
    var d = (first.indexOf('\t') >= 0 && first.indexOf(',') < 0) ? '\t' : ',';
    var rows = [], row = [], f = '', q = false;
    for (var i = 0; i < text.length; i++) {
      var c = text[i];
      if (q) { if (c === '"') { if (text[i + 1] === '"') { f += '"'; i++; } else q = false; } else f += c; }
      else if (c === '"') q = true;
      else if (c === d) { row.push(f); f = ''; }
      else if (c === '\n' || c === '\r') { if (c === '\r' && text[i + 1] === '\n') i++; row.push(f); rows.push(row); row = []; f = ''; }
      else f += c;
    }
    if (f.length || row.length) { row.push(f); rows.push(row); }
    return rows.filter(function (r) { return r.some(function (x) { return x.trim(); }); });
  }

  window.pfImport = function () {
    var msg = document.getElementById('pf-import-msg');
    var rows = parseTable(document.getElementById('pf-paste').value);
    if (rows.length < 2) { msg.textContent = 'Need a header row plus at least one data row.'; return; }
    var h = rows[0].map(function (x) { return x.trim().toLowerCase(); });
    function find(re, not) { for (var i = 0; i < h.length; i++) if (re.test(h[i]) && !(not && not.test(h[i]))) return i; return -1; }
    var iName = find(/^(name|model|model name|prop)$/); if (iName < 0) iName = find(/name|model|prop/);
    var iCtl = find(/controller/, /connection|port/);
    var iPort = find(/port|connection/);
    var iStart = find(/start/);
    var iEnd = find(/^end|end ch/);
    var iCount = find(/channels|count|nodes|pixels/, /start|end/);
    if (iName < 0) { msg.textContent = 'Could not find a name/model column.'; return; }
    var added = 0;
    rows.slice(1).forEach(function (r) {
      var name = (r[iName] || '').trim(); if (!name) return;
      var start = iStart >= 0 ? parseInt(r[iStart], 10) || 0 : 0;
      var count = 0;
      if (iCount >= 0) count = parseInt(r[iCount], 10) || 0;
      if (!count && iEnd >= 0 && start) { var e = parseInt(r[iEnd], 10) || 0; if (e >= start) count = e - start + 1; }
      S.props.push({ name: name, controller: iCtl >= 0 ? (r[iCtl] || '').trim() : '', port: iPort >= 0 ? (r[iPort] || '').trim() : '', start: start, count: count, notes: '' });
      added++;
    });
    msg.textContent = 'Imported ' + added + ' rows. Press Save above to keep them.';
    renderProps(); search();
  };

  document.getElementById('pf-file').addEventListener('change', function (ev) {
    var f = ev.target.files[0]; if (!f) return;
    var rd = new FileReader(); rd.onload = function () { document.getElementById('pf-paste').value = rd.result; }; rd.readAsText(f);
  });
  document.getElementById('pf-q').addEventListener('input', search);
  load();
})();
</script>
