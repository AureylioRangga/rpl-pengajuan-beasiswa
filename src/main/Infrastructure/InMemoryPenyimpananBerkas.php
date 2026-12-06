<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Domain\PenyimpananBerkas;

final class InMemoryPenyimpananBerkas implements PenyimpananBerkas
{
    /** @var array<string, string> */
    private array $data = [];

    public function simpan(string $nama, string $isi): void
    {
        $this->data[$nama] = $isi;
    }

    public function ambil(string $nama): ?string
    {
        return $this->data[$nama] ?? null;
    }

    public function hapus(string $nama): void
    {
        unset($this->data[$nama]);
    }

    public function jumlah(): int
    {
        return count($this->data);
    }
}
