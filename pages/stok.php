<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/stok_helper.php';

function validasi_batch(int $id_produk, string $kode, int $jumlah, string $tgl_masuk, string $tgl_exp, int $jumlah_min = 1)

{
    if ($id_produk === false || $id_produk < 1) {
        return 'Silakan pilih produk.';
    }
    if ($kode === '') {
        return 'Kode batch wajib diisi.';
    }
    if (strlen($kode) > 50) {
        return 'Kode batch maksimal 50 karakter.';
    }
    if ($jumlah === false || $jumlah < $jumlah_min || $jumlah > 1000000) {
        return 'Jumlah harus berupa angka bulat antara ' . $jumlah_min . ' dan 1.000.000.';
    }
    if (!tanggal_valid($tgl_masuk)) {
        return 'Tanggal masuk tidak valid.';
    }
    if (!tanggal_valid($tgl_exp)) {
        return 'Tanggal kedaluwarsa tidak valid.';
    }
    if ($tgl_exp < $tgl_masuk) {
        return 'Tanggal kedaluwarsa tidak boleh lebih awal dari tanggal masuk.';
    }
    return '';
}





if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {

        if ($aksi === 'tambah') {
            $id_produk = filter_var($_POST['id_produk'] ?? '', FILTER_VALIDATE_INT);
            $kode      = trim($_POST['kode_batch'] ?? '');
            $jumlah    = filter_var($_POST['jumlah'] ?? '', FILTER_VALIDATE_INT);
            $tgl_masuk = trim($_POST['tanggal_masuk'] ?? '');
            $tgl_exp   = trim($_POST['tanggal_kedaluwarsa'] ?? '');

            $err = validasi_batch($id_produk, $kode, $jumlah, $tgl_masuk, $tgl_exp);

            if ($err !== '') {
                set_flash('danger', $err);
            } else {
                $pdo->beginTransaction();


                $stmt = $pdo->prepare(
                    'INSERT INTO stok (id_produk, kode_batch, jumlah, tanggal_masuk, tanggal_kedaluwarsa)
                     VALUES (:id_produk, :kode, :jumlah, :masuk, :exp)'
                );
                $stmt->execute([
                    ':id_produk' => $id_produk,
                    ':kode'      => $kode,
                    ':jumlah'    => $jumlah,
                    ':masuk'     => $tgl_masuk,
                    ':exp'       => $tgl_exp,
                ]);
                $id_stok = (int)$pdo->lastInsertId();


                $log = $pdo->prepare(
                    'INSERT INTO riwayat_stok (id_stok, id_user, jenis_aktivitas, jumlah_perubahan, keterangan)
                     VALUES (:id_stok, :id_user, :jenis, :jumlah, :ket)'
                );
                $log->execute([
                    ':id_stok' => $id_stok,
                    ':id_user' => (int)$_SESSION['id_user'],
                    ':jenis'   => 'Masuk',
                    ':jumlah'  => $jumlah,
                    ':ket'     => 'Stok awal batch ' . $kode,
                ]);


                $pdo->commit();
                set_flash('success', 'Batch "' . $kode . '" berhasil ditambahkan dan tercatat di riwayat stok (Masuk ' . number_format($jumlah, 0, ',', '.') . ').');
            }
        } elseif ($aksi === 'ubah') {
            $id        = filter_var($_POST['id_stok'] ?? '', FILTER_VALIDATE_INT);
            $id_produk = filter_var($_POST['id_produk'] ?? '', FILTER_VALIDATE_INT);
            $kode      = trim($_POST['kode_batch'] ?? '');
            $jumlah    = filter_var($_POST['jumlah'] ?? '', FILTER_VALIDATE_INT);
            $tgl_masuk = trim($_POST['tanggal_masuk'] ?? '');
            $tgl_exp   = trim($_POST['tanggal_kedaluwarsa'] ?? '');


            $err = validasi_batch($id_produk, $kode, $jumlah, $tgl_masuk, $tgl_exp, 0);

            if ($id === false || $id < 1) {
                set_flash('danger', 'Data batch tidak valid.');
            } elseif ($err !== '') {
                set_flash('danger', $err);
            } else {
                $pdo->beginTransaction();


                $cur = $pdo->prepare('SELECT jumlah FROM stok WHERE id_stok = :id FOR UPDATE');
                $cur->execute([':id' => $id]);
                $jumlah_lama = $cur->fetchColumn();

                if ($jumlah_lama === false) {
                    $pdo->rollBack();
                    set_flash('danger', 'Batch tidak ditemukan (mungkin sudah dihapus).');
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE stok
                         SET id_produk = :id_produk, kode_batch = :kode, jumlah = :jumlah,
                             tanggal_masuk = :masuk, tanggal_kedaluwarsa = :exp
                         WHERE id_stok = :id'
                    );
                    $stmt->execute([
                        ':id_produk' => $id_produk,
                        ':kode'      => $kode,
                        ':jumlah'    => $jumlah,
                        ':masuk'     => $tgl_masuk,
                        ':exp'       => $tgl_exp,
                        ':id'        => $id,
                    ]);


                    $selisih = $jumlah - (int)$jumlah_lama;
                    if ($selisih !== 0) {
                        $log = $pdo->prepare(
                            'INSERT INTO riwayat_stok (id_stok, id_user, jenis_aktivitas, jumlah_perubahan, keterangan)
                             VALUES (:id_stok, :id_user, :jenis, :jumlah, :ket)'
                        );
                        $log->execute([
                            ':id_stok' => $id,
                            ':id_user' => (int)$_SESSION['id_user'],
                            ':jenis'   => ($selisih > 0 ? 'Masuk' : 'Terpakai'),
                            ':jumlah'  => abs($selisih),
                            ':ket'     => 'Koreksi jumlah lewat edit batch ' . $kode . ' (' . (int)$jumlah_lama . ' menjadi ' . $jumlah . ')',
                        ]);
                    }

                    $pdo->commit();
                    $pesan = 'Batch "' . $kode . '" berhasil diperbarui.';
                    if ($selisih !== 0) {
                        $pesan .= ' Perubahan jumlah (' . ($selisih > 0 ? '+' : '-') . abs($selisih) . ') tercatat di riwayat stok.';
                    }
                    set_flash('success', $pesan);
                }
            }
        } elseif ($aksi === 'gunakan' || $aksi === 'buang') {
            $jenis    = ($aksi === 'gunakan') ? 'Terpakai' : 'Buang Expired';
            $id       = filter_var($_POST['id_stok'] ?? '', FILTER_VALIDATE_INT);
            $jumlah   = filter_var($_POST['jumlah_perubahan'] ?? '', FILTER_VALIDATE_INT);
            $ket_post = $_POST['keterangan'] ?? '';
            $ket      = is_string($ket_post) ? trim($ket_post) : '';


            if ($id === false || $id < 1) {
                set_flash('danger', 'Data batch tidak valid.');
            } elseif ($jumlah === false || $jumlah < 1) {
                set_flash('danger', 'Jumlah harus berupa angka bulat lebih dari 0.');
            } elseif (mb_strlen($ket, 'UTF-8') > 255) {
                set_flash('danger', 'Keterangan maksimal 255 karakter.');
            } else {
                $pdo->beginTransaction();




                $cur = $pdo->prepare(
                    'SELECT s.kode_batch, s.jumlah,
                            (SELECT p.satuan FROM produk p WHERE p.id_produk = s.id_produk) AS satuan
                     FROM stok s
                     WHERE s.id_stok = :id
                     FOR UPDATE'
                );
                $cur->execute([':id' => $id]);
                $batch = $cur->fetch();

                if (!$batch) {
                    $pdo->rollBack();
                    set_flash('danger', 'Batch tidak ditemukan (mungkin sudah dihapus).');
                } elseif ($jumlah > (int)$batch['jumlah']) {

                    $pdo->rollBack();
                    set_flash('danger', 'Jumlah melebihi stok tersedia. Batch "' . $batch['kode_batch'] . '" hanya tersisa '
                        . number_format((int)$batch['jumlah'], 0, ',', '.') . ' ' . $batch['satuan'] . '.');
                } else {

                    $upd = $pdo->prepare(
                        'UPDATE stok SET jumlah = jumlah - :kurang
                         WHERE id_stok = :id AND jumlah >= :minimal'
                    );
                    $upd->execute([':kurang' => $jumlah, ':id' => $id, ':minimal' => $jumlah]);

                    if ($upd->rowCount() !== 1) {
                        $pdo->rollBack();
                        set_flash('danger', 'Stok batch berubah saat diproses. Silakan coba lagi.');
                    } else {

                        $log = $pdo->prepare(
                            'INSERT INTO riwayat_stok (id_stok, id_user, jenis_aktivitas, jumlah_perubahan, keterangan)
                             VALUES (:id_stok, :id_user, :jenis, :jumlah, :ket)'
                        );
                        $log->execute([
                            ':id_stok' => $id,
                            ':id_user' => (int)$_SESSION['id_user'],
                            ':jenis'   => $jenis,
                            ':jumlah'  => $jumlah,
                            ':ket'     => ($ket !== '' ? $ket : null),
                        ]);


                        $pdo->commit();

                        $sisa  = (int)$batch['jumlah'] - $jumlah;
                        $pesan = ($aksi === 'gunakan' ? 'Pemakaian ' : 'Pembuangan expired ')
                            . number_format($jumlah, 0, ',', '.') . ' ' . $batch['satuan']
                            . ' dari batch "' . $batch['kode_batch'] . '" berhasil dicatat (' . $jenis . ').';
                        $pesan .= ($sisa > 0)
                            ? ' Sisa stok: ' . number_format($sisa, 0, ',', '.') . ' ' . $batch['satuan'] . '.'
                            : ' Stok batch ini sekarang habis (data batch tetap disimpan agar riwayat terjaga).';
                        set_flash('success', $pesan);
                    }
                }
            }
        } elseif ($aksi === 'hapus') {
            $id = filter_var($_POST['id_stok'] ?? '', FILTER_VALIDATE_INT);

            if ($id === false || $id < 1) {
                set_flash('danger', 'Data batch tidak valid.');
            } else {

                $stmt = $pdo->prepare(
                    'SELECT s.kode_batch, p.nama_produk,
                            (SELECT COUNT(*) FROM riwayat_stok r WHERE r.id_stok = s.id_stok) AS jumlah_riwayat
                     FROM stok s JOIN produk p ON p.id_produk = s.id_produk
                     WHERE s.id_stok = :id'
                );
                $stmt->execute([':id' => $id]);
                $data = $stmt->fetch();

                if (!$data) {
                    set_flash('danger', 'Batch tidak ditemukan (mungkin sudah dihapus).');
                } else {
                    $del = $pdo->prepare('DELETE FROM stok WHERE id_stok = :id');
                    $del->execute([':id' => $id]);

                    $pesan = 'Batch "' . $data['kode_batch'] . '" (' . $data['nama_produk'] . ') berhasil dihapus.';
                    if ((int)$data['jumlah_riwayat'] > 0) {
                        $pesan .= ' ' . (int)$data['jumlah_riwayat'] . ' catatan riwayatnya ikut terhapus.';
                    }
                    set_flash('success', $pesan);
                }
            }
        }
    } catch (PDOException $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $kode_error = isset($e->errorInfo[1]) ? (int)$e->errorInfo[1] : 0;
        if ($kode_error === 1062) {

            set_flash('danger', 'Kode batch sudah dipakai untuk produk tersebut. Gunakan kode lain.');
        } elseif ($kode_error === 1452) {

            set_flash('danger', 'Produk yang dipilih tidak valid atau sudah dihapus.');
        } else {
            error_log('[ExpireAlert] stok.php: ' . $e->getMessage());
            set_flash('danger', 'Terjadi kesalahan pada database. Tidak ada perubahan yang disimpan.' . ($app_debug ? ' Detail: ' . $e->getMessage() : ''));
        }
    }

    redirect('stok.php');
}




$q      = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
if (!in_array($status, ['aman', 'hampir', 'kedaluwarsa', 'habis'], true)) {
    $status = '';
}
$like         = '%' . addcslashes($q, '%_\\') . '%';
$daftar       = [];
$produk_list  = [];
$pesan_error  = '';

try {

    $stmt = $pdo->prepare(
        'SELECT p.id_produk, p.nama_produk, p.satuan, k.nama_kategori
         FROM produk p JOIN kategori k ON k.id_kategori = p.id_kategori
         ORDER BY p.nama_produk ASC'
    );
    $stmt->execute();
    $produk_list = $stmt->fetchAll();


    $kondisi = ['(p.nama_produk LIKE :q1 OR s.kode_batch LIKE :q2 OR k.nama_kategori LIKE :q3)'];


    if ($status === 'aman') {
        $kondisi[] = 's.jumlah > 0';
        $kondisi[] = 'DATEDIFF(s.tanggal_kedaluwarsa, CURDATE()) > 14';
    } elseif ($status === 'hampir') {
        $kondisi[] = 's.jumlah > 0';
        $kondisi[] = 'DATEDIFF(s.tanggal_kedaluwarsa, CURDATE()) BETWEEN 1 AND 14';
    } elseif ($status === 'kedaluwarsa') {
        $kondisi[] = 's.jumlah > 0';
        $kondisi[] = 'DATEDIFF(s.tanggal_kedaluwarsa, CURDATE()) <= 0';
    } elseif ($status === 'habis') {
        $kondisi[] = 's.jumlah = 0';
    }

    $sql = 'SELECT s.id_stok, s.id_produk, s.kode_batch, s.jumlah, s.tanggal_masuk, s.tanggal_kedaluwarsa,
                   DATEDIFF(s.tanggal_kedaluwarsa, CURDATE()) AS sisa_hari,
                   p.nama_produk, p.satuan, k.nama_kategori
            FROM stok s
            JOIN produk p   ON p.id_produk   = s.id_produk
            JOIN kategori k ON k.id_kategori = p.id_kategori
            WHERE ' . implode(' AND ', $kondisi) . '
            ORDER BY (s.jumlah = 0) ASC, s.tanggal_kedaluwarsa ASC, s.id_stok ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':q1' => $like, ':q2' => $like, ':q3' => $like]);
    $daftar = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('[ExpireAlert] stok.php (read): ' . $e->getMessage());
    $pesan_error = 'Gagal memuat data stok.' . ($app_debug ? ' Detail: ' . $e->getMessage() : '');
}


$ada_produk   = !empty($produk_list);
$opsi_produk  = '';
foreach ($produk_list as $p) {
    $opsi_produk .= '<option value="' . (int)$p['id_produk'] . '" data-satuan="' . e($p['satuan']) . '">'
        . e($p['nama_produk']) . ' &mdash; ' . e($p['nama_kategori']) . '</option>';
}

$status_opsi = [
    ''            => 'Semua Status',
    'aman'        => 'Aman',
    'hampir'      => 'Hampir Kedaluwarsa',
    'kedaluwarsa' => 'Kedaluwarsa',
    'habis'       => 'Stok Habis',
];

$page_title = 'Monitoring Stok & Expired';
include __DIR__ . '/../includes/header.php';

if ($pesan_error !== '') {
    tampil_alert('danger', $pesan_error);
}
if (!$ada_produk && $pesan_error === '') {
    tampil_alert('warning', 'Belum ada produk. Tambahkan produk terlebih dahulu di menu Data Produk sebelum menambah batch stok.');
}
?><div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <form method="get" action="stok.php" class="d-flex flex-wrap gap-2 flex-grow-1" style="max-width: 720px;" role="search">
        <div class="input-group" style="max-width: 360px;">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="search" name="q" class="form-control" value="<?= e($q) ?>"
                placeholder="Cari produk, kategori, atau kode batch...">
        </div>
        <select name="status" class="form-select w-auto" onchange="this.form.submit()" aria-label="Filter status">
            <?php foreach ($status_opsi as $nilai => $teks): ?>
                <option value="<?= e($nilai) ?>" <?= $nilai === $status ? 'selected' : '' ?>><?= e($teks) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-success">Cari</button>
        <?php if ($q !== '' || $status !== ''): ?>
            <a href="stok.php" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalTambah"
        <?= $ada_produk ? '' : 'disabled' ?>>
        <i class="bi bi-plus-lg me-1"></i> Tambah Batch Stok
    </button>
</div>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-hourglass-split me-1"></i> Daftar Batch Stok (urut FEFO)</span>
        <small class="text-muted">
            <?= count($daftar) ?> batch<?= $q !== '' ? ' untuk pencarian "' . e($q) . '"' : '' ?>
        </small>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Produk</th>
                    <th>Kode Batch</th>
                    <th>Jumlah</th>
                    <th>Tgl Masuk</th>
                    <th>Tgl Kedaluwarsa</th>
                    <th>Sisa Hari</th>
                    <th>Status</th>
                    <th class="text-end" style="width: 210px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar)): ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">
                            <?= ($q !== '' || $status !== '') ? 'Tidak ada batch yang cocok dengan pencarian/filter Anda.' : 'Belum ada data batch stok.' ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1;
                    foreach ($daftar as $row):
                        $habis = ((int)$row['jumlah'] === 0);
                    ?>
                        <tr<?= $habis ? ' class="text-muted"' : '' ?>>
                            <td><?= $no++ ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($row['nama_produk']) ?></div>
                                <small class="text-muted"><?= e($row['nama_kategori']) ?></small>
                            </td>
                            <td><code><?= e($row['kode_batch']) ?></code></td>
                            <td><?= e(number_format((int)$row['jumlah'], 0, ',', '.')) ?> <?= e($row['satuan']) ?></td>
                            <td class="text-muted"><?= e(format_tanggal($row['tanggal_masuk'])) ?></td>
                            <td><?= e(format_tanggal($row['tanggal_kedaluwarsa'])) ?></td>
                            <td class="fw-semibold text-nowrap"><?= e(label_sisa_hari($row['sisa_hari'])) ?></td>
                            <td>
                                <?php if ($habis): ?>
                                    <span class="badge text-bg-secondary"><i class="bi bi-inbox me-1"></i>Stok Habis</span>
                                <?php else: ?>
                                    <?= badge_status($row['sisa_hari']) ?>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-column align-items-end gap-1">
                                    <?php if (!$habis): ?> <div class="d-flex gap-1 text-nowrap">
                                            <button type="button" class="btn btn-sm btn-primary"
                                                data-bs-toggle="modal" data-bs-target="#modalMutasi"
                                                data-aksi="gunakan"
                                                data-id="<?= (int)$row['id_stok'] ?>"
                                                data-kode="<?= e($row['kode_batch']) ?>"
                                                data-produk-nama="<?= e($row['nama_produk']) ?>"
                                                data-jumlah="<?= (int)$row['jumlah'] ?>"
                                                data-satuan="<?= e($row['satuan']) ?>">
                                                <i class="bi bi-cart-check"></i> Gunakan
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger"
                                                data-bs-toggle="modal" data-bs-target="#modalMutasi"
                                                data-aksi="buang"
                                                data-id="<?= (int)$row['id_stok'] ?>"
                                                data-kode="<?= e($row['kode_batch']) ?>"
                                                data-produk-nama="<?= e($row['nama_produk']) ?>"
                                                data-jumlah="<?= (int)$row['jumlah'] ?>"
                                                data-satuan="<?= e($row['satuan']) ?>">
                                                <i class="bi bi-x-octagon"></i> Buang (Expired)
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                    <div class="d-flex gap-1 text-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal" data-bs-target="#modalUbah"
                                            data-id="<?= (int)$row['id_stok'] ?>"
                                            data-produk="<?= (int)$row['id_produk'] ?>"
                                            data-kode="<?= e($row['kode_batch']) ?>"
                                            data-jumlah="<?= (int)$row['jumlah'] ?>"
                                            data-masuk="<?= e($row['tanggal_masuk']) ?>"
                                            data-exp="<?= e($row['tanggal_kedaluwarsa']) ?>">
                                            <i class="bi bi-pencil-square"></i> Ubah
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                            data-bs-toggle="modal" data-bs-target="#modalHapus"
                                            data-id="<?= (int)$row['id_stok'] ?>"
                                            data-kode="<?= e($row['kode_batch']) ?>"
                                            data-produk-nama="<?= e($row['nama_produk']) ?>">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    </div>
                                </div>
                            </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="modal fade" id="modalTambah" tabindex="-1" aria-labelledby="judulTambah" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="stok.php" class="modal-content">
            <input type="hidden" name="aksi" value="tambah">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="judulTambah"><i class="bi bi-plus-circle me-1"></i> Tambah Batch Stok</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="tambahProduk" class="form-label">Produk <span class="text-danger">*</span></label>
                    <select class="form-select" id="tambahProduk" name="id_produk" required>
                        <option value="" selected disabled>-- Pilih produk --</option>
                        <?= $opsi_produk ?>
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label for="tambahKode" class="form-label">Kode Batch <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="tambahKode" name="kode_batch" maxlength="50"
                            placeholder="contoh: ROTI-003" required>
                    </div>
                    <div class="col-sm-6">
                        <label for="tambahJumlah" class="form-label">Jumlah <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="tambahJumlah" name="jumlah" min="1" max="1000000" step="1" required>
                            <span class="input-group-text" id="tambahSatuan">satuan</span>
                        </div>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label for="tambahMasuk" class="form-label">Tanggal Masuk <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="tambahMasuk" name="tanggal_masuk"
                            value="<?= e(date('Y-m-d')) ?>" required>
                    </div>
                    <div class="col-sm-6">
                        <label for="tambahExp" class="form-label">Tanggal Kedaluwarsa <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="tambahExp" name="tanggal_kedaluwarsa" required>
                    </div>
                </div>
                <div class="form-text mt-3">
                    <i class="bi bi-info-circle me-1"></i>Penyimpanan batch otomatis dicatat sebagai aktivitas <strong>Masuk</strong> di Riwayat Stok.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>
<div class="modal fade" id="modalUbah" tabindex="-1" aria-labelledby="judulUbah" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="stok.php" class="modal-content">
            <input type="hidden" name="aksi" value="ubah">
            <input type="hidden" name="id_stok" id="ubahId">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="judulUbah"><i class="bi bi-pencil-square me-1"></i> Ubah Batch Stok</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="ubahProduk" class="form-label">Produk <span class="text-danger">*</span></label>
                    <select class="form-select" id="ubahProduk" name="id_produk" required>
                        <option value="" disabled>-- Pilih produk --</option>
                        <?= $opsi_produk ?>
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label for="ubahKode" class="form-label">Kode Batch <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="ubahKode" name="kode_batch" maxlength="50" required>
                    </div>
                    <div class="col-sm-6">
                        <label for="ubahJumlah" class="form-label">Jumlah <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="ubahJumlah" name="jumlah" min="0" max="1000000" step="1" required>
                            <span class="input-group-text" id="ubahSatuan">satuan</span>
                        </div>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label for="ubahMasuk" class="form-label">Tanggal Masuk <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="ubahMasuk" name="tanggal_masuk" required>
                    </div>
                    <div class="col-sm-6">
                        <label for="ubahExp" class="form-label">Tanggal Kedaluwarsa <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="ubahExp" name="tanggal_kedaluwarsa" required>
                    </div>
                </div>
                <div class="form-text mt-3">
                    <i class="bi bi-info-circle me-1"></i>Jika jumlah diubah, selisihnya otomatis dicatat di Riwayat Stok. Untuk pemakaian atau pembuangan, gunakan tombol <strong>Gunakan</strong> / <strong>Buang (Expired)</strong> agar keterangannya tercatat.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<div class="modal fade" id="modalMutasi" tabindex="-1" aria-labelledby="judulMutasi" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="stok.php" class="modal-content">
            <input type="hidden" name="aksi" id="mutasiAksi" value="gunakan">
            <input type="hidden" name="id_stok" id="mutasiId">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="judulMutasi"><i class="bi me-1" id="mutasiIkon"></i><span id="mutasiJudul">Gunakan Stok</span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="border rounded bg-light p-3 mb-3">
                    <div class="fw-semibold" id="mutasiProduk"></div>
                    <div class="small text-muted">
                        Batch <code id="mutasiKode"></code> &middot; Stok tersedia: <strong id="mutasiTersedia"></strong>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="mutasiJumlah" class="form-label">Jumlah yang <span id="mutasiLabelJenis">digunakan</span> <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="number" class="form-control" id="mutasiJumlah" name="jumlah_perubahan" min="1" step="1" required>
                        <span class="input-group-text" id="mutasiSatuan">satuan</span>
                        <button type="button" class="btn btn-outline-secondary" id="mutasiSemua" title="Isi dengan seluruh stok tersedia">Semua</button>
                    </div>
                    <div class="form-text">Tidak boleh melebihi stok tersedia.</div>
                </div>
                <div class="mb-0">
                    <label for="mutasiKet" class="form-label">Keterangan <span class="text-muted fw-normal">(opsional)</span></label>
                    <input type="text" class="form-control" id="mutasiKet" name="keterangan" maxlength="255">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" id="mutasiSubmit"><i class="bi bi-check-lg me-1"></i><span id="mutasiSubmitTeks">Simpan</span></button>
            </div>
        </form>
    </div>
</div>
<div class="modal fade" id="modalHapus" tabindex="-1" aria-labelledby="judulHapus" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="stok.php" class="modal-content">
            <input type="hidden" name="aksi" value="hapus">
            <input type="hidden" name="id_stok" id="hapusId">
            <div class="modal-header">
                <h2 class="modal-title fs-5 text-danger" id="judulHapus"><i class="bi bi-exclamation-triangle-fill me-1"></i> Hapus Batch Stok</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Yakin ingin menghapus batch <strong id="hapusKode"></strong> milik produk <strong id="hapusProduk"></strong>?</p>
                <div class="alert alert-warning mb-0">
                    Catatan riwayat stok milik batch ini juga akan ikut terhapus.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i> Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

<script>
    function setSatuan(selectEl, labelEl) {
        var opt = selectEl.options[selectEl.selectedIndex];
        var satuan = opt ? opt.getAttribute('data-satuan') : '';
        labelEl.textContent = satuan ? satuan : 'satuan';
    }

    var tambahProduk = document.getElementById('tambahProduk');
    var ubahProduk = document.getElementById('ubahProduk');
    tambahProduk.addEventListener('change', function() {
        setSatuan(tambahProduk, document.getElementById('tambahSatuan'));
    });
    ubahProduk.addEventListener('change', function() {
        setSatuan(ubahProduk, document.getElementById('ubahSatuan'));
    });


    document.getElementById('modalUbah').addEventListener('show.bs.modal', function(ev) {
        var tombol = ev.relatedTarget;
        document.getElementById('ubahId').value = tombol.getAttribute('data-id');
        ubahProduk.value = tombol.getAttribute('data-produk');
        document.getElementById('ubahKode').value = tombol.getAttribute('data-kode');
        document.getElementById('ubahJumlah').value = tombol.getAttribute('data-jumlah');
        document.getElementById('ubahMasuk').value = tombol.getAttribute('data-masuk');
        document.getElementById('ubahExp').value = tombol.getAttribute('data-exp');
        setSatuan(ubahProduk, document.getElementById('ubahSatuan'));
    });


    var modalMutasi = document.getElementById('modalMutasi');
    var mutasiJumlah = document.getElementById('mutasiJumlah');
    var konfigMutasi = {
        gunakan: {
            judul: 'Gunakan Stok',
            ikon: 'bi-cart-check',
            warnaJudul: 'text-primary',
            kataKerja: 'digunakan',
            kelasTombol: 'btn btn-primary',
            teksTombol: 'Catat Pemakaian',
            contoh: 'contoh: Dijual ke pelanggan'
        },
        buang: {
            judul: 'Buang Stok (Expired)',
            ikon: 'bi-x-octagon',
            warnaJudul: 'text-danger',
            kataKerja: 'dibuang',
            kelasTombol: 'btn btn-danger',
            teksTombol: 'Catat Pembuangan',
            contoh: 'contoh: Melewati tanggal kedaluwarsa'
        }
    };

    modalMutasi.addEventListener('show.bs.modal', function(ev) {
        var tombol = ev.relatedTarget;
        var aksi = tombol.getAttribute('data-aksi');
        if (!konfigMutasi.hasOwnProperty(aksi)) {
            aksi = 'gunakan';
        }
        var cfg = konfigMutasi[aksi];
        var tersedia = parseInt(tombol.getAttribute('data-jumlah'), 10) || 0;
        var satuan = tombol.getAttribute('data-satuan') || 'satuan';

        document.getElementById('mutasiAksi').value = aksi;
        document.getElementById('mutasiId').value = tombol.getAttribute('data-id');
        document.getElementById('judulMutasi').className = 'modal-title fs-5 ' + cfg.warnaJudul;
        document.getElementById('mutasiIkon').className = 'bi me-1 ' + cfg.ikon;
        document.getElementById('mutasiJudul').textContent = cfg.judul;
        document.getElementById('mutasiProduk').textContent = tombol.getAttribute('data-produk-nama');
        document.getElementById('mutasiKode').textContent = tombol.getAttribute('data-kode');
        document.getElementById('mutasiTersedia').textContent = tersedia.toLocaleString('id-ID') + ' ' + satuan;
        document.getElementById('mutasiLabelJenis').textContent = cfg.kataKerja;
        document.getElementById('mutasiSatuan').textContent = satuan;
        document.getElementById('mutasiKet').value = '';
        document.getElementById('mutasiKet').placeholder = cfg.contoh;
        document.getElementById('mutasiSubmit').className = cfg.kelasTombol;
        document.getElementById('mutasiSubmitTeks').textContent = cfg.teksTombol;

        mutasiJumlah.max = tersedia;
        mutasiJumlah.value = '';
    });

    modalMutasi.addEventListener('shown.bs.modal', function() {
        mutasiJumlah.focus();
    });


    document.getElementById('mutasiSemua').addEventListener('click', function() {
        mutasiJumlah.value = mutasiJumlah.max;
        mutasiJumlah.focus();
    });


    document.getElementById('modalHapus').addEventListener('show.bs.modal', function(ev) {
        var tombol = ev.relatedTarget;
        document.getElementById('hapusId').value = tombol.getAttribute('data-id');
        document.getElementById('hapusKode').textContent = tombol.getAttribute('data-kode');
        document.getElementById('hapusProduk').textContent = tombol.getAttribute('data-produk-nama');
    });
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>