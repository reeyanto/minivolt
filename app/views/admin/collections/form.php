<?php $pageTitle = $collection ? 'Edit Collection' : 'New Collection'; require __DIR__ . '/../../partials/header.php'; ?>
<a href="/admin/collections" class="text-sm text-slate-500 hover:underline">&larr; Back</a>
<h1 class="text-xl font-bold mt-2 mb-4"><?= $collection ? 'Edit: ' . htmlspecialchars($collection['name']) : 'New Collection' ?></h1>

<?php if (!empty($errors)): ?>
    <div class="mb-4 rounded-md bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
        <?php foreach ($errors as $list) foreach ($list as $msg) echo htmlspecialchars($msg) . '<br>'; ?>
    </div>
<?php endif; ?>

<style>
    /* Field Builder: kursor tangan (grab) saat di atas komponen field */
    .palette-item { cursor: grab; }
    .palette-item:active, .field-item:active, .sortable-ghost { cursor: grabbing; }
    .field-item { cursor: grab; }
    .field-item .f-label, .field-item .f-name, .field-item .f-options { cursor: text; }
    .field-item input[type="checkbox"], .field-item .f-remove { cursor: pointer; }
</style>
<div class="grid grid-cols-1 lg:grid-cols-4 gap-6 items-start">
    <!-- Form info collection -->
    <form method="POST"
          action="<?= $collection ? '/admin/collections/' . $collection['id'] : '/admin/collections' ?>"
          class="lg:col-span-1 bg-white rounded-lg border border-slate-200 p-5 space-y-4">
        <div>
            <label class="block text-sm font-medium mb-1">Collection Name <span class="text-rose-500">*</span></label>
            <input name="name" required autocomplete="off" value="<?= htmlspecialchars($old['name'] ?? $collection['name'] ?? '') ?>"
                   placeholder="e.g. News"
                   class="w-full h-10 rounded-md border border-slate-300 px-3">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Slug (API endpoint)</label>
            <input name="slug" autocomplete="off" value="<?= htmlspecialchars($old['slug'] ?? $collection['slug'] ?? '') ?>"
                   placeholder="auto-generated from name"
                   class="w-full h-10 rounded-md border border-slate-300 px-3 font-mono text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Description</label>
            <textarea name="description" rows="2" autocomplete="off" placeholder="Short description (optional)"
                      class="w-full rounded-md border border-slate-300 px-3 py-2"><?= htmlspecialchars($old['description'] ?? $collection['description'] ?? '') ?></textarea>
        </div>
        <div class="flex gap-3">
            <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save</button>
            <?php if ($collection): ?>
            <span class="text-xs text-slate-400 self-center">Changing the slug changes the API endpoint.</span>
            <?php endif; ?>
        </div>
    </form>

    <!-- Field builder: hanya untuk collection yang sudah ada -->
    <?php if ($collection): ?>
    <div class="lg:col-span-3" id="builder-app"
         data-sync-url="/admin/collections/<?= $collection['id'] ?>/fields">
        <div class="bg-white rounded-lg border border-slate-200 p-5">
            <h2 class="font-bold mb-1">Field Builder</h2>
            <p class="text-xs text-slate-500 mb-4">Drag a field type from the left onto the canvas, adjust its properties, then Save Fields. Items can be re-dragged to reorder.</p>

            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <!-- Palette -->
                <div class="md:col-span-2">
                    <p class="text-xs font-semibold text-slate-500 uppercase mb-2">Field Types (drag to the right)</p>
                    <div id="palette" class="space-y-2">
                        <?php $paletteIcons = [
                  'text' => 'pencil-square', 'textarea' => 'bars-4', 'number' => 'calculator',
                  'email' => 'envelope', 'date' => 'calendar-days', 'radio' => 'check-circle',
                  'select' => 'list-bullet', 'checkbox' => 'check-circle',
                  'fileupload' => 'arrow-up-tray', 'collection' => 'link',
              ]; foreach (['text' => 'Text', 'textarea' => 'Textarea', 'number' => 'Number',
                                        'email' => 'Email', 'date' => 'Date', 'radio' => 'Radio',
                                        'select' => 'Dropdown', 'checkbox' => 'Checkbox',
                                        'fileupload' => 'File Upload', 'collection' => 'Relation (Collection)'] as $t => $label): ?>
                        <div class="palette-item cursor-grab rounded-md border border-dashed border-indigo-300 bg-indigo-50 px-3 py-2 text-sm font-medium text-indigo-700 flex items-center justify-between gap-2.5"
                             data-type="<?= $t ?>">
                            <span><?= $label ?></span>
                            <?= Heroicons::render($paletteIcons[$t] ?? 'document-text', 'h-5 w-5 shrink-0') ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Canvas -->
                <div class="md:col-span-3">
                    <p class="text-xs font-semibold text-slate-500 uppercase mb-2">Collection Fields (order = API/form order)</p>
                    <div id="canvas" class="min-h-40 space-y-3 rounded-md border-2 border-dashed border-slate-300 p-3">
                        <?php foreach ($fields as $f): ?>
                        <?php $opts = json_decode($f['options'] ?? 'null', true); ?>
                        <div class="field-item bg-slate-50 border border-slate-200 rounded-md p-3" data-type="<?= $f['type'] ?>">
                            <div class="grid grid-cols-2 gap-2 mb-2">
                                <input class="f-label w-full h-9 rounded border border-slate-300 px-2 text-sm" placeholder="Label" autocomplete="off"
                                       value="<?= htmlspecialchars($f['label']) ?>">
                                <input class="f-name w-full h-9 rounded border border-slate-300 px-2 font-mono text-xs" placeholder="name_field" autocomplete="off"
                                       value="<?= htmlspecialchars($f['name']) ?>">
                            </div>
                            <div class="flex flex-wrap items-center gap-3 text-xs">
                                <span class="type-badge font-mono bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded"><?= $f['type'] ?></span>
                                <label class="flex items-center gap-1"><input type="checkbox" class="f-required" <?= $f['required'] ? 'checked' : '' ?>> required</label>
                                <?php if (in_array($f['type'], ['radio', 'select'])): ?>
                                <input class="f-options flex-1 min-w-40 h-8 rounded border border-slate-300 px-2 font-mono text-xs"
                                       placeholder="options, comma separated" autocomplete="off" value="<?= htmlspecialchars(implode(', ', $opts ?: [])) ?>">
                                <?php elseif ($f['type'] === 'fileupload'): ?>
                                <input class="f-options flex-1 min-w-40 h-8 rounded border border-slate-300 px-2 font-mono text-xs"
                                       placeholder="allowed extensions, e.g. pdf, jpg" autocomplete="off" value="<?= htmlspecialchars(implode(', ', $opts ?: [])) ?>">
                                <?php elseif ($f['type'] === 'collection'): ?>
                                <input class="f-options flex-1 min-w-40 h-8 rounded border border-slate-300 px-2 font-mono text-xs"
                                       placeholder="target collection slug" autocomplete="off" value="<?= htmlspecialchars($opts[0] ?? '') ?>">
                                <?php endif; ?>
                                <button type="button" class="f-remove text-rose-600 ml-auto">remove</button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button id="save-fields" type="button"
                            class="mt-4 rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">Save Fields</button>
                    <span id="builder-status" class="ml-3 text-sm text-slate-500"></span>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php if ($collection): ?>
<script>
(function () {
    const app = document.getElementById('builder-app');
    const syncUrl = app.dataset.syncUrl;
    const canvas = document.getElementById('canvas');
    const statusEl = document.getElementById('builder-status');

    const TYPE_LABEL = {
        text: 'Text', textarea: 'Textarea', number: 'Number', email: 'Email',
        date: 'Date', radio: 'Radio', select: 'Dropdown', checkbox: 'Checkbox',
        fileupload: 'File Upload', collection: 'Relation (Collection)'
    };
    const OPTIONS_PLACEHOLDER = {
        radio: 'options, comma separated',
        select: 'options, comma separated',
        fileupload: 'allowed extensions, e.g. pdf, jpg',
        collection: 'target collection slug'
    };

    function makeItem(type, data = {}) {
        const div = document.createElement('div');
        div.className = 'field-item bg-slate-50 border border-slate-200 rounded-md p-3';
        div.dataset.type = type;
        const needsOptions = ['radio', 'select', 'fileupload', 'collection'].includes(type);
        div.innerHTML = `
            <div class="grid grid-cols-2 gap-2 mb-2">
                <input class="f-label w-full h-9 rounded border border-slate-300 px-2 text-sm" placeholder="Label" autocomplete="off" value="${data.label || ''}">
                <input class="f-name w-full h-9 rounded border border-slate-300 px-2 font-mono text-xs" placeholder="name_field" autocomplete="off" value="${data.name || ''}">
            </div>
            <div class="flex flex-wrap items-center gap-3 text-xs">
                <span class="type-badge font-mono bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded">${TYPE_LABEL[type] || type}</span>
                <label class="flex items-center gap-1"><input type="checkbox" class="f-required" ${data.required ? 'checked' : ''}> required</label>
                ${needsOptions ? '<input class="f-options flex-1 min-w-40 h-8 rounded border border-slate-300 px-2 font-mono text-xs" placeholder="' + (OPTIONS_PLACEHOLDER[type] || 'options, comma separated') + '" autocomplete="off" value="' + (data.options || '') + '">' : ''}
                <button type="button" class="f-remove text-rose-600 ml-auto">remove</button>
            </div>`;
        div.querySelector('.f-label').addEventListener('input', function () {
            const nameInput = div.querySelector('.f-name');
            if (!nameInput.dataset.touched) {
                nameInput.value = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
            }
        });
        div.querySelector('.f-name').addEventListener('input', function () { this.dataset.touched = '1'; });
        div.querySelector('.f-remove').addEventListener('click', () => div.remove());
        return div;
    }

    // Palette -> clone ke canvas saat di-drop
    new Sortable(document.getElementById('palette'), {
        group: { name: 'fields', pull: 'clone', revertClone: true, put: false },
        sort: false,
        onEnd: function (evt) {
            if (evt.to.id === 'canvas') {
                evt.item.replaceWith(makeItem(evt.item.dataset.type));
            }
        }
    });

    new Sortable(canvas, {
        group: { name: 'fields', put: true },
        animation: 150,
        onAdd: function (evt) {
            if (evt.item.classList.contains('palette-item')) {
                evt.item.replaceWith(makeItem(evt.item.dataset.type));
            }
        }
    });

    document.getElementById('save-fields').addEventListener('click', function () {
        const fields = [...canvas.querySelectorAll('.field-item')].map(item => {
            const options = item.querySelector('.f-options');
            return {
                label: item.querySelector('.f-label').value.trim(),
                name: item.querySelector('.f-name').value.trim(),
                type: item.dataset.type,
                required: item.querySelector('.f-required').checked,
                options: options ? options.value.split(',').map(s => s.trim()).filter(Boolean) : []
            };
        });

        statusEl.textContent = 'Saving...';
        // bersihkan penanda error lama di tiap field
        canvas.querySelectorAll('.field-item').forEach(function (item) {
            item.classList.remove('border-rose-400', 'ring-1', 'ring-rose-300');
            var old = item.querySelector('.f-errors');
            if (old) old.remove();
        });
        fetch(syncUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ fields })
        })
        .then(r => r.json().then(j => ({ ok: r.ok, j })))
        .then(({ ok, j }) => {
            if (!ok) {
                if (j.field_errors) {
                    // tampilkan error tepat di tiap field yang bermasalah
                    var items = canvas.querySelectorAll('.field-item');
                    var firstBad = null;
                    Object.keys(j.field_errors).forEach(function (idx) {
                        var item = items[parseInt(idx, 10)];
                        if (!item) return;
                        item.classList.add('border-rose-400', 'ring-1', 'ring-rose-300');
                        var box = document.createElement('div');
                        box.className = 'f-errors text-rose-600 text-xs mt-2 space-y-0.5';
                        j.field_errors[idx].forEach(function (m) {
                            var line = document.createElement('div');
                            line.textContent = m;
                            box.appendChild(line);
                        });
                        item.appendChild(box);
                        if (!firstBad) firstBad = item;
                    });
                    statusEl.innerHTML = '<span class="text-rose-600">' + Object.keys(j.field_errors).length + ' field(s) need attention.</span>';
                    if (firstBad) firstBad.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
                statusEl.innerHTML = '<span class="text-rose-600">' + (j.errors ? j.errors.join('<br>') : (j.error || 'Failed.')) + '</span>';
                return;
            }
            statusEl.innerHTML = '<span class="text-emerald-600">' + j.message + '</span>';
        })
        .catch(() => { statusEl.innerHTML = '<span class="text-rose-600">Failed to reach the server.</span>'; });
    });
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
