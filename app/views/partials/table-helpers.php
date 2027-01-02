<?php
/**
 * Helper tabel (dipakai entries, users, roles index):
 * butuh variabel $q, $sort, $dir dari controller.
 * Menghasilkan closure $qs (query string) dan $sortLink (header kolom sortir).
 */
$qs = function (array $overrides = []) use ($q, $sort, $dir): string {
    $params = array_filter(['q' => $q, 'sort' => $sort, 'dir' => $dir], fn ($v) => $v !== '' && $v !== null);
    return '?' . http_build_query(array_merge($params, $overrides));
};

/** Header kolom sortir - chevron Heroicons. */
$sortLink = function (string $key, string $label) use ($qs, $sort, $dir): string {
    $nextDir = ($sort === $key && $dir === 'asc') ? 'desc' : 'asc';
    $active = $sort === $key;
    $icon = $active
        ? Heroicons::render($dir === 'asc' ? 'chevron-up' : 'chevron-down', 'h-3.5 w-3.5 inline-block text-indigo-600')
        : Heroicons::render('chevron-up-down', 'h-3.5 w-3.5 inline-block text-slate-400');
    return '<a class="inline-flex items-center gap-1 hover:text-indigo-600 whitespace-nowrap" href="' . htmlspecialchars($qs(['sort' => $key, 'dir' => $nextDir, 'page' => null])) . '">'
        . '<span>' . htmlspecialchars($label) . '</span>' . $icon . '</a>';
};
