<?php



if (session_status() === PHP_SESSION_NONE) {
    session_name('EXPIREALERT_SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}


function e($teks)
{
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}


function redirect($url)
{
    header('Location: ' . $url);
    exit;
}


function set_flash($tipe, $pesan)
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}


function tampil_alert($tipe, $pesan)
{
    $ikon = [
        'success' => 'bi-check-circle-fill',
        'danger'  => 'bi-x-octagon-fill',
        'warning' => 'bi-exclamation-triangle-fill',
        'info'    => 'bi-info-circle-fill',
    ];
    if (!isset($ikon[$tipe])) {
        $tipe = 'info';
    }

    echo '<div class="alert alert-' . $tipe . ' alert-dismissible fade show d-flex align-items-start gap-2" role="alert">';
    echo '<i class="bi ' . $ikon[$tipe] . ' mt-1"></i>';
    echo '<div class="flex-grow-1">' . e($pesan) . '</div>';
    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>';
    echo '</div>';
}


function tampil_flash()
{
    if (!empty($_SESSION['flash'])) {
        tampil_alert($_SESSION['flash']['tipe'], $_SESSION['flash']['pesan']);
        unset($_SESSION['flash']);
    }
}
