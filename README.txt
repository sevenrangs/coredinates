================================================================================
TPScoredinates
Mapping Waste, Defining Coordinates.
Geospatial Waste Information System | Banjarmasin, South Kalimantan, Indonesia
Minimalist Neo-Brutalism Edition
================================================================================

DESKRIPSI SINGKAT
-----------------
TPScoredinates adalah aplikasi Web Sistem Informasi Geografis (SIG) persampahan
Kota Banjarmasin berbasis PHP Native 8.x (PDO), MySQL/MariaDB, Bootstrap 5,
Lucide Icons, Leaflet 1.9.4, dan Leaflet-Geoman Free 2.20.9.

Aplikasi ini memetakan dan mengelola lokasi fasilitas persampahan (Marker),
jangkauan radius layanan (Circle), serta zona pengelolaan wilayah (Polygon)
dalam format GeoJSON (WGS84 / EPSG:4326) di atas peta dasar OpenStreetMap.
Seluruh aplikasi berjalan langsung di Laragon atau XAMPP tanpa Node.js, Docker,
atau proses build tambahan.

IDENTITAS VISUAL (MINIMALIST NEO-BRUTALISM)
-------------------------------------------
Prinsip Desain : "Bold in form. Clear in function. Grounded in geography."
Tipografi      : Space Grotesk (heading dan brand) + Inter (teks dan data)
Ikonografi     : Lucide Icons (monokrom, sederhana, konsisten)

Design Tokens Warna:
- Brutal Black  : #171717 (Tipografi utama, border 2px, hard shadow 4px)
- Signal Yellow : #F5D547 (Primary CTA, status navigasi aktif, aksen utama)
- Electric Blue : #2855D9 (Secondary CTA, focus outline input, aksen sekunder)
- Paper White   : #F8F7F1 (Latar belakang utama aplikasi)
- Pure White    : #FFFFFF (Permukaan card, panel, input, dan tabel)
- Soft Gray     : #E8E7E0 (Permukaan sekunder dan header panel)

Catatan Peta:
Tile OpenStreetMap ditampilkan murni tanpa filter atau overlay warna agar
akurasi visual dan keterbacaan geografis Kota Banjarmasin tetap terjaga.

CATATAN PENTING KETERBUKAAN DATA
--------------------------------
1. Aplikasi ini BUKAN sistem sensor IoT real-time. Seluruh atribut fasilitas
   diperbarui secara manual oleh Administrator melalui Dashboard Admin.
2. Data awal pada file SQL yang bertanda "[Contoh]" adalah DATA SIMULASI/CONTOH
   untuk pengujian Marker, Circle, dan Polygon di 5 kecamatan Kota Banjarmasin,
   dan BUKAN merupakan klaim data resmi maupun fakta lapangan.
3. Objek Circle menggambarkan representasi jangkauan spasial berbentuk radius
   (meter), BUKAN hasil analisis jarak tempuh aktual jaringan jalan.
4. Pengguna disarankan memverifikasi koordinat dan memperbarui data melalui
   Dashboard Admin sebelum dipublikasikan.

================================================================================
PANDUAN INSTALASI CEPAT DI WINDOWS (LARAGON / XAMPP)
================================================================================
1. Ekstrak folder proyek ini ke direktori web server lokal (nama folder bebas):
   - Laragon : C:\laragon\www\Coredinates
   - XAMPP   : C:\xampp\htdocs\Coredinates

2. Jalankan layanan Apache dan MySQL/MariaDB di Laragon atau XAMPP Control Panel.

3. Pasang Database MySQL (pilih salah satu cara berikut):

   CARA A - OTOMATIS (PALING MUDAH):
   Langsung buka aplikasi di browser:
     http://localhost/Coredinates/
   Jika layanan MySQL sudah aktif (host: localhost, user: root, password kosong),
   aplikasi akan otomatis membuat database "db_tpscoredinates" dan mengimpor
   file "db_tpscoredinates.sql" beserta seluruh data Marker, Circle,
   dan Polygon pada akses pertama.

   CARA B - MANUAL VIA PHPMYADMIN (SEPERTI PROJECT CRUD STANDAR):
   a. Buka http://localhost/phpmyadmin
   b. Buat database baru bernama: db_tpscoredinates
   c. Pilih database "db_tpscoredinates", buka tab "Import"
   d. Pilih file: db_tpscoredinates.sql (berada langsung di folder utama)
   e. Klik tombol "Import" / "Go"

4. Konfigurasi koneksi berada di file config/koneksi.php:
   - $host   = "localhost"
   - $user   = "root"
   - $pass   = ""
   - $dbname = "db_tpscoredinates"

5. Buka aplikasi TPScoredinates melalui browser:
   - Laragon : http://coredinates.test/ atau http://localhost/Coredinates/
   - XAMPP   : http://localhost/Coredinates/

6. Untuk masuk ke Dashboard Admin & uji CRUD Peta/Data, klik "Login" atau buka:
   http://localhost/Coredinates/login.php

7. Fitur yang siap diuji:
   - Halaman Depan (Beranda) : Statistik live MySQL, pratinjau peta interaktif
     Marker/Circle/Polygon, dan profil penyusun.
   - Peta Interaktif Publik  : Filter kategori, pencarian, layer Marker/Circle/Polygon.
   - Data Lokasi & Kategori  : Tabel pencarian, filter, paginasi, fokus ke peta.
   - Admin Kelola Peta       : CRUD langsung di peta dengan Leaflet-Geoman
     (gambar, edit, geser, potong, dan hapus Marker, Circle, serta Polygon).
   - Admin Data Lokasi & Kategori : CRUD penuh via tabel dan modal form.

================================================================================
AKUN LOGIN ADMIN PENGUJIAN
================================================================================
- Username : admin
- Password : admin123

PERINGATAN KEAMANAN:
Password disimpan dalam bentuk bcrypt hash (password_hash PHP). Segera ganti
password bawaan melalui menu Admin -> Profil -> Ubah Password sebelum aplikasi
digunakan di lingkungan produksi.

================================================================================
DEPENDENSI FRONTEND (CDN)
================================================================================
Aplikasi menggunakan CDN publik berikut (membutuhkan koneksi internet untuk
memuat font, ikon, aset frontend, dan tile peta OpenStreetMap):
- Google Fonts           : Space Grotesk & Inter
- Bootstrap 5.3.3        : https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/
- Lucide Icons 0.468.0   : https://cdn.jsdelivr.net/npm/lucide@0.468.0/
- Leaflet 1.9.4          : https://cdn.jsdelivr.net/npm/leaflet@1.9.4/
- Leaflet-Geoman 2.20.9  : https://cdn.jsdelivr.net/npm/@geoman-io/leaflet-geoman-free@2.20.9/
- OpenStreetMap Tiles    : https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png

================================================================================
SUMBER DATA & REFERENSI VERIFIKASI
================================================================================
Untuk mengganti data contoh dengan data resmi dan terverifikasi Kota Banjarmasin,
silakan merujuk dan memverifikasi melalui portal berikut:
- Geoportal Banjarmasin        : https://geoportal.banjarmasinkota.go.id/
- Geoportal Palapa Banjarmasin : https://geoportalpalapa.banjarmasinkota.go.id/
- Satu Data Banjarmasin        : https://satudata.banjarmasinkota.go.id/
- Satu Data Indonesia          : https://data.go.id/
- BPS Kota Banjarmasin         : https://banjarmasinkota.bps.go.id/
- OpenStreetMap                : https://www.openstreetmap.org/

Catatan: Data contoh bawaan pada file SQL belum diambil langsung secara otomatis
dari portal-portal di atas.

================================================================================
STRUKTUR FOLDER UTAMA
================================================================================
Coredinates/
├── admin/
│   ├── index.php          (Redirect ke dashboard admin)
│   ├── dashboard.php      (Dashboard editorial, peta persebaran, distribusi data)
│   ├── peta.php           (Editor Peta Leaflet-Geoman CRUD + GeoJSON)
│   ├── fasilitas.php      (CRUD Tabel Data Lokasi + pencarian & paginasi)
│   ├── kategori.php       (CRUD Data Kategori + proteksi relasi FK)
│   ├── profil.php         (Edit Profil Mahasiswa + Upload Foto + Ganti Password)
│   └── logout.php         (Hapus session aman)
├── api/
│   ├── objek-list.php     (GET daftar objek spasial + dukungan ?format=geojson)
│   ├── objek-create.php   (POST tambah objek spasial - Admin & CSRF)
│   ├── objek-update.php   (POST/PUT update atribut & geometri - Admin & CSRF)
│   ├── objek-delete.php   (POST/DELETE hapus objek - Admin & CSRF)
│   ├── kategori-list.php  (GET daftar kategori & jumlah objek)
│   └── statistik.php      (GET statistik dinamis)
├── assets/
│   ├── css/style.css      (Design system Minimalist Neo-Brutalism TPScoredinates)
│   ├── js/map-utils.js    (Helper marker, popup, layer, normalisasi polygon)
│   ├── js/map-public.js   (Peta interaktif publik, filter, fokus objek)
│   ├── js/map-admin.js    (Integrasi Leaflet-Geoman CRUD AJAX)
│   └── img/
│       ├── logo-mark.svg  (Logo geometris crosshair & coordinate marker)
│       ├── favicon.svg    (Favicon TPScoredinates hitam & kuning)
│       └── default-avatar.svg
├── config/
│   ├── koneksi.php        (Konfigurasi $host, $user, $pass, $dbname)
│   └── database.php       (Koneksi PDO MySQL/MariaDB + auto-import SQL)
├── db_tpscoredinates.sql  (Skema 3 tabel + seed data Marker, Circle, Polygon)
├── includes/
│   ├── auth.php           (Session, CSRF, login/logout, proteksi admin)
│   ├── functions.php      (Validasi geometri, escape XSS, upload foto, statistik)
│   ├── header.php         (Head HTML + Google Fonts + Bootstrap + Leaflet)
│   ├── footer.php         (Footer + Bootstrap JS + Lucide Icons + scripts)
│   ├── navbar.php         (Navigasi publik Neo-Brutalist)
│   └── sidebar.php        (Sidebar & topbar dashboard admin)
├── uploads/
│   ├── .gitkeep
│   └── .htaccess          (Mencegah eksekusi script di folder uploads)
├── index.php              (Beranda publik + statistik + profil penyusun)
├── peta.php               (Peta Persebaran TPS publik)
├── fasilitas.php          (Tabel Data Lokasi publik + pencarian & filter)
├── kategori.php           (Daftar Kategori publik)
├── login.php              (Form Login Admin)
├── README.txt
└── .gitignore
