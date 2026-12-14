<?php
/**
 * Halaman Booking — kelola jadwal service.
 * Fungsi: tambah, ubah, hapus, dan filter booking berdasarkan status.
 * Aturan: kendaraan yang dipilih harus milik pelanggan yang dipilih.
 */
require 'config.php';


/* ==========================================================================
   Proses form (POST): hapus, atau simpan (tambah/ubah). Lalu redirect (pola PRG).
   ========================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['hapus'])) {
        hapus($db, 'booking', 'id_booking', (int)$_POST['hapus'], 'booking.php');
    }

    // id > 0 = ubah data yang ada; 0 = tambah data baru
    $id = (int)($_POST['id'] ?? 0);

    // Kumpulkan input form, urutannya sama dengan kolom pada query di bawah
    $d = [
        (int)$_POST['id_pelanggan'],  // $d[0]
        (int)$_POST['id_kendaraan'],  // $d[1]
        (int)$_POST['id_layanan'],    // $d[2]
        $_POST['tgl_booking'],        // $d[3]
        $_POST['jam_booking'],        // $d[4]
        $_POST['status'],             // $d[5]
        trim($_POST['keluhan']),      // $d[6]
    ];

    // Skema tidak menjamin kendaraan milik pelanggan yang sama, jadi dicek di sini
    $cek = val($db, 'SELECT COUNT(*) FROM kendaraan WHERE id_kendaraan=? AND id_pelanggan=?', [$d[1], $d[0]]);

    // Validasi berurutan: kolom wajib, status valid, lalu kepemilikan kendaraan
    if (!$d[0] || !$d[1] || !$d[2] || !$d[3] || !$d[4]) {
        flash('Lengkapi semua kolom wajib.', 'err');
    } elseif (!in_array($d[5], STATUS, true)) {
        flash('Status tidak valid.', 'err');
    } elseif (!$cek) {
        flash('Kendaraan tersebut bukan milik pelanggan yang dipilih.', 'err');
    } else {
        if ($id) {
            query($db,
                'UPDATE booking
                 SET id_pelanggan=?, id_kendaraan=?, id_layanan=?, tgl_booking=?, jam_booking=?, status=?, keluhan=?
                 WHERE id_booking=?',
                [...$d, $id]
            );
        } else {
            query($db,
                'INSERT INTO booking (id_pelanggan, id_kendaraan, id_layanan, tgl_booking, jam_booking, status, keluhan)
                 VALUES (?,?,?,?,?,?,?)',
                $d
            );
        }
        flash('Booking disimpan.');
    }

    redirect('booking.php');
}


/* ==========================================================================
   Data untuk tampilan
   ========================================================================== */

// Baris yang sedang diubah (null = mode tambah)
$edit = ambil($db, 'booking', 'id_booking');

// Data untuk dropdown: pelanggan, kendaraan, dan layanan
$pel = rows($db, 'SELECT id_pelanggan, nama FROM pelanggan ORDER BY nama');
$ken = rows($db, 'SELECT id_kendaraan, id_pelanggan, plat_nomor, merek, tipe FROM kendaraan ORDER BY plat_nomor');
$lay = rows($db, 'SELECT id_layanan, nama_layanan, harga FROM layanan ORDER BY nama_layanan');

// Filter status dari URL (?status=...); hanya nilai dalam whitelist STATUS yang dipakai
$fs = $_GET['status'] ?? '';
$filterAktif = in_array($fs, STATUS, true);

// Daftar booking + kolom 'lunas' (jumlah pembayaran untuk booking itu)
$rows = rows($db,
    "SELECT b.*, p.nama, k.plat_nomor, l.nama_layanan,
            (SELECT COUNT(*) FROM pembayaran y WHERE y.id_booking = b.id_booking) AS lunas
     FROM booking b
     JOIN pelanggan p USING(id_pelanggan)
     JOIN kendaraan k USING(id_kendaraan)
     JOIN layanan l   USING(id_layanan)"
    . ($filterAktif ? ' WHERE b.status = ?' : '') .
    " ORDER BY b.tgl_booking DESC, b.jam_booking DESC",
    $filterAktif ? [$fs] : []
);

// Judul halaman, dipakai oleh partials/header.php
$title = 'Booking';

// Mulai layout (sidebar + <main>)
require 'partials/header.php';
?>

<?php /* Form tambah/ubah booking */ ?>
<form method="post" class="f">
  <input type="hidden" name="id" value="<?= e($edit['id_booking'] ?? '') ?>">

  <label>Pelanggan
    <select name="id_pelanggan" id="pel" required>
      <option value="">Pilih pelanggan</option>
      <?php foreach ($pel as $p): ?>
        <option value="<?= $p['id_pelanggan'] ?>"
                <?= ($edit['id_pelanggan'] ?? 0) == $p['id_pelanggan'] ? 'selected' : '' ?>>
          <?= e($p['nama']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>

  <?php /* Isi dropdown kendaraan dikelola oleh JavaScript di bawah halaman */ ?>
  <label>Kendaraan
    <select name="id_kendaraan" id="ken" required></select>
  </label>

  <label>Layanan
    <select name="id_layanan" required>
      <option value="">Pilih layanan</option>
      <?php foreach ($lay as $l): ?>
        <option value="<?= $l['id_layanan'] ?>"
                <?= ($edit['id_layanan'] ?? 0) == $l['id_layanan'] ? 'selected' : '' ?>>
          <?= e($l['nama_layanan']) ?> — <?= rupiah($l['harga']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>

  <label>Tanggal
    <input type="date" name="tgl_booking" required
           value="<?= e($edit['tgl_booking'] ?? date('Y-m-d')) ?>">
  </label>

  <label>Jam
    <input type="time" name="jam_booking" required
           value="<?= e(substr($edit['jam_booking'] ?? '09:00', 0, 5)) ?>">
  </label>

  <label>Status
    <select name="status">
      <?php foreach (STATUS as $s): ?>
        <option <?= ($edit['status'] ?? 'pending') === $s ? 'selected' : '' ?>><?= $s ?></option>
      <?php endforeach; ?>
    </select>
  </label>

  <label class="full">Keluhan
    <textarea name="keluhan" rows="2"><?= e($edit['keluhan'] ?? '') ?></textarea>
  </label>

  <div class="actions full">
    <button><?= $edit ? 'Simpan perubahan' : 'Buat booking' ?></button>
    <?php if ($edit): ?><a href="booking.php">Batal</a><?php endif; ?>
  </div>
</form>

<?php /* Filter status */ ?>
<div class="filter">
  <a href="booking.php" class="<?= $fs === '' ? 'on' : '' ?>">Semua</a>
  <?php foreach (STATUS as $s): ?>
    <a href="?status=<?= $s ?>" class="<?= $fs === $s ? 'on' : '' ?>"><?= $s ?></a>
  <?php endforeach; ?>
</div>

<?php /* Tabel booking. Tombol 'Bayar' muncul untuk booking selesai yang belum dibayar */ ?>
<?php if (!$rows): ?>
  <p class="empty">Tidak ada booking.</p>
<?php else: ?>
  <table>
    <tr>
      <th>Jadwal</th>
      <th>Pelanggan</th>
      <th>Kendaraan</th>
      <th>Layanan</th>
      <th>Status</th>
      <th></th>
    </tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e(date('d/m/Y', strtotime($r['tgl_booking']))) ?> <?= e(substr($r['jam_booking'], 0, 5)) ?></td>
        <td><?= e($r['nama']) ?></td>
        <td><span class="plat"><?= e($r['plat_nomor']) ?></span></td>
        <td><?= e($r['nama_layanan']) ?></td>
        <td><span class="badge <?= $r['status'] ?>"><?= $r['status'] ?></span></td>
        <td>
          <div class="row-actions">
            <?php if ($r['status'] === 'selesai' && !$r['lunas']): ?>
              <a href="pembayaran.php?booking=<?= $r['id_booking'] ?>">Bayar</a>
            <?php endif; ?>
            <a href="?edit=<?= $r['id_booking'] ?>">Ubah</a>
            <form method="post" onsubmit="return confirm('Hapus booking ini?')">
              <button class="link" name="hapus" value="<?= $r['id_booking'] ?>">Hapus</button>
            </form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>

<script>
// Dropdown kendaraan hanya menampilkan milik pelanggan terpilih (data kendaraan dikirim dari PHP)
const semua    = <?= json_encode($ken) ?>;
const terpilih = <?= (int)($edit['id_kendaraan'] ?? 0) ?>;

const pel = document.getElementById('pel');
const ken = document.getElementById('ken');

function isiKendaraan() {
  const list = semua.filter(k => k.id_pelanggan == pel.value);

  // Teks pada opsi pertama menyesuaikan kondisi
  let placeholder;
  if (!pel.value)        placeholder = 'Pilih pelanggan dulu';
  else if (list.length)  placeholder = 'Pilih kendaraan';
  else                   placeholder = 'Pelanggan belum punya kendaraan';

  ken.innerHTML = '<option value="">' + placeholder + '</option>';

  list.forEach(k => {
    const label = k.plat_nomor + ' — ' + [k.merek, k.tipe].join(' ').trim();
    ken.add(new Option(label, k.id_kendaraan, false, k.id_kendaraan == terpilih));
  });
}

pel.addEventListener('change', isiKendaraan);
isiKendaraan();
</script>

<?php require 'partials/footer.php'; ?>
