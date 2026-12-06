<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/stok_helper.php';


$rentang_opsi = [
    3  => '3 Hari ke Depan',
    7  => '7 Hari ke Depan',
    14 => '14 Hari ke Depan',
    30 => '30 Hari ke Depan',
];
$rentang = (int)($_GET['rentang'] ?? 7);
if (!isset($rentang_opsi[$rentang])) {
    $rentang = 7;
}

$total_produk    = 0;
$jml_aman        = 0;
$jml_hampir      = 0;
$jml_kedaluwarsa = 0;
$daftar          = [];
$pesan_error     = '';

try {

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM produk');
    $stmt->execute();
    $total_produk = (int)$stmt->fetchColumn();



    $stmt = $pdo->prepare(
        'SELECT
            SUM(CASE WHEN DATEDIFF(tanggal_kedaluwarsa, CURDATE()) > 14 THEN 1 ELSE 0 END)              AS aman,
            SUM(CASE WHEN DATEDIFF(tanggal_kedaluwarsa, CURDATE()) BETWEEN 1 AND 14 THEN 1 ELSE 0 END)  AS hampir,
            SUM(CASE WHEN DATEDIFF(tanggal_kedaluwarsa, CURDATE()) <= 0 THEN 1 ELSE 0 END)              AS kedaluwarsa
         FROM stok
         WHERE jumlah > 0'
    );
    $stmt->execute();
    $stat = $stmt->fetch();
    $jml_aman        = (int)($stat['aman'] ?? 0);
    $jml_hampir      = (int)($stat['hampir'] ?? 0);
    $jml_kedaluwarsa = (int)($stat['kedaluwarsa'] ?? 0);





    $stmt = $pdo->prepare(
        'SELECT s.id_stok, s.kode_batch, s.jumlah, s.tanggal_kedaluwarsa,
                DATEDIFF(s.tanggal_kedaluwarsa, CURDATE()) AS sisa_hari,
                p.nama_produk, p.satuan, k.nama_kategori
         FROM stok s
         JOIN produk p   ON p.id_produk   = s.id_produk
         JOIN kategori k ON k.id_kategori = p.id_kategori
         WHERE s.jumlah > 0
           AND DATEDIFF(s.tanggal_kedaluwarsa, CURDATE()) <= :rentang
         ORDER BY s.tanggal_kedaluwarsa ASC, s.id_stok ASC'
    );
    $stmt->bindValue(':rentang', $rentang, PDO::PARAM_INT);
    $stmt->execute();
    $daftar = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('[ExpireAlert] dashboard.php: ' . $e->getMessage());
    $pesan_error = 'Gagal memuat data dashboard.' . ($app_debug ? ' Detail: ' . $e->getMessage() : '');
}


$kartu = [
    ['judul' => 'Total Produk',        'nilai' => $total_produk,    'ikon' => 'bi-box-seam',      'warna' => 'primary', 'ket' => 'produk terdaftar',      'link' => 'produk.php'],
    ['judul' => 'Stok Aman',           'nilai' => $jml_aman,        'ikon' => 'bi-shield-check',  'warna' => 'success', 'ket' => 'batch, sisa lebih dari 14 hari', 'link' => 'stok.php?status=aman'],
    ['judul' => 'Hampir Kedaluwarsa',  'nilai' => $jml_hampir,      'ikon' => 'bi-hourglass-split', 'warna' => 'warning', 'ket' => 'batch, sisa 1–14 hari',  'link' => 'stok.php?status=hampir'],
    ['judul' => 'Sudah Kedaluwarsa',   'nilai' => $jml_kedaluwarsa, 'ikon' => 'bi-x-octagon',     'warna' => 'danger',  'ket' => 'batch, sisa 0 hari atau kurang', 'link' => 'stok.php?status=kedaluwarsa'],
];

$page_title = 'Dashboard';
include __DIR__ . '/../includes/header.php';

if ($pesan_error !== '') {
    tampil_alert('danger', $pesan_error);
}
?>

<div class="mb-4">
    <h2 class="h5 fw-bold mb-1">Halo, <?= e($_SESSION['nama']) ?>!</h2>
    <p class="text-muted mb-0">
        Ringkasan stok per <?= e(date('d/m/Y')) ?> &mdash; metode FEFO (First Expired, First Out).
    </p>
</div>
<div class="row g-3 mb-4">
    <?php foreach ($kartu as $k): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 border-start border-4 border-<?= e($k['warna']) ?> shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-<?= e($k['warna']) ?>-subtle text-<?= e($k['warna']) ?>-emphasis d-grid flex-shrink-0"
                        style="width: 52px; height: 52px; place-items: center; font-size: 1.5rem;">
                        <i class="bi <?= e($k['ikon']) ?>"></i>
                    </div>
                    <div>
                        <div class="text-muted small"><?= e($k['judul']) ?></div>
                        <div class="fs-2 fw-bold lh-1"><?= (int)$k['nilai'] ?></div>
                        <a href="<?= e($k['link']) ?>" class="stretched-link small text-decoration-none">
                            <?= e($k['ket']) ?> <i class="bi bi-arrow-right-short"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-bell-fill text-warning me-1"></i> Notifikasi Kedaluwarsa</span>

        <form method="get" action="dashboard.php" class="d-flex align-items-center gap-2">
            <label for="rentang" class="small text-muted mb-0">Tampilkan:</label>
            <select id="rentang" name="rentang" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                <?php foreach ($rentang_opsi as $nilai => $teks): ?>
                    <option value="<?= (int)$nilai ?>" <?= $nilai === $rentang ? 'selected' : '' ?>><?= e($teks) ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button type="submit" class="btn btn-sm btn-success">Terapkan</button></noscript>
        </form>
    </div>

    <div class="card-body py-2 small text-muted border-bottom">
        Menampilkan <strong><?= count($daftar) ?></strong> batch yang sudah kedaluwarsa atau akan kedaluwarsa
        dalam <?= (int)$rentang ?> hari ke depan. Urutan FEFO: tanggal kedaluwarsa terdekat di atas.
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 60px;">No</th>
                    <th>Produk</th>
                    <th>Kode Batch</th>
                    <th>Jumlah</th>
                    <th>Tgl Kedaluwarsa</th>
                    <th>Sisa Hari</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-success py-4">
                            <i class="bi bi-check-circle-fill me-1"></i>
                            Tidak ada batch yang kedaluwarsa dalam <?= (int)$rentang ?> hari ke depan.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1;
                    foreach ($daftar as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($row['nama_produk']) ?></div>
                                <small class="text-muted"><?= e($row['nama_kategori']) ?></small>
                            </td>
                            <td><code><?= e($row['kode_batch']) ?></code></td>
                            <td><?= e(number_format((int)$row['jumlah'], 0, ',', '.')) ?> <?= e($row['satuan']) ?></td>
                            <td><?= e(format_tanggal($row['tanggal_kedaluwarsa'])) ?></td>
                            <td class="fw-semibold"><?= e(label_sisa_hari($row['sisa_hari'])) ?></td>
                            <td><?= badge_status($row['sisa_hari']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white text-end">
        <a href="stok.php" class="btn btn-sm btn-outline-success">
            Kelola semua stok <i class="bi bi-arrow-right-short"></i>
        </a>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>