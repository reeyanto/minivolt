<?php
/**
 * Search expandable (ikon -> field melebar saat fokus/diklik).
 * Variabel: [$searchValue] nilai q saat ini.
 */
$value = trim((string) ($searchValue ?? ''));
$open = $value !== '';
?>
<div class="mv-search-wrap relative<?= $open ? ' mv-open' : '' ?>">
    <?= Heroicons::render('magnifying-glass', 'h-5 w-5 mv-ico') ?>
    <input type="text" class="mv-search<?= $open ? ' mv-open' : '' ?>" value="<?= htmlspecialchars($value) ?>"
           placeholder="<?= $open ? 'Search...' : '' ?>" autocomplete="off" data-param="q">
</div>
