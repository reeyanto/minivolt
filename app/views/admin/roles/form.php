<?php $pageTitle = $editRole ? 'Edit Role' : 'New Role'; require __DIR__ . '/../../partials/header.php'; ?>
<a href="/admin/roles" class="text-sm text-slate-500 hover:underline">&larr; Back</a>
<h1 class="mt-2 text-xl font-bold mb-4"><?= $editRole ? 'Edit: ' . htmlspecialchars($editRole['name']) : 'New Role' ?></h1>

<?php if (!empty($errors)): ?>
    <div class="mb-4 max-w-xl rounded-md bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
        <?php foreach ($errors as $list) foreach ($list as $msg) echo htmlspecialchars($msg) . '<br>'; ?>
    </div>
<?php endif; ?>

<form method="POST"
      action="<?= $editRole ? '/admin/roles/' . $editRole['id'] : '/admin/roles' ?>"
      class="w-full bg-white rounded-lg border border-slate-200 p-5 space-y-4">
    <?php if ($editRole): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
    <div>
        <label class="block text-sm font-medium mb-1">Role Name <span class="text-rose-500">*</span></label>
        <input name="name" required autocomplete="off" placeholder="Role name, e.g. Editor"
               value="<?= htmlspecialchars($old['name'] ?? $editRole['name'] ?? '') ?>"
               class="w-full h-10 rounded-md border border-slate-300 px-3">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Slug</label>
        <input name="slug" autocomplete="off" value="<?= htmlspecialchars($old['slug'] ?? $editRole['slug'] ?? '') ?>"
               placeholder="auto-generated from name"
               class="w-full h-10 rounded-md border border-slate-300 px-3 font-mono text-sm">
    </div>

    <?php if (!$editRole || (int) $editRole['is_admin'] !== 1): ?>
    <div>
        <label class="block text-sm font-medium mb-2">Collection Access</label>
        <div class="space-y-2">
            <?php foreach ($collections as $c): ?>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="collection_ids[]" value="<?= $c['id'] ?>"
                    <?= in_array((int) $c['id'], array_map('intval', $assignedIds)) ? 'checked' : '' ?>
                       class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <?= htmlspecialchars($c['name']) ?>
                <code class="font-mono text-xs text-slate-400"><?= htmlspecialchars($c['slug']) ?></code>
            </label>
            <?php endforeach; ?>
            <?php if (empty($collections)): ?><p class="text-xs text-slate-400">No collections exist yet.</p><?php endif; ?>
        </div>
    </div>
    <?php else: ?>
    <p class="text-sm text-indigo-600 bg-indigo-50 border border-indigo-200 rounded-md px-3 py-2">
        This is the administrator role — full access to everything.
    </p>
    <?php endif; ?>

    <div class="flex gap-3">
        <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save</button>
        <a href="/admin/roles" class="inline-flex items-center rounded-md border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50">Cancel</a>
    </div>
</form>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
