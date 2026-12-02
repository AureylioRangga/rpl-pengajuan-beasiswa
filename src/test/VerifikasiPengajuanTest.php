<?php

declare(strict_types=1);

namespace Tests;

use App\Domain\Beasiswa;
use App\Domain\Mahasiswa;
use App\Domain\PengajuanTidakDitemukanException;
use App\Domain\StatusPengajuan;
use App\Infrastructure\InMemoryPengajuanRepository;
use App\Service\PengajuanService;
use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\TestCase;

final class VerifikasiPengajuanTest extends TestCase
{
    private PengajuanService $svc;
    private string $id;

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
        $mhs = new Mahasiswa('244107060163', 'Rey', 3.5);
        $this->id = $this->svc->ajukan($mhs, $beasiswa, new DateTimeImmutable('2026-12-05'))->id;
    }

    public function testSetujuiMengubahStatusKeTerverifikasi(): void
    {
        $p = $this->svc->verifikasi($this->id, true);
        $this->assertSame(StatusPengajuan::TERVERIFIKASI, $p->status);
    }

    public function testTolakDenganAlasan(): void
    {
        $p = $this->svc->verifikasi($this->id, false, 'Berkas tidak lengkap');
        $this->assertSame(StatusPengajuan::DITOLAK, $p->status);
        $this->assertSame('Berkas tidak lengkap', $p->catatan);
    }

    public function testTolakTanpaAlasanDitolak(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Alasan penolakan wajib diisi');
        $this->svc->verifikasi($this->id, false);
    }

    public function testVerifikasiDuaKaliDitolak(): void
    {
        $this->svc->verifikasi($this->id, true);
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Hanya pengajuan berstatus DIAJUKAN');
        $this->svc->verifikasi($this->id, true);
    }

    public function testIdTidakDitemukan(): void
    {
        $this->expectException(PengajuanTidakDitemukanException::class);
        $this->svc->verifikasi('TIDAKADA', true);
    }
}
