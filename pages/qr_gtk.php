<?php
$page_title = 'Presensi QR & Lokasi GTK';
require_once __DIR__ . '/../includes/header.php';
require_roles(['admin', 'kepsek', 'bendahara', 'walikelas', 'guru']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && has_role(['admin', 'kepsek'])) {
    $tipe = ($_POST['tipe'] ?? '') === 'pulang' ? 'pulang' : 'datang';
    $rand = strtoupper(bin2hex(random_bytes(4)));
    $token = 'PAUD-' . strtoupper($tipe) . '-' . date('Ymd') . '-' . $rand;
    $pdo->prepare("INSERT INTO qr_tokens (tipe, token, generated_by, generated_at) VALUES (?,?,?,NOW())
        ON DUPLICATE KEY UPDATE token=VALUES(token), generated_by=VALUES(generated_by), generated_at=NOW()")
        ->execute([$tipe, $token, $user['nama_lengkap']]);
    flash_set('success', 'Kode QR Presensi ' . strtoupper($tipe) . ' baru berhasil digenerate!');
    header('Location: qr_gtk.php');
    exit;
}

$qrs = [];
foreach ($pdo->query("SELECT * FROM qr_tokens")->fetchAll() as $q) $qrs[$q['tipe']] = $q;

$today = date('Y-m-d');
$stMe = $pdo->prepare("SELECT * FROM presensi_gtk WHERE user_id = ? AND tanggal = ? LIMIT 1");
$stMe->execute([$user['id'], $today]);
$my_today = $stMe->fetch();

$is_localhost = in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1'], true) || str_starts_with($_SERVER['HTTP_HOST'] ?? '', 'localhost:');
?>
<div class="theme-banner">
  <div>
    <h2><i class="fa-solid fa-qrcode"></i> Presensi QR GTK &amp; Validasi GPS Akurat</h2>
    <p>Titik Sekolah: <?= h($cfg['latitude']) ?>, <?= h($cfg['longitude']) ?> &bull; Radius Maksimal: <strong><?= (int)$cfg['radius_meter'] ?> meter</strong></p>
  </div>
  <div>
    <span class="badge" style="background:rgba(255,255,255,0.2);color:#fff;font-size:13px;">
      <?= $is_localhost ? 'Mode Localhost / XAMPP Demo' : 'Mode Hosting Produksi (HTTPS)' ?>
    </span>
  </div>
</div>

<!-- STATUS PRESENSI SAYA HARI INI -->
<div class="card">
  <h3 class="card-title">
    <span><i class="fa-solid fa-camera"></i> Scan QR Presensi Anda Hari Ini (<?= h(tanggal_indo($today, true)) ?>)</span>
    <div>
      <?php if ($my_today): ?>
        <span class="badge badge-green">Datang: <?= $my_today['jam_datang'] ? substr($my_today['jam_datang'],0,5) : '-' ?></span>
        <span class="badge badge-blue">Pulang: <?= $my_today['jam_pulang'] ? substr($my_today['jam_pulang'],0,5) : '-' ?></span>
        <span class="badge badge-purple"><?= h($my_today['status']) ?></span>
      <?php else: ?>
        <span class="badge badge-gray">Belum Presensi Hari Ini</span>
      <?php endif; ?>
    </div>
  </h3>

  <div class="grid grid-2">
    <div>
      <div id="gpsStatus" class="alert alert-info" style="margin-bottom:12px;">
        <i class="fa-solid fa-location-dot"></i> <span id="gpsText">Mendeteksi lokasi GPS Anda...</span>
      </div>
      <div id="qr-reader" style="width:100%;max-width:420px;border-radius:14px;overflow:hidden;border:2px dashed #CBD5E1;min-height:220px;display:flex;align-items:center;justify-content:center;background:#F8FAFC;">
        <span style="color:#64748B;font-size:13px;padding:16px;text-align:center;">Klik "Aktifkan Kamera Scanner" untuk memindai QR Datang / Pulang di sekolah atau Smart TV Signage.</span>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;">
        <button type="button" class="btn btn-primary" onclick="startScanner()"><i class="fa-solid fa-camera"></i> Aktifkan Kamera Scanner</button>
        <button type="button" class="btn btn-outline" onclick="detectGps()"><i class="fa-solid fa-rotate"></i> Refresh GPS</button>
      </div>
    </div>

    <div>
      <div id="scanResultBox" style="display:none;" class="alert"></div>
      <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:14px;padding:16px;">
        <h4 style="margin:0 0 8px;">Input Token Manual / Simulasi Demo XAMPP</h4>
        <p style="font-size:12.5px;color:var(--muted);margin-top:0;">
          Saat online di hosting HTTPS, kamera &amp; GPS HP bekerja otomatis. Saat uji coba di XAMPP lokal (komputer tanpa GPS/kamera), gunakan tombol simulasi di bawah ini:
        </p>
        <div class="form-group">
          <label>Kode Token QR</label>
          <input type="text" id="manualToken" placeholder="Scan QR atau masukkan kode token...">
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <button type="button" class="btn btn-success btn-sm" onclick="kirimPresensi(document.getElementById('manualToken').value, false)">
            <i class="fa-solid fa-paper-plane"></i> Kirim dengan GPS Asli
          </button>
          <?php if ($is_localhost): ?>
          <button type="button" class="btn btn-warning btn-sm" onclick="kirimPresensi('<?= h($qrs['datang']['token'] ?? '') ?>', true)">
            <i class="fa-solid fa-flask"></i> Simulasi Datang (XAMPP)
          </button>
          <button type="button" class="btn btn-info btn-sm" onclick="kirimPresensi('<?= h($qrs['pulang']['token'] ?? '') ?>', true)">
            <i class="fa-solid fa-flask"></i> Simulasi Pulang (XAMPP)
          </button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if (has_role(['admin', 'kepsek'])): ?>
<!-- KARTU QR DATANG & PULANG (PIESA STYLE) -->
<div class="grid grid-2">
  <?php foreach (['datang' => 'QR Datang', 'pulang' => 'QR Pulang'] as $tp => $lbl):
    $row = $qrs[$tp] ?? ['token' => 'BELUM-DIGENERATE', 'generated_by' => '-', 'generated_at' => '-'];
  ?>
  <div class="card" style="text-align:center;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;flex-wrap:wrap;gap:8px;">
      <form method="POST">
        <input type="hidden" name="tipe" value="<?= $tp ?>">
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-arrows-rotate"></i> Generate <?= $lbl ?></button>
      </form>
      <div style="text-align:right;font-size:12px;color:var(--muted);">
        <div>Generate: <strong><?= h($row['generated_at']) ?></strong></div>
        <div>Oleh: <?= h($row['generated_by']) ?></div>
      </div>
    </div>
    <div id="qrcode_<?= $tp ?>" style="display:inline-block;padding:14px;background:#fff;border:2px solid #E2E8F0;border-radius:16px;"></div>
    <div style="margin-top:10px;">
      <code style="background:#F1F5F9;padding:5px 12px;border-radius:8px;font-weight:800;"><?= h($row['token']) ?></code>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
let currentLat = null, currentLng = null;
const schoolLat = <?= (float)$cfg['latitude'] ?>;
const schoolLng = <?= (float)$cfg['longitude'] ?>;
const maxRadius = <?= (int)$cfg['radius_meter'] ?>;

function calcDist(lat1, lon1, lat2, lon2) {
  const R = 6371000;
  const dLat = (lat2-lat1)*Math.PI/180, dLon = (lon2-lon1)*Math.PI/180;
  const a = Math.sin(dLat/2)**2 + Math.cos(lat1*Math.PI/180)*Math.cos(lat2*Math.PI/180)*Math.sin(dLon/2)**2;
  return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a)));
}

function detectGps() {
  const box = document.getElementById('gpsStatus');
  const txt = document.getElementById('gpsText');
  if (!navigator.geolocation) {
    box.className = 'alert alert-warning';
    txt.textContent = 'Browser tidak mendukung GPS.';
    return;
  }
  txt.textContent = 'Mengambil titik koordinat GPS akurat...';
  navigator.geolocation.getCurrentPosition(pos => {
    currentLat = pos.coords.latitude;
    currentLng = pos.coords.longitude;
    const d = calcDist(schoolLat, schoolLng, currentLat, currentLng);
    if (d <= maxRadius) {
      box.className = 'alert alert-success';
      txt.innerHTML = `GPS Terkunci! Jarak Anda <strong>${d} meter</strong> dari sekolah (Dalam jangkauan &le; ${maxRadius}m).`;
    } else {
      box.className = 'alert alert-danger';
      txt.innerHTML = `GPS Terkunci, namun jarak Anda <strong>${d} meter</strong> (Di luar radius maksimal ${maxRadius}m).`;
    }
  }, err => {
    box.className = 'alert alert-warning';
    txt.textContent = 'GPS belum aktif / ditolak (' + err.message + '). Di hosting HTTPS, pastikan izin lokasi browser diaktifkan.';
  }, { enableHighAccuracy: true, timeout: 10000 });
}

let scanner = null;
function startScanner() {
  if (typeof Html5Qrcode === 'undefined') {
    alert('Library kamera sedang dimuat atau koneksi internet offline.');
    return;
  }
  const el = document.getElementById('qr-reader');
  el.innerHTML = '';
  scanner = new Html5Qrcode('qr-reader');
  scanner.start(
    { facingMode: 'environment' },
    { fps: 10, qrbox: { width: 220, height: 220 } },
    decodedText => {
      scanner.stop().catch(()=>{});
      document.getElementById('manualToken').value = decodedText;
      kirimPresensi(decodedText, false);
    }
  ).catch(err => {
    el.innerHTML = '<div style="padding:16px;color:#b91c1c;font-weight:700;">Kamera tidak dapat dibuka (' + err + '). Pastikan membuka melalui HTTPS saat hosting atau izinkan akses kamera.</div>';
  });
}

function kirimPresensi(token, demoMode) {
  const resBox = document.getElementById('scanResultBox');
  resBox.style.display = 'flex';
  resBox.className = 'alert alert-info';
  resBox.textContent = 'Memproses presensi QR...';

  fetch('../api/qr_scan_process.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ token: token, lat: currentLat, lng: currentLng, demo_mode: demoMode })
  })
  .then(r => r.json())
  .then(data => {
    resBox.className = 'alert ' + (data.ok ? 'alert-success' : 'alert-danger');
    resBox.textContent = data.msg;
    if (data.ok) setTimeout(() => location.reload(), 1400);
  })
  .catch(() => {
    resBox.className = 'alert alert-danger';
    resBox.textContent = 'Terjadi kesalahan jaringan saat mengirim presensi.';
  });
}

document.addEventListener('DOMContentLoaded', () => {
  detectGps();
  <?php if (has_role(['admin', 'kepsek'])): ?>
  if (typeof QRCode !== 'undefined') {
    new QRCode(document.getElementById('qrcode_datang'), { text: <?= json_encode($qrs['datang']['token'] ?? 'NONE') ?>, width: 210, height: 210 });
    new QRCode(document.getElementById('qrcode_pulang'), { text: <?= json_encode($qrs['pulang']['token'] ?? 'NONE') ?>, width: 210, height: 210 });
  }
  <?php endif; ?>
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
