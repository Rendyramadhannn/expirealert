<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';






if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {

        if ($aksi === 'tambah') {
            $nama      = trim($_POST['nama_kategori'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');

            if ($nama === '') {
                set_flash('danger', 'Nama kategori wajib diisi.');
            } elseif (strlen($nama) > 100) {
                set_flash('danger', 'Nama kategori maksimal 100 karakter.');
            } elseif (strlen($deskripsi) > 500) {
                set_flash('danger', 'Deskripsi maksimal 500 karakter.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO kategori (nama_kategori, deskripsi) VALUES (:nama, :deskripsi)'
                );
                $stmt->execute([
                    ':nama'      => $nama,
                    ':deskripsi' => ($deskripsi !== '' ? $deskripsi : null),
                ]);
                set_flash('success', 'Kategori "' . $nama . '" berhasil ditambahkan.');
            }
        } elseif ($aksi === 'ubah') {
            $id        = filter_var($_POST['id_kategori'] ?? '', FILTER_VALIDATE_INT);
            $nama      = trim($_POST['nama_kategori'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');

            if ($id === false || $id < 1) {
                set_flash('danger', 'Data kategori tidak valid.');
            } elseif ($nama === '') {
                set_flash('danger', 'Nama kategori wajib diisi.');
            } elseif (strlen($nama) > 100) {
                set_flash('danger', 'Nama kategori maksimal 100 karakter.');
            } elseif (strlen($deskripsi) > 500) {
                set_flash('danger', 'Deskripsi maksimal 500 karakter.');
            } else {
                $cek = $pdo->prepare('SELECT COUNT(*) FROM kategori WHERE id_kategori = :id');
                $cek->execute([':id' => $id]);

                if ((int)$cek->fetchColumn() === 0) {
                    set_flash('danger', 'Kategori tidak ditemukan (mungkin sudah dihapus).');
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE kategori SET nama_kategori = :nama, deskripsi = :deskripsi
                         WHERE id_kategori = :id'
                    );
                    $stmt->execute([
                        ':nama'      => $nama,
                        ':deskripsi' => ($deskripsi !== '' ? $deskripsi : null),
                        ':id'        => $id,
                    ]);
                    set_flash('success', 'Kategori "' . $nama . '" berhasil diperbarui.');
                }
            }
        } elseif ($aksi === 'hapus') {
            $id = filter_var($_POST['id_kategori'] ?? '', FILTER_VALIDATE_INT);

            if ($id === false || $id < 1) {
                set_flash('danger', 'Data kategori tidak valid.');
            } else {

                $stmt = $pdo->prepare(
                    'SELECT k.nama_kategori,
                            (SELECT COUNT(*) FROM produk p WHERE p.id_kategori = k.id_kategori) AS jumlah_produk
                     FROM kategori k WHERE k.id_kategori = :id'
                );
                $stmt->execute([':id' => $id]);
                $data = $stmt->fetch();

                if (!$data) {
                    set_flash('danger', 'Kategori tidak ditemukan (mungkin sudah dihapus).');
                } else {
                    $del = $pdo->prepare('DELETE FROM kategori WHERE id_kategori = :id');
                    $del->execute([':id' => $id]);

                    $pesan = 'Kategori "' . $data['nama_kategori'] . '" berhasil dihapus.';
                    if ((int)$data['jumlah_produk'] > 0) {
                        $pesan .= ' ' . (int)$data['jumlah_produk'] . ' produk di dalamnya ikut terhapus.';
                    }
                    set_flash('success', $pesan);
                }
            }
        }
    } catch (PDOException $e) {
        if (isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1062) {

            set_flash('danger', 'Nama kategori sudah digunakan. Pilih nama lain.');
        } else {
            error_log('[ExpireAlert] kategori.php: ' . $e->getMessage());
            set_flash('danger', 'Terjadi kesalahan pada database.' . ($app_debug ? ' Detail: ' . $e->getMessage() : ''));
        }
    }

    redirect('kategori.php');
}




$q           = trim($_GET['q'] ?? '');
$like        = '%' . addcslashes($q, '%_\\') . '%';
$daftar      = [];
$pesan_error = '';

try {


    $stmt = $pdo->prepare(
        'SELECT k.id_kategori, k.nama_kategori, k.deskripsi, COUNT(p.id_produk) AS jumlah_produk
         FROM kategori k
         LEFT JOIN produk p ON p.id_kategori = k.id_kategori
         WHERE k.nama_kategori LIKE :q1 OR k.deskripsi LIKE :q2
         GROUP BY k.id_kategori, k.nama_kategori, k.deskripsi
         ORDER BY k.nama_kategori ASC'
    );
    $stmt->execute([':q1' => $like, ':q2' => $like]);
    $daftar = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('[ExpireAlert] kategori.php (read): ' . $e->getMessage());
    $pesan_error = 'Gagal memuat data kategori.' . ($app_debug ? ' Detail: ' . $e->getMessage() : '');
}

$page_title = 'Kategori';
include __DIR__ . '/../includes/header.php';

if ($pesan_error !== '') {
    tampil_alert('danger', $pesan_error);
}
?><div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <form method="get" action="kategori.php" class="d-flex gap-2 flex-grow-1" style="max-width: 520px;" role="search">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="search" name="q" class="form-control" value="<?= e($q) ?>"
                placeholder="Cari nama atau deskripsi kategori...">
        </div>
        <button type="submit" class="btn btn-success">Cari</button>
        <?php if ($q !== ''): ?>
            <a href="kategori.php" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-lg me-1"></i> Tambah Kategori
    </button>
</div>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-tags me-1"></i> Daftar Kategori</span>
        <small class="text-muted">
            <?= count($daftar) ?> data<?= $q !== '' ? ' untuk pencarian "' . e($q) . '"' : '' ?>
        </small>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 60px;">No</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th class="text-center">Jumlah Produk</th>
                    <th class="text-end" style="width: 180px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            <?= $q !== '' ? 'Tidak ada kategori yang cocok dengan pencarian Anda.' : 'Belum ada data kategori.' ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1;
                    foreach ($daftar as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td class="fw-semibold"><?= e($row['nama_kategori']) ?></td>
                            <td class="text-muted"><?= ($row['deskripsi'] !== null && $row['deskripsi'] !== '') ? e($row['deskripsi']) : '-' ?></td>
                            <td class="text-center"><span class="badge text-bg-secondary"><?= (int)$row['jumlah_produk'] ?></span></td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal" data-bs-target="#modalUbah"
                                    data-id="<?= (int)$row['id_kategori'] ?>"
                                    data-nama="<?= e($row['nama_kategori']) ?>"
                                    data-deskripsi="<?= e($row['deskripsi']) ?>">
                                    <i class="bi bi-pencil-square"></i> Ubah
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                    data-bs-toggle="modal" data-bs-target="#modalHapus"
                                    data-id="<?= (int)$row['id_kategori'] ?>"
                                    data-nama="<?= e($row['nama_kategori']) ?>"
                                    data-jumlah="<?= (int)$row['jumlah_produk'] ?>">
                                    <i class="bi bi-trash"></i> Hapus
                                </button>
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
        <form method="post" action="kategori.php" class="modal-content">
            <input type="hidden" name="aksi" value="tambah">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="judulTambah"><i class="bi bi-plus-circle me-1"></i> Tambah Kategori</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="tambahNama" class="form-label">Nama Kategori <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="tambahNama" name="nama_kategori" maxlength="100" required>
                </div>
                <div class="mb-0">
                    <label for="tambahDeskripsi" class="form-label">Deskripsi</label>
                    <textarea class="form-control" id="tambahDeskripsi" name="deskripsi" rows="3" maxlength="500"></textarea>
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
        <form method="post" action="kategori.php" class="modal-content">
            <input type="hidden" name="aksi" value="ubah">
            <input type="hidden" name="id_kategori" id="ubahId">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="judulUbah"><i class="bi bi-pencil-square me-1"></i> Ubah Kategori</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="ubahNama" class="form-label">Nama Kategori <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="ubahNama" name="nama_kategori" maxlength="100" required>
                </div>
                <div class="mb-0">
                    <label for="ubahDeskripsi" class="form-label">Deskripsi</label>
                    <textarea class="form-control" id="ubahDeskripsi" name="deskripsi" rows="3" maxlength="500"></textarea>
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
        <form method="post" action="kategori.php" class="modal-content">
            <input type="hidden" name="aksi" value="hapus">
            <input type="hidden" name="id_kategori" id="hapusId">
            <div class="modal-header">
                <h2 class="modal-title fs-5 text-danger" id="judulHapus"><i class="bi bi-exclamation-triangle-fill me-1"></i> Hapus Kategori</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Yakin ingin menghapus kategori <strong id="hapusNama"></strong>?</p>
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
        document.getElementById('ubahDeskripsi').value = tombol.getAttribute('data-deskripsi');
    });


    document.getElementById('modalHapus').addEventListener('show.bs.modal', function(ev) {
        var tombol = ev.relatedTarget;
        var jumlah = parseInt(tombol.getAttribute('data-jumlah'), 10) || 0;
        var kotak = document.getElementById('hapusPeringatan');

        document.getElementById('hapusId').value = tombol.getAttribute('data-id');
        document.getElementById('hapusNama').textContent = tombol.getAttribute('data-nama');

        if (jumlah > 0) {
            kotak.textContent = 'Perhatian: ' + jumlah + ' produk di kategori ini, beserta seluruh stok dan riwayatnya, akan ikut terhapus.';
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