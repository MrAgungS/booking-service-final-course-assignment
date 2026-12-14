<?php
/**
 * Halaman Pelanggan — CRUD data pelanggan (nama, no. HP, alamat).
 */
require 'config.php';


/* ==========================================================================
   Proses form (POST): hapus, atau simpan (tambah/ubah). Lalu redirect (pola PRG).
   ========================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['hapus'])) {
        hapus($db, 'pelanggan', 'id_pelanggan', (int)$_POST['hapus'], 'pelanggan.php');
    }

    // id > 0 = ubah data yang ada; 0 = tambah data baru
    $id = (int)($_POST['id'] ?? 0);

    // Urutan sama dengan kolom query: nama, no_hp, alamat
    $d = [
        trim($_POST['nama']),
        trim($_POST['no_hp']),
        trim($_POST['alamat']),
    ];

    // Nama dan no. HP wajib diisi; alamat boleh kosong
    if ($d[0] === '' || $d[1] === '') {
        flash('Nama dan no. HP wajib diisi.', 'err');
    } else {
        if ($id) {
            query($db, 'UPDATE pelanggan SET nama=?, no_hp=?, alamat=? WHERE id_pelanggan=?', [...$d, $id]);
        } else {
            query($db, 'INSERT INTO pelanggan (nama, no_hp, alamat) VALUES (?,?,?)', $d);
        }
        flash('Pelanggan disimpan.');
    }

    redirect('pelanggan.php');
}


/* ==========================================================================
   Data untuk tampilan
   ========================================================================== */

// Baris yang sedang diubah (null = mode tambah)
$edit = ambil($db, 'pelanggan', 'id_pelanggan');

// Pelanggan terbaru tampil paling atas
$rows = rows($db, 'SELECT * FROM pelanggan ORDER BY id_pelanggan DESC');

// Judul halaman, dipakai oleh partials/header.php
$title = 'Pelanggan';

// Mulai layout (sidebar + <main>)
require 'partials/header.php';
?>

<?php /* Form tambah/ubah pelanggan */ ?>
<form method="post" class="f">
  <input type="hidden" name="id" value="<?= e($edit['id_pelanggan'] ?? '') ?>">

  <label>Nama
    <input name="nama" maxlength="100" required value="<?= e($edit['nama'] ?? '') ?>">
  </label>

  <label>No. HP
    <input name="no_hp" maxlength="20" required value="<?= e($edit['no_hp'] ?? '') ?>">
  </label>

  <label class="full">Alamat
    <textarea name="alamat" rows="2"><?= e($edit['alamat'] ?? '') ?></textarea>
  </label>

  <div class="actions full">
    <button><?= $edit ? 'Simpan perubahan' : 'Tambah pelanggan' ?></button>
    <?php if ($edit): ?><a href="pelanggan.php">Batal</a><?php endif; ?>
  </div>
</form>

<?php /* Tabel pelanggan, atau pesan kosong */ ?>
<?php if (!$rows): ?>
  <p class="empty">Belum ada pelanggan.</p>
<?php else: ?>
  <table>
    <tr>
      <th>Nama</th>
      <th>No. HP</th>
      <th>Alamat</th>
      <th></th>
    </tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['nama']) ?></td>
        <td><?= e($r['no_hp']) ?></td>
        <td><?= e($r['alamat']) ?></td>
        <td>
          <div class="row-actions">
            <a href="?edit=<?= $r['id_pelanggan'] ?>">Ubah</a>
            <form method="post" onsubmit="return confirm('Hapus pelanggan ini?')">
              <button class="link" name="hapus" value="<?= $r['id_pelanggan'] ?>">Hapus</button>
            </form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>

<?php require 'partials/footer.php'; ?>
