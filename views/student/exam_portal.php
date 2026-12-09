<?php
declare(strict_types=1);

$schoolName = $schoolName ?? 'SMK Informatika Al-Irsyad Al-Islamiyyah Kota Cirebon';
$academicYear = $academicYear ?? 'TA 2026/2027';
$user = $user ?? [];
$alertHtml = $alertHtml ?? '';
$studentExams = $studentExams ?? [];
$activeSession = $activeSession ?? null;
$currentQIndex = max(0, (int) ($currentQIndex ?? 0));
$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portal Ujian Siswa &mdash; <?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?></title>
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: #f1f5f9;
      color: #0f172a;
    }
    .st-topbar {
      background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 100%);
      color: #ffffff;
      padding: 14px 22px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.14);
    }
    .st-brand h1 { margin: 0; font-size: 1rem; font-weight: 800; }
    .st-brand p { margin: 2px 0 0; font-size: 0.78rem; color: #dbeafe; }
    .st-user-box { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .st-user-chip {
      background: rgba(255, 255, 255, 0.14);
      border: 1px solid rgba(255, 255, 255, 0.25);
      padding: 6px 12px;
      border-radius: 999px;
      font-size: 0.8rem;
      font-weight: 600;
    }
    .st-logout {
      background: #ffffff;
      color: #1e3a8a;
      text-decoration: none;
      padding: 7px 13px;
      border-radius: 8px;
      font-size: 0.8rem;
      font-weight: 700;
    }
    .st-wrap { max-width: 1120px; margin: 22px auto; padding: 0 16px 40px; }
    .st-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 14px;
      padding: 20px;
      box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
      margin-bottom: 18px;
    }
    .st-exam-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
      gap: 16px;
    }
    .st-exam-item {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 14px;
      padding: 18px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      gap: 14px;
      box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .st-badge {
      display: inline-block;
      padding: 3px 9px;
      border-radius: 999px;
      font-size: 0.74rem;
      font-weight: 700;
      background: #eff6ff;
      color: #1d4ed8;
      border: 1px solid #bfdbfe;
    }
    .st-badge.ok { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
    .st-badge.warn { background: #fef3c7; color: #b45309; border-color: #fde68a; }
    .st-btn-pri {
      background: #1e3a8a;
      color: #ffffff;
      border: none;
      padding: 9px 15px;
      border-radius: 8px;
      font-size: 0.84rem;
      font-weight: 700;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
    }
    .st-btn-pri:hover { background: #172554; }
    .st-btn-sec {
      background: #f8fafc;
      color: #1e293b;
      border: 1px solid #cbd5e1;
      padding: 9px 14px;
      border-radius: 8px;
      font-size: 0.84rem;
      font-weight: 700;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
    }
    .st-btn-green {
      background: #047857;
      color: #ffffff;
      border: none;
      padding: 9px 16px;
      border-radius: 8px;
      font-size: 0.84rem;
      font-weight: 700;
      cursor: pointer;
    }
    .st-layout-exam {
      display: grid;
      grid-template-columns: 1fr 270px;
      gap: 18px;
      align-items: start;
    }
    @media (max-width: 840px) {
      .st-layout-exam { grid-template-columns: 1fr; }
    }
    .st-timer {
      background: #fef2f2;
      color: #b91c1c;
      border: 1px solid #fecaca;
      padding: 8px 14px;
      border-radius: 10px;
      font-size: 1rem;
      font-weight: 800;
      font-variant-numeric: tabular-nums;
    }
    .st-q-body { font-size: 0.96rem; line-height: 1.65; color: #0f172a; margin: 14px 0 18px; }
    .st-q-body img { max-width: 100%; height: auto; border-radius: 8px; }
    .st-opt-label {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      padding: 11px 14px;
      border: 1px solid #cbd5e1;
      border-radius: 10px;
      margin-bottom: 9px;
      cursor: pointer;
      background: #ffffff;
      transition: border-color 0.15s, background 0.15s;
    }
    .st-opt-label:hover { border-color: #1d4ed8; background: #f8fafc; }
    .st-nav-grid {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 7px;
      margin-top: 12px;
    }
    .st-nav-num {
      padding: 8px 0;
      text-align: center;
      border-radius: 8px;
      font-size: 0.82rem;
      font-weight: 700;
      text-decoration: none;
      border: 1px solid #cbd5e1;
      background: #f8fafc;
      color: #334155;
    }
    .st-nav-num.answered { background: #dcfce7; border-color: #86efac; color: #166534; }
    .st-nav-num.flagged { background: #fef3c7; border-color: #fcd34d; color: #92400e; }
    .st-nav-num.current { outline: 2px solid #1d4ed8; outline-offset: 1px; }
    .st-modal-bg {
      position: fixed;
      inset: 0;
      background: rgba(15, 23, 42, 0.52);
      display: none;
      align-items: center;
      justify-content: center;
      padding: 16px;
      z-index: 50;
    }
    .st-modal-bg.show { display: flex; }
    .st-modal-box {
      background: #ffffff;
      border-radius: 14px;
      max-width: 400px;
      width: 100%;
      padding: 20px;
      box-shadow: 0 20px 35px -15px rgba(15, 23, 42, 0.35);
    }
  </style>
</head>
<body>
  <header class="st-topbar">
    <div class="st-brand">
      <h1><?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?></h1>
      <p>Portal Peserta Ujian CBT &middot; <?= htmlspecialchars($academicYear, ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <div class="st-user-box">
      <span class="st-user-chip">
        <?= htmlspecialchars((string) ($user['full_name'] ?? 'Siswa'), ENT_QUOTES, 'UTF-8') ?>
        (<?= htmlspecialchars((string) ($user['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>)
      </span>
      <a href="logout.php" class="st-logout">Keluar</a>
    </div>
  </header>

  <main class="st-wrap">
    <?= $alertHtml ?>

    <?php if (is_array($activeSession) && !empty($activeSession['exam'])): ?>
      <?php
      $ex = $activeSession['exam'];
      $questions = $activeSession['questions'] ?? [];
      $answers = $activeSession['answers'] ?? [];
      $attemptStatus = (string) ($ex['attempt_status'] ?? 'in_progress');
      $totalQ = count($questions);
      if ($currentQIndex >= $totalQ) {
          $currentQIndex = max(0, $totalQ - 1);
      }
      ?>

      <?php if (in_array($attemptStatus, ['submitted', 'graded'], true)): ?>
        <div class="st-card" style="max-width:600px;margin:20px auto;text-align:center;">
          <span class="st-badge ok">Ujian Selesai</span>
          <h2 style="margin:12px 0 6px;"><?= htmlspecialchars((string) $ex['title'], ENT_QUOTES, 'UTF-8') ?></h2>
          <p style="color:#475569;margin:0 0 18px;">Mata Pelajaran: <strong><?= htmlspecialchars((string) $ex['subject_name'], ENT_QUOTES, 'UTF-8') ?></strong></p>
          <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px;margin-bottom:18px;">
            <div style="font-size:0.82rem;color:#64748b;">Nilai Sementara / Akhir (Soal Objektif)</div>
            <div style="font-size:2rem;font-weight:800;color:#1e3a8a;margin-top:4px;"><?= htmlspecialchars((string) ($ex['score'] ?? '0.00'), ENT_QUOTES, 'UTF-8') ?></div>
            <div style="font-size:0.78rem;color:#64748b;margin-top:6px;">Dikumpulkan pada: <?= htmlspecialchars((string) ($ex['submitted_at'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
          </div>
          <a href="index.php" class="st-btn-pri">&larr; Kembali ke Daftar Ujian</a>
        </div>
      <?php elseif ($totalQ === 0): ?>
        <div class="st-card">
          <h3>Soal Belum Tersedia</h3>
          <p style="color:#475569;">Bank soal untuk mata pelajaran ini belum diinput oleh guru pengampu.</p>
          <a href="index.php" class="st-btn-sec">&larr; Kembali</a>
        </div>
      <?php else: ?>
        <?php
        $curQ = $questions[$currentQIndex];
        $qid = (int) $curQ['id'];
        $qtype = strtolower(trim((string) ($curQ['question_type'] ?? 'pg')));
        $savedAns = $answers[$qid]['answer_text'] ?? '';
        $isFlagged = !empty($answers[$qid]['is_flagged']);
        $opts = [];
        if (!empty($curQ['options_json'])) {
            $decoded = json_decode((string) $curQ['options_json'], true);
            if (is_array($decoded)) {
                $opts = $decoded;
            }
        }
        if (empty($opts)) {
            foreach (['A', 'B', 'C', 'D', 'E'] as $letter) {
                $col = 'option_' . strtolower($letter);
                if (!empty($curQ[$col])) {
                    $opts[$letter] = (string) $curQ[$col];
                }
            }
        }
        $remSec = (int) ($activeSession['remainingSeconds'] ?? 0);
        ?>
        <div class="st-layout-exam">
          <div class="st-card">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;border-bottom:1px solid #e2e8f0;padding-bottom:12px;flex-wrap:wrap;">
              <div>
                <span class="st-badge">Soal No. <?= $currentQIndex + 1 ?> dari <?= $totalQ ?></span>
                <span style="font-size:0.82rem;color:#64748b;margin-left:8px;"><?= htmlspecialchars((string) $ex['title'], ENT_QUOTES, 'UTF-8') ?></span>
              </div>
              <div class="st-timer" id="examCountdown" data-seconds="<?= $remSec ?>">--:--:--</div>
            </div>

            <div class="st-q-body"><?= $curQ['question_text'] ?></div>

            <form method="post" id="questionForm">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="student_action" id="studentActionInput" value="save_answer">
              <input type="hidden" name="exam_id" value="<?= (int) $ex['id'] ?>">
              <input type="hidden" name="question_id" value="<?= $qid ?>">
              <input type="hidden" name="next_q" id="nextQInput" value="<?= min($totalQ - 1, $currentQIndex + 1) ?>">

              <?php if (in_array($qtype, ['pg', 'multiple_choice'], true)): ?>
                <?php foreach ($opts as $key => $label): ?>
                  <label class="st-opt-label">
                    <input type="radio" name="answer" value="<?= htmlspecialchars((string) $key, ENT_QUOTES, 'UTF-8') ?>" <?= strtoupper($savedAns) === strtoupper((string) $key) ? 'checked' : '' ?>>
                    <span><strong><?= htmlspecialchars((string) $key, ENT_QUOTES, 'UTF-8') ?>.</strong> <?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?></span>
                  </label>
                <?php endforeach; ?>
              <?php elseif ($qtype === 'pg_kompleks'): ?>
                <?php $pickedArr = array_map('strtoupper', array_map('trim', explode(',', $savedAns))); ?>
                <p style="font-size:0.8rem;color:#475569;margin:0 0 8px;">Pilih lebih dari satu jawaban yang benar:</p>
                <?php foreach ($opts as $key => $label): ?>
                  <label class="st-opt-label">
                    <input type="checkbox" name="answer[]" value="<?= htmlspecialchars((string) $key, ENT_QUOTES, 'UTF-8') ?>" <?= in_array(strtoupper((string) $key), $pickedArr, true) ? 'checked' : '' ?>>
                    <span><strong><?= htmlspecialchars((string) $key, ENT_QUOTES, 'UTF-8') ?>.</strong> <?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?></span>
                  </label>
                <?php endforeach; ?>
              <?php elseif ($qtype === 'true_false'): ?>
                <?php foreach (['TRUE' => 'Benar (True)', 'FALSE' => 'Salah (False)'] as $tfKey => $tfLabel): ?>
                  <label class="st-opt-label">
                    <input type="radio" name="answer" value="<?= $tfKey ?>" <?= strtoupper($savedAns) === $tfKey ? 'checked' : '' ?>>
                    <span><?= $tfLabel ?></span>
                  </label>
                <?php endforeach; ?>
              <?php elseif ($qtype === 'isian'): ?>
                <input type="text" name="answer" value="<?= htmlspecialchars($savedAns, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ketik jawaban singkat Anda di sini..." style="width:100%;padding:11px 13px;border:1px solid #cbd5e1;border-radius:10px;font-size:0.92rem;">
              <?php else: ?>
                <textarea name="answer" rows="5" placeholder="Tuliskan jawaban uraian Anda di sini..." style="width:100%;padding:11px 13px;border:1px solid #cbd5e1;border-radius:10px;font-size:0.92rem;"><?= htmlspecialchars($savedAns, ENT_QUOTES, 'UTF-8') ?></textarea>
              <?php endif; ?>

              <div style="margin-top:14px;">
                <label style="display:inline-flex;align-items:center;gap:7px;font-size:0.83rem;font-weight:700;color:#b45309;cursor:pointer;">
                  <input type="checkbox" name="is_flagged" value="1" <?= $isFlagged ? 'checked' : '' ?>> Tandai Ragu-ragu
                </label>
              </div>

              <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:20px;padding-top:14px;border-top:1px solid #e2e8f0;flex-wrap:wrap;">
                <div>
                  <?php if ($currentQIndex > 0): ?>
                    <button type="submit" class="st-btn-sec" onclick="document.getElementById('nextQInput').value='<?= $currentQIndex - 1 ?>'">&larr; Sebelumnya</button>
                  <?php endif; ?>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                  <button type="submit" class="st-btn-pri">Simpan Jawaban <?= $currentQIndex < $totalQ - 1 ? '&amp; Lanjut &rarr;' : '' ?></button>
                  <button type="button" class="st-btn-green" id="btnFinishExam">Selesai &amp; Kumpulkan</button>
                </div>
              </div>
            </form>
          </div>

          <aside class="st-card">
            <div style="font-size:0.86rem;font-weight:800;color:#0f172a;">Navigasi Nomor Soal</div>
            <div style="font-size:0.75rem;color:#64748b;margin-top:3px;">Hijau: Dijawab &middot; Kuning: Ragu</div>
            <div class="st-nav-grid">
              <?php foreach ($questions as $idx => $qItem): ?>
                <?php
                $itemId = (int) $qItem['id'];
                $ansInfo = $answers[$itemId] ?? null;
                $hasAns = $ansInfo !== null && trim((string) ($ansInfo['answer_text'] ?? '')) !== '';
                $flg = $ansInfo !== null && !empty($ansInfo['is_flagged']);
                $clsNav = 'st-nav-num';
                if ($flg) {
                    $clsNav .= ' flagged';
                } elseif ($hasAns) {
                    $clsNav .= ' answered';
                }
                if ($idx === $currentQIndex) {
                    $clsNav .= ' current';
                }
                ?>
                <a href="index.php?exam_id=<?= (int) $ex['id'] ?>&amp;q=<?= $idx ?>" class="<?= $clsNav ?>"><?= $idx + 1 ?></a>
              <?php endforeach; ?>
            </div>
          </aside>
        </div>

        <script>
        (function() {
          const el = document.getElementById('examCountdown');
          const form = document.getElementById('questionForm');
          const actionInp = document.getElementById('studentActionInput');
          if (el) {
            let sec = parseInt(el.getAttribute('data-seconds') || '0', 10);
            function renderTime() {
              const h = Math.floor(sec / 3600);
              const m = Math.floor((sec % 3600) / 60);
              const s = sec % 60;
              el.textContent = String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
              if (sec <= 0 && form && actionInp) {
                actionInp.value = 'finish_exam';
                form.submit();
                return;
              }
              sec -= 1;
            }
            renderTime();
            setInterval(renderTime, 1000);
          }
          const btnFinish = document.getElementById('btnFinishExam');
          if (btnFinish && form && actionInp) {
            btnFinish.addEventListener('click', function() {
              if (confirm('Yakin ingin mengakhiri dan mengumpulkan ujian ini sekarang? Jawaban tidak dapat diubah setelah dikumpulkan.')) {
                actionInp.value = 'finish_exam';
                form.submit();
              }
            });
          }
        })();
        </script>
      <?php endif; ?>

    <?php else: ?>
      <div class="st-card">
        <h2 style="margin:0 0 6px;font-size:1.05rem;">Daftar Jadwal Ujian Tersedia</h2>
        <p style="margin:0;font-size:0.84rem;color:#475569;">Pilih ujian sesuai jadwal kelas Anda dan masukkan <strong>Token Ujian</strong> dari pengawas ruang.</p>
      </div>

      <?php if (empty($studentExams)): ?>
        <div class="st-card" style="text-align:center;color:#64748b;">
          Belum ada jadwal ujian aktif untuk kelas Anda saat ini.
        </div>
      <?php else: ?>
        <div class="st-exam-grid">
          <?php foreach ($studentExams as $ex): ?>
            <?php
            $exId = (int) $ex['id'];
            $status = (string) ($ex['attempt_status'] ?? '');
            $isLocked = !empty($ex['is_locked']);
            ?>
            <div class="st-exam-item">
              <div>
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;">
                  <span class="st-badge"><?= htmlspecialchars((string) $ex['subject_code'], ENT_QUOTES, 'UTF-8') ?></span>
                  <?php if (in_array($status, ['submitted', 'graded'], true)): ?>
                    <span class="st-badge ok">Selesai &middot; Nilai: <?= htmlspecialchars((string) $ex['score'], ENT_QUOTES, 'UTF-8') ?></span>
                  <?php elseif ($status === 'in_progress'): ?>
                    <span class="st-badge warn">Sedang Dikerjakan</span>
                  <?php elseif ($isLocked): ?>
                    <span class="st-badge warn">Terkunci</span>
                  <?php else: ?>
                    <span class="st-badge ok">Siap Dikerjakan</span>
                  <?php endif; ?>
                </div>
                <h3 style="margin:0 0 6px;font-size:0.98rem;"><?= htmlspecialchars((string) $ex['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                <div style="font-size:0.82rem;color:#475569;line-height:1.5;">
                  Mapel: <strong><?= htmlspecialchars((string) $ex['subject_name'], ENT_QUOTES, 'UTF-8') ?></strong><br>
                  Jumlah Soal: <strong><?= (int) $ex['question_count'] ?> butir</strong> &middot; Durasi: <strong><?= (int) $ex['duration_minutes'] ?> menit</strong>
                </div>
              </div>
              <div>
                <?php if (in_array($status, ['submitted', 'graded'], true)): ?>
                  <a href="index.php?exam_id=<?= $exId ?>" class="st-btn-sec" style="width:100%;">Lihat Ringkasan Nilai</a>
                <?php elseif ($status === 'in_progress'): ?>
                  <a href="index.php?exam_id=<?= $exId ?>" class="st-btn-pri" style="width:100%;">Lanjutkan Ujian &rarr;</a>
                <?php elseif ($isLocked): ?>
                  <button type="button" class="st-btn-sec" style="width:100%;opacity:0.6;" disabled>Sesi Dikunci Pengawas</button>
                <?php else: ?>
                  <button type="button" class="st-btn-pri btn-open-token" data-exam-id="<?= $exId ?>" data-exam-title="<?= htmlspecialchars((string) $ex['title'], ENT_QUOTES, 'UTF-8') ?>" style="width:100%;">Mulai Ujian (Masukkan Token)</button>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="st-modal-bg" id="tokenModal" role="dialog" aria-modal="true">
        <div class="st-modal-box">
          <h3 style="margin:0 0 6px;font-size:1rem;">Konfirmasi Token Ujian</h3>
          <p id="tokenExamTitle" style="margin:0 0 14px;font-size:0.82rem;color:#475569;"></p>
          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="student_action" value="start_exam">
            <input type="hidden" name="exam_id" id="tokenExamId" value="">
            <div style="margin-bottom:14px;">
              <label style="display:block;font-size:0.78rem;font-weight:700;margin-bottom:5px;">Masukkan 6 Digit Token Ujian</label>
              <input type="text" name="exam_token" maxlength="16" required placeholder="Contoh: A1B2C3" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:1rem;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;">
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;">
              <button type="button" class="st-btn-sec" id="btnCloseToken">Batal</button>
              <button type="submit" class="st-btn-pri">Mulai Kerjakan</button>
            </div>
          </form>
        </div>
      </div>

      <script>
      (function() {
        const modal = document.getElementById('tokenModal');
        const idInp = document.getElementById('tokenExamId');
        const titleEl = document.getElementById('tokenExamTitle');
        document.querySelectorAll('.btn-open-token').forEach(function(btn) {
          btn.addEventListener('click', function() {
            if (idInp) idInp.value = btn.getAttribute('data-exam-id') || '';
            if (titleEl) titleEl.textContent = btn.getAttribute('data-exam-title') || '';
            if (modal) modal.classList.add('show');
          });
        });
        const btnClose = document.getElementById('btnCloseToken');
        if (btnClose && modal) {
          btnClose.addEventListener('click', function() { modal.classList.remove('show'); });
        }
        if (modal) {
          modal.addEventListener('click', function(ev) { if (ev.target === modal) modal.classList.remove('show'); });
        }
      })();
      </script>
    <?php endif; ?>
  </main>
</body>
</html>
