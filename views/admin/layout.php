<?php
declare(strict_types=1);

$currentPage = $currentPage ?? 'dashboard';
$pageTitle = $pageTitle ?? 'Dashboard';
$user = $user ?? [];
$schoolName = $schoolName ?? 'SMK Informatika Al-Irsyad Al-Islamiyyah Kota Cirebon';
$academicYear = $academicYear ?? 'TA 2026/2027';
$alertHtml = $alertHtml ?? '';
$renderedContent = $renderedContent ?? '';

$menuItems = [
    'dashboard'        => ['label' => 'Dashboard', 'icon' => '&#9673;'],
    'students'         => ['label' => 'Data Siswa', 'icon' => '&#8226;'],
    'teachers'         => ['label' => 'Data Guru', 'icon' => '&#8226;'],
    'proctors'         => ['label' => 'Data Pengawas', 'icon' => '&#8226;'],
    'classes_subjects' => ['label' => 'Kelas & Mapel', 'icon' => '&#8226;'],
    'assignments'      => ['label' => 'Penugasan Guru', 'icon' => '&#8226;'],
    'rooms'            => ['label' => 'Ruang Ujian', 'icon' => '&#8226;'],
    'exams'            => ['label' => 'Jadwal Ujian', 'icon' => '&#8226;'],
    'monitoring'       => ['label' => 'Monitoring Ujian', 'icon' => '&#8226;'],
    'results'          => ['label' => 'Hasil Ujian', 'icon' => '&#8226;'],
    'activity_logs'    => ['label' => 'Log Aktivitas', 'icon' => '&#8226;'],
    'settings'         => ['label' => 'Pengaturan', 'icon' => '&#8226;'],
    'school_profile'   => ['label' => 'Profil Sekolah', 'icon' => '&#8226;'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> - CBT</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
        }
        .app-shell { display: flex; min-height: 100vh; }
        aside.sidebar {
            width: 252px;
            background: #ffffff;
            border-right: 1px solid #e2e8f0;
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
            transition: width 0.2s ease, transform 0.2s ease;
            flex-shrink: 0;
        }
        aside.sidebar.collapsed { width: 76px; }
        .side-brand {
            padding: 16px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 11px;
        }
        .side-logo {
            width: 38px; height: 38px; border-radius: 10px;
            background: linear-gradient(135deg, #1d4ed8, #1e3a8a);
            color: #fff; font-weight: 800; font-size: 0.9rem;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .side-brand-text { overflow: hidden; }
        .side-brand-title { font-weight: 800; font-size: 0.98rem; line-height: 1.2; color: #0f172a; }
        .side-brand-sub { font-size: 0.72rem; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px; }
        aside.sidebar.collapsed .side-brand-text,
        aside.sidebar.collapsed .menu-label,
        aside.sidebar.collapsed .menu-section-title,
        aside.sidebar.collapsed .side-user-info { display: none; }
        .menu-section-title {
            padding: 14px 18px 6px;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.07em;
            color: #94a3b8;
            text-transform: uppercase;
        }
        nav.side-nav { padding: 4px 10px; flex: 1; overflow-y: auto; }
        a.nav-item {
            display: flex; align-items: center; gap: 10px;
            padding: 9px 12px; margin-bottom: 3px;
            border-radius: 8px; text-decoration: none;
            color: #334155; font-size: 0.86rem; font-weight: 500;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .nav-icon { font-size: 0.85rem; width: 16px; text-align: center; opacity: 0.8; flex-shrink: 0; }
        a.nav-item:hover { background: #f1f5f9; color: #0f172a; }
        a.nav-item.active { background: #1e3a8a; color: #ffffff; font-weight: 600; }
        a.nav-item.active .nav-icon { opacity: 1; }
        .side-footer {
            border-top: 1px solid #e2e8f0;
            padding: 12px;
            background: #f8fafc;
        }
        .side-user-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 8px; }
        .side-avatar {
            width: 34px; height: 34px; border-radius: 9px;
            background: #dbeafe; color: #1e3a8a; font-weight: 800; font-size: 0.82rem;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .side-user-name { font-size: 0.8rem; font-weight: 700; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .side-user-role { font-size: 0.72rem; color: #64748b; }
        .btn-collapse {
            width: 100%; border: 1px solid #e2e8f0; background: #ffffff;
            color: #475569; font-size: 0.76rem; font-weight: 600; padding: 6px 8px;
            cursor: pointer; border-radius: 7px;
        }
        .btn-collapse:hover { background: #e2e8f0; color: #0f172a; }
        .main-area { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        header.topbar {
            background: #ffffff; border-bottom: 1px solid #e2e8f0;
            padding: 13px 24px; display: flex; align-items: center;
            justify-content: space-between; gap: 12px; flex-wrap: wrap;
            position: sticky; top: 0; z-index: 20;
        }
        .top-left { display: flex; align-items: center; gap: 12px; }
        .btn-burger {
            border: 1px solid #cbd5e1; background: #fff; border-radius: 8px;
            padding: 6px 10px; cursor: pointer; font-size: 0.95rem; color: #0f172a;
        }
        .btn-burger:hover { background: #f8fafc; }
        .top-title { margin: 0; font-size: 1.08rem; font-weight: 800; color: #0f172a; }
        .top-sub { font-size: 0.75rem; color: #64748b; margin-top: 1px; }
        .top-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .pill { font-size: 0.75rem; padding: 6px 11px; border-radius: 8px; border: 1px solid #e2e8f0; background: #f8fafc; color: #334155; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; }
        a.pill:hover { background: #f1f5f9; color: #0f172a; }
        .pill-ok { background: #ecfdf5; border-color: #a7f3d0; color: #047857; }
        .pill-role { background: #eff6ff; border-color: #bfdbfe; color: #1e3a8a; cursor: default; }
        .pill-logout { background: #fef2f2; border-color: #fecaca; color: #b91c1c; }
        .pill-logout:hover { background: #fee2e2; }
        main.content { padding: 22px 24px; max-width: 1400px; width: 100%; margin: 0 auto; }
        @media (max-width: 768px) {
            aside.sidebar { position: fixed; top: 0; bottom: 0; left: 0; height: 100vh; z-index: 30; transform: translateX(-100%); }
            aside.sidebar.open { transform: translateX(0); }
            header.topbar, main.content { padding-left: 16px; padding-right: 16px; }
        }
    </style>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="adminSidebar">
        <div class="side-brand">
            <div class="side-logo">CBT</div>
            <div class="side-brand-text">
                <div class="side-brand-title">CBT</div>
                <div class="side-brand-sub" title="<?= htmlspecialchars($schoolName . ' · ' . $academicYear, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?> &#183; <?= htmlspecialchars($academicYear, ENT_QUOTES, 'UTF-8') ?>
                </div>
            </div>
        </div>
        <div class="menu-section-title">Menu Utama</div>
        <nav class="side-nav">
            <?php foreach ($menuItems as $slug => $item): ?>
                <?php $isActive = ($currentPage === $slug); ?>
                <a class="nav-item<?= $isActive ? ' active' : '' ?>" href="index.php?page=<?= urlencode($slug) ?>">
                    <span class="nav-icon"><?= $item['icon'] ?></span>
                    <span class="menu-label"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="side-footer">
            <div class="side-user-row">
                <div style="display:flex;align-items:center;gap:8px;min-width:0;">
                    <div class="side-avatar"><?= strtoupper(substr((string) ($user['full_name'] ?? 'A'), 0, 1)) ?></div>
                    <div class="side-user-info">
                        <div class="side-user-name"><?= htmlspecialchars((string) ($user['full_name'] ?? 'Administrator'), ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="side-user-role">Administrator</div>
                    </div>
                </div>
                <a class="pill pill-logout" href="logout.php" title="Keluar">Keluar</a>
            </div>
            <button type="button" class="btn-collapse" id="btnCollapseSide">&#171; Sembunyikan Sidebar</button>
        </div>
    </aside>
    <div class="main-area">
        <header class="topbar">
            <div class="top-left">
                <button type="button" class="btn-burger" id="btnBurgerSide" aria-label="Toggle menu">&#9776;</button>
                <div>
                    <h1 class="top-title"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                    <div class="top-sub"><?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?> - Portal Administrator</div>
                </div>
            </div>
            <div class="top-actions">
                <span class="pill pill-ok">&#9679; Tersinkron</span>
                <a class="pill" href="index.php?page=<?= urlencode($currentPage) ?>">&#8635; Refresh</a>
                <span class="pill pill-role">Administrator</span>
            </div>
        </header>
        <main class="content">
            <?php if ($alertHtml !== '') { echo $alertHtml; } ?>
            <?php if ($renderedContent !== '') { echo $renderedContent; } elseif (isset($contentView) && is_string($contentView) && is_file($contentView)) { require $contentView; } ?>
        </main>
    </div>
</div>
<script>
(function() {
    const sidebar = document.getElementById('adminSidebar');
    const btnCollapse = document.getElementById('btnCollapseSide');
    const btnBurger = document.getElementById('btnBurgerSide');
    if (btnCollapse && sidebar) {
        btnCollapse.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            btnCollapse.innerHTML = sidebar.classList.contains('collapsed') ? '&#187;' : '&#171; Sembunyikan Sidebar';
        });
    }
    if (btnBurger && sidebar) {
        btnBurger.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                sidebar.classList.toggle('open');
            } else {
                sidebar.classList.toggle('collapsed');
            }
        });
    }
})();
</script>
</body>
</html>