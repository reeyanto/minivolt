<?php $pageTitle = $editUser ? 'Edit User' : 'New User'; require __DIR__ . '/../../partials/header.php'; ?>
<a href="/admin/users" class="text-sm text-slate-500 hover:underline">&larr; Back</a>
<h1 class="mt-2 text-xl font-bold mb-4"><?= $editUser ? 'Edit: ' . htmlspecialchars($editUser['name']) : 'New User' ?></h1>

<?php if (!empty($errors)): ?>
    <div class="mb-4 max-w-xl rounded-md bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
        <?php foreach ($errors as $list) foreach ($list as $msg) echo htmlspecialchars($msg) . '<br>'; ?>
    </div>
<?php endif; ?>

<form method="POST"
      action="<?= $editUser ? '/admin/users/' . $editUser['id'] : '/admin/users' ?>"
      class="w-full bg-white rounded-lg border border-slate-200 p-5 space-y-4">
    <?php if ($editUser): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
    <div>
        <label class="block text-sm font-medium mb-1">Name <span class="text-rose-500">*</span></label>
        <input name="name" required autocomplete="off" placeholder="Full name"
               value="<?= htmlspecialchars($old['name'] ?? $editUser['name'] ?? '') ?>"
               class="w-full h-10 rounded-md border border-slate-300 px-3">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Email <span class="text-rose-500">*</span></label>
        <input type="email" name="email" required autocomplete="off" placeholder="user@example.com"
               value="<?= htmlspecialchars($old['email'] ?? $editUser['email'] ?? '') ?>"
               class="w-full h-10 rounded-md border border-slate-300 px-3">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Password <?= $editUser ? '' : '<span class="text-rose-500">*</span>' ?></label>
        <input type="password" name="password" autocomplete="off"
               <?= $editUser ? '' : 'required' ?> placeholder="<?= $editUser ? 'Leave blank to keep current password' : 'min. 8 characters' ?>"
               class="w-full h-10 rounded-md border border-slate-300 px-3">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Role <span class="text-rose-500">*</span></label>
        <select name="role_id" required class="w-full h-10 rounded-md border border-slate-300 px-3 bg-white">
            <?php foreach ($roles as $role): ?>
            <option value="<?= $role['id'] ?>"
                <?= (int) ($old['role_id'] ?? $editUser['role_id'] ?? 0) === (int) $role['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($role['name']) ?><?= (int) $role['is_admin'] === 1 ? ' (full access)' : '' ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="flex gap-3">
        <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save</button>
        <a href="/admin/users" class="inline-flex items-center rounded-md border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50">Cancel</a>
    </div>
</form>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
