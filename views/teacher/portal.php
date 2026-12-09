<?php
declare(strict_types=1);

$menu = $teacherMenu ?? getTeacherMenuStructure();
$section = $teacherSection ?? 'dashboard';
$tData = $teacherData ?? [];
$user = $user ?? [];
$schoolName = $schoolName ?? 'SMK Informatika Al-Irsyad Al-Islamiyyah Kota Cirebon';
$academicYear = $academicYear ?? 'TA 2026/2027';
$alertHtml = $alertHtml ?? '';
$csrf = csrfToken();

$activeMeta = $menu[$section] ?? $menu['dashboard'];
$pageTitle = (string) ($activeMeta['title'] ?? 'Dashboard');
$fullName = (string) ($user['full_name'] ?? 'Guru');
$avatarInitial = strtoupper(substr($fullName !== '' ? $fullName : 'G', 0, 1));
$typeLabels = function_exists('getQuestionTypeLabels') ? getQuestionTypeLabels() : [
    'pg'          => 'Pilihan Ganda',
    'pg_kompleks' => 'Pilihan Ganda Kompleks',
    'true_false'  => 'True / False (Benar / Salah)',
    'isian'       => 'Isian Singkat',
    'esai'        => 'Esai / Uraian',
];

$stats = $tData['stats'] ?? ['assignments' => 0, 'questions' => 0, 'exams' => 0, 'avg_score' => 0];
$assignments = $tData['assignments'] ?? [];
$questions = $tData['questions'] ?? [];
$exams = $tData['exams'] ?? [];
$results = $tData['results'] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> - CBT</title>
<style>
  *, *::before, *::after { box-sizing: border-box; }
  body {
    margin: 0;
    font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    background: #f1f5f9;
    color: #0f172a;
  }
  .app-shell { display: flex; min-height: 100vh; }
  aside.sidebar {
    width: 268px;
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
  aside.sidebar.collapsed .menu-meta,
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
    display: flex; align-items: flex-start; gap: 10px;
    padding: 9px 12px; margin-bottom: 3px;
    border-radius: 8px; text-decoration: none;
    color: #334155; font-size: 0.85rem; font-weight: 500;
    transition: background 0.15s ease, color 0.15s ease;
  }
  .nav-icon { font-size: 0.88rem; width: 18px; text-align: center; opacity: 0.85; flex-shrink: 0; margin-top: 1px; }
  .menu-label { display: block; font-weight: 600; line-height: 1.25; }
  .menu-sub { display: block; font-size: 0.71rem; color: #64748b; margin-top: 2px; line-height: 1.3; }
  a.nav-item:hover { background: #f1f5f9; color: #0f172a; }
  a.nav-item.active { background: #1e3a8a; color: #ffffff; font-weight: 600; }
  a.nav-item.active .nav-icon,
  a.nav-item.active .menu-sub { color: #dbeafe; opacity: 1; }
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

  .card {
    background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px;
    padding: 20px; box-shadow: 0 1px 2px rgba(15,23,42,0.04); margin-bottom: 18px;
  }
  .kpi-grid {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 12px; margin-bottom: 18px;
  }
  .kpi-box {
    border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; background: #f8fafc;
  }
  .kpi-box span { display: block; font-size: 0.74rem; color: #64748b; font-weight: 600; }
  .kpi-box strong { display: block; font-size: 1.35rem; font-weight: 800; color: #0f172a; margin-top: 4px; }

  .q-section {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 14px 16px;
    margin-bottom: 14px;
    background: #ffffff;
  }
  .q-section-title {
    font-size: 0.84rem;
    font-weight: 800;
    color: #1e3a8a;
    margin: 0 0 10px;
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .step-num {
    width: 22px; height: 22px; border-radius: 999px;
    background: #1e3a8a; color: #fff; font-size: 0.72rem;
    display: inline-grid; place-items: center; font-weight: 700;
  }
  .field-label {
    display: block;
    font-size: 0.78rem;
    font-weight: 700;
    color: #334155;
    margin-bottom: 5px;
  }
  .req-mark { color: #dc2626; }
  .inp, .sel {
    padding: 9px 11px; border: 1px solid #cbd5e1; border-radius: 8px;
    font-size: 0.85rem; background: #fff; color: #0f172a; width: 100%;
  }
  .inp:focus, .sel:focus {
    outline: none; border-color: #1e3a8a; box-shadow: 0 0 0 3px rgba(30, 58, 138, 0.12);
  }

  /* Rich Editor */
  .editor-wrap {
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    overflow: hidden;
    background: #ffffff;
  }
  .editor-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    padding: 8px 10px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
  }
  .tool-btn {
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #1e293b;
    border-radius: 6px;
    padding: 5px 9px;
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
    line-height: 1.2;
  }
  .tool-btn:hover { background: #eff6ff; border-color: #93c5fd; color: #1e3a8a; }
  .editor-surface {
    min-height: 120px;
    max-height: 360px;
    overflow-y: auto;
    padding: 12px;
    font-size: 0.9rem;
    line-height: 1.55;
    color: #0f172a;
    outline: none;
  }
  .editor-surface:empty::before {
    content: attr(data-placeholder);
    color: #94a3b8;
  }
  .editor-surface pre, .q-rendered pre {
    background: #0f172a;
    color: #f8fafc;
    padding: 10px 12px;
    border-radius: 8px;
    overflow-x: auto;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.8rem;
    margin: 8px 0;
  }
  .editor-surface table, .q-rendered table {
    border-collapse: collapse;
    margin: 8px 0;
    width: 100%;
  }
  .editor-surface th, .editor-surface td, .q-rendered th, .q-rendered td {
    border: 1px solid #cbd5e1;
    padding: 6px 10px;
    font-size: 0.82rem;
  }
  .editor-preview-box {
    margin-top: 10px;
    padding: 10px 12px;
    border-radius: 8px;
    background: #f8fafc;
    border: 1px dashed #cbd5e1;
  }
  .editor-preview-title {
    font-size: 0.72rem;
    font-weight: 700;
    color: #64748b;
    margin-bottom: 4px;
    text-transform: uppercase;
    letter-spacing: 0.04em;
  }

  /* Pilihan Jawaban Vertikal */
  .vertical-options {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }
  .opt-row-vert {
    display: flex;
    align-items: center;
    gap: 10px;
  }
  .opt-badge {
    width: 28px; height: 28px; border-radius: 7px;
    background: #eff6ff; color: #1e3a8a; font-weight: 800;
    font-size: 0.8rem; display: grid; place-items: center; flex-shrink: 0;
  }
  .check-vert-list {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-top: 8px;
  }
  .check-vert-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.84rem;
    font-weight: 600;
    color: #1e293b;
  }

  .meta-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 12px;
  }

  .client-alert {
    display: none;
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #b91c1c;
    padding: 11px 14px;
    border-radius: 10px;
    margin-bottom: 14px;
    font-size: 0.84rem;
    font-weight: 700;
  }

  .submit-footer {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 12px;
    margin-top: 16px;
    padding-top: 14px;
    border-top: 1px solid #e2e8f0;
  }

  .btn-pri {
    background: #1e3a8a; color: #fff; border: none; padding: 10px 18px;
    border-radius: 8px; font-size: 0.86rem; font-weight: 700; cursor: pointer;
  }
  .btn-pri:hover { background: #172554; }
  .btn-del {
    background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;
    padding: 5px 10px; border-radius: 6px; font-size: 0.78rem; font-weight: 700; cursor: pointer;
  }
  .btn-del:hover { background: #fee2e2; }

  .badge-type {
    background: #eff6ff; color: #1e3a8a; padding: 2px 8px; border-radius: 6px;
    font-size: 0.72rem; font-weight: 700; display: inline-block;
  }
  .badge-meta {
    background: #f1f5f9; color: #334155; padding: 2px 7px; border-radius: 6px;
    font-size: 0.71rem; font-weight: 700; display: inline-block; margin-top: 3px;
  }

  table { width: 100%; border-collapse: collapse; }
  th {
    padding: 10px 12px; border-bottom: 1px solid #e2e8f0;
    color: #475569; font-size: 0.72rem; text-transform: uppercase;
    letter-spacing: 0.05em; text-align: left; background: #f8fafc;
  }
  td { padding: 11px 12px; border-bottom: 1px solid #f1f5f9; font-size: 0.84rem; color: #334155; vertical-align: top; }

  /* Modal Konfirmasi Hapus */
  .modal-backdrop {
    position: fixed; inset: 0; background: rgba(15, 23, 42, 0.48);
    display: none; align-items: center; justify-content: center; padding: 16px; z-index: 60;
  }
  .modal-backdrop.show { display: flex; }
  .modal-card {
    background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px;
    max-width: 420px; width: 100%; padding: 20px;
    box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.35);
  }
  .modal-card h3 { margin: 0 0 8px; font-size: 1rem; font-weight: 800; color: #0f172a; }
  .modal-card p { margin: 0 0 18px; font-size: 0.85rem; color: #475569; line-height: 1.5; }
  .modal-actions { display: flex; justify-content: flex-end; gap: 8px; }
  .btn-cancel {
    background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;
    padding: 8px 14px; border-radius: 8px; font-size: 0.82rem; font-weight: 700; cursor: pointer;
  }

  @media (max-width: 768px) {
    aside.sidebar { position: fixed; top: 0; bottom: 0; left: 0; height: 100vh; z-index: 30; transform: translateX(-100%); }
    aside.sidebar.open { transform: translateX(0); }
    header.topbar, main.content { padding-left: 16px; padding-right: 16px; }
  }
</style>
</head>
<body>
<div class="app-shell">
  <aside class="sidebar" id="teacherSidebar">
    <div class="side-brand">
      <div class="side-logo">CBT</div>
      <div class="side-brand-text">
        <div class="side-brand-title">CBT</div>
        <div class="side-brand-sub" title="<?= htmlspecialchars($schoolName . ' · ' . $academicYear, ENT_QUOTES, 'UTF-8') ?>">
          <?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?> &#183; <?= htmlspecialchars($academicYear, ENT_QUOTES, 'UTF-8') ?>
        </div>
      </div>
    </div>
    <div class="menu-section-title">Menu Guru</div>
    <nav class="side-nav">
      <?php foreach ($menu as $slug => $item): ?>
        <?php $isAct = ($section === $slug); ?>
        <a class="nav-item<?= $isAct ? ' active' : '' ?>" href="index.php?section=<?= urlencode($slug) ?>">
          <span class="nav-icon"><?= $item['icon'] ?></span>
          <span class="menu-meta">
            <span class="menu-label"><?= htmlspecialchars((string) $item['title'], ENT_QUOTES, 'UTF-8') ?></span>
            <span class="menu-sub"><?= htmlspecialchars((string) $item['subtitle'], ENT_QUOTES, 'UTF-8') ?></span>
          </span>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="side-footer">
      <div class="side-user-row">
        <div style="display:flex;align-items:center;gap:8px;min-width:0;">
          <div class="side-avatar"><?= htmlspecialchars($avatarInitial, ENT_QUOTES, 'UTF-8') ?></div>
          <div class="side-user-info">
            <div class="side-user-name"><?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></div>
            <div class="side-user-role">Guru</div>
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
          <div class="top-sub"><?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?> - Portal Guru</div>
        </div>
      </div>
      <div class="top-actions">
        <span class="pill pill-ok">&#9679; Tersinkron</span>
        <a class="pill" href="index.php?section=<?= urlencode($section) ?>">&#8635; Refresh</a>
        <span class="pill pill-role">Guru</span>
      </div>
    </header>

    <main class="content">
      <?php if ($alertHtml !== '') { echo $alertHtml; } ?>

      <?php if ($section === 'dashboard'): ?>
        <div class="card">
          <div class="kpi-grid">
            <div class="kpi-box"><span>Penugasan Mapel/Kelas</span><strong><?= (int) $stats['assignments'] ?></strong></div>
            <div class="kpi-box"><span>Total Butir Soal</span><strong><?= (int) $stats['questions'] ?></strong></div>
            <div class="kpi-box"><span>Jadwal Ujian</span><strong><?= (int) $stats['exams'] ?></strong></div>
            <div class="kpi-box"><span>Rata-rata Nilai</span><strong><?= htmlspecialchars((string) $stats['avg_score'], ENT_QUOTES, 'UTF-8') ?></strong></div>
          </div>
          <h2 style="margin:0 0 12px;font-size:1rem;font-weight:800;color:#0f172a;">Penugasan Mengajar Saya</h2>
          <div style="overflow-x:auto;">
            <table>
              <thead><tr><th>Mapel</th><th>Kelas</th><th>Progres Soal</th><th>Status</th></tr></thead>
              <tbody>
                <?php if (empty($assignments)): ?>
                  <tr><td colspan="4" style="text-align:center;color:#64748b;">Belum ada penugasan aktif.</td></tr>
                <?php else: ?>
                  <?php foreach ($assignments as $a): ?>
                    <tr>
                      <td><strong><?= htmlspecialchars((string) $a['subject_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                      <td><?= htmlspecialchars((string) $a['class_name'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= (int) $a['current_questions'] ?> / <?= (int) $a['target_questions'] ?> soal</td>
                      <td><?= !empty($a['is_locked']) ? 'Terkunci' : 'Terbuka' ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($section === 'question_bank'): ?>
        <div class="card">
          <h2 style="margin:0 0 14px;font-size:1.02rem;font-weight:800;color:#0f172a;">Form Tambah Butir Soal</h2>

          <div class="client-alert" id="clientValidationAlert" role="alert"></div>

          <form method="post" enctype="multipart/form-data" id="questionForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="teacher_action" value="create_question">
            <textarea name="question_text" id="questionTextHidden" style="display:none;"></textarea>

            <!-- 1. Mata Pelajaran -->
            <div class="q-section">
              <div class="q-section-title"><span class="step-num">1</span> Mata Pelajaran</div>
              <label class="field-label" for="subjectSelect">Pilih Mata Pelajaran <span class="req-mark">*</span></label>
              <select name="subject_id" id="subjectSelect" class="sel" required>
                <option value="">-- Pilih Mata Pelajaran --</option>
                <?php foreach ($assignments as $a): ?>
                  <option value="<?= (int) $a['subject_id'] ?>">
                    <?= htmlspecialchars((string) $a['subject_name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string) $a['class_name'], ENT_QUOTES, 'UTF-8') ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- 2. Tipe Soal -->
            <div class="q-section">
              <div class="q-section-title"><span class="step-num">2</span> Tipe Soal</div>
              <label class="field-label" for="questionTypeSelect">Jenis Tipe Soal <span class="req-mark">*</span></label>
              <select name="question_type" id="questionTypeSelect" class="sel">
                <option value="pg">Pilihan Ganda</option>
                <option value="pg_kompleks">Pilihan Ganda Kompleks</option>
                <option value="true_false">True / False (Benar / Salah)</option>
                <option value="isian">Isian Singkat</option>
                <option value="esai">Esai / Uraian</option>
              </select>
            </div>

            <!-- 3. Pertanyaan (Rich Editor: Tebal, Miring, Tabel, Gambar, Rumus, Blok Kode) -->
            <div class="q-section">
              <div class="q-section-title"><span class="step-num">3</span> Pertanyaan</div>
              <label class="field-label">Naskah Pertanyaan <span class="req-mark">*</span></label>
              <div class="editor-wrap">
                <div class="editor-toolbar" role="toolbar" aria-label="Format editor pertanyaan">
                  <button type="button" class="tool-btn" data-cmd="bold" title="Tebal (Bold)"><strong>B</strong></button>
                  <button type="button" class="tool-btn" data-cmd="italic" title="Miring (Italic)"><em>I</em></button>
                  <button type="button" class="tool-btn" id="btnInsertTable" title="Sisipkan Tabel">&#9638; Tabel</button>
                  <button type="button" class="tool-btn" id="btnInsertImageUrl" title="Sisipkan Gambar via URL">&#128247; URL Gambar</button>
                  <label class="tool-btn" style="margin:0;" title="Upload File Gambar dari Perangkat">
                    &#128228; Upload Gambar
                    <input type="file" name="question_image" id="questionImageInput" accept="image/jpeg,image/png,image/webp,image/gif" style="display:none;">
                  </label>
                  <button type="button" class="tool-btn" id="btnInsertFormula" title="Sisipkan Rumus / Simbol">&Sigma; Rumus</button>
                  <button type="button" class="tool-btn" id="btnInsertCode" title="Sisipkan Blok Kode">&lt;/&gt; Blok Kode</button>
                </div>
                <div
                  class="editor-surface"
                  id="questionEditor"
                  contenteditable="true"
                  data-placeholder="Tulis pertanyaan di sini. Gunakan toolbar di atas untuk menebalkan, memiringkan, membuat tabel, menyisipkan gambar, rumus, atau blok kode..."
                ></div>
              </div>
              <div id="uploadedFileBadge" style="font-size:0.76rem;color:#047857;font-weight:600;margin-top:6px;"></div>

              <div class="editor-preview-box">
                <div class="editor-preview-title">Pratinjau Pertanyaan</div>
                <div class="q-rendered" id="questionPreview" style="font-size:0.86rem;color:#334155;">Belum ada isi pertanyaan.</div>
              </div>
            </div>

            <!-- 4. Pilihan Jawaban (Susunan Vertikal) & 5. Kunci -->
            <div class="q-section" id="sectionOptionsAndKey">
              <div class="q-section-title"><span class="step-num">4</span> Pilihan Jawaban &amp; <span class="step-num">5</span> Kunci</div>

              <!-- PG -->
              <div id="panel_pg">
                <div class="field-label">Pilihan Jawaban (Vertikal) <span class="req-mark">*</span></div>
                <div class="vertical-options" style="margin-bottom:12px;">
                  <?php foreach (['A', 'B', 'C', 'D', 'E'] as $opt): ?>
                    <div class="opt-row-vert">
                      <span class="opt-badge"><?= $opt ?></span>
                      <input type="text" name="opt_pg_<?= strtolower($opt) ?>" class="inp" placeholder="Isi pilihan <?= $opt ?><?= in_array($opt, ['A', 'B'], true) ? ' (wajib)' : ' (opsional)' ?>">
                    </div>
                  <?php endforeach; ?>
                </div>
                <label class="field-label" for="pgAnswerSelect">Kunci Jawaban <span class="req-mark">*</span></label>
                <select name="pg_answer" id="pgAnswerSelect" class="sel" style="max-width:220px;">
                  <option value="">-- Pilih Kunci --</option>
                  <option value="A">Kunci A</option>
                  <option value="B">Kunci B</option>
                  <option value="C">Kunci C</option>
                  <option value="D">Kunci D</option>
                  <option value="E">Kunci E</option>
                </select>
              </div>

              <!-- PG Kompleks -->
              <div id="panel_pg_kompleks" style="display:none;">
                <div class="field-label">Pilihan Jawaban Kompleks (Vertikal) <span class="req-mark">*</span></div>
                <div class="vertical-options" style="margin-bottom:12px;">
                  <?php foreach (['A', 'B', 'C', 'D', 'E'] as $opt): ?>
                    <div class="opt-row-vert">
                      <span class="opt-badge"><?= $opt ?></span>
                      <input type="text" name="opt_pgk_<?= strtolower($opt) ?>" class="inp" placeholder="Isi opsi <?= $opt ?><?= in_array($opt, ['A', 'B'], true) ? ' (wajib)' : ' (opsional)' ?>">
                    </div>
                  <?php endforeach; ?>
                </div>
                <div class="field-label">Kunci Jawaban Benar (Boleh lebih dari 1) <span class="req-mark">*</span></div>
                <div class="check-vert-list">
                  <?php foreach (['A', 'B', 'C', 'D', 'E'] as $opt): ?>
                    <label class="check-vert-item">
                      <input type="checkbox" name="pgk_answers[]" value="<?= $opt ?>"> Pilihan <?= $opt ?>
                    </label>
                  <?php endforeach; ?>
                </div>
              </div>

              <!-- True / False -->
              <div id="panel_true_false" style="display:none;">
                <div class="field-label">Pilihan Jawaban Tersedia</div>
                <div class="check-vert-list" style="margin-bottom:12px;">
                  <div class="check-vert-item"><span class="opt-badge">T</span> True / Benar</div>
                  <div class="check-vert-item"><span class="opt-badge">F</span> False / Salah</div>
                </div>
                <label class="field-label" for="tfAnswerSelect">Kunci Jawaban <span class="req-mark">*</span></label>
                <select name="tf_answer" id="tfAnswerSelect" class="sel" style="max-width:240px;">
                  <option value="">-- Pilih Kunci --</option>
                  <option value="TRUE">TRUE (Benar)</option>
                  <option value="FALSE">FALSE (Salah)</option>
                </select>
              </div>

              <!-- Isian Singkat -->
              <div id="panel_isian" style="display:none;">
                <label class="field-label" for="isianAnswerInput">Kunci Jawaban Isian Singkat <span class="req-mark">*</span></label>
                <input type="text" name="isian_answer" id="isianAnswerInput" class="inp" placeholder="Masukkan kunci jawaban singkat (contoh: 192.168.10.1 atau OSPF)">
              </div>

              <!-- Esai -->
              <div id="panel_esai" style="display:none;">
                <label class="field-label" for="esaiAnswerInput">Pedoman / Kunci Jawaban Esai <span class="req-mark">*</span></label>
                <input type="text" name="esai_answer" id="esaiAnswerInput" class="inp" placeholder="Masukkan poin kunci / rubrik penilaian esai">
              </div>
            </div>

            <!-- 6. Metadata -->
            <div class="q-section">
              <div class="q-section-title"><span class="step-num">6</span> Metadata</div>
              <div class="meta-grid">
                <div>
                  <label class="field-label" for="cognitiveLevelSelect">Level Kognitif (Bloom) <span class="req-mark">*</span></label>
                  <select name="cognitive_level" id="cognitiveLevelSelect" class="sel" required>
                    <option value="C1">C1 - Mengingat</option>
                    <option value="C2" selected>C2 - Memahami</option>
                    <option value="C3">C3 - Menerapkan</option>
                    <option value="C4">C4 - Menganalisis</option>
                    <option value="C5">C5 - Mengevaluasi</option>
                    <option value="C6">C6 - Mencipta</option>
                  </select>
                </div>
                <div>
                  <label class="field-label" for="topicCategoryInput">Kategori / Topik Materi <span class="req-mark">*</span></label>
                  <input type="text" name="topic_category" id="topicCategoryInput" class="inp" placeholder="Contoh: Routing MikroTik / Subnetting" required>
                </div>
                <div>
                  <label class="field-label" for="weightPointsInput">Bobot / Poin Soal <span class="req-mark">*</span></label>
                  <input type="number" name="weight_points" id="weightPointsInput" class="inp" value="1" min="0.5" max="100" step="0.5" required>
                </div>
              </div>
            </div>

            <!-- 7. Tombol Simpan di Paling Bawah -->
            <div class="submit-footer">
              <button type="submit" class="btn-pri" id="btnSaveQuestion">+ Simpan Soal</button>
            </div>
          </form>
        </div>

        <div class="card">
          <h2 style="margin:0 0 12px;font-size:1rem;font-weight:800;color:#0f172a;">Daftar Soal di Bank Soal</h2>
          <div style="overflow-x:auto;">
            <table>
              <thead>
                <tr>
                  <th>Mapel</th>
                  <th>Tipe</th>
                  <th>Pertanyaan &amp; Pilihan Jawaban</th>
                  <th>Kunci</th>
                  <th>Metadata</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($questions)): ?>
                  <tr><td colspan="6" style="text-align:center;color:#64748b;">Belum ada soal di bank soal Anda.</td></tr>
                <?php else: ?>
                  <?php foreach ($questions as $q): ?>
                    <?php
                    $qType = (string) ($q['question_type'] ?? 'pg');
                    $qTypeLabel = $typeLabels[$qType] ?? strtoupper($qType);
                    $cleanQHtml = sanitizeQuestionHtml((string) ($q['question_text'] ?? ''));
                    $decodedOpts = [];
                    if (!empty($q['options_json'])) {
                        $tmpDec = json_decode((string) $q['options_json'], true);
                        if (is_array($tmpDec)) {
                            $decodedOpts = $tmpDec;
                        }
                    }
                    $cog = (string) ($q['cognitive_level'] ?? 'C2');
                    $top = (string) ($q['topic_category'] ?? '-');
                    $wgt = (string) ($q['weight_points'] ?? '1');
                    ?>
                    <tr>
                      <td><strong><?= htmlspecialchars((string) $q['subject_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                      <td><span class="badge-type"><?= htmlspecialchars($qTypeLabel, ENT_QUOTES, 'UTF-8') ?></span></td>
                      <td>
                        <div class="q-rendered"><?= $cleanQHtml ?></div>
                        <?php if (!empty($decodedOpts) && $qType !== 'true_false'): ?>
                          <div style="display:flex;flex-direction:column;gap:2px;font-size:0.77rem;color:#475569;margin-top:6px;">
                            <?php foreach ($decodedOpts as $k => $v): ?>
                              <div><strong><?= htmlspecialchars((string) $k, ENT_QUOTES, 'UTF-8') ?>.</strong> <?= htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endforeach; ?>
                          </div>
                        <?php endif; ?>
                      </td>
                      <td><strong><?= htmlspecialchars((string) ($q['correct_answer'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></td>
                      <td>
                        <span class="badge-meta"><?= htmlspecialchars($cog, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="badge-meta">Bobot: <?= htmlspecialchars($wgt, ENT_QUOTES, 'UTF-8') ?></span>
                        <div style="font-size:0.75rem;color:#64748b;margin-top:4px;"><?= htmlspecialchars($top !== '' ? $top : '-', ENT_QUOTES, 'UTF-8') ?></div>
                      </td>
                      <td>
                        <button
                          type="button"
                          class="btn-del btn-trigger-delete"
                          data-id="<?= (int) $q['id'] ?>"
                          data-label="<?= htmlspecialchars((string) $q['subject_name'] . ' (' . $qTypeLabel . ')', ENT_QUOTES, 'UTF-8') ?>"
                        >Hapus</button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($section === 'exam_management'): ?>
        <div class="card">
          <h2 style="margin:0 0 12px;font-size:1rem;font-weight:800;color:#0f172a;">Buat &amp; Kelola Ujian</h2>
          <form method="post" style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="teacher_action" value="create_teacher_exam">
            <input type="text" name="title" class="inp" placeholder="Judul Ujian" required style="width:auto;min-width:190px;">
            <select name="subject_id" class="sel" required style="width:auto;">
              <option value="">-- Pilih Mapel --</option>
              <?php foreach ($assignments as $a): ?>
                <option value="<?= (int) $a['subject_id'] ?>"><?= htmlspecialchars((string) $a['subject_name'], ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
            <input type="text" name="class_name" class="inp" placeholder="Kelas (cth: XI TJKT 1)" style="width:auto;">
            <input type="number" name="duration_minutes" class="inp" value="60" min="10" max="300" style="width:95px;">
            <button type="submit" class="btn-pri">+ Buat Ujian</button>
          </form>
          <div style="overflow-x:auto;">
            <table>
              <thead><tr><th>Judul</th><th>Mapel</th><th>Kelas</th><th>Token</th><th>Durasi</th></tr></thead>
              <tbody>
                <?php foreach ($exams as $ex): ?>
                  <tr>
                    <td><strong><?= htmlspecialchars((string) $ex['title'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td><?= htmlspecialchars((string) $ex['subject_name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($ex['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><strong style="color:#059669;"><?= htmlspecialchars((string) ($ex['exam_token'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td><?= (int) $ex['duration_minutes'] ?> mnt</td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($section === 'exam_monitoring'): ?>
        <div class="card">
          <h2 style="margin:0 0 12px;font-size:1rem;font-weight:800;color:#0f172a;">Monitoring Sesi Ujian</h2>
          <div style="overflow-x:auto;">
            <table>
              <thead><tr><th>Ujian</th><th>Kelas</th><th>Token</th><th>Durasi</th><th>Status Sesi</th></tr></thead>
              <tbody>
                <?php foreach ($exams as $ex): ?>
                  <tr>
                    <td><strong><?= htmlspecialchars((string) $ex['title'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td><?= htmlspecialchars((string) ($ex['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><strong><?= htmlspecialchars((string) ($ex['exam_token'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td><?= (int) $ex['duration_minutes'] ?> mnt</td>
                    <td><?= !empty($ex['is_locked']) ? 'Terkunci' : 'Berjalan / Aktif' ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif (in_array($section, ['grading', 'result_analysis', 'grade_reports', 'remedial'], true)): ?>
        <div class="card">
          <h2 style="margin:0 0 12px;font-size:1rem;font-weight:800;color:#0f172a;"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h2>
          <div style="overflow-x:auto;">
            <table>
              <thead><tr><th>Siswa</th><th>Kelas</th><th>Ujian</th><th>Mapel</th><th>Nilai</th><th>Status</th></tr></thead>
              <tbody>
                <?php if (empty($results)): ?>
                  <tr><td colspan="6" style="text-align:center;color:#64748b;">Belum ada data nilai peserta ujian.</td></tr>
                <?php else: ?>
                  <?php foreach ($results as $r): ?>
                    <tr>
                      <td><strong><?= htmlspecialchars((string) $r['student_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                      <td><?= htmlspecialchars((string) ($r['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars((string) $r['exam_title'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars((string) $r['subject_name'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td><strong><?= htmlspecialchars((string) $r['score'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                      <td><?= htmlspecialchars((string) $r['status'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php else: ?>
        <div class="card">
          <h2 style="margin:0 0 12px;font-size:1rem;font-weight:800;color:#0f172a;">Profil Saya</h2>
          <div style="margin-bottom:18px;font-size:0.88rem;line-height:1.6;">
            <div><strong>Nama Lengkap:</strong> <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></div>
            <div><strong>Username:</strong> <?= htmlspecialchars((string) ($user['username'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
            <div><strong>Peran:</strong> Guru</div>
          </div>
          <form method="post" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="teacher_action" value="update_profile_password">
            <input type="password" name="new_password" class="inp" placeholder="Password baru (min. 6 karakter)" required style="width:auto;">
            <button type="submit" class="btn-pri">Ubah Password</button>
          </form>
        </div>
      <?php endif; ?>
    </main>
  </div>
</div>

<!-- Modal Konfirmasi Hapus Soal -->
<div class="modal-backdrop" id="deleteConfirmModal" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
  <div class="modal-card">
    <h3 id="deleteModalTitle">Konfirmasi Hapus Soal</h3>
    <p id="deleteModalDesc">Apakah Anda yakin ingin menghapus butir soal ini? Tindakan ini tidak dapat dibatalkan.</p>
    <form method="post" id="deleteQuestionForm">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="teacher_action" value="delete_question">
      <input type="hidden" name="id" id="deleteQuestionId" value="">
      <div class="modal-actions">
        <button type="button" class="btn-cancel" id="btnCancelDelete">Batal</button>
        <button type="submit" class="btn-del" id="btnConfirmDelete">Ya, Hapus Soal</button>
      </div>
    </form>
  </div>
</div>

<script>
(function() {
  const sidebar = document.getElementById('teacherSidebar');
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

  const qForm = document.getElementById('questionForm');
  const subjectSelect = document.getElementById('subjectSelect');
  const typeSelect = document.getElementById('questionTypeSelect');
  const editor = document.getElementById('questionEditor');
  const hiddenInput = document.getElementById('questionTextHidden');
  const previewBox = document.getElementById('questionPreview');
  const imgFileInput = document.getElementById('questionImageInput');
  const uploadedFileBadge = document.getElementById('uploadedFileBadge');
  const clientAlert = document.getElementById('clientValidationAlert');

  const panels = {
    pg: document.getElementById('panel_pg'),
    pg_kompleks: document.getElementById('panel_pg_kompleks'),
    true_false: document.getElementById('panel_true_false'),
    isian: document.getElementById('panel_isian'),
    esai: document.getElementById('panel_esai')
  };

  function syncTypePanels() {
    if (!typeSelect) return;
    const active = typeSelect.value;
    Object.keys(panels).forEach(function(k) {
      if (panels[k]) {
        panels[k].style.display = (k === active) ? '' : 'none';
      }
    });
  }

  function syncEditorPreview() {
    if (!editor || !previewBox || !hiddenInput) return;
    const html = editor.innerHTML.trim();
    hiddenInput.value = html;
    const plain = editor.textContent.trim();
    const hasMedia = /<(img|table|pre|code)\b/i.test(html);
    if (plain === '' && !hasMedia) {
      previewBox.innerHTML = '<span style="color:#94a3b8;">Belum ada isi pertanyaan.</span>';
    } else {
      previewBox.innerHTML = html;
    }
  }

  function insertAtCursor(nodeOrHtml) {
    if (!editor) return;
    editor.focus();
    const sel = window.getSelection();
    if (!sel || sel.rangeCount === 0) {
      editor.insertAdjacentHTML('beforeend', nodeOrHtml);
      syncEditorPreview();
      return;
    }
    const range = sel.getRangeAt(0);
    if (!editor.contains(range.commonAncestorContainer)) {
      editor.insertAdjacentHTML('beforeend', nodeOrHtml);
      syncEditorPreview();
      return;
    }
    range.deleteContents();
    const temp = document.createElement('div');
    temp.innerHTML = nodeOrHtml;
    const frag = document.createDocumentFragment();
    let lastNode = null;
    while (temp.firstChild) {
      lastNode = frag.appendChild(temp.firstChild);
    }
    range.insertNode(frag);
    if (lastNode) {
      range.setStartAfter(lastNode);
      range.collapse(true);
      sel.removeAllRanges();
      sel.addRange(range);
    }
    syncEditorPreview();
  }

  if (typeSelect) {
    typeSelect.addEventListener('change', syncTypePanels);
    syncTypePanels();
  }

  if (editor) {
    editor.addEventListener('input', syncEditorPreview);
  }

  document.querySelectorAll('.tool-btn[data-cmd]').forEach(function(btn) {
    btn.addEventListener('click', function() {
      const cmd = btn.getAttribute('data-cmd');
      if (!cmd || !editor) return;
      editor.focus();
      document.execCommand(cmd, false, null);
      syncEditorPreview();
    });
  });

  const btnInsertTable = document.getElementById('btnInsertTable');
  if (btnInsertTable) {
    btnInsertTable.addEventListener('click', function() {
      const rows = parseInt(prompt('Jumlah baris tabel:', '2') || '0', 10);
      const cols = parseInt(prompt('Jumlah kolom tabel:', '2') || '0', 10);
      if (rows < 1 || rows > 15 || cols < 1 || cols > 10) {
        alert('Masukkan jumlah baris (1-15) dan kolom (1-10) yang valid.');
        return;
      }
      let html = '<table><thead><tr>';
      for (let c = 0; c < cols; c++) html += '<th>Kolom ' + (c + 1) + '</th>';
      html += '</tr></thead><tbody>';
      for (let r = 0; r < rows; r++) {
        html += '<tr>';
        for (let c = 0; c < cols; c++) html += '<td>Data</td>';
        html += '</tr>';
      }
      html += '</tbody></table><p><br></p>';
      insertAtCursor(html);
    });
  }

  const btnInsertImageUrl = document.getElementById('btnInsertImageUrl');
  if (btnInsertImageUrl) {
    btnInsertImageUrl.addEventListener('click', function() {
      const url = (prompt('Masukkan URL gambar (https://... atau path lokal):', '') || '').trim();
      if (!url) return;
      if (!/^(https?:\/\/|\/|[a-zA-Z0-9_.-]+\/)/i.test(url)) {
        alert('URL gambar tidak valid.');
        return;
      }
      const safeUrl = url.replace(/"/g, '&quot;');
      insertAtCursor('<p><img src="' + safeUrl + '" alt="Gambar Soal" style="max-width:100%;border-radius:8px;"></p>');
    });
  }

  if (imgFileInput) {
    imgFileInput.addEventListener('change', function() {
      if (imgFileInput.files && imgFileInput.files.length > 0) {
        const f = imgFileInput.files[0];
        if (uploadedFileBadge) {
          uploadedFileBadge.textContent = 'File terpilih: ' + f.name + ' (' + Math.round(f.size / 1024) + ' KB)';
        }
        const reader = new FileReader();
        reader.onload = function(ev) {
          if (typeof ev.target?.result === 'string') {
            insertAtCursor('<p><img src="' + ev.target.result + '" alt="' + f.name.replace(/"/g, '') + '" style="max-width:280px;border-radius:8px;"></p>');
          }
        };
        reader.readAsDataURL(f);
      }
    });
  }

  const btnInsertFormula = document.getElementById('btnInsertFormula');
  if (btnInsertFormula) {
    btnInsertFormula.addEventListener('click', function() {
      const formula = (prompt('Masukkan rumus / ekspresi matematika (contoh: x² + y² = r² atau ∑f·x / ∑f):', 'x² + y² = z²') || '').trim();
      if (!formula) return;
      const escaped = formula.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
      insertAtCursor('<span style="font-family:Georgia,serif;font-style:italic;background:#f1f5f9;padding:2px 6px;border-radius:4px;">' + escaped + '</span> ');
    });
  }

  const btnInsertCode = document.getElementById('btnInsertCode');
  if (btnInsertCode) {
    btnInsertCode.addEventListener('click', function() {
      const code = prompt('Masukkan potongan kode program / konfigurasi:', '');
      if (code === null) return;
      const escaped = code.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
      insertAtCursor('<pre><code>' + escaped + '</code></pre><p><br></p>');
    });
  }

  function showFormError(msg) {
    if (!clientAlert) return;
    clientAlert.textContent = msg;
    clientAlert.style.display = 'block';
    clientAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  if (qForm) {
    qForm.addEventListener('submit', function(e) {
      if (clientAlert) {
        clientAlert.style.display = 'none';
        clientAlert.textContent = '';
      }
      syncEditorPreview();

      if (!subjectSelect || !subjectSelect.value) {
        e.preventDefault();
        showFormError('Validasi gagal: Mata pelajaran wajib dipilih.');
        return;
      }

      const qType = typeSelect ? typeSelect.value : 'pg';
      const plainText = editor ? editor.textContent.replace(/\s+/g, '').trim() : '';
      const hasMedia = editor ? /<(img|table|pre|code)\b/i.test(editor.innerHTML) : false;
      if (!plainText && !hasMedia) {
        e.preventDefault();
        showFormError('Validasi gagal: Pertanyaan wajib diisi.');
        return;
      }

      if (qType === 'pg') {
        const filled = ['a', 'b', 'c', 'd', 'e'].filter(function(k) {
          const el = qForm.querySelector('[name="opt_pg_' + k + '"]');
          return el && el.value.trim() !== '';
        });
        const key = (document.getElementById('pgAnswerSelect')?.value || '').trim();
        if (filled.length < 2) {
          e.preventDefault();
          showFormError('Validasi gagal: Pilihan Ganda wajib memiliki minimal 2 pilihan jawaban.');
          return;
        }
        if (!key || !filled.includes(key.toLowerCase())) {
          e.preventDefault();
          showFormError('Validasi gagal: Pilih kunci jawaban yang sesuai dengan pilihan yang terisi.');
          return;
        }
      } else if (qType === 'pg_kompleks') {
        const filled = ['a', 'b', 'c', 'd', 'e'].filter(function(k) {
          const el = qForm.querySelector('[name="opt_pgk_' + k + '"]');
          return el && el.value.trim() !== '';
        });
        const checked = Array.from(qForm.querySelectorAll('[name="pgk_answers[]"]:checked')).map(function(cb) {
          return cb.value.toLowerCase();
        });
        if (filled.length < 2) {
          e.preventDefault();
          showFormError('Validasi gagal: Pilihan Ganda Kompleks wajib memiliki minimal 2 pilihan jawaban.');
          return;
        }
        if (checked.length === 0 || !checked.every(function(c) { return filled.includes(c); })) {
          e.preventDefault();
          showFormError('Validasi gagal: Centang minimal satu kunci jawaban yang pilihannya terisi.');
          return;
        }
      } else if (qType === 'true_false') {
        const tfKey = (document.getElementById('tfAnswerSelect')?.value || '').trim();
        if (!tfKey) {
          e.preventDefault();
          showFormError('Validasi gagal: Kunci jawaban True / False wajib dipilih.');
          return;
        }
      } else if (qType === 'isian') {
        const isianVal = (document.getElementById('isianAnswerInput')?.value || '').trim();
        if (!isianVal) {
          e.preventDefault();
          showFormError('Validasi gagal: Kunci jawaban isian singkat wajib diisi.');
          return;
        }
      } else if (qType === 'esai') {
        const esaiVal = (document.getElementById('esaiAnswerInput')?.value || '').trim();
        if (!esaiVal) {
          e.preventDefault();
          showFormError('Validasi gagal: Pedoman / kunci jawaban esai wajib diisi.');
          return;
        }
      }

      const topicVal = (document.getElementById('topicCategoryInput')?.value || '').trim();
      const weightVal = parseFloat(document.getElementById('weightPointsInput')?.value || '0');
      if (!topicVal) {
        e.preventDefault();
        showFormError('Validasi gagal: Kategori / topik materi pada metadata wajib diisi.');
        return;
      }
      if (isNaN(weightVal) || weightVal <= 0 || weightVal > 100) {
        e.preventDefault();
        showFormError('Validasi gagal: Bobot / poin soal harus lebih dari 0 dan maksimal 100.');
        return;
      }
    });
  }

  // Modal Konfirmasi Hapus
  const delModal = document.getElementById('deleteConfirmModal');
  const delIdInput = document.getElementById('deleteQuestionId');
  const delDesc = document.getElementById('deleteModalDesc');
  const btnCancelDelete = document.getElementById('btnCancelDelete');

  document.querySelectorAll('.btn-trigger-delete').forEach(function(btn) {
    btn.addEventListener('click', function() {
      const qid = btn.getAttribute('data-id') || '';
      const qLabel = btn.getAttribute('data-label') || 'soal ini';
      if (delIdInput) delIdInput.value = qid;
      if (delDesc) delDesc.textContent = 'Apakah Anda yakin ingin menghapus ' + qLabel + '? Data yang dihapus tidak dapat dikembalikan.';
      if (delModal) delModal.classList.add('show');
    });
  });

  if (btnCancelDelete && delModal) {
    btnCancelDelete.addEventListener('click', function() {
      delModal.classList.remove('show');
    });
    delModal.addEventListener('click', function(ev) {
      if (ev.target === delModal) {
        delModal.classList.remove('show');
      }
    });
  }
})();
</script>
</body>
</html>