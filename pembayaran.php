<?php
/**
 * Halaman Pembayaran — mencatat pelunasan booking.
 * Hanya metode TUNAI yang diterima (lihat METODE di config.php).
 * Satu booking hanya boleh punya satu pembayaran.
 */
require 'config.php';


/* ==========================================================================
   Proses form (POST): hapus, atau simpan (tambah/ubah). Lalu redirect (pola PRG).
   ========================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['hapus'])) {
        hapus($db, 'pembayaran', 'id_pembayaran', (int)$_POST['hapus'], 'pembayaran.php');
    }

    // id > 0 = ubah data yang ada; 0 = tambah data baru
    $id = (int)($_POST['id'] ?? 0);

    // Ubah format input datetime-local (2026-12-10T14:30) ke format DATETIME MySQL
    $tgl = str_replace('T', ' ', $_POST['tgl_bayar']) . ':00';

    // Metode tidak diambil dari form: selalu tunai
    $d = [
        (int)$_POST['id_booking'],  // $d[0]
        $tgl,                       // $d[1]
        $_POST['total_bayar'],      // $d[2]
    ];

    // Booking dan total wajib valid
    if (!$d[0] || !is_numeric($d[2]) || $d[2] < 0) {
        flash('Booking dan total bayar wajib valid.', 'err');
    } else {
        try {
            if ($id) {
                // Saat ubah, metode tidak ikut diubah (data lama tetap)
                query($db,
                    'UPDATE pembayaran SET id_booking=?, tgl_bayar=?, total_bayar=? WHERE id_pembayaran=?',
                    [...$d, $id]
                );
            } else {
                // Saat tambah, metode selalu tunai
                query($db,
                    'INSERT INTO pembayaran (id_booking, metode_bayar, tgl_bayar, total_bayar) VALUES (?,?,?,?)',
                    [$d[0], METODE[0], $d[1], $d[2]]
                );
            }
            flash('Pembayaran disimpan.');

        } catch (mysqli_sql_exception $ex) {
            // Kode error MySQL 1062 = booking sudah punya pembayaran
            flash($ex->getCode() == 1062 ? 'Booking ini sudah punya pembayaran.' : 'Gagal menyimpan data.', 'err');
        }
    }

    redirect('pembayaran.php');
}


/* ==========================================================================
   Data untuk tampilan
   ========================================================================== */

// Baris yang sedang diubah (null = mode tambah)
$edit = ambil($db, 'pembayaran', 'id_pembayaran');

// Booking yang dipilih di form: dari data yang diubah, atau dari ?booking=ID (tombol 'Bayar' di halaman Booking)
$pilih = (int)($edit['id_booking'] ?? $_GET['booking'] ?? 0);

// Hanya booking selesai yang belum dibayar (plus booking yang sedang diubah)
$bk = rows($db,
    "SELECT b.id_booking, b.tgl_booking, p.nama, k.plat_nomor, l.nama_layanan, l.harga
     FROM booking b
     JOIN pelanggan p USING(id_pelanggan)
     JOIN kendaraan k USING(id_kendaraan)
     JOIN layanan l   USING(id_layanan)
     WHERE (b.status = 'selesai' AND b.id_booking NOT IN (SELECT id_booking FROM pembayaran))
        OR b.id_booking = ?
     ORDER BY b.tgl_booking DESC",
    [(int)($edit['id_booking'] ?? 0)]
);

// Riwayat pembayaran, terbaru di atas
$rows = rows($db,
    "SELECT y.*, p.nama, k.plat_nomor, l.nama_layanan
     FROM pembayaran y
     JOIN booking b   USING(id_booking)
     JOIN pelanggan p USING(id_pelanggan)
     JOIN kendaraan k USING(id_kendaraan)
     JOIN layanan l   USING(id_layanan)
     ORDER BY y.tgl_bayar DESC"
);

// Jumlah seluruh pembayaran, ditampilkan di baris terakhir tabel
$total = array_sum(array_column($rows, 'total_bayar'));

// Judul halaman, dipakai oleh partials/header.php
$title = 'Pembayaran';

// Mulai layout (sidebar + <main>)
require 'partials/header.php';
?>

<?php /* Form catat/ubah pembayaran. Metode ditampilkan saja (tunai), tidak bisa dipilih */ ?>
<form method="post" class="f">
  <input type="hidden" name="id" value="<?= e($edit['id_pembayaran'] ?? '') ?>">

  <label class="full">Booking
    <select name="id_booking" id="bk" required>
      <option value="">Pilih booking selesai</option>
      <?php foreach ($bk as $b): ?>
        <option value="<?= $b['id_booking'] ?>"
                data-harga="<?= (int)$b['harga'] ?>"
                <?= $pilih == $b['id_booking'] ? 'selected' : '' ?>>
          <?= e($b['nama']) ?> · <?= e($b['plat_nomor']) ?> · <?= e($b['nama_layanan']) ?>
          (<?= e(date('d/m/Y', strtotime($b['tgl_booking']))) ?>)
        </option>
      <?php endforeach; ?>
    </select>
  </label>

  <label>Metode
    <input value="<?= e(ucfirst($edit['metode_bayar'] ?? METODE[0])) ?>" disabled>
  </label>

  <label>Waktu bayar
    <input type="datetime-local" name="tgl_bayar" required
           value="<?= e(date('Y-m-d\TH:i', strtotime($edit['tgl_bayar'] ?? 'now'))) ?>">
  </label>

  <label>Total bayar (Rp)
    <input type="number" name="total_bayar" id="total" min="0" step="1000" required
           value="<?= e(isset($edit) ? (int)$edit['total_bayar'] : '') ?>">
  </label>

  <div class="actions full">
    <button><?= $edit ? 'Simpan perubahan' : 'Catat pembayaran' ?></button>
    <?php if ($edit): ?><a href="pembayaran.php">Batal</a><?php endif; ?>
  </div>
</form>

<?php /* Tabel riwayat pembayaran + total */ ?>
<?php if (!$rows): ?>
  <p class="empty">Belum ada pembayaran.</p>
<?php else: ?>
  <table>
    <tr>
      <th>Waktu</th>
      <th>Pelanggan</th>
      <th>Layanan</th>
      <th>Metode</th>
      <th class="r">Total</th>
      <th></th>
    </tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e(date('d/m/Y H:i', strtotime($r['tgl_bayar']))) ?></td>
        <td><?= e($r['nama']) ?> <span class="plat"><?= e($r['plat_nomor']) ?></span></td>
        <td><?= e($r['nama_layanan']) ?></td>
        <td><?= e($r['metode_bayar']) ?></td>
        <td class="r"><?= rupiah($r['total_bayar']) ?></td>
        <td>
          <div class="row-actions">
            <a href="?edit=<?= $r['id_pembayaran'] ?>">Ubah</a>
            <form method="post" onsubmit="return confirm('Hapus pembayaran ini?')">
              <button class="link" name="hapus" value="<?= $r['id_pembayaran'] ?>">Hapus</button>
            </form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>

    <?php /* Baris total */ ?>
    <tr>
      <td colspan="4"></td>
      <td class="r"><b><?= rupiah($total) ?></b></td>
      <td></td>
    </tr>
  </table>
<?php endif; ?>

<script>
// Isi total otomatis dari harga layanan bila kolom masih kosong
const bk    = document.getElementById('bk');
const total = document.getElementById('total');

function isiTotal() {
  const o = bk.selectedOptions[0];
  if (o && o.dataset.harga && !total.value) {
    total.value = o.dataset.harga;
  }
}

// Ganti booking => kosongkan total, lalu isi ulang dari harga booking baru
bk.addEventListener('change', () => {
  total.value = '';
  isiTotal();
});
isiTotal();
</script>

<?php require 'partials/footer.php'; ?>
