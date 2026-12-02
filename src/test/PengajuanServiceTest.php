<?php

declare(strict_types=1);

namespace Tests;

use App\Domain\Beasiswa;
use App\Domain\Mahasiswa;
use App\Domain\StatusPengajuan;
use App\Infrastructure\InMemoryPengajuanRepository;
use App\Service\PengajuanService;
use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\TestCase;

final class PengajuanServiceTest extends TestCase
{
    private PengajuanService $svc;
    private Beasiswa $beasiswa;
    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->svc = new PengajuanService(new InMemoryPengajuanRepository());
        $this->now = new DateTimeImmutable('2026-12-05');
        $this->beasiswa = new Beasiswa(
            'BS01',
            'Beasiswa Prestasi',
            3.0,
            new DateTimeImmutable('2026-12-01'),
            new DateTimeImmutable('2026-12-31')
        );
    }

    public function testAjukanValid(): void
    {
        $p = $this->svc->ajukan(new Mahasiswa('244107060163', 'Rey', 3.5), $this->beasiswa, $this->now);
        $this->assertSame(StatusPengajuan::DIAJUKAN, $p->status);
    }

    public function testIpkDiBawahSyaratDitolak(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('IPK tidak memenuhi syarat');
        $this->svc->ajukan(new Mahasiswa('1', 'A', 2.5), $this->beasiswa, $this->now);
    }

    public function testPengajuanGandaDitolak(): void
    {
        $mhs = new Mahasiswa('1', 'A', 3.5);
        $this->svc->ajukan($mhs, $this->beasiswa, $this->now);
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Pengajuan ganda tidak diperbolehkan');
        $this->svc->ajukan($mhs, $this->beasiswa, $this->now);
    }

    public function testPeriodeTutupDitolak(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Periode pendaftaran tidak aktif');
        $this->svc->ajukan(
            new Mahasiswa('1', 'A', 3.5),
            $this->beasiswa,
            new DateTimeImmutable('2027-01-10')
        );
    }
}
