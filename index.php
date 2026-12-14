<?php
/**
 * Halaman Ringkasan (dashboard): angka ringkas dan jadwal terdekat.
 */
require 'config.php';

// Pintasan untuk query yang hasilnya satu nilai
$c = fn($sql) => val($db, $sql);

// Angka ringkasan di bagian atas (label => nilai)
$stat = [
    'Booking hari ini' => $c(
        "SELECT COUNT(*) FROM booking
         WHERE tgl_booking = CURDATE()"
    ),
    'Menunggu konfirmasi' => $c(
        "SELECT COUNT(*) FROM booking
         WHERE status = 'pending'"
    ),
    'Sedang dikerjakan' => $c(
        "SELECT COUNT(*) FROM booking
         WHERE status = 'dikerjakan'"
    ),
    'Pendapatan bulan ini' => rupiah($c(
        "SELECT COALESCE(SUM(total_bayar), 0) FROM pembayaran
         WHERE YEAR(tgl_bayar) = YEAR(CURDATE())
           AND MONTH(tgl_bayar) = MONTH(CURDATE())"
    )),
];

// 8 jadwal terdekat yang masih aktif (pending/dikonfirmasi/dikerjakan), mulai hari ini
$next = rows($db,
    "SELECT b.*, p.nama, k.plat_nomor, l.nama_layanan
     FROM booking b
     JOIN pelanggan p USING(id_pelanggan)
     JOIN kendaraan k USING(id_kendaraan)
     JOIN layanan l   USING(id_layanan)
     WHERE b.tgl_booking >= CURDATE()
       AND b.status IN ('pending', 'dikonfirmasi', 'dikerjakan')
     ORDER BY b.tgl_booking, b.jam_booking
     LIMIT 8"
);

// Judul halaman, dipakai oleh partials/header.php
$title = 'Ringkasan';

// Mulai layout (sidebar + <main>)
require 'partials/header.php';
?>

<?php /* Strip angka ringkasan */ ?>
<div class="stats">
  <?php foreach ($stat as $label => $val): ?>
    <div>
      <b><?= e($val) ?></b>
      <span><?= $label ?></span>
    </div>
  <?php endforeach; ?>
</div>

<?php /* Tabel jadwal terdekat, atau ajakan membuat booking bila kosong */ ?>
<h2>Jadwal terdekat</h2>

<?php if (!$next): ?>
  <p class="empty">Belum ada jadwal. <a href="booking.php">Buat booking pertama</a>.</p>
<?php else: ?>
  <table>
    <tr>
      <th>Tanggal</th>
      <th>Pelanggan</th>
      <th>Kendaraan</th>
      <th>Layanan</th>
      <th>Status</th>
    </tr>
    <?php foreach ($next as $r): ?>
      <tr>
        <td><?= e(date('d/m/Y', strtotime($r['tgl_booking']))) ?> <?= e(substr($r['jam_booking'], 0, 5)) ?></td>
        <td><?= e($r['nama']) ?></td>
        <td><span class="plat"><?= e($r['plat_nomor']) ?></span></td>
        <td><?= e($r['nama_layanan']) ?></td>
        <td><span class="badge <?= $r['status'] ?>"><?= $r['status'] ?></span></td>
      </tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>

<?php require 'partials/footer.php'; ?>
