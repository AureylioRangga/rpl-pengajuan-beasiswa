# RPL - Pengajuan Beasiswa

Implementasi modul Pengajuan Beasiswa (RPL Pertemuan 14) berdasarkan desain pada Jobsheet 12. Dibuat dengan PHP native tanpa framework, dengan arsitektur berlapis: Domain, Service, dan Infrastructure.

## Fitur

| Kebutuhan | Fitur | Endpoint |
|---|---|---|
| FR-01 | Daftar akun dan login (kata sandi ter-hash) | `POST /api/v1/daftar`, `POST /api/v1/login` |
| FR-02 | Informasi dan periode beasiswa | `GET /api/v1/beasiswa` |
| FR-03 | Isi formulir pengajuan (disimpan sebagai draf) | `POST /api/v1/pengajuan` |
| FR-04 | Unggah, ganti, dan hapus berkas persyaratan | `POST /api/v1/pengajuan/{id}/berkas` |
| FR-03 | Kirim pengajuan | `POST /api/v1/pengajuan/{id}/kirim` |
| FR-05 | Periksa berkas dan verifikasi | `PUT /api/v1/pengajuan/{id}/verifikasi` |
| FR-07 | Riwayat dan status pengajuan | `GET /api/v1/pengajuan` |

Belum dikerjakan: seleksi dan penilaian (FR-06), kelola beasiswa oleh admin (FR-08), serta notifikasi.

## Menjalankan

```bash
composer install
php -S localhost:8000 -t public public/index.php
```

Buka `http://localhost:8000`. Di Windows dengan Laragon, `.\scripts\jalankan.ps1` mereset data lalu menjalankan server.

| Akun demo | Kata sandi | Peran |
|---|---|---|
| 244107060163 | mahasiswa123 | Mahasiswa, IPK 3.65 |
| 244107060999 | mahasiswa123 | Mahasiswa, IPK 2.50 |
| verifikator01 | verifikator123 | Verifikator |

## Pengujian

```bash
composer lint
composer test
php scripts/uji-demo.php   # uji alur lewat API, server harus aktif dan data kosong
```

## Struktur proyek

- `src/main`: kode sumber (Domain, Infrastructure, Service)
- `src/test`: unit test
- `public`: titik masuk API dan tampilan web
- `docs`: dokumentasi API dan naskah demo
- `scripts`: menjalankan server dan uji alur
- `var`: data lokal dan berkas unggahan (tidak masuk Git)
- `.github/workflows`: pipeline CI (lint, test, build)

## Alur Git

`feature/*` digabung ke `develop` lewat pull request, lalu dirilis ke `main`. Setiap push menjalankan CI.
