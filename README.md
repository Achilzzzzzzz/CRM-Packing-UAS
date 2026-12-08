<<<<<<< HEAD
# PackCRM — Mini CRM Perusahaan Pengemasan

Aplikasi web **Mini CRM (Customer Relationship Management)** berbasis **PHP Native** dan **MySQL** untuk perusahaan pengemasan (standing pouch, paper bag, paper cup, food box, kardus, vacuum bag, dan custom box). Proyek ini dirancang modular untuk dikerjakan secara berkelompok oleh **5 mahasiswa Informatika** menggunakan GitHub.

---

## Teknologi yang Digunakan

- **Backend:** PHP Native 8.x (PDO & Prepared Statements, Session, `password_hash` / `password_verify`, CSRF Token)
- **Database:** MySQL (`crm_packaging` — 9 tabel berelasi)
- **Frontend:** HTML5, CSS3, JavaScript, Bootstrap 5.3, Bootstrap Icons, Google Fonts (Inter & Poppins)
- **Grafik Dashboard:** Chart.js 4.4
- **Server Lokal:** XAMPP atau Laragon

---

## Struktur Folder Proyek

```text
crm-packaging/
├── config/
│   ├── app.php                  # Session, auth, CSRF, format helper
│   ├── database.example.php     # Template konfigurasi database
│   └── database.php             # Koneksi PDO ke MySQL
├── database/
│   └── crm_packaging.sql        # Skema 9 tabel & data dummy pengujian
├── assets/
│   ├── css/style.css            # Tema navy sidebar & dashboard modern
│   ├── js/app.js                # Interaksi sidebar & formatter
│   └── images/logo-packcrm.svg  # Logo aplikasi
├── includes/
│   ├── header.php               # Header, topbar, dan flash alert
│   ├── sidebar.php              # Navigasi sidebar (dapat diciutkan)
│   └── footer.php               # Penutup layout & script Bootstrap
├── auth/
│   ├── login.php                # Halaman login
│   └── logout.php               # Proses logout
├── dashboard/
│   └── index.php                # Statistik aktual & grafik Chart.js
├── pelanggan/
│   ├── index.php                # Daftar, cari, & filter pelanggan
│   ├── tambah.php               # Tambah pelanggan
│   ├── edit.php                 # Edit pelanggan
│   └── hapus.php                # Hapus pelanggan (POST + CSRF)
├── produk/
│   └── index.php                # Katalog & CRUD produk pengemasan
├── lead/
│   └── index.php                # Peluang penjualan & Kanban pipeline
├── komunikasi/
│   └── index.php                # Log komunikasi & jadwal follow-up
├── penawaran/
│   └── index.php                # Quotation multi-produk & konversi pesanan
├── pesanan/
│   └── index.php                # Pengelolaan pesanan dari penawaran disetujui
├── produksi/
│   └── index.php                # Monitoring produksi & progress bar
├── .gitignore
├── index.php                    # Redirect ke dashboard / login
└── README.md
```

---

## Panduan Instalasi & Menjalankan Proyek

### 1. Salin Proyek ke Server Lokal
- **XAMPP:** Letakkan folder `crm-packaging` ke dalam `C:\xampp\htdocs\crm-packaging`
- **Laragon:** Letakkan folder `crm-packaging` ke dalam `C:\laragon\www\crm-packaging`

### 2. Import Database MySQL
1. Jalankan **Apache** dan **MySQL** melalui XAMPP Control Panel atau Laragon.
2. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`).
3. Klik menu **Import**, pilih file `database/crm_packaging.sql`, lalu klik **Go / Import**.
4. Database `crm_packaging` beserta 9 tabel (`users`, `pelanggan`, `produk`, `lead`, `komunikasi`, `penawaran`, `detail_penawaran`, `pesanan`, `produksi`) dan data dummy akan otomatis dibuat.

### 3. Konfigurasi Koneksi Database (Opsional)
Secara bawaan `config/database.php` menggunakan kredensial lokal standar XAMPP/Laragon (`host: 127.0.0.1`, `user: root`, `pass: ''`, `dbname: crm_packaging`).
Jika MySQL Anda memakai password atau port berbeda:
1. Salin `config/database.example.php` menjadi `config/database.local.php`.
2. Sesuaikan `host`, `port`, `user`, dan `pass` di `config/database.local.php` (file ini otomatis diabaikan oleh `.gitignore`).

### 4. Jalankan di Browser
- **XAMPP / Laragon:** Buka `http://localhost/crm-packaging/`
- **Atau via PHP Built-in Server:**
  ```bash
  cd crm-packaging
  php -S localhost:8000
  ```
  Lalu buka `http://localhost:8000/`.

---

## Akun Pengujian (Dummy)

| Role | Email | Password | Hak Akses |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@packcrm.id` | `admin123` | Akses seluruh data, CRUD produk, kelola semua pelanggan, lead, penawaran, pesanan, dan progres produksi |
| **Sales 1** | `budi@packcrm.id` | `sales123` | Kelola pelanggan ditugaskan, lead, komunikasi, buat penawaran & pesanan miliknya, lihat katalog produk & progres produksi |
| **Sales 2** | `siti@packcrm.id` | `sales123` | Sama seperti Sales 1 dengan cakupan data pelanggan masing-masing |

---

## Pembagian Tugas Kelompok & Struktur Branch GitHub

| Anggota | Tanggung Jawab Modul | Branch Git |
| :--- | :--- | :--- |
| **Anggota 1** | Database (`crm_packaging.sql`), konfigurasi (`config/`), authentication (`auth/`), dan integrasi | `auth` |
| **Anggota 2** | UI/UX (`assets/`, `includes/`), sidebar, dan Dashboard (`dashboard/`) | `dashboard` |
| **Anggota 3** | CRUD Pelanggan (`pelanggan/`) dan Produk (`produk/`) | `pelanggan` |
| **Anggota 4** | Lead & Kanban Pipeline (`lead/`) serta Komunikasi & Follow-up (`komunikasi/`) | `lead` |
| **Anggota 5** | Penawaran (`penawaran/`), Pesanan (`pesanan/`), dan Produksi (`produksi/`) | `pesanan` |

### Alur Kolaborasi GitHub
1. `main` menyimpan versi stabil proyek yang siap dijalankan.
2. Masing-masing anggota bekerja pada branch modulnya (`auth`, `dashboard`, `pelanggan`, `lead`, `pesanan`):
   ```bash
   git checkout auth       # atau dashboard / pelanggan / lead / pesanan
   git pull origin main
   # kerjakan modul masing-masing
   git add .
   git commit -m "feat: deskripsi perubahan"
   git push origin <nama-branch>
   ```
3. Buat **Pull Request** ke branch `main` di GitHub untuk direview bersama sebelum merge.
=======
# CRM-Packing-UAS
>>>>>>> 398e48db40ade7bcdab3c08211024f302519f3df
