JEJAKWARISAN - PAKET REDESAIN VISUAL

Isi paket:
- index.php : versi homepage dan layout visual baru, mempertahankan alur PHP/database yang ada.
- assets/style.css : stylesheet responsif untuk beranda, detail, peta, login, dan dashboard.
- assets/images/lion-king-logo.webp : logo yang sama dari upload pengguna, tidak didesain ulang.
- PHOTO-CREDITS.md : sumber foto, pembuat, dan halaman lisensi.

CARA MEMASANG
1. Backup folder proyek JejakWarisan terlebih dahulu.
2. Ekstrak paket ini.
3. Salin index.php ke folder utama proyek dan izinkan overwrite.
4. Salin folder assets ke folder utama proyek dan gabungkan foldernya. Logo ada di assets/images/lion-king-logo.webp.
5. Jangan hapus config.php, app/, ai_recommend.php, assets/app.js, atau file backend lain dari proyek yang sudah ada.
6. Jalankan kembali melalui Laragon.

PENTING
- Paket ini adalah overlay tampilan untuk proyek yang sudah ada, bukan proyek PHP mandiri. File backend seperti config.php, kelas Database/User/Admin/StoryRepository, dan assets/app.js tidak termasuk karena tidak ada dalam unggahan saat ini.
- Foto kategori dan hero dimuat dari Wikimedia Commons menggunakan URL eksternal, sehingga komputer/server perlu koneksi internet. Lihat PHOTO-CREDITS.md untuk atribusi.
- Gambar pura yang diunggah tidak digunakan karena nama file sumber menandainya sebagai AI-generated. Hero menggunakan foto dokumenter Pura Ulun Danu Bratan.
- Logo lama dipertahankan.
- Kartu kategori saat ini berfungsi sebagai navigasi visual ke bagian arsip cerita. Penyaringan arsip per kategori belum ditambahkan.
- Database dan file konfigurasi tidak diubah oleh paket ini.
