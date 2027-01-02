/* Minivolt - collections field builder (drag & drop) */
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
