<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in — Minivolt</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100">
<!-- Navbar mobile: hanya logo + nama -->
<div class="lg:hidden flex items-center gap-3 px-6 py-4 bg-white border-b border-slate-200">
    <span class="h-9 w-9 rounded-md bg-indigo-600 inline-flex items-center justify-center text-lg">⚡</span>
    <span class="text-base font-bold text-slate-900">Mini<span class="text-orange-500">volt</span> CMS</span>
</div>

<div class="grid lg:min-h-screen lg:grid-cols-2">

    <!-- ============ KIRI: apa ini ============ -->
    <div id="login-left" class="relative overflow-hidden hidden lg:flex flex-col justify-center bg-gradient-to-br from-slate-950 via-indigo-950 to-indigo-700 text-white px-8 sm:px-14 py-12">
        <div class="pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-orange-500/20 blur-2xl"></div>
        <div class="pointer-events-none absolute bottom-0 left-0 h-40 w-40 rounded-tl-full bg-orange-500/10"></div>
        <div id="login-spotlight" class="pointer-events-none absolute inset-0 opacity-0 transition-opacity duration-500 ease-out"
             style="background: radial-gradient(560px circle at var(--mx, 50%) var(--my, 50%), rgba(255,255,255,.13) 0%, rgba(255,255,255,.05) 35%, transparent 65%);"></div>

        <div class="relative max-w-lg">
            <div class="flex items-center gap-3 mb-8">
                <span class="h-10 w-10 rounded-md bg-indigo-500 inline-flex items-center justify-center text-xl">⚡</span>
                <span class="text-lg font-bold">Mini<span class="text-orange-400">volt</span> CMS</span>
            </div>

            <h1 class="text-3xl sm:text-4xl font-extrabold leading-tight mb-4">
                Manage any content,<br>
                    <span class="text-orange-400">without touching code.</span>
            </h1>
            <p class="text-indigo-200 leading-relaxed mb-8">
                A lightweight headless CMS built on MiniMVC. Collections are plug-and-play:
                just <span class="text-orange-300 font-medium">drag &amp; drop fields</span> — text,
                textarea, number, email, date, radio, dropdown, checkbox — and your content
                is instantly available as a REST API for any frontend.
            </p>

            <ul class="space-y-4 text-sm text-indigo-100">
                <li class="flex items-start gap-3">
                    <span class="mt-0.5 h-5 w-5 shrink-0 rounded-md bg-orange-500 inline-flex items-center justify-center text-[11px] font-bold">1</span>
                    <span><strong class="text-white">Create a collection</strong> — e.g. "News", "Products", or "Branch Addresses".</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="mt-0.5 h-5 w-5 shrink-0 rounded-md bg-orange-500 inline-flex items-center justify-center text-[11px] font-bold">2</span>
                    <span><strong class="text-white">Design fields</strong> — drag the field types you need, set labels &amp; options.</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="mt-0.5 h-5 w-5 shrink-0 rounded-md bg-orange-500 inline-flex items-center justify-center text-[11px] font-bold">3</span>
                    <span><strong class="text-white">Fill in content</strong> — forms follow the fields you designed.</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="mt-0.5 h-5 w-5 shrink-0 rounded-md bg-orange-500 inline-flex items-center justify-center text-[11px] font-bold">4</span>
                    <span><strong class="text-white">Consume via API</strong> — <code class="font-mono text-orange-300">/api/v1/{collection}</code> with X-API-KEY.</span>
                </li>
            </ul>
        </div>
    </div>

    <!-- ============ KANAN: form login ============ -->
    <div class="flex items-center justify-center px-6 sm:px-12 py-10 lg:py-12 bg-slate-100">
        <div class="w-full max-w-md bg-white rounded-xl border border-slate-200 shadow-sm p-8">
            <h2 class="text-2xl font-bold text-slate-900">Sign In</h2>
            <p class="mt-1 text-sm text-slate-500 mb-8">Sign in to manage your content.</p>

            <?php if (!empty($errors['login'])): ?>
                <div class="mb-4 rounded-md bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
                    <?= htmlspecialchars($errors['login'][0]) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="/admin/login" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Email <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" required autocomplete="off" placeholder="Email Address"
                           class="w-full h-10 rounded-md border border-slate-300 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Password <span class="text-rose-500">*</span></label>
                    <input type="password" name="password" required autocomplete="off" placeholder="••••••••"
                           class="w-full h-10 rounded-md border border-slate-300 px-3 focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <button type="submit"
                        class="w-full h-10 rounded-md bg-indigo-600 text-white font-semibold hover:bg-indigo-500 active:scale-[.96] active:bg-indigo-700 focus:ring-2 focus:ring-orange-400 transition-all duration-150 select-none">
                    Sign in
                </button>
            </form>

            <p class="mt-6 text-xs text-slate-400 text-center">
                Managed in the admin, consumed over REST — <span class="text-orange-500 font-medium">headless</span> from day one.
            </p>
        </div>
    </div>
</div>

<script>
(function () {
    var panel = document.getElementById('login-left');
    var spot = document.getElementById('login-spotlight');
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!panel || !spot || reduceMotion) return;

    panel.addEventListener('pointermove', function (e) {
        var rect = panel.getBoundingClientRect();
        spot.style.setProperty('--mx', (e.clientX - rect.left) + 'px');
        spot.style.setProperty('--my', (e.clientY - rect.top) + 'px');
        spot.style.opacity = '1';
    });

    panel.addEventListener('pointerleave', function () {
        spot.style.opacity = '0';
    });
})();
</script>
</body>
</html>
