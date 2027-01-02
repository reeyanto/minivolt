<?php
/**
 * Pagination — memakai closure $qs (pembangun query string) + $page, $totalPages, $total, $perPage.
 */
?>
<?php if ($totalPages > 1): ?>
<div class="flex items-center justify-between mt-3 text-sm text-slate-500">
    <span>Showing <?= ($page - 1) * $perPage + 1 ?>&ndash;<?= min($total, $page * $perPage) ?> of <?= $total ?></span>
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
