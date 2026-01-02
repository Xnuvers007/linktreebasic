# 📦 Panduan Instalasi xnuvers007 Bio Link

## 🎯 Untuk InfinityFree Hosting

### Langkah 1: Persiapan File

1. **Download semua file** yang sudah saya berikan
2. **Kompres semua file** menjadi ZIP
3. Struktur file dalam ZIP:
```
xnuvers007.zip
├── config/
├── auth/
├── dashboard/
├── public/
├── api/
├── views/
├── includes/
├── assets/
├── uploads/
├── index.php
├── database.sql
├── .htaccess
└── README.md
```

### Langkah 2: Upload ke InfinityFree

1. **Login ke InfinityFree Control Panel**
   - Buka: https://infinityfree.com
   - Login dengan akun Anda

2. **Buka File Manager**
   - Di control panel, cari "Online File Manager"
   - Atau gunakan FTP client (FileZilla)

3. **Upload File**
   - Masuk ke folder `htdocs` atau `public_html`
   - Upload file ZIP
   - Extract di server (atau upload langsung file-file nya)

### Langkah 3: Setup Database

1. **Buat Database MySQL**
   - Di control panel, buka "MySQL Databases"
   - Klik "Create Database"
   - Nama database: `xnuvers_biolink` (atau sesuai keinginan)
   - Catat: Database Name, Username, Password, Hostname

2. **Import Schema**
   - Buka phpMyAdmin (ada di control panel)
   - Pilih database yang baru dibuat
   - Klik tab "Import"
   - Upload file `database.sql`
   - Klik "Go"

### Langkah 4: Konfigurasi

1. **Edit config/database.php**
   ```php
   define('DB_HOST', 'sqlXXX.infinityfree.com'); // Sesuaikan
   define('DB_USER', 'epiz_XXXXX');              // Username database
   define('DB_PASS', 'password_anda');           // Password database
   define('DB_NAME', 'epiz_XXXXX_biolink');      // Nama database
   ```

2. **Edit config/config.php**
   ```php
   // Ganti dengan domain Anda
   define('SITE_URL', 'http://yourdomain.infinityfreeapp.com');
   
   // Username owner (tidak bisa diregister user lain)
   define('OWNER_USERNAME', 'xnuvers007');
   ```

### Langkah 5: Set Permissions

Di File Manager atau FTP:
```bash
uploads/        → 755 (writable)
config/         → 644 (readable only)
.htaccess       → 644
```

⚠️ **PENTING untuk InfinityFree:**
- Jangan set permission 777 (security risk)
- InfinityFree biasanya sudah set permission yang tepat
- Jika upload error, cek `uploads/` folder permission

### Langkah 6: Buat Akun Owner

**Option 1: Via phpMyAdmin**
```sql
-- Generate password hash dulu di PHP:
-- password_hash('password_anda', PASSWORD_BCRYPT)

INSERT INTO users (username, email, password, full_name, created_at) 
VALUES (
    'xnuvers007', 
    'owner@example.com', 
    '$2y$10$...(hash dari password Anda)', 
    'Owner Name',
    NOW()
);
```

**Option 2: Via PHP Script (temporary)**

Buat file `create_owner.php` di root:
```php
<?php
require_once 'config/database.php';
require_once 'config/config.php';

$db = Database::getInstance()->getConnection();

$username = 'xnuvers007';
$email = 'owner@example.com';
$password = password_hash('your_password_here', PASSWORD_BCRYPT);
$fullName = 'Owner Name';

$stmt = $db->prepare("INSERT INTO users (username, email, password, full_name) VALUES (?, ?, ?, ?)");
if ($stmt->execute([$username, $email, $password, $fullName])) {
    echo "Owner account created successfully!";
} else {
    echo "Error creating owner account.";
}

// HAPUS FILE INI SETELAH SELESAI!
?>
```

Akses: `http://yourdomain.com/create_owner.php`  
**⚠️ HAPUS file ini setelah owner dibuat!**

### Langkah 7: Testing

1. **Test Akses Website**
   - Buka: `http://yourdomain.infinityfreeapp.com`
   - Harus muncul halaman home/landing

2. **Test Register**
   - Buka: `/register`
   - Coba daftar dengan username BUKAN 'xnuvers007'
   - Harus berhasil

3. **Test Register Owner Username**
   - Coba daftar dengan username 'xnuvers007'
   - Harus GAGAL (reserved)

4. **Test Login Owner**
   - Buka: `/login`
   - Login dengan akun owner
   - Harus berhasil masuk dashboard
   - Menu "Pengumuman" harus muncul

5. **Test Public Profile**
   - Buka: `/xnuvers007` (atau username user lain)
   - Harus muncul halaman profil publik

## 🔧 Troubleshooting

### Problem: Database Connection Failed

**Solusi:**
- Cek DB_HOST, DB_USER, DB_PASS, DB_NAME di `config/database.php`
- Di InfinityFree, hostname biasanya: `sqlXXX.infinityfree.com`
- Database name biasanya: `epiz_XXXXX_namadb`

### Problem: 404 Error / Page Not Found

**Solusi:**
- Pastikan `.htaccess` file ada di root folder
- Cek RewriteBase di `.htaccess`:
  ```apache
  RewriteBase /
  ```
- Jika di subfolder:
  ```apache
  RewriteBase /xnuvers007/
  ```

### Problem: Upload File Gagal

**Solusi:**
- Cek permission folder `uploads/` → harus 755
- InfinityFree membatasi ukuran upload (biasanya 10MB)
- Edit `config/config.php`:
  ```php
  define('MAX_FILE_SIZE', 5242880); // 5MB
  ```

### Problem: Session Error

**Solusi:**
- InfinityFree kadang ada issue dengan session
- Pastikan session_start() hanya dipanggil 1x
- Cek `config/config.php` sudah benar

### Problem: CSRF Token Invalid

**Solusi:**
- Clear browser cache & cookies
- Regenerate session dengan logout & login ulang
- Pastikan cookie tidak diblock browser

### Problem: Link Tidak Terbuka

**Solusi:**
- Pastikan URL link dimulai dengan `http://` atau `https://`
- Cek di database table `links`, kolom `url`
- Format URL harus lengkap

## 📱 Custom Domain (Optional)

Jika ingin pakai domain sendiri:

1. **Beli Domain** (Namecheap, GoDaddy, dll)

2. **Tambah Domain ke InfinityFree**
   - Control Panel → "Addon Domains"
   - Masukkan domain Anda

3. **Set Nameservers**
   - Di domain registrar, set NS ke:
     ```
     ns1.byet.org
     ns2.byet.org
     ```

4. **Update Config**
   ```php
   // config/config.php
   define('SITE_URL', 'https://yourdomain.com');
   ```

5. **SSL Certificate (Free)**
   - InfinityFree otomatis install SSL
   - Tunggu 24-72 jam untuk aktivasi
   - Setelah aktif, enable HTTPS di `.htaccess`:
     ```apache
     # Uncomment ini:
     RewriteCond %{HTTPS} off
     RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
     ```

## 🔐 Security Checklist

Setelah install, pastikan:

- [ ] File `create_owner.php` sudah dihapus
- [ ] Password owner sudah diganti (strong password)
- [ ] `display_errors` di PHP setting = Off
- [ ] Database user tidak punya privilege berlebih
- [ ] `.htaccess` sudah protect config files
- [ ] Session cookie secure (jika pakai HTTPS)
- [ ] Regular backup database & files

## 📊 Monitoring

**Cek Stats:**
- Login sebagai owner
- Dashboard → Lihat total users, links, views
- Statistik per link di "Kelola Link"

**Database Backup:**
- phpMyAdmin → Export
- Jadwalkan backup mingguan

**File Backup:**
- Download folder via FTP
- Backup `uploads/` folder (avatar, backgrounds)

## 🆘 Support

Jika ada masalah:

1. **Cek error log**
   - InfinityFree Control Panel → "Error Logs"

2. **Enable debug mode** (temporary)
   ```php
   // Di config/config.php (untuk testing only)
   ini_set('display_errors', 1);
   error_reporting(E_ALL);
   ```

3. **Check PHP version**
   - InfinityFree support PHP 7.4 dan 8.x
   - Pastikan code compatible

## 📈 Next Steps

Setelah berhasil install:

1. ✅ Login sebagai owner
2. ✅ Buat announcement pertama
3. ✅ Customize tampilan profil
4. ✅ Tambah link-link Anda
5. ✅ Test semua fitur (private link, expired, games)
6. ✅ Share link profil Anda: `yourdomain.com/xnuvers007`

## 🎉 Selesai!

Website bio link Anda sudah siap digunakan!

**URL Profil:** `http://yourdomain.com/xnuvers007`  
**Dashboard:** `http://yourdomain.com/dashboard`

---

**Developed by xnuvers007**  
**Version:** 1.0.0  
**Last Updated:** January 2026