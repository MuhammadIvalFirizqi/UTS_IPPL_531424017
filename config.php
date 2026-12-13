<?php

/**
 * Konfigurasi koneksi database MySQL untuk CatatTugas.
 *
 * Nilai dapat diatur lewat environment variable. Jika tidak diisi,
 * dipakai nilai default untuk instalasi lokal (XAMPP/Laragon).
 */

function konfigurasiDatabase(): array
{
    return [
        'host' => getenv('DB_HOST') !== false ? getenv('DB_HOST') : '127.0.0.1',
        'port' => getenv('DB_PORT') !== false ? getenv('DB_PORT') : '3306',
        'nama' => getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'catattugas',
        'user' => getenv('DB_USER') !== false ? getenv('DB_USER') : 'root',
        'sandi' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    ];
}

/**
 * Buat koneksi PDO ke MySQL, lalu pastikan database dan tabel sudah siap.
 */
function koneksiDatabase(): PDO
{
    $konfig = konfigurasiDatabase();

    $opsi = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    // Koneksi awal tanpa nama database agar database bisa dibuat bila belum ada.
    $dsnTanpaDb = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $konfig['host'], $konfig['port']);
    $pdo = new PDO($dsnTanpaDb, $konfig['user'], $konfig['sandi'], $opsi);

    // Shared hosting (mis. InfinityFree) tidak memberi izin CREATE DATABASE.
    // Di sana database dibuat lewat Control Panel lalu diimpor dari database.sql,
    // jadi kegagalan di sini diabaikan dan koneksi dilanjutkan ke nama database tersebut.
    try {
        $pdo->exec(sprintf(
            'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
            str_replace('`', '', $konfig['nama'])
        ));
    } catch (PDOException $e) {
        // Abaikan: database sudah dibuat manual di panel hosting.
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $konfig['host'],
        $konfig['port'],
        $konfig['nama']
    );
    $pdo = new PDO($dsn, $konfig['user'], $konfig['sandi'], $opsi);

    siapkanTabel($pdo);

    return $pdo;
}

/**
 * Buat tabel tugas bila belum ada dan isi data contoh saat tabel masih kosong.
 */
function siapkanTabel(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS tugas (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            nama VARCHAR(50) NOT NULL,
            matkul VARCHAR(100) NOT NULL,
            detail TEXT NULL,
            deadline DATE NOT NULL,
            selesai TINYINT(1) NOT NULL DEFAULT 0,
            dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_matkul (matkul),
            KEY idx_deadline (deadline)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    // Tambahkan kolom detail pada tabel yang dibuat sebelum kolom ini ada.
    $cek = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $cek->execute(['tugas', 'detail']);
    if ((int) $cek->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE tugas ADD COLUMN detail TEXT NULL AFTER matkul');
    }

    lengkapiDetailContoh($pdo);

    $jumlah = (int) $pdo->query('SELECT COUNT(*) FROM tugas')->fetchColumn();
    if ($jumlah === 0) {
        seedDataContoh($pdo);
    }
}

/**
 * Isi kolom detail pada data contoh yang dibuat sebelum kolom ini ada.
 * Hanya menyentuh baris contoh dengan detail masih kosong, jadi isian
 * pengguna tidak pernah ditimpa.
 */
function lengkapiDetailContoh(PDO $pdo): void
{
    $stmt = $pdo->prepare(
        'UPDATE tugas SET detail = ?
         WHERE nama = ? AND matkul = ? AND (detail IS NULL OR detail = \'\')'
    );

    foreach (dataContohAwal() as $tugas) {
        $stmt->execute([$tugas['detail'], $tugas['nama'], $tugas['matkul']]);
    }
}

/**
 * Tiga data contoh awal, masing-masing dari mata kuliah berbeda.
 */
function dataContohAwal(): array
{
    return [
        [
            'nama' => 'Membuat laporan praktikum',
            'matkul' => 'Pemrograman Web',
            'detail' => 'Laporan praktikum modul 5: buat form pendaftaran beserta validasi input, lalu lampirkan screenshot hasilnya.',
            'deadline' => '2026-12-15',
        ],
        [
            'nama' => 'Menyusun makalah kelompok',
            'matkul' => 'Basis Data',
            'detail' => 'Makalah normalisasi sampai 3NF untuk studi kasus perpustakaan, kumpulkan dalam bentuk PDF.',
            'deadline' => '2026-12-18',
        ],
        [
            'nama' => 'Belajar untuk kuis',
            'matkul' => 'Algoritma & Struktur Data',
            'detail' => 'Kuis sorting dan searching: bubble sort, merge sort, dan binary search.',
            'deadline' => '2026-12-22',
        ],
    ];
}

function seedDataContoh(PDO $pdo): void
{
    $stmt = $pdo->prepare('INSERT INTO tugas (nama, matkul, detail, deadline, selesai) VALUES (?, ?, ?, ?, 0)');
    foreach (dataContohAwal() as $tugas) {
        $stmt->execute([$tugas['nama'], $tugas['matkul'], $tugas['detail'], $tugas['deadline']]);
    }
}
