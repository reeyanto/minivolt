<?php $pageTitle = 'Profile'; require __DIR__ . '/../partials/header.php'; ?>
<a href="/admin/collections" class="text-sm text-slate-500 hover:underline">&larr; Back</a>
<h1 class="mt-2 text-xl font-bold">Profile &amp; Security</h1>
<p class="text-sm text-slate-500 mt-0.5 mb-4">Update your personal info and change your account password.</p>

<div class="space-y-6">
    <form method="POST" action="/admin/profile" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4">
        <h2 class="font-semibold">Profile</h2>
        <div>
            <label class="block text-sm font-medium mb-1">Name <span class="text-rose-500">*</span></label>
            <input name="name" required autocomplete="off" placeholder="Your full name"
                   value="<?= htmlspecialchars($old['name'] ?? $profileUser['name']) ?>"
                   class="w-full h-10 rounded-md border border-slate-300 px-3">
            <?php if (!empty($errors['name'])): ?><p class="mt-1 text-sm text-rose-600"><?= htmlspecialchars($errors['name'][0]) ?></p><?php endif; ?>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Email</label>
            <input disabled value="<?= htmlspecialchars($profileUser['email']) ?>"
                   class="w-full h-10 rounded-md border border-slate-200 bg-slate-50 px-3 text-slate-500">
            <p class="mt-1 text-xs text-slate-400">Email cannot be changed.</p>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Role</label>
            <span class="inline-flex rounded-md bg-indigo-50 dark:bg-transparent px-2 py-1 text-sm font-medium text-indigo-700 border border-indigo-200">
                <?= htmlspecialchars($role['name'] ?? '-') ?><?= $role && (int) $role['is_admin'] === 1 ? ' (full access)' : '' ?>
            </span>
        </div>
        <div class="flex gap-3">
            <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save Profile</button>
        </div>
    </form>

    <form method="POST" action="/admin/profile" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4">
        <h2 class="font-semibold">Change Password</h2>
        <div>
            <label class="block text-sm font-medium mb-1">Current Password <span class="text-rose-500">*</span></label>
            <input type="password" name="current_password" autocomplete="off" placeholder="Enter your current password"
                   class="w-full h-10 rounded-md border border-slate-300 px-3">
            <?php if (!empty($errors['current_password'])): ?><p class="mt-1 text-sm text-rose-600"><?= htmlspecialchars($errors['current_password'][0]) ?></p><?php endif; ?>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">New Password <span class="text-rose-500">*</span></label>
            <input type="password" name="new_password" autocomplete="off" placeholder="New password (min. 8 characters)"
                   class="w-full h-10 rounded-md border border-slate-300 px-3">
            <?php if (!empty($errors['new_password'])): ?><p class="mt-1 text-sm text-rose-600"><?= htmlspecialchars($errors['new_password'][0]) ?></p><?php endif; ?>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Confirm New Password <span class="text-rose-500">*</span></label>
            <input type="password" name="password_confirmation" autocomplete="off" placeholder="Repeat the new password"
                   class="w-full h-10 rounded-md border border-slate-300 px-3">
            <?php if (!empty($errors['password_confirmation'])): ?><p class="mt-1 text-sm text-rose-600"><?= htmlspecialchars($errors['password_confirmation'][0]) ?></p><?php endif; ?>
        </div>
        <button type="submit" class="rounded-md bg-orange-500 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-400">Change Password</button>
    </form>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
