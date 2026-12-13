# CatatTugas

CatatTugas adalah aplikasi web sederhana untuk mencatat dan mengelola tugas kuliah. Tugas disimpan di MySQL, diurutkan berdasarkan tenggat waktu, dan dapat disaring berdasarkan mata kuliah.

## Fitur

- Menambah tugas dengan nama, mata kuliah, tenggat waktu, dan detail opsional.
- Memvalidasi isian wajib, format tanggal, serta batas nama tugas maksimal 50 karakter.
- Menampilkan detail tugas dan penanda waktu tenggat, termasuk tugas terlambat, tenggat hari ini, dan tenggat besok.
- Menyaring daftar berdasarkan mata kuliah yang ada.
- Mengubah status tugas menjadi selesai atau belum selesai, dan menghapus tugas.
- Mengembalikan data ke tiga tugas contoh melalui tombol **Reset Data Contoh**.

## Teknologi

- PHP Native (tanpa framework)
- MySQL atau MariaDB melalui PDO (`pdo_mysql`)
- Ekstensi PHP `mbstring`
- Bootstrap 5 dan Bootstrap Icons dari CDN

## Berkas proyek

```text
.
├── index.php   # Logika aplikasi dan tampilan
├── config.php  # Konfigurasi koneksi dan inisialisasi database
└── README.md   # Dokumentasi proyek
```

Database `catattugas` dan tabel `tugas` dibuat otomatis saat aplikasi pertama kali dibuka. Jika database belum tersedia, akun MySQL yang dipakai aplikasi harus memiliki izin membuat database. Tiga tugas contoh juga ditambahkan otomatis ketika tabel masih kosong.

## Menjalankan secara lokal

### Prasyarat

Pasang PHP 7.4 atau lebih baru dan MySQL/MariaDB. Pastikan ekstensi `pdo_mysql` dan `mbstring` aktif di PHP.

Konfigurasi bawaan di `config.php`:

| Pengaturan | Nilai |
|---|---|
| Host | `127.0.0.1` |
| Port | `3306` |
| Nama database | `catattugas` |
| Username | `root` |
| Password | kosong |

Nilai tersebut dapat diganti melalui environment variable `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASS`. Contoh untuk PowerShell (berlaku hanya untuk jendela terminal saat ini):

```powershell
$env:DB_HOST = "127.0.0.1"
$env:DB_PORT = "3306"
$env:DB_NAME = "catattugas"
$env:DB_USER = "root"
$env:DB_PASS = ""
```

### Menjalankan dengan PHP

1. Pastikan MySQL/MariaDB aktif.
2. Buka terminal di folder proyek.
3. Jalankan:

   ```bash
   php -S localhost:8000
   ```

4. Buka <http://localhost:8000> di browser.

### Menjalankan dengan XAMPP

1. Salin folder proyek ke `C:\xampp\htdocs\CatatTugas`.
2. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Buka <http://localhost/CatatTugas/> di browser.

Pastikan kredensial MySQL di `config.php` sesuai dengan instalasi lokal jika pengaturannya berbeda dari nilai bawaan.

## Menggunakan aplikasi

1. Tambahkan tugas melalui **Tambah Tugas Baru**. Nama tugas, mata kuliah, dan tenggat waktu wajib diisi; detail tugas boleh kosong.
2. Pilih mata kuliah pada **Filter Mata Kuliah** untuk menyaring daftar.
3. Gunakan tombol **Selesai** atau **Belum Selesai** untuk mengubah status tugas. Tombol **Hapus** menghapus tugas setelah konfirmasi.
4. **Reset Data Contoh** menghapus tugas yang tersimpan lalu mengembalikan tiga tugas contoh awal.

## Catatan

- Aplikasi ini tidak memiliki fitur login. Semua pengunjung menggunakan data tugas yang sama pada database tersebut.
- Jangan menaruh password database atau kredensial hosting di repositori GitHub, khususnya jika repositorinya publik.
- Bootstrap dan Bootstrap Icons dimuat dari CDN, sehingga tampilan dan ikon memerlukan koneksi internet.
