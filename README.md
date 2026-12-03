# RPL - Pengajuan Beasiswa

Implementasi modul Pengajuan Beasiswa (RPL Pertemuan 14) berdasarkan desain pada Jobsheet 12. Dibuat dengan PHP native tanpa framework, dengan arsitektur berlapis: Domain, Service, dan Infrastructure.

## Fitur

| Kebutuhan SRS | Fitur | Endpoint |
|---|---|---|
| FR-03 | Ajukan beasiswa | `POST /api/v1/pengajuan` |
| FR-07 | Lihat status pengajuan | `GET /api/v1/pengajuan/{id}` |
| FR-05 | Verifikasi pengajuan | `PUT /api/v1/pengajuan/{id}/verifikasi` |
| FR-07 | Riwayat pengajuan (filter status) | `GET /api/v1/pengajuan?status=...` |

## Menjalankan

```bash
composer install
php -S localhost:8000 -t public public/index.php
```

Buka `http://localhost:8000` untuk tampilan web.

## Pengujian

```bash
composer lint
composer test
```

## Struktur proyek

- `src/main`: kode sumber (Domain, Infrastructure, Service)
- `src/test`: unit test
- `public`: titik masuk API dan tampilan web
- `docs`: dokumentasi API
- `.github/workflows`: pipeline CI (lint, test, build)

## Alur Git

`feature/*` digabung ke `develop` lewat pull request, lalu dirilis ke `main`. Setiap push menjalankan CI.

Dokumentasi endpoint lengkap ada di `docs/API.md`.