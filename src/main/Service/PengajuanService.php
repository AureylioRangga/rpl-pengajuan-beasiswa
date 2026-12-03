<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Beasiswa;
use App\Domain\Mahasiswa;
use App\Domain\Pengajuan;
use App\Domain\PengajuanRepository;
use App\Domain\PengajuanTidakDitemukanException;
use App\Domain\StatusPengajuan;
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

    public function lihatStatus(string $id): Pengajuan
    {
        return $this->cari($id);
    }

    public function verifikasi(string $id, bool $setuju, string $alasan = ''): Pengajuan
    {
        $pengajuan = $this->cari($id);

        if ($setuju) {
            $pengajuan->setujui();
        } else {
            $pengajuan->tolak($alasan);
        }
        $this->repo->simpan($pengajuan);

        return $pengajuan;
    }

        /** @return Pengajuan[] */
    public function daftar(?StatusPengajuan $status = null): array
    {
        $semua = $this->repo->semua();
        if ($status === null) {
            return $semua;
        }
        return array_values(array_filter($semua, fn (Pengajuan $p) => $p->status === $status));
    }

    private function cari(string $id): Pengajuan
    {
        $pengajuan = $this->repo->cariById($id);
        if ($pengajuan === null) {
            throw new PengajuanTidakDitemukanException('Pengajuan tidak ditemukan');
        }
        return $pengajuan;
    }
}
