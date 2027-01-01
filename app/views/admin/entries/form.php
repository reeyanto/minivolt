<?php $pageTitle = ($entry ? 'Edit Entry #' . $entry['id'] : 'New Entry') . ' — ' . $collection['name']; require __DIR__ . '/../../partials/header.php'; ?>
<a href="/admin/collections/<?= $collection['id'] ?>/entries" class="text-sm text-slate-500 hover:underline">&larr; Back</a>
<h1 class="text-xl font-bold mt-2 mb-4"><?= $entry ? 'Edit Entry #' . $entry['id'] : 'New Entry' ?> — <?= htmlspecialchars($collection['name']) ?></h1>

<?php
    $data = $entry ? (json_decode($entry['data'], true) ?: []) : [];
    $val = fn ($name) => htmlspecialchars($old[$name] ?? $data[$name] ?? '');
    $err = fn ($name) => !empty($errors[$name]);
    $errFirst = fn ($name) => htmlspecialchars($errors[$name][0] ?? '');

    // Grid 2 kolom: semua field default setengah lebar. Textarea (dan field lebar
    // seperti radio/select/checkbox) span 2 kolom; field setelahnya kembali setengah.
    $wideTypes = ['textarea', 'radio', 'select'];
    $formClass = 'w-full bg-white rounded-lg border border-slate-200 p-5 grid grid-cols-1 md:grid-cols-2 gap-4 items-start';
    $fieldClass = fn ($type) => in_array($type, $wideTypes, true) ? 'md:col-span-2' : '';
    $fullClass = 'md:col-span-2';
?>

<form method="POST"
      action="<?= $entry ? '/admin/collections/' . $collection['id'] . '/entries/' . $entry['id'] : '/admin/collections/' . $collection['id'] . '/entries' ?>"
      enctype="<?= in_array('fileupload', array_column($fields, 'type'), true) ? 'multipart/form-data' : 'application/x-www-form-urlencoded' ?>"
      class="<?= $formClass ?>">
    <?php foreach ($fields as $f): $name = $f['name']; $type = $f['type']; $options = json_decode($f['options'] ?? 'null', true) ?: []; ?>
    <div class="<?= $fieldClass($type) ?>">
        <label class="block text-sm font-medium mb-1">
            <?= htmlspecialchars($f['label']) ?>
            <?php if ($f['required']): ?><span class="text-rose-500">*</span><?php endif; ?>
        </label>

        <?php if ($type === 'fileupload'): ?>
        <?php $currentFile = $val($name); ?>
        <input type="file" name="<?= $name ?>" autocomplete="off"
               accept="<?= $options ? '.' . implode(',.', $options) : '' ?>"
               class="w-full text-sm file:mr-3 file:rounded-md file:border-0 file:bg-indigo-600 file:px-3 file:py-1.5 file:text-white hover:file:bg-indigo-500">
        <?php if ($currentFile !== ''): ?>
        <p class="mt-1 text-xs text-slate-500">Current file: <a href="<?= htmlspecialchars($currentFile) ?>" target="_blank" class="text-indigo-600 hover:underline"><?= htmlspecialchars($currentFile) ?></a> — upload a new file to replace it.</p>
        <?php endif; ?>

        <?php elseif ($type === 'collection'): ?>
        <select name="<?= $name ?>" autocomplete="off"
                class="w-full h-10 rounded-md border border-slate-300 px-3 bg-white">
            <option value="">— none —</option>
            <?php $relOpts = $relationOptions[$name] ?? []; ?>
            <?php foreach ($relOpts as $optId => $optLabel): ?>
            <option value="<?= $optId ?>" <?= (string) $val($name) === (string) $optId ? 'selected' : '' ?>><?= htmlspecialchars($optLabel) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (empty($relOpts)): ?><p class="mt-1 text-xs text-slate-400">Target collection has no entries yet.</p><?php endif; ?>

        <?php elseif ($type === 'textarea'): ?>
        <textarea name="<?= $name ?>" rows="5" autocomplete="off"
                  placeholder="<?= htmlspecialchars($f['label']) ?>"
                  class="w-full rounded-md border border-slate-300 px-3 py-2"><?= $val($name) ?></textarea>

        <?php elseif ($type === 'radio'): ?>
        <div class="flex flex-wrap gap-4 text-sm pt-1">
            <?php foreach ($options as $opt): ?>
            <label class="flex items-center gap-1">
                <input type="radio" name="<?= $name ?>" value="<?= htmlspecialchars($opt) ?>"
                       <?= ($val($name) !== '' ? $val($name) : ($options[0] ?? '')) === $opt ? 'checked' : '' ?>>
                <?= htmlspecialchars($opt) ?>
            </label>
            <?php endforeach; ?>
        </div>

        <?php elseif ($type === 'select'): ?>
        <select name="<?= $name ?>" autocomplete="off"
                class="w-full h-10 rounded-md border border-slate-300 px-3 bg-white">
            <?php foreach ($options as $opt): ?>
            <option value="<?= htmlspecialchars($opt) ?>" <?= $val($name) === htmlspecialchars($opt) ? 'selected' : '' ?>>
                <?= htmlspecialchars($opt) ?>
            </option>
            <?php endforeach; ?>
        </select>

        <?php elseif ($type === 'checkbox'): ?>
        <label class="flex items-center gap-2 text-sm pt-1">
            <input type="checkbox" name="<?= $name ?>" value="1" <?= $val($name) == '1' || $val($name) === '1' ? 'checked' : '' ?>>
            Ya
        </label>

        <?php else: ?>
        <?php $htmlType = $type === 'number' ? 'number' : ($type === 'date' ? 'date' : ($type === 'email' ? 'email' : 'text')); ?>
        <input type="<?= $htmlType ?>" name="<?= $name ?>" value="<?= $val($name) ?>"
               autocomplete="off" placeholder="<?= htmlspecialchars($f['label']) ?>"
               class="w-full h-10 rounded-md border border-slate-300 px-3">
        <?php endif; ?>

        <?php if ($err($name)): ?>
        <p class="mt-1 text-sm text-rose-600"><?= $errFirst($name) ?></p>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <?php if (empty($fields)): ?>
    <p class="text-sm text-slate-500">This collection has no fields yet — set them up in the Field Builder first.</p>
    <?php endif; ?>

    <label class="flex items-center gap-2 text-sm <?= $fullClass ?>">
        <input type="checkbox" name="published" value="1" <?= !$entry || $entry['published'] ? 'checked' : '' ?>>
        Publish (visible in the API)
    </label>

    <div class="flex gap-3 <?= $fullClass ?>">
        <button type="submit"
                class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save</button>
        <a href="/admin/collections/<?= $collection['id'] ?>/entries"
           class="inline-flex items-center rounded-md border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50">Cancel</a>
    </div>
</form>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
