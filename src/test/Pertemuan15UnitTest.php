<?php

declare(strict_types=1);

namespace Tests;

use App\Domain\Beasiswa;
use App\Domain\DataFormulir;
use App\Domain\JenisBerkas;
use App\Domain\Mahasiswa;
use App\Service\AuthService;
use App\Service\BerkasService;
use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\TestCase;

/**
 * Unit test Pertemuan 15 (Equivalence Partitioning dan Boundary Value Analysis).
 * Beasiswa Unggulan dipakai karena syarat IPK minimumnya 3.50.
 */
final class Pertemuan15UnitTest extends TestCase
{
    use BuatPengajuan;

    protected function setUp(): void
    {
        $this->siapkanLayanan();
    }

    /** UT-01 (TC-01 sampai TC-04): kelayakan IPK pada entitas Beasiswa. */
    public function testKelayakanIpkBeasiswaUnggulan(): void
    {
        $b = $this->unggulan();
        $this->assertSame(false, $b->cekKelayakan(2.90)); // EP kelas tidak valid
        $this->assertSame(true, $b->cekKelayakan(3.51));  // EP kelas valid
        $this->assertSame(false, $b->cekKelayakan(3.49)); // BVA tepat di bawah batas
        $this->assertSame(true, $b->cekKelayakan(3.50));  // BVA tepat di batas
    }

    /** UT-02 (TC-05): batas periode pendaftaran pada entitas Beasiswa. */
    public function testBatasPeriodePendaftaran(): void
    {
        $b = $this->unggulan();
        $this->assertSame(false, $b->periodeAktif(new DateTimeImmutable('2026-11-30 23:59')));
        $this->assertSame(true, $b->periodeAktif(new DateTimeImmutable('2026-12-01 00:00')));
        $this->assertSame(true, $b->periodeAktif(new DateTimeImmutable('2026-12-31 23:59')));
        $this->assertSame(false, $b->periodeAktif(new DateTimeImmutable('2027-01-01 00:00')));
    }

    /** UT-03 (TC-06, TC-07): batas input formulir (semester dan panjang alasan). */
    public function testBatasInputFormulir(): void
    {
        $this->assertSame([false, true, true, false], $this->hasilSemester([0, 1, 8, 9]));
        $this->assertSame([false, true, true, false], $this->hasilAlasan([29, 30, 1000, 1001]));
    }

    /** UT-04 (TC-08, TC-09): batas NIM dan IPK pada data mahasiswa. */
    public function testBatasNimDanIpkMahasiswa(): void
    {
        $auth = new AuthService();
        $nim = static fn (int $n): string => str_repeat('7', $n);
        $hasilNim = [];
        foreach ([7, 8, 15, 16] as $n) {
            $hasilNim[] = $this->diterima(fn () => $auth->daftar($nim($n), 'Budi', '3', 'rahasia123'));
        }
        $this->assertSame([false, true, true, false], $hasilNim);

        $hasilIpk = [];
        foreach (['-0.01', '0', '4', '4.01'] as $ipk) {
            $hasilIpk[] = $this->diterima(fn () => $auth->profilBaru('1', 'Budi', $ipk));
        }
        $this->assertSame([false, true, true, false], $hasilIpk);
    }

    /** UT-05 (TC-10, TC-11): ukuran dan tipe berkas yang diunggah. */
    public function testUkuranDanTipeBerkas(): void
    {
        $maks = BerkasService::MAKS_UKURAN;
        $this->assertSame(true, $this->unggah('a.pdf', $maks - 1));
        $this->assertSame(true, $this->unggah('a.pdf', $maks));
        $this->assertSame(false, $this->unggah('a.pdf', $maks + 1));

        $this->assertSame(true, $this->unggah('a.pdf', 100));
        $this->assertSame(true, $this->unggah('a.png', 100, "\x89PNG\r\n\x1A\n"));
        $this->assertSame(true, $this->unggah('a.jpg', 100, "\xFF\xD8\xFF"));
        $this->assertSame(false, $this->unggah('a.exe', 100));
        $this->assertSame(false, $this->unggah('a.docx', 100));
    }

    private function unggulan(): Beasiswa
    {
        return new Beasiswa(
            'BS02',
            'Beasiswa Unggulan',
            3.5,
            new DateTimeImmutable('2026-12-01'),
            new DateTimeImmutable('2026-12-31')
        );
    }

    /** @param callable(): mixed $aksi */
    private function diterima(callable $aksi): bool
    {
        try {
            $aksi();
            return true;
        } catch (DomainException) {
            return false;
        }
    }

    /**
     * @param int[] $nilai
     * @return bool[]
     */
    private function hasilSemester(array $nilai): array
    {
        return array_map(fn (int $s) => $this->diterima(
            fn () => new DataFormulir('a@example.com', '081234567890', $s, 0, 0, str_repeat('a', 50))
        ), $nilai);
    }

    /**
     * @param int[] $panjang
     * @return bool[]
     */
    private function hasilAlasan(array $panjang): array
    {
        return array_map(fn (int $n) => $this->diterima(
            fn () => new DataFormulir('a@example.com', '081234567890', 5, 0, 0, str_repeat('a', $n))
        ), $panjang);
    }

    private function unggah(string $nama, int $byte, string $pembuka = '%PDF-'): bool
    {
        $p = $this->draf(new Mahasiswa('1', 'Budi', 3.5));
        $isi = $pembuka . str_repeat('a', max(0, $byte - strlen($pembuka)));
        return $this->diterima(fn () => $this->berkas->unggah($p->id, '1', JenisBerkas::KTM, $nama, $isi));
    }
}
