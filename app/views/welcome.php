<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Minivolt — Headless CMS</title>
    <style>
        * { box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background-color: #f8fafc;
            background-image:
                radial-gradient(ellipse 60% 50% at 15% 10%, rgba(139, 92, 246, 0.07), transparent),
                radial-gradient(ellipse 50% 45% at 90% 90%, rgba(14, 165, 233, 0.07), transparent);
            color: #0f172a;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .card {
            width: 100%;
            max-width: 540px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: 56px 48px 44px;
            text-align: center;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 8px 24px rgba(15, 23, 42, 0.05);
        }
        .logo {
            width: 64px;
            height: 64px;
            margin: 0 auto 24px;
            display: block;
        }
        h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 700;
            letter-spacing: -0.03em;
        }
        .tagline {
            margin: 10px auto 0;
            max-width: 40ch;
            font-size: 15px;
            line-height: 1.65;
            color: #64748b;
        }
        .pills {
            display: flex;
            justify-content: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 22px;
        }
        .pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            font-variant-numeric: tabular-nums;
        }
        .pill .dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
        }
        .actions {
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 30px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 22px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: background 0.15s ease, border-color 0.15s ease, transform 0.15s ease;
        }
        .btn-primary {
            background: #0f172a;
            color: #ffffff;
        }
        .btn-primary:hover { background: #1e293b; }
        .hint {
            margin-top: 32px;
            font-size: 13px;
            color: #94a3b8;
        }
        .hint code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 12.5px;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 2px 7px;
            color: #7c3aed;
        }
        @media (prefers-color-scheme: dark) {
            body {
                background-color: #0b1120;
                background-image:
                    radial-gradient(ellipse 60% 50% at 15% 10%, rgba(139, 92, 246, 0.10), transparent),
                    radial-gradient(ellipse 50% 45% at 90% 90%, rgba(14, 165, 233, 0.08), transparent);
                color: #f1f5f9;
            }
            .card {
                background: #111a2e;
                border-color: #1e293b;
                box-shadow: 0 1px 2px rgba(0, 0, 0, 0.3), 0 8px 24px rgba(0, 0, 0, 0.35);
            }
            .tagline { color: #94a3b8; }
            .pill {
                background: #0b1120;
                border-color: #1e293b;
                color: #94a3b8;
            }
            .btn-primary { background: #f1f5f9; color: #0f172a; }
            .btn-primary:hover { background: #e2e8f0; }
            .hint code { background: #0b1120; border-color: #1e293b; color: #a78bfa; }
        }
    </style>
</head>
<body>
    <main class="card">
        <svg class="logo" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <defs>
                <linearGradient id="g" x1="8" y1="8" x2="56" y2="56" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#8b5cf6"/>
                    <stop offset="1" stop-color="#0ea5e9"/>
                </linearGradient>
            </defs>
            <path d="M32 6 56 19v26L32 58 8 45V19L32 6Z" stroke="url(#g)" stroke-width="4" stroke-linejoin="round"/>
            <path d="M8 19l24 13 24-13M32 32v26" stroke="url(#g)" stroke-width="4" stroke-linejoin="round" stroke-linecap="round"/>
        </svg>

        <h1>Minivolt</h1>
        <p class="tagline">Headless CMS ringan yang dibangun di atas MiniMVC — desain collection lewat field builder drag &amp; drop, konten langsung tersedia sebagai REST API.</p>

        <div class="pills">
            <span class="pill"><span class="dot" style="background:#8b5cf6"></span>v<?= htmlspecialchars($version) ?></span>
            <span class="pill"><span class="dot" style="background:#0ea5e9"></span>PHP &ge; 8.0</span>
            <span class="pill"><span class="dot" style="background:#10b981"></span>MIT License</span>
        </div>

        <div class="actions">
            <a class="btn btn-primary" href="/admin/login">Sign in ke Admin</a>
            <a class="btn btn-primary" href="https://github.com/reeyanto/minimvc#readme" target="_blank" rel="noopener noreferrer">Framework MiniMVC</a>
        </div>

        <p class="hint">Konten via REST: <code>/api/v1/{collection}</code></p>
    </main>
</body>
</html>
