<?php

declare(strict_types=1);

use App\Domain\AksesDitolakException;
use App\Domain\Akun;
use App\Domain\Beasiswa;
use App\Domain\Berkas;
use App\Domain\DataFormulir;
use App\Domain\JenisBerkas;
use App\Domain\Mahasiswa;
use App\Domain\Pengajuan;
use App\Domain\PengajuanTidakDitemukanException;
use App\Domain\StatusPengajuan;
use App\Infrastructure\FolderPenyimpananBerkas;
use App\Infrastructure\JsonFileAkunRepository;
use App\Infrastructure\JsonFilePengajuanRepository;
use App\Service\AuthService;
use App\Service\BerkasService;
use App\Service\PengajuanService;

$metode = $_SERVER['REQUEST_METHOD'];
$path = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Berkas tampilan dilayani langsung oleh server bawaan PHP.
if (preg_match('#^/assets/[a-z]+\.(css|js)$#', $path) === 1 && is_file(__DIR__ . $path)) {
    return false;
}

require __DIR__ . '/../vendor/autoload.php';

date_default_timezone_set('Asia/Jakarta');

$dirSesi = __DIR__ . '/../var/sesi';
if (!is_dir($dirSesi)) {
    mkdir($dirSesi, 0777, true);
}
session_save_path($dirSesi);
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_start();

if ($metode === 'GET' && ($path === '/' || $path === '/index.html')) {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/index.html');
    exit;
}

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

function kirim(int $kode, array $isi): never
{
    http_response_code($kode);
    echo json_encode($isi, JSON_UNESCAPED_UNICODE);
    exit;
}

function profil(Akun $a): array
{
    return ['nim' => $a->nim, 'nama' => $a->nama, 'peran' => $a->peran, 'ipk' => $a->ipk];
}

function tampil(Pengajuan $p, array $katalog, AuthService $auth): array
{
    $pemohon = $auth->cari($p->nim);
    return [
        'id' => $p->id,
        'nim' => $p->nim,
        'nama_mahasiswa' => $p->namaPemohon ?? $pemohon?->nama,
        'ipk' => $p->ipkPemohon ?? $pemohon?->ipk,
        'id_beasiswa' => $p->idBeasiswa,
        'nama_beasiswa' => isset($katalog[$p->idBeasiswa]) ? $katalog[$p->idBeasiswa]->nama : $p->idBeasiswa,
        'status' => $p->status->value,
        'tgl_ajuan' => $p->tglAjuan->format('Y-m-d'),
        'catatan' => $p->catatan,
        'formulir' => $p->formulir?->keArray(),
        'berkas' => array_map(fn (Berkas $b) => [
            'jenis' => $b->jenis->value,
            'label' => $b->jenis->label(),
            'nama' => $b->namaAsli,
            'ukuran' => $b->ukuran,
        ], $p->semuaBerkas()),
    ];
}

function wajibMasuk(?Akun $akun): Akun
{
    if ($akun === null) {
        kirim(401, ['error' => 'Silakan masuk terlebih dahulu']);
    }
    return $akun;
}

function wajibPeran(?Akun $akun, string $peran): Akun
{
    $akun = wajibMasuk($akun);
    if ($akun->peran !== $peran) {
        kirim(403, ['error' => 'Akses ditolak untuk peran Anda']);
    }
    return $akun;
}

function jenisBerkas(string $nilai): JenisBerkas
{
    return JenisBerkas::tryFrom(strtoupper($nilai)) ?? kirim(400, ['error' => 'Jenis berkas tidak valid']);
}

/** Pemilik boleh melihat miliknya; verifikator hanya pengajuan yang sudah dikirim. */
function pengajuanTerlihat(PengajuanService $service, string $id, Akun $akun): Pengajuan
{
    if ($akun->peran === 'mahasiswa') {
        return $service->milik($id, $akun->nim);
    }
    $p = $service->lihatStatus($id);
    if ($p->status === StatusPengajuan::DRAFT) {
        throw new AksesDitolakException('Pengajuan ini masih berupa draf');
    }
    return $p;
}

$tanggal = static fn (string $t): DateTimeImmutable => new DateTimeImmutable($t);
$katalog = [
    'BS01' => new Beasiswa('BS01', 'Beasiswa Prestasi', 3.0, $tanggal('2026-12-01'), $tanggal('2026-12-31')),
    'BS02' => new Beasiswa('BS02', 'Beasiswa Unggulan', 3.5, $tanggal('2026-12-01'), $tanggal('2026-12-31')),
    'BS03' => new Beasiswa('BS03', 'Bantuan Studi', 2.75, $tanggal('2026-11-01'), $tanggal('2026-11-30')),
];

$in = json_decode((string) file_get_contents('php://input'), true);
$in = is_array($in) ? $in : [];
$teks = static fn (string $k): string => is_scalar($in[$k] ?? null) ? trim((string) $in[$k]) : '';

$auth = new AuthService(new JsonFileAkunRepository(__DIR__ . '/../var/akun.json'));
$repo = new JsonFilePengajuanRepository(__DIR__ . '/../var/pengajuan.json');
$service = new PengajuanService($repo);
$berkasService = new BerkasService($repo, new FolderPenyimpananBerkas(__DIR__ . '/../var/berkas'), $service);
$akun = isset($_SESSION['nim']) ? $auth->cari((string) $_SESSION['nim']) : null;
$polaId = '#^/api/v1/pengajuan/([A-Za-z0-9]+)';

try {
    if ($metode === 'POST' && $path === '/api/v1/login') {
        try {
            $a = $auth->masuk($teks('nim'), is_string($in['sandi'] ?? null) ? $in['sandi'] : '');
        } catch (DomainException $e) {
            kirim(401, ['error' => $e->getMessage()]);
        }
        session_regenerate_id(true);
        $_SESSION['nim'] = $a->nim;
        kirim(200, profil($a));
    }

    if ($metode === 'POST' && $path === '/api/v1/daftar') {
        $sandi = is_string($in['sandi'] ?? null) ? $in['sandi'] : '';
        $a = $auth->daftar($teks('nim'), $teks('nama'), $teks('ipk'), $sandi);
        session_regenerate_id(true);
        $_SESSION['nim'] = $a->nim;
        kirim(201, profil($a));
    }

    if ($metode === 'PUT' && $path === '/api/v1/saya') {
        $akun = wajibPeran($akun, 'mahasiswa');
        kirim(200, profil($auth->ubahProfil($akun->nim, $teks('nama'), $teks('ipk'))));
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

    if ($metode === 'GET' && $path === '/api/v1/jenis-berkas') {
        $daftar = array_map(fn (JenisBerkas $j) => [
            'jenis' => $j->value,
            'label' => $j->label(),
            'wajib' => $j->wajib(),
        ], JenisBerkas::cases());
        kirim(200, ['maks_ukuran' => BerkasService::MAKS_UKURAN, 'data' => $daftar]);
    }

    if ($metode === 'POST' && $path === '/api/v1/pengajuan') {
        $akun = wajibPeran($akun, 'mahasiswa');
        $beasiswa = $katalog[$teks('id_beasiswa')] ?? kirim(400, ['error' => 'Beasiswa tidak ditemukan']);
        $nama = array_key_exists('nama', $in) ? $teks('nama') : $akun->nama;
        $ipk = array_key_exists('ipk', $in) ? $teks('ipk') : (string) $akun->ipk;
        $baru = $auth->profilBaru($akun->nim, $nama, $ipk);
        $p = $service->simpanDraft(
            new Mahasiswa($baru->nim, $baru->nama, $baru->ipk),
            $beasiswa,
            DataFormulir::dariArray($in),
            new DateTimeImmutable('now')
        );
        // Profil baru disimpan hanya setelah formulir lolos validasi.
        $auth->ubahProfil($akun->nim, $baru->nama, (string) $baru->ipk);
        kirim(201, tampil($p, $katalog, $auth));
    }

    if ($metode === 'GET' && $path === '/api/v1/pengajuan') {
        $akun = wajibMasuk($akun);
        $filter = null;
        $status = $_GET['status'] ?? '';
        if ($status !== '') {
            $filter = is_string($status) ? StatusPengajuan::tryFrom(strtoupper($status)) : null;
            if ($filter === null) {
                kirim(400, ['error' => 'Status tidak valid']);
            }
        }
        $daftar = array_filter($service->daftar($filter), fn (Pengajuan $p) => $akun->peran === 'mahasiswa'
            ? $p->nim === $akun->nim
            : $p->status !== StatusPengajuan::DRAFT);
        $hasil = array_values(array_map(fn (Pengajuan $p) => tampil($p, $katalog, $auth), $daftar));
        kirim(200, ['jumlah' => count($hasil), 'data' => $hasil]);
    }

    if ($metode === 'GET' && preg_match($polaId . '$#', $path, $m)) {
        $p = pengajuanTerlihat($service, $m[1], wajibMasuk($akun));
        kirim(200, tampil($p, $katalog, $auth));
    }

    if ($metode === 'DELETE' && preg_match($polaId . '$#', $path, $m)) {
        wajibPeran($akun, 'verifikator');
        $berkasService->hapusPengajuan($m[1]);
        kirim(200, ['pesan' => 'Pengajuan dihapus']);
    }

    if ($metode === 'POST' && preg_match($polaId . '/berkas$#', $path, $m)) {
        $akun = wajibPeran($akun, 'mahasiswa');
        $jenis = jenisBerkas(is_string($_POST['jenis'] ?? null) ? $_POST['jenis'] : '');
        $file = $_FILES['file'] ?? null;
        if ($file === null || !is_int($file['error'])) {
            kirim(400, ['error' => 'Pilih satu berkas untuk diunggah']);
        }
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            kirim(422, ['error' => 'Ukuran berkas maksimal 2 MB']);
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            kirim(400, ['error' => 'Berkas gagal diunggah']);
        }
        $isi = (string) file_get_contents($file['tmp_name']);
        $p = $berkasService->unggah($m[1], $akun->nim, $jenis, $file['name'], $isi);
        kirim(201, tampil($p, $katalog, $auth));
    }

    if (preg_match($polaId . '/berkas/([A-Za-z]+)$#', $path, $m)) {
        if ($metode === 'GET') {
            $p = pengajuanTerlihat($service, $m[1], wajibMasuk($akun));
            [$berkas, $isi] = $berkasService->ambil($p, jenisBerkas($m[2]));
            header('Content-Type: ' . $berkas->mime);
            header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($berkas->namaAsli));
            echo $isi;
            exit;
        }
        if ($metode === 'DELETE') {
            $akun = wajibPeran($akun, 'mahasiswa');
            $p = $berkasService->hapus($m[1], $akun->nim, jenisBerkas($m[2]));
            kirim(200, tampil($p, $katalog, $auth));
        }
    }

    if ($metode === 'POST' && preg_match($polaId . '/kirim$#', $path, $m)) {
        $akun = wajibPeran($akun, 'mahasiswa');
        $draf = $service->milik($m[1], $akun->nim);
        $beasiswa = $katalog[$draf->idBeasiswa] ?? kirim(400, ['error' => 'Beasiswa tidak ditemukan']);
        $mhs = new Mahasiswa($akun->nim, $akun->nama, $akun->ipk);
        $p = $service->kirim($draf->id, $mhs, $beasiswa, new DateTimeImmutable('now'));
        kirim(200, tampil($p, $katalog, $auth));
    }

    if ($metode === 'PUT' && preg_match($polaId . '/verifikasi$#', $path, $m)) {
        wajibPeran($akun, 'verifikator');
        $hasil = $teks('hasil');
        if (!in_array($hasil, ['setuju', 'tolak'], true)) {
            kirim(400, ['error' => 'Field hasil harus setuju atau tolak']);
        }
        $p = $service->verifikasi($m[1], $hasil === 'setuju', $teks('alasan'));
        kirim(200, tampil($p, $katalog, $auth));
    }

    kirim(404, ['error' => 'Endpoint tidak ditemukan']);
} catch (PengajuanTidakDitemukanException $e) {
    kirim(404, ['error' => $e->getMessage()]);
} catch (AksesDitolakException $e) {
    kirim(403, ['error' => $e->getMessage()]);
} catch (DomainException $e) {
    kirim(422, ['error' => $e->getMessage()]);
}
