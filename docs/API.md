# Dokumentasi API - Pengajuan Beasiswa

Base URL: `http://localhost:8000`

Autentikasi memakai cookie sesi dari `POST /api/v1/login`. Semua body berformat JSON, kecuali unggah berkas (`multipart/form-data`).

## Siklus status

`DRAFT` → `DIAJUKAN` → `TERVERIFIKASI` atau `DITOLAK`

## Kode balasan umum

| Kode | Arti |
|---|---|
| 400 | Input tidak dikenal (beasiswa, status, jenis berkas, hasil verifikasi) |
| 401 | Belum login atau kredensial salah |
| 403 | Peran atau kepemilikan tidak sesuai |
| 404 | Endpoint atau pengajuan tidak ditemukan |
| 422 | Melanggar aturan bisnis atau validasi |

Bentuk galat: `{"error":"pesan"}`

## Endpoint

| Metode | Path | Peran | Sukses | Keterangan |
|---|---|---|---|---|
| POST | `/api/v1/login` | semua | 200 | `{"nim","sandi"}` |
| POST | `/api/v1/daftar` | semua | 201 | `{"nim","nama","ipk","sandi"}` (FR-01) |
| PUT | `/api/v1/saya` | mahasiswa | 200 | Ubah `{"nama","ipk"}` |
| POST | `/api/v1/logout` | semua | 200 | Mengakhiri sesi |
| GET | `/api/v1/saya` | login | 200 | Profil pengguna |
| GET | `/api/v1/beasiswa` | semua | 200 | Daftar program dan periode (FR-02) |
| GET | `/api/v1/jenis-berkas` | semua | 200 | Jenis berkas dan batas ukuran |
| POST | `/api/v1/pengajuan` | mahasiswa | 201 | Simpan formulir sebagai draf (FR-03) |
| GET | `/api/v1/pengajuan?status=` | login | 200 | Riwayat (FR-07) |
| GET | `/api/v1/pengajuan/{id}` | pemilik, verifikator | 200 | Detail (FR-07) |
| POST | `/api/v1/pengajuan/{id}/berkas` | pemilik | 201 | Unggah berkas (FR-04) |
| GET | `/api/v1/pengajuan/{id}/berkas/{jenis}` | pemilik, verifikator | 200 | Lihat berkas |
| DELETE | `/api/v1/pengajuan/{id}/berkas/{jenis}` | pemilik | 200 | Hapus berkas |
| POST | `/api/v1/pengajuan/{id}/kirim` | pemilik | 200 | Kirim pengajuan |
| DELETE | `/api/v1/pengajuan/{id}` | verifikator | 200 | Hapus pengajuan dan berkasnya (bukan draf) |
| PUT | `/api/v1/pengajuan/{id}/verifikasi` | verifikator | 200 | Setujui atau tolak (FR-05) |

Mahasiswa hanya melihat miliknya. Verifikator tidak dapat melihat draf.

## POST /api/v1/pengajuan

| Field | Aturan |
|---|---|
| id_beasiswa | `BS01`, `BS02`, atau `BS03` |
| nama, ipk | Opsional, memperbarui profil. IPK 0 sampai 4 |
| email | Format email valid |
| no_hp | Diawali `08` atau `+628` |
| semester | 1 sampai 8 |
| penghasilan_ortu | Bilangan bulat, minimal 0 |
| tanggungan | 0 sampai 20 |
| alasan | 30 sampai 1000 karakter |

Periode harus aktif, IPK harus memenuhi syarat, dan satu mahasiswa hanya punya satu pengajuan per beasiswa. Memanggil ulang saat masih draf akan memperbarui formulir.

## Unggah berkas

| Field | Aturan |
|---|---|
| jenis | `KTM`, `TRANSKRIP`, `KK` (wajib), `SERTIFIKAT` (opsional) |
| file | PDF, JPG, atau PNG, maksimal 2 MB, isi harus sesuai ekstensi |

Berkas hanya dapat diubah selama status `DRAFT`.

## Verifikasi

Body: `{"hasil":"setuju"}` atau `{"hasil":"tolak","alasan":"Berkas buram"}`. Alasan wajib saat menolak. Hanya status `DIAJUKAN` yang dapat diverifikasi.

## Contoh

```bash
curl -c cookie.txt -H "Content-Type: application/json" \
  -d '{"nim":"244107060163","sandi":"mahasiswa123"}' http://localhost:8000/api/v1/login

curl -b cookie.txt -H "Content-Type: application/json" \
  -d '{"id_beasiswa":"BS01","email":"a@b.com","no_hp":"081234567890","semester":5,"penghasilan_ortu":3000000,"tanggungan":2,"alasan":"Saya membutuhkan beasiswa untuk biaya kuliah."}' \
  http://localhost:8000/api/v1/pengajuan

curl -b cookie.txt -F jenis=KTM -F file=@ktm.pdf http://localhost:8000/api/v1/pengajuan/PJxxxx/berkas
```

## Keterlacakan (traceability)

| Kebutuhan | Kode | Unit test |
|---|---|---|
| FR-01 Login | `AuthService` | `AuthServiceTest` |
| FR-03 Formulir | `PengajuanService::simpanDraft()`, `kirim()`, `DataFormulir` | `PengajuanServiceTest`, `DataFormulirTest` |
| FR-04 Unggah berkas | `BerkasService` | `BerkasServiceTest` |
| FR-05 Verifikasi | `PengajuanService::verifikasi()` | `VerifikasiPengajuanTest` |
| FR-07 Status | `PengajuanService::lihatStatus()`, `daftar()` | `LihatStatusTest`, `DaftarPengajuanTest` |
