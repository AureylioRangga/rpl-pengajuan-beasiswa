<?php

declare(strict_types=1);

namespace Tests;

use App\Domain\AksesDitolakException;
use App\Domain\Mahasiswa;
use App\Domain\StatusPengajuan;
use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\TestCase;

final class PengajuanServiceTest extends TestCase
{
    use BuatPengajuan;

    protected function setUp(): void
    {
        $this->siapkanLayanan();
    }

    public function testFormulirTersimpanSebagaiDraf(): void
    {
        $p = $this->draf(new Mahasiswa('1', 'A', 3.5));
        $this->assertSame(StatusPengajuan::DRAFT, $p->status);
    }

    public function testKirimDenganBerkasLengkap(): void
    {
        $p = $this->diajukan(new Mahasiswa('1', 'A', 3.5));
        $this->assertSame(StatusPengajuan::DIAJUKAN, $p->status);
    }

    public function testKirimTanpaBerkasDitolak(): void
    {
        $mhs = new Mahasiswa('1', 'A', 3.5);
        $p = $this->draf($mhs);
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Berkas wajib belum lengkap');
        $this->svc->kirim($p->id, $mhs, $this->beasiswa(), $this->sekarang());
    }

    public function testMenyimpanDrafUlangTidakMembuatDataBaru(): void
    {
        $mhs = new Mahasiswa('1', 'A', 3.5);
        $this->assertSame($this->draf($mhs)->id, $this->draf($mhs)->id);
        $this->assertCount(1, $this->svc->daftar());
    }

    public function testIpkDiBawahSyaratDitolak(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('IPK tidak memenuhi syarat');
        $this->draf(new Mahasiswa('1', 'A', 2.5));
    }

    public function testPengajuanGandaDitolak(): void
    {
        $mhs = new Mahasiswa('1', 'A', 3.5);
        $this->diajukan($mhs);
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Pengajuan ganda tidak diperbolehkan');
        $this->draf($mhs);
    }

    public function testPeriodeTutupDitolak(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Periode pendaftaran tidak aktif');
        $this->svc->simpanDraft(
            new Mahasiswa('1', 'A', 3.5),
            $this->beasiswa(),
            $this->formulir(),
            new DateTimeImmutable('2027-01-10')
        );
    }

    public function testHariPenutupanMasihAktif(): void
    {
        $this->assertTrue($this->beasiswa()->periodeAktif(new DateTimeImmutable('2026-12-31 23:00')));
    }

    public function testMahasiswaLainTidakBolehMengirim(): void
    {
        $p = $this->draf(new Mahasiswa('1', 'A', 3.5));
        $this->expectException(AksesDitolakException::class);
        $this->svc->kirim($p->id, new Mahasiswa('2', 'B', 3.5), $this->beasiswa(), $this->sekarang());
    }
}
