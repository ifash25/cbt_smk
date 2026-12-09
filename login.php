<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/admin_service.php';

if (function_exists('isLoggedIn') && isLoggedIn()) {
    $u = function_exists('currentUser') ? currentUser() : [];
    $r = (string) ($u['role'] ?? '');
    if ($r === 'admin') {
        header('Location: index.php?page=dashboard');
        exit;
    }
    header('Location: index.php');
    exit;
}

$pdo = getDbConnection();
$schoolProfile = function_exists('getSchoolProfile') ? getSchoolProfile($pdo) : [];
$schoolName = (string) ($schoolProfile['school_name'] ?? 'SMK Informatika Al-Irsyad Al-Islamiyyah Kota Cirebon');
$academicYear = (string) ($schoolProfile['academic_year'] ?? 'TA 2026/2027');
$examBanner = (string) ($schoolProfile['exam_banner'] ?? 'Portal Ujian Berbasis Komputer');

$errorMsg = '';
$usernameVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameVal = trim((string) ($_POST['username'] ?? ''));
    $passwordVal = (string) ($_POST['password'] ?? '');

    if (function_exists('verifyCsrfToken') && !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errorMsg = 'Sesi formulir telah berakhir. Silakan muat ulang halaman lalu coba lagi.';
    } elseif ($usernameVal === '' || $passwordVal === '') {
        $errorMsg = 'Username / NIS / NIP dan password wajib diisi.';
    } else {
        $loggedIn = false;
        if (function_exists('loginUser')) {
            $res = loginUser($pdo, $usernameVal, $passwordVal);
            if (is_array($res)) {
                $loggedIn = !empty($res['ok']);
                if (!$loggedIn) {
                    $errorMsg = (string) ($res['msg'] ?? 'Username atau password tidak sesuai.');
                }
            } else {
                $loggedIn = (bool) $res;
                if (!$loggedIn) {
                    $errorMsg = 'Username atau password tidak sesuai.';
                }
            }
        } else {
            $stmt = $pdo->prepare('SELECT id, username, password_hash, full_name, role, is_active FROM users WHERE username = :u LIMIT 1');
            $stmt->execute(['u' => $usernameVal]);
            $row = $stmt->fetch();
            if ($row && !empty($row['is_active']) && password_verify($passwordVal, (string) $row['password_hash'])) {
                $_SESSION['user'] = [
                    'id' => (int) $row['id'],
                    'username' => (string) $row['username'],
                    'full_name' => (string) $row['full_name'],
                    'role' => (string) $row['role'],
                ];
                $loggedIn = true;
            } else {
                $errorMsg = 'Username atau password tidak sesuai atau akun nonaktif.';
            }
        }

        if ($loggedIn) {
            $u = function_exists('currentUser') ? currentUser() : ($_SESSION['user'] ?? []);
            $r = (string) ($u['role'] ?? '');
            if ($r === 'admin') {
                header('Location: index.php?page=dashboard');
            } else {
                header('Location: index.php');
            }
            exit;
        }
    }
}

$csrf = function_exists('csrfToken') ? (string) csrfToken() : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title>Masuk Portal CBT — <?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?></title>
<style>
  :root {
    --bg-canvas: #eef2ff;
    --surface: #ffffff;
    --surface-subtle: #f8fafc;
    --text-main: #0f172a;
    --text-muted: #64748b;
    --border: #e2e8f0;
    --border-focus: #1e3a8a;
    --primary: #1e3a8a;
    --primary-hover: #172554;
    --accent: #0f766e;
    --danger-bg: #fef2f2;
    --danger-border: #fecaca;
    --danger-text: #b91c1c;
    --radius-xl: 22px;
    --radius-md: 12px;
    --ease-fluid: cubic-bezier(0.22, 1, 0.36, 1);
  }

  *, *::before, *::after {
    box-sizing: border-box;
  }

  html, body {
    margin: 0;
    min-height: 100%;
    font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    color: var(--text-main);
    background:
      radial-gradient(circle at 10% 12%, rgba(30, 58, 138, 0.11), transparent 42%),
      radial-gradient(circle at 90% 88%, rgba(15, 118, 110, 0.10), transparent 45%),
      var(--bg-canvas);
    -webkit-font-smoothing: antialiased;
  }

  .auth-shell {
    min-height: 100dvh;
    display: grid;
    place-items: center;
    padding: clamp(14px, 3vw, 32px);
  }

  .auth-card {
    width: 100%;
    max-width: 920px;
    display: grid;
    grid-template-columns: 1.05fr 1fr;
    background: var(--surface);
    border: 1px solid rgba(226, 232, 240, 0.9);
    border-radius: var(--radius-xl);
    overflow: hidden;
    box-shadow: 0 20px 50px -18px rgba(15, 23, 42, 0.18);
    animation: cardEnter 0.45s var(--ease-fluid) both;
  }

  @keyframes cardEnter {
    from {
      opacity: 0;
      transform: translateY(10px) scale(0.99);
    }
    to {
      opacity: 1;
      transform: translateY(0) scale(1);
    }
  }

  .brand-pane {
    background: linear-gradient(155deg, #172554 0%, #1e3a8a 55%, #0f766e 125%);
    color: #ffffff;
    padding: clamp(24px, 4vw, 40px);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 24px;
    position: relative;
  }

  .brand-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    width: fit-content;
    padding: 6px 12px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.14);
    backdrop-filter: blur(6px);
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.03em;
  }

  .brand-title {
    margin: 14px 0 8px;
    font-size: clamp(1.35rem, 2.2vw, 1.8rem);
    line-height: 1.22;
    font-weight: 800;
    letter-spacing: -0.02em;
  }

  .brand-desc {
    margin: 0;
    font-size: 0.9rem;
    line-height: 1.6;
    color: rgba(255, 255, 255, 0.86);
  }

  .brand-meta {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    padding-top: 16px;
    border-top: 1px solid rgba(255, 255, 255, 0.16);
    font-size: 0.78rem;
  }

  .brand-meta span {
    display: block;
    color: rgba(255, 255, 255, 0.7);
    font-size: 0.7rem;
    margin-bottom: 2px;
  }

  .form-pane {
    padding: clamp(24px, 4vw, 40px);
    display: flex;
    flex-direction: column;
    justify-content: center;
  }

  .form-header h2 {
    margin: 0 0 6px;
    font-size: clamp(1.25rem, 1.8vw, 1.5rem);
    font-weight: 800;
    letter-spacing: -0.02em;
    color: var(--text-main);
  }

  .form-header p {
    margin: 0 0 20px;
    font-size: 0.86rem;
    color: var(--text-muted);
  }

  .alert-box {
    background: var(--danger-bg);
    border: 1px solid var(--danger-border);
    color: var(--danger-text);
    padding: 11px 13px;
    border-radius: var(--radius-md);
    font-size: 0.84rem;
    font-weight: 600;
    margin-bottom: 16px;
    line-height: 1.45;
  }

  .field {
    margin-bottom: 15px;
  }

  .field label {
    display: block;
    font-size: 0.8rem;
    font-weight: 700;
    color: #334155;
    margin-bottom: 6px;
  }

  .input-wrap {
    position: relative;
    display: flex;
    align-items: center;
  }

  .input-control {
    width: 100%;
    min-height: 46px;
    padding: 10px 44px 10px 14px;
    font-size: 16px; /* Mencegah auto-zoom iOS Safari */
    color: var(--text-main);
    background: var(--surface-subtle);
    border: 1.5px solid var(--border);
    border-radius: var(--radius-md);
    outline: none;
    transition: border-color 0.2s var(--ease-fluid), background-color 0.2s var(--ease-fluid), box-shadow 0.2s var(--ease-fluid);
  }

  .input-control.no-toggle {
    padding-right: 14px;
  }

  .input-control:focus {
    background: var(--surface);
    border-color: var(--border-focus);
    box-shadow: 0 0 0 4px rgba(30, 58, 138, 0.12);
  }

  .toggle-pw {
    position: absolute;
    right: 6px;
    top: 50%;
    transform: translateY(-50%);
    min-width: 36px;
    height: 36px;
    border: none;
    background: transparent;
    color: var(--text-muted);
    border-radius: 8px;
    cursor: pointer;
    display: grid;
    place-items: center;
    font-size: 0.78rem;
    font-weight: 700;
    transition: background-color 0.18s ease, color 0.18s ease;
  }

  .toggle-pw:hover {
    background: #e2e8f0;
    color: var(--text-main);
  }

  .btn-submit {
    width: 100%;
    min-height: 48px;
    margin-top: 6px;
    border: none;
    border-radius: var(--radius-md);
    background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 160%);
    color: #ffffff;
    font-size: 0.94rem;
    font-weight: 700;
    letter-spacing: 0.01em;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    box-shadow: 0 10px 22px -10px rgba(30, 58, 138, 0.55);
    transition: transform 0.18s var(--ease-fluid), box-shadow 0.2s var(--ease-fluid), filter 0.2s ease;
  }

  .btn-submit:hover {
    filter: brightness(1.04);
    transform: translateY(-1px);
    box-shadow: 0 14px 26px -10px rgba(30, 58, 138, 0.65);
  }

  .btn-submit:active {
    transform: translateY(0) scale(0.99);
  }

  .btn-submit:disabled {
    opacity: 0.72;
    cursor: not-allowed;
    transform: none;
  }

  .spinner {
    width: 16px;
    height: 16px;
    border: 2px solid rgba(255, 255, 255, 0.35);
    border-top-color: #ffffff;
    border-radius: 50%;
    display: none;
    animation: spin 0.7s linear infinite;
  }

  .btn-submit.is-loading .spinner {
    display: inline-block;
  }

  @keyframes spin {
    to { transform: rotate(360deg); }
  }

  .form-footer {
    margin-top: 18px;
    padding-top: 14px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    font-size: 0.76rem;
    color: var(--text-muted);
  }

  @media (max-width: 780px) {
    .auth-card {
      grid-template-columns: 1fr;
      border-radius: 18px;
    }

    .brand-pane {
      padding: 22px;
      gap: 14px;
    }

    .brand-title {
      margin: 10px 0 4px;
      font-size: 1.25rem;
    }

    .brand-desc {
      font-size: 0.83rem;
    }

    .brand-meta {
      grid-template-columns: 1fr 1fr;
      padding-top: 12px;
    }
  }

  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
      animation-duration: 0.01ms !important;
      transition-duration: 0.01ms !important;
    }
  }
</style>
</head>
<body>
  <main class="auth-shell">
    <section class="auth-card" aria-label="Formulir Login Portal CBT">
      <div class="brand-pane">
        <div>
          <div class="brand-badge">CBT SYSTEM &bull; <?= htmlspecialchars($academicYear, ENT_QUOTES, 'UTF-8') ?></div>
          <h1 class="brand-title"><?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?></h1>
          <p class="brand-desc"><?= htmlspecialchars($examBanner, ENT_QUOTES, 'UTF-8') ?>. Masuk menggunakan akun resmi Administrator, Guru, Pengawas, atau Peserta Ujian.</p>
        </div>
        <div class="brand-meta">
          <div>
            <span>Akses Peran</span>
            <strong>Admin &bull; Guru &bull; Siswa</strong>
          </div>
          <div>
            <span>Keamanan Sesi</span>
            <strong>Terproteksi &amp; Terlog</strong>
          </div>
        </div>
      </div>

      <div class="form-pane">
        <div class="form-header">
          <h2>Masuk ke Portal</h2>
          <p>Silakan masukkan kredensial akun Anda untuk melanjutkan.</p>
        </div>

        <?php if ($errorMsg !== ''): ?>
          <div class="alert-box" role="alert"><?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="post" id="loginForm" novalidate>
          <?php if ($csrf !== ''): ?>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
          <?php endif; ?>

          <div class="field">
            <label for="username">Username / NIS / NIP</label>
            <div class="input-wrap">
              <input
                type="text"
                id="username"
                name="username"
                class="input-control no-toggle"
                value="<?= htmlspecialchars($usernameVal, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Masukkan username atau ID akun"
                autocomplete="username"
                autocapitalize="none"
                spellcheck="false"
                required
                autofocus
              >
            </div>
          </div>

          <div class="field">
            <label for="password">Password</label>
            <div class="input-wrap">
              <input
                type="password"
                id="password"
                name="password"
                class="input-control"
                placeholder="Masukkan password"
                autocomplete="current-password"
                required
              >
              <button
                type="button"
                class="toggle-pw"
                id="togglePwBtn"
                aria-label="Tampilkan atau sembunyikan password"
                aria-pressed="false"
              >Lihat</button>
            </div>
          </div>

          <button type="submit" class="btn-submit" id="submitBtn">
            <span class="spinner" aria-hidden="true"></span>
            <span class="btn-label">Masuk Sekarang</span>
          </button>
        </form>

        <div class="form-footer">
          <span>Kendala login? Hubungi Admin / Proktor.</span>
          <span>v2.0</span>
        </div>
      </div>
    </section>
  </main>

  <script>
    (function () {
      const form = document.getElementById('loginForm');
      const pwInput = document.getElementById('password');
      const toggleBtn = document.getElementById('togglePwBtn');
      const submitBtn = document.getElementById('submitBtn');
      const btnLabel = submitBtn ? submitBtn.querySelector('.btn-label') : null;

      if (toggleBtn && pwInput) {
        toggleBtn.addEventListener('click', function () {
          const isHidden = pwInput.type === 'password';
          pwInput.type = isHidden ? 'text' : 'password';
          toggleBtn.textContent = isHidden ? 'Tutup' : 'Lihat';
          toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
          pwInput.focus({ preventScroll: true });
        });
      }

      if (form && submitBtn) {
        form.addEventListener('submit', function () {
          submitBtn.disabled = true;
          submitBtn.classList.add('is-loading');
          if (btnLabel) {
            btnLabel.textContent = 'Memverifikasi...';
          }
        });
      }
    })();
  </script>
</body>
</html>