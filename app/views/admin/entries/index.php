<?php $pageTitle = 'Entries — ' . $collection['name']; require __DIR__ . '/../../partials/header.php'; ?>
<?php
/** URL dengan parameter terkini (q/sort/dir) + override. */
$qs = function (array $overrides = []) use ($q, $sort, $dir): string {
    $params = array_filter(['q' => $q, 'sort' => $sort, 'dir' => $dir], fn ($v) => $v !== '' && $v !== null);
    return '?' . http_build_query(array_merge($params, $overrides));
};
/** Header kolom yang bisa disortir — indikator chevron Heroicons. */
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
<a href="/admin/collections" class="text-sm text-slate-500 hover:underline">&larr; Collections</a>
<div class="flex items-center justify-between mt-2 mb-4 gap-4">
    <div class="min-w-0">
        <h1 class="text-xl font-bold"><?= htmlspecialchars($collection['name']) ?></h1>
        <code class="text-xs text-slate-500">/api/v1/<?= htmlspecialchars($collection['slug']) ?></code>
    </div>
    <div class="flex items-center gap-3 shrink-0">
        <input id="entry-search" type="text" value="<?= htmlspecialchars($q) ?>"
               placeholder="Search entries..." autocomplete="off"
               class="h-9 w-56 rounded-md border border-slate-300 px-3 text-sm focus:border-indigo-500 focus:ring-indigo-500">
        <a href="/admin/collections/<?= $collection['id'] ?>/entries/create"
           class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">+ New Entry</a>
    </div>
</div>

<div class="bg-white rounded-lg border border-slate-200 overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-200/80 text-left">
            <tr>
                <th class="px-2 py-3 font-medium w-8"><?= $sortLink('id', 'ID') ?></th>
                <?php foreach ($fields as $f): ?>
                <th class="px-4 py-3 font-medium"><?= $sortLink($f['name'], $f['label']) ?></th>
                <?php endforeach; ?>
                <th class="px-4 py-3 font-medium"><?= $sortLink('published', 'Status') ?></th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php foreach ($entries as $e): ?>
            <tr class="hover:bg-slate-50">
                <td class="px-2 py-3 font-mono text-xs whitespace-nowrap"><?= $e['id'] ?></td>
                <?php foreach ($fields as $f): ?>
                <td class="px-4 py-3 align-top max-w-60 truncate">
                    <?= htmlspecialchars($e['data_decoded'][$f['name']] ?? '-') ?>
                </td>
                <?php endforeach; ?>
                <td class="px-4 py-3 whitespace-nowrap">
                    <?php if ($e['published']): ?>
                    <span class="text-xs font-medium text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">Published</span>
                    <?php else: ?>
                    <span class="text-xs font-medium text-slate-500 bg-slate-100 px-2 py-0.5 rounded">Draft</span>
                    <?php endif; ?>
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <a href="/admin/collections/<?= $collection['id'] ?>/entries/<?= $e['id'] ?>/edit" class="text-amber-600 hover:underline">Edit</a>
                    <form method="POST" action="/admin/collections/<?= $collection['id'] ?>/entries/<?= $e['id'] ?>/delete" class="inline ml-3"
                          data-confirm="Delete this entry?">
                        <button type="submit" class="text-rose-600 hover:underline">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($entries)): ?>
            <tr><td colspan="<?= count($fields) + 3 ?>" class="px-4 py-10 text-center text-slate-400"><?= $q !== '' ? 'No entries match your search.' : 'No entries yet.' ?></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($total > 0): ?>
<div class="flex items-center justify-between mt-3 text-sm text-slate-500">
    <span>Showing <?= ($page - 1) * $perPage + 1 ?>&ndash;<?= min($total, $page * $perPage) ?> of <?= $total ?> entries</span>
    <div class="flex items-center gap-1">
        <?php if ($page > 1): ?>
        <a class="px-2.5 py-1.5 rounded-md border border-slate-300 hover:bg-slate-100" href="<?= htmlspecialchars($qs(['page' => $page - 1])) ?>">&larr; Prev</a>
        <?php endif; ?>
        <?php
        $start = max(1, $page - 2);
        $end = min($totalPages, $page + 2);
        if ($start > 1) {
            echo '<a class="px-2.5 py-1.5 rounded-md hover:bg-slate-100" href="' . htmlspecialchars($qs(['page' => 1])) . '">1</a>';
            if ($start > 2) echo '<span class="px-1">…</span>';
        }
        for ($i = $start; $i <= $end; $i++) {
            $cls = $i === $page
                ? 'px-2.5 py-1.5 rounded-md bg-indigo-600 text-white font-semibold'
                : 'px-2.5 py-1.5 rounded-md hover:bg-slate-100';
            echo '<a class="' . $cls . '" href="' . htmlspecialchars($qs(['page' => $i])) . '">' . $i . '</a>';
        }
        if ($end < $totalPages) {
            if ($end < $totalPages - 1) echo '<span class="px-1">…</span>';
            echo '<a class="px-2.5 py-1.5 rounded-md hover:bg-slate-100" href="' . htmlspecialchars($qs(['page' => $totalPages])) . '">' . $totalPages . '</a>';
        }
        ?>
        <?php if ($page < $totalPages): ?>
        <a class="px-2.5 py-1.5 rounded-md border border-slate-300 hover:bg-slate-100" href="<?= htmlspecialchars($qs(['page' => $page + 1])) ?>">Next &rarr;</a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<script>
(function () {
    var input = document.getElementById('entry-search');
    if (!input) return;
    var timer = null;
    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () {
            var url = new URL(location.href);
            if (input.value === '') url.searchParams.delete('q'); else url.searchParams.set('q', input.value);
            url.searchParams.delete('page');
            try { sessionStorage.setItem('mv_entry_search_caret', String(input.selectionStart)); } catch (e) {}
            location.href = url.toString();
        }, 400);
    });
    var caret = null;
    try { caret = sessionStorage.getItem('mv_entry_search_caret'); } catch (e) {}
    if (caret !== null) {
        try { sessionStorage.removeItem('mv_entry_search_caret'); } catch (e) {}
        input.focus();
        input.setSelectionRange(parseInt(caret, 10) || 0, parseInt(caret, 10) || 0);
    }
})();
</script>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
