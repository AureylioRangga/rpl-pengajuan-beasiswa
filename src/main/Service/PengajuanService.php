<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Beasiswa;
use App\Domain\Mahasiswa;
use App\Domain\Pengajuan;
use App\Domain\PengajuanRepository;
use DateTimeImmutable;
use DomainException;

final class PengajuanService
{
    public function __construct(private PengajuanRepository $repo)
    {
    }

    public function ajukan(Mahasiswa $mhs, Beasiswa $beasiswa, DateTimeImmutable $sekarang): Pengajuan
    {
        if (!$beasiswa->periodeAktif($sekarang)) {
            throw new DomainException('Periode pendaftaran tidak aktif');
        }
        if (!$beasiswa->cekKelayakan($mhs->ipk)) {
            throw new DomainException('IPK tidak memenuhi syarat');
        }
        if ($this->repo->cariByMahasiswaDanBeasiswa($mhs->nim, $beasiswa->id) !== null) {
            throw new DomainException('Pengajuan ganda tidak diperbolehkan');
        }

        $pengajuan = new Pengajuan(uniqid('PJ'), $mhs->nim, $beasiswa->id, $sekarang);
        $this->repo->simpan($pengajuan);

        return $pengajuan;
    }
}
