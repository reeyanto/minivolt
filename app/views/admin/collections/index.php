<?php $pageTitle = 'Collections'; require __DIR__ . '/../../partials/header.php'; ?>
<div class="flex items-start justify-between mb-4">
    <div>
        <h1 class="text-xl font-bold">Collections</h1>
        <p class="text-sm text-slate-500 mt-0.5">Define content types, manage their fields, rows, and API endpoints.</p>
    </div>
    <?php if (!empty($canManage) && !empty($collections)): ?>
    <a href="/admin/collections/create"
       class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">+ New Collection</a>
    <?php endif; ?>
</div>

<?php if (!empty($collections)): ?>
<div class="bg-white rounded-lg border border-slate-200 overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left">
            <tr>
                <th class="px-4 py-3 font-medium">Name</th>
                <th class="px-4 py-3 font-medium">Slug (endpoint API)</th>
                <th class="px-4 py-3 font-medium">Fields</th>
                <th class="px-4 py-3 font-medium">Rows</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php foreach ($collections as $c): ?>
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 font-medium"><?= htmlspecialchars($c['name']) ?></td>
                <td class="px-4 py-3"><code class="font-mono text-xs bg-slate-100 px-2 py-0.5 rounded">/api/v1/<?= htmlspecialchars($c['slug']) ?></code></td>
                <td class="px-4 py-3"><?= (int) $c['fields_count'] ?></td>
                <td class="px-4 py-3"><?= (int) $c['entries_count'] ?></td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <?php if (!empty($canManage)): ?>
                    <a href="/admin/collections/<?= $c['id'] ?>/edit" class="text-amber-600 hover:underline">Builder</a>
                    <form method="POST" action="/admin/collections/<?= $c['id'] ?>/delete" class="inline ml-3"
                          data-confirm="Delete this collection along with its fields & entries?">
                        <button type="submit" class="text-rose-600 hover:underline">Delete</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
<div class="bg-white rounded-lg border border-slate-200">
    <?php
    $esIcon = 'square-2-stack';
    $esTitle = 'No collections yet';
    $esDescription = 'Collections are plug-and-play — create your first one, drag the fields you need, and it is instantly available as a REST endpoint.';
    $esCtaHref = '/admin/collections/create';
    $esCtaLabel = '+ New Collection';
    require __DIR__ . '/../../partials/empty-state.php';
    ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
