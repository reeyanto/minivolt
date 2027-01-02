<?php $pageTitle = 'Roles'; require __DIR__ . '/../../partials/header.php'; ?>
<?php
/** URL dengan parameter terkini (q/sort/dir) + override. */
$qs = function (array $overrides = []) use ($q, $sort, $dir): string {
    $params = array_filter(['q' => $q, 'sort' => $sort, 'dir' => $dir], fn ($v) => $v !== '' && $v !== null);
    return '?' . http_build_query(array_merge($params, $overrides));
};

/** Header kolom sortir - chevron Heroicons (dipakai 3 tabel). */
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
        <h1 class="text-xl font-bold">Roles</h1>
        <p class="text-sm text-slate-500 mt-0.5">Define who can access which collection.</p>
    </div>
    <?php if (!empty($roles)): ?>
    <div class="flex items-center gap-3 shrink-0">
        <?php $searchValue = $q; require __DIR__ . '/../../partials/table-search.php'; ?>
        <a href="/admin/roles/create"
           class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">+ New Role</a>
    </div>
    <?php endif; ?>
</div>

<?php if (!empty($roles)): ?>
<div data-mv-table-wrap class="bg-white rounded-lg border border-slate-200 overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-200/80 text-left">
            <tr>
                <th class="px-2 py-3 font-medium"><?= $sortLink('id', 'ID') ?></th>
                <th class="px-4 py-3 font-medium"><?= $sortLink('name', 'Role') ?></th>
                <th class="px-4 py-3 font-medium"><?= $sortLink('slug', 'Slug') ?></th>
                <th class="px-4 py-3 font-medium"><?= $sortLink('is_admin', 'Users') ?></th>
                <th class="px-4 py-3 font-medium">Collections</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php foreach ($roles as $role): ?>
            <tr class="hover:bg-slate-50">
                <td class="px-2 py-3 font-mono text-xs whitespace-nowrap"><?= $role['id'] ?></td>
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
<?php require __DIR__ . '/../../partials/table-pagination.php'; ?>
<?php require __DIR__ . '/../../partials/table-skeleton.php'; ?>
<?php else: ?>
<div class="bg-white rounded-lg border border-slate-200">
    <?php
    $esIcon = 'shield-check';
    $esTitle = 'No roles found';
    $esDescription = $q !== '' ? 'Try a different keyword.' : 'Roles control which collections each account can access.';
    $esCtaHref = '/admin/roles/create';
    $esCtaLabel = '+ New Role';
    require __DIR__ . '/../../partials/empty-state.php';
    ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
