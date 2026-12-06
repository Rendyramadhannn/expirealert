<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/stok_helper.php';


function info_aktivitas_riwayat($jenis)
{
    $peta = [
        'Masuk'         => ['kelas' => 'success', 'ikon' => 'bi-box-arrow-in-down'],
        'Terpakai'      => ['kelas' => 'primary', 'ikon' => 'bi-cart-check'],
        'Buang Expired' => ['kelas' => 'danger',  'ikon' => 'bi-x-octagon'],
    ];
    return $peta[$jenis] ?? ['kelas' => 'secondary', 'ikon' => 'bi-question-circle'];
}


function badge_aktivitas_riwayat($jenis)
{
    $i = info_aktivitas_riwayat($jenis);
    return '<span class="badge text-bg-' . $i['kelas'] . '">'
        . '<i class="bi ' . $i['ikon'] . ' me-1"></i>' . e($jenis) . '</span>';
}


function format_waktu_catat($waktu)
{
    $ts = strtotime((string)$waktu);
    return $ts ? date('d/m/Y H:i', $ts) : '-';
}




$q_mentah = $_GET['q'] ?? '';
$q        = is_string($q_mentah) ? trim($q_mentah) : '';

$jenis_opsi = [
    ''              => 'Semua Aktivitas',
    'Masuk'         => 'Masuk',
    'Terpakai'      => 'Terpakai',
    'Buang Expired' => 'Buang Expired',
];
$jenis = $_GET['jenis'] ?? '';
if (!is_string($jenis) || !array_key_exists($jenis, $jenis_opsi)) {
    $jenis = '';
}

$like        = '%' . addcslashes($q, '%_\\') . '%';
$daftar      = [];
$pesan_error = '';




try {


    $kondisi = ['(p.nama_produk LIKE :q1 OR s.kode_batch LIKE :q2)'];
    $param   = [':q1' => $like, ':q2' => $like];

    if ($jenis !== '') {
        $kondisi[]       = 'r.jenis_aktivitas = :jenis';
        $param[':jenis'] = $jenis;
    }

    $sql = 'SELECT r.id_riwayat, r.jenis_aktivitas, r.jumlah_perubahan, r.keterangan, r.waktu_catat,
                   s.kode_batch, p.nama_produk, p.satuan, u.nama AS nama_user
            FROM riwayat_stok r
            JOIN stok s   ON s.id_stok   = r.id_stok
            JOIN produk p ON p.id_produk = s.id_produk
            JOIN users u  ON u.id_user   = r.id_user
            WHERE ' . implode(' AND ', $kondisi) . '
            ORDER BY r.waktu_catat DESC, r.id_riwayat DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($param);
    $daftar = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('[ExpireAlert] riwayat.php (read): ' . $e->getMessage());
    $pesan_error = 'Gagal memuat riwayat stok.' . ($app_debug ? ' Detail: ' . $e->getMessage() : '');
}


$ringkas_filter = [];
if ($q !== '') {
    $ringkas_filter[] = 'Pencarian: "' . $q . '"';
}
if ($jenis !== '') {
    $ringkas_filter[] = 'Aktivitas: ' . $jenis;
}
$teks_filter = empty($ringkas_filter) ? 'Semua data' : implode(' | ', $ringkas_filter);

$page_title = 'Riwayat Stok';
include __DIR__ . '/../includes/header.php';

if ($pesan_error !== '') {
    tampil_alert('danger', $pesan_error);
}
?>

<style>
    @page {
        size: A4 landscape;
        margin: 12mm;
    }

    @media print {


        .sidebar,
        .sidebar-backdrop,
        .topbar,
        .app-footer,
        .alert {
            display: none !important;
        }


        .main-wrapper {
            margin-left: 0 !important;
            min-height: 0 !important;
        }

        .content {
            padding: 0 !important;
        }

        body {
            background: #fff !important;
        }

        .card {
            border: 0 !important;
            box-shadow: none !important;
        }

        .card-header {
            background: #fff !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
        }

        .table-responsive {
            overflow: visible !important;
        }

        .table {
            font-size: 11px;
        }

        thead {
            display: table-header-group;

        }

        tr {
            break-inside: avoid;
        }


        .badge {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>
<div class="d-none d-print-block mb-3">
    <h2 class="h4 mb-1">Laporan Riwayat Stok &mdash; ExpireAlert</h2>
    <div class="small">Dicetak: <?= e(date('d/m/Y H:i')) ?> WIB oleh <?= e($_SESSION['nama'] ?? 'Pengguna') ?></div>
    <div class="small">Filter: <?= e($teks_filter) ?></div>
    <hr class="mt-2">
</div>
<div class="d-print-none d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <form method="get" action="riwayat.php" class="d-flex flex-wrap gap-2 flex-grow-1" style="max-width: 720px;" role="search">
        <div class="input-group" style="max-width: 360px;">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="search" name="q" class="form-control" value="<?= e($q) ?>"
                placeholder="Cari nama produk atau kode batch...">
        </div>
        <select name="jenis" class="form-select w-auto" onchange="this.form.submit()" aria-label="Filter jenis aktivitas">
            <?php foreach ($jenis_opsi as $nilai => $teks): ?>
                <option value="<?= e($nilai) ?>" <?= $nilai === $jenis ? 'selected' : '' ?>><?= e($teks) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-success">Cari</button>
        <?php if ($q !== '' || $jenis !== ''): ?>
            <a href="riwayat.php" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <button type="button" class="btn btn-outline-dark" onclick="window.print()" <?= empty($daftar) ? 'disabled' : '' ?>>
        <i class="bi bi-printer me-1"></i> Cetak Laporan
    </button>
</div>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-clock-history me-1"></i> Log Mutasi Stok (terbaru di atas)</span>
        <small class="text-muted">
            <?= count($daftar) ?> catatan<?= $q !== '' ? ' untuk pencarian "' . e($q) . '"' : '' ?>
        </small>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Waktu</th>
                    <th>Produk</th>
                    <th>Kode Batch</th>
                    <th>Aktivitas</th>
                    <th>Jumlah</th>
                    <th>Keterangan</th>
                    <th>Dicatat Oleh</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            <?= ($q !== '' || $jenis !== '') ? 'Tidak ada catatan yang cocok dengan pencarian/filter Anda.' : 'Belum ada riwayat stok.' ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1;
                    foreach ($daftar as $row):
                        $info  = info_aktivitas_riwayat($row['jenis_aktivitas']);
                        $tanda = ($row['jenis_aktivitas'] === 'Masuk') ? '+' : '-';
                    ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td class="text-nowrap"><?= e(format_waktu_catat($row['waktu_catat'])) ?></td>
                            <td class="fw-semibold"><?= e($row['nama_produk']) ?></td>
                            <td><code><?= e($row['kode_batch']) ?></code></td>
                            <td><?= badge_aktivitas_riwayat($row['jenis_aktivitas']) ?></td>
                            <td class="fw-semibold text-nowrap text-<?= e($info['kelas']) ?>">
                                <?= e($tanda . number_format((int)$row['jumlah_perubahan'], 0, ',', '.')) ?>
                                <?= e($row['satuan']) ?>
                            </td>
                            <td><?= ($row['keterangan'] !== null && $row['keterangan'] !== '') ? e($row['keterangan']) : '<span class="text-muted">-</span>' ?></td>
                            <td class="text-nowrap"><?= e($row['nama_user']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>