# Dokumentasi Teknis & Panduan Demo · Forever Health (SDGs 3)

## 1. Cara Instalasi di XAMPP (Lokal)
1. Salin folder `foreverhealth/` ke dalam direktori `htdocs/` XAMPP Anda (misalnya `C:\xampp\htdocs\foreverhealth`).
2. Jalankan layanan **Apache** dan **MySQL** melalui XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, buat atau impor berkas `database/foreverhealth.sql`.
4. Periksa konfigurasi koneksi di `config/database.php` (default XAMPP: host `127.0.0.1`, user `root`, password kosong `""`, database `foreverhealth`).
5. Buka browser dan akses `http://localhost/foreverhealth/`.

---

## 2. Akun Demo Siap Pakai
Seluruh akun demo menggunakan kata sandi yang sama: **`Password123`**

| Role | Nama | Email | Kata Sandi | Keterangan Data |
| :--- | :--- | :--- | :--- | :--- |
| **Admin** | Admin Forever Health | `admin@foreverhealth.local` | `Password123` | Memiliki akses ke menu **Kelola Artikel** (`admin-articles.php`) |
| **User 1** | Rina Maharani | `rina@foreverhealth.local` | `Password123` | Terisi lengkap data 7 hari terakhir (Tidur, Langkah, Kalori, Detak Jantung, Latihan) |
| **User 2** | Dimas Pratama | `dimas@foreverhealth.local` | `Password123` | Terisi data sampel untuk pengujian isolasi data antar-pengguna |

---

## 3. Arsitektur & Alur Request Modul (Pola Standar)
Setiap modul pelacak (`sleep.php`, `steps.php`, `calories.php`, `heart-rate.php`, `workouts.php`) mengikuti pola seragam:
1. **Autentikasi & Otorisasi**: Memanggil `require_login($conn)` untuk memastikan sesi aktif dan mengambil `$userId` dari `$_SESSION['user_id']`.
2. **Penanganan POST (Create / Update / Delete)**:
   - Memverifikasi token CSRF (`csrf_verify()`).
   - Memvalidasi seluruh input di sisi server (rentang angka, panjang teks, format tanggal tidak di masa depan).
   - Menjalankan query `mysqli` *prepared statement* dengan klausa `WHERE user_id = ?`.
   - Menyimpan pesan notifikasi via `flash_set()` lalu melakukan **Post/Redirect/Get** (`redirect()`).
3. **Pengambilan Data & Render**: Mengambil ringkasan dan daftar riwayat milik `user_id` terkait, lalu merender HTML dengan sanitasi `e()` (`htmlspecialchars`).

---

## 4. Checklist Pengujian Akhir (PRD Bagian 15)
- [x] Register dengan email ganda ditolak dengan pesan jelas.
- [x] Login gagal menampilkan pesan generik (`Email atau kata sandi tidak valid.`).
- [x] Akses langsung ke `dashboard.php` tanpa login diarahkan ke `login.php`.
- [x] Akses user biasa ke `admin-articles.php` ditolak dan diarahkan ke `dashboard.php`.
- [x] Input tanggal besok ditolak oleh validasi PHP dan atribut `max`.
- [x] Input detak jantung `500` bpm ditolak (rentang wajib 30–220 bpm).
- [x] Upload berkas non-gambar (mis. `.php` atau `.exe`) ditolak oleh pengecekan ekstensi + `finfo` MIME + `.htaccess`.
- [x] User A tidak dapat mengubah atau menghapus record milik User B (seluruh query terikat `user_id` dari session).
