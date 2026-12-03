<?php

declare(strict_types=1);

use App\Domain\Akun;
use App\Domain\Beasiswa;
use App\Domain\Mahasiswa;
use App\Domain\Pengajuan;
use App\Domain\PengajuanTidakDitemukanException;
use App\Domain\StatusPengajuan;
use App\Infrastructure\JsonFilePengajuanRepository;
use App\Service\AuthService;
use App\Service\PengajuanService;

require __DIR__ . '/../vendor/autoload.php';

date_default_timezone_set('Asia/Jakarta');

$dirSesi = __DIR__ . '/../var/sesi';
if (!is_dir($dirSesi)) {
    mkdir($dirSesi, 0777, true);
}
session_save_path($dirSesi);
session_start();

$metode = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($metode === 'GET' && ($path === '/' || $path === '/index.html')) {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/index.html');
    exit;
}

header('Content-Type: application/json');

function kirim(int $kode, array $isi): never
{
    $frasa = [
        200 => 'OK',
        201 => 'Created',
        400 => 'Bad Request',
        401 => 'Unauthorized',
        403 => 'Forbidden',
        404 => 'Not Found',
        422 => 'Unprocessable Entity',
    ];
    header("HTTP/1.1 $kode " . $frasa[$kode]);
    echo json_encode($isi, JSON_UNESCAPED_UNICODE);
    exit;
}

function profil(Akun $a): array
{
    return ['nim' => $a->nim, 'nama' => $a->nama, 'peran' => $a->peran];
}

function tampil(Pengajuan $p, array $katalog): array
{
    return [
        'id' => $p->id,
        'nim' => $p->nim,
        'id_beasiswa' => $p->idBeasiswa,
        'nama_beasiswa' => isset($katalog[$p->idBeasiswa]) ? $katalog[$p->idBeasiswa]->nama : $p->idBeasiswa,
        'status' => $p->status->value,
        'tgl_ajuan' => $p->tglAjuan->format('Y-m-d'),
        'catatan' => $p->catatan,
    ];
}

function wajibMasuk(?Akun $akun): Akun
{
    if ($akun === null) {
        kirim(401, ['error' => 'Silakan masuk terlebih dahulu']);
    }
    return $akun;
}

function wajibPeran(Akun $akun, string $peran): void
{
    if ($akun->peran !== $peran) {
        kirim(403, ['error' => 'Akses ditolak untuk peran Anda']);
    }
}

$katalog = [
    'BS01' => new Beasiswa('BS01', 'Beasiswa Prestasi', 3.0, new DateTimeImmutable('2026-12-01'), new DateTimeImmutable('2026-12-31')),
    'BS02' => new Beasiswa('BS02', 'Beasiswa Unggulan', 3.5, new DateTimeImmutable('2026-12-01'), new DateTimeImmutable('2026-12-31')),
    'BS03' => new Beasiswa('BS03', 'Bantuan Studi', 2.75, new DateTimeImmutable('2026-11-01'), new DateTimeImmutable('2026-11-30')),
];

$in = json_decode((string) file_get_contents('php://input'), true);
$in = is_array($in) ? $in : [];

$auth = new AuthService();
$service = new PengajuanService(new JsonFilePengajuanRepository(__DIR__ . '/../var/pengajuan.json'));
$akun = isset($_SESSION['nim']) ? $auth->cari((string) $_SESSION['nim']) : null;

try {
    if ($metode === 'POST' && $path === '/api/v1/login') {
        try {
            $a = $auth->masuk(trim((string) ($in['nim'] ?? '')), (string) ($in['sandi'] ?? ''));
        } catch (DomainException $e) {
            kirim(401, ['error' => $e->getMessage()]);
        }
        session_regenerate_id(true);
        $_SESSION['nim'] = $a->nim;
        kirim(200, profil($a));
    }

    if ($metode === 'POST' && $path === '/api/v1/logout') {
        $_SESSION = [];
        session_destroy();
        kirim(200, ['pesan' => 'Anda sudah keluar']);
    }

    if ($metode === 'GET' && $path === '/api/v1/saya') {
        kirim(200, profil(wajibMasuk($akun)));
    }

    if ($metode === 'GET' && $path === '/api/v1/beasiswa') {
        $sekarang = new DateTimeImmutable('now');
        $daftar = array_values(array_map(fn (Beasiswa $b) => [
            'id' => $b->id,
            'nama' => $b->nama,
            'min_ipk' => $b->minIpk,
            'tgl_buka' => $b->tglBuka->format('Y-m-d'),
            'tgl_tutup' => $b->tglTutup->format('Y-m-d'),
            'aktif' => $b->periodeAktif($sekarang),
        ], $katalog));
        kirim(200, ['jumlah' => count($daftar), 'data' => $daftar]);
    }

    if ($metode === 'POST' && $path === '/api/v1/pengajuan') {
        $akun = wajibMasuk($akun);
        wajibPeran($akun, 'mahasiswa');
        $idBeasiswa = (string) ($in['id_beasiswa'] ?? '');
        if (!isset($katalog[$idBeasiswa])) {
            kirim(400, ['error' => 'Beasiswa tidak ditemukan']);
        }
        $p = $service->ajukan(
            new Mahasiswa($akun->nim, $akun->nama, $akun->ipk),
            $katalog[$idBeasiswa],
            new DateTimeImmutable('now')
        );
        kirim(201, tampil($p, $katalog));
    }

    if ($metode === 'GET' && $path === '/api/v1/pengajuan') {
        $akun = wajibMasuk($akun);
        $filter = null;
        if (isset($_GET['status']) && $_GET['status'] !== '') {
            $filter = StatusPengajuan::tryFrom(strtoupper((string) $_GET['status']));
            if ($filter === null) {
                kirim(400, ['error' => 'Status tidak valid']);
            }
        }
        $daftar = $service->daftar($filter);
        if ($akun->peran === 'mahasiswa') {
            $nim = $akun->nim;
            $daftar = array_values(array_filter($daftar, fn (Pengajuan $p) => $p->nim === $nim));
        }
        $hasil = array_map(fn (Pengajuan $p) => tampil($p, $katalog), $daftar);
        kirim(200, ['jumlah' => count($hasil), 'data' => $hasil]);
    }

    if ($metode === 'GET' && preg_match('#^/api/v1/pengajuan/([A-Za-z0-9]+)$#', $path, $m)) {
        $akun = wajibMasuk($akun);
        $p = $service->lihatStatus($m[1]);
        if ($akun->peran === 'mahasiswa' && $p->nim !== $akun->nim) {
            kirim(403, ['error' => 'Anda tidak berhak melihat pengajuan ini']);
        }
        kirim(200, tampil($p, $katalog));
    }

    if ($metode === 'PUT' && preg_match('#^/api/v1/pengajuan/([A-Za-z0-9]+)/verifikasi$#', $path, $m)) {
        $akun = wajibMasuk($akun);
        wajibPeran($akun, 'verifikator');
        $hasil = (string) ($in['hasil'] ?? '');
        if (!in_array($hasil, ['setuju', 'tolak'], true)) {
            kirim(400, ['error' => 'Field hasil harus setuju atau tolak']);
        }
        $alasan = trim((string) ($in['alasan'] ?? ''));
        kirim(200, tampil($service->verifikasi($m[1], $hasil === 'setuju', $alasan), $katalog));
    }

    kirim(404, ['error' => 'Endpoint tidak ditemukan']);
} catch (PengajuanTidakDitemukanException $e) {
    kirim(404, ['error' => $e->getMessage()]);
} catch (DomainException $e) {
    kirim(422, ['error' => $e->getMessage()]);
}