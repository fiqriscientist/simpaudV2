<?php
$page_title = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';

$today = date('Y-m-d');

// ==================================================
// TAMPILAN KHUSUS ORANG TUA (ANDROID WEBVIEW READY)
// ==================================================
if ($role === 'ortu'):
    $stmt = $pdo->prepare("SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON k.id = s.kelas_id WHERE s.ortu_user_id = ? AND s.status = 'aktif'");
    $stmt->execute([$user['id']]);
    $anak_list = $stmt->fetchAll();
?>
<div class="theme-banner">
  <div>
    <h2>Halo, <?= h($user['nama_lengkap']) ?> 👋</h2>
    <p><?= h($cfg['nama_sekolah']) ?> &bull; <?= h(tanggal_indo($today, true)) ?></p>
  </div>
  <div class="banner-meta">
    <strong>TA <?= h($ta_aktif['nama']) ?></strong>
    <span>Semester <?= h($ta_aktif['semester']) ?></span>
  </div>
</div>

<?php if (!$anak_list): ?>
  <div class="alert alert-warning">Belum ada data ananda yang terhubung ke akun Anda. Silakan hubungi Operator Sekolah (<?= h($cfg['no_wa']) ?>).</div>
<?php else: ?>
  <?php foreach ($anak_list as $anak):
    $ps = $pdo->prepare("SELECT status, keterangan FROM presensi_siswa WHERE siswa_id = ? AND tanggal = ? LIMIT 1");
    $ps->execute([$anak['id'], $today]);
    $abs_today = $ps->fetch();

    $saldo = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN jenis='setor' THEN nominal ELSE -nominal END),0) FROM tabungan_siswa WHERE siswa_id = ?");
    $saldo->execute([$anak['id']]);
    $saldo_anak = (float)$saldo->fetchColumn();

    $rekap_bln = $pdo->prepare("SELECT status, COUNT(*) cnt FROM presensi_siswa WHERE siswa_id = ? AND DATE_FORMAT(tanggal,'%Y-%m') = ? GROUP BY status");
    $rekap_bln->execute([$anak['id'], date('Y-m')]);
    $rk = ['H'=>0,'I'=>0,'S'=>0,'A'=>0,'T'=>0,'P'=>0];
    foreach ($rekap_bln->fetchAll() as $r) $rk[$r['status']] = (int)$r['cnt'];

    $status_map = ['H'=>['Hadir','badge-green'],'I'=>['Izin','badge-yellow'],'S'=>['Sakit','badge-blue'],'A'=>['Alpha','badge-red'],'T'=>['Terlambat','badge-purple'],'P'=>['Pulang Awal','badge-gray']];
    $st_info = $abs_today ? ($status_map[$abs_today['status']] ?? ['Belum Input','badge-gray']) : ['Belum Diinput','badge-gray'];
  ?>
  <div class="card" style="border-left:5px solid var(--primary);">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
      <div>
        <div style="font-size:12px;font-weight:800;color:var(--muted);">ANANDA &bull; <?= h($anak['nama_kelas'] ?? '-') ?></div>
        <h3 style="margin:2px 0;font-size:20px;font-weight:900;"><?= h($anak['nama_siswa']) ?></h3>
        <div style="font-size:12.5px;color:var(--muted);">NIS: <?= h($anak['nis']) ?></div>
      </div>
      <span class="badge <?= $st_info[1] ?>" style="font-size:14px;padding:7px 14px;">
        Hari ini: <?= $st_info[0] ?>
      </span>
    </div>

    <div class="grid grid-3" style="margin-top:16px;">
      <div class="stat-card" style="background:#FFFBEB;">
        <div class="stat-icon" style="background:#F59E0B;"><i class="fa-solid fa-piggy-bank"></i></div>
        <div>
          <div class="stat-val" style="font-size:19px;"><?= format_rp($saldo_anak, (int)$cfg['prefix_rp']) ?></div>
          <div class="stat-lbl">Saldo Tabungan Ananda</div>
        </div>
      </div>
      <div class="stat-card" style="background:#ECFDF5;">
        <div class="stat-icon" style="background:#10B981;"><i class="fa-solid fa-calendar-check"></i></div>
        <div>
          <div class="stat-val" style="font-size:19px;"><?= $rk['H'] ?> Hadir</div>
          <div class="stat-lbl">Bulan ini (S:<?= $rk['S'] ?> | I:<?= $rk['I'] ?> | A:<?= $rk['A'] ?>)</div>
        </div>
      </div>
      <div class="stat-card" style="background:#EFF6FF;">
        <div class="stat-icon" style="background:#3B82F6;"><i class="fa-solid fa-star"></i></div>
        <div>
          <div class="stat-val" style="font-size:16px;"><a href="rapor_nilai.php?siswa_id=<?= $anak['id'] ?>">Buka Rapor &rarr;</a></div>
          <div class="stat-lbl">Perkembangan &amp; Ekskul</div>
        </div>
      </div>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px;">
      <a href="rapor_nilai.php?siswa_id=<?= $anak['id'] ?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-award"></i> Lihat Rapor Simpel</a>
      <a href="tabungan.php" class="btn btn-warning btn-sm"><i class="fa-solid fa-wallet"></i> Riwayat Tabungan</a>
      <a href="lms_karya.php" class="btn btn-info btn-sm"><i class="fa-solid fa-images"></i> Upload &amp; Galeri Karya</a>
      <?php if ($cfg['ortu_hubungi_gtk']): ?>
        <a href="https://wa.me/<?= preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $cfg['no_wa'])) ?>" target="_blank" class="btn btn-success btn-sm"><i class="fa-brands fa-whatsapp"></i> Hubungi Sekolah</a>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php
// Kalender kegiatan terdekat
$upcoming = $pdo->prepare("SELECT * FROM kaldik WHERE tanggal_selesai >= ? ORDER BY tanggal_mulai ASC LIMIT 5");
$upcoming->execute([$today]);
$events = $upcoming->fetchAll();
?>
<div class="card">
  <h3 class="card-title"><span><i class="fa-solid fa-calendar-star"></i> Agenda &amp; Kalender PAUD Terdekat</span></h3>
  <?php if (!$events): ?>
    <p style="color:var(--muted);">Belum ada agenda terdekat.</p>
  <?php else: foreach ($events as $ev): ?>
    <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #F1F5F9;">
      <span style="width:12px;height:12px;border-radius:50%;background:<?= h($ev['warna']) ?>;flex-shrink:0;"></span>
      <div style="flex:1;">
        <div style="font-weight:800;"><?= h($ev['judul']) ?></div>
        <div style="font-size:12px;color:var(--muted);"><?= tanggal_indo($ev['tanggal_mulai']) ?><?= $ev['tanggal_selesai'] !== $ev['tanggal_mulai'] ? ' s/d ' . tanggal_indo($ev['tanggal_selesai']) : '' ?></div>
      </div>
      <span class="badge <?= $ev['kategori']==='libur'?'badge-red':($ev['kategori']==='masuk'?'badge-green':'badge-yellow') ?>"><?= ucfirst($ev['kategori']) ?></span>
    </div>
  <?php endforeach; endif; ?>
</div>

<?php
// ==================================================
// TAMPILAN ADMIN / KEPSEK / BENDAHARA / WALI / GURU
// ==================================================
else:
    $total_siswa = (int)$pdo->query("SELECT COUNT(*) FROM siswa WHERE status = 'aktif'")->fetchColumn();
    $total_gtk = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role != 'ortu' AND is_aktif = 1")->fetchColumn();
    $total_kelas = (int)$pdo->query("SELECT COUNT(*) FROM kelas")->fetchColumn();
    $total_tabungan = (float)$pdo->query("SELECT COALESCE(SUM(CASE WHEN jenis='setor' THEN nominal ELSE -nominal END),0) FROM tabungan_siswa")->fetchColumn();

    // Presensi siswa hari ini
    $ps_rows = $pdo->prepare("SELECT status, COUNT(*) cnt FROM presensi_siswa WHERE tanggal = ? GROUP BY status");
    $ps_rows->execute([$today]);
    $ps = ['H'=>0,'I'=>0,'S'=>0,'A'=>0,'T'=>0,'P'=>0];
    foreach ($ps_rows->fetchAll() as $r) $ps[$r['status']] = (int)$r['cnt'];
    $ps_total_in = array_sum($ps);
    $ps_pct_hadir = $total_siswa > 0 ? round(($ps['H'] + $ps['T']) / $total_siswa * 100, 1) : 0;

    // Presensi GTK hari ini
    $pg_rows = $pdo->prepare("SELECT status, COUNT(*) cnt FROM presensi_gtk WHERE tanggal = ? GROUP BY status");
    $pg_rows->execute([$today]);
    $pg = ['Hadir'=>0,'Terlambat'=>0,'Izin'=>0,'Sakit'=>0,'Alpha'=>0];
    foreach ($pg_rows->fetchAll() as $r) $pg[$r['status']] = (int)$r['cnt'];

    $karya_cnt = (int)$pdo->query("SELECT COUNT(*) FROM lms_karya")->fetchColumn();
?>
<div class="theme-banner">
  <div>
    <h2><?= h($cfg['nama_sekolah']) ?></h2>
    <p><i class="fa-solid fa-location-dot"></i> <?= h($cfg['alamat']) ?></p>
  </div>
  <div class="banner-meta">
    <strong><?= h(tanggal_indo($today, true)) ?></strong>
    <span><?= h($ta_aktif['nama']) ?> &bull; Semester <?= h($ta_aktif['semester']) ?></span>
  </div>
</div>

<!-- STAT CARDS -->
<div class="grid grid-4" style="margin-bottom:20px;">
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#FF6B6B,#EE5253);"><i class="fa-solid fa-children"></i></div>
    <div>
      <div class="stat-val"><?= $total_siswa ?></div>
      <div class="stat-lbl"><?= h($cfg['alias_siswa']) ?> Aktif</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#0EA5E9,#2563EB);"><i class="fa-solid fa-chalkboard-user"></i></div>
    <div>
      <div class="stat-val"><?= $total_gtk ?></div>
      <div class="stat-lbl"><?= h($cfg['alias_gtk']) ?> Aktif</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#10B981,#059669);"><i class="fa-solid fa-shapes"></i></div>
    <div>
      <div class="stat-val"><?= $total_kelas ?></div>
      <div class="stat-lbl">Rombel / Kelas PAUD</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#F59E0B,#D97706);"><i class="fa-solid fa-piggy-bank"></i></div>
    <div>
      <div class="stat-val" style="font-size:18px;"><?= in_array($role, ['admin','kepsek','bendahara']) ? format_rp($total_tabungan, (int)$cfg['prefix_rp']) : $karya_cnt . ' Karya' ?></div>
      <div class="stat-lbl"><?= in_array($role, ['admin','kepsek','bendahara']) ? 'Total Kas Tabungan' : 'Galeri Karya Siswa' ?></div>
    </div>
  </div>
</div>

<!-- MENU CEPAT ALA PIESA -->
<div class="grid grid-2">
  <div class="card">
    <h3 class="card-title">
      <span><i class="fa-solid fa-bolt" style="color:var(--primary);"></i> Akses Cepat Layanan PAUD</span>
      <span class="badge badge-blue">Web &amp; Mobile Ready</span>
    </h3>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:10px;">
      <a href="presensi_siswa.php" class="btn btn-outline" style="flex-direction:column;padding:14px 8px;"><i class="fa-solid fa-clipboard-user" style="font-size:20px;color:#10B981;"></i><span>Presensi Siswa</span></a>
      <a href="qr_gtk.php" class="btn btn-outline" style="flex-direction:column;padding:14px 8px;"><i class="fa-solid fa-qrcode" style="font-size:20px;color:#E11D48;"></i><span>Presensi QR GTK</span></a>
      <a href="izin_gtk.php" class="btn btn-outline" style="flex-direction:column;padding:14px 8px;"><i class="fa-solid fa-envelope-open-text" style="font-size:20px;color:#F59E0B;"></i><span>Izin / Sakit GTK</span></a>
      <a href="lms_karya.php" class="btn btn-outline" style="flex-direction:column;padding:14px 8px;"><i class="fa-solid fa-palette" style="font-size:20px;color:#8B5CF6;"></i><span>Papan Karya</span></a>
      <a href="rapor_nilai.php" class="btn btn-outline" style="flex-direction:column;padding:14px 8px;"><i class="fa-solid fa-award" style="font-size:20px;color:#0EA5E9;"></i><span>Rapor Simpel</span></a>
      <a href="kaldik.php" class="btn btn-outline" style="flex-direction:column;padding:14px 8px;"><i class="fa-solid fa-calendar-days" style="font-size:20px;color:#EC4899;"></i><span>Kaldik 2050</span></a>
      <?php if (in_array($role, ['admin','kepsek','bendahara'])): ?>
      <a href="penggajian.php" class="btn btn-outline" style="flex-direction:column;padding:14px 8px;"><i class="fa-solid fa-money-check-dollar" style="font-size:20px;color:#059669;"></i><span>Konversi Gaji</span></a>
      <a href="tabungan.php" class="btn btn-outline" style="flex-direction:column;padding:14px 8px;"><i class="fa-solid fa-piggy-bank" style="font-size:20px;color:#D97706;"></i><span>Tabungan Siswa</span></a>
      <?php endif; ?>
      <?php if (in_array($role, ['admin','kepsek'])): ?>
      <a href="../signage.php?kode=<?= urlencode($cfg['kode_signage']) ?>" target="_blank" class="btn btn-outline" style="flex-direction:column;padding:14px 8px;"><i class="fa-solid fa-tv" style="font-size:20px;color:#2563EB;"></i><span>Buka TV Signage</span></a>
      <?php endif; ?>
    </div>
  </div>

  <!-- PRESENSI & ABSENSI HARI INI (PIESA STYLE) -->
  <div class="card">
    <h3 class="card-title">
      <span><i class="fa-solid fa-chart-pie" style="color:var(--primary);"></i> Presensi &amp; Absensi Hari Ini</span>
      <span class="badge badge-green"><?= $ps_pct_hadir ?>% Siswa Hadir</span>
    </h3>
    <div style="display:flex;align-items:center;gap:22px;flex-wrap:wrap;">
      <div style="width:116px;height:116px;border-radius:50%;background:conic-gradient(#10B981 0 <?= $ps_pct_hadir ?>%, #E2E8F0 <?= $ps_pct_hadir ?>% 100%);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
        <div style="width:84px;height:84px;border-radius:50%;background:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;">
          <strong style="font-size:18px;color:#0F172A;"><?= $ps_pct_hadir ?>%</strong>
          <span style="font-size:10px;color:#64748B;">Kehadiran</span>
        </div>
      </div>
      <div style="flex:1;display:grid;grid-template-columns:repeat(2,1fr);gap:8px;min-width:210px;">
        <div><span class="badge badge-green">● Hadir</span> <strong><?= $ps['H'] ?></strong></div>
        <div><span class="badge badge-red">● Alpha</span> <strong><?= $ps['A'] ?></strong></div>
        <div><span class="badge badge-yellow">● Izin</span> <strong><?= $ps['I'] ?></strong></div>
        <div><span class="badge badge-purple">● Terlambat</span> <strong><?= $ps['T'] ?></strong></div>
        <div><span class="badge badge-blue">● Sakit</span> <strong><?= $ps['S'] ?></strong></div>
        <div><span class="badge badge-gray">● Pulang Awal</span> <strong><?= $ps['P'] ?></strong></div>
      </div>
    </div>
    <hr style="border:none;border-top:1px solid #F1F5F9;margin:16px 0;">
    <div style="font-size:13px;font-weight:800;margin-bottom:6px;color:#475569;">Presensi GTK / Guru Hari Ini:</div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <span class="badge badge-green">Hadir: <?= $pg['Hadir'] ?></span>
      <span class="badge badge-purple">Terlambat: <?= $pg['Terlambat'] ?></span>
      <span class="badge badge-yellow">Izin: <?= $pg['Izin'] ?></span>
      <span class="badge badge-blue">Sakit: <?= $pg['Sakit'] ?></span>
      <span class="badge badge-red">Alpha: <?= $pg['Alpha'] ?></span>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
