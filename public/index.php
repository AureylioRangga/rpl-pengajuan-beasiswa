<?php

declare(strict_types=1);

use App\Domain\Beasiswa;
use App\Domain\Mahasiswa;
use App\Infrastructure\JsonFilePengajuanRepository;
use App\Service\PengajuanService;

require __DIR__ . '/../vendor/autoload.php';

date_default_timezone_set('Asia/Jakarta');

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($path === '/' || $path === '/index.html')) {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/index.html');
    exit;
}

header('Content-Type: application/json');

function kirim(int $kode, array $isi): void
{
    $frasa = [
        201 => 'Created',
        400 => 'Bad Request',
        404 => 'Not Found',
        422 => 'Unprocessable Entity',
    ];
    header("HTTP/1.1 $kode " . $frasa[$kode]);
    echo json_encode($isi, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $path !== '/api/v1/pengajuan') {
    kirim(404, ['error' => 'Endpoint tidak ditemukan']);
}

$katalog = [
    'BS01' => new Beasiswa('BS01', 'Beasiswa Prestasi', 3.0, new DateTimeImmutable('2026-12-01'), new DateTimeImmutable('2026-12-31')),
    'BS02' => new Beasiswa('BS02', 'Beasiswa Unggulan', 3.5, new DateTimeImmutable('2026-12-01'), new DateTimeImmutable('2026-12-31')),
    'BS03' => new Beasiswa('BS03', 'Bantuan Studi', 2.75, new DateTimeImmutable('2026-11-01'), new DateTimeImmutable('2026-11-30')),
];

$in = json_decode((string) file_get_contents('php://input'), true);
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

$service = new PengajuanService(new JsonFilePengajuanRepository(__DIR__ . '/../var/pengajuan.json'));

try {
    $p = $service->ajukan(new Mahasiswa($nim, $nama, (float) $ipk), $katalog[$idBeasiswa], new DateTimeImmutable('now'));
} catch (DomainException $e) {
    kirim(422, ['error' => $e->getMessage()]);
}

kirim(201, [
    'id' => $p->id,
    'nim' => $p->nim,
    'id_beasiswa' => $p->idBeasiswa,
    'status' => $p->status->value,
    'tgl_ajuan' => $p->tglAjuan->format('Y-m-d'),
]);