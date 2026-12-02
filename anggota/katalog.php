<?php
/** anggota/katalog.php - E-Catalog / Cari buku untuk anggota (FR-05). */
require_once __DIR__ . '/../includes/init.php';
wajib_anggota();

page_start('Cari Buku', 'katalog');
page_header('Cari Buku', 'Cari buku dan lihat ketersediaan stok. Peminjaman dilakukan di meja petugas perpustakaan.');
require __DIR__ . '/../includes/katalog_view.php';
page_end();
