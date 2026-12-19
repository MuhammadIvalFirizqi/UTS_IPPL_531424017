# Sesi Chat — Pengembangan dan Pengujian CatatTugas

Dokumen ini merangkum riwayat percakapan pengembangan proyek **CatatTugas** (PHP native + MySQL/PDO) dan sesi analisis pengujian white-box untuk UAS IPPL.

**Sumber data:** folder `C:\Users\LENOVO\.config\manicode\projects\UTS_IPPL\chats`, berisi tiga sesi chat dengan file `chat-messages.json` masing-masing:

| Sesi | Folder | Judul | Pesan | Waktu pesan pertama |
|---|---|---|---|---|
| 1 | `2026-12-11T09-03-15.756Z` | Pengembangan Fitur Aplikasi CatatTugas | 3 | 11 Des 2026, 18:47 |
| 2 | `2026-12-13T00-12-21.312Z` | Migrasi Website ke Database MySQL | 3 | 13 Des 2026, 08:14 |
| 3 | `2026-12-13T00-20-44.044Z` | Cara Impor Database ke InfinityFree | 15 | 13 Des 2026, 08:22 |
| 4 | Percakapan Muse | Analisis White-Box UAS IPPL | — | 20 Des 2026, 00:06 |

---

## Sesi 1 — 11 Desember 2026: membangun tiga fitur utama

**Permintaan pengguna:**

> Lanjutkan aplikasi web PHP Native CatatTugas yang sudah ada di folder proyek ini menjadi versi baru dengan ketentuan berikut:
>
> 1. Kembangkan menjadi 3 fitur utama yang berfungsi (tetap tanpa login, menyimpan data di `$_SESSION`, dan memiliki 3 data contoh awal dari mata kuliah berbeda):
>    - **Fitur 1 (Tambah Tugas + Validasi Batas):** form tambah tugas baru (Nama Tugas, Mata Kuliah, Tenggat Waktu). Panjang Nama Tugas **maksimal 50 karakter** (`mb_strlen($nama_tugas, 'UTF-8') > 50` di PHP). Jangan pasang `maxlength="50"` agar pengguna tetap bisa mencoba 51 karakter dan melihat pesan penolakan server.
>    - **Fitur 2 (Filter berdasarkan Mata Kuliah):** dropdown filter di atas tabel yang otomatis menampilkan daftar unik Mata Kuliah dari data tugas (plus opsi "Semua Mata Kuliah"), memakai parameter GET atau POST.
>    - **Fitur 3 (Ubah Status & Hapus Tugas):** tombol per baris untuk membalik status "Belum Selesai"/"Selesai" (nama dicoret + badge hijau bila selesai), tombol Hapus per baris, serta tombol "Reset Data Contoh" untuk mengembalikan 3 tugas awal.
> 2. Perbarui README.md agar menjelaskan ketiga fitur, aturan 50 karakter, dan cara menjalankan aplikasi.

**Hasil:**

- `index.php` ditulis ulang dari tampilan kartu menjadi **tabel**; tiap tugas diberi `id` unik agar aksi tetap tepat sasaran setelah pengurutan/penghapusan.
- Modal tambah tugas berisi tiga isian sesuai ketentuan (field "Detail Tugas" yang lama dihapus saat itu).
- Validasi server `mb_strlen($nama, 'UTF-8') > 50` menolak nama terlalu panjang dengan menyebut jumlah karakter aktual; tanpa `maxlength` pada `<input>`.
- Semua aksi memakai pola POST → redirect; filter `GET index.php?matkul=...` dipertahankan saat tambah/ubah status/hapus, nilai filter tak dikenal diabaikan.
- Reset data contoh mengembalikan 3 tugas (Pemrograman Web, Basis Data, Algoritma & Struktur Data).
- `README.md` diperbarui: tiga fitur, aturan 50 karakter beserta contoh pesan penolakan, prasyarat `mbstring`, cara menjalankan (built-in server & XAMPP), langkah penggunaan.

**Verifikasi:** `php -l index.php` bersih; uji `php -S` + curl dengan cookie sesi — 51 karakter ditolak (termasuk 51 karakter multibyte `é`), tepat 50 karakter diterima, filter menampilkan 1 tugas, toggle/hapus/reset bekerja, log server tanpa error. Tampilan HTML tidak diperiksa di browser (hanya markup hasil curl).

---

## Sesi 2 — 13 Desember 2026, 08:14: migrasi penyimpanan ke MySQL

**Permintaan pengguna:**

> apakah website saat ini menggunakan database? jika tidak tolong ganti agar menggunakan database. Gunakan Mysql saja.

**Hasil:**

- Jawaban: sebelumnya **belum** memakai database — data tugas disimpan di `$_SESSION` sehingga hilang saat sesi berakhir.
- **`config.php` (baru):** koneksi PDO MySQL, pengaturan lewat env `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` (default `127.0.0.1:3306`, database `catattugas`, user `root` tanpa password). Database dan tabel dibuat otomatis saat pertama dibuka, lalu diisi 3 data contoh bila tabel kosong.
- **`index.php`:** seluruh operasi data diganti ke query PDO — tambah (`INSERT`), ubah status (`UPDATE ... SET selesai = 1 - selesai`), hapus (`DELETE`), reset (`DELETE` + seed ulang + reset `AUTO_INCREMENT`); filter dan daftar mata kuliah unik diambil dari database. Session hanya dipakai untuk flash message/form sementara. Ditambah validasi format tanggal agar input tanggal tidak valid tidak memicu error SQL.
- **`database.sql` (baru):** skema `tugas` (`id`, `nama VARCHAR(50)`, `matkul`, `deadline DATE`, `selesai`, `dibuat_pada`) plus seed data contoh, untuk setup manual/phpMyAdmin.
- **`README.md`:** bagian teknologi, struktur proyek, cara menjalankan (MySQL wajib aktif), dan catatan penyimpanan data diperbarui.

**Verifikasi:** `php -l index.php` dan `php -l config.php` lolos. Uji koneksi live belum bisa dijalankan saat itu karena server MySQL lokal tidak aktif (`SQLSTATE[HY000] [2002] Connection refused`), sehingga alur CRUD belum teruji terhadap database sungguhan pada sesi ini.

---

## Sesi 3 — 13 Desember 2026, 08:22: InfinityFree dan pengembangan lanjutan

### 3.1 Cara memasukkan database ke hosting InfinityFree (08:22)

> bagaimana cara memasukkan database ke hostingan infinityfree projek ini?

Dijelaskan alur deploy lewat Control Panel (tanpa SSH/environment variable):

1. **MySQL Databases** di Control Panel → buat database → catat `sqlXXX.infinityfree.com`, `if0_XXXXXXXX_namadb`, `if0_XXXXXXXX`, password, port `3306`.
2. **phpMyAdmin** → tab Import → pilih `database.sql` (opsional tetapi disarankan).
3. Isi kredensial koneksi langsung di `config.php`.
4. Upload `index.php` dan `config.php` ke `htdocs/` lewat File Manager/FTP.

`config.php` disesuaikan agar benar-benar jalan di hosting: perintah `CREATE DATABASE` dibungkus `try/catch`, karena user database InfinityFree tidak berizin membuat database (kalau dipaksa, impor gagal dengan `#1044 Access denied`).

### 3.2 Kolom Detail Tugas (08:33)

> tunggu dulu kenapa detail tugas kuliah tidak ada? seharusnya ada

Diklarifikasi dulu, lalu pengguna memilih opsi **"Belum ada kolom Detail/Deskripsi"**. Kolom dibuat **opsional** agar alur tambah tugas tidak berubah.

- **`config.php`:** `detail TEXT NULL` pada `CREATE TABLE` (setelah `matkul`), migrasi otomatis lewat `information_schema.COLUMNS` + `ALTER TABLE tugas ADD COLUMN detail TEXT NULL AFTER matkul`, serta detail pada `dataContohAwal()` dan `seedDataContoh()`.
- **`index.php`:** `detail` masuk semua `SELECT`, dibaca dari POST (disimpan `NULL` bila kosong), disimpan ke `$_SESSION['form_tambah']`, textarea **Detail Tugas** (opsional) di modal, tampil sebagai teks kecil di bawah nama tugas dengan `nl2br(htmlspecialchars(...))` + CSS `.task-detail`.
- **`database.sql`:** kolom `detail` dan detail pada 3 baris data contoh; `INSERT ... SELECT` disesuaikan ke 5 kolom.
- **`README.md`:** isian Detail Tugas, catatan opsional, dan langkah pemakaian diperbarui.

**Verifikasi:** lint PHP bersih; `database.sql` diimpor ke database sementara (3 baris berdetail); migrasi pada tabel versi lama menambah kolom di posisi setelah `matkul` dan halaman tetap 200; detail dua baris tersimpan apa adanya; form yang ditolak tetap mempertahankan detail. Database dan server uji dibersihkan.

### 3.3 Detail pada data contoh lama (08:40)

> pada data contoh juga tambahkan isi detail

Data contoh di kode sudah berdetail, tetapi baris contoh yang sudah tersimpan sebelum kolom `detail` ada masih kosong.

- **`config.php`:** fungsi baru `lengkapiDetailContoh()` dipanggil dari `siapkanTabel()`. Fungsi ini hanya `UPDATE` baris yang nama + mata kuliahnya cocok data contoh **dan** `detail` masih `NULL`/kosong, sehingga tulisan pengguna tidak pernah ditimpa.

Isi detail data contoh: praktikum modul 5 (Pemrograman Web), makalah normalisasi 3NF (Basis Data), kuis sorting & searching (Algoritma & Struktur Data).

**Verifikasi:** lint bersih; database uji dengan 4 baris — dua contoh kosong terisi, contoh yang sudah punya teks sendiri tetap utuh, baris non-contoh tidak disentuh; halaman 200 dan detail tampil.

### 3.4 Memperbarui README dan membuat catatan sesi (09:00)

> perbarui README.md agar sesuai dengan keadaan website sekarang, Serta buatkan file sesi_chat.md berdasarkan semua chat messages.json yang ada pada folder projek ini

- `README.md` disesuaikan: Detail Tugas pada deskripsi solusi dan fitur, penyimpanan `NULL`, detail pada Reset Data Contoh, panduan upload InfinityFree (termasuk `ALTER TABLE` manual), catatan migrasi otomatis dan pengisian detail data contoh, serta `sesi_chat.md` pada struktur proyek.
- `sesi_chat.md` versi pertama dibuat dari riwayat sesi berjalan, karena saat itu `messages.json` tidak ditemukan di folder proyek.

### 3.5 Peringatan batas 50 karakter di form (09:43)

> saat misalnya melewati batas 50 karakter kasih ada peringatan supaya jelas apa yang terjadi dalam inputan form

Versi pertama: penghitung karakter (`18/50`) dan peringatan merah live saat mengetik, memakai JavaScript `Array.from(...)` (setara `mb_strlen` UTF-8). Validasi server tetap penentu akhir.

### 3.6 Revisi: tanpa penghitung, pemberitahuan setelah dikirim (09:49)

> tidak usah ada counter 0/50 itu cukup peringati begini: setelah dikirimi kalau melewati 50 batas karakter maka form akan muncul kembali dengan isi yang sama tapi kali ini dengan pemberitahuan kalau tidak diterima karena melewati batas 50 begitu paham?

- Penghitung `0/50` dan JavaScript live warning dihapus.
- `index.php` (POST): saat nama melewati batas, jumlah karakter disimpan sekali di `$_SESSION['form_error_nama']`.
- `index.php` (tampilan): nilai itu dibaca menjadi `$formErrorNama` lalu dihapus; modal menampilkan `alert-danger` **"Tugas tidak diterima."** dengan rincian jumlah karakter terkirim, batas 50, dan jumlah kelebihan; input Nama Tugas memakai kelas `is-invalid`.

**Verifikasi:** lint bersih; halaman normal tidak memuat kotak pemberitahuan; POST nama 53 karakter menampilkan rincian 53/50/3 karakter, input border merah, modal terbuka dengan isian sebelumnya, database tetap 3 data contoh.

### 3.7 Sumber riwayat sesi yang benar (09:51)

> dan juga sesi chat yang sebelumnya sya maksud adalah yang berada pada file chat-messages.json yang ada di folder `C:\Users\LENOVO\.config\manicode\projects\UTS_IPPL\chats`

Ketiga `chat-messages.json` dibaca, lalu `sesi_chat.md` ini ditulis ulang agar mencakup seluruh sesi (11 Des dan dua sesi 13 Des), bukan hanya sesi berjalan.

---

## Sesi 4 — 20 Desember 2026: analisis white-box UAS IPPL


### 4.1 Instruksi tugas dan fungsi yang dianalisis (00:08)

**Permintaan pengguna:**

> projeknya disini C:\Project freebuff\UAS_IPPL
>
> dan ini adalah instruksi tugasnya:
> 1. **Identitas, aplikasi, dan fungsi.** Tulis nama, NIM, kelas, tautan aplikasi di InfinityFree, serta tautan repositori GitHub. Sebutkan nama fungsi, letak kodenya, dan perilaku yang diharapkan.
> 2. **Graf alur kontrol dan kompleksitas.** Beri label pada simpul CFG agar urutan jalur bisa dirujuk. Tampilkan perhitungan kompleksitas siklomatik.
> 3. **Jalur dan hasil uji.** Sajikan urutan simpul, masukan, hasil yang diharapkan, hasil aktual, serta bukti eksekusi setiap jalur yang diuji. Jelaskan alasannya jika suatu jalur tidak bisa dijalankan.
> 4. **Kesimpulan dan tindak lanjut.** Jelaskan perilaku fungsi yang berhasil diperiksa. Jika ada cacat, sertakan penyebab, perbaikan, dan hasil uji ulang.
>

**Hasil analisis fungsi:**

- Fungsi yang diuji adalah `statusDeadline(string $deadline): array` pada `index.php` baris 211–230 dan dipanggil pada baris 530 saat tabel daftar tugas dirender.
- Fungsi menghitung selisih hari antara `deadline` dan tanggal hari ini, lalu mengembalikan `class` untuk warna chip dan `teks` untuk label tenggat.
- Perilaku yang diharapkan:

  | Kondisi selisih | Class | Teks |
  |---|---|---|
  | `< 0` | `chip-overdue` | `Terlambat X hari` |
  | `= 0` | `chip-soon` | `Hari ini` |
  | `= 1` | `chip-soon` | `Besok` |
  | `2` sampai `3` | `chip-soon` | `X hari lagi` |
  | `> 3` | `chip-normal` | `X hari lagi` |

- Fungsi ini mengasumsikan tanggal masukan valid karena format `Y-m-d` sudah divalidasi pada alur tambah tugas di `index.php` baris 104–109 dan deadline disimpan pada kolom MySQL bertipe `DATE`.

### 4.2 CFG, kompleksitas siklomatik, dan jalur dasar

**Hasil analisis:**

- Simpul CFG diberi nomor 1–12: 1 = masuk, 2 = proses menghitung selisih, 3/5/7/9 = keputusan D1–D4, 4/6/8/10/11 = pengembalian R1–R5, dan 12 = keluar.
- Jumlah sisi berarah `E = 15` dan jumlah simpul `N = 12`.
- Kompleksitas siklomatik dihitung dengan `V(G) = E - N + 2 = 15 - 12 + 2 = 5`.
- Pemeriksaan silang menghasilkan nilai yang sama: `V(G) = P + 1 = 4 + 1 = 5`, karena terdapat empat keputusan biner.
- Lima jalur independen yang harus diuji adalah:

  | Jalur | Urutan simpul | Kondisi |
  |---|---|---|
  | P1 | 1 → 2 → 3 → 4 → 12 | D1 = Ya, selisih `< 0` |
  | P2 | 1 → 2 → 3 → 5 → 6 → 12 | D1 = Tidak, D2 = Ya, selisih `= 0` |
  | P3 | 1 → 2 → 3 → 5 → 7 → 8 → 12 | D1–D2 = Tidak, D3 = Ya, selisih `= 1` |
  | P4 | 1 → 2 → 3 → 5 → 7 → 9 → 10 → 12 | D1–D3 = Tidak, D4 = Ya, selisih `2`–`3` |
  | P5 | 1 → 2 → 3 → 5 → 7 → 9 → 11 → 12 | D1–D4 = Tidak, selisih `> 3` |

- Label “Tidak” pada sisi tanpa syarat dari simpul 2 ke simpul 3 pada gambar CFG dihapus karena sisi tersebut bukan hasil keputusan.

### 4.3 Eksekusi uji

Pengujian ulang dijalankan pada 20 Desember 2026 dengan `today = 2026-12-20` (Asia/Makassar), PHP 8.3.6, dan MariaDB 10.11.14.

| Jalur | Masukan deadline | Hasil diharapkan | Hasil aktual | Bukti |
|---|---|---|---|---|
| P1 | 2026-12-18, selisih -2 | `chip-overdue`, “Terlambat 2 hari” | Sama | CLI |
| P2 | 2026-12-20, selisih 0 | `chip-soon`, “Hari ini” | Sama | CLI |
| P3 | 2026-12-21, selisih +1 | `chip-soon`, “Besok” | Sama | CLI |
| P4 | 2026-12-23, selisih +3 | `chip-soon`, “3 hari lagi” | Sama | CLI |
| P5 | 2026-12-25, selisih +5 | `chip-normal`, “5 hari lagi” | Sama | CLI |

**Verifikasi:**

- Keluaran CLI menunjukkan `Total lulus: 5 / 5`.
- Cakupan sisi CFG mencapai `15 / 15 (100%)`.

### 4.4 Kesimpulan analisis dan pemahaman hasil

- Seluruh jalur P1–P5 dapat dijalankan; tidak ada jalur yang mustahil (*infeasible path*) karena kondisi D1–D4 membagi selisih hari menjadi kelompok yang saling lepas: `< 0`, `0`, `1`, `2–3`, dan `> 3`.
- Nilai `V(G) = 5` berarti lima jalur independen cukup untuk mencakup seluruh simpul dan sisi CFG pada fungsi ini.
- Kasus P4 memakai selisih `+3` sebagai wakil batas atas cabang D4. Selisih `+2` melewati urutan simpul yang sama, sehingga tidak memerlukan jalur dasar tambahan.
- Tidak ditemukan cacat logika pada `statusDeadline()`, sehingga tidak ada perbaikan kode dan uji ulang akibat cacat yang perlu dilakukan.
- Batas ruang lingkupnya adalah tanggal tidak valid tidak diuji langsung pada fungsi ini karena validasi format dilakukan sebelum data disimpan.


### 4.5 Tanya jawab analisis lanjutan (00:36)

**Pertanyaan pengguna:**

> Kenapa kompleksitas siklomatiknya 5?

**Jawaban:**

Kompleksitas siklomatiknya 5 karena CFG `statusDeadline()` memiliki 15 sisi (`E = 15`) dan 12 simpul (`N = 12`), sehingga `V(G) = E - N + 2 = 15 - 12 + 2 = 5`. Hasil yang sama diperoleh dari empat keputusan biner D1–D4: `V(G) = P + 1 = 4 + 1 = 5`. Artinya ada lima jalur independen P1–P5 yang perlu diuji agar seluruh simpul dan sisi CFG tercakup.

**Pertanyaan pengguna:**

> Kenapa P4 cukup diwakili selisih +3?

**Jawaban:**

P4 adalah jalur untuk kondisi D4 = Ya, yaitu `$selisih <= 3`, setelah D1–D3 bernilai Tidak. Karena selisih yang sudah melewati D1–D3 pasti lebih besar dari 1, nilai yang masuk P4 adalah 2 atau 3. Keduanya melewati urutan simpul yang sama, yaitu 1 → 2 → 3 → 5 → 7 → 9 → 10 → 12, dan menghasilkan `chip-soon`. Selisih +3 dipilih karena merupakan batas atas cabang tersebut; selisih +2 boleh ditambahkan sebagai uji batas tambahan, tetapi tidak menambah jalur independen baru.

**Pertanyaan pengguna:**

> Apa bukti semua jalur benar-benar teruji?

**Jawaban:**

Buktinya ada pada keluaran CLI untuk P1–P5 yang mencatat masukan deadline, urutan simpul, class dan teks aktual, serta status LULUS untuk setiap jalur, dengan ringkasan `Total lulus: 5 / 5` dan cakupan sisi CFG `15 / 15 (100%)`. Hasil tersebut menunjukkan kelima jalur benar-benar dieksekusi, bukan hanya dirancang di CFG.


---

## Ringkasan Berkas yang Berubah

- **`index.php`** — tiga fitur utama (tambah + validasi, filter, status/hapus/reset) dalam tampilan tabel; migrasi penyimpanan ke PDO/MySQL; kolom Detail Tugas (textarea, simpan, tampil); pemberitahuan "Tugas tidak diterima." di dalam form saat nama melewati 50 karakter.
- **`config.php`** — koneksi PDO MySQL; pembuatan database/tabel otomatis (dengan `try/catch` untuk hosting); kolom `detail` + migrasi otomatis; `lengkapiDetailContoh()`; 3 data contoh berdetail.
- **`database.sql`** — skema `tugas` (`id`, `nama VARCHAR(50)`, `matkul`, `detail TEXT NULL`, `deadline`, `selesai`, `dibuat_pada`) + 3 data contoh berdetail.
- **`README.md`** — fitur, aturan 50 karakter, setup lokal, panduan InfinityFree, catatan penyimpanan data.
- **`sesi_chat.md`** — dokumen ini, termasuk ringkasan analisis UAS IPPL pada Sesi 4.

## Status Akhir

- Aplikasi berjalan di lokal dengan PHP 8.3 + MySQL 8.0.30; semua perubahan terakhir sudah diverifikasi lewat `php -l` dan uji HTTP dengan database sementara yang kemudian dihapus.
- Belum ada commit git; perubahan masih berada di working tree.
- Langkah lanjutan yang mungkin: unggah ulang `config.php` dan `index.php` terbaru ke InfinityFree lalu cek tampilan di sana (kolom `detail` dan detail data contoh terisi otomatis saat halaman pertama dibuka).
