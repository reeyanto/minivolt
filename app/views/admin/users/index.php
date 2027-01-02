<?php $pageTitle = 'Users'; require __DIR__ . '/../../partials/header.php'; ?>
<?php
/** URL dengan parameter terkini (q/sort/dir) + override. */
$qs = function (array $overrides = []) use ($q, $sort, $dir): string {
    $params = array_filter(['q' => $q, 'sort' => $sort, 'dir' => $dir], fn ($v) => $v !== '' && $v !== null);
    return '?' . http_build_query(array_merge($params, $overrides));
};

/** Header kolom sortir — chevron Heroicons (dipakai 3 tabel). */
$sortLink = function (string $key, string $label) use ($qs, $sort, $dir): string {
    $nextDir = ($sort === $key && $dir === 'asc') ? 'desc' : 'asc';
    $active = $sort === $key;
    $icon = $active
        ? Heroicons::render($dir === 'asc' ? 'chevron-up' : 'chevron-down', 'h-3.5 w-3.5 inline-block text-indigo-600')
        : Heroicons::render('chevron-up-down', 'h-3.5 w-3.5 inline-block text-slate-400');
    return '<a class="inline-flex items-center gap-1 hover:text-indigo-600 whitespace-nowrap" href="' . htmlspecialchars($qs(['sort' => $key, 'dir' => $nextDir, 'page' => null])) . '">'
        . '<span>' . htmlspecialchars($label) . '</span>' . $icon . '</a>';
};
?>
<div class="flex items-start justify-between mb-4 gap-4">
    <div class="min-w-0">
        <h1 class="text-xl font-bold">Users</h1>
        <p class="text-sm text-slate-500 mt-0.5">Manage accounts and assign the roles that control their access.</p>
    </div>
    <?php if (!empty($users)): ?>
    <div class="flex items-center gap-3 shrink-0">
        <?php $searchValue = $q; require __DIR__ . '/../../partials/table-search.php'; ?>
        <a href="/admin/users/create"
           class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">+ New User</a>
    </div>
    <?php endif; ?>
</div>

<?php if (!empty($users)): ?>
<div data-mv-table-wrap class="bg-white rounded-lg border border-slate-200 overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-200/80 text-left">
            <tr>
                <th class="px-4 py-3 font-medium"><?= $sortLink('id', 'ID') ?></th>
                <th class="px-4 py-3 font-medium"><?= $sortLink('name', 'Name') ?></th>
                <th class="px-4 py-3 font-medium"><?= $sortLink('email', 'Email') ?></th>
                <th class="px-4 py-3 font-medium"><?= $sortLink('role_id', 'Role') ?></th>
                <th class="px-4 py-3 font-medium"><?= $sortLink('created_at', 'Created') ?></th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php foreach ($users as $u): ?>
            <tr class="hover:bg-slate-50">
                <td class="px-2 py-3 font-mono text-xs whitespace-nowrap"><?= $u['id'] ?></td>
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
<?php require __DIR__ . '/../../partials/table-pagination.php'; ?>
<?php require __DIR__ . '/../../partials/table-skeleton.php'; ?>
<?php else: ?>
<div class="bg-white rounded-lg border border-slate-200">
    <?php
    $esIcon = 'users';
    $esTitle = 'No users found';
    $esDescription = $q !== '' ? 'Try a different keyword.' : 'Create the first user account.';
    $esCtaHref = '/admin/users/create';
    $esCtaLabel = '+ New User';
    require __DIR__ . '/../../partials/empty-state.php';
    ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
