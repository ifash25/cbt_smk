<?php
declare(strict_types=1);
$errorMessage = $errorMessage ?? '';
$oldUsername = $oldUsername ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login CBT - SMK Informatika Al-Irsyad Al-Islamiyyah Kota Cirebon</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
        }
        .card {
            width: 100%;
            max-width: 400px;
            background: #ffffff;
            border-radius: 12px;
            padding: 28px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
        }
        h1 { margin: 0 0 6px; font-size: 1.35rem; }
        p.sub { margin: 0 0 20px; font-size: 0.9rem; color: #475569; }
        .alert {
            padding: 10px 12px;
            border-radius: 8px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            font-size: 0.875rem;
            margin-bottom: 16px;
        }
        label { display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 6px; }
        input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.95rem;
            margin-bottom: 14px;
        }
        input:focus { outline: none; border-color: #2563eb; }
        button {
            width: 100%;
            padding: 11px;
            border: none;
            border-radius: 8px;
            background: #2563eb;
            color: #ffffff;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
        }
        button:hover { background: #1d4ed8; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Masuk Sistem CBT</h1>
        <p class="sub">SMK Informatika Al-Irsyad Al-Islamiyyah Kota Cirebon</p>
        <?php if ($errorMessage !== ''): ?>
            <div class="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <form method="post" action="login.php" autocomplete="off">
            <label for="username">Username / NIS / NIP</label>
            <input type="text" id="username" name="username" value="<?= htmlspecialchars($oldUsername, ENT_QUOTES, 'UTF-8') ?>" required>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
            <button type="submit">Masuk</button>
        </form>
    </div>
</body>
</html>
