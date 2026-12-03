$base = "http://localhost:8000"
$lulus = 0
$gagal = 0

function Panggil($metode, $url, $body = $null) {
    $opsi = @("-s", "-X", $metode, "-w", "`n%{http_code}", "$base$url")
    if ($body) {
        $file = "$env:TEMP\uji.json"
        [IO.File]::WriteAllText($file, ($body | ConvertTo-Json -Compress))
        $opsi += @("-H", "Content-Type: application/json", "--data-binary", "@$file")
    }
    $out = @(& curl.exe @opsi)
    $kode = [int]$out[-1]
    $json = $null
    if ($out.Count -gt 1) {
        $teks = ($out[0..($out.Count - 2)] -join "")
        try { $json = $teks | ConvertFrom-Json } catch { }
    }
    return @{ Kode = $kode; Data = $json }
}

function Cek($nama, $kondisi) {
    if ($kondisi) {
        Write-Host "LULUS  $nama" -ForegroundColor Green
        $script:lulus++
    } else {
        Write-Host "GAGAL  $nama" -ForegroundColor Red
        $script:gagal++
    }
}

$r = Panggil "GET" "/"
Cek "Halaman utama tampil (200)" ($r.Kode -eq 200)

$r = Panggil "POST" "/api/v1/pengajuan" @{ nim = "100"; nama = "Rey"; ipk = 3.5; id_beasiswa = "BS01" }
Cek "Ajukan valid (201, DIAJUKAN)" ($r.Kode -eq 201 -and $r.Data.status -eq "DIAJUKAN")
$id = $r.Data.id

$r = Panggil "POST" "/api/v1/pengajuan" @{ nim = "100"; nama = "Rey"; ipk = 3.5; id_beasiswa = "BS01" }
Cek "Pengajuan ganda ditolak (422)" ($r.Kode -eq 422)

$r = Panggil "POST" "/api/v1/pengajuan" @{ nim = "111"; nama = "Budi"; ipk = 2.5; id_beasiswa = "BS01" }
Cek "IPK di bawah syarat ditolak (422)" ($r.Kode -eq 422)

$r = Panggil "POST" "/api/v1/pengajuan" @{ nim = "222"; nama = "Sari"; ipk = 3.8; id_beasiswa = "BS03" }
Cek "Periode tutup ditolak (422)" ($r.Kode -eq 422)

$r = Panggil "POST" "/api/v1/pengajuan" @{ nim = "333"; nama = "Dina"; ipk = 3.8; id_beasiswa = "BS99" }
Cek "Beasiswa tidak dikenal (400)" ($r.Kode -eq 400)

$r = Panggil "POST" "/api/v1/pengajuan" @{ nim = "333"; nama = ""; ipk = 3.8; id_beasiswa = "BS01" }
Cek "Nama kosong ditolak (400)" ($r.Kode -eq 400)

$r = Panggil "GET" "/api/v1/pengajuan/$id"
Cek "Lihat status (200, DIAJUKAN)" ($r.Kode -eq 200 -and $r.Data.status -eq "DIAJUKAN")

$r = Panggil "GET" "/api/v1/pengajuan/TIDAKADA"
Cek "ID tidak ada (404)" ($r.Kode -eq 404)

$r = Panggil "PUT" "/api/v1/pengajuan/$id/verifikasi" @{ hasil = "x" }
Cek "Hasil verifikasi tidak valid (400)" ($r.Kode -eq 400)

$r = Panggil "PUT" "/api/v1/pengajuan/$id/verifikasi" @{ hasil = "tolak"; alasan = "" }
Cek "Tolak tanpa alasan (422)" ($r.Kode -eq 422)

$r = Panggil "PUT" "/api/v1/pengajuan/$id/verifikasi" @{ hasil = "tolak"; alasan = "Berkas tidak lengkap" }
Cek "Tolak dengan alasan (200, DITOLAK)" ($r.Kode -eq 200 -and $r.Data.status -eq "DITOLAK")

$r = Panggil "PUT" "/api/v1/pengajuan/$id/verifikasi" @{ hasil = "setuju" }
Cek "Verifikasi dua kali ditolak (422)" ($r.Kode -eq 422)

$r = Panggil "POST" "/api/v1/pengajuan" @{ nim = "444"; nama = "Andi"; ipk = 3.8; id_beasiswa = "BS02" }
$id2 = $r.Data.id
$r = Panggil "PUT" "/api/v1/pengajuan/$id2/verifikasi" @{ hasil = "setuju" }
Cek "Setujui pengajuan (200, TERVERIFIKASI)" ($r.Kode -eq 200 -and $r.Data.status -eq "TERVERIFIKASI")

$r = Panggil "GET" "/api/v1/tidak-ada"
Cek "Endpoint tidak dikenal (404)" ($r.Kode -eq 404)

$r = Panggil "GET" "/api/v1/pengajuan"
Cek "Riwayat semua (200)" ($r.Kode -eq 200 -and $r.Data.jumlah -ge 2)

$r = Panggil "GET" "/api/v1/pengajuan?status=DITOLAK"
Cek "Riwayat filter DITOLAK (200, 1 data)" ($r.Kode -eq 200 -and $r.Data.jumlah -eq 1)

$r = Panggil "GET" "/api/v1/pengajuan?status=ASAL"
Cek "Filter status tidak valid (400)" ($r.Kode -eq 400)

Write-Host ""
Write-Host "Hasil: $lulus lulus, $gagal gagal"
if ($gagal -eq 0) { Write-Host "SIAP DEMO. Restart server dengan jalankan.ps1 untuk mengosongkan data." -ForegroundColor Green }