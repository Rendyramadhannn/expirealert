<?php

require_once __DIR__ . '/functions.php';

if (empty($_SESSION['id_user'])) {
    set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
    redirect('../login.php');
}
