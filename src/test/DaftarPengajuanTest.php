<?php

declare(strict_types=1);

namespace Tests;

use App\Domain\Beasiswa;
use App\Domain\Mahasiswa;
use App\Domain\StatusPengajuan;
use App\Infrastructure\InMemoryPengajuanRepository;
use App\Service\PengajuanService;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class DaftarPengajuanTest extends TestCase
{
    private PengajuanService $svc;

    protected function setUp(): void
    {
        $this->svc = new PengajuanService(new InMemoryPengajuanRepository());
        $beasiswa = new Beasiswa(
            'BS01',
            'Beasiswa Prestasi',
            3.0,
            new DateTimeImmutable('2026-12-01'),
            new DateTimeImmutable('2026-12-31')
        );
        $sekarang = new DateTimeImmutable('2026-12-05');

        $a = $this->svc->ajukan(new Mahasiswa('1', 'A', 3.5), $beasiswa, $sekarang);
        $b = $this->svc->ajukan(new Mahasiswa('2', 'B', 3.5), $beasiswa, $sekarang);
        $this->svc->ajukan(new Mahasiswa('3', 'C', 3.5), $beasiswa, $sekarang);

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
