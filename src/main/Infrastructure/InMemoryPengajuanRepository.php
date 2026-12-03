<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Domain\Pengajuan;
use App\Domain\PengajuanRepository;

final class InMemoryPengajuanRepository implements PengajuanRepository
{
    /** @var array<string, Pengajuan> */
    private array $data = [];

    public function simpan(Pengajuan $pengajuan): void
    {
        $this->data[$pengajuan->id] = $pengajuan;
    }

    public function cariById(string $id): ?Pengajuan
    {
        return $this->data[$id] ?? null;
    }

    public function hapus(string $id): void
    {
        unset($this->data[$id]);
    }

    public function semua(): array
    {
        return array_values($this->data);
    }

    public function cariByMahasiswaDanBeasiswa(string $nim, string $idBeasiswa): ?Pengajuan
    {
        foreach ($this->data as $p) {
            if ($p->nim === $nim && $p->idBeasiswa === $idBeasiswa) {
                return $p;
            }
        }
        return null;
    }
}
