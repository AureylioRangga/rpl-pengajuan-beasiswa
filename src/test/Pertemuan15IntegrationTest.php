<?php

declare(strict_types=1);

namespace Tests;

use App\Domain\JenisBerkas;
use App\Domain\Mahasiswa;
use App\Domain\StatusPengajuan;
use App\Infrastructure\FolderPenyimpananBerkas;
use App\Infrastructure\JsonFilePengajuanRepository;
use App\Service\BerkasService;
use App\Service\PengajuanService;
use DomainException;
use PHPUnit\Framework\TestCase;

/** Integration test Pertemuan 15: Service, Repository JSON, dan penyimpanan folder (IT-01, IT-02). */
final class Pertemuan15IntegrationTest extends TestCase
{
    use BuatPengajuan;

    private string $folder = '';

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir() . '/uji-' . bin2hex(random_bytes(6));
        $this->muatUlang();
    }

    protected function tearDown(): void
    {
        foreach (glob($this->folder . '/berkas/*') ?: [] as $f) {
            unlink($f);
        }
        if (is_file($this->folder . '/pengajuan.json')) {
            unlink($this->folder . '/pengajuan.json');
        }
        foreach ([$this->folder . '/berkas', $this->folder] as $d) {
            if (is_dir($d)) {
                rmdir($d);
            }
        }
    }

    public function testAlurPengajuanTersimpanDiFile(): void
    {
        $p = $this->diajukan(new Mahasiswa('1', 'Budi', 3.5));
        $this->muatUlang();
        $this->svc->verifikasi($p->id, true);
        $this->muatUlang();

        $this->assertSame(StatusPengajuan::TERVERIFIKASI, $this->svc->lihatStatus($p->id)->status);
        $this->assertCount(3, glob($this->folder . '/berkas/*'));
    }

    public function testPengajuanGandaDitolakLaluBisaDiulangSetelahDihapus(): void
    {
        $mhs = new Mahasiswa('1', 'Budi', 3.5);
        $p = $this->diajukan($mhs);
        $this->muatUlang();

        $pesan = '';
        try {
            $this->draf($mhs);
        } catch (DomainException $e) {
            $pesan = $e->getMessage();
        }
        $this->assertSame('Pengajuan ganda tidak diperbolehkan', $pesan);

        $this->berkas->hapusPengajuan($p->id);
        $this->muatUlang();
        $this->assertCount(0, glob($this->folder . '/berkas/*'));
        $this->assertSame(StatusPengajuan::DRAFT, $this->draf($mhs)->status);
    }

    /** Membuat ulang layanan agar data benar-benar dibaca kembali dari file. */
    private function muatUlang(): void
    {
        $repo = new JsonFilePengajuanRepository($this->folder . '/pengajuan.json');
        $this->svc = new PengajuanService($repo);
        $gudang = new FolderPenyimpananBerkas($this->folder . '/berkas');
        $this->berkas = new BerkasService($repo, $gudang, $this->svc);
    }
}
