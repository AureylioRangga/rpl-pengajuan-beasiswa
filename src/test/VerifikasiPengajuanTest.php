<?php

declare(strict_types=1);

namespace Tests;

use App\Domain\Mahasiswa;
use App\Domain\PengajuanTidakDitemukanException;
use App\Domain\StatusPengajuan;
use DomainException;
use PHPUnit\Framework\TestCase;

final class VerifikasiPengajuanTest extends TestCase
{
    use BuatPengajuan;

    private string $id;

    protected function setUp(): void
    {
        $this->siapkanLayanan();
        $this->id = $this->diajukan(new Mahasiswa('244107060163', 'Rey', 3.5))->id;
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
