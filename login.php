<?php
require_once __DIR__ . '/config/auth.php';
if (is_logged_in()) {
    header('Location: pages/dashboard.php');
    exit;
}

$cfg = get_pengaturan($pdo);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_aktif = 1 LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    $valid = false;
    if ($user) {
        if (password_verify($password, $user['password'])) {
            $valid = true;
        } elseif ($user['password'] === hash('sha256', $password)) {
            $valid = true;
            // Auto upgrade hash to bcrypt
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$newHash, $user['id']]);
        }
    }

    if ($valid) {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'username' => $user['username'],
            'nama_lengkap' => $user['nama_lengkap'],
            'role' => $user['role'],
            'jabatan' => $user['jabatan'],
        ];
        header('Location: pages/dashboard.php');
        exit;
    } else {
        $error = 'Username atau password tidak cocok. Silakan periksa kembali.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login | <?= h($cfg['nama_sekolah']) ?></title>
  <link rel="manifest" href="manifest.json">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <style>
    :root {
      --primary: <?= h($cfg['warna_primer']) ?>;
      --secondary: <?= h($cfg['warna_sekunder']) ?>;
    }
    * { box-sizing: border-box; font-family: 'Nunito', -apple-system, BlinkMacSystemFont, sans-serif; }
    body {
      margin: 0; min-height: 100vh;
      background: linear-gradient(135deg, #fff5f7 0%, #fffbeb 50%, #ecfdf5 100%);
      display: flex; align-items: center; justify-content: center; padding: 20px;
    }
    .login-shell {
      width: 100%; max-width: 1020px; background: #fff; border-radius: 28px;
      box-shadow: 0 24px 60px rgba(15, 23, 42, 0.12);
      overflow: hidden; display: grid; grid-template-columns: 1.15fr 1fr;
      border: 4px solid #ffffff;
    }
    .hero-side {
      background: linear-gradient(145deg, var(--primary), var(--secondary));
      color: #fff; padding: 36px; display: flex; flex-direction: column; justify-content: space-between;
      position: relative; overflow: hidden;
    }
    .hero-side::before {
      content: ''; position: absolute; width: 260px; height: 260px; border-radius: 50%;
      background: rgba(255,255,255,0.08); top: -80px; right: -80px;
    }
    .hero-brand { display: flex; align-items: center; gap: 14px; position: relative; z-index: 2; }
    .hero-brand img {
      width: 62px; height: 62px; object-fit: contain; background: #fff; border-radius: 18px;
      padding: 6px; box-shadow: 0 8px 20px rgba(0,0,0,0.18);
    }
    .hero-brand h1 { margin: 0; font-size: 20px; font-weight: 900; line-height: 1.2; }
    .hero-brand p { margin: 4px 0 0; font-size: 13px; opacity: 0.9; }
    .hero-art {
      margin: 22px 0; text-align: center; position: relative; z-index: 2;
    }
    .hero-art img {
      width: 100%; max-height: 310px; object-fit: cover; border-radius: 22px;
      box-shadow: 0 14px 30px rgba(0,0,0,0.2); background: #fff;
    }
    .hero-badges { display: flex; flex-wrap: wrap; gap: 8px; position: relative; z-index: 2; }
    .hero-badge {
      background: rgba(255,255,255,0.18); backdrop-filter: blur(6px);
      padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 700;
    }
    .form-side { padding: 40px 38px; display: flex; flex-direction: column; justify-content: center; }
    .form-side h2 { margin: 0 0 6px; font-size: 26px; font-weight: 900; color: #1e293b; }
    .form-side .sub { margin: 0 0 24px; color: #64748b; font-size: 14px; }
    .field { margin-bottom: 16px; }
    .field label { display: block; font-size: 13px; font-weight: 800; color: #334155; margin-bottom: 6px; }
    .input-wrap { position: relative; }
    .input-wrap i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
    .input-wrap input {
      width: 100%; padding: 12px 14px 12px 42px; border: 2px solid #e2e8f0; border-radius: 14px;
      font-size: 15px; outline: none; transition: 0.2s;
    }
    .input-wrap input:focus { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(225,29,72,0.1); }
    .btn-login {
      width: 100%; padding: 13px; border: none; border-radius: 14px;
      background: linear-gradient(135deg, var(--primary), var(--secondary));
      color: #fff; font-size: 16px; font-weight: 800; cursor: pointer;
      box-shadow: 0 10px 22px rgba(225,29,72,0.28); transition: transform .15s;
    }
    .btn-login:hover { transform: translateY(-1px); }
    .alert-err {
      background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;
      padding: 10px 14px; border-radius: 12px; font-size: 13px; font-weight: 700; margin-bottom: 16px;
    }
    .demo-box {
      margin-top: 22px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 16px; padding: 14px;
    }
    .demo-box h4 { margin: 0 0 8px; font-size: 12px; text-transform: uppercase; letter-spacing: .5px; color: #475569; }
    .demo-pills { display: grid; grid-template-columns: repeat(2, 1fr); gap: 6px; }
    .demo-pill {
      border: 1px solid #e2e8f0; background: #fff; border-radius: 10px; padding: 7px 10px;
      font-size: 12px; font-weight: 700; color: #334155; cursor: pointer; text-align: left;
      transition: .15s;
    }
    .demo-pill:hover { border-color: var(--primary); color: var(--primary); background: #fff1f2; }
    .demo-pill span { display: block; font-size: 10px; color: #64748b; font-weight: 600; }
    @media (max-width: 820px) {
      .login-shell { grid-template-columns: 1fr; }
      .hero-side { padding: 24px; }
      .hero-art img { max-height: 180px; }
      .form-side { padding: 28px 22px; }
    }
  </style>
</head>
<body>
  <div class="login-shell">
    <div class="hero-side">
      <div class="hero-brand">
        <img src="<?= h($cfg['logo']) ?>" alt="Logo Sekolah">
        <div>
          <h1><?= h($cfg['nama_sekolah']) ?></h1>
          <p>NPSN: <?= h($cfg['npsn']) ?> &bull; <?= h($cfg['alamat']) ?></p>
        </div>
      </div>
      <div class="hero-art">
        <img src="<?= h($cfg['login_bg'] ?: 'assets/img/paud_hero.svg') ?>" alt="Ilustrasi PAUD Ceria">
      </div>
      <div class="hero-badges">
        <span class="hero-badge"><i class="fa-solid fa-qrcode"></i> Presensi QR &amp; GPS</span>
        <span class="hero-badge"><i class="fa-solid fa-child-reaching"></i> Rapor &amp; Karya PAUD</span>
        <span class="hero-badge"><i class="fa-solid fa-tv"></i> Smart TV Signage</span>
        <span class="hero-badge"><i class="fa-solid fa-mobile-screen"></i> WebView Ortu</span>
      </div>
    </div>

    <div class="form-side">
      <h2>Selamat Datang! 👋</h2>
      <p class="sub">Masuk sesuai peran akun Anda untuk mengakses layanan sekolah.</p>

      <?php if ($error): ?>
        <div class="alert-err"><i class="fa-solid fa-circle-exclamation"></i> <?= h($error) ?></div>
      <?php endif; ?>
      <?php if (!empty($_GET['logout'])): ?>
        <div class="alert-err" style="background:#ecfdf5;color:#065f46;border-color:#a7f3d0;">
          <i class="fa-solid fa-circle-check"></i> Anda berhasil keluar dari sistem.
        </div>
      <?php endif; ?>

      <form method="POST" autocomplete="off">
        <div class="field">
          <label>Username</label>
          <div class="input-wrap">
            <i class="fa-solid fa-user"></i>
            <input type="text" name="username" id="inp_user" required placeholder="Masukkan username..." value="<?= h($_POST['username'] ?? '') ?>">
          </div>
        </div>
        <div class="field">
          <label>Password</label>
          <div class="input-wrap">
            <i class="fa-solid fa-lock"></i>
            <input type="password" name="password" id="inp_pass" required placeholder="Masukkan password...">
          </div>
        </div>
        <button type="submit" class="btn-login"><i class="fa-solid fa-right-to-bracket"></i> Masuk ke Aplikasi</button>
      </form>

      <div class="demo-box">
        <h4><i class="fa-solid fa-wand-magic-sparkles"></i> Klik Akun Demo Cepat (Password: 123456)</h4>
        <div class="demo-pills">
          <button type="button" class="demo-pill" onclick="fillDemo('admin')">Operator / Admin<span>Akses Penuh Sistem</span></button>
          <button type="button" class="demo-pill" onclick="fillDemo('kepsek')">Kepala Sekolah<span>Approval, Gaji &amp; Monitoring</span></button>
          <button type="button" class="demo-pill" onclick="fillDemo('bendahara')">Bendahara<span>Tabungan &amp; Penggajian</span></button>
          <button type="button" class="demo-pill" onclick="fillDemo('walikelas')">Wali Kelas<span>Presensi, Rapor &amp; Karya</span></button>
          <button type="button" class="demo-pill" onclick="fillDemo('guru_parttime')">Guru Part-Time<span>Jadwal Custom &amp; QR</span></button>
          <button type="button" class="demo-pill" onclick="fillDemo('ortu_aisyah')">Orang Tua (Mobile)<span>Tampilan WebView Ortu</span></button>
        </div>
      </div>
    </div>
  </div>
  <script>
    function fillDemo(u) {
      document.getElementById('inp_user').value = u;
      document.getElementById('inp_pass').value = '123456';
    }
  </script>
</body>
</html>
