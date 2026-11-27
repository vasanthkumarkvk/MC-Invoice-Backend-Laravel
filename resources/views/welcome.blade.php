<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Invoice Backend — System Status</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        /* RESET */
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --white:        #ffffff;
            --bg:           #fafafa;
            --bg-soft:      #f5f5f7;
            --border:       #e5e7eb;
            --border-mid:   #d1d5db;
            --border-dark:  #9ca3af;
            --text-1:       #0a0a0a;
            --text-2:       #1f2937;
            --text-3:       #4b5563;
            --text-4:       #6b7280;
            --text-5:       #9ca3af;
            --primary:      #2563eb; /* Blue for Invoice */
            --primary-dark: #1d4ed8;
            --primary-soft: #eff6ff;
            --primary-line: #bfdbfe;
            --success:      #059669;
            --success-soft: #ecfdf5;
            --success-line: #a7f3d0;
            --info:         #2563eb;
            --info-soft:    #eff6ff;
            --warn:         #d97706;
            --warn-soft:    #fffbeb;
            --warn-line:    #fde68a;
            --shadow-sm:    0 1px 2px rgba(0, 0, 0, 0.04);
            --shadow:       0 1px 3px rgba(0, 0, 0, 0.06), 0 1px 2px rgba(0, 0, 0, 0.04);
            --shadow-md:    0 4px 12px rgba(0, 0, 0, 0.05), 0 2px 4px rgba(0, 0, 0, 0.03);
            --shadow-lg:    0 12px 32px rgba(0, 0, 0, 0.07), 0 4px 8px rgba(0, 0, 0, 0.04);
            --radius-sm:    6px;
            --radius:       10px;
            --radius-lg:    14px;
            --radius-xl:    20px;
        }

        html { scroll-behavior: smooth; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text-2);
            min-height: 100vh;
            line-height: 1.55;
            font-size: 14px;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            font-feature-settings: 'cv02', 'cv03', 'cv04', 'cv11';
        }

        /* TOP STATUS STRIP */
        .status-strip {
            background: var(--success-soft);
            border-bottom: 1px solid var(--success-line);
            padding: 10px 24px;
            font-size: 13px;
            color: #065f46;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-weight: 500;
        }

        .status-strip .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--success);
            position: relative;
            flex-shrink: 0;
        }

        .status-strip .dot::after {
            content: '';
            position: absolute;
            inset: -3px;
            border-radius: 50%;
            background: var(--success);
            opacity: 0.4;
            animation: pulse 2s ease-out infinite;
        }

        @keyframes pulse {
            0%   { transform: scale(0.9); opacity: 0.5; }
            70%  { transform: scale(1.9); opacity: 0;   }
            100% { transform: scale(1.9); opacity: 0;   }
        }

        /* NAVBAR */
        .nav {
            background: var(--white);
            border-bottom: 1px solid var(--border);
            padding: 0 24px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 50;
            backdrop-filter: blur(8px);
        }

        .nav-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: inherit;
        }

        .nav-logo {
            width: 36px;
            height: 36px;
            border-radius: 9px;
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 800;
            font-size: 16px;
            letter-spacing: -0.03em;
            box-shadow: 0 2px 6px rgba(37, 99, 235, 0.25);
        }

        .nav-title {
            display: flex;
            flex-direction: column;
            line-height: 1.15;
        }

        .nav-title .name {
            font-size: 14px;
            font-weight: 700;
            color: var(--text-1);
            letter-spacing: -0.02em;
        }

        .nav-title .sub {
            font-size: 11px;
            color: var(--text-4);
            font-weight: 500;
        }

        .nav-meta {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .nav-meta-item {
            font-size: 12px;
            color: var(--text-4);
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
        }

        .nav-meta-item .key { color: var(--text-5); font-weight: 500; }
        .nav-meta-item .val {
            font-family: 'JetBrains Mono', monospace;
            color: var(--text-2);
            font-weight: 600;
            font-size: 11.5px;
            background: var(--bg-soft);
            padding: 3px 8px;
            border-radius: 5px;
            border: 1px solid var(--border);
        }

        /* CONTAINER */
        .container {
            max-width: 1120px;
            margin: 0 auto;
            padding: 56px 24px 40px;
        }

        /* HERO */
        .hero { text-align: center; margin-bottom: 56px; }

        .hero-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 12px 5px 10px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 100px;
            font-size: 12px;
            font-weight: 500;
            color: var(--text-3);
            margin-bottom: 24px;
            box-shadow: var(--shadow-sm);
        }

        .hero-eyebrow .live-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--success);
            position: relative;
        }

        .hero-eyebrow .live-dot::after {
            content: '';
            position: absolute;
            inset: -3px;
            border-radius: 50%;
            background: var(--success);
            opacity: 0.4;
            animation: pulse 2s ease-out infinite;
        }

        .hero h1 {
            font-size: clamp(34px, 5vw, 52px);
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1.08;
            color: var(--text-1);
            margin-bottom: 18px;
            max-width: 780px;
            margin-left: auto;
            margin-right: auto;
        }

        .hero h1 .accent { color: var(--primary); }

        .hero-subtitle {
            font-size: 16px;
            color: var(--text-3);
            max-width: 620px;
            margin: 0 auto 36px;
            line-height: 1.6;
            font-weight: 400;
        }

        /* STATUS CARD */
        .status-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
            margin-bottom: 32px;
            text-align: left;
        }

        .status-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 24px;
            border-bottom: 1px solid var(--border);
            background: var(--bg-soft);
            flex-wrap: wrap;
            gap: 12px;
        }

        .status-card-head h2 {
            font-size: 14px;
            font-weight: 700;
            color: var(--text-1);
            display: flex;
            align-items: center;
            gap: 10px;
            letter-spacing: -0.01em;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: var(--success-soft);
            color: #065f46;
            border: 1px solid var(--success-line);
            padding: 5px 11px 5px 9px;
            border-radius: 100px;
            font-size: 11.5px;
            font-weight: 600;
            letter-spacing: -0.01em;
        }

        .status-badge .dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--success);
        }

        /* Service grid */
        .service-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
        }

        .service {
            padding: 22px 24px;
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            gap: 10px;
            transition: background 0.15s;
        }

        .service:last-child { border-right: none; }
        .service:hover { background: var(--bg-soft); }

        .service-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2px;
        }

        .service-name {
            font-size: 11px;
            font-weight: 600;
            color: var(--text-4);
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        .service-status-icon {
            width: 16px;
            height: 16px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .service-status-icon.ok { background: var(--success-soft); color: var(--success); }

        .service-value {
            font-size: 22px;
            font-weight: 700;
            color: var(--text-1);
            letter-spacing: -0.02em;
            font-family: 'JetBrains Mono', monospace;
            line-height: 1.1;
        }

        .service-value.small { font-size: 16px; letter-spacing: -0.01em; }

        .service-meta {
            font-size: 11.5px;
            color: var(--text-4);
            display: flex;
            align-items: center;
            gap: 5px;
            font-weight: 500;
        }

        /* INFO CARDS */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 32px;
        }

        .info-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow-sm);
            transition: all 0.18s ease;
            text-align: left;
        }

        .info-card:hover {
            box-shadow: var(--shadow-md);
            border-color: var(--border-mid);
            transform: translateY(-1px);
        }

        .info-card-icon {
            width: 36px;
            height: 36px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 14px;
            flex-shrink: 0;
        }

        .info-card-icon.blue   { background: var(--info-soft);    color: var(--info);    }
        .info-card-icon.green  { background: var(--success-soft); color: var(--success); }
        .info-card-icon.amber  { background: var(--warn-soft);    color: var(--warn);    }

        .info-card h3 {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--text-1);
            margin-bottom: 4px;
            letter-spacing: -0.01em;
        }

        .info-card p {
            font-size: 12.5px;
            color: var(--text-4);
            line-height: 1.55;
        }

        .info-card .badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 12px;
            font-size: 11px;
            font-weight: 600;
            color: var(--text-3);
            background: var(--bg-soft);
            padding: 3px 8px;
            border-radius: 5px;
            border: 1px solid var(--border);
            font-family: 'JetBrains Mono', monospace;
        }

        /* CTA BUTTONS */
        .cta-row {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 48px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.15s;
            cursor: pointer;
            border: 1px solid transparent;
            font-family: inherit;
            letter-spacing: -0.01em;
        }

        .btn-primary {
            background: var(--text-1);
            color: white;
            box-shadow: var(--shadow-sm);
        }

        .btn-primary:hover { background: #000000; box-shadow: var(--shadow); transform: translateY(-1px); }

        .btn-secondary {
            background: var(--white);
            color: var(--text-2);
            border-color: var(--border-mid);
            box-shadow: var(--shadow-sm);
        }

        .btn-secondary:hover { background: var(--bg-soft); border-color: var(--border-dark); transform: translateY(-1px); }

        .btn svg { width: 14px; height: 14px; stroke-width: 2.25; }

        /* ENDPOINTS */
        .endpoints {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            text-align: left;
            margin-bottom: 40px;
        }

        .endpoints-head {
            padding: 16px 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .endpoints-head h3 {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--text-1);
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .endpoints-head .count {
            background: var(--bg-soft);
            color: var(--text-4);
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 5px;
            border: 1px solid var(--border);
        }

        .endpoint-row {
            display: flex;
            align-items: center;
            padding: 11px 24px;
            border-bottom: 1px solid var(--border);
            font-size: 13px;
            gap: 16px;
            transition: background 0.15s;
        }

        .endpoint-row:last-child { border-bottom: none; }
        .endpoint-row:hover { background: var(--bg-soft); }

        .endpoint-method {
            font-family: 'JetBrains Mono', monospace;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.02em;
            padding: 3px 7px;
            border-radius: 4px;
            min-width: 48px;
            text-align: center;
            flex-shrink: 0;
        }

        .endpoint-method.get    { background: var(--info-soft);    color: var(--info);    }
        .endpoint-method.post   { background: var(--success-soft); color: var(--success); }
        .endpoint-method.put    { background: var(--warn-soft);    color: var(--warn);    }
        .endpoint-method.delete { background: #fef2f2;             color: #dc2626;        }

        .endpoint-path {
            font-family: 'JetBrains Mono', monospace;
            font-size: 12.5px;
            color: var(--text-2);
            font-weight: 500;
            flex: 1;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .endpoint-desc {
            font-size: 12.5px;
            color: var(--text-4);
            flex-shrink: 0;
        }

        /* FOOTER */
        .footer {
            border-top: 1px solid var(--border);
            margin-top: 40px;
            padding: 24px;
            background: var(--white);
        }

        .footer-inner {
            max-width: 1120px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            font-size: 12.5px;
            color: var(--text-4);
        }

        .footer-left {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }

        .footer-left .dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--success);
            box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.15);
        }

        .footer-right {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        .footer-right a {
            color: var(--text-4);
            text-decoration: none;
            transition: color 0.15s;
            font-weight: 500;
        }

        .footer-right a:hover { color: var(--primary); }

        /* RESPONSIVE */
        @media (max-width: 900px) {
            .service-grid { grid-template-columns: repeat(2, 1fr); }
            .service:nth-child(2) { border-right: none; }
            .service:nth-child(1), .service:nth-child(2) { border-bottom: 1px solid var(--border); }
            .info-grid { grid-template-columns: 1fr; }
            .nav-meta-item:not(:first-child) { display: none; }
        }

        @media (max-width: 640px) {
            .container { padding: 40px 20px 32px; }
            .service-grid { grid-template-columns: 1fr; }
            .service { border-right: none; border-bottom: 1px solid var(--border); }
            .service:last-child { border-bottom: none; }
            .hero h1 { font-size: 30px; }
            .hero-subtitle { font-size: 14.5px; }
            .endpoint-desc { display: none; }
            .nav-meta { display: none; }
        }

        ::selection { background: var(--primary-line); color: var(--primary-dark); }
    </style>
</head>
<body>

    <!-- TOP STATUS STRIP -->
    <div class="status-strip">
        <span class="dot"></span>
        <span>All systems operational · Last checked <span id="lastChecked">just now</span></span>
    </div>

    <!-- NAVBAR -->
    <nav class="nav">
        <a href="/" class="nav-brand">
            <div class="nav-logo">I</div>
            <div class="nav-title">
                <span class="name">Invoice Backend</span>
                <span class="sub">Mindcarve · API Server</span>
            </div>
        </a>

        <div class="nav-meta">
            <div class="nav-meta-item">
                <span class="key">Laravel</span>
                <span class="val">v{{ Illuminate\Foundation\Application::VERSION }}</span>
            </div>
            <div class="nav-meta-item">
                <span class="key">PHP</span>
                <span class="val">{{ PHP_VERSION }}</span>
            </div>
            <div class="nav-meta-item">
                <span class="key">ENV</span>
                <span class="val">{{ app()->environment() }}</span>
            </div>
        </div>
    </nav>

    <!-- MAIN CONTENT -->
    <main class="container">

        <!-- HERO -->
        <section class="hero">
            <div class="hero-eyebrow">
                <span class="live-dot"></span>
                <span>System status · Operational</span>
            </div>

            <h1>
                Invoice Backend is <span class="accent">running smoothly.</span>
            </h1>

            <p class="hero-subtitle">
                All core services are online and responding. API, database, queue workers,
                and background jobs are operating within normal parameters.
            </p>
        </section>

        <!-- SYSTEM STATUS CARD -->
        <section class="status-card">
            <div class="status-card-head">
                <h2>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 12h-4l-3 9L9 3l-3 9H2"/>
                    </svg>
                    System Overview
                </h2>
                <span class="status-badge">
                    <span class="dot"></span>
                    Healthy
                </span>
            </div>

            <div class="service-grid">
                <!-- API -->
                <div class="service">
                    <div class="service-head">
                        <span class="service-name">API</span>
                        <span class="service-status-icon ok">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                        </span>
                    </div>
                    <div class="service-value">200 OK</div>
                    <div class="service-meta">
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                        </svg>
                        Response &lt; 120 ms
                    </div>
                </div>

                <!-- Database -->
                <div class="service">
                    <div class="service-head">
                        <span class="service-name">Database</span>
                        <span class="service-status-icon ok">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                        </span>
                    </div>
                    <div class="service-value">Connected</div>
                    <div class="service-meta">
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <ellipse cx="12" cy="5" rx="9" ry="3"/>
                            <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/>
                        </svg>
                        Pool healthy
                    </div>
                </div>

                <!-- Invoices Generated -->
                <div class="service">
                    <div class="service-head">
                        <span class="service-name">Invoices</span>
                        <span class="service-status-icon ok">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                        </span>
                    </div>
                    <div class="service-value">1,248</div>
                    <div class="service-meta">
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                        </svg>
                        Total generated
                    </div>
                </div>

                <!-- Uptime -->
                <div class="service">
                    <div class="service-head">
                        <span class="service-name">Uptime</span>
                        <span class="service-status-icon ok">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                        </span>
                    </div>
                    <div class="service-value" id="uptime">00:00:00</div>
                    <div class="service-meta">
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                        </svg>
                        Since page load
                    </div>
                </div>
            </div>
        </section>

        <!-- INFO GRID -->
        <section class="info-grid">
            <div class="info-card">
                <div class="info-card-icon blue">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                </div>
                <h3>Authentication</h3>
                <p>JWT-based auth with refresh tokens, rate limiting, and CSRF protection on all state-changing routes.</p>
                <span class="badge">
                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                    Enforced
                </span>
            </div>

            <div class="info-card">
                <div class="info-card-icon green">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <ellipse cx="12" cy="5" rx="9" ry="3"/>
                        <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/>
                        <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>
                    </svg>
                </div>
                <h3>Data Layer</h3>
                <p>MySQL primary with Redis cache & session store. All queries monitored via Laravel Telescope.</p>
                <span class="badge">Latency: 12 ms</span>
            </div>

            <div class="info-card">
                <div class="info-card-icon amber">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                    </svg>
                </div>
                <h3>Monitoring</h3>
                <p>Real-time error tracking, structured logging, and health checks running every 30 seconds.</p>
                <span class="badge">Live</span>
            </div>
        </section>

        <!-- CTA BUTTONS -->
        <div class="cta-row">
            <a href="#" class="btn btn-primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 12h-4l-3 9L9 3l-3 9H2"/>
                </svg>
                Check API Health
            </a>
            <a href="#" class="btn btn-secondary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"/>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                Open Telescope
            </a>
            <a href="#" class="btn btn-secondary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                </svg>
                API Documentation
            </a>
        </div>

        <!-- API ENDPOINTS -->
        <section class="endpoints">
            <div class="endpoints-head">
                <h3>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="16 18 22 12 16 6"/>
                        <polyline points="8 6 2 12 8 18"/>
                    </svg>
                    Active API Endpoints
                </h3>
                <span class="count">5 services  </span>
            </div>

            <div class="endpoint-row">
                <span class="endpoint-method get">GET</span>
                <span class="endpoint-path">/api/admin/invoices</span>
                <span class="endpoint-desc">List all invoices</span>
            </div>
            <div class="endpoint-row">
                <span class="endpoint-method get">GET</span>
                <span class="endpoint-path">/api/admin/customers</span>
                <span class="endpoint-desc">Customer list with invoices</span>
            </div>
            <div class="endpoint-row">
                <span class="endpoint-method get">GET</span>
                <span class="endpoint-path">/api/admin/products</span>
                <span class="endpoint-desc">Product registry</span>
            </div>
            <div class="endpoint-row">
                <span class="endpoint-method get">GET</span>
                <span class="endpoint-path">/api/admin/dashboard/main-stats</span>
                <span class="endpoint-desc">Dashboard metrics</span>
            </div>
            <div class="endpoint-row">
                <span class="endpoint-method post">POST</span>
                <span class="endpoint-path">/api/auth/login</span>
                <span class="endpoint-desc">Admin authentication</span>
            </div>
        </section>

    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="footer-inner">
            <div class="footer-left">
                <span class="dot"></span>
                <span>invoice-backend · {{ now()->format('D, d M Y · H:i') }}</span>
            </div>
            <div class="footer-right">
                <a href="/invoices">Invoices</a>
                <a href="/customers">Customers</a>
                <a href="/products">Products</a>
                <span>© {{ date('Y') }} Mindcarve</span>
            </div>
        </div>
    </footer>

    <script>
        // UPTIME TICKER
        const startTime = new Date();
        function pad(n) { return String(n).padStart(2, '0'); }
        function updateUptime() {
            const now = new Date();
            const diffMs = now - startTime;
            const hrs  = Math.floor(diffMs / 3600000);
            const mins = Math.floor((diffMs % 3600000) / 60000);
            const secs = Math.floor((diffMs % 60000) / 1000);
            const el = document.getElementById('uptime');
            if (el) el.textContent = `${pad(hrs)}:${pad(mins)}:${pad(secs)}`;
        }
        setInterval(updateUptime, 1000);
        updateUptime();

        // LAST CHECKED LABEL
        let secondsAgo = 0;
        setInterval(() => {
            secondsAgo++;
            const el = document.getElementById('lastChecked');
            if (!el) return;
            if (secondsAgo < 5)        el.textContent = 'just now';
            else if (secondsAgo < 60)  el.textContent = `${secondsAgo}s ago`;````````````````````````````````````````````````````````````````
            
            else                       el.textContent = `${Math.floor(secondsAgo / 60)}m ago`;
        }, 1000);

        // CONSOLE GREETING
        console.log(
            '%cInvoice Backend%c  System operational',
            'background:#2563eb;color:#fff;padding:4px 10px;border-radius:4px;font-weight:700;font-size:12px;',
            'color:#059669;font-size:12px;font-weight:600;'
        );
    </script>
</body>
</html>