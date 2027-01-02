<?php
// Versi MiniMVC dari package ter-install (composer.lock), bukan dari composer.json proyek.
$minimvcVersion = '';
if (class_exists(\Composer\InstalledVersions::class)) {
    try {
        $minimvcVersion = ltrim((string) \Composer\InstalledVersions::getPrettyVersion('reeyanto/minimvc'), 'v');
    } catch (\Throwable $e) {
        $minimvcVersion = '';
    }
}
?>
<?php
$toasts = [];
if (!empty($_SESSION['_flash']['success'])) { $toasts[] = ['type' => 'success', 'msg' => $_SESSION['_flash']['success']]; unset($_SESSION['_flash']['success']); }
if (!empty($_SESSION['_flash']['error']))   { $toasts[] = ['type' => 'error',   'msg' => $_SESSION['_flash']['error']];   unset($_SESSION['_flash']['error']); }
?>
        </div>
        </main>
        <footer class="px-4 sm:px-8 pb-4 text-[11px] text-slate-400 text-right">
            Minivolt — headless CMS built on
            <a href="https://github.com/reeyanto/minimvc" target="_blank" rel="noopener"
               class="font-bold text-orange-500 hover:text-orange-400 hover:underline">MiniMVC v<?= htmlspecialchars($minimvcVersion ?? '') ?></a>
            — content via REST: <code class="font-mono">/api/v1/{collection}</code>
        </footer>
    </div><!-- /konten -->
</div><!-- /flex -->

<style>
    #confirm-modal { display: none; }
    #confirm-modal.open { display: flex; }
    #confirm-overlay { transition: opacity .2s ease; }
    #confirm-card { transition: opacity .2s ease, transform .2s cubic-bezier(.21,1.02,.73,1); }
    #confirm-modal.open #confirm-overlay { opacity: 1; }
    #confirm-modal.open #confirm-card { opacity: 1; transform: translateY(0) scale(1); }
    #confirm-modal.closing #confirm-overlay { opacity: 0; }
    #confirm-modal.closing #confirm-card { opacity: 0; transform: translateY(12px) scale(.95); }
</style>

<div id="confirm-modal" class="fixed inset-0 z-[90] items-center justify-center p-4" aria-hidden="true">
    <div id="confirm-overlay" class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm opacity-0"></div>
    <div id="confirm-card" class="relative w-full max-w-sm bg-white rounded-lg shadow-xl p-5 opacity-0 translate-y-3 scale-95">
        <div class="flex items-start gap-3">
            <div class="h-10 w-10 shrink-0 rounded-full bg-rose-100 text-rose-600 inline-flex items-center justify-center">
                <?= Heroicons::render('trash', 'h-5 w-5') ?>
            </div>
            <div class="min-w-0">
                <h3 class="font-semibold leading-snug">Please confirm</h3>
                <p id="confirm-message" class="text-sm text-slate-500 mt-1"></p>
            </div>
        </div>
        <div class="mt-5 flex gap-3">
            <button type="button" id="confirm-ok"
                    class="flex-1 rounded-md bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500 focus:outline-none">Yes, delete</button>
            <button type="button" id="confirm-cancel"
                    class="flex-1 rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:outline-none">Cancel</button>
        </div>
    </div>
</div>
<div id="hcms-toasts" aria-live="polite">
<?php foreach ($toasts as $t): ?>
    <div class="hcms-toast <?= $t['type'] ?>" data-autohide="1"><span class="dot"></span><span><?= htmlspecialchars($t['msg']) ?></span></div>
<?php endforeach; ?>
</div>
<script src="/js/admin.js"></script>
</body>
</html>
