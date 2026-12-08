<?php
require_once __DIR__ . '/config/auth.php';
$cfg = get_pengaturan($pdo);
$ta_aktif = get_tahun_aktif($pdo);

$kode = $_GET['kode'] ?? '';
if ($kode !== $cfg['kode_signage']) {
    die('<div style="font-family:sans-serif;text-align:center;margin-top:80px;"><h2>Kode Signage Tidak Valid</h2><p>Silakan cek URL Signage terbaru di Dashboard Admin.</p></div>');
}
// Update last open
$pdo->exec("UPDATE pengaturan SET signage_last_open = NOW() WHERE id = 1");
$zoom = max(50, min(150, (int)$cfg['signage_zoom']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Digital Signage | <?= h($cfg['nama_sekolah']) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <style>
    :root { --primary: <?= h($cfg['warna_primer']) ?>; --secondary: <?= h($cfg['warna_sekunder']) ?>; }
    * { box-sizing: border-box; font-family: 'Nunito', sans-serif; }
    html, body { margin: 0; padding: 0; background: #0F172A; color: #F8FAFC; height: 100%; overflow: hidden; }
    .tv-canvas {
      width: 100vw; height: 100vh; display: flex; flex-direction: column;
      zoom: <?= $zoom ?>%;
    }
    .tv-header {
      background: linear-gradient(120deg, var(--primary), var(--secondary));
      padding: 12px 24px; display: flex; align-items: center; justify-content: space-between;
      box-shadow: 0 6px 20px rgba(0,0,0,0.35);
    }
    .tv-brand { display: flex; align-items: center; gap: 14px; }
    .tv-brand img { width: 54px; height: 54px; background: #fff; border-radius: 14px; padding: 4px; object-fit: contain; }
    .tv-brand h1 { margin: 0; font-size: 22px; font-weight: 900; }
    .tv-brand p { margin: 0; font-size: 13px; opacity: 0.9; }
    .tv-clock { text-align: right; }
    .tv-clock .time { font-size: 32px; font-weight: 900; line-height: 1; }
    .tv-clock .date { font-size: 13px; opacity: 0.9; }

    .tv-body {
      flex: 1; display: grid; grid-template-columns: 1.55fr 1fr; gap: 16px;
      padding: 16px 20px; min-height: 0;
    }
    .tv-col { display: flex; flex-direction: column; gap: 14px; min-height: 0; }
    .tv-card {
      background: #1E293B; border: 1px solid #334155; border-radius: 18px; padding: 14px 16px;
      display: flex; flex-direction: column; min-height: 0;
    }
    .tv-card h3 { margin: 0 0 10px; font-size: 15px; font-weight: 900; color: #FDE047; display: flex; align-items: center; gap: 8px; }
    .yt-wrap { flex: 1; border-radius: 12px; overflow: hidden; background: #000; min-height: 260px; }
    .yt-wrap iframe { width: 100%; height: 100%; border: none; }

    .stat-pills { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
    .sp { background: #0F172A; border-radius: 12px; padding: 10px; text-align: center; }
    .sp strong { display: block; font-size: 22px; }
    .sp span { font-size: 11px; color: #94A3B8; font-weight: 800; }

    .qr-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .qr-box { background: #fff; color: #0F172A; border-radius: 14px; padding: 10px; text-align: center; }
    .qr-box h4 { margin: 0 0 6px; font-size: 13px; font-weight: 900; color: var(--primary); }
    .qr-holder { display: inline-block; }

    .list-scroll { overflow-y: auto; font-size: 13px; }
    .list-row { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #334155; }
    .tv-ticker {
      background: #020617; border-top: 2px solid var(--primary); padding: 8px 0;
      font-size: 15px; font-weight: 800; color: #FDE047; white-space: nowrap; overflow: hidden;
    }
    .ticker-move { display: inline-block; padding-left: 100%; animation: ticker 26s linear infinite; }
    @keyframes ticker { 0% { transform: translateX(0); } 100% { transform: translateX(-100%); } }
  </style>
</head>
<body>
<div class="tv-canvas">
  <div class="tv-header">
    <div class="tv-brand">
      <img src="<?= h($cfg['logo']) ?>" alt="Logo">
      <div>
        <h1><?= h($cfg['nama_sekolah']) ?></h1>
        <p><?= h($cfg['alamat']) ?> &bull; TA <?= h($ta_aktif['nama']) ?> (<?= h($ta_aktif['semester']) ?>)</p>
      </div>
    </div>
    <div class="tv-clock">
      <div class="time" id="tvTime">--:--:--</div>
      <div class="date" id="tvDate"><?= h(tanggal_indo(date('Y-m-d'), true)) ?></div>
    </div>
  </div>

  <div class="tv-body">
    <!-- KIRI: VIDEO YOUTUBE + PRESENSI SISWA LIVE -->
    <div class="tv-col">
      <div class="tv-card" style="flex:1.6;">
        <h3><i class="fa-brands fa-youtube" style="color:#EF4444;"></i> Video Informasi &amp; Edukasi Sekolah</h3>
        <div class="yt-wrap">
          <iframe src="https://www.youtube.com/embed/<?= urlencode($cfg['youtube_video_id']) ?>?autoplay=1&mute=1&loop=1&playlist=<?= urlencode($cfg['youtube_video_id']) ?>" allow="autoplay; encrypted-media" allowfullscreen></iframe>
        </div>
      </div>

      <div class="tv-card" style="flex:0.8;">
        <h3><i class="fa-solid fa-children"></i> Ringkasan Presensi Siswa Hari Ini</h3>
        <div class="stat-pills">
          <div class="sp"><strong id="stH" style="color:#4ADE80;">0</strong><span>HADIR</span></div>
          <div class="sp"><strong id="stS" style="color:#60A5FA;">0</strong><span>SAKIT</span></div>
          <div class="sp"><strong id="stI" style="color:#FBBF24;">0</strong><span>IZIN</span></div>
          <div class="sp"><strong id="stA" style="color:#F87171;">0</strong><span>ALPHA</span></div>
        </div>
        <div class="list-scroll" id="absenList" style="margin-top:8px;"></div>
      </div>
    </div>

    <!-- KANAN: QR PRESENSI GTK + LIST KEHADIRAN GTK -->
    <div class="tv-col">
      <div class="tv-card">
        <h3><i class="fa-solid fa-qrcode"></i> Scan QR Presensi GTK (Datang &amp; Pulang)</h3>
        <div class="qr-grid">
          <div class="qr-box">
            <h4>QR DATANG</h4>
            <div id="tvQrDatang" class="qr-holder"></div>
          </div>
          <div class="qr-box">
            <h4>QR PULANG</h4>
            <div id="tvQrPulang" class="qr-holder"></div>
          </div>
        </div>
      </div>

      <div class="tv-card" style="flex:1;">
        <h3><i class="fa-solid fa-chalkboard-user"></i> Kehadiran Bunda Guru / GTK Hari Ini</h3>
        <div class="list-scroll" id="gtkList">Memuat data...</div>
      </div>
    </div>
  </div>

  <div class="tv-ticker">
    <div class="ticker-move" id="tvTicker"><?= h($cfg['signage_running_text']) ?></div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
const signageKode = <?= json_encode($cfg['kode_signage']) ?>;
let lastQrD = '', lastQrP = '';

function updateClock() {
  const now = new Date();
  document.getElementById('tvTime').textContent = now.toLocaleTimeString('id-ID', { hour12: false });
}
setInterval(updateClock, 1000);
updateClock();

function refreshSignage() {
  fetch('api/signage_data.php?kode=' + encodeURIComponent(signageKode))
    .then(r => r.json())
    .then(d => {
      if (!d.ok) return;
      document.getElementById('stH').textContent = (d.presensi_siswa.H || 0) + (d.presensi_siswa.T || 0);
      document.getElementById('stS').textContent = d.presensi_siswa.S || 0;
      document.getElementById('stI').textContent = d.presensi_siswa.I || 0;
      document.getElementById('stA').textContent = d.presensi_siswa.A || 0;

      const al = document.getElementById('absenList');
      if (d.tidak_hadir.length === 0) {
        al.innerHTML = '<div style="color:#4ADE80;font-weight:700;padding-top:4px;">Semua siswa yang terdata hadir ceria hari ini!</div>';
      } else {
        al.innerHTML = d.tidak_hadir.map(x => `<div class="list-row"><span>${x.nama_siswa} (${x.nama_kelas || '-'})</span><strong style="color:#FBBF24;">${x.status} - ${x.keterangan || ''}</strong></div>`).join('');
      }

      const gl = document.getElementById('gtkList');
      if (d.gtk_hadir.length === 0) {
        gl.innerHTML = '<div style="color:#94A3B8;">Belum ada GTK yang scan presensi hari ini.</div>';
      } else {
        gl.innerHTML = d.gtk_hadir.map(g => `<div class="list-row"><span><strong>${g.nama_lengkap}</strong></span><span>${(g.jam_datang||'-').slice(0,5)} / ${(g.jam_pulang||'-').slice(0,5)} &bull; <strong style="color:#4ADE80;">${g.status}</strong></span></div>`).join('');
      }

      if (d.qr_datang && d.qr_datang !== lastQrD) {
        lastQrD = d.qr_datang;
        const el = document.getElementById('tvQrDatang');
        el.innerHTML = '';
        new QRCode(el, { text: d.qr_datang, width: 132, height: 132 });
      }
      if (d.qr_pulang && d.qr_pulang !== lastQrP) {
        lastQrP = d.qr_pulang;
        const el = document.getElementById('tvQrPulang');
        el.innerHTML = '';
        new QRCode(el, { text: d.qr_pulang, width: 132, height: 132 });
      }
    }).catch(()=>{});
}
refreshSignage();
setInterval(refreshSignage, 15000);
</script>
</body>
</html>
