# CatatTugas

Aplikasi web sederhana untuk mencatat daftar tugas kuliah mahasiswa dalam satu tempat.

## Masalah Nyata & Pengguna

**Masalah:** Mahasiswa sering mendapatkan banyak tugas dari berbagai mata kuliah, tetapi tidak mencatat semua daftar tugas tersebut secara teratur. Akibatnya mereka sering lupa tenggat waktu (*deadline*) atau keteteran mengatur prioritas karena informasi tugas tersebar di chat grup, papan tulis, dan catatan pribadi.

**Siapa yang mengalami:** Mahasiswa yang mengambil beberapa mata kuliah sekaligus dan harus mengerjakan tugas dengan tenggat waktu yang berbeda-beda.

**Solusi:** CatatTugas menyediakan satu halaman sederhana untuk mencatat tugas kuliah — nama tugas, mata kuliah, detail tugas, dan tenggat waktu — lalu menampilkannya kembali dalam tabel yang rapi dan terurut berdasarkan tenggat waktu terdekat, lengkap dengan filter mata kuliah serta penanda tugas yang sudah selesai.

## Fitur Utama

Aplikasi ini memiliki tiga fitur utama:

### 1. Tambah Tugas Baru + Validasi Batas Nama Tugas

Form tambah tugas dibuka lewat tombol **Tambah Tugas Baru** (Bootstrap modal) dengan empat isian:

- **Nama Tugas**
- **Mata Kuliah**
- **Detail Tugas** (opsional) — teks bebas untuk menjelaskan isi tugas, mis. bab yang harus dibaca atau format pengumpulan
- **Tenggat Waktu** (tanggal)

**Aturan batas:** panjang **Nama Tugas maksimal 50 karakter**. Batas ini divalidasi di sisi server PHP dengan `mb_strlen($nama_tugas, 'UTF-8') > 50`, sehingga jumlah karakter dihitung dengan benar untuk teks beraksen maupun karakter non-ASCII. Bila melebihi batas, tugas **ditolak** dan muncul pesan kesalahan:

> Nama tugas ditolak karena terlalu panjang: 51 karakter. Maksimal 50 karakter.

Sengaja **tidak** dipasang atribut `maxlength="50"` pada tag `<input>` HTML. Dengan begitu pengguna tetap bisa mengetik 51 karakter atau lebih, lalu melihat sendiri pesan penolakan dari server PHP. Saat input ditolak, popup form terbuka kembali dengan isian sebelumnya agar mudah diperbaiki.

Saat isian melewati batas dan dikirim, form **tidak** disimpan. Popup form terbuka kembali dengan **isi yang sama seperti sebelumnya**, tetapi di dalam form muncul kotak merah **"Tugas tidak diterima."** yang menyebutkan jumlah karakter yang dikirim, batas 50 karakter, dan jumlah kelebihan karakter — mis. *"Nama tugas yang dikirim 53 karakter, melebihi batas 50 karakter sebanyak 3 karakter. Pendekkan nama tugas di bawah lalu simpan lagi."* Kotak isian Nama Tugas juga diberi border merah agar jelas bagian mana yang harus diperbaiki.

Nama Tugas, Mata Kuliah, dan Tenggat Waktu bersifat wajib; form dengan isian kosong juga ditolak.   Detail Tugas boleh dikosongkan.

Detail tugas yang diisi akan tampil sebagai teks kecil di bawah nama tugas pada tabel, dan baris baru di dalamnya tetap dipertahankan. Detail hanya diisi bila tidak kosong; bila dikosongkan, kolom `detail` disimpan sebagai `NULL`.

### 2. Filter Berdasarkan Mata Kuliah

Di atas tabel terdapat dropdown **Filter Mata Kuliah** yang:

- otomatis menampilkan daftar unik **Mata Kuliah** yang sudah ada pada data tugas (diurutkan sesuai abjad), bukan daftar tetap di kode;
- menyediakan opsi **Semua Mata Kuliah** untuk menampilkan seluruh tugas;
- bekerja melalui parameter `GET` (`index.php?matkul=Basis+Data`) dan langsung diterapkan saat pilihan diubah;
- mempertahankan filter aktif ketika pengguna menambah tugas, mengubah status, atau menghapus tugas;
- mengabaikan nilai filter yang tidak dikenal, sehingga halaman kembali menampilkan seluruh tugas.

Jumlah tugas yang sedang ditampilkan juga tampil di samping dropdown, dengan tautan **Tampilkan semua** untuk melepas filter.

### 3. Ubah Status, Hapus Tugas, dan Reset Data Contoh

- **Ubah status:** setiap baris memiliki tombol **Selesai** / **Belum Selesai** untuk membalik status tugas. Tugas yang selesai ditandai dengan **teks nama dicoret (strikethrough)** dan **badge hijau "Selesai"**; tugas yang belum selesai memakai badge kuning "Belum Selesai".
- **Hapus tugas:** tombol **Hapus** pada setiap baris menghapus tugas tersebut (dengan konfirmasi sebelum dikirim).
- **Reset Data Contoh:** tombol di kanan atas mengembalikan seluruh data ke **3 data tugas awal** dari mata kuliah berbeda (Pemrograman Web, Basis Data, Algoritma & Struktur Data) beserta detail masing-masing, menghapus tugas tambahan dan status yang sudah diubah.

Daftar tugas selalu diurutkan dari tenggat waktu terdekat, dan setiap baris menampilkan penanda sisa hari: terdekat, mendesak, hari ini, besok, atau terlambat.

## Teknologi

- PHP Native (tanpa framework), dengan ekstensi `pdo_mysql`
- Penyimpanan data menggunakan database **MySQL** (diakses lewat PDO, tanpa login)
- Bootstrap 5 dan Bootstrap Icons melalui CDN

## Struktur Proyek

```
CatatTugas/
├── index.php      # Logika aplikasi dan tampilan
├── config.php     # Konfigurasi koneksi MySQL + pembuatan tabel otomatis
├── database.sql   # Skema & data contoh (untuk setup manual/phpMyAdmin)
├── README.md      # Dokumentasi proyek
└── sesi_chat.md   # Ringkasan riwayat sesi pengembangan bersama agen AI
```

## Cara Menjalankan di Komputer Lokal

### Prasyarat Database

Aplikasi membutuhkan server **MySQL** (atau MariaDB) yang berjalan, serta ekstensi PHP `pdo_mysql` dan `mbstring` aktif.

Secara default aplikasi memakai pengaturan berikut:

| Pengaturan | Nilai default |
|---|---|
| Host | `127.0.0.1` |
| Port | `3306` |
| Nama database | `catattugas` |
| User | `root` |
| Password | *(kosong)* |

Nilai tersebut dapat diubah lewat environment variable `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASS`, atau langsung di `config.php`.

Database `catattugas` dan tabel `tugas` **dibuat otomatis** saat halaman pertama kali dibuka, lengkap dengan 3 data contoh. Jika ingin menyiapkannya manual, impor `database.sql` lewat phpMyAdmin atau CLI:

```bash
mysql -u root -p < database.sql
```

### Opsi 1 — PHP Built-in Server

Prasyarat: PHP 7.4 atau lebih baru sudah terpasang, dengan ekstensi `mbstring` dan `pdo_mysql` aktif.

1. Clone atau unduh repositori ini.
2. Pastikan server MySQL sudah berjalan.
3. Buka terminal di folder proyek.
4. Jalankan:

   ```bash
   php -S localhost:8000
   ```

5. Buka browser ke <http://localhost:8000>.

### Opsi 2 — XAMPP

1. Install [XAMPP](https://www.apachefriends.org/) jika belum ada.
2. Salin folder proyek ke dalam folder `htdocs` XAMPP, misalnya:
   - Windows: `C:\xampp\htdocs\CatatTugas`
   - macOS: `/Applications/XAMPP/htdocs/CatatTugas`
3. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
4. Buka browser ke <http://localhost/CatatTugas/>.

Tidak perlu membuat database secara manual; aplikasi akan membuatnya otomatis. Aplikasi bisa langsung dibuka tanpa login.

## Panduan Upload ke Hosting Gratis (InfinityFree)

InfinityFree menjalankan PHP + MySQL, tetapi user database-nya **tidak boleh** membuat database sendiri dan **tidak menyediakan environment variable**. Karena itu database dibuat lewat Control Panel, dan kredensial ditulis langsung di `config.php`.

1. **Buat database** di Control Panel InfinityFree → menu **MySQL Databases**:
   - Isi nama database, lalu catat detail koneksi yang muncul:
     - Host: `sqlXXX.infinityfree.com`
     - Nama database: `if0_XXXXXXXX_namadb`
     - Username: `if0_XXXXXXXX`
     - Password: sesuai yang kamu isi
     - Port: `3306`
2. **Impor skema** lewat **phpMyAdmin** yang dibuka dari menu database tersebut:
   - Buka tab **Import**, pilih `database.sql`.
   - **Hapus dulu** baris `CREATE DATABASE ...;` dan `USE ...;` dari file itu sebelum diimpor. User database InfinityFree tidak punya izin membuat/memilih database, sehingga impor gagal dengan error `#1044 Access denied`.
   - Alternatif: cukup jalankan bagian `CREATE TABLE` dan `INSERT` data contoh saja.
3. **Edit `config.php`** dan isi kredensial dari langkah 1:

   ```php
   $host = 'sqlXXX.infinityfree.com';
   $db   = 'if0_XXXXXXXX_namadb';
   $user = 'if0_XXXXXXXX';
   $pass = 'password_database_kamu';
   ```

   Blok `CREATE DATABASE` di `config.php` sudah dibungkus `try/catch`, jadi kegagalan membuat database di hosting tidak menghentikan aplikasi.
4. **Upload file** `index.php` dan `config.php` ke folder `htdocs/` lewat **File Manager** atau **FTP** (FileZilla). File `database.sql` dan `README.md` tidak perlu diunggah.
5. Buka domain yang diberikan InfinityFree (mis. `https://namasitus.infinityfreeapp.com`) dan pastikan tabel tugas beserta data contoh tampil.

Jika halaman menampilkan pesan error koneksi MySQL, periksa kembali host (harus `sqlXXX.infinityfree.com`, bukan `localhost`), nama database, username, dan password di `config.php`.

Di hosting yang tabelnya sudah berisi data dari versi sebelumnya, kolom `detail` ditambahkan otomatis saat halaman dibuka. Bila ingin melakukannya manual lewat phpMyAdmin:

```sql
ALTER TABLE `tugas` ADD COLUMN `detail` TEXT NULL AFTER `matkul`;
```

## Cara Menggunakan

1. Buka halaman aplikasi. Tiga tugas contoh dari mata kuliah berbeda akan langsung tampil di tabel.
2. Klik **Tambah Tugas Baru**, isi **Nama Tugas**, **Mata Kuliah**, **Detail Tugas** (opsional), dan **Tenggat Waktu**, lalu klik **Simpan Tugas**.
   - Coba isi Nama Tugas dengan 51 karakter atau lebih: tugas akan ditolak, form terbuka lagi dengan isian yang tadi beserta pemberitahuan bahwa namanya melewati batas 50 karakter.
3. Pilih salah satu mata kuliah pada dropdown **Filter Mata Kuliah** untuk menyaring tabel, atau pilih **Semua Mata Kuliah** untuk menampilkan semuanya.
4. Klik **Selesai** pada sebuah baris untuk mencoret nama tugas dan memberi badge hijau; klik lagi (**Belum Selesai**) untuk mengembalikannya. Klik **Hapus** untuk membuang baris tersebut.
5. Klik **Reset Data Contoh** untuk mengembalikan 3 tugas awal.

## Catatan Penyimpanan Data

Data disimpan di tabel `tugas` pada database MySQL, sehingga:

- Data tetap tersimpan meskipun halaman di-refresh, browser ditutup, atau server PHP di-restart.
- Data berlaku global untuk semua pengunjung aplikasi (tanpa login, tidak ada pemisahan data per pengguna).
- Tombol **Reset Data Contoh** menghapus seluruh isi tabel dan mengembalikannya ke 3 data contoh awal.
- Nama tugas dibatasi `VARCHAR(50)` pada kolom database dan tetap divalidasi di sisi server PHP sebelum disimpan.
- Detail tugas disimpan pada kolom `detail` (`TEXT NULL`). Pada database lama yang belum punya kolom ini, aplikasi menambahkannya otomatis lewat `ALTER TABLE` saat halaman dibuka.
- Data contoh yang dibuat sebelum kolom `detail` ada akan dilengkapi detailnya secara otomatis. Pengisian ini hanya menyentuh baris contoh dengan detail masih kosong, sehingga detail tulisan pengguna tidak pernah ditimpa.
