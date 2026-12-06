<?php

require_once __DIR__ . '/functions.php';


function status_stok($sisa_hari)
{
    $sisa = (int)$sisa_hari;

    if ($sisa <= 0) {
        return ['kode' => 'kedaluwarsa', 'label' => 'Kedaluwarsa',        'kelas' => 'danger',  'ikon' => 'bi-x-octagon-fill'];
    }
    if ($sisa <= 14) {
        return ['kode' => 'hampir',      'label' => 'Hampir Kedaluwarsa', 'kelas' => 'warning', 'ikon' => 'bi-exclamation-triangle-fill'];
    }
    return     ['kode' => 'aman',        'label' => 'Aman',               'kelas' => 'success', 'ikon' => 'bi-check-circle-fill'];
}


function badge_status($sisa_hari)
{
    $s = status_stok($sisa_hari);
    return '<span class="badge text-bg-' . $s['kelas'] . '">'
        . '<i class="bi ' . $s['ikon'] . ' me-1"></i>' . e($s['label']) . '</span>';
}


function label_sisa_hari($sisa_hari)
{
    $sisa = (int)$sisa_hari;

    if ($sisa < 0) {
        return 'Lewat ' . abs($sisa) . ' hari';
    }
    if ($sisa === 0) {
        return 'Hari ini';
    }
    return $sisa . ' hari lagi';
}


function format_tanggal($ymd)
{
    $waktu = strtotime((string)$ymd);
    return $waktu ? date('d/m/Y', $waktu) : '-';
}


function tanggal_valid($teks)
{
    $d = DateTime::createFromFormat('Y-m-d', (string)$teks);
    return $d !== false && $d->format('Y-m-d') === $teks;
}
