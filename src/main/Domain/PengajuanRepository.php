<?php

declare(strict_types=1);

namespace App\Domain;

interface PengajuanRepository
{
    public function simpan(Pengajuan $pengajuan): void;

    public function cariById(string $id): ?Pengajuan;

    public function cariByMahasiswaDanBeasiswa(string $nim, string $idBeasiswa): ?Pengajuan;

    public function hapus(string $id): void;

    /** @return Pengajuan[] */
    public function semua(): array;
}
