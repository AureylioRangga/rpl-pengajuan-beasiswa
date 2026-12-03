<?php

declare(strict_types=1);

namespace Tests;

use App\Domain\JenisBerkas;
use App\Domain\Mahasiswa;
use App\Service\BerkasService;
use DomainException;
use PHPUnit\Framework\TestCase;

final class BerkasServiceTest extends TestCase
{
    use BuatPengajuan;

    protected function setUp(): void
    {
        $this->siapkanLayanan();
    }

    public function testUnggahPdfValid(): void
    {
        $p = $this->draf(new Mahasiswa('1', 'A', 3.5));
        $p = $this->berkas->unggah($p->id, '1', JenisBerkas::KTM, 'ktm.pdf', '%PDF-1.4 contoh');
        $this->assertSame('ktm.pdf', $p->berkasJenis(JenisBerkas::KTM)?->namaAsli);
    }

    public function testTipeTidakDiizinkanDitolak(): void
    {
        $p = $this->draf(new Mahasiswa('1', 'A', 3.5));
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Tipe berkas harus PDF, JPG, atau PNG');
        $this->berkas->unggah($p->id, '1', JenisBerkas::KTM, 'virus.exe', 'MZ');
    }

    public function testIsiPalsuDitolak(): void
    {
        $p = $this->draf(new Mahasiswa('1', 'A', 3.5));
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Isi berkas tidak sesuai');
        $this->berkas->unggah($p->id, '1', JenisBerkas::KTM, 'palsu.pdf', 'bukan pdf');
    }

    public function testUkuranMelebihiBatasDitolak(): void
    {
        $p = $this->draf(new Mahasiswa('1', 'A', 3.5));
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Ukuran berkas maksimal 2 MB');
        $isi = '%PDF-' . str_repeat('a', BerkasService::MAKS_UKURAN);
        $this->berkas->unggah($p->id, '1', JenisBerkas::KTM, 'besar.pdf', $isi);
    }

    public function testUnggahUlangMenggantiBerkasLama(): void
    {
        $p = $this->draf(new Mahasiswa('1', 'A', 3.5));
        $this->berkas->unggah($p->id, '1', JenisBerkas::KTM, 'a.pdf', '%PDF-a');
        $this->berkas->unggah($p->id, '1', JenisBerkas::KTM, 'b.pdf', '%PDF-b');
        $this->assertSame(1, $this->gudang->jumlah());
    }

    public function testBerkasTerkunciSetelahDikirim(): void
    {
        $p = $this->diajukan(new Mahasiswa('1', 'A', 3.5));
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('tidak dapat diubah');
        $this->berkas->hapus($p->id, '1', JenisBerkas::KTM);
    }

    public function testSetelahDihapusMahasiswaBisaMengajukanUlang(): void
    {
        $mhs = new Mahasiswa('1', 'A', 3.5);
        $this->berkas->hapusPengajuan($this->diajukan($mhs)->id);
        $this->assertSame(0, $this->gudang->jumlah());
        $this->draf($mhs);
        $this->assertCount(1, $this->svc->daftar());
    }

    public function testDrafTidakBisaDihapusVerifikator(): void
    {
        $p = $this->draf(new Mahasiswa('1', 'A', 3.5));
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('tidak dapat dihapus');
        $this->berkas->hapusPengajuan($p->id);
    }
}
