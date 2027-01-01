<?php $pageTitle = 'Roles'; require __DIR__ . '/../../partials/header.php'; ?>
<div class="flex items-center justify-between mb-4">
    <div>
        <h1 class="text-xl font-bold">Roles</h1>
        <p class="text-sm text-slate-500">Define who can access which collection.</p>
    </div>
    <a href="/admin/roles/create"
       class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">+ New Role</a>
</div>

<div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left">
            <tr>
                <th class="px-4 py-3 font-medium">Role</th>
                <th class="px-4 py-3 font-medium">Slug</th>
                <th class="px-4 py-3 font-medium">Users</th>
                <th class="px-4 py-3 font-medium">Collections</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php foreach ($roles as $role): ?>
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 font-medium">
                    <?= htmlspecialchars($role['name']) ?>
                    <?php if ((int) $role['is_admin'] === 1): ?>
                    <span class="ml-1 text-xs text-indigo-600">(full access)</span>
                    <?php endif; ?>
                </td>
                <td class="px-4 py-3"><code class="font-mono text-xs bg-slate-100 px-2 py-0.5 rounded"><?= htmlspecialchars($role['slug']) ?></code></td>
                <td class="px-4 py-3"><?= (int) $role['users_count'] ?></td>
                <td class="px-4 py-3"><?= (int) $role['is_admin'] === 1 ? '<span class="text-indigo-600">all</span>' : (int) $role['collections_count'] ?></td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <a href="/admin/roles/<?= $role['id'] ?>/edit" class="text-amber-600 hover:underline">Edit</a>
                    <?php if ((int) $role['is_admin'] !== 1): ?>
                    <form method="POST" action="/admin/roles/<?= $role['id'] ?>" class="inline ml-3"
                          data-confirm="Delete this role?">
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
