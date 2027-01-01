<?php $pageTitle = 'Users'; require __DIR__ . '/../../partials/header.php'; ?>
<div class="flex items-start justify-between mb-4">
    <div>
        <h1 class="text-xl font-bold">Users</h1>
        <p class="text-sm text-slate-500 mt-0.5">Manage accounts and assign the roles that control their access.</p>
    </div>
    <a href="/admin/users/create"
       class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">+ New User</a>
</div>

<div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left">
            <tr>
                <th class="px-4 py-3 font-medium">Name</th>
                <th class="px-4 py-3 font-medium">Email</th>
                <th class="px-4 py-3 font-medium">Role</th>
                <th class="px-4 py-3 font-medium">Created</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php foreach ($users as $u): ?>
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 font-medium">
                    <?= htmlspecialchars($u['name']) ?>
                    <?php if ($u['id'] === $currentUserId): ?><span class="ml-2 text-xs text-orange-500 font-semibold">(you)</span><?php endif; ?>
                </td>
                <td class="px-4 py-3"><?= htmlspecialchars($u['email']) ?></td>
                <td class="px-4 py-3">
                    <span class="inline-flex rounded-md px-2 py-0.5 text-xs font-medium border <?= $u['is_admin']
                        ? 'bg-indigo-50 text-indigo-700 border-indigo-200'
                        : 'bg-orange-50 text-orange-700 border-orange-200' ?>">
                        <?= htmlspecialchars($u['role_name']) ?>
                    </span>
                </td>
                <td class="px-4 py-3 whitespace-nowrap text-slate-500"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <a href="/admin/users/<?= $u['id'] ?>/edit" class="text-amber-600 hover:underline">Edit</a>
                    <?php if ($u['id'] !== $currentUserId): ?>
                    <form method="POST" action="/admin/users/<?= $u['id'] ?>" class="inline ml-3"
                          data-confirm="Delete this user?">
                          <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="text-rose-600 hover:underline">Delete</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
