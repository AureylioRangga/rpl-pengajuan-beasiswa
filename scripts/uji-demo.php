<?php

// Uji alur lengkap lewat API. Jalankan saat server aktif dengan data kosong: php scripts/uji-demo.php

declare(strict_types=1);

$base = $argv[1] ?? 'http://localhost:8000';
$cookie = '';
$gagal = 0;

function panggil(string $metode, string $url, ?string $isi = null, string $tipe = 'application/json'): array
{
    global $base, $cookie;
    $konteks = stream_context_create(['http' => [
        'method' => $metode,
        'header' => "Content-Type: $tipe\r\nCookie: $cookie\r\n",
        'content' => $isi ?? '',
        'ignore_errors' => true,
    ]]);
    $balasan = file_get_contents($base . $url, false, $konteks);
    if ($balasan === false) {
        exit("Server tidak terhubung di $base\n");
    }
    foreach ($http_response_header as $h) {
        if (preg_match('/^Set-Cookie:\s*([^;]+)/i', $h, $m) === 1) {
            $cookie = $m[1];
        }
    }
    return [(int) explode(' ', $http_response_header[0])[1], json_decode($balasan, true)];
}

function cek(string $nama, bool $lulus): void
{
    global $gagal;
    $gagal += $lulus ? 0 : 1;
    echo ($lulus ? 'LULUS  ' : 'GAGAL  ') . $nama . PHP_EOL;
}

function masuk(string $nim, string $sandi): int
{
    return panggil('POST', '/api/v1/login', json_encode(['nim' => $nim, 'sandi' => $sandi]))[0];
}

function unggah(string $id, string $jenis, string $nama, string $isi): int
{
    $batas = 'batas' . bin2hex(random_bytes(6));
    $badan = "--$batas\r\nContent-Disposition: form-data; name=\"jenis\"\r\n\r\n$jenis\r\n"
        . "--$batas\r\nContent-Disposition: form-data; name=\"file\"; filename=\"$nama\"\r\n"
        . "Content-Type: application/octet-stream\r\n\r\n$isi\r\n--$batas--\r\n";
    return panggil('POST', "/api/v1/pengajuan/$id/berkas", $badan, "multipart/form-data; boundary=$batas")[0];
}

$form = [
    'id_beasiswa' => 'BS01',
    'email' => 'mahasiswa@example.com',
    'no_hp' => '081234567890',
    'semester' => 5,
    'penghasilan_ortu' => 3000000,
    'tanggungan' => 2,
    'alasan' => 'Saya membutuhkan beasiswa untuk mendukung biaya kuliah.',
];

cek('Tanpa login ditolak (401)', panggil('GET', '/api/v1/pengajuan')[0] === 401);
cek('Sandi salah ditolak (401)', masuk('244107060163', 'salah') === 401);
cek('Login mahasiswa (200)', masuk('244107060163', 'mahasiswa123') === 200);
[$kode, $p] = panggil('POST', '/api/v1/pengajuan', json_encode($form));
cek('Formulir tersimpan sebagai DRAFT (201)', $kode === 201 && $p['status'] === 'DRAFT');
$id = $p['id'] ?? exit("Gagal membuat draf. Reset data dengan jalankan.ps1 lalu ulangi.\n");
cek('Kirim tanpa berkas ditolak (422)', panggil('POST', "/api/v1/pengajuan/$id/kirim")[0] === 422);
cek('Tipe berkas salah ditolak (422)', unggah($id, 'KTM', 'a.exe', 'MZ') === 422);
foreach (['KTM', 'TRANSKRIP', 'KK'] as $jenis) {
    cek("Unggah $jenis (201)", unggah($id, $jenis, 'dokumen.pdf', '%PDF-1.4 contoh') === 201);
}
[$kode, $p] = panggil('POST', "/api/v1/pengajuan/$id/kirim");
cek('Pengajuan terkirim (200, DIAJUKAN)', $kode === 200 && $p['status'] === 'DIAJUKAN');
cek('Pengajuan ganda ditolak (422)', panggil('POST', '/api/v1/pengajuan', json_encode($form))[0] === 422);
$tutup = ['id_beasiswa' => 'BS03'] + $form;
cek('Periode tutup ditolak (422)', panggil('POST', '/api/v1/pengajuan', json_encode($tutup))[0] === 422);
cek('Mahasiswa tidak boleh verifikasi (403)', panggil('PUT', "/api/v1/pengajuan/$id/verifikasi")[0] === 403);

cek('Login mahasiswa lain (200)', masuk('244107060999', 'mahasiswa123') === 200);
cek('Pengajuan orang lain tertutup (403)', panggil('GET', "/api/v1/pengajuan/$id")[0] === 403);
cek('IPK di bawah syarat ditolak (422)', panggil('POST', '/api/v1/pengajuan', json_encode($form))[0] === 422);

cek('Login verifikator (200)', masuk('verifikator01', 'verifikator123') === 200);
$tolak = json_encode(['hasil' => 'tolak', 'alasan' => '']);
cek('Tolak tanpa alasan (422)', panggil('PUT', "/api/v1/pengajuan/$id/verifikasi", $tolak)[0] === 422);
[$kode, $p] = panggil('PUT', "/api/v1/pengajuan/$id/verifikasi", json_encode(['hasil' => 'setuju']));
cek('Disetujui (200, TERVERIFIKASI)', $kode === 200 && $p['status'] === 'TERVERIFIKASI');

cek('Hapus pengajuan (200)', panggil('DELETE', "/api/v1/pengajuan/$id")[0] === 200);
masuk('244107060163', 'mahasiswa123');
cek('Bisa mengajukan ulang (201)', panggil('POST', '/api/v1/pengajuan', json_encode($form))[0] === 201);

echo PHP_EOL . ($gagal === 0 ? 'Semua uji lulus.' : "$gagal uji gagal.") . PHP_EOL;
exit($gagal === 0 ? 0 : 1);
