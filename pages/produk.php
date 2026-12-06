<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';





if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {

        if ($aksi === 'tambah') {
            $nama        = trim($_POST['nama_produk'] ?? '');
            $id_kategori = filter_var($_POST['id_kategori'] ?? '', FILTER_VALIDATE_INT);
            $satuan      = trim($_POST['satuan'] ?? '');

            if ($nama === '') {
                set_flash('danger', 'Nama produk wajib diisi.');
            } elseif (strlen($nama) > 150) {
                set_flash('danger', 'Nama produk maksimal 150 karakter.');
            } elseif ($id_kategori === false || $id_kategori < 1) {
                set_flash('danger', 'Silakan pilih kategori produk.');
            } elseif ($satuan === '') {
                set_flash('danger', 'Satuan wajib diisi.');
            } elseif (strlen($satuan) > 30) {
                set_flash('danger', 'Satuan maksimal 30 karakter.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO produk (id_kategori, id_user, nama_produk, satuan)
                     VALUES (:id_kategori, :id_user, :nama, :satuan)'
                );
                $stmt->execute([
                    ':id_kategori' => $id_kategori,
                    ':id_user'     => (int)$_SESSION['id_user'],
                    ':nama'        => $nama,
                    ':satuan'      => $satuan,
                ]);
                set_flash('success', 'Produk "' . $nama . '" berhasil ditambahkan.');
            }
        } elseif ($aksi === 'ubah') {
            $id          = filter_var($_POST['id_produk'] ?? '', FILTER_VALIDATE_INT);
            $nama        = trim($_POST['nama_produk'] ?? '');
            $id_kategori = filter_var($_POST['id_kategori'] ?? '', FILTER_VALIDATE_INT);
            $satuan      = trim($_POST['satuan'] ?? '');

            if ($id === false || $id < 1) {
                set_flash('danger', 'Data produk tidak valid.');
            } elseif ($nama === '') {
                set_flash('danger', 'Nama produk wajib diisi.');
            } elseif (strlen($nama) > 150) {
                set_flash('danger', 'Nama produk maksimal 150 karakter.');
            } elseif ($id_kategori === false || $id_kategori < 1) {
                set_flash('danger', 'Silakan pilih kategori produk.');
            } elseif ($satuan === '') {
                set_flash('danger', 'Satuan wajib diisi.');
            } elseif (strlen($satuan) > 30) {
                set_flash('danger', 'Satuan maksimal 30 karakter.');
            } else {
                $cek = $pdo->prepare('SELECT COUNT(*) FROM produk WHERE id_produk = :id');
                $cek->execute([':id' => $id]);

                if ((int)$cek->fetchColumn() === 0) {
                    set_flash('danger', 'Produk tidak ditemukan (mungkin sudah dihapus).');
                } else {

                    $stmt = $pdo->prepare(
                        'UPDATE produk SET nama_produk = :nama, id_kategori = :id_kategori, satuan = :satuan
                         WHERE id_produk = :id'
                    );
                    $stmt->execute([
                        ':nama'        => $nama,
                        ':id_kategori' => $id_kategori,
                        ':satuan'      => $satuan,
                        ':id'          => $id,
                    ]);
                    set_flash('success', 'Produk "' . $nama . '" berhasil diperbarui.');
                }
            }
        } elseif ($aksi === 'hapus') {
            $id = filter_var($_POST['id_produk'] ?? '', FILTER_VALIDATE_INT);

            if ($id === false || $id < 1) {
                set_flash('danger', 'Data produk tidak valid.');
            } else {

                $stmt = $pdo->prepare(
                    'SELECT p.nama_produk,
                            (SELECT COUNT(*) FROM stok s WHERE s.id_produk = p.id_produk) AS jumlah_batch
                     FROM produk p WHERE p.id_produk = :id'
                );
                $stmt->execute([':id' => $id]);
                $data = $stmt->fetch();

                if (!$data) {
                    set_flash('danger', 'Produk tidak ditemukan (mungkin sudah dihapus).');
                } else {
                    $del = $pdo->prepare('DELETE FROM produk WHERE id_produk = :id');
                    $del->execute([':id' => $id]);

                    $pesan = 'Produk "' . $data['nama_produk'] . '" berhasil dihapus.';
                    if ((int)$data['jumlah_batch'] > 0) {
                        $pesan .= ' ' . (int)$data['jumlah_batch'] . ' batch stok miliknya ikut terhapus.';
                    }
                    set_flash('success', $pesan);
                }
            }
        }
    } catch (PDOException $e) {
        if (isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1452) {

            set_flash('danger', 'Kategori yang dipilih tidak valid atau sudah dihapus.');
        } else {
            error_log('[ExpireAlert] produk.php: ' . $e->getMessage());
            set_flash('danger', 'Terjadi kesalahan pada database.' . ($app_debug ? ' Detail: ' . $e->getMessage() : ''));
        }
    }

    redirect('produk.php');
}




$q             = trim($_GET['q'] ?? '');
$like          = '%' . addcslashes($q, '%_\\') . '%';
$daftar        = [];
$kategori_list = [];
$pesan_error   = '';

try {

    $stmt = $pdo->prepare('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC');
    $stmt->execute();
    $kategori_list = $stmt->fetchAll();




    $stmt = $pdo->prepare(
        'SELECT p.id_produk, p.nama_produk, p.satuan, p.created_at, p.id_kategori,
                k.nama_kategori, u.nama AS nama_penginput,
                (SELECT COUNT(*) FROM stok s WHERE s.id_produk = p.id_produk) AS jumlah_batch
         FROM produk p
         JOIN kategori k ON k.id_kategori = p.id_kategori
         JOIN users u    ON u.id_user     = p.id_user
         WHERE p.nama_produk LIKE :q1 OR k.nama_kategori LIKE :q2
         ORDER BY p.id_produk DESC'
    );
    $stmt->execute([':q1' => $like, ':q2' => $like]);
    $daftar = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('[ExpireAlert] produk.php (read): ' . $e->getMessage());
    $pesan_error = 'Gagal memuat data produk.' . ($app_debug ? ' Detail: ' . $e->getMessage() : '');
}


$ada_kategori   = !empty($kategori_list);
$opsi_kategori  = '';
foreach ($kategori_list as $k) {
    $opsi_kategori .= '<option value="' . (int)$k['id_kategori'] . '">' . e($k['nama_kategori']) . '</option>';
}

$page_title = 'Data Produk';
include __DIR__ . '/../includes/header.php';

if ($pesan_error !== '') {
    tampil_alert('danger', $pesan_error);
}
if (!$ada_kategori && $pesan_error === '') {
    tampil_alert('warning', 'Belum ada kategori. Tambahkan kategori terlebih dahulu di menu Kategori sebelum menambah produk.');
}
?><div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <form method="get" action="produk.php" class="d-flex gap-2 flex-grow-1" style="max-width: 520px;" role="search">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="search" name="q" class="form-control" value="<?= e($q) ?>"
                placeholder="Cari nama produk atau kategori...">
        </div>
        <button type="submit" class="btn btn-success">Cari</button>
        <?php if ($q !== ''): ?>
            <a href="produk.php" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalTambah"
        <?= $ada_kategori ? '' : 'disabled' ?>>
        <i class="bi bi-plus-lg me-1"></i> Tambah Produk
    </button>
</div>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-box-seam me-1"></i> Daftar Produk</span>
        <small class="text-muted">
            <?= count($daftar) ?> data<?= $q !== '' ? ' untuk pencarian "' . e($q) . '"' : '' ?>
        </small>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 60px;">No</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Satuan</th>
                    <th>Penginput</th>
                    <th>Ditambahkan</th>
                    <th class="text-end" style="width: 180px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            <?= $q !== '' ? 'Tidak ada produk yang cocok dengan pencarian Anda.' : 'Belum ada data produk.' ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1;
                    foreach ($daftar as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td class="fw-semibold"><?= e($row['nama_produk']) ?></td>
                            <td><span class="badge text-bg-light border"><?= e($row['nama_kategori']) ?></span></td>
                            <td><?= e($row['satuan']) ?></td>
                            <td><i class="bi bi-person me-1 text-muted"></i><?= e($row['nama_penginput']) ?></td>
                            <td class="text-muted small"><?= e(date('d/m/Y H:i', strtotime($row['created_at']))) ?></td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal" data-bs-target="#modalUbah"
                                    data-id="<?= (int)$row['id_produk'] ?>"
                                    data-nama="<?= e($row['nama_produk']) ?>"
                                    data-kategori="<?= (int)$row['id_kategori'] ?>"
                                    data-satuan="<?= e($row['satuan']) ?>">
                                    <i class="bi bi-pencil-square"></i> Ubah
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                    data-bs-toggle="modal" data-bs-target="#modalHapus"
                                    data-id="<?= (int)$row['id_produk'] ?>"
                                    data-nama="<?= e($row['nama_produk']) ?>"
                                    data-jumlah="<?= (int)$row['jumlah_batch'] ?>">
                                    <i class="bi bi-trash"></i> Hapus
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div><datalist id="daftarSatuan">
    <option value="pcs">
    <option value="bungkus">
    <option value="botol">
    <option value="kotak">
    <option value="cup">
    <option value="strip">
    <option value="sachet">
    <option value="kaleng">
    <option value="kg">
    <option value="liter">
</datalist>
<div class="modal fade" id="modalTambah" tabindex="-1" aria-labelledby="judulTambah" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="produk.php" class="modal-content">
            <input type="hidden" name="aksi" value="tambah">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="judulTambah"><i class="bi bi-plus-circle me-1"></i> Tambah Produk</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="tambahNama" class="form-label">Nama Produk <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="tambahNama" name="nama_produk" maxlength="150" required>
                </div>
                <div class="mb-3">
                    <label for="tambahKategori" class="form-label">Kategori <span class="text-danger">*</span></label>
                    <select class="form-select" id="tambahKategori" name="id_kategori" required>
                        <option value="" selected disabled>-- Pilih kategori --</option>
                        <?= $opsi_kategori ?>
                    </select>
                </div>
                <div class="mb-0">
                    <label for="tambahSatuan" class="form-label">Satuan <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="tambahSatuan" name="satuan" maxlength="30"
                        list="daftarSatuan" placeholder="contoh: bungkus, botol, strip" required>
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
        <form method="post" action="produk.php" class="modal-content">
            <input type="hidden" name="aksi" value="ubah">
            <input type="hidden" name="id_produk" id="ubahId">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="judulUbah"><i class="bi bi-pencil-square me-1"></i> Ubah Produk</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="ubahNama" class="form-label">Nama Produk <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="ubahNama" name="nama_produk" maxlength="150" required>
                </div>
                <div class="mb-3">
                    <label for="ubahKategori" class="form-label">Kategori <span class="text-danger">*</span></label>
                    <select class="form-select" id="ubahKategori" name="id_kategori" required>
                        <option value="" disabled>-- Pilih kategori --</option>
                        <?= $opsi_kategori ?>
                    </select>
                </div>
                <div class="mb-0">
                    <label for="ubahSatuan" class="form-label">Satuan <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="ubahSatuan" name="satuan" maxlength="30"
                        list="daftarSatuan" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<div class="modal fade" id="modalHapus" tabindex="-1" aria-labelledby="judulHapus" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="produk.php" class="modal-content">
            <input type="hidden" name="aksi" value="hapus">
            <input type="hidden" name="id_produk" id="hapusId">
            <div class="modal-header">
                <h2 class="modal-title fs-5 text-danger" id="judulHapus"><i class="bi bi-exclamation-triangle-fill me-1"></i> Hapus Produk</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Yakin ingin menghapus produk <strong id="hapusNama"></strong>?</p>
                <div class="alert alert-warning mb-0 d-none" id="hapusPeringatan"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i> Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

<script>
    document.getElementById('modalUbah').addEventListener('show.bs.modal', function(ev) {
        var tombol = ev.relatedTarget;
        document.getElementById('ubahId').value = tombol.getAttribute('data-id');
        document.getElementById('ubahNama').value = tombol.getAttribute('data-nama');
        document.getElementById('ubahKategori').value = tombol.getAttribute('data-kategori');
        document.getElementById('ubahSatuan').value = tombol.getAttribute('data-satuan');
    });


    document.getElementById('modalHapus').addEventListener('show.bs.modal', function(ev) {
        var tombol = ev.relatedTarget;
        var jumlah = parseInt(tombol.getAttribute('data-jumlah'), 10) || 0;
        var kotak = document.getElementById('hapusPeringatan');

        document.getElementById('hapusId').value = tombol.getAttribute('data-id');
        document.getElementById('hapusNama').textContent = tombol.getAttribute('data-nama');

        if (jumlah > 0) {
            kotak.textContent = 'Perhatian: ' + jumlah + ' batch stok produk ini, beserta riwayatnya, akan ikut terhapus.';
            kotak.classList.remove('d-none');
        } else {
            kotak.classList.add('d-none');
        }
    });


    document.getElementById('modalTambah').addEventListener('shown.bs.modal', function() {
        document.getElementById('tambahNama').focus();
    });
    document.getElementById('modalUbah').addEventListener('shown.bs.modal', function() {
        document.getElementById('ubahNama').focus();
    });
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>