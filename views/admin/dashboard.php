<?php
declare(strict_types=1);

$stats = $stats ?? [
    'total_students' => 0,
    'room_count' => 0,
    'total_teachers' => 0,
    'assignment_count' => 0,
    'total_proctors' => 0,
    'active_exams' => 0,
    'active_token' => '-',
];
$packetRows = $packetRows ?? [];
?>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(225px,1fr));gap:16px;margin-bottom:20px;">
    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:18px;box-shadow:0 1px 2px rgba(15,23,42,0.04);">
        <div style="display:flex;justify-content:space-between;align-items:center;color:#64748b;font-size:0.82rem;font-weight:600;">
            <span>Total Siswa</span>
            <span style="background:#eff6ff;color:#1d4ed8;padding:4px 8px;border-radius:7px;font-size:0.75rem;font-weight:700;">SISWA</span>
        </div>
        <div style="font-size:1.85rem;font-weight:800;margin:10px 0 4px;color:#0f172a;"><?= (int) $stats['total_students'] ?></div>
        <div style="font-size:0.76rem;color:#64748b;">Terdaftar pada <?= (int) $stats['room_count'] ?> ruang</div>
    </div>

    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:18px;box-shadow:0 1px 2px rgba(15,23,42,0.04);">
        <div style="display:flex;justify-content:space-between;align-items:center;color:#64748b;font-size:0.82rem;font-weight:600;">
            <span>Total Guru</span>
            <span style="background:#f5f3ff;color:#6d28d9;padding:4px 8px;border-radius:7px;font-size:0.75rem;font-weight:700;">GURU</span>
        </div>
        <div style="font-size:1.85rem;font-weight:800;margin:10px 0 4px;color:#0f172a;"><?= (int) $stats['total_teachers'] ?></div>
        <div style="font-size:0.76rem;color:#64748b;"><?= (int) $stats['assignment_count'] ?> penugasan aktif</div>
    </div>

    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:18px;box-shadow:0 1px 2px rgba(15,23,42,0.04);">
        <div style="display:flex;justify-content:space-between;align-items:center;color:#64748b;font-size:0.82rem;font-weight:600;">
            <span>Total Pengawas</span>
            <span style="background:#fff7ed;color:#c2410c;padding:4px 8px;border-radius:7px;font-size:0.75rem;font-weight:700;">PENGAWAS</span>
        </div>
        <div style="font-size:1.85rem;font-weight:800;margin:10px 0 4px;color:#0f172a;"><?= (int) $stats['total_proctors'] ?></div>
        <div style="font-size:0.76rem;color:#64748b;">Akun pengawas terpisah</div>
    </div>

    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:18px;box-shadow:0 1px 2px rgba(15,23,42,0.04);">
        <div style="display:flex;justify-content:space-between;align-items:center;color:#64748b;font-size:0.82rem;font-weight:600;">
            <span>Jadwal Ujian Aktif</span>
            <span style="background:#ecfdf5;color:#047857;padding:4px 8px;border-radius:7px;font-size:0.75rem;font-weight:700;">LIVE</span>
        </div>
        <div style="font-size:1.85rem;font-weight:800;margin:10px 0 4px;color:#059669;"><?= (int) $stats['active_exams'] ?></div>
        <div style="font-size:0.76rem;color:#64748b;">
            Token aktif:
            <span style="background:#f1f5f9;color:#0f172a;padding:2px 7px;border-radius:5px;font-weight:700;letter-spacing:0.04em;">
                <?= htmlspecialchars((string) $stats['active_token'], ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
    </div>
</div>

<div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:20px;box-shadow:0 1px 2px rgba(15,23,42,0.04);">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px;">
        <div>
            <h2 style="margin:0;font-size:1rem;font-weight:800;color:#0f172a;">Monitoring Kelengkapan Paket Soal Guru</h2>
            <div style="font-size:0.8rem;color:#64748b;margin-top:3px;">Dipantau per guru, mata pelajaran, dan kelas penugasan.</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="index.php?page=students" style="text-decoration:none;border:1px solid #cbd5e1;background:#fff;color:#0f172a;padding:8px 13px;border-radius:8px;font-size:0.8rem;font-weight:600;">+ Siswa</a>
            <a href="index.php?page=exams" style="text-decoration:none;background:#1e3a8a;color:#fff;padding:8px 13px;border-radius:8px;font-size:0.8rem;font-weight:600;">+ Jadwal Ujian</a>
        </div>
    </div>

    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:0.85rem;">
            <thead>
                <tr style="background:#f8fafc;border-top:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;color:#475569;font-size:0.72rem;text-transform:uppercase;letter-spacing:0.05em;text-align:left;">
                    <th style="padding:11px 12px;">Guru Pengampu</th>
                    <th style="padding:11px 12px;">Mata Pelajaran</th>
                    <th style="padding:11px 12px;">Kelas</th>
                    <th style="padding:11px 12px;">Jumlah Butir</th>
                    <th style="padding:11px 12px;">Status Kelengkapan</th>
                    <th style="padding:11px 12px;">Status Kunci</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($packetRows)): ?>
                    <tr>
                        <td colspan="6" style="padding:28px 16px;text-align:center;color:#64748b;">
                            <div style="font-weight:600;color:#334155;margin-bottom:4px;">Belum ada data penugasan paket soal guru.</div>
                            <div style="font-size:0.78rem;margin-bottom:10px;">Tambahkan penugasan guru per mata pelajaran dan kelas untuk memantau progres soal.</div>
                            <a href="index.php?page=assignments" style="display:inline-block;text-decoration:none;background:#eff6ff;color:#1e3a8a;border:1px solid #bfdbfe;padding:6px 12px;border-radius:8px;font-size:0.78rem;font-weight:600;">Kelola Penugasan Guru</a>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($packetRows as $row): ?>
                        <?php
                        $currentQ = (int) ($row['current_questions'] ?? 0);
                        $targetQ = max(1, (int) ($row['target_questions'] ?? 10));
                        $isComplete = $currentQ >= $targetQ;
                        $isLocked = !empty($row['is_locked']);
                        ?>
                        <tr style="border-bottom:1px solid #f1f5f9;">
                            <td style="padding:12px;font-weight:600;color:#0f172a;"><?= htmlspecialchars((string) $row['teacher_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:12px;color:#334155;"><?= htmlspecialchars((string) $row['subject_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:12px;"><span style="background:#eff6ff;color:#1e3a8a;padding:3px 8px;border-radius:6px;font-size:0.75rem;font-weight:700;"><?= htmlspecialchars((string) $row['class_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td style="padding:12px;font-weight:600;"><?= $currentQ ?> / <?= $targetQ ?> soal</td>
                            <td style="padding:12px;">
                                <?php if ($isComplete): ?>
                                    <span style="background:#dcfce7;color:#15803d;padding:3px 10px;border-radius:999px;font-size:0.74rem;font-weight:600;">Lengkap</span>
                                <?php else: ?>
                                    <span style="background:#fee2e2;color:#b91c1c;padding:3px 10px;border-radius:999px;font-size:0.74rem;font-weight:600;">Belum Input</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding:12px;">
                                <?php if ($isLocked): ?>
                                    <span style="background:#fef3c7;color:#b45309;padding:3px 10px;border-radius:6px;font-size:0.74rem;font-weight:600;">Terkunci (Buka)</span>
                                <?php else: ?>
                                    <span style="background:#ecfdf5;color:#047857;padding:3px 10px;border-radius:6px;font-size:0.74rem;font-weight:600;">Terbuka (Kunci Kembali)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>