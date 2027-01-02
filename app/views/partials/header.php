<?php
/**
 * Layout admin: SIDEBAR (kiri) + KONTEN (kanan).
 * Indigo = primary, orange = secondary. Variabel: $pageTitle
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../support/icons.php';

$userId = (int) ($_SESSION['hcms_user_id'] ?? 0);
$isAdmin = $userId !== 0 && App\Models\User::isAdminUser($userId);
$accessibleCollections = $userId !== 0 ? App\Models\User::accessibleCollectionsFor($userId) : [];
$currentUser = $userId !== 0 ? App\Models\User::find($userId) : null;
if ($userId === 0 || !$currentUser) {
    header('Location: /admin/login');
    exit;
}

$currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
// Menu 'Collections' hanya aktif di halaman daftar/builder collection,
// bukan saat berada di dalam salah satu collection (halaman entries).
$isCollectionArea = $currentPath === '/admin/collections'
    || preg_match('#^/admin/collections/(create|\d+/edit)$#', $currentPath) === 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= function_exists('csrf_token') ? csrf_token() : '' ?>">
    <title><?= htmlspecialchars($pageTitle ?? 'Minivolt') ?> — Minivolt</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
<div class="flex min-h-screen">

    <!-- ============ SIDEBAR (left) ============ -->
    <style>
    html, body { overflow-x: clip; }  /* cegah scrollbar horizontal di level halaman */
    /* Transisi halaman: konten utama fade-in halus setiap navigasi */
    @keyframes mv-page-in { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
    main { animation: mv-page-in .2s ease-out; }
    @media (prefers-reduced-motion: reduce) { main { animation: none; } }

    /* Skeleton loading (shimmer) */
    .mv-skeleton { padding: 1rem; }
    .mv-sk-row {
        height: 2.5rem; border-radius: .375rem; margin-bottom: .5rem;
        background: linear-gradient(90deg, #e2e8f0 25%, #f1f5f9 37%, #e2e8f0 63%);
        background-size: 400% 100%;
        animation: mv-shimmer 1.2s linear infinite;
    }
    .mv-sk-row:last-child { margin-bottom: 0; }
    @keyframes mv-shimmer { 0% { background-position: 100% 0; } 100% { background-position: 0 0; } }
    @media (prefers-reduced-motion: reduce) { .mv-sk-row { animation: none; background: #e2e8f0; } }

    /* Search expandable: collapse = ikon di tengah (bg putih, border tipis);
       expand = ikon hilang, hanya placeholder "Search..." */
    .mv-search-wrap { position: relative; display: inline-flex; }
    .mv-search-wrap .mv-ico {
        position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%);
        pointer-events: none; color: #64748b; opacity: 1; transition: opacity .15s ease;
    }
    .mv-search-wrap.mv-open .mv-ico { opacity: 0; }
    input.mv-search {
        height: 2.5rem; width: 2.5rem; border-radius: .375rem;
        border: 1px solid #e2e8f0; background: #ffffff; cursor: pointer;
        padding: 0; font-size: .875rem; color: #0f172a; text-align: center;
        transition: width .2s ease, padding .2s ease, border-color .2s ease;
    }
    input.mv-search.mv-open, input.mv-search:focus {
        width: 13rem; padding: 0 .75rem; text-align: left; cursor: text;
        border-color: #cbd5e1; outline: none;
    }
    input.mv-search:focus { border-color: #6366f1; }
    @media (prefers-reduced-motion: reduce) { input.mv-search { transition: none; } }
    #hcms-tooltip {
        position: fixed; transform: translateY(-50%); z-index: 100;
        background: #1e1b4b; color: #fff; padding: .3rem .6rem; border-radius: .375rem;
        font-size: 12px; font-weight: 500; white-space: nowrap; pointer-events: none;
        opacity: 0; transition: opacity .15s ease; box-shadow: 0 4px 12px rgb(0 0 0 / .25);
    }
    #hcms-tooltip.show { opacity: 1; }
    #hcms-toasts {
        position: fixed; bottom: 2rem; left: 50%; transform: translateX(-50%);
        z-index: 110; display: flex; flex-direction: column; align-items: center; gap: .5rem;
        pointer-events: none; width: max-content; max-width: calc(100vw - 2rem);
    }
    .hcms-toast {
        display: flex; align-items: center; gap: .625rem;
        background: rgba(15, 23, 42, .95); color: #fff;
        font-size: .875rem; padding: .625rem 1.25rem; border-radius: 9999px;
        box-shadow: 0 8px 24px rgb(0 0 0 / .35);
        opacity: 0; transform: translateY(24px);
        animation: hcms-toast-up .3s cubic-bezier(.21,1.02,.73,1) forwards;
        max-width: 100%;
    }
    .hcms-toast.leaving { animation: hcms-toast-down .25s ease forwards; }
    .hcms-toast .dot { width: .5rem; height: .5rem; border-radius: 9999px; flex-shrink: 0; }
    .hcms-toast.success .dot { background: #34d399; }
    .hcms-toast.error .dot { background: #fb7185; }
    @keyframes hcms-toast-up { from { opacity: 0; transform: translateY(24px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes hcms-toast-down { from { opacity: 1; transform: translateY(0); } to { opacity: 0; transform: translateY(24px); } }
    #sidebar { transition: width .2s ease; overflow-x: hidden; }
    #sidebar.collapsed { width: 4.5rem; }
    #sidebar.collapsed .menu-text, #sidebar.collapsed .menu-group-label, #sidebar.collapsed #brandText { display: none; }
    #sidebar .menu-item { margin-top: 3px; margin-bottom: 3px; }  /* jarak antar menu lebih lega */
    #sidebar.collapsed .menu-item { justify-content: center; }
    #sidebar.collapsed .sidebar-empty { display: none; }
</style>
<div id="hcms-tooltip" role="tooltip"></div>
<aside id="sidebar" class="w-64 shrink-0 bg-indigo-950 text-white flex flex-col sticky top-0 h-screen">
        <div class="px-5 h-[72px] flex items-center border-b border-white/10">
            <a href="/admin/collections" class="flex items-center gap-2 font-bold">
                <span class="h-8 w-8 shrink-0 rounded-md bg-indigo-500 inline-flex items-center justify-center"><?= Heroicons::render('bolt', 'h-5 w-5') ?></span>
                <span id="brandText" class="whitespace-nowrap">Mini<span class="text-orange-400">volt</span> CMS</span>
            </a>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6 text-sm">
            <div>
                <p class="menu-group-label px-2 mb-2 text-[11px] font-semibold uppercase tracking-wider text-indigo-300 whitespace-nowrap">Menu</p>
                <a href="/admin/collections" data-label="Collections"
                   class="menu-item flex items-center gap-3 px-2 py-2 rounded-md <?= $isCollectionArea ? 'bg-white/10 font-semibold' : 'hover:bg-white/5 text-indigo-100' ?>">
                    <?= Heroicons::render('squares-2x2', 'h-5 w-5 shrink-0') ?> <span class="menu-text truncate">Collections</span>
                </a>
                <a href="/admin/api" data-label="API Docs"
                   class="menu-item flex items-center gap-3 px-2 py-2 rounded-md <?= $currentPath === '/admin/api' ? 'bg-white/10 font-semibold' : 'hover:bg-white/5 text-indigo-100' ?>">
                    <?= Heroicons::render('code-bracket', 'h-5 w-5 shrink-0') ?> <span class="menu-text truncate">API Docs</span>
                </a>
                <?php if ($isAdmin): ?>
                <a href="/admin/users" data-label="Users"
                   class="menu-item flex items-center gap-3 px-2 py-2 rounded-md <?= $currentPath === '/admin/users' ? 'bg-white/10 font-semibold' : 'hover:bg-white/5 text-indigo-100' ?>">
                    <?= Heroicons::render('users', 'h-5 w-5 shrink-0') ?> <span class="menu-text truncate">Users</span>
                </a>
                <a href="/admin/roles" data-label="Roles"
                   class="menu-item flex items-center gap-3 px-2 py-2 rounded-md <?= $currentPath === '/admin/roles' ? 'bg-white/10 font-semibold' : 'hover:bg-white/5 text-indigo-100' ?>">
                    <?= Heroicons::render('shield-check', 'h-5 w-5 shrink-0') ?> <span class="menu-text truncate">Roles</span>
                </a>
                <?php endif; ?>
            </div>

            <div>
                <p class="menu-group-label px-2 mb-2 text-[11px] font-semibold uppercase tracking-wider text-orange-400 whitespace-nowrap">Collections</p>
                <?php foreach ($accessibleCollections as $menuCollection): ?>
                <a href="/admin/collections/<?= $menuCollection['id'] ?>/entries"
                   data-label="<?= htmlspecialchars($menuCollection['name']) ?>"
                   class="menu-item flex items-center gap-3 px-2 py-2 rounded-md <?= str_starts_with($currentPath, '/admin/collections/' . $menuCollection['id'] . '/entries') ? 'bg-white/10 font-semibold' : 'hover:bg-white/5 text-indigo-100' ?>">
                    <?= Heroicons::render('document-text', 'h-5 w-5 shrink-0') ?>
                    <span class="menu-text truncate"><?= htmlspecialchars($menuCollection['name']) ?></span>
                </a>
                <?php endforeach; ?>
                <?php if (empty($accessibleCollections)): ?>
                <p class="sidebar-empty px-2 text-xs text-indigo-300/70">No collections assigned.</p>
                <?php endif; ?>
            </div>
        </nav>

    </aside>

    <!-- ============ CONTENT (right) ============ -->
    <div class="flex-1 min-w-0 flex flex-col">

        <!-- ============ NAVBAR (top) ============ -->
        <header class="sticky top-0 z-30 bg-white border-b border-slate-200 px-4 sm:px-8 h-[72px] flex items-center justify-between">
            <button type="button" id="sidebarToggle" title="Toggle sidebar" aria-label="Toggle sidebar"
                    class="h-9 w-9 rounded-md inline-flex items-center justify-center text-slate-600 hover:bg-slate-100 focus:outline-none">
                <?= Heroicons::render('bars-3', 'h-6 w-6') ?>
            </button>
            <div class="relative" id="userMenuWrap">
                <button type="button" id="userMenuBtn"
                        class="flex items-center gap-2 rounded-md px-2 py-1.5 hover:bg-slate-100 focus:outline-none">
                    <span class="h-8 w-8 rounded-full bg-indigo-600 text-white text-xs font-bold inline-flex items-center justify-center uppercase">
                        <?= htmlspecialchars(mb_substr($currentUser['name'], 0, 1)) ?>
                    </span>
                    <span class="text-sm font-semibold"><?= htmlspecialchars($currentUser['name']) ?></span>
                    <?= Heroicons::render('chevron-down', 'h-4 w-4 text-slate-400') ?>
                </button>
                <div id="userMenuPanel" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-md border border-slate-200 shadow-lg py-1 z-40">
                    <div class="px-4 py-2 border-b border-slate-100">
                        <p class="text-sm font-semibold truncate"><?= htmlspecialchars($currentUser['name']) ?></p>
                        <p class="text-xs text-slate-500 truncate"><?= htmlspecialchars($currentUser['email']) ?></p>
                    </div>
                    <a href="/admin/profile"
                       class="flex items-center gap-2 px-4 py-2 text-sm hover:bg-slate-50 <?= $currentPath === '/admin/profile' ? 'font-semibold text-indigo-600' : 'text-slate-700' ?>">
                        <?= Heroicons::render('user-circle', 'h-4 w-4') ?> Profile
                    </a>
                    <a href="/admin/logout"
                       class="flex items-center gap-2 px-4 py-2 text-sm font-semibold text-orange-500 hover:bg-orange-50">
                        <?= Heroicons::render('arrow-right-on-rectangle', 'h-4 w-4') ?> Logout
                    </a>
                </div>
            </div>
        </header>
        <script>
        (function () {
            var btn = document.getElementById('userMenuBtn');
            var panel = document.getElementById('userMenuPanel');
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                panel.classList.toggle('hidden');
            });
            document.addEventListener('click', function () {
                panel.classList.add('hidden');
            });
        })();
        </script>
        <script>
        (function () {
            var sb = document.getElementById('sidebar');
            var btn = document.getElementById('sidebarToggle');
            function apply(collapsed) {
                sb.classList.toggle('collapsed', collapsed);
                try { localStorage.setItem('hcms_sidebar', collapsed ? 'collapsed' : 'expanded'); } catch (e) {}
            }
            btn.addEventListener('click', function () {
                if (tip) tip.classList.remove('show');
                apply(!sb.classList.contains('collapsed'));
            });
            // Tooltip menu saat collapse (elemen fixed -> tidak menciptakan overflow)
            var tip = document.getElementById('hcms-tooltip');
            document.addEventListener('mouseover', function (e) {
                var item = e.target.closest ? e.target.closest('#sidebar .menu-item') : null;
                if (!tip) return;
                if (item && sb.classList.contains('collapsed') && item.dataset.label) {
                    var r = item.getBoundingClientRect();
                    tip.textContent = item.dataset.label;
                    tip.style.left = (r.right + 10) + 'px';
                    tip.style.top = Math.round(r.top + r.height / 2) + 'px';
                    tip.classList.add('show');
                } else if (!e.target.closest || !e.target.closest('#hcms-tooltip')) {
                    tip.classList.remove('show');
                }
            });
            window.addEventListener('scroll', function () { if (tip) tip.classList.remove('show'); }, true);
            try { apply(localStorage.getItem('hcms_sidebar') === 'collapsed'); } catch (e) {}
        })();
        
</script>

        <main class="p-4 sm:px-8 sm:py-6 flex-1">
        <div class="w-full">
        <?php
        ?>
