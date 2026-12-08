<?php
$page_title = 'Petunjuk Penggunaan Aplikasi';
require_once __DIR__ . '/../includes/header.php';

$tab = $_GET['role_tab'] ?? $role;
if ($role !== 'admin') {
    $tab = ($role === 'walikelas') ? 'guru' : $role;
}
?>
<div class="theme-banner">
  <div>
    <h2><i class="fa-solid fa-circle-question"></i> Petunjuk Penggunaan Aplikasi PAUD</h2>
    <p>Panduan langkah demi langkah yang disesuaikan khusus untuk peran akun <strong><?= h(role_label($role)) ?></strong>.</p>
  </div>
</div>

<?php if ($role === 'admin'): ?>
<div class="card" style="padding:12px 16px;">
  <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
    <strong style="font-size:13px;color:var(--muted);">Lihat Panduan Role:</strong>
    <?php foreach (['admin'=>'Operator / Admin','kepsek'=>'Kepala Sekolah','bendahara'=>'Bendahara','guru'=>'Guru & Wali Kelas','ortu'=>'Orang Tua (WebView)'] as $rk=>$rl): ?>
      <a href="petunjuk.php?role_tab=<?= $rk ?>" class="btn btn-sm <?= $tab===$rk ? 'btn-primary' : 'btn-outline' ?>"><?= $rl ?></a>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- DIAGRAM EKOSISTEM ALA PIESA -->
<div class="card" style="background:linear-gradient(135deg,#F0F9FF,#FFF1F2);text-align:center;">
  <h3 style="margin:0 0 12px;font-weight:900;color:#0F172A;">Ekosistem Terintegrasi <?= h($cfg['nama_sekolah']) ?></h3>
  <div class="grid grid-3">
    <div style="background:#fff;padding:16px;border-radius:16px;border:1px solid #E2E8F0;">
      <i class="fa-solid fa-laptop-code" style="font-size:32px;color:var(--primary);"></i>
      <h4 style="margin:8px 0 4px;">Dashboard Web Sekolah</h4>
      <p style="margin:0;font-size:12.5px;color:var(--muted);">Pusat kendali Operator, Kepala Sekolah &amp; Bendahara (Data Master, Gaji, Tabungan, Signage, Arsip PDF).</p>
    </div>
    <div style="background:#fff;padding:16px;border-radius:16px;border:1px solid #E2E8F0;">
      <i class="fa-solid fa-chalkboard-user" style="font-size:32px;color:#0EA5E9;"></i>
      <h4 style="margin:8px 0 4px;">Portal Bunda Guru &amp; GTK</h4>
      <p style="margin:0;font-size:12.5px;color:var(--muted);">Scan QR Presensi + GPS, Ajukan Izin/Sakit, Input Presensi Siswa, Rapor Simpel, Ekskul &amp; Papan Karya.</p>
    </div>
    <div style="background:#fff;padding:16px;border-radius:16px;border:1px solid #E2E8F0;">
      <i class="fa-solid fa-mobile-screen-button" style="font-size:32px;color:#10B981;"></i>
      <h4 style="margin:8px 0 4px;">Aplikasi WebView Orang Tua</h4>
      <p style="margin:0;font-size:12.5px;color:var(--muted);">Pantau kehadiran ananda, Rapor Simpel, Saldo Tabungan, Agenda Kaldik &amp; Galeri Papan Karya dari HP Android.</p>
    </div>
  </div>
</div>

<?php if ($tab === 'admin'): ?>
<div class="card">
  <h3 class="card-title"><i class="fa-solid fa-user-gear" style="color:var(--primary);"></i> Panduan Khusus Operator Sekolah / Admin Utama</h3>
  <ol style="line-height:1.9;">
    <li><strong>Profil Sekolah &amp; Titik GPS:</strong> Buka menu <em>Profil Sekolah</em>, masukkan Nama Sekolah, NPSN, Operator, upload Logo &amp; Foto Login, lalu klik <em>"Ambil Lokasi Saya"</em> untuk mengunci titik koordinat dan radius presensi QR (misal 100 meter).</li>
    <li><strong>Ganti Warna Tema Header:</strong> Buka menu <em>Setting Dasar &amp; Tema</em> untuk memilih warna gradien header aplikasi dan mengatur opsi tampilan untuk Orang Tua.</li>
    <li><strong>Kelola GTK &amp; Jadwal Kerja:</strong> Buka <em>Data GTK &amp; Jadwal Kerja</em>. Bedakan guru <strong>Fulltime</strong> dan <strong>Part-Time</strong> (centang hari wajib hadir saja) serta isi komponen gaji pokok/harian/jam.</li>
    <li><strong>Import Ratusan Siswa via Excel:</strong> Buka <em>Data Siswa &rarr; Import Massal Excel</em>, unduh <code>template_import_siswa.xlsx</code>, isi data di Excel, lalu upload. Kelas dan akun Orang Tua otomatis dibuatkan!</li>
    <li><strong>Signage Smart TV:</strong> Buka menu <em>Signage Smart TV</em>, klik <em>Update Kode Signage</em>, gunakan tombol Generate Video ID YouTube, atur Default Zoom, lalu buka URL Signage di browser Smart TV sekolah.</li>
    <li><strong>Ganti Tahun Ajaran:</strong> Aktifkan Tahun Ajaran baru di menu <em>Tahun Ajaran</em> (tersedia hingga 2050), lalu jalankan <em>Kenaikan, Lulus &amp; Mutasi</em> agar data historis siswa tetap aman.</li>
  </ol>
</div>

<?php elseif ($tab === 'kepsek'): ?>
<div class="card">
  <h3 class="card-title"><i class="fa-solid fa-user-tie" style="color:#8B5CF6;"></i> Panduan Khusus Kepala Sekolah</h3>
  <ol style="line-height:1.9;">
    <li><strong>Monitoring Real-Time:</strong> Pantau persentase kehadiran siswa &amp; guru hari ini langsung dari halaman <em>Dashboard</em>.</li>
    <li><strong>Persetujuan Izin / Sakit GTK:</strong> Buka menu <em>Izin / Sakit GTK</em> (perhatikan angka notifikasi merah). Cek bukti surat/foto lalu klik <strong>Setujui</strong> — presensi guru otomatis tercatat sebagai Izin/Sakit di seluruh rentang tanggalnya.</li>
    <li><strong>Pemeriksaan Penggajian:</strong> Menu <em>Rekap &amp; Konversi Gaji</em> hanya dapat diakses Anda, Bendahara, dan Admin Utama. Pilih bulan untuk melihat konversi jam datang-pulang menjadi total gaji dan cetak laporan PDF.</li>
    <li><strong>Supervisi Dokumen PDF:</strong> Buka menu <em>Arsip RKT, RKAT &amp; Jurnal</em> lalu klik <strong>Baca Langsung</strong> untuk menelaah laporan guru langsung di layar tanpa perlu mengunduh.</li>
    <li><strong>Cetak Kaldik &amp; Presensi:</strong> Cetak Kaldik 1 tahun ajaran (Juli–Juni) dan Rekap Presensi Siswa berkop surat resmi untuk arsip yayasan atau dinas.</li>
  </ol>
</div>

<?php elseif ($tab === 'bendahara'): ?>
<div class="card">
  <h3 class="card-title"><i class="fa-solid fa-coins" style="color:#F59E0B;"></i> Panduan Khusus Bendahara Sekolah</h3>
  <ol style="line-height:1.9;">
    <li><strong>Kelola Tabungan Siswa:</strong> Buka menu <em>Tabungan Siswa</em>, pilih nama siswa, pilih <strong>Setor (+)</strong> atau <strong>Penarikan (-)</strong>, masukkan nominal, lalu simpan. Saldo otomatis terhitung dan langsung tampil di aplikasi Orang Tua.</li>
    <li><strong>Rekap Penggajian Bulanan:</strong> Buka menu <em>Rekap &amp; Konversi Gaji</em>, pilih bulan berjalan. Sistem otomatis menghitung Gaji Pokok + Uang Hadir + Jam Kerja + Tunjangan dikurangi potongan terlambat/alpha.</li>
    <li><strong>Upload Laporan RKAT:</strong> Unggah dokumen anggaran format PDF pada menu <em>Arsip RKT, RKAT &amp; Jurnal</em> agar dapat langsung dibaca Kepala Sekolah.</li>
    <li><strong>Presensi Pribadi:</strong> Jangan lupa melakukan scan QR Datang &amp; Pulang di menu <em>Presensi QR GTK</em>.</li>
  </ol>
</div>

<?php elseif ($tab === 'guru' || $tab === 'walikelas'): ?>
<div class="card">
  <h3 class="card-title"><i class="fa-solid fa-chalkboard-user" style="color:#0EA5E9;"></i> Panduan Khusus Guru &amp; Wali Kelas</h3>
  <ol style="line-height:1.9;">
    <li><strong>Presensi QR Harian:</strong> Saat tiba di area sekolah, buka menu <em>Presensi QR &amp; Lokasi GTK</em>, pastikan GPS aktif, klik <em>Aktifkan Kamera Scanner</em>, lalu arahkan ke QR Datang (dan QR Pulang saat pulang) di layar TV Signage/meja piket.</li>
    <li><strong>Mengajukan Izin / Sakit:</strong> Jika berhalangan hadir, buka menu <em>Izin / Sakit GTK</em>, pilih rentang tanggal, unggah foto surat dokter/bukti, lalu kirim ke Kepala Sekolah.</li>
    <li><strong>Input Presensi Siswa Cepat:</strong> Buka menu <em>Presensi Siswa</em>, pilih kelas dan tanggal. Klik <em>Tandai Semua Hadir</em> lalu ubah hanya siswa yang sakit/izin/alpha, kemudian simpan.</li>
    <li><strong>Papan Karya (LMS):</strong> Buat tema tugas karya baru di menu <em>Papan Karya</em> dan unggah foto hasil karya anak agar tampil di Galeri.</li>
    <li><strong>Input Rapor Simpel &amp; Ekskul:</strong> Isi predikat perkembangan (BSB/BSH/MB/BB) dan catatan positif pada menu <em>Rapor &amp; Nilai PAUD</em> serta <em>Ekstrakurikuler</em>.</li>
    <li><strong>Upload Jurnal Mengajar:</strong> Simpan Jurnal Mengajar bulanan format PDF di menu <em>Arsip RKT, RKAT &amp; Jurnal</em>.</li>
  </ol>
</div>

<?php else: ?>
<div class="card">
  <h3 class="card-title"><i class="fa-solid fa-mobile-screen" style="color:#10B981;"></i> Panduan Khusus Orang Tua / Wali Murid</h3>
  <ol style="line-height:1.9;">
    <li><strong>Beranda Ananda:</strong> Di menu <em>Beranda</em>, Ayah/Bunda dapat langsung melihat status kehadiran ananda hari ini, rekap kehadiran bulan ini, saldo tabungan, serta agenda PAUD terdekat.</li>
    <li><strong>Melihat Rapor Perkembangan:</strong> Ketuk menu <em>Rapor</em> di bilah bawah untuk melihat capaian bintang perkembangan ananda, nilai ekstrakurikuler, catatan Bunda Guru, serta tombol cetak PDF.</li>
    <li><strong>Papan Karya &amp; Galeri:</strong> Ketuk menu <em>Karya</em> untuk melihat tugas kreatif dari sekolah, mengunggah foto karya ananda dari HP, dan memberikan bintang apresiasi pada galeri karya teman-teman.</li>
    <li><strong>Memantau Tabungan:</strong> Ketuk menu <em>Tabungan</em> untuk melihat saldo terkini dan riwayat setoran/penarikan tabungan ananda secara transparan.</li>
    <li><strong>Hubungi Sekolah:</strong> Gunakan tombol hijau <em>Hubungi Sekolah (WhatsApp)</em> di Beranda jika perlu berkomunikasi cepat dengan pihak PAUD.</li>
  </ol>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
