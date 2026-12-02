<?php
/** petugas/katalog.php - E-Catalog untuk petugas (FR-05). */
require_once __DIR__ . '/../includes/init.php';
wajib_petugas();

page_start('E-Catalog', 'katalog');
page_header('E-Catalog Buku', 'Telusuri koleksi dan cek ketersediaan stok.');
require __DIR__ . '/../includes/katalog_view.php';
page_end();
