<?php

declare(strict_types=1);

use App\Domain\Beasiswa;
use App\Domain\Mahasiswa;
use App\Domain\Pengajuan;
use App\Domain\PengajuanTidakDitemukanException;
use App\Domain\StatusPengajuan;
use App\Infrastructure\JsonFilePengajuanRepository;
use App\Service\PengajuanService;

require __DIR__ . '/../vendor/autoload.php';

date_default_timezone_set('Asia/Jakarta');

$metode = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($metode === 'GET' && ($path === '/' || $path === '/index.html')) {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/index.html');
    exit;
}

header('Content-Type: application/json');

function kirim(int $kode, array $isi): void
{
    $frasa = [
        200 => 'OK',
        201 => 'Created',
        400 => 'Bad Request',
        404 => 'Not Found',
        422 => 'Unprocessable Entity',
    ];
    header("HTTP/1.1 $kode " . $frasa[$kode]);
    echo json_encode($isi, JSON_UNESCAPED_UNICODE);
    exit;
}

function tampil(Pengajuan $p): array
{
    return [
        'id' => $p->id,
        'nim' => $p->nim,
        'id_beasiswa' => $p->idBeasiswa,
        'status' => $p->status->value,
        'tgl_ajuan' => $p->tglAjuan->format('Y-m-d'),
        'catatan' => $p->catatan,
    ];
}

$katalog = [
    'BS01' => new Beasiswa('BS01', 'Beasiswa Prestasi', 3.0, new DateTimeImmutable('2026-12-01'), new DateTimeImmutable('2026-12-31')),
    'BS02' => new Beasiswa('BS02', 'Beasiswa Unggulan', 3.5, new DateTimeImmutable('2026-12-01'), new DateTimeImmutable('2026-12-31')),
    'BS03' => new Beasiswa('BS03', 'Bantuan Studi', 2.75, new DateTimeImmutable('2026-11-01'), new DateTimeImmutable('2026-11-30')),
];

$in = json_decode((string) file_get_contents('php://input'), true);
$in = is_array($in) ? $in : [];

$service = new PengajuanService(new JsonFilePengajuanRepository(__DIR__ . '/../var/pengajuan.json'));

try {
    if ($metode === 'POST' && $path === '/api/v1/pengajuan') {
        $nim = trim((string) ($in['nim'] ?? ''));
        $nama = trim((string) ($in['nama'] ?? ''));
        $ipk = $in['ipk'] ?? null;
        $idBeasiswa = (string) ($in['id_beasiswa'] ?? '');

        if ($nim === '' || $nama === '' || !is_numeric($ipk) || $ipk < 0 || $ipk > 4) {
            kirim(400, ['error' => 'Input tidak valid: nim, nama, dan ipk (0-4) wajib diisi']);
        }
        if (!isset($katalog[$idBeasiswa])) {
            kirim(400, ['error' => 'Beasiswa tidak ditemukan']);
        }

        $p = $service->ajukan(new Mahasiswa($nim, $nama, (float) $ipk), $katalog[$idBeasiswa], new DateTimeImmutable('now'));
        kirim(201, tampil($p));
    }

        if ($metode === 'GET' && $path === '/api/v1/pengajuan') {
        $filter = null;
        if (isset($_GET['status']) && $_GET['status'] !== '') {
            $filter = StatusPengajuan::tryFrom(strtoupper((string) $_GET['status']));
            if ($filter === null) {
                kirim(400, ['error' => 'Status tidak valid']);
            }
        }
        $daftar = array_map('tampil', $service->daftar($filter));
        kirim(200, ['jumlah' => count($daftar), 'data' => $daftar]);
    }

    if ($metode === 'GET' && preg_match('#^/api/v1/pengajuan/([A-Za-z0-9]+)$#', $path, $m)) {
        kirim(200, tampil($service->lihatStatus($m[1])));
    }

    if ($metode === 'PUT' && preg_match('#^/api/v1/pengajuan/([A-Za-z0-9]+)/verifikasi$#', $path, $m)) {
        $hasil = (string) ($in['hasil'] ?? '');
        if (!in_array($hasil, ['setuju', 'tolak'], true)) {
            kirim(400, ['error' => 'Field hasil harus setuju atau tolak']);
        }
        $alasan = trim((string) ($in['alasan'] ?? ''));
        kirim(200, tampil($service->verifikasi($m[1], $hasil === 'setuju', $alasan)));
    }

    kirim(404, ['error' => 'Endpoint tidak ditemukan']);
} catch (PengajuanTidakDitemukanException $e) {
    kirim(404, ['error' => $e->getMessage()]);
} catch (DomainException $e) {
    kirim(422, ['error' => $e->getMessage()]);
}