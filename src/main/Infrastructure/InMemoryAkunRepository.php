<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Domain\AkunRepository;

final class InMemoryAkunRepository implements AkunRepository
{
    /** @var array<array-key, array{nama: string, peran: string, ipk: float, sandi: string}> */
    private array $data = [];

    public function cari(string $nim): ?array
    {
        return $this->data[$nim] ?? null;
    }

    public function simpan(string $nim, array $data): void
    {
        $this->data[$nim] = $data;
    }
}
