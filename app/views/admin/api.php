<?php $pageTitle = 'API Docs'; require __DIR__ . '/../partials/header.php'; ?>
<h1 class="text-xl font-bold mb-1">API Documentation</h1>
<p class="text-sm text-slate-500 mb-4">Every request must carry the <code class="font-mono bg-slate-100 px-1.5 py-0.5 rounded">X-API-KEY</code> header.</p>

<div class="bg-white rounded-lg border border-slate-200 p-5 mb-6">
    <h2 class="font-semibold mb-2">API Key</h2>
    <code class="font-mono text-sm bg-slate-900 text-emerald-400 px-3 py-2 rounded inline-block select-all"><?= htmlspecialchars($apiKey) ?></code>
    <p class="text-xs text-slate-500 mt-2">Rotate it via <code>API_KEY</code> in the <code>.env</code> file.</p>
</div>

<div class="bg-white rounded-lg border border-slate-200 p-5 mb-6">
    <h2 class="font-semibold mb-3">Endpoint</h2>
    <ul class="text-sm space-y-2 font-mono">
        <li><span class="text-emerald-600 font-bold">GET</span> /api/v1 — list all collections with their field schema</li>
        <li><span class="text-emerald-600 font-bold">GET</span> /api/v1/{slug} — list published entries (?page, ?per_page, ?sort, ?dir, ?{field}=value, ?include={relation_field})</li>
        <li><span class="text-emerald-600 font-bold">GET</span> /api/v1/{slug}/{id} — entry detail (?include={relation_field})</li>
        <li><span class="text-sky-600 font-bold">POST</span> /api/v1/{slug} — create an entry (JSON body = the collection's fields)</li>
        <li><span class="text-amber-600 font-bold">PUT</span> /api/v1/{slug}/{id} — update (partial)</li>
        <li><span class="text-amber-600 font-bold">PATCH</span> /api/v1/{slug}/{id} — update (partial), alias of PUT</li>
        <li><span class="text-rose-600 font-bold">DELETE</span> /api/v1/{slug}/{id} — delete an entry</li>
    </ul>
    <p class="text-xs text-slate-500 mt-3">Relation fields are exposed as <code class="font-mono">&lt;field&gt;_id</code> (the target entry <code class="font-mono">id</code>). Add <code class="font-mono">?include=&lt;relation_field&gt;</code> (comma-separated for several) to embed the target entry under <code class="font-mono">&lt;field&gt;</code> — keeps the default response light. The owning collection id lives in <code class="font-mono">meta.id</code>.</p>
</div>

<div class="bg-white rounded-lg border border-slate-200 p-5">
    <h2 class="font-semibold mb-3">Example (cURL)</h2>
    <div class="relative group">
    <pre id="curl-command" class="text-xs bg-slate-900 text-slate-100 p-4 pr-12 rounded overflow-x-auto">curl -H "X-API-KEY: <?= htmlspecialchars($apiKey) ?>" http://localhost:8000/api/v1</pre>
    <button type="button" id="copy-curl" title="Copy to clipboard"
            class="absolute top-2 right-2 h-8 w-8 rounded-md bg-slate-800 hover:bg-slate-700 text-white inline-flex items-center justify-center focus:outline-none opacity-70 group-hover:opacity-100 transition-opacity">
        <?= Heroicons::render('square-2-stack', 'h-5 w-5') ?>
    </button>
</div>

    <h2 class="font-semibold mt-5 mb-3">Registered collections</h2>
    <ul class="text-sm space-y-3">
        <?php foreach ($collections as $c): ?>
        <li>
            <span class="font-semibold"><?= htmlspecialchars($c['name']) ?></span>
            <code class="font-mono text-xs bg-slate-100 px-2 py-0.5 rounded ml-1"><?= htmlspecialchars($c['slug']) ?></code>
            <div class="text-xs text-slate-500 mt-1">
                <?php foreach ($c['fields'] as $f): ?>
                <span class="mr-3"><code class="font-mono"><?= htmlspecialchars($f['name']) ?></code> (<?= $f['type'] ?><?= $f['required'] ? ', required' : '' ?><?= $f['options'] ? ': ' . htmlspecialchars(implode(' | ', $f['options'])) : '' ?>)</span>
                <?php endforeach; ?>
                <?php if (empty($c['fields'])): ?><em>no fields yet</em><?php endif; ?>
            </div>
        </li>
        <?php endforeach; ?>
        <?php if (empty($collections)): ?><li class="text-slate-400">No collections yet.</li><?php endif; ?>
    </ul>
</div>
<script>
(function () {
    var btn = document.getElementById('copy-curl');
    function copied() {
        if (window.hcmsToast) window.hcmsToast('cURL command copied to clipboard.', 'success');
    }
    function fallback(text) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        ta.remove();
        copied();
    }
    btn.addEventListener('click', function () {
        var text = document.getElementById('curl-command').textContent.trim();
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(copied, function () { fallback(text); });
        } else {
            fallback(text);
        }
    });
})();
</script>
<?php require __DIR__ . '/../partials/footer.php'; ?>