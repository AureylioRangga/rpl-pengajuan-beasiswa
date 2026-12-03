<?php

declare(strict_types=1);

namespace Tests;

use App\Domain\Mahasiswa;
use App\Domain\StatusPengajuan;
use App\Infrastructure\InMemoryPengajuanRepository;
use App\Service\PengajuanService;
use PHPUnit\Framework\TestCase;

final class DaftarPengajuanTest extends TestCase
{
    use BuatPengajuan;

    protected function setUp(): void
    {
        $this->siapkanLayanan();
        $a = $this->diajukan(new Mahasiswa('1', 'A', 3.5));
        $b = $this->diajukan(new Mahasiswa('2', 'B', 3.5));
        $this->diajukan(new Mahasiswa('3', 'C', 3.5));

        $this->svc->verifikasi($a->id, true);
        $this->svc->verifikasi($b->id, false, 'Berkas tidak lengkap');
    }

    public function testDaftarTanpaFilterMengembalikanSemua(): void
    {
        $this->assertCount(3, $this->svc->daftar());
    }

    public function testFilterTerverifikasi(): void
    {
        $hasil = $this->svc->daftar(StatusPengajuan::TERVERIFIKASI);
        $this->assertCount(1, $hasil);
        $this->assertSame('1', $hasil[0]->nim);
    }

    public function testFilterDitolakMenyimpanCatatan(): void
    {
        $hasil = $this->svc->daftar(StatusPengajuan::DITOLAK);
        $this->assertCount(1, $hasil);
        $this->assertSame('Berkas tidak lengkap', $hasil[0]->catatan);
    }

    public function testDaftarKosongSaatBelumAdaData(): void
    {
        $kosong = new PengajuanService(new InMemoryPengajuanRepository());
        $this->assertSame([], $kosong->daftar());
    }
}
