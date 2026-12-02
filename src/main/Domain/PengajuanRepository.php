<?php

declare(strict_types=1);

namespace App\Domain;

interface PengajuanRepository
{
    public function simpan(Pengajuan $pengajuan): void;

    public function cariByMahasiswaDanBeasiswa(string $nim, string $idBeasiswa): ?Pengajuan;
}
