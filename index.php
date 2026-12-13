<?php
session_start();

/**
 * CatatTugas - Aplikasi pencatat tugas kuliah sederhana.
 * Data disimpan di database MySQL (tanpa login).
 */

require_once __DIR__ . '/config.php';

const BATAS_NAMA_TUGAS = 50;

try {
    $pdo = koneksiDatabase();
} catch (PDOException $e) {
    http_response_code(500);
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8">'
        . '<title>Kesalahan Database</title>'
        . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
        . '</head><body class="p-5"><div class="container">'
        . '<div class="alert alert-danger"><h1 class="h5">Tidak dapat terhubung ke MySQL</h1>'
        . '<p class="mb-2">Pastikan server MySQL berjalan dan pengaturan koneksi di <code>config.php</code> sudah benar.</p>'
        . '<pre class="mb-0 small">' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre></div>'
        . '</div></body></html>';
    exit;
}

/**
 * Bangun URL index.php sambil mempertahankan filter mata kuliah aktif.
 */
function urlDaftar(string $filter): string
{
    return $filter === '' ? 'index.php' : 'index.php?' . http_build_query(['matkul' => $filter]);
}

function redirectKeDaftar(string $filter): void
{
    header('Location: ' . urlDaftar($filter));
    exit;
}

/**
 * Ambil satu tugas berdasarkan id. Mengembalikan null bila tidak ditemukan.
 */
function cariTugas(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, nama, matkul, detail, deadline, selesai FROM tugas WHERE id = ?');
    $stmt->execute([$id]);
    $tugas = $stmt->fetch();

    return $tugas === false ? null : $tugas;
}

/**
 * Daftar mata kuliah unik dari seluruh tugas yang tersimpan.
 */
function ambilDaftarMatkul(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT DISTINCT matkul FROM tugas ORDER BY matkul ASC');

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Ambil tugas terurut dari tenggat terdekat, dengan filter mata kuliah opsional.
 */
function ambilDaftarTugas(PDO $pdo, string $filter): array
{
    if ($filter === '') {
        $stmt = $pdo->query('SELECT id, nama, matkul, detail, deadline, selesai FROM tugas ORDER BY deadline ASC, id ASC');
    } else {
        $stmt = $pdo->prepare('SELECT id, nama, matkul, detail, deadline, selesai FROM tugas WHERE matkul = ? ORDER BY deadline ASC, id ASC');
        $stmt->execute([$filter]);
    }

    return $stmt->fetchAll();
}

/**
 * Kembalikan seluruh data ke 3 data contoh awal.
 */
function kembalikanDataContoh(PDO $pdo): void
{
    $pdo->exec('DELETE FROM tugas');
    $pdo->exec('ALTER TABLE tugas AUTO_INCREMENT = 1');
    seedDataContoh($pdo);
}

// ---------------------------------------------------------------------------
// Proses aksi dari form (POST + redirect agar refresh tidak mengirim ulang data)
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi   = $_POST['aksi'] ?? 'tambah';
    $filter = trim($_POST['filter'] ?? '');

    if ($aksi === 'tambah') {
        $nama     = trim($_POST['nama'] ?? '');
        $matkul   = trim($_POST['matkul'] ?? '');
        $detail   = trim($_POST['detail'] ?? '');
        $deadline = trim($_POST['deadline'] ?? '');

        $pesanError = null;

        $tanggalValid = DateTime::createFromFormat('Y-m-d', $deadline);

        if ($nama === '' || $matkul === '' || $deadline === '') {
            $pesanError = 'Nama tugas, mata kuliah, dan tenggat waktu wajib diisi.';
        } elseif ($tanggalValid === false || $tanggalValid->format('Y-m-d') !== $deadline) {
            $pesanError = 'Format tenggat waktu tidak valid. Gunakan format tanggal YYYY-MM-DD.';
        } elseif (mb_strlen($nama, 'UTF-8') > BATAS_NAMA_TUGAS) {
            // Aturan batas: Nama Tugas maksimal 50 karakter (dihitung per karakter UTF-8).
            $jumlahKarakter = mb_strlen($nama, 'UTF-8');
            $pesanError = 'Nama tugas ditolak karena terlalu panjang: '
                . $jumlahKarakter . ' karakter. Maksimal '
                . BATAS_NAMA_TUGAS . ' karakter.';
            // Dipakai untuk menampilkan pemberitahuan di dalam form saat dibuka kembali.
            $_SESSION['form_error_nama'] = $jumlahKarakter;
        }

        if ($pesanError !== null) {
            $_SESSION['pesan'] = ['tipe' => 'danger', 'teks' => $pesanError];
            // Simpan isian agar pengguna bisa memperbaikinya tanpa mengetik ulang.
            $_SESSION['form_tambah'] = ['nama' => $nama, 'matkul' => $matkul, 'detail' => $detail, 'deadline' => $deadline];
        } else {
            $stmt = $pdo->prepare('INSERT INTO tugas (nama, matkul, detail, deadline, selesai) VALUES (?, ?, ?, ?, 0)');
            $stmt->execute([$nama, $matkul, $detail === '' ? null : $detail, $deadline]);
            $_SESSION['pesan'] = ['tipe' => 'success', 'teks' => 'Tugas "' . $nama . '" berhasil ditambahkan.'];
        }

        redirectKeDaftar($filter);
    }

    if ($aksi === 'toggle') {
        $id    = (int) ($_POST['id'] ?? 0);
        $tugas = cariTugas($pdo, $id);

        if ($tugas !== null) {
            $stmt = $pdo->prepare('UPDATE tugas SET selesai = 1 - selesai WHERE id = ?');
            $stmt->execute([$id]);

            $_SESSION['pesan'] = [
                'tipe' => 'success',
                'teks' => empty($tugas['selesai'])
                    ? 'Tugas "' . $tugas['nama'] . '" ditandai selesai.'
                    : 'Tugas "' . $tugas['nama'] . '" dikembalikan ke belum selesai.',
            ];
        }

        redirectKeDaftar($filter);
    }

    if ($aksi === 'hapus') {
        $id    = (int) ($_POST['id'] ?? 0);
        $tugas = cariTugas($pdo, $id);

        if ($tugas !== null) {
            $stmt = $pdo->prepare('DELETE FROM tugas WHERE id = ?');
            $stmt->execute([$id]);
            $_SESSION['pesan'] = ['tipe' => 'success', 'teks' => 'Tugas "' . $tugas['nama'] . '" telah dihapus.'];
        }

        redirectKeDaftar($filter);
    }

    if ($aksi === 'reset') {
        kembalikanDataContoh($pdo);
        $_SESSION['pesan'] = ['tipe' => 'success', 'teks' => 'Data berhasil dikembalikan ke 3 data contoh awal.'];
        redirectKeDaftar('');
    }

    redirectKeDaftar($filter);
}

// ---------------------------------------------------------------------------
// Siapkan data untuk tampilan
// ---------------------------------------------------------------------------
$pesan      = $_SESSION['pesan'] ?? null;
$formTambah = $_SESSION['form_tambah'] ?? null;
$formErrorNama = $_SESSION['form_error_nama'] ?? null;
unset($_SESSION['pesan'], $_SESSION['form_tambah'], $_SESSION['form_error_nama']);

// Daftar mata kuliah unik dari seluruh tugas yang tersimpan.
$daftarMatkul = ambilDaftarMatkul($pdo);

// Filter aktif dari parameter GET; diabaikan bila bukan mata kuliah yang dikenal.
$filterAktif = trim($_GET['matkul'] ?? '');
if ($filterAktif !== '' && !in_array($filterAktif, $daftarMatkul, true)) {
    $filterAktif = '';
}

$daftarTugas = ambilDaftarTugas($pdo, $filterAktif);

$jumlahSemua   = (int) $pdo->query('SELECT COUNT(*) FROM tugas')->fetchColumn();
$jumlahSelesai = (int) $pdo->query('SELECT COUNT(*) FROM tugas WHERE selesai = 1')->fetchColumn();

$bulanSingkat = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
    7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
];

function formatTanggal(string $tanggal, array $bulan): string
{
    $waktu = strtotime($tanggal);
    if ($waktu === false) {
        return $tanggal;
    }
    return date('j', $waktu) . ' ' . $bulan[(int) date('n', $waktu)] . ' ' . date('Y', $waktu);
}

// Hitung status tenggat waktu untuk tampilan.
function statusDeadline(string $deadline): array
{
    $hariIni = new DateTime('today');
    $tenggat = new DateTime($deadline);
    $selisih = (int) $hariIni->diff($tenggat)->format('%r%a');

    if ($selisih < 0) {
        return ['class' => 'chip-overdue', 'teks' => 'Terlambat ' . abs($selisih) . ' hari'];
    }
    if ($selisih === 0) {
        return ['class' => 'chip-soon', 'teks' => 'Hari ini'];
    }
    if ($selisih === 1) {
        return ['class' => 'chip-soon', 'teks' => 'Besok'];
    }
    if ($selisih <= 3) {
        return ['class' => 'chip-soon', 'teks' => $selisih . ' hari lagi'];
    }
    return ['class' => 'chip-normal', 'teks' => $selisih . ' hari lagi'];
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CatatTugas - Catatan Tugas Kuliah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --brand: #4f46e5;
            --brand-soft: #eef2ff;
            --ink: #1e1b4b;
        }

        body {
            min-height: 100vh;
            background:
                radial-gradient(circle at 12% 8%, rgba(129, 140, 248, .22), transparent 42%),
                radial-gradient(circle at 88% 92%, rgba(196, 181, 253, .28), transparent 45%),
                #f6f7fc;
            color: #374151;
        }

        .navbar-app {
            background: linear-gradient(120deg, #4338ca, #6366f1 55%, #8b5cf6);
            box-shadow: 0 10px 30px rgba(79, 70, 229, .25);
        }

        .brand-badge {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            background: rgba(255, 255, 255, .18);
            border: 1px solid rgba(255, 255, 255, .25);
        }

        .page-title {
            color: var(--ink);
            letter-spacing: -.02em;
        }

        .btn-brand {
            background: linear-gradient(120deg, #4f46e5, #7c3aed);
            border: 0;
            color: #fff;
            border-radius: .75rem;
            font-weight: 600;
            box-shadow: 0 8px 20px rgba(79, 70, 229, .3);
        }

        .btn-brand:hover,
        .btn-brand:focus {
            background: linear-gradient(120deg, #4338ca, #6d28d9);
            color: #fff;
        }

        .panel {
            background: rgba(255, 255, 255, .82);
            border: 1px solid rgba(99, 102, 241, .14);
            border-radius: 1rem;
            box-shadow: 0 14px 34px rgba(30, 27, 75, .07);
        }

        .filter-box {
            background: var(--brand-soft);
            border: 1px solid rgba(99, 102, 241, .18);
            border-radius: .85rem;
        }

        .table-app {
            margin-bottom: 0;
        }

        .table-app thead th {
            font-size: .74rem;
            letter-spacing: .05em;
            text-transform: uppercase;
            color: #6b7280;
            font-weight: 600;
            border-bottom: 1px solid #e5e7eb;
            background: #fafaff;
            white-space: nowrap;
        }

        .table-app tbody td {
            vertical-align: middle;
            border-color: #eef0f7;
            padding-top: .85rem;
            padding-bottom: .85rem;
        }

        .task-name {
            color: var(--ink);
            font-weight: 600;
            line-height: 1.35;
            word-break: break-word;
        }

        /* Tugas selesai: teks nama dicoret. */
        .task-name.selesai {
            text-decoration: line-through;
            text-decoration-thickness: 2px;
            color: #9ca3af;
            font-weight: 500;
        }

        .task-detail {
            font-size: .8rem;
            color: #6b7280;
            line-height: 1.45;
            margin-top: .2rem;
            word-break: break-word;
        }

        .course-pill {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            padding: .2rem .65rem;
            border-radius: 999px;
            font-size: .78rem;
            font-weight: 500;
            color: #4b5563;
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
        }

        .deadline-chip {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .35rem .75rem;
            border-radius: 999px;
            font-size: .82rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .chip-normal  { background: var(--brand-soft); color: #4338ca; }
        .chip-soon    { background: #fef3c7; color: #b45309; }
        .chip-overdue { background: #fee2e2; color: #b91c1c; }

        .deadline-note {
            font-size: .72rem;
            margin-top: .3rem;
            color: #6b7280;
        }

        .badge-selesai {
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #bbf7d0;
            font-weight: 600;
        }

        .badge-belum {
            background: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
            font-weight: 600;
        }

        .empty-state {
            border: 1px dashed rgba(99, 102, 241, .35);
            border-radius: 1rem;
            background: rgba(255, 255, 255, .7);
        }

        .modal-content {
            border: 0;
            border-radius: 1rem;
            box-shadow: 0 25px 60px rgba(30, 27, 75, .25);
        }

        .form-control, .form-select {
            border-radius: .65rem;
        }

        .form-control:focus, .form-select:focus {
            border-color: #a5b4fc;
            box-shadow: 0 0 0 .25rem rgba(99, 102, 241, .15);
        }

        .page-footer {
            color: #9ca3af;
            font-size: .8rem;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-dark navbar-app py-3 mb-4">
    <div class="container">
        <span class="navbar-brand d-flex align-items-center gap-2 mb-0">
            <span class="brand-badge"><i class="bi bi-journal-check fs-5"></i></span>
            <span>
                <span class="fw-bold d-block lh-1">CatatTugas</span>
                <small class="fw-normal opacity-75" style="font-size: .72rem;">Catatan tugas kuliah</small>
            </span>
        </span>
        <span class="navbar-text text-white-50 d-none d-md-inline small">Semua tugas, satu tempat.</span>
    </div>
</nav>

<div class="container pb-5">

    <!-- Judul & tombol aksi utama -->
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <h3 class="page-title fw-bold mb-1">Daftar Tugas Kuliah</h3>
            <p class="text-muted mb-0 small">
                <i class="bi bi-list-check me-1"></i><?= $jumlahSemua ?> tugas tercatat &middot;
                <?= $jumlahSelesai ?> selesai &middot; diurutkan dari tenggat terdekat.
            </p>
        </div>
        <div class="d-flex gap-2">
            <form method="post" action="index.php" onsubmit="return confirm('Kembalikan semua tugas ke 3 data contoh awal? Perubahan dan tugas tambahan akan hilang.');">
                <input type="hidden" name="aksi" value="reset">
                <button type="submit" class="btn btn-outline-secondary px-3 py-2">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Data Contoh
                </button>
            </form>
            <button type="button" class="btn btn-brand px-3 py-2" data-bs-toggle="modal" data-bs-target="#modalTambahTugas">
                <i class="bi bi-plus-lg me-1"></i>Tambah Tugas Baru
            </button>
        </div>
    </div>

    <?php if ($pesan !== null): ?>
        <div class="alert alert-<?= htmlspecialchars($pesan['tipe'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
            <i class="bi <?= $pesan['tipe'] === 'danger' ? 'bi-exclamation-triangle' : 'bi-check-circle' ?> me-1"></i>
            <?= htmlspecialchars($pesan['teks'], ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <!-- Filter mata kuliah -->
    <div class="filter-box d-flex flex-wrap align-items-center gap-3 p-3 mb-3">
        <form method="get" action="index.php" class="d-flex flex-wrap align-items-center gap-2 mb-0">
            <label for="filterMatkul" class="form-label fw-semibold small mb-0">
                <i class="bi bi-funnel me-1"></i>Filter Mata Kuliah
            </label>
            <select class="form-select form-select-sm" id="filterMatkul" name="matkul" style="min-width: 230px;"
                    onchange="this.form.submit()">
                <option value="">Semua Mata Kuliah</option>
                <?php foreach ($daftarMatkul as $matkul): ?>
                    <option value="<?= htmlspecialchars($matkul, ENT_QUOTES, 'UTF-8') ?>"
                        <?= $matkul === $filterAktif ? 'selected' : '' ?>>
                        <?= htmlspecialchars($matkul, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <noscript>
                <button type="submit" class="btn btn-sm btn-outline-primary">Terapkan</button>
            </noscript>
        </form>
        <span class="small text-muted ms-auto">
            <?php if ($filterAktif !== ''): ?>
                Menampilkan <?= count($daftarTugas) ?> tugas untuk
                <strong><?= htmlspecialchars($filterAktif, ENT_QUOTES, 'UTF-8') ?></strong>.
                <a href="index.php" class="ms-1">Tampilkan semua</a>
            <?php else: ?>
                Menampilkan seluruh <?= count($daftarTugas) ?> tugas.
            <?php endif; ?>
        </span>
    </div>

    <!-- Tabel tugas -->
    <?php if (count($daftarTugas) === 0): ?>
        <div class="empty-state text-center py-5 px-3">
            <i class="bi bi-inbox fs-1 text-secondary opacity-50"></i>
            <p class="text-muted mt-3 mb-0">
                <?= $filterAktif !== ''
                    ? 'Belum ada tugas untuk mata kuliah ini.'
                    : 'Belum ada tugas. Silakan tambahkan tugas baru.' ?>
            </p>
        </div>
    <?php else: ?>
        <div class="panel p-2 p-md-3">
            <div class="table-responsive">
                <table class="table table-app align-middle">
                    <thead>
                        <tr>
                            <th scope="col" style="width: 46px;">#</th>
                            <th scope="col">Nama Tugas</th>
                            <th scope="col">Mata Kuliah</th>
                            <th scope="col">Tenggat Waktu</th>
                            <th scope="col" class="text-center">Status</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftarTugas as $index => $tugas): ?>
                            <?php
                            $selesai = !empty($tugas['selesai']);
                            $status  = statusDeadline($tugas['deadline']);
                            ?>
                            <tr>
                                <td class="text-muted small"><?= $index + 1 ?></td>
                                <td>
                                    <span class="task-name <?= $selesai ? 'selesai' : '' ?>">
                                        <?= htmlspecialchars($tugas['nama'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <?php if (trim((string) $tugas['detail']) !== ''): ?>
                                        <div class="task-detail"><?= nl2br(htmlspecialchars($tugas['detail'], ENT_QUOTES, 'UTF-8')) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="course-pill">
                                        <i class="bi bi-journal-bookmark"></i>
                                        <?= htmlspecialchars($tugas['matkul'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="deadline-chip <?= $status['class'] ?>">
                                        <i class="bi bi-calendar-event"></i>
                                        <?= htmlspecialchars(formatTanggal($tugas['deadline'], $bulanSingkat), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <div class="deadline-note"><?= htmlspecialchars($status['teks'], ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-<?= $selesai ? 'selesai' : 'belum' ?> rounded-pill px-3 py-2">
                                        <?= $selesai ? 'Selesai' : 'Belum Selesai' ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                        <form method="post" action="index.php" class="d-inline">
                                            <input type="hidden" name="aksi" value="toggle">
                                            <input type="hidden" name="id" value="<?= (int) $tugas['id'] ?>">
                                            <input type="hidden" name="filter" value="<?= htmlspecialchars($filterAktif, ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="btn btn-sm <?= $selesai ? 'btn-outline-secondary' : 'btn-outline-success' ?>"
                                                    title="<?= $selesai ? 'Tandai belum selesai' : 'Tandai selesai' ?>">
                                                <i class="bi <?= $selesai ? 'bi-arrow-counterclockwise' : 'bi-check2-circle' ?> me-1"></i>
                                                <?= $selesai ? 'Belum Selesai' : 'Selesai' ?>
                                            </button>
                                        </form>
                                        <form method="post" action="index.php" class="d-inline"
                                              onsubmit="return confirm('Hapus tugas ini?');">
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id" value="<?= (int) $tugas['id'] ?>">
                                            <input type="hidden" name="filter" value="<?= htmlspecialchars($filterAktif, ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus tugas">
                                                <i class="bi bi-trash3 me-1"></i>Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <p class="page-footer text-center mt-4 mb-0">
        Data tersimpan di database MySQL dan tetap ada meskipun browser ditutup (tanpa login).
    </p>
</div>

<!-- Popup form tambah tugas -->
<div class="modal fade" id="modalTambahTugas" tabindex="-1" aria-labelledby="judulModalTambahTugas" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="index.php">
                <input type="hidden" name="aksi" value="tambah">
                <input type="hidden" name="filter" value="<?= htmlspecialchars($filterAktif, ENT_QUOTES, 'UTF-8') ?>">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="judulModalTambahTugas">
                        <i class="bi bi-plus-circle me-2 text-primary"></i>Tambah Tugas Baru
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body pt-3">
                    <?php if ($formErrorNama !== null): ?>
                        <!-- Pemberitahuan bahwa isian sebelumnya tidak diterima karena batas karakter. -->
                        <div class="alert alert-danger d-flex gap-2 py-2 px-3 small" role="alert">
                            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                            <div>
                                <strong>Tugas tidak diterima.</strong>
                                Nama tugas yang dikirim <strong><?= (int) $formErrorNama ?> karakter</strong>,
                                melebihi batas <strong><?= (int) BATAS_NAMA_TUGAS ?> karakter</strong>
                                sebanyak <strong><?= (int) $formErrorNama - BATAS_NAMA_TUGAS ?> karakter</strong>.
                                Pendekkan nama tugas di bawah lalu simpan lagi.
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <label for="nama" class="form-label fw-semibold small">Nama Tugas</label>
                        <!-- Sengaja tanpa maxlength agar batas 50 karakter divalidasi oleh server PHP. -->
                        <input type="text" class="form-control<?= $formErrorNama !== null ? ' is-invalid' : '' ?>" id="nama" name="nama"
                               placeholder="Contoh: Membuat laporan praktikum" required
                               aria-describedby="bantuanNama"
                               value="<?= htmlspecialchars($formTambah['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <div id="bantuanNama" class="form-text">Maksimal 50 karakter. Nama yang lebih panjang akan ditolak oleh server.</div>
                    </div>
                    <div class="mb-3">
                        <label for="matkul" class="form-label fw-semibold small">Mata Kuliah</label>
                        <input type="text" class="form-control" id="matkul" name="matkul"
                               placeholder="Contoh: Pemrograman Web" required
                               value="<?= htmlspecialchars($formTambah['matkul'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="mb-3">
                        <label for="detail" class="form-label fw-semibold small">Detail Tugas</label>
                        <textarea class="form-control" id="detail" name="detail" rows="3"
                                  placeholder="Contoh: Bab 4-6, kumpulkan dalam bentuk PDF"><?= htmlspecialchars($formTambah['detail'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        <div class="form-text">Opsional. Penjelasan singkat tentang isi tugas.</div>
                    </div>
                    <div class="mb-1">
                        <label for="deadline" class="form-label fw-semibold small">Tenggat Waktu</label>
                        <input type="date" class="form-control" id="deadline" name="deadline" required
                               value="<?= htmlspecialchars($formTambah['deadline'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-1">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-brand px-3">
                        <i class="bi bi-check2 me-1"></i>Simpan Tugas
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($formTambah !== null): ?>
    <!-- Buka kembali form berisi isian sebelumnya ketika server menolak input. -->
    <script>
        new bootstrap.Modal(document.getElementById('modalTambahTugas')).show();
    </script>
<?php endif; ?>
</body>
</html>
