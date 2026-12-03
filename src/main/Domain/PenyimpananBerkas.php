<?php

declare(strict_types=1);

namespace App\Domain;

interface PenyimpananBerkas
{
    public function simpan(string $nama, string $isi): void;

    public function ambil(string $nama): ?string;

    public function hapus(string $nama): void;
}
