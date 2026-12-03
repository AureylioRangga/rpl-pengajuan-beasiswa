<?php

declare(strict_types=1);

namespace App\Domain;

interface AkunRepository
{
    /** @return array{nama: string, peran: string, ipk: float, sandi: string}|null */
    public function cari(string $nim): ?array;

    /** @param array{nama: string, peran: string, ipk: float, sandi: string} $data */
    public function simpan(string $nim, array $data): void;
}
