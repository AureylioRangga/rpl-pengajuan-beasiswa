<?php

declare(strict_types=1);

namespace Tests;

use App\Domain\Mahasiswa;
use App\Domain\PengajuanTidakDitemukanException;
use App\Domain\StatusPengajuan;
use PHPUnit\Framework\TestCase;

final class LihatStatusTest extends TestCase
{
    use BuatPengajuan;

    private string $id;

    protected function setUp(): void
    {
        $this->siapkanLayanan();
        $this->id = $this->diajukan(new Mahasiswa('244107060163', 'Rey', 3.5))->id;
    }

    public function testLihatStatusMengembalikanDiajukan(): void
    {
        $p = $this->svc->lihatStatus($this->id);
        $this->assertSame(StatusPengajuan::DIAJUKAN, $p->status);
    }

    public function testIdTidakDitemukan(): void
    {
        $this->expectException(PengajuanTidakDitemukanException::class);
        $this->svc->lihatStatus('TIDAKADA');
    }
}
