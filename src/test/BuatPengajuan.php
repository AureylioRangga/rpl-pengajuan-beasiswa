<?php

declare(strict_types=1);

namespace Tests;

use App\Domain\Beasiswa;
use App\Domain\DataFormulir;
use App\Domain\JenisBerkas;
use App\Domain\Mahasiswa;
use App\Domain\Pengajuan;
use App\Infrastructure\InMemoryPengajuanRepository;
use App\Infrastructure\InMemoryPenyimpananBerkas;
use App\Service\BerkasService;
use App\Service\PengajuanService;
use DateTimeImmutable;

trait BuatPengajuan
{
    private PengajuanService $svc;
    private BerkasService $berkas;
    private InMemoryPenyimpananBerkas $gudang;

    private function siapkanLayanan(): void
    {
        $repo = new InMemoryPengajuanRepository();
        $this->gudang = new InMemoryPenyimpananBerkas();
        $this->svc = new PengajuanService($repo);
        $this->berkas = new BerkasService($repo, $this->gudang, $this->svc);
    }

    private function beasiswa(): Beasiswa
    {
        return new Beasiswa(
            'BS01',
            'Beasiswa Prestasi',
            3.0,
            new DateTimeImmutable('2026-12-01'),
            new DateTimeImmutable('2026-12-31')
        );
    }

    private function sekarang(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-05 10:00');
    }

    private function formulir(): DataFormulir
    {
        return new DataFormulir(
            'mahasiswa@example.com',
            '081234567890',
            5,
            3000000,
            2,
            'Saya membutuhkan beasiswa untuk mendukung biaya kuliah.'
        );
    }

    private function draf(Mahasiswa $mhs): Pengajuan
    {
        return $this->svc->simpanDraft($mhs, $this->beasiswa(), $this->formulir(), $this->sekarang());
    }

    private function lengkapiBerkas(Pengajuan $p): void
    {
        foreach ([JenisBerkas::KTM, JenisBerkas::TRANSKRIP, JenisBerkas::KK] as $jenis) {
            $this->berkas->unggah($p->id, $p->nim, $jenis, 'dokumen.pdf', '%PDF-1.4 contoh');
        }
    }

    private function diajukan(Mahasiswa $mhs): Pengajuan
    {
        $draf = $this->draf($mhs);
        $this->lengkapiBerkas($draf);
        return $this->svc->kirim($draf->id, $mhs, $this->beasiswa(), $this->sekarang());
    }
}
