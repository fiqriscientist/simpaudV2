<?php
require_once __DIR__ . '/../config/auth.php';
require_login();

$cfg = get_pengaturan($pdo);
$ta_aktif = get_tahun_aktif($pdo);
$user = current_user();
$role = $user['role'];
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = $page_title ?? 'Dashboard';

// Hitung pengajuan izin GTK pending untuk badge notifikasi Admin/Kepsek
$pending_izin_cnt = 0;
if (in_array($role, ['admin', 'kepsek'], true)) {
    $pending_izin_cnt = (int)$pdo->query("SELECT COUNT(*) FROM izin_gtk WHERE status = 'pending'")->fetchColumn();
}
$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($page_title) ?> | <?= h($cfg['nama_sekolah']) ?></title>
  <link rel="manifest" href="../manifest.json">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
    :root {
      --primary: <?= h($cfg['warna_primer']) ?>;
      --secondary: <?= h($cfg['warna_sekunder']) ?>;
    }
  </style>
</head>
<body class="role-<?= h($role) ?>">
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<div class="app-layout">
  <!-- SIDEBAR (Non-Ortu) -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-top">
      <div class="sidebar-brand">
        <i class="fa-solid fa-shapes"></i>
        <span><?= strtoupper($role === 'admin' ? 'ADMIN PAUD' : ($role === 'kepsek' ? 'KEPSEK' : ($role === 'bendahara' ? 'BENDAHARA' : 'GURU PAUD'))) ?></span>
      </div>
      <button class="btn-menu-toggle" style="display:none" onclick="toggleSidebar()"><i class="fa-solid fa-xmark"></i></button>
    </div>

    <nav class="sidebar-nav">
      <a class="nav-link <?= $current_page === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
        <i class="fa-solid fa-house"></i> <span>Dashboard</span>
      </a>

      <?php if (in_array($role, ['admin', 'kepsek'], true)): ?>
      <a class="nav-link <?= $current_page === 'profil_sekolah.php' ? 'active' : '' ?>" href="profil_sekolah.php">
        <i class="fa-solid fa-school"></i> <span>Profil Sekolah</span>
      </a>
      <?php endif; ?>

      <?php if ($role === 'admin'): ?>
      <div class="nav-section">Pengaturan &amp; Master</div>
      <a class="nav-link <?= $current_page === 'setting_dasar.php' ? 'active' : '' ?>" href="setting_dasar.php">
        <i class="fa-solid fa-palette"></i> <span>Setting Dasar &amp; Tema</span>
      </a>
      <a class="nav-link <?= $current_page === 'kelas_tahun.php' ? 'active' : '' ?>" href="kelas_tahun.php">
        <i class="fa-solid fa-calendar-days"></i> <span>Tahun Ajaran &amp; Kelas</span>
      </a>
      <a class="nav-link <?= $current_page === 'users_gtk.php' ? 'active' : '' ?>" href="users_gtk.php">
        <i class="fa-solid fa-chalkboard-user"></i> <span>Data GTK &amp; Jadwal Kerja</span>
      </a>
      <?php endif; ?>

      <?php if (in_array($role, ['admin', 'kepsek', 'walikelas', 'guru'], true)): ?>
      <div class="nav-section">Kesiswaan &amp; Akademik</div>
      <a class="nav-link <?= $current_page === 'siswa.php' ? 'active' : '' ?>" href="siswa.php">
        <i class="fa-solid fa-children"></i> <span>Data Siswa &amp; Import Excel</span>
      </a>
      <a class="nav-link <?= in_array($current_page, ['presensi_siswa.php','cetak_presensi_siswa.php']) ? 'active' : '' ?>" href="presensi_siswa.php">
        <i class="fa-solid fa-clipboard-user"></i> <span>Presensi Siswa</span>
      </a>
      <a class="nav-link <?= $current_page === 'ekskul.php' ? 'active' : '' ?>" href="ekskul.php">
        <i class="fa-solid fa-music"></i> <span>Ekstrakurikuler &amp; Nilai</span>
      </a>
      <a class="nav-link <?= $current_page === 'rapor_nilai.php' ? 'active' : '' ?>" href="rapor_nilai.php">
        <i class="fa-solid fa-award"></i> <span>Rapor &amp; Nilai PAUD</span>
      </a>
      <a class="nav-link <?= $current_page === 'lms_karya.php' ? 'active' : '' ?>" href="lms_karya.php">
        <i class="fa-solid fa-images"></i> <span>Papan Karya (LMS Galeri)</span>
      </a>
      <a class="nav-link <?= in_array($current_page, ['kaldik.php','cetak_kaldik.php']) ? 'active' : '' ?>" href="kaldik.php">
        <i class="fa-solid fa-calendar-check"></i> <span>Kaldik (2025–2050)</span>
      </a>
      <?php endif; ?>

      <?php if (in_array($role, ['admin', 'kepsek'], true)): ?>
      <a class="nav-link <?= $current_page === 'kenaikan_mutasi.php' ? 'active' : '' ?>" href="kenaikan_mutasi.php">
        <i class="fa-solid fa-graduation-cap"></i> <span>Kenaikan, Lulus &amp; Mutasi</span>
      </a>
      <?php endif; ?>

      <div class="nav-section">Kepegawaian (GTK)</div>
      <a class="nav-link <?= $current_page === 'qr_gtk.php' ? 'active' : '' ?>" href="qr_gtk.php">
        <i class="fa-solid fa-qrcode"></i> <span>Presensi QR &amp; Lokasi GTK</span>
      </a>
      <a class="nav-link <?= $current_page === 'izin_gtk.php' ? 'active' : '' ?>" href="izin_gtk.php">
        <i class="fa-solid fa-envelope-open-text"></i> <span>Izin / Sakit GTK</span>
        <?php if ($pending_izin_cnt > 0): ?><span class="nav-badge"><?= $pending_izin_cnt ?></span><?php endif; ?>
      </a>
      <a class="nav-link <?= $current_page === 'rekap_presensi_gtk.php' ? 'active' : '' ?>" href="rekap_presensi_gtk.php">
        <i class="fa-solid fa-chart-column"></i> <span>Laporan Presensi GTK</span>
      </a>

      <?php if (in_array($role, ['admin', 'kepsek', 'bendahara'], true)): ?>
      <div class="nav-section">Keuangan (Terbatas)</div>
      <a class="nav-link <?= $current_page === 'penggajian.php' ? 'active' : '' ?>" href="penggajian.php">
        <i class="fa-solid fa-money-check-dollar"></i> <span>Rekap &amp; Konversi Gaji</span>
      </a>
      <a class="nav-link <?= $current_page === 'tabungan.php' ? 'active' : '' ?>" href="tabungan.php">
        <i class="fa-solid fa-piggy-bank"></i> <span>Tabungan Siswa</span>
      </a>
      <?php endif; ?>

      <div class="nav-section">Dokumen &amp; Display TV</div>
      <a class="nav-link <?= $current_page === 'dokumen_pdf.php' ? 'active' : '' ?>" href="dokumen_pdf.php">
        <i class="fa-solid fa-file-pdf"></i> <span>Arsip RKT, RKAT &amp; Jurnal</span>
      </a>
      <?php if (in_array($role, ['admin', 'kepsek'], true)): ?>
      <a class="nav-link <?= $current_page === 'signage_setting.php' ? 'active' : '' ?>" href="signage_setting.php">
        <i class="fa-solid fa-tv"></i> <span>Signage Smart TV</span>
      </a>
      <?php endif; ?>

      <div class="nav-section">Bantuan</div>
      <a class="nav-link <?= $current_page === 'petunjuk.php' ? 'active' : '' ?>" href="petunjuk.php">
        <i class="fa-solid fa-circle-question"></i> <span>Petunjuk Penggunaan</span>
      </a>
    </nav>

    <div class="sidebar-footer">
      <img src="../<?= h($cfg['logo']) ?>" alt="Logo">
      <div class="sf-info">
        <div class="sf-school" title="<?= h($cfg['nama_sekolah']) ?>"><?= h($cfg['nama_sekolah']) ?></div>
        <div class="sf-user" title="<?= h($user['nama_lengkap']) ?>"><?= h($user['nama_lengkap']) ?></div>
      </div>
      <a class="btn-logout-icon" href="../logout.php" title="Keluar / Logout" onclick="return confirm('Yakin ingin keluar dari aplikasi?')">
        <i class="fa-solid fa-power-off"></i>
      </a>
    </div>
  </aside>

  <!-- MAIN WRAPPER -->
  <div class="main-wrap">
    <header class="topbar">
      <div class="topbar-left">
        <button class="btn-menu-toggle" onclick="toggleSidebar()" aria-label="Buka Menu"><i class="fa-solid fa-bars"></i></button>
        <?php if ($role === 'ortu'): ?>
          <img src="../<?= h($cfg['logo']) ?>" alt="Logo" style="width:36px;height:36px;object-fit:contain;">
        <?php endif; ?>
        <h1 class="page-heading"><?= h($page_title) ?></h1>
      </div>
      <div class="topbar-right">
        <span class="role-chip"><i class="fa-solid fa-user-shield"></i> <?= h(role_label($role)) ?></span>
        <a href="petunjuk.php" class="btn btn-outline btn-sm" title="Petunjuk Penggunaan"><i class="fa-solid fa-circle-question"></i></a>
        <?php if ($role === 'ortu'): ?>
          <a href="../logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Keluar dari akun Orang Tua?')"><i class="fa-solid fa-right-from-bracket"></i></a>
        <?php endif; ?>
      </div>
    </header>

    <main class="content-body">
      <?php if ($flash): ?>
        <div class="alert alert-<?= h($flash['type']) ?> no-print">
          <i class="fa-solid fa-circle-info"></i>
          <span><?= h($flash['msg']) ?></span>
        </div>
      <?php endif; ?>
