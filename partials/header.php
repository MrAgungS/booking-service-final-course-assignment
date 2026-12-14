<?php
/**
 * Layout atas: sidebar menu, penanda halaman aktif, dan pesan flash.
 * Halaman pemanggil wajib mengisi variabel $title sebelum meng-include file ini.
 */

// Daftar menu: file tujuan => label
$nav = [
    'index.php'      => 'Ringkasan',
    'booking.php'    => 'Booking',
    'pelanggan.php'  => 'Pelanggan',
    'kendaraan.php'  => 'Kendaraan',
    'layanan.php'    => 'Layanan',
    'pembayaran.php' => 'Pembayaran',
];

// File halaman yang sedang dibuka (untuk menandai menu aktif)
$cur = basename($_SERVER['SCRIPT_NAME']);

// Ambil pesan flash (tampil sekali, lalu hilang)
$f = flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · Booking Service</title>
  <meta name="theme-color" content="#1b1e23">
  <link rel="icon" type="image/png" href="assets/favicon.png">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header class="top">
  <a class="brand" href="index.php">
    <img src="assets/honda-logo.png" width="132" height="96" alt="Honda">
    <span>Booking Service</span>
  </a>

  <nav aria-label="Menu utama">
    <?php foreach ($nav as $url => $label): ?>
      <a href="<?= $url ?>"
         class="<?= $cur === $url ? 'on' : '' ?>"
         <?= $cur === $url ? 'aria-current="page"' : '' ?>><?= $label ?></a>
    <?php endforeach; ?>
  </nav>
</header>

<main>
  <h1><?= e($title) ?></h1>

  <?php if ($f): ?>
    <div class="flash <?= $f[1] ?>"><?= e($f[0]) ?></div>
  <?php endif; ?>
