<?php
declare(strict_types=1);

$currentPage = $currentPage ?? 'students';
$moduleData = $moduleData ?? [];
$csrf = csrfToken();
?>
<style>
  .mod-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 18px 20px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    margin-bottom: 18px;
  }
  .mod-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 14px;
    flex-wrap: wrap;
  }
  .mod-head h2 {
    margin: 0;
    font-size: 0.98rem;
    font-weight: 800;
    color: #0f172a;
  }
  .mod-pill {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 700;
  }
  .mod-pill.green {
    background: #ecfdf5;
    color: #047857;
    border-color: #a7f3d0;
  }
  .mod-inp, .mod-sel {
    width: 100%;
    padding: 9px 11px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 0.85rem;
    color: #0f172a;
    background: #ffffff;
  }
  .mod-inp:focus, .mod-sel:focus {
    outline: none;
    border-color: #1e3a8a;
    box-shadow: 0 0 0 3px rgba(30, 58, 138, 0.12);
  }
  .mod-btn-pri {
    background: #1e3a8a;
    color: #ffffff;
    border: none;
    padding: 9px 15px;
    border-radius: 8px;
    font-size: 0.83rem;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }
  .mod-btn-pri:hover { background: #172554; }
  .mod-btn-sec {
    background: #f8fafc;
    color: #1e293b;
    border: 1px solid #cbd5e1;
    padding: 7px 12px;
    border-radius: 8px;
    font-size: 0.8rem;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 5px;
  }
  .mod-btn-sec:hover { background: #f1f5f9; }
  .mod-btn-edit {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 0.77rem;
    font-weight: 700;
    cursor: pointer;
  }
  .mod-btn-edit:hover { background: #dbeafe; }
  .mod-btn-del {
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 0.77rem;
    font-weight: 700;
    cursor: pointer;
  }
  .mod-btn-del:hover { background: #fee2e2; }
  .mod-badge {
    display: inline-block;
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #dbeafe;
    padding: 2px 8px;
    border-radius: 6px;
    font-size: 0.74rem;
    font-weight: 700;
  }
  .mod-badge.ok {
    background: #ecfdf5;
    color: #047857;
    border-color: #a7f3d0;
  }
  .mod-badge.warn {
    background: #fef3c7;
    color: #b45309;
    border-color: #fde68a;
  }
  .mod-actions {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
  }
  table.mod-table { width: 100%; border-collapse: collapse; }
  table.mod-table th {
    padding: 10px 12px;
    border-bottom: 1px solid #e2e8f0;
    color: #475569;
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    text-align: left;
    background: #f8fafc;
  }
  table.mod-table td {
    padding: 11px 12px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 0.84rem;
    color: #334155;
  }

  /* Grid 2 kolom untuk Kelas & Mapel */
  .cs-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
    gap: 18px;
    align-items: start;
  }
  .cs-stack { display: flex; flex-direction: column; gap: 18px; }
  .cs-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }

  /* Modal Edit */
  .cs-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.48);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 16px;
    z-index: 60;
  }
  .cs-modal-backdrop.show { display: flex; }
  .cs-modal {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    max-width: 440px;
    width: 100%;
    padding: 20px;
    box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.35);
  }
  .cs-modal h3 { margin: 0 0 14px; font-size: 1rem; font-weight: 800; color: #0f172a; }
  .cs-field { margin-bottom: 11px; }
  .cs-field label { display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 4px; }
  .cs-modal-foot { display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px; }
</style>

<?php if ($currentPage === 'classes_subjects'): ?>
  <?php
  $classes = $moduleData['classes'] ?? [];
  $subjects = $moduleData['subjects'] ?? [];
  ?>
  <div class="cs-grid">
    <!-- KOLOM KIRI: CRUD KELAS -->
    <div class="cs-stack">
      <div class="mod-card" style="margin-bottom:0;">
        <div class="mod-head">
          <h2>Tambah Kelas</h2>
          <span class="mod-pill"><?= count($classes) ?> Kelas</span>
        </div>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="admin_action" value="create_class">
          <div class="cs-form-grid">
            <select name="grade_level" class="mod-sel" required>
              <option value="X">Tingkat X</option>
              <option value="XI">Tingkat XI</option>
              <option value="XII">Tingkat XII</option>
              <option value="XIII">Tingkat XIII</option>
            </select>
            <input type="text" name="major_code" class="mod-inp" placeholder="Jurusan (TJKT / PPLG / DKV)" required>
            <input type="text" name="name" class="mod-inp" placeholder="Nama Kelas (cth: XI TJKT 1)" required>
            <input type="number" name="capacity" class="mod-inp" value="36" min="1" max="100" placeholder="Kapasitas" required>
          </div>
          <div style="display:flex;justify-content:flex-end;margin-top:12px;">
            <button type="submit" class="mod-btn-pri">+ Tambah Kelas</button>
          </div>
        </form>
      </div>

      <div class="mod-card" style="margin-bottom:0;">
        <div class="mod-head">
          <h2>Daftar Kelas</h2>
          <input type="search" id="searchClassInput" class="mod-inp" placeholder="Cari kelas / jurusan..." style="max-width:190px;padding:6px 10px;font-size:0.8rem;">
        </div>
        <div style="overflow-x:auto;">
          <table class="mod-table" id="tableClasses">
            <thead>
              <tr>
                <th>Kelas</th>
                <th>Tingkat</th>
                <th>Jurusan</th>
                <th>Kapasitas</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($classes)): ?>
                <tr><td colspan="5" style="text-align:center;color:#64748b;">Belum ada data kelas.</td></tr>
              <?php else: ?>
                <?php foreach ($classes as $c): ?>
                  <?php
                  $cid = (int) ($c['id'] ?? 0);
                  $cname = (string) ($c['name'] ?? '');
                  $clevel = (string) ($c['grade_level'] ?? 'X');
                  $cmajor = (string) ($c['major_code'] ?? '-');
                  $ccap = (int) ($c['capacity'] ?? 36);
                  ?>
                  <tr>
                    <td><strong><?= htmlspecialchars($cname, ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td><?= htmlspecialchars($clevel, ENT_QUOTES, 'UTF-8') ?></td>
                    <td><span class="mod-badge"><?= htmlspecialchars($cmajor, ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td><?= $ccap ?> siswa</td>
                    <td>
                      <div class="mod-actions">
                        <button
                          type="button"
                          class="mod-btn-edit btn-edit-class"
                          data-id="<?= $cid ?>"
                          data-level="<?= htmlspecialchars($clevel, ENT_QUOTES, 'UTF-8') ?>"
                          data-major="<?= htmlspecialchars($cmajor !== '-' ? $cmajor : '', ENT_QUOTES, 'UTF-8') ?>"
                          data-name="<?= htmlspecialchars($cname, ENT_QUOTES, 'UTF-8') ?>"
                          data-capacity="<?= $ccap ?>"
                        >Edit</button>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Hapus kelas <?= htmlspecialchars(addslashes($cname), ENT_QUOTES, 'UTF-8') ?>?');">
                          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                          <input type="hidden" name="admin_action" value="delete_class">
                          <input type="hidden" name="id" value="<?= $cid ?>">
                          <button type="submit" class="mod-btn-del">Hapus</button>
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
    </div>

    <!-- KOLOM KANAN: CRUD MATA PELAJARAN -->
    <div class="cs-stack">
      <div class="mod-card" style="margin-bottom:0;">
        <div class="mod-head">
          <h2>Tambah Mata Pelajaran</h2>
          <span class="mod-pill green"><?= count($subjects) ?> Mapel</span>
        </div>
        <form method="post" style="display:grid;grid-template-columns:150px 1fr auto;gap:10px;align-items:center;">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="admin_action" value="create_subject">
          <input type="text" name="code" class="mod-inp" placeholder="Kode (cth: TJKT-NET)" required>
          <input type="text" name="name" class="mod-inp" placeholder="Nama Mata Pelajaran" required>
          <button type="submit" class="mod-btn-pri">+ Tambah</button>
        </form>
      </div>

      <div class="mod-card" style="margin-bottom:0;">
        <div class="mod-head">
          <h2>Daftar Mata Pelajaran</h2>
          <input type="search" id="searchSubjectInput" class="mod-inp" placeholder="Cari kode / mapel..." style="max-width:190px;padding:6px 10px;font-size:0.8rem;">
        </div>
        <div style="overflow-x:auto;">
          <table class="mod-table" id="tableSubjects">
            <thead>
              <tr>
                <th>Kode</th>
                <th>Nama Mata Pelajaran</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($subjects)): ?>
                <tr><td colspan="3" style="text-align:center;color:#64748b;">Belum ada data mata pelajaran.</td></tr>
              <?php else: ?>
                <?php foreach ($subjects as $s): ?>
                  <?php
                  $sid = (int) ($s['id'] ?? 0);
                  $scode = (string) ($s['code'] ?? '');
                  $sname = (string) ($s['name'] ?? '');
                  ?>
                  <tr>
                    <td><strong style="color:#1e3a8a;"><?= htmlspecialchars($scode, ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td><?= htmlspecialchars($sname, ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                      <div class="mod-actions">
                        <button
                          type="button"
                          class="mod-btn-edit btn-edit-subject"
                          data-id="<?= $sid ?>"
                          data-code="<?= htmlspecialchars($scode, ENT_QUOTES, 'UTF-8') ?>"
                          data-name="<?= htmlspecialchars($sname, ENT_QUOTES, 'UTF-8') ?>"
                        >Edit</button>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Hapus mata pelajaran <?= htmlspecialchars(addslashes($sname), ENT_QUOTES, 'UTF-8') ?>?');">
                          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                          <input type="hidden" name="admin_action" value="delete_subject">
                          <input type="hidden" name="id" value="<?= $sid ?>">
                          <button type="submit" class="mod-btn-del">Hapus</button>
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
    </div>
  </div>

  <!-- MODAL EDIT KELAS -->
  <div class="cs-modal-backdrop" id="editClassModal" role="dialog" aria-modal="true" aria-labelledby="editClassTitle">
    <div class="cs-modal">
      <h3 id="editClassTitle">Edit Data Kelas</h3>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="admin_action" value="update_class">
        <input type="hidden" name="id" id="editClassId" value="">
        <div class="cs-field">
          <label for="editClassLevel">Tingkat</label>
          <select name="grade_level" id="editClassLevel" class="mod-sel" required>
            <option value="X">Tingkat X</option>
            <option value="XI">Tingkat XI</option>
            <option value="XII">Tingkat XII</option>
            <option value="XIII">Tingkat XIII</option>
          </select>
        </div>
        <div class="cs-field">
          <label for="editClassMajor">Kode Jurusan</label>
          <input type="text" name="major_code" id="editClassMajor" class="mod-inp" placeholder="TJKT / PPLG / DKV" required>
        </div>
        <div class="cs-field">
          <label for="editClassName">Nama Kelas</label>
          <input type="text" name="name" id="editClassName" class="mod-inp" required>
        </div>
        <div class="cs-field">
          <label for="editClassCapacity">Kapasitas Siswa</label>
          <input type="number" name="capacity" id="editClassCapacity" class="mod-inp" min="1" max="100" required>
        </div>
        <div class="cs-modal-foot">
          <button type="button" class="mod-btn-sec" data-close-modal="editClassModal">Batal</button>
          <button type="submit" class="mod-btn-pri">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL EDIT MATA PELAJARAN -->
  <div class="cs-modal-backdrop" id="editSubjectModal" role="dialog" aria-modal="true" aria-labelledby="editSubjectTitle">
    <div class="cs-modal">
      <h3 id="editSubjectTitle">Edit Mata Pelajaran</h3>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="admin_action" value="update_subject">
        <input type="hidden" name="id" id="editSubjectId" value="">
        <div class="cs-field">
          <label for="editSubjectCode">Kode Mata Pelajaran</label>
          <input type="text" name="code" id="editSubjectCode" class="mod-inp" required>
        </div>
        <div class="cs-field">
          <label for="editSubjectName">Nama Mata Pelajaran</label>
          <input type="text" name="name" id="editSubjectName" class="mod-inp" required>
        </div>
        <div class="cs-modal-foot">
          <button type="button" class="mod-btn-sec" data-close-modal="editSubjectModal">Batal</button>
          <button type="submit" class="mod-btn-pri">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  <script>
  (function() {
    function bindTableSearch(inputId, tableId) {
      const inp = document.getElementById(inputId);
      const tbl = document.getElementById(tableId);
      if (!inp || !tbl) return;
      inp.addEventListener('input', function() {
        const q = inp.value.toLowerCase().trim();
        tbl.querySelectorAll('tbody tr').forEach(function(tr) {
          tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
      });
    }
    bindTableSearch('searchClassInput', 'tableClasses');
    bindTableSearch('searchSubjectInput', 'tableSubjects');

    const classModal = document.getElementById('editClassModal');
    document.querySelectorAll('.btn-edit-class').forEach(function(btn) {
      btn.addEventListener('click', function() {
        document.getElementById('editClassId').value = btn.getAttribute('data-id') || '';
        document.getElementById('editClassLevel').value = btn.getAttribute('data-level') || 'X';
        document.getElementById('editClassMajor').value = btn.getAttribute('data-major') || '';
        document.getElementById('editClassName').value = btn.getAttribute('data-name') || '';
        document.getElementById('editClassCapacity').value = btn.getAttribute('data-capacity') || '36';
        if (classModal) classModal.classList.add('show');
      });
    });

    const subjectModal = document.getElementById('editSubjectModal');
    document.querySelectorAll('.btn-edit-subject').forEach(function(btn) {
      btn.addEventListener('click', function() {
        document.getElementById('editSubjectId').value = btn.getAttribute('data-id') || '';
        document.getElementById('editSubjectCode').value = btn.getAttribute('data-code') || '';
        document.getElementById('editSubjectName').value = btn.getAttribute('data-name') || '';
        if (subjectModal) subjectModal.classList.add('show');
      });
    });

    document.querySelectorAll('[data-close-modal]').forEach(function(btn) {
      btn.addEventListener('click', function() {
        const targetId = btn.getAttribute('data-close-modal');
        const m = targetId ? document.getElementById(targetId) : null;
        if (m) m.classList.remove('show');
      });
    });

    [classModal, subjectModal].forEach(function(modal) {
      if (!modal) return;
      modal.addEventListener('click', function(ev) {
        if (ev.target === modal) modal.classList.remove('show');
      });
    });
  })();
  </script>

<?php elseif ($currentPage === 'students'): ?>
  <?php
  $students = $moduleData['students'] ?? [];
  $classes = $moduleData['classes'] ?? [];
  $rooms = $moduleData['rooms'] ?? [];
  ?>
  <div class="mod-card">
    <div class="mod-head">
      <h2>Tambah Data Siswa</h2>
      <div class="mod-actions">
        <button type="button" class="mod-btn-sec" id="btnOpenImportCsv">&#8679; Import CSV</button>
        <a class="mod-btn-sec" href="index.php?page=students&amp;export=csv">&#8681; Export CSV</a>
        <span class="mod-pill"><?= count($students) ?> Siswa</span>
      </div>
    </div>
    <form method="post" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="admin_action" value="create_user">
      <input type="hidden" name="role" value="siswa">
      <input type="text" name="username" class="mod-inp" placeholder="Username / NIS" required>
      <input type="text" name="nip_nis" class="mod-inp" placeholder="NIS">
      <input type="text" name="full_name" class="mod-inp" placeholder="Nama Lengkap Siswa" required>
      <select name="class_name" class="mod-sel">
        <option value="">-- Pilih Kelas --</option>
        <?php foreach ($classes as $c): ?>
          <option value="<?= htmlspecialchars((string) $c['name'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $c['name'], ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
      </select>
      <select name="room_id" class="mod-sel">
        <option value="">-- Pilih Ruang --</option>
        <?php foreach ($rooms as $r): ?>
          <option value="<?= (int) $r['id'] ?>"><?= htmlspecialchars((string) $r['code'] . ' - ' . (string) $r['name'], ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
      </select>
      <input type="text" name="password" class="mod-inp" placeholder="Password (default: 123456)">
      <button type="submit" class="mod-btn-pri">+ Tambah Siswa</button>
    </form>
  </div>

  <div class="mod-card">
    <div class="mod-head">
      <h2>Daftar Peserta Ujian (Siswa)</h2>
      <div class="mod-actions">
        <select id="filterStudentClass" class="mod-sel" style="max-width:170px;padding:6px 10px;font-size:0.8rem;">
          <option value="">Semua Kelas</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= htmlspecialchars(strtolower((string) $c['name']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $c['name'], ENT_QUOTES, 'UTF-8') ?></option>
          <?php endforeach; ?>
        </select>
        <input type="search" id="searchStudentInput" class="mod-inp" placeholder="Cari NIS / nama siswa..." style="max-width:210px;padding:6px 10px;font-size:0.8rem;">
      </div>
    </div>
    <div style="overflow-x:auto;">
      <table class="mod-table" id="tableStudents">
        <thead><tr><th>Username / NIS</th><th>Nama Lengkap</th><th>Kelas</th><th>Ruang</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php if (empty($students)): ?>
            <tr><td colspan="6" style="text-align:center;color:#64748b;">Belum ada data siswa.</td></tr>
          <?php else: ?>
            <?php foreach ($students as $st): ?>
              <?php
              $stId = (int) ($st['id'] ?? 0);
              $stUser = (string) ($st['username'] ?? '');
              $stNis = (string) ($st['nip_nis'] ?? '');
              $stName = (string) ($st['full_name'] ?? '');
              $stClass = (string) ($st['class_name'] ?? '');
              $stRoomId = (int) ($st['room_id'] ?? 0);
              $stRoomName = (string) ($st['room_name'] ?? '');
              ?>
              <tr data-class="<?= htmlspecialchars(strtolower($stClass), ENT_QUOTES, 'UTF-8') ?>">
                <td>
                  <strong><?= htmlspecialchars($stUser, ENT_QUOTES, 'UTF-8') ?></strong>
                  <?php if ($stNis !== '' && $stNis !== $stUser): ?>
                    <div style="font-size:0.74rem;color:#64748b;">NIS: <?= htmlspecialchars($stNis, ENT_QUOTES, 'UTF-8') ?></div>
                  <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($stName, ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($stClass !== '' ? $stClass : '-', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($stRoomName !== '' ? $stRoomName : '-', ENT_QUOTES, 'UTF-8') ?></td>
                <td><span class="mod-badge <?= !empty($st['is_active']) ? 'ok' : 'warn' ?>"><?= !empty($st['is_active']) ? 'Aktif' : 'Nonaktif' ?></span></td>
                <td>
                  <div class="mod-actions">
                    <button type="button" class="mod-btn-edit btn-edit-student" data-id="<?= $stId ?>" data-username="<?= htmlspecialchars($stUser, ENT_QUOTES, 'UTF-8') ?>" data-nis="<?= htmlspecialchars($stNis, ENT_QUOTES, 'UTF-8') ?>" data-name="<?= htmlspecialchars($stName, ENT_QUOTES, 'UTF-8') ?>" data-class="<?= htmlspecialchars($stClass, ENT_QUOTES, 'UTF-8') ?>" data-room="<?= $stRoomId ?>">Edit</button>
                    <form method="post" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="admin_action" value="toggle_user_active">
                      <input type="hidden" name="id" value="<?= $stId ?>">
                      <button type="submit" class="mod-btn-sec">Toggle</button>
                    </form>
                    <form method="post" style="display:inline;" onsubmit="return confirm('Hapus akun siswa <?= htmlspecialchars(addslashes($stName), ENT_QUOTES, 'UTF-8') ?>?');">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="admin_action" value="delete_user">
                      <input type="hidden" name="id" value="<?= $stId ?>">
                      <button type="submit" class="mod-btn-del">Hapus</button>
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

  <div class="cs-modal-backdrop" id="editStudentModal" role="dialog" aria-modal="true" aria-labelledby="editStudentTitle">
    <div class="cs-modal">
      <h3 id="editStudentTitle">Edit Data Peserta Ujian (Siswa)</h3>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="admin_action" value="update_student">
        <input type="hidden" name="id" id="editStudentId" value="">
        <div class="cs-form-grid">
          <div class="cs-field">
            <label for="editStudentUsername">Username Login</label>
            <input type="text" name="username" id="editStudentUsername" class="mod-inp" required>
          </div>
          <div class="cs-field">
            <label for="editStudentNis">NIS</label>
            <input type="text" name="nip_nis" id="editStudentNis" class="mod-inp">
          </div>
        </div>
        <div class="cs-field">
          <label for="editStudentName">Nama Lengkap Siswa</label>
          <input type="text" name="full_name" id="editStudentName" class="mod-inp" required>
        </div>
        <div class="cs-form-grid">
          <div class="cs-field">
            <label for="editStudentClass">Kelas</label>
            <select name="class_name" id="editStudentClass" class="mod-sel">
              <option value="">-- Tanpa Kelas --</option>
              <?php foreach ($classes as $c): ?>
                <option value="<?= htmlspecialchars((string) $c['name'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $c['name'], ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="cs-field">
            <label for="editStudentRoom">Ruang Ujian</label>
            <select name="room_id" id="editStudentRoom" class="mod-sel">
              <option value="0">-- Tanpa Ruang --</option>
              <?php foreach ($rooms as $r): ?>
                <option value="<?= (int) $r['id'] ?>"><?= htmlspecialchars((string) $r['code'] . ' - ' . (string) $r['name'], ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="cs-field">
          <label for="editStudentPassword">Reset Password (kosongkan jika tidak diubah)</label>
          <input type="text" name="password" id="editStudentPassword" class="mod-inp" placeholder="Minimal 6 karakter">
        </div>
        <div class="cs-modal-foot">
          <button type="button" class="mod-btn-sec" data-close-modal="editStudentModal">Batal</button>
          <button type="submit" class="mod-btn-pri">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  <div class="cs-modal-backdrop" id="importCsvModal" role="dialog" aria-modal="true" aria-labelledby="importCsvTitle">
    <div class="cs-modal">
      <h3 id="importCsvTitle">Import Data Siswa dari CSV</h3>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="admin_action" value="import_students_csv">
        <div class="cs-field">
          <label for="csvFileInput">Pilih File CSV (.csv)</label>
          <input type="file" name="csv_file" id="csvFileInput" class="mod-inp" accept=".csv,text/csv" required>
        </div>
        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px;font-size:0.78rem;color:#475569;line-height:1.5;">
          <strong>Urutan Kolom CSV:</strong><br>
          <code>username,nis,nama_lengkap,kelas,jurusan,kode_ruang</code><br>
          Contoh: <code>242510002,242510002,Ahmad Afif,XII TJKT 1,TJKT,LAB-01</code><br>
          <em>Password default akun baru: <strong>123456</strong>. Username duplikat dilewati otomatis.</em>
        </div>
        <div class="cs-modal-foot">
          <button type="button" class="mod-btn-sec" data-close-modal="importCsvModal">Batal</button>
          <button type="submit" class="mod-btn-pri">Unggah &amp; Import</button>
        </div>
      </form>
    </div>
  </div>

  <script>
  (function() {
    const searchInp = document.getElementById('searchStudentInput');
    const classSel = document.getElementById('filterStudentClass');
    const table = document.getElementById('tableStudents');

    function filterStudents() {
      if (!table) return;
      const q = (searchInp ? searchInp.value : '').toLowerCase().trim();
      const cls = (classSel ? classSel.value : '').toLowerCase().trim();
      table.querySelectorAll('tbody tr').forEach(function(tr) {
        const rowCls = (tr.getAttribute('data-class') || '').toLowerCase();
        const matchClass = !cls || rowCls === cls;
        const matchText = !q || tr.textContent.toLowerCase().includes(q);
        tr.style.display = (matchClass && matchText) ? '' : 'none';
      });
    }

    if (searchInp) searchInp.addEventListener('input', filterStudents);
    if (classSel) classSel.addEventListener('change', filterStudents);

    const editModal = document.getElementById('editStudentModal');
    document.querySelectorAll('.btn-edit-student').forEach(function(btn) {
      btn.addEventListener('click', function() {
        document.getElementById('editStudentId').value = btn.getAttribute('data-id') || '';
        document.getElementById('editStudentUsername').value = btn.getAttribute('data-username') || '';
        document.getElementById('editStudentNis').value = btn.getAttribute('data-nis') || '';
        document.getElementById('editStudentName').value = btn.getAttribute('data-name') || '';
        document.getElementById('editStudentClass').value = btn.getAttribute('data-class') || '';
        document.getElementById('editStudentRoom').value = btn.getAttribute('data-room') || '0';
        document.getElementById('editStudentPassword').value = '';
        if (editModal) editModal.classList.add('show');
      });
    });

    const importModal = document.getElementById('importCsvModal');
    const btnImport = document.getElementById('btnOpenImportCsv');
    if (btnImport && importModal) {
      btnImport.addEventListener('click', function() {
        importModal.classList.add('show');
      });
    }

    document.querySelectorAll('[data-close-modal]').forEach(function(btn) {
      btn.addEventListener('click', function() {
        const targetId = btn.getAttribute('data-close-modal');
        const m = targetId ? document.getElementById(targetId) : null;
        if (m) m.classList.remove('show');
      });
    });

    [editModal, importModal].forEach(function(modal) {
      if (!modal) return;
      modal.addEventListener('click', function(ev) {
        if (ev.target === modal) modal.classList.remove('show');
      });
    });
  })();
  </script>

<?php elseif ($currentPage === 'teachers' || $currentPage === 'proctors'): ?>
  <?php
  $isTeacher = ($currentPage === 'teachers');
  $list = $isTeacher ? ($moduleData['teachers'] ?? []) : ($moduleData['proctors'] ?? []);
  $targetRole = $isTeacher ? 'guru' : 'pengawas';
  $labelRole = $isTeacher ? 'Guru' : 'Pengawas';
  ?>
  <div class="mod-card">
    <div class="mod-head">
      <h2>Tambah Akun <?= $labelRole ?></h2>
      <span class="mod-pill"><?= count($list) ?> <?= $labelRole ?></span>
    </div>
    <form method="post" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr)) auto;gap:10px;">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="admin_action" value="create_user">
      <input type="hidden" name="role" value="<?= $targetRole ?>">
      <input type="text" name="username" class="mod-inp" placeholder="Username / NIP" required>
      <input type="text" name="full_name" class="mod-inp" placeholder="Nama Lengkap &amp; Gelar" required>
      <input type="text" name="password" class="mod-inp" placeholder="Password (default: 123456)">
      <button type="submit" class="mod-btn-pri">+ Tambah <?= $labelRole ?></button>
    </form>
  </div>

  <div class="mod-card">
    <div class="mod-head"><h2>Daftar <?= $labelRole ?></h2></div>
    <div style="overflow-x:auto;">
      <table class="mod-table">
        <thead><tr><th>Username</th><th>Nama Lengkap</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php if (empty($list)): ?>
            <tr><td colspan="4" style="text-align:center;color:#64748b;">Belum ada data <?= strtolower($labelRole) ?>.</td></tr>
          <?php else: ?>
            <?php foreach ($list as $u): ?>
              <tr>
                <td><strong><?= htmlspecialchars((string) $u['username'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                <td><?= htmlspecialchars((string) $u['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><span class="mod-badge <?= !empty($u['is_active']) ? 'ok' : 'warn' ?>"><?= !empty($u['is_active']) ? 'Aktif' : 'Nonaktif' ?></span></td>
                <td>
                  <div class="mod-actions">
                    <form method="post" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="admin_action" value="toggle_user_active">
                      <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                      <button type="submit" class="mod-btn-sec">Toggle</button>
                    </form>
                    <form method="post" style="display:inline;" onsubmit="return confirm('Hapus akun ini?');">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="admin_action" value="delete_user">
                      <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                      <button type="submit" class="mod-btn-del">Hapus</button>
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

<?php elseif ($currentPage === 'assignments'): ?>
  <?php
  $assignments = $moduleData['assignments'] ?? [];
  $teachers = $moduleData['teachers'] ?? [];
  $subjects = $moduleData['subjects'] ?? [];
  $classes = $moduleData['classes'] ?? [];
  ?>
  <div class="mod-card">
    <div class="mod-head"><h2>Penugasan Guru &amp; Target Bank Soal</h2></div>
    <form method="post" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr)) auto;gap:10px;">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="admin_action" value="create_assignment">
      <select name="teacher_id" class="mod-sel" required>
        <option value="">-- Pilih Guru --</option>
        <?php foreach ($teachers as $t): ?>
          <option value="<?= (int) $t['id'] ?>"><?= htmlspecialchars((string) $t['full_name'], ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
      </select>
      <select name="subject_id" class="mod-sel" required>
        <option value="">-- Pilih Mapel --</option>
        <?php foreach ($subjects as $s): ?>
          <option value="<?= (int) $s['id'] ?>"><?= htmlspecialchars((string) $s['code'] . ' - ' . (string) $s['name'], ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
      </select>
      <select name="class_name" class="mod-sel" required>
        <option value="">-- Pilih Kelas --</option>
        <?php foreach ($classes as $c): ?>
          <option value="<?= htmlspecialchars((string) $c['name'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $c['name'], ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
      </select>
      <input type="number" name="target_questions" class="mod-inp" value="40" min="1" max="200" placeholder="Target Soal">
      <button type="submit" class="mod-btn-pri">+ Tugaskan</button>
    </form>
  </div>

  <div class="mod-card">
    <div class="mod-head"><h2>Daftar Penugasan Guru</h2></div>
    <div style="overflow-x:auto;">
      <table class="mod-table">
        <thead><tr><th>Guru</th><th>Mapel</th><th>Kelas</th><th>Progres Soal</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php if (empty($assignments)): ?>
            <tr><td colspan="6" style="text-align:center;color:#64748b;">Belum ada penugasan guru.</td></tr>
          <?php else: ?>
            <?php foreach ($assignments as $a): ?>
              <tr>
                <td><strong><?= htmlspecialchars((string) $a['teacher_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                <td><?= htmlspecialchars((string) $a['subject_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) $a['class_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= (int) $a['current_questions'] ?> / <?= (int) $a['target_questions'] ?> soal</td>
                <td><span class="mod-badge <?= !empty($a['is_locked']) ? 'warn' : 'ok' ?>"><?= !empty($a['is_locked']) ? 'Terkunci' : 'Terbuka' ?></span></td>
                <td>
                  <div class="mod-actions">
                    <form method="post" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="admin_action" value="toggle_assignment_lock">
                      <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                      <button type="submit" class="mod-btn-sec">Kunci/Buka</button>
                    </form>
                    <form method="post" style="display:inline;" onsubmit="return confirm('Hapus penugasan ini?');">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="admin_action" value="delete_assignment">
                      <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                      <button type="submit" class="mod-btn-del">Hapus</button>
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

<?php elseif ($currentPage === 'rooms'): ?>
  <?php $rooms = $moduleData['rooms'] ?? []; ?>
  <div class="mod-card">
    <div class="mod-head"><h2>Tambah Ruang Ujian / Lab</h2></div>
    <form method="post" style="display:grid;grid-template-columns:150px 1fr 130px auto;gap:10px;">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="admin_action" value="create_room">
      <input type="text" name="code" class="mod-inp" placeholder="Kode (LAB-1)" required>
      <input type="text" name="name" class="mod-inp" placeholder="Nama Ruang Ujian" required>
      <input type="number" name="capacity" class="mod-inp" value="36" min="1" max="150" required>
      <button type="submit" class="mod-btn-pri">+ Tambah Ruang</button>
    </form>
  </div>

  <div class="mod-card">
    <div class="mod-head"><h2>Daftar Ruang Ujian</h2></div>
    <div style="overflow-x:auto;">
      <table class="mod-table">
        <thead><tr><th>Kode</th><th>Nama Ruang</th><th>Kapasitas</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php if (empty($rooms)): ?>
            <tr><td colspan="4" style="text-align:center;color:#64748b;">Belum ada ruang ujian.</td></tr>
          <?php else: ?>
            <?php foreach ($rooms as $r): ?>
              <tr>
                <td><strong><?= htmlspecialchars((string) $r['code'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                <td><?= htmlspecialchars((string) $r['name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= (int) $r['capacity'] ?> kursi</td>
                <td>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Hapus ruang ujian ini?');">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="admin_action" value="delete_room">
                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <button type="submit" class="mod-btn-del">Hapus</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($currentPage === 'exams' || $currentPage === 'monitoring'): ?>
  <?php
  $exams = $moduleData['exams'] ?? [];
  $subjects = $moduleData['subjects'] ?? [];
  $classes = $moduleData['classes'] ?? [];
  ?>
  <?php if ($currentPage === 'exams'): ?>
    <div class="mod-card">
      <div class="mod-head"><h2>Buat Jadwal Ujian Baru</h2></div>
      <form method="post" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr)) auto;gap:10px;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="admin_action" value="create_exam">
        <input type="text" name="title" class="mod-inp" placeholder="Judul Ujian (cth: SAS Ganjil)" required>
        <select name="subject_id" class="mod-sel" required>
          <option value="">-- Pilih Mapel --</option>
          <?php foreach ($subjects as $s): ?>
            <option value="<?= (int) $s['id'] ?>"><?= htmlspecialchars((string) $s['name'], ENT_QUOTES, 'UTF-8') ?></option>
          <?php endforeach; ?>
        </select>
        <select name="class_name" class="mod-sel">
          <option value="">Semua Kelas</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= htmlspecialchars((string) $c['name'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $c['name'], ENT_QUOTES, 'UTF-8') ?></option>
          <?php endforeach; ?>
        </select>
        <input type="number" name="duration_minutes" class="mod-inp" value="90" min="10" max="300" placeholder="Durasi (menit)">
        <button type="submit" class="mod-btn-pri">+ Jadwalkan</button>
      </form>
    </div>
  <?php endif; ?>

  <div class="mod-card">
    <div class="mod-head"><h2><?= $currentPage === 'monitoring' ? 'Monitoring Sesi & Token Aktif' : 'Daftar Jadwal Ujian' ?></h2></div>
    <div style="overflow-x:auto;">
      <table class="mod-table">
        <thead><tr><th>Judul Ujian</th><th>Mapel</th><th>Kelas</th><th>Token</th><th>Durasi</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php if (empty($exams)): ?>
            <tr><td colspan="7" style="text-align:center;color:#64748b;">Belum ada jadwal ujian.</td></tr>
          <?php else: ?>
            <?php foreach ($exams as $ex): ?>
              <tr>
                <td><strong><?= htmlspecialchars((string) $ex['title'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                <td><?= htmlspecialchars((string) $ex['subject_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) ($ex['class_name'] ?? 'Semua'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><strong style="color:#047857;letter-spacing:0.06em;"><?= htmlspecialchars((string) ($ex['exam_token'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></strong></td>
                <td><?= (int) $ex['duration_minutes'] ?> mnt</td>
                <td><span class="mod-badge <?= !empty($ex['is_locked']) ? 'warn' : 'ok' ?>"><?= !empty($ex['is_locked']) ? 'Terkunci' : 'Aktif' ?></span></td>
                <td>
                  <div class="mod-actions">
                    <form method="post" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="admin_action" value="refresh_exam_token">
                      <input type="hidden" name="id" value="<?= (int) $ex['id'] ?>">
                      <button type="submit" class="mod-btn-edit">Token Baru</button>
                    </form>
                    <form method="post" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="admin_action" value="toggle_exam_lock">
                      <input type="hidden" name="id" value="<?= (int) $ex['id'] ?>">
                      <button type="submit" class="mod-btn-sec">Kunci/Buka</button>
                    </form>
                    <form method="post" style="display:inline;" onsubmit="return confirm('Hapus jadwal ujian ini?');">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="admin_action" value="delete_exam">
                      <input type="hidden" name="id" value="<?= (int) $ex['id'] ?>">
                      <button type="submit" class="mod-btn-del">Hapus</button>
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

<?php elseif ($currentPage === 'results'): ?>
  <?php $results = $moduleData['results'] ?? []; ?>
  <div class="mod-card">
    <div class="mod-head"><h2>Rekap Hasil Ujian Siswa</h2></div>
    <div style="overflow-x:auto;">
      <table class="mod-table">
        <thead><tr><th>NIS</th><th>Nama Siswa</th><th>Kelas</th><th>Ujian</th><th>Mapel</th><th>Nilai</th><th>Status</th></tr></thead>
        <tbody>
          <?php if (empty($results)): ?>
            <tr><td colspan="7" style="text-align:center;color:#64748b;">Belum ada hasil ujian yang masuk.</td></tr>
          <?php else: ?>
            <?php foreach ($results as $r): ?>
              <tr>
                <td><?= htmlspecialchars((string) ($r['nip_nis'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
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

<?php elseif ($currentPage === 'activity_logs'): ?>
  <?php $logs = $moduleData['logs'] ?? []; ?>
  <div class="mod-card">
    <div class="mod-head"><h2>Log Aktivitas Sistem</h2></div>
    <div style="overflow-x:auto;">
      <table class="mod-table">
        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Keterangan</th><th>IP</th></tr></thead>
        <tbody>
          <?php if (empty($logs)): ?>
            <tr><td colspan="5" style="text-align:center;color:#64748b;">Belum ada catatan aktivitas.</td></tr>
          <?php else: ?>
            <?php foreach ($logs as $lg): ?>
              <tr>
                <td><?= htmlspecialchars((string) ($lg['created_at'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><strong><?= htmlspecialchars((string) ($lg['full_name'] ?? 'Sistem'), ENT_QUOTES, 'UTF-8') ?></strong></td>
                <td><span class="mod-badge"><?= htmlspecialchars((string) ($lg['action'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span></td>
                <td><?= htmlspecialchars((string) ($lg['description'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) ($lg['ip_address'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($currentPage === 'school_profile'): ?>
  <?php $sp = $moduleData['schoolProfile'] ?? []; ?>
  <div class="mod-card" style="max-width:680px;">
    <div class="mod-head"><h2>Profil Instansi Sekolah</h2></div>
    <form method="post" style="display:flex;flex-direction:column;gap:12px;">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="admin_action" value="save_school_profile">
      <div>
        <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">Nama Sekolah</label>
        <input type="text" name="school_name" class="mod-inp" value="<?= htmlspecialchars((string) ($sp['school_name'] ?? 'SMK Informatika Al-Irsyad Al-Islamiyyah Kota Cirebon'), ENT_QUOTES, 'UTF-8') ?>" required>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
        <div>
          <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">NPSN</label>
          <input type="text" name="npsn" class="mod-inp" value="<?= htmlspecialchars((string) ($sp['npsn'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div>
          <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">Tahun Ajaran Aktif</label>
          <input type="text" name="academic_year" class="mod-inp" value="<?= htmlspecialchars((string) ($sp['academic_year'] ?? 'TA 2026/2027'), ENT_QUOTES, 'UTF-8') ?>">
        </div>
      </div>
      <div>
        <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">Kepala Sekolah</label>
        <input type="text" name="principal" class="mod-inp" value="<?= htmlspecialchars((string) ($sp['principal'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
      </div>
      <div>
        <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">Alamat Sekolah</label>
        <input type="text" name="address" class="mod-inp" value="<?= htmlspecialchars((string) ($sp['address'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
      </div>
      <div style="display:flex;justify-content:flex-end;">
        <button type="submit" class="mod-btn-pri">Simpan Profil Sekolah</button>
      </div>
    </form>
  </div>

<?php else: ?>
  <div class="mod-card" style="max-width:540px;">
    <div class="mod-head"><h2>Pengaturan Keamanan Akun Administrator</h2></div>
    <form method="post" style="display:flex;flex-direction:column;gap:12px;">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="admin_action" value="update_admin_password">
      <div>
        <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">Password Baru Administrator (min. 6 karakter)</label>
        <input type="password" name="new_password" class="mod-inp" placeholder="Masukkan password baru" required>
      </div>
      <div style="display:flex;justify-content:flex-end;">
        <button type="submit" class="mod-btn-pri">Perbarui Password</button>
      </div>
    </form>
  </div>
<?php endif; ?>