<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\AksesDitolakException;
use App\Domain\Beasiswa;
use App\Domain\DataFormulir;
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

    public function simpanDraft(
        Mahasiswa $mhs,
        Beasiswa $beasiswa,
        DataFormulir $formulir,
        DateTimeImmutable $sekarang
    ): Pengajuan {
        $this->pastikanBolehMendaftar($mhs, $beasiswa, $sekarang);

        $pengajuan = $this->repo->cariByMahasiswaDanBeasiswa($mhs->nim, $beasiswa->id);
        if ($pengajuan !== null && $pengajuan->status !== StatusPengajuan::DRAFT) {
            throw new DomainException('Pengajuan ganda tidak diperbolehkan');
        }
        $pengajuan ??= new Pengajuan(uniqid('PJ'), $mhs->nim, $beasiswa->id, $sekarang);
        $pengajuan->isiFormulir($formulir);
        $pengajuan->catatPemohon($mhs);
        $this->repo->simpan($pengajuan);

        return $pengajuan;
    }

    public function kirim(string $id, Mahasiswa $mhs, Beasiswa $beasiswa, DateTimeImmutable $sekarang): Pengajuan
    {
        $pengajuan = $this->milik($id, $mhs->nim);
        if ($pengajuan->idBeasiswa !== $beasiswa->id) {
            throw new DomainException('Beasiswa tidak sesuai dengan pengajuan');
        }
        // Syarat diperiksa ulang karena periode bisa berakhir selama pengajuan masih berupa draf.
        $this->pastikanBolehMendaftar($mhs, $beasiswa, $sekarang);
        $pengajuan->catatPemohon($mhs);
        $pengajuan->kirim($sekarang);
        $this->repo->simpan($pengajuan);

        return $pengajuan;
    }

    public function lihatStatus(string $id): Pengajuan
    {
        $pengajuan = $this->repo->cariById($id);
        if ($pengajuan === null) {
            throw new PengajuanTidakDitemukanException('Pengajuan tidak ditemukan');
        }
        return $pengajuan;
    }

    public function milik(string $id, string $nim): Pengajuan
    {
        $pengajuan = $this->lihatStatus($id);
        if ($pengajuan->nim !== $nim) {
            throw new AksesDitolakException('Anda tidak berhak mengakses pengajuan ini');
        }
        return $pengajuan;
    }

    public function verifikasi(string $id, bool $setuju, string $alasan = ''): Pengajuan
    {
        $pengajuan = $this->lihatStatus($id);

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

    private function pastikanBolehMendaftar(Mahasiswa $mhs, Beasiswa $beasiswa, DateTimeImmutable $sekarang): void
    {
        if (!$beasiswa->periodeAktif($sekarang)) {
            throw new DomainException('Periode pendaftaran tidak aktif');
        }
        if (!$beasiswa->cekKelayakan($mhs->ipk)) {
            throw new DomainException('IPK tidak memenuhi syarat');
        }
    }
}
