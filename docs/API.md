# Dokumentasi API - Pengajuan Beasiswa

Base URL: `http://localhost:8000`

Menjalankan server: `php -S localhost:8000 -t public public/index.php`

## Daftar beasiswa

| ID | Nama | IPK minimal | Periode |
|---|---|---|---|
| BS01 | Beasiswa Prestasi | 3.00 | 1 - 31 Des 2026 |
| BS02 | Beasiswa Unggulan | 3.50 | 1 - 31 Des 2026 |
| BS03 | Bantuan Studi | 2.75 | 1 - 30 Nov 2026 (tutup) |

## Siklus status pengajuan

`DIAJUKAN` → `TERVERIFIKASI` atau `DITOLAK`

## POST /api/v1/pengajuan

Mengajukan beasiswa (FR-03). Status awal: `DIAJUKAN`.

| Field | Tipe | Wajib | Keterangan |
|---|---|---|---|
| nim | string | ya | NIM mahasiswa |
| nama | string | ya | Nama mahasiswa |
| ipk | number | ya | 0 sampai 4 |
| id_beasiswa | string | ya | `BS01`, `BS02`, atau `BS03` |

Aturan bisnis:

1. Periode beasiswa harus sedang aktif.
2. IPK harus memenuhi IPK minimal beasiswa.
3. Satu mahasiswa tidak boleh mengajukan beasiswa yang sama dua kali.

| Kode | Arti | Contoh body |
|---|---|---|
| 201 | Pengajuan tersimpan | `{"id":"PJ...","nim":"244107060163","id_beasiswa":"BS01","status":"DIAJUKAN","tgl_ajuan":"2026-12-03","catatan":null}` |
| 400 | Input tidak valid | `{"error":"Beasiswa tidak ditemukan"}` |
| 422 | Melanggar aturan bisnis | `{"error":"IPK tidak memenuhi syarat"}` |

## GET /api/v1/pengajuan

Melihat riwayat semua pengajuan (FR-07). Filter opsional: `?status=DIAJUKAN`, `TERVERIFIKASI`, atau `DITOLAK`.

| Kode | Arti | Contoh body |
|---|---|---|
| 200 | Daftar pengajuan | `{"jumlah":1,"data":[{"id":"PJ...","status":"DITOLAK", ...}]}` |
| 400 | Status tidak valid | `{"error":"Status tidak valid"}` |

## GET /api/v1/pengajuan/{id}

Melihat status pengajuan (FR-07).

| Kode | Arti | Contoh body |
|---|---|---|
| 200 | Pengajuan ditemukan | `{"id":"PJ...","status":"DIAJUKAN","catatan":null, ...}` |
| 404 | ID tidak ada | `{"error":"Pengajuan tidak ditemukan"}` |

## PUT /api/v1/pengajuan/{id}/verifikasi

Verifikator menyetujui atau menolak pengajuan (FR-05).

| Field | Tipe | Wajib | Keterangan |
|---|---|---|---|
| hasil | string | ya | `setuju` atau `tolak` |
| alasan | string | jika `tolak` | Alasan penolakan |

Aturan bisnis:

1. Hanya pengajuan berstatus `DIAJUKAN` yang dapat diverifikasi.
2. `setuju` mengubah status menjadi `TERVERIFIKASI`.
3. `tolak` mengubah status menjadi `DITOLAK` dan wajib menyertakan alasan.

| Kode | Arti | Contoh body |
|---|---|---|
| 200 | Verifikasi berhasil | `{"id":"PJ...","status":"DITOLAK","catatan":"Berkas tidak lengkap", ...}` |
| 400 | Field hasil tidak valid | `{"error":"Field hasil harus setuju atau tolak"}` |
| 404 | ID tidak ada | `{"error":"Pengajuan tidak ditemukan"}` |
| 422 | Melanggar aturan bisnis | `{"error":"Alasan penolakan wajib diisi"}` |

Semua endpoint lain membalas `404` dengan `{"error":"Endpoint tidak ditemukan"}`.

## Contoh pemakaian

```bash
curl -X POST http://localhost:8000/api/v1/pengajuan \
  -H "Content-Type: application/json" \
  -d '{"nim":"244107060163","nama":"Rey","ipk":3.5,"id_beasiswa":"BS01"}'

curl http://localhost:8000/api/v1/pengajuan/PJxxxxxxxx

curl -X PUT http://localhost:8000/api/v1/pengajuan/PJxxxxxxxx/verifikasi \
  -H "Content-Type: application/json" \
  -d '{"hasil":"tolak","alasan":"Berkas tidak lengkap"}'
```

## Keterlacakan (traceability)

| Kebutuhan SRS | Kode | Unit test |
|---|---|---|
| FR-03 Ajukan beasiswa | `PengajuanService::ajukan()` | `PengajuanServiceTest` |
| FR-07 Lihat status | `PengajuanService::lihatStatus()` | `LihatStatusTest` |
| FR-05 Verifikasi berkas | `PengajuanService::verifikasi()` | `VerifikasiPengajuanTest` |