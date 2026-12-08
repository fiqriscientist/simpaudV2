<?php
$page_title = 'Signage Smart TV';
require_once __DIR__ . '/../includes/header.php';
require_roles(['admin', 'kepsek']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if ($act === 'update_kode') {
        $new_code = strtoupper(substr(bin2hex(random_bytes(6)), 0, 10));
        $pdo->prepare("UPDATE pengaturan SET kode_signage = ? WHERE id = 1")->execute([$new_code]);
        flash_set('success', 'Kode Signage baru berhasil digenerate: ' . $new_code);
    } elseif ($act === 'simpan_setting') {
        $yt = trim($_POST['youtube_video_id'] ?? '');
        $zoom = max(50, min(150, (int)($_POST['signage_zoom'] ?? 100)));
        $run = trim($_POST['signage_running_text'] ?? '');
        $pdo->prepare("UPDATE pengaturan SET youtube_video_id = ?, signage_zoom = ?, signage_running_text = ? WHERE id = 1")
            ->execute([$yt, $zoom, $run]);
        flash_set('success', 'Setting Signage berhasil disimpan! Layar Smart TV akan otomatis menyesuaikan.');
    }
    header('Location: signage_setting.php');
    exit;
}

$signage_url = base_url('signage.php?kode=' . urlencode($cfg['kode_signage']));
?>
<div class="theme-banner">
  <div>
    <h2><i class="fa-solid fa-tv"></i> Signage</h2>
    <p>Signage adalah tampilan web yang berfungsi sebagai pusat informasi digital sekolah secara visual dan real-time, yang menampilkan video YouTube, informasi presensi kelas dan GTK, ketidakhadiran siswa, agenda sekolah, serta kode QR untuk presensi GTK.</p>
  </div>
</div>

<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;padding-bottom:18px;border-bottom:1px solid #E2E8F0;margin-bottom:18px;">
    <div>
      <div style="font-weight:800;font-size:13px;color:var(--muted);">URL Signage</div>
      <a href="<?= h($signage_url) ?>" target="_blank" style="font-size:16px;font-weight:900;text-decoration:underline;word-break:break-all;"><?= h($signage_url) ?></a>
      <div style="font-size:12px;color:var(--muted);margin-top:4px;font-style:italic;">
        Last Open: <?= $cfg['signage_last_open'] ? h($cfg['signage_last_open']) : 'Belum pernah dibuka' ?>
      </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="<?= h($signage_url) ?>" target="_blank" class="btn btn-success"><i class="fa-solid fa-up-right-from-square"></i> Buka Layar Smart TV</a>
      <form method="POST" style="display:inline;">
        <input type="hidden" name="act" value="update_kode">
        <button type="submit" class="btn btn-info" onclick="return confirm('Generate / Update Kode Signage baru? URL lama tidak akan berlaku.')"><i class="fa-solid fa-rotate"></i> Update Kode Signage</button>
      </form>
    </div>
  </div>

  <h3 class="card-title">Setting Signage</h3>
  <form method="POST">
    <input type="hidden" name="act" value="simpan_setting">
    <div style="display:grid;grid-template-columns:1.5fr 1fr auto;gap:14px;align-items:end;">
      <div class="form-group" style="margin:0;">
        <label>Video ID YouTube *</label>
        <div style="display:flex;gap:6px;">
          <button type="button" class="btn btn-outline" onclick="openModal('modalYtLink')" title="Generate Video ID Youtube"><i class="fa-solid fa-wand-magic-sparkles" style="color:var(--primary);"></i></button>
          <input type="text" name="youtube_video_id" id="ytVideoIdInput" required value="<?= h($cfg['youtube_video_id']) ?>" placeholder="Contoh: jfKfPfyJRdk">
          <a href="https://www.youtube.com/watch?v=<?= h($cfg['youtube_video_id']) ?>" target="_blank" class="btn btn-danger" title="Cek Video di YouTube"><i class="fa-brands fa-youtube"></i></a>
        </div>
      </div>
      <div class="form-group" style="margin:0;">
        <label>Default zoom halaman signage (%)</label>
        <div style="display:flex;align-items:center;gap:6px;">
          <input type="number" name="signage_zoom" min="50" max="150" value="<?= (int)$cfg['signage_zoom'] ?>">
          <strong>%</strong>
        </div>
      </div>
      <div>
        <button type="submit" class="btn btn-primary" style="height:43px;padding:0 24px;"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
      </div>
    </div>

    <div class="form-group" style="margin-top:14px;">
      <label>Teks Berjalan (Running Text Pengumuman di Smart TV)</label>
      <input type="text" name="signage_running_text" value="<?= h($cfg['signage_running_text']) ?>">
    </div>
  </form>

  <!-- PANDUAN PERSIS SESUAI PERMINTAAN -->
  <div style="margin-top:24px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:14px;padding:18px;font-size:13.5px;">
    <h4 style="margin:0 0 6px;color:#059669;">Persiapan</h4>
    <ul style="margin:0 0 14px 18px;padding:0;">
      <li>Klik tombol <strong>"Update Kode Signage"</strong> jika belum mempunyai Kode Signage</li>
      <li>Masuk browser smart TV lalu ketikkan <strong>"URL Signage"</strong></li>
    </ul>

    <h4 style="margin:0 0 6px;color:#059669;">Video Signage</h4>
    <ul style="margin:0 0 14px 18px;padding:0;">
      <li>Buka <a href="https://www.youtube.com" target="_blank">www.youtube.com</a></li>
      <li>Pilih video youtube kemudian <strong>"copy URL link video youtube"</strong></li>
      <li>Klik button <strong>"Generate Video ID Youtube"</strong> dengan klik icon <i class="fa-solid fa-wand-magic-sparkles" style="color:var(--primary);"></i> untuk memunculkan dialog <strong>"Youtube Link"</strong></li>
      <li>Kemudian <strong>"paste URL link video youtube"</strong> yang dicopy sebelumnya lalu klik <strong>"Generate Video ID Youtube"</strong></li>
      <li>Jika proses generate sukses maka input <strong>"Video ID YouTube"</strong> akan terisi otomatis</li>
      <li>Klik <strong>"Simpan"</strong> untuk menyimpan setting signage</li>
    </ul>

    <h4 style="margin:0 0 6px;color:#059669;">Default Zoom</h4>
    <ul style="margin:0 0 0 18px;padding:0;">
      <li>Default Zoom bertujuan untuk mengatur tampilan layar agar selalu pas saat running</li>
      <li>Di sisi <strong>"smart TV"</strong> sesuaikan level zoom pada browser smart TV sesuai kebutuhan</li>
      <li>Di sisi <strong>"dashboard admin"</strong> Klik <strong>"Simpan"</strong> untuk menyimpan setting signage</li>
    </ul>
  </div>
</div>

<!-- MODAL YOUTUBE LINK -->
<div class="modal-backdrop" id="modalYtLink">
  <div class="modal-box" style="max-width:520px;">
    <div class="modal-header">
      <h3><i class="fa-brands fa-youtube"></i> Youtube Link</h3>
      <button class="modal-close" onclick="closeModal('modalYtLink')">&times;</button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label>Paste URL Link Video YouTube</label>
        <input type="text" id="ytFullUrlInput" placeholder="https://www.youtube.com/watch?v=xxxxxxxxxxx atau https://youtu.be/...">
      </div>
      <div id="ytErr" style="color:#DC2626;font-size:13px;font-weight:700;display:none;margin-bottom:10px;"></div>
      <button type="button" class="btn btn-primary" style="width:100%;" onclick="prosesGenerateYtId()">
        <i class="fa-solid fa-wand-magic-sparkles"></i> Generate Video ID Youtube
      </button>
    </div>
  </div>
</div>

<script>
function prosesGenerateYtId() {
  const raw = document.getElementById('ytFullUrlInput').value;
  const vid = extractYouTubeId(raw);
  const err = document.getElementById('ytErr');
  if (!vid) {
    err.style.display = 'block';
    err.textContent = 'URL YouTube tidak valid! Pastikan menyalin link video YouTube dengan benar.';
    return;
  }
  err.style.display = 'none';
  document.getElementById('ytVideoIdInput').value = vid;
  closeModal('modalYtLink');
  alert('Sukses! Video ID YouTube berhasil diekstrak: ' + vid + '. Jangan lupa klik tombol Simpan.');
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
