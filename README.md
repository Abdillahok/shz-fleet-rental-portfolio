# CV. Setia Hati Zikir — B2B Industrial Fleet Rental System

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-MariaDB_10.4+-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Frontend-HTML5_%7C_CSS3_%7C_JS-f59e0b?style=flat-square)
![Demo](https://img.shields.io/badge/Live_Demo-Vercel_%7C_GitHub_Pages-10b981?style=flat-square)

### Live Portfolio Demo
- **Vercel:** https://shz-fleet-rental-portfolio.vercel.app
- **GitHub Pages:** https://abdillahok.github.io/shz-fleet-rental-portfolio/

Aplikasi web manajemen penyewaan armada industri (sektor migas, pertambangan, dan logistik site) yang dibangun dengan **PHP Native + MySQLi**. Sistem mendukung penyewaan **individual maupun korporat (B2B)** mulai dari katalog armada, keranjang multi-unit, validasi ketersediaan tanggal, permintaan penawaran khusus (*quote request*), penerbitan kontrak/SPA, pelacakan pembayaran & invoice, hingga manajemen perawatan armada dan laporan admin.

> **Catatan Portfolio & Privasi:**
> Karena GitHub Pages dan Vercel hanya menjalankan situs statis (bukan PHP + MySQL), repository ini menyertakan folder **`demo/`** berisi versi preview statis HTML/CSS/JS dengan **data dummy** agar tampilan dan alur utama bisa langsung dicoba secara live. Seluruh kredensial SMTP, database dump asli, dan dokumen upload pribadi (KTP, KK, NPWP, SIUP, STNK/KIR/SIO, bukti bayar, kontrak asli) dikecualikan melalui `.gitignore`.

---

## Fitur Utama

### 1. Portal Publik & Customer (Individual)
- **Landing Page Industrial B2B:** Hero slideshow responsif, mitra industri, armada unggulan, komitmen K3LH/HSE, peta lokasi, dan form pesan.
- **Katalog & Detail Armada (`car-listing.php`, `vehical-details.php`):** Filter merek/tipe, status ketersediaan unit, spesifikasi teknis, dan kelengkapan safety.
- **Keranjang Multi-Unit & Cek Jadwal (`process_cart_booking.php`, `check_booking_availability.php`):** Validasi bentrok tanggal otomatis terhadap tabel `cek_booking`, batch booking (`batch_id`), kalkulasi durasi (min. 30 hari) dan opsi driver.
- **Akun & Keamanan:** Registrasi & profil dengan upload KTP/KK, password hashing (`password_hash`), dan pemulihan password via **OTP Email (SMTP)**.

### 2. Portal Korporat (B2B)
- **Registrasi Perusahaan (`corporate-register.php`):** Pengajuan profil perusahaan lengkap dengan dokumen legalitas (NPWP/SIUP) dan status approval admin (`pending` / `approved` / `rejected` / `suspended`).
- **Quote Request (`corporate-quote-request.php`, `corporate-quote.php`):** Permintaan penawaran kustom (jumlah unit, durasi, lokasi site, dokumen lampiran).
- **Dashboard Korporat (`corporate-dashboard.php`):** Ringkasan booking, kontrak aktif/SPA (`contracts`), assignment armada (`fleet_assignments`), dan tagihan/invoice (`invoices`).

### 3. Panel Operasional Admin (`admin/`)
- **Manajemen Armada & Merek:** CRUD unit (`mobil`), merek (`merek`), multi-foto, serta dokumen legalitas kendaraan (STNK, KIR, SIO).
- **Transaksi & Verifikasi Pembayaran:** Kelola status sewa, batch transaksi, unggah/tanda tangan kontrak SPA, dan verifikasi pembayaran (`payment_tracking`).
- **Maintenance & Servis (`servis.php`):** Pencatatan riwayat perawatan (`maintenance_records`), KM/jam servis, dan biaya perawatan.
- **Penugasan & Laporan:** Manajemen driver, penugasan armada, pesan masuk, CMS halaman statis (`tblpages`), cetak & export laporan (`laporan_cetak.php`, `laporan_export.php`).

---

## Struktur Direktori

```text
shz/
├── admin/                      # Panel operasional admin (PHP)
├── assets/                     # Stylesheet, JS, font, dan aset visual publik
├── database/
│   └── schema.sql              # Skema database bersih + data dummy (tanpa data asli)
├── demo/                       # Versi statis portfolio siap deploy (Vercel / GitHub Pages)
│   ├── index.html              # Landing page & showcase arsitektur sistem
│   ├── armada.html             # Katalog interaktif + detail modal + simulasi booking & cart
│   ├── layanan.html            # Layanan, alur sewa & area operasional
│   ├── tentang-kami.html       # Profil perusahaan, visi misi & legalitas
│   ├── css/demo.css            # Styling dark-steel & industrial gold
│   ├── js/fleet-data.js        # Data dummy armada & skema arsitektur
│   └── js/demo-app.js          # Logika filter, kalkulator sewa, cart (localStorage), modal
├── includes/
│   ├── config.example.php      # Template koneksi database
│   ├── smtp_config.example.php # Template konfigurasi SMTP
│   ├── header.php, footer.php  # Komponen layout & modal konfirmasi kustom
│   └── ...                     # Helper, cart script, OTP/SMTP handler
├── *.php                       # Halaman publik, booking, & portal korporat
├── vercel.json                 # Konfigurasi deployment statis Vercel (outputDirectory: demo)
└── .gitignore                  # Proteksi kredensial, SQL asli & dokumen upload
```

---

## Skema Database Utama (`database/schema.sql`)

Total **16 tabel** saling berelasi:
- **Master & Katalog:** `merek`, `mobil`, `tblpages`
- **Akun & Korporat:** `admin`, `users`, `corporate_profiles`, `otp_verifications`
- **Transaksi & Kontrak:** `booking`, `cek_booking`, `quote_requests`, `contracts`, `fleet_assignments`
- **Keuangan:** `invoices`, `payment_tracking`
- **Operasional & Komunikasi:** `maintenance_records`, `contactus`, `contactusinfo`

---

## Menjalankan Secara Lokal (Full-Stack PHP + MySQL)

1. Pasang **XAMPP** (Apache + MariaDB/MySQL, PHP 8.x).
2. Salin project ke `htdocs/shz`.
3. Buat database baru bernama `rental_shz` di phpMyAdmin, lalu import **`database/schema.sql`**.
4. Salin file contoh konfigurasi:
   - `includes/config.example.php` → `includes/config.php`
   - `includes/smtp_config.example.php` → `includes/smtp_config.php` (isi kredensial SMTP jika menguji fitur OTP email)
5. Akses di browser: `http://localhost/shz/`

---

## Publish Live Demo Statis (Vercel / GitHub Pages)

- **Vercel:** Hubungkan repository ini ke Vercel. File `vercel.json` sudah mengarahkan `outputDirectory` ke folder `demo/`, sehingga langsung tayang sebagai situs statis.
- **GitHub Pages:** Aktifkan GitHub Pages dari branch `main` menggunakan GitHub Actions atau arahkan ke isi folder `demo/`.
- **Catatan Keamanan:** Pastikan selalu mengecek `git status` sebelum commit agar file `includes/smtp_config.php`, SQL dump asli, dan folder dokumen (`image/id/`, `image/bukti/`, `admin/img/vehicleimages/*.pdf`) tetap tidak ter-stage.

---

## Teknologi yang Digunakan

- **Backend (Full App):** PHP 8.x, MySQLi (Prepared Statements), Session Security (`HttpOnly`, `Strict Mode`), SMTP Email & OTP
- **Frontend:** HTML5, CSS3 (Custom Dark-Steel / Industrial Gold Theme), Bootstrap 3, JavaScript (ES6)
- **Live Demo Preview:** Pure Static HTML/CSS/JS + `localStorage` (tanpa dependensi server)

---

## Author

- **Abdillah Oktavian Syaputra**
- Email: [abdioktavian67661@gmail.com](mailto:abdioktavian67661@gmail.com)
- LinkedIn: [linkedin.com/in/abdillah-oktavian-syaputra-7b5a48261](https://www.linkedin.com/in/abdillah-oktavian-syaputra-7b5a48261)
- GitHub: [github.com/Abdillahok](https://github.com/Abdillahok)

