<?php
/** logout.php - akhiri sesi lalu kembali ke halaman login. */
require_once __DIR__ . '/includes/init.php';

akhiri_sesi();
session_start();                                   // sesi baru hanya untuk pesan flash
set_flash('success', 'Anda telah logout.');
redirect('login.php');
