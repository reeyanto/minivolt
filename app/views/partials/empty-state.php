<?php
/**
 * Empty state reusable.
 * Variabel: $esIcon, $esTitle, $esDescription, [$esCtaHref, $esCtaLabel]
 */
?>
<div class="py-14 flex flex-col items-center text-center">
    <div class="h-16 w-16 rounded-full bg-indigo-50 text-indigo-400 inline-flex items-center justify-center mb-4">
        <?= Heroicons::render($esIcon ?? 'square-2-stack', 'h-8 w-8') ?>
    </div>
    <h3 class="text-base font-semibold text-slate-700"><?= htmlspecialchars($esTitle ?? 'Nothing here yet') ?></h3>
    <p class="mt-1 text-sm text-slate-400 max-w-xs"><?= htmlspecialchars($esDescription ?? '') ?></p>
    <?php if (!empty($esCtaHref)): ?>
    <a href="<?= htmlspecialchars($esCtaHref) ?>"
       class="mt-5 rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 transition-colors">
        <?= htmlspecialchars($esCtaLabel ?? 'Get started') ?>
    </a>
    <?php endif; ?>
</div>
