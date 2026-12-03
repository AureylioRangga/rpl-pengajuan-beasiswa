# Naskah Demo 5 Menit

Teks bertanda kutip dibacakan. Poin lain adalah yang diklik.

## Persiapan (sebelum maju)

1. Jalankan `.\scripts\jalankan.ps1` (data kosong), buka `http://localhost:8000`.
2. Siapkan 3 berkas contoh (PDF, JPG, atau PNG di bawah 2 MB) untuk KTM, Transkrip, dan KK. Jangan memakai dokumen asli.
3. Siapkan satu berkas `.docx` untuk menunjukkan penolakan.
4. Buka di tab lain: Pull Request dan hasil CI di GitHub.
5. Buka VS Code pada folder proyek.

## 0:00 - 0:30 Pembukaan

"Assalamualaikum, selamat pagi. Saya Aureylio Rangga Hazaify, NIM 244107060163, kelas SIB 2F. Saya mengimplementasikan modul Pengajuan Beasiswa sesuai desain saya di Jobsheet 12, dengan fokus pada pengisian formulir dan unggah berkas."

## 0:30 - 1:00 Daftar akun dan login (FR-01, FR-02)

- Klik **Daftar akun baru**, isi NIM contoh `244107060001`, nama, IPK `3.40`, kata sandi.

"Mahasiswa bisa mendaftar dengan NIM unik. Kata sandi disimpan dalam bentuk hash. Di beranda terlihat daftar beasiswa beserta periodenya. Tombol otomatis nonaktif jika periode ditutup atau IPK belum memenuhi, contohnya Beasiswa Unggulan yang butuh 3.50."

## 1:00 - 2:00 Isi formulir (FR-03)

- Klik **Isi formulir** pada Beasiswa Prestasi, isi data, klik **Simpan dan lanjut**.

"Data divalidasi di server, lalu disimpan sebagai draf. Jadi mahasiswa bisa melanjutkan nanti."

## 2:00 - 3:00 Unggah berkas (FR-04)

- Pilih berkas `.docx`.

"Sistem menolak karena hanya menerima PDF, JPG, atau PNG maksimal 2 MB, dan isi berkas ikut diperiksa."

- Unggah KTM, Transkrip, KK. Klik **Lanjut periksa**, centang pernyataan, **Kirim pengajuan**.

"Pengajuan berubah dari DRAFT menjadi DIAJUKAN. Setelah dikirim, data tidak bisa diubah dan tidak bisa diajukan dua kali."

## 3:00 - 3:45 Verifikasi dan status (FR-05, FR-07)

- Keluar, login **Verifikator**, klik **Periksa**, buka satu berkas, klik **Setujui**.
- Login mahasiswa tadi, tunjukkan status TERVERIFIKASI.

"Verifikator mencocokkan IPK dengan transkrip, lalu menyetujui atau menolak. Penolakan wajib disertai alasan."

## 3:45 - 4:30 Teknis

- Tunjukkan folder `src/main` di VS Code, lalu jalankan `composer test`.

"Saya memakai arsitektur berlapis. Folder public sebagai antarmuka, Service mengatur alur, Domain berisi aturan bisnis, dan Infrastructure menyimpan data. Dengan Repository pattern, unit test berjalan tanpa file atau database."

- Tunjukkan branch `feature/*`, Pull Request, dan CI.

"Pengembangan dilakukan di branch feature, lalu diajukan lewat Pull Request. CI menjalankan lint, test, dan build."

## 4:30 - 5:00 Penutup

"Yang belum dikerjakan adalah seleksi dan penilaian, kelola beasiswa oleh admin, serta notifikasi. Rencana berikutnya mengganti file JSON dengan database. Sekian, terima kasih."

## Letak data

| Data | Lokasi |
|---|---|
| Pengajuan dan isi formulir | `var/pengajuan.json` |
| Berkas unggahan | folder `var/berkas/` |
| Akun baru dan perubahan profil | `var/akun.json` (muncul setelah ada pendaftaran atau perubahan) |
| Sesi login | folder `var/sesi/` |
| Akun demo | `src/main/Service/AuthService.php` |
| Daftar beasiswa | `public/index.php` |

Folder `var` tidak masuk Git karena berisi data pengguna. `jalankan.ps1` menghapus pengajuan, berkas, dan akun baru.

## Kemungkinan pertanyaan

| Pertanyaan | Jawaban singkat |
|---|---|
| Mengapa NIM tidak bisa diubah? | NIM adalah identitas akun. Pengajuan, hak akses, dan pencegahan ganda bergantung padanya. |
| Kalau IPK bisa diisi sendiri, bagaimana mencegah kecurangan? | Verifikator mencocokkan dengan transkrip. Idealnya IPK diambil dari sistem akademik. |
| Mengapa ada status DRAFT? | Formulir tersimpan sebelum berkas lengkap, sesuai siklus status pada desain. |
| Bagaimana mencegah pengajuan ganda? | Dicek di service berdasarkan NIM dan ID beasiswa. |
| Bagaimana keamanan unggahan? | Cek ekstensi, isi awal berkas, dan ukuran; nama berkas dibuat sistem; disimpan di luar folder publik; akses dicek per peran. |
| Mengapa data di file JSON? | Cukup untuk prototipe. Karena ada antarmuka repository, bisa diganti database tanpa mengubah aturan bisnis. |
