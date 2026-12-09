# JejakWarisan — Living Heritage Experience (revisi)

Versi pengembangan dari paket OOP yang diunggah. Fokus: pengunjung dapat menjelajahi arsip Buleleng tanpa akun; hanya admin yang dapat login dan mengelola cerita.

## Yang diperbarui
- Navigasi publik disederhanakan; tidak ada pendaftaran, menu kontributor, kirim cerita, atau kiriman saya.
- Login admin saja. Pemeriksaan password mendukung hash PBKDF2 lama proyek sebelumnya dan meng-upgrade hash setelah login berhasil.
- Admin dapat menambah, mengubah, dan menghapus cerita.
- Tampilan dibuat ulang dengan hero sinematik, kartu berlapis, efek hover, layout responsif, serta mempertahankan aset Lion King dan gerbang Bali.
- Living Map memakai Leaflet + OpenStreetMap. Marker hanya muncul untuk cerita yang sudah memiliki latitude dan longitude; klik marker membuka ringkasan dan tautan detail.
- Pop-up One Click Recommendation memanggil endpoint AI. AI hanya boleh memilih cerita yang tersedia dalam arsip. Jika API key belum dipasang, UI memberi tahu dan menampilkan pilihan arsip sementara (bukan mengklaim itu hasil AI).

## PENTING: backup database
Paket ini diarahkan ke database lama `jejak_warisan_php`. Buat backup/export database sebelum menjalankan. Script setup hanya membuat tabel jika belum ada dan menambahkan kolom `alamat`, `latitude`, `longitude`, `foto` bila belum tersedia. Tidak ada DROP/TRUNCATE atau penghapusan cerita otomatis.

## Menjalankan di Laragon
1. Ekstrak folder proyek ke `C:\laragon\www\JejakWarisan_Revisi`.
2. Pastikan Apache dan MySQL aktif.
3. Periksa `config.php`: default Laragon `root` tanpa password dan database `jejak_warisan_php`. Sesuaikan hanya jika konfigurasi lokal berbeda.
4. Pastikan database `jejak_warisan_php` sudah ada. Jangan buat database baru jika ingin memakai cerita lama.
5. Buka `http://localhost/JejakWarisan_Revisi/`.
6. Login admin melalui tautan Admin. Akun awal `admin / admin123` hanya dibuat bila username admin belum ada. Segera ganti password awal sebelum deployment publik.

## Mengaktifkan AI
- Atur environment variable `OPENAI_API_KEY` di environment PHP/web server. Jangan menaruh API key di JavaScript atau mengunggahnya ke GitHub.
- Endpoint `ai_recommend.php` menggunakan Responses API dan model `gpt-4.1-mini`.
- Jika API key belum tersedia, pop-up tetap berfungsi sebagai preview berbasis arsip dan memberi label bahwa AI belum tersambung.
- Pastikan ekstensi PHP cURL aktif dan server memiliki akses internet.

## Koordinat Living Map
Cerita lama tetap utuh. Cerita lama tanpa koordinat tidak akan muncul sebagai pin sampai admin mengisi latitude dan longitude pada menu Kelola Arsip. Peta tidak mengarang koordinat.

## Catatan pengujian
Periksa `php -l` pada file PHP dan uji menggunakan salinan database terlebih dahulu. Peta memerlukan internet untuk tile OpenStreetMap dan library Leaflet. Tidak ada jaminan AI aktif sampai API key dikonfigurasi.
