<?php
$page_title = 'Setting Dasar & Tema Warna';
require_once __DIR__ . '/../includes/header.php';
require_roles(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("UPDATE pengaturan SET
        warna_primer=?, warna_sekunder=?,
        alias_siswa=?, alias_gtk=?, alias_tahun=?, alias_spmb=?,
        prefix_rp=?, ortu_hubungi_gtk=?, ortu_update_foto=?, ortu_lihat_tabungan=?, ortu_lihat_rapor=?
        WHERE id=1");
    $stmt->execute([
        trim($_POST['warna_primer']),
        trim($_POST['warna_sekunder']),
        trim($_POST['alias_siswa']),
        trim($_POST['alias_gtk']),
        trim($_POST['alias_tahun']),
        trim($_POST['alias_spmb']),
        isset($_POST['prefix_rp']) ? 1 : 0,
        isset($_POST['ortu_hubungi_gtk']) ? 1 : 0,
        isset($_POST['ortu_update_foto']) ? 1 : 0,
        isset($_POST['ortu_lihat_tabungan']) ? 1 : 0,
        isset($_POST['ortu_lihat_rapor']) ? 1 : 0,
    ]);
    flash_set('success', 'Setting dasar & tema warna header berhasil diterapkan ke seluruh aplikasi!');
    header('Location: setting_dasar.php');
    exit;
}

$presets = [
    ['Maroon PIESA', '#E11D48', '#881337'],
    ['Coral PAUD Ceria', '#FF6B6B', '#C92A2A'],
    ['Ocean Mint', '#0EA5E9', '#0369A1'],
    ['Forest Emerald', '#10B981', '#065F46'],
    ['Berry Lavender', '#8B5CF6', '#5B21B6'],
    ['Sunset Orange', '#F97316', '#9A3412'],
    ['Royal Indigo', '#4F46E5', '#1E1B4B'],
    ['Teal Tropis', '#14B8A6', '#115E59'],
];
?>
<div class="theme-banner" id="previewBanner">
  <div>
    <h2><i class="fa-solid fa-palette"></i> Setting Dasar &amp; Tema Warna Header</h2>
    <p>Ubah warna tampilan header aplikasi dashboard &amp; mobile WebView secara real-time.</p>
  </div>
</div>

<form method="POST">
  <div class="grid grid-2">
    <div class="card">
      <h3 class="card-title">Tema Warna Aplikasi (Header &amp; Tombol)</h3>
      <p style="font-size:13px;color:var(--muted);margin-top:0;">Klik salah satu tema preset PAUD atau pilih kombinasi warna gradien kustom di bawah ini:</p>
      <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:8px;margin-bottom:16px;">
        <?php foreach ($presets as $p): ?>
          <button type="button" class="btn btn-outline btn-sm" style="justify-content:flex-start;" onclick="setTheme('<?= $p[1] ?>','<?= $p[2] ?>')">
            <span style="width:22px;height:22px;border-radius:6px;background:linear-gradient(135deg,<?= $p[1] ?>,<?= $p[2] ?>);display:inline-block;"></span>
            <span><?= h($p[0]) ?></span>
          </button>
        <?php endforeach; ?>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label>Warna Header Primer</label>
          <input type="color" name="warna_primer" id="c_primer" value="<?= h($cfg['warna_primer']) ?>" style="height:46px;padding:4px;cursor:pointer;" oninput="updatePreview()">
        </div>
        <div class="form-group">
          <label>Warna Header Sekunder (Gradien)</label>
          <input type="color" name="warna_sekunder" id="c_sekunder" value="<?= h($cfg['warna_sekunder']) ?>" style="height:46px;padding:4px;cursor:pointer;" oninput="updatePreview()">
        </div>
      </div>

      <hr style="border:none;border-top:1px solid #E2E8F0;margin:18px 0;">
      <h3 class="card-title">Alias Penyebutan Istilah PAUD</h3>
      <div class="form-grid">
        <div class="form-group">
          <label>Sebutan Siswa (mis: Ananda / Siswa)</label>
          <input type="text" name="alias_siswa" value="<?= h($cfg['alias_siswa']) ?>">
        </div>
        <div class="form-group">
          <label>Sebutan Guru (mis: Bunda Guru / GTK)</label>
          <input type="text" name="alias_gtk" value="<?= h($cfg['alias_gtk']) ?>">
        </div>
        <div class="form-group">
          <label>Sebutan Tahun KBM</label>
          <input type="text" name="alias_tahun" value="<?= h($cfg['alias_tahun']) ?>">
        </div>
        <div class="form-group">
          <label>Sebutan Penerimaan Siswa</label>
          <input type="text" name="alias_spmb" value="<?= h($cfg['alias_spmb']) ?>">
        </div>
      </div>
    </div>

    <div class="card">
      <h3 class="card-title">Keuangan &amp; Pengaturan Aplikasi Mobile WebView Ortu</h3>
      <div style="display:flex;flex-direction:column;gap:14px;">
        <label style="display:flex;justify-content:space-between;align-items:center;padding:12px;background:#F8FAFC;border-radius:12px;cursor:pointer;">
          <span><strong>Tambahkan Prefix "Rp."</strong><br><small style="color:var(--muted);">Pada tampilan tabungan dan penggajian</small></span>
          <input type="checkbox" name="prefix_rp" style="width:20px;height:20px;" <?= $cfg['prefix_rp'] ? 'checked' : '' ?>>
        </label>
        <label style="display:flex;justify-content:space-between;align-items:center;padding:12px;background:#F8FAFC;border-radius:12px;cursor:pointer;">
          <span><strong>Tombol Hubungi GTK / Sekolah (WhatsApp)</strong><br><small style="color:var(--muted);">Aktifkan tombol chat WA di akun Orang Tua</small></span>
          <input type="checkbox" name="ortu_hubungi_gtk" style="width:20px;height:20px;" <?= $cfg['ortu_hubungi_gtk'] ? 'checked' : '' ?>>
        </label>
        <label style="display:flex;justify-content:space-between;align-items:center;padding:12px;background:#F8FAFC;border-radius:12px;cursor:pointer;">
          <span><strong>Ortu Dapat Lihat Tabungan Ananda</strong><br><small style="color:var(--muted);">Tampilkan saldo &amp; mutasi tabungan di WebView Ortu</small></span>
          <input type="checkbox" name="ortu_lihat_tabungan" style="width:20px;height:20px;" <?= $cfg['ortu_lihat_tabungan'] ? 'checked' : '' ?>>
        </label>
        <label style="display:flex;justify-content:space-between;align-items:center;padding:12px;background:#F8FAFC;border-radius:12px;cursor:pointer;">
          <span><strong>Ortu Dapat Lihat Rapor Digital Simpel</strong><br><small style="color:var(--muted);">Tampilkan capaian perkembangan &amp; ekskul di akun Ortu</small></span>
          <input type="checkbox" name="ortu_lihat_rapor" style="width:20px;height:20px;" <?= $cfg['ortu_lihat_rapor'] ? 'checked' : '' ?>>
        </label>
        <label style="display:flex;justify-content:space-between;align-items:center;padding:12px;background:#F8FAFC;border-radius:12px;cursor:pointer;">
          <span><strong>Ortu Dapat Unggah Karya Ananda (LMS)</strong><br><small style="color:var(--muted);">Izinkan orang tua mengirim foto karya ke Papan Karya</small></span>
          <input type="checkbox" name="ortu_update_foto" style="width:20px;height:20px;" <?= $cfg['ortu_update_foto'] ? 'checked' : '' ?>>
        </label>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;margin-top:20px;padding:12px;">
        <i class="fa-solid fa-floppy-disk"></i> Simpan Setting Dasar &amp; Tema
      </button>
    </div>
  </div>
</form>

<script>
function setTheme(p, s) {
  document.getElementById('c_primer').value = p;
  document.getElementById('c_sekunder').value = s;
  updatePreview();
}
function updatePreview() {
  const p = document.getElementById('c_primer').value;
  const s = document.getElementById('c_sekunder').value;
  document.documentElement.style.setProperty('--primary', p);
  document.documentElement.style.setProperty('--secondary', s);
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
