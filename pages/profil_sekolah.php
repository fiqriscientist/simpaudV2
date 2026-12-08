<?php
$page_title = 'Profil Sekolah & Lokasi GPS';
require_once __DIR__ . '/../includes/header.php';
require_roles(['admin', 'kepsek']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $logo_path = $cfg['logo'];
    $bg_path = $cfg['login_bg'];

    if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['png','jpg','jpeg','webp','svg'], true)) {
            $fname = 'logo_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['logo']['tmp_name'], __DIR__ . '/../uploads/logo/' . $fname);
            $logo_path = 'uploads/logo/' . $fname;
        }
    }
    if (!empty($_FILES['login_bg']['name']) && $_FILES['login_bg']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['login_bg']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['png','jpg','jpeg','webp','svg'], true)) {
            $fname = 'login_bg_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['login_bg']['tmp_name'], __DIR__ . '/../uploads/logo/' . $fname);
            $bg_path = 'uploads/logo/' . $fname;
        }
    }

    $stmt = $pdo->prepare("UPDATE pengaturan SET
        nama_sekolah=?, npsn=?, alamat=?, email=?, no_wa=?,
        nama_operator=?, nama_kepsek=?, nip_kepsek=?,
        latitude=?, longitude=?, radius_meter=?, logo=?, login_bg=?
        WHERE id=1");
    $stmt->execute([
        trim($_POST['nama_sekolah']),
        trim($_POST['npsn']),
        trim($_POST['alamat']),
        trim($_POST['email']),
        trim($_POST['no_wa']),
        trim($_POST['nama_operator']),
        trim($_POST['nama_kepsek']),
        trim($_POST['nip_kepsek']),
        (float)$_POST['latitude'],
        (float)$_POST['longitude'],
        max(10, (int)$_POST['radius_meter']),
        $logo_path,
        $bg_path
    ]);
    flash_set('success', 'Profil sekolah, logo, dan koordinat lokasi presensi berhasil diperbarui!');
    header('Location: profil_sekolah.php');
    exit;
}
?>
<div class="theme-banner">
  <div>
    <h2><i class="fa-solid fa-school"></i> Profil Sekolah &amp; Titik Lokasi GPS</h2>
    <p>Pengaturan identitas resmi PAUD, Operator Sekolah, Logo, Gambar Login, dan Radius Presensi QR.</p>
  </div>
</div>

<form method="POST" enctype="multipart/form-data">
  <div class="grid grid-2">
    <div class="card">
      <h3 class="card-title">Identitas Sekolah &amp; Pimpinan</h3>
      <div style="display:flex;align-items:center;gap:16px;margin-bottom:16px;padding:12px;background:#F8FAFC;border-radius:14px;">
        <img src="../<?= h($cfg['logo']) ?>" alt="Logo" style="width:68px;height:68px;object-fit:contain;background:#fff;border-radius:14px;padding:6px;border:1px solid #E2E8F0;">
        <div>
          <div style="font-weight:900;font-size:16px;"><?= h($cfg['nama_sekolah']) ?></div>
          <div style="font-size:12.5px;color:var(--muted);">NPSN: <?= h($cfg['npsn']) ?> &bull; Zona Waktu WIB</div>
        </div>
      </div>
      <div class="form-group">
        <label>Nama Sekolah PAUD / KB / TK *</label>
        <input type="text" name="nama_sekolah" required value="<?= h($cfg['nama_sekolah']) ?>">
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label>NPSN</label>
          <input type="text" name="npsn" value="<?= h($cfg['npsn']) ?>">
        </div>
        <div class="form-group">
          <label>Nomor WhatsApp Sekolah</label>
          <input type="text" name="no_wa" value="<?= h($cfg['no_wa']) ?>">
        </div>
      </div>
      <div class="form-group">
        <label>Email Sekolah</label>
        <input type="email" name="email" value="<?= h($cfg['email']) ?>">
      </div>
      <div class="form-group">
        <label>Alamat Lengkap Sekolah (Tampil di Kop Surat)</label>
        <textarea name="alamat" rows="2"><?= h($cfg['alamat']) ?></textarea>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label>Nama Operator Sekolah / Admin *</label>
          <input type="text" name="nama_operator" required value="<?= h($cfg['nama_operator']) ?>">
        </div>
        <div class="form-group">
          <label>Nama Kepala Sekolah</label>
          <input type="text" name="nama_kepsek" value="<?= h($cfg['nama_kepsek']) ?>">
        </div>
      </div>
      <div class="form-group">
        <label>NIP / NIY Kepala Sekolah</label>
        <input type="text" name="nip_kepsek" value="<?= h($cfg['nip_kepsek']) ?>">
      </div>
    </div>

    <div>
      <div class="card">
        <h3 class="card-title">
          <span><i class="fa-solid fa-location-crosshairs" style="color:var(--primary);"></i> Titik Lokasi GPS &amp; Radius Presensi QR</span>
          <button type="button" class="btn btn-info btn-sm" onclick="ambilGpsSekarang()"><i class="fa-solid fa-crosshairs"></i> Ambil Lokasi Saya</button>
        </h3>
        <p style="font-size:13px;color:var(--muted);margin-top:0;">Guru hanya bisa melakukan scan QR Presensi jika berada dalam jarak radius yang ditentukan dari titik lokasi sekolah ini.</p>
        <div class="form-grid">
          <div class="form-group">
            <label>Latitude Sekolah</label>
            <input type="text" name="latitude" id="lat_inp" required value="<?= h($cfg['latitude']) ?>">
          </div>
          <div class="form-group">
            <label>Longitude Sekolah</label>
            <input type="text" name="longitude" id="lng_inp" required value="<?= h($cfg['longitude']) ?>">
          </div>
        </div>
        <div class="form-group">
          <label>Range / Radius Lokasi Presensi (dalam Meter)</label>
          <input type="number" name="radius_meter" min="10" max="5000" required value="<?= (int)$cfg['radius_meter'] ?>">
          <small style="color:var(--muted);">Rekomendasi: 50 – 150 meter agar akurat namun tetap nyaman saat GPS HP berfluktuasi.</small>
        </div>
        <div style="margin-top:10px;">
          <a id="gmapLink" href="https://maps.google.com/?q=<?= h($cfg['latitude']) ?>,<?= h($cfg['longitude']) ?>" target="_blank" class="btn btn-outline btn-sm">
            <i class="fa-solid fa-map-location-dot"></i> Cek Titik di Google Maps
          </a>
        </div>
      </div>

      <div class="card">
        <h3 class="card-title"><i class="fa-solid fa-image"></i> Logo Sekolah &amp; Gambar Halaman Login</h3>
        <div class="form-group">
          <label>Upload Logo Sekolah Baru (PNG/JPG/SVG)</label>
          <input type="file" name="logo" accept="image/*">
        </div>
        <div class="form-group">
          <label>Upload Gambar / Foto PAUD di Halaman Login</label>
          <input type="file" name="login_bg" accept="image/*">
          <small style="color:var(--muted);">Default menggunakan ilustrasi ceria anak PAUD. Bisa diganti foto gedung/kegiatan anak PAUD Anda.</small>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;padding:12px;"><i class="fa-solid fa-floppy-disk"></i> Simpan Semua Perubahan Profil</button>
      </div>
    </div>
  </div>
</form>

<script>
function ambilGpsSekarang() {
  if (!navigator.geolocation) { alert('Browser tidak mendukung GPS.'); return; }
  navigator.geolocation.getCurrentPosition(function(pos) {
    document.getElementById('lat_inp').value = pos.coords.latitude.toFixed(8);
    document.getElementById('lng_inp').value = pos.coords.longitude.toFixed(8);
    document.getElementById('gmapLink').href = 'https://maps.google.com/?q=' + pos.coords.latitude + ',' + pos.coords.longitude;
    alert('Koordinat GPS saat ini berhasil diambil! Klik Simpan untuk menerapkan.');
  }, function(err) {
    alert('Gagal mengambil GPS (' + err.message + '). Pastikan izin lokasi aktif atau masukkan koordinat dari Google Maps.');
  }, { enableHighAccuracy: true });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
