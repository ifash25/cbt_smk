<?php
declare(strict_types=1);

$schoolName = $schoolName ?? 'SMK Informatika Al-Irsyad Al-Islamiyyah Kota Cirebon';
$academicYear = $academicYear ?? 'TA 2026/2027';
$user = $user ?? [];
$alertHtml = $alertHtml ?? '';
$proctorExams = $proctorExams ?? [];
$participants = $participants ?? [];
$rooms = $rooms ?? [];
$selectedRoom = $selectedRoom ?? '';
$selectedExamId = (int) ($selectedExamId ?? 0);
$csrf = csrfToken();

$totalActive = 0;
$totalFinished = 0;
foreach ($participants as $pt) {
    $st = (string) ($pt['attempt_status'] ?? '');
    if ($st === 'in_progress') {
        $totalActive++;
    } elseif (in_array($st, ['submitted', 'graded'], true)) {
        $totalFinished++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Monitoring Pengawas Ruang &mdash; <?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?></title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; background: #f1f5f9; color: #0f172a; }
    .pr-topbar {
      background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
      color: #ffffff;
      padding: 14px 22px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
    }
    .pr-topbar h1 { margin: 0; font-size: 1rem; font-weight: 800; }
    .pr-topbar p { margin: 2px 0 0; font-size: 0.78rem; color: #cbd5e1; }
    .pr-wrap { max-width: 1200px; margin: 22px auto; padding: 0 16px 40px; }
    .pr-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; margin-bottom: 18px; }
    .pr-stat {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 15px 18px;
    }
    .pr-stat .lbl { font-size: 0.76rem; color: #64748b; font-weight: 700; text-transform: uppercase; }
    .pr-stat .val { font-size: 1.5rem; font-weight: 800; margin-top: 4px; color: #0f172a; }
    .pr-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 14px;
      padding: 18px 20px;
      margin-bottom: 18px;
      box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .pr-head { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 14px; flex-wrap: wrap; }
    .pr-head h2 { margin: 0; font-size: 0.98rem; font-weight: 800; }
    .pr-sel, .pr-inp {
      padding: 7px 11px;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-size: 0.83rem;
      background: #ffffff;
      color: #0f172a;
    }
    .pr-btn-pri { background: #1e3a8a; color: #ffffff; border: none; padding: 6px 12px; border-radius: 7px; font-size: 0.78rem; font-weight: 700; cursor: pointer; }
    .pr-btn-sec { background: #f8fafc; color: #1e293b; border: 1px solid #cbd5e1; padding: 6px 11px; border-radius: 7px; font-size: 0.78rem; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; }
    .pr-btn-warn { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; padding: 6px 11px; border-radius: 7px; font-size: 0.78rem; font-weight: 700; cursor: pointer; }
    .pr-badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 0.74rem; font-weight: 700; background: #eff6ff; color: #1d4ed8; }
    .pr-badge.ok { background: #ecfdf5; color: #047857; }
    .pr-badge.warn { background: #fef3c7; color: #b45309; }
    table.pr-table { width: 100%; border-collapse: collapse; }
    table.pr-table th { padding: 9px 11px; border-bottom: 1px solid #e2e8f0; text-align: left; font-size: 0.72rem; text-transform: uppercase; color: #475569; background: #f8fafc; }
    table.pr-table td { padding: 10px 11px; border-bottom: 1px solid #f1f5f9; font-size: 0.83rem; color: #334155; }
    .pr-actions { display: inline-flex; gap: 6px; flex-wrap: wrap; }
  </style>
</head>
<body>
  <header class="pr-topbar">
    <div>
      <h1><?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?></h1>
      <p>Dashboard Pengawas Ruang Ujian CBT &middot; <?= htmlspecialchars($academicYear, ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <div style="display:flex;align-items:center;gap:10px;">
      <span style="background:rgba(255,255,255,0.14);padding:6px 12px;border-radius:999px;font-size:0.8rem;">Pengawas: <strong><?= htmlspecialchars((string) ($user['full_name'] ?? 'Pengawas'), ENT_QUOTES, 'UTF-8') ?></strong></span>
      <a href="index.php" class="pr-btn-sec">Muat Ulang</a>
      <a href="logout.php" class="pr-btn-sec">Keluar</a>
    </div>
  </header>

  <main class="pr-wrap">
    <?= $alertHtml ?>

    <div class="pr-stats">
      <div class="pr-stat"><div class="lbl">Jadwal Ujian</div><div class="val"><?= count($proctorExams) ?></div></div>
      <div class="pr-stat"><div class="lbl">Peserta Aktif Mengerjakan</div><div class="val" style="color:#b45309;"><?= $totalActive ?></div></div>
      <div class="pr-stat"><div class="lbl">Peserta Selesai</div><div class="val" style="color:#047857;"><?= $totalFinished ?></div></div>
      <div class="pr-stat"><div class="lbl">Total Sesi Tercatat</div><div class="val" style="color:#1e3a8a;"><?= count($participants) ?></div></div>
    </div>

    <div class="pr-card">
      <div class="pr-head">
        <h2>Token &amp; Status Sesi Jadwal Ujian</h2>
        <form method="get" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
          <select name="room" class="pr-sel" onchange="this.form.submit()">
            <option value="">Semua Ruang</option>
            <?php foreach ($rooms as $rm): ?>
              <?php $rcode = (string) ($rm['code'] ?? ''); ?>
              <option value="<?= htmlspecialchars($rcode, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedRoom === $rcode ? 'selected' : '' ?>><?= htmlspecialchars($rcode . ' - ' . (string) ($rm['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>
      <div style="overflow-x:auto;">
        <table class="pr-table">
          <thead><tr><th>Ujian</th><th>Mapel &amp; Kelas</th><th>Ruang</th><th>Token</th><th>Peserta</th><th>Status Sesi</th><th>Kontrol</th></tr></thead>
          <tbody>
            <?php if (empty($proctorExams)): ?>
              <tr><td colspan="7" style="text-align:center;color:#64748b;">Tidak ada jadwal ujian untuk filter ini.</td></tr>
            <?php else: ?>
              <?php foreach ($proctorExams as $pe): ?>
                <?php $peId = (int) $pe['id']; ?>
                <tr>
                  <td><strong><?= htmlspecialchars((string) $pe['title'], ENT_QUOTES, 'UTF-8') ?></strong><div style="font-size:0.75rem;color:#64748b;"><?= (int) $pe['duration_minutes'] ?> menit</div></td>
                  <td><?= htmlspecialchars((string) $pe['subject_name'], ENT_QUOTES, 'UTF-8') ?> &middot; <span class="pr-badge"><?= htmlspecialchars((string) ($pe['class_name'] ?? 'Semua'), ENT_QUOTES, 'UTF-8') ?></span></td>
                  <td><?= htmlspecialchars((string) ($pe['room_code'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                  <td><strong style="color:#047857;letter-spacing:0.08em;"><?= htmlspecialchars((string) ($pe['exam_token'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></strong></td>
                  <td>Aktif: <strong><?= (int) ($pe['active_count'] ?? 0) ?></strong> &middot; Selesai: <strong><?= (int) ($pe['finished_count'] ?? 0) ?></strong></td>
                  <td><span class="pr-badge <?= !empty($pe['is_locked']) ? 'warn' : 'ok' ?>"><?= !empty($pe['is_locked']) ? 'Terkunci' : 'Terbuka' ?></span></td>
                  <td>
                    <div class="pr-actions">
                      <a href="index.php?exam_id=<?= $peId ?><?= $selectedRoom !== '' ? '&room=' . urlencode($selectedRoom) : '' ?>" class="pr-btn-sec">Filter Peserta</a>
                      <form method="post" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="proctor_action" value="refresh_exam_token">
                        <input type="hidden" name="exam_id" value="<?= $peId ?>">
                        <button type="submit" class="pr-btn-pri">Token Baru</button>
                      </form>
                      <form method="post" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="proctor_action" value="toggle_exam_lock">
                        <input type="hidden" name="exam_id" value="<?= $peId ?>">
                        <button type="submit" class="pr-btn-warn"><?= !empty($pe['is_locked']) ? 'Buka Kunci' : 'Kunci Sesi' ?></button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="pr-card">
      <div class="pr-head">
        <h2>Monitoring Peserta Ujian</h2>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
          <?php if ($selectedExamId > 0): ?>
            <a href="index.php<?= $selectedRoom !== '' ? '?room=' . urlencode($selectedRoom) : '' ?>" class="pr-btn-sec">Tampilkan Semua Ujian</a>
          <?php endif; ?>
          <input type="search" id="proctorSearch" class="pr-inp" placeholder="Cari nama / NIS / kelas..." style="max-width:220px;">
        </div>
      </div>
      <div style="overflow-x:auto;">
        <table class="pr-table" id="proctorParticipantsTable">
          <thead><tr><th>NIS</th><th>Nama Siswa</th><th>Kelas</th><th>Ruang</th><th>Ujian</th><th>Mulai</th><th>Status</th><th>Skor</th><th>Aksi</th></tr></thead>
          <tbody>
            <?php if (empty($participants)): ?>
              <tr><td colspan="9" style="text-align:center;color:#64748b;">Belum ada peserta yang memulai sesi ujian.</td></tr>
            <?php else: ?>
              <?php foreach ($participants as $pt): ?>
                <?php $stCode = (string) ($pt['attempt_status'] ?? 'in_progress'); ?>
                <tr>
                  <td><?= htmlspecialchars((string) ($pt['nip_nis'] ?? $pt['username'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                  <td><strong><?= htmlspecialchars((string) $pt['student_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                  <td><?= htmlspecialchars((string) ($pt['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= htmlspecialchars((string) ($pt['room_code'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= htmlspecialchars((string) $pt['exam_title'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= htmlspecialchars((string) ($pt['started_at'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                  <td><span class="pr-badge <?= $stCode === 'in_progress' ? 'warn' : 'ok' ?>"><?= htmlspecialchars($stCode, ENT_QUOTES, 'UTF-8') ?></span></td>
                  <td><strong><?= htmlspecialchars((string) ($pt['score'] ?? '0.00'), ENT_QUOTES, 'UTF-8') ?></strong></td>
                  <td>
                    <?php if ($stCode === 'in_progress'): ?>
                      <form method="post" style="display:inline;" onsubmit="return confirm('Kumpulkan paksa sesi ujian siswa ini dan hitung skor otomatis?');">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="proctor_action" value="force_finish_attempt">
                        <input type="hidden" name="attempt_id" value="<?= (int) $pt['attempt_id'] ?>">
                        <button type="submit" class="pr-btn-warn">Kumpulkan</button>
                      </form>
                    <?php else: ?>
                      <span style="font-size:0.76rem;color:#64748b;">Selesai</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <script>
  (function() {
    const inp = document.getElementById('proctorSearch');
    const tbl = document.getElementById('proctorParticipantsTable');
    if (!inp || !tbl) return;
    inp.addEventListener('input', function() {
      const q = inp.value.toLowerCase().trim();
      tbl.querySelectorAll('tbody tr').forEach(function(tr) {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  })();
  </script>
</body>
</html>
