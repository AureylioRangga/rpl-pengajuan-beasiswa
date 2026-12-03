<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Domain\AkunRepository;

final class JsonFileAkunRepository implements AkunRepository
{
    public function __construct(private string $path)
    {
    }

    public function cari(string $nim): ?array
    {
        $data = $this->baca()[$nim] ?? null;
        if ($data === null) {
            return null;
        }
        $data['ipk'] = (float) $data['ipk'];
        return $data;
    }

    public function simpan(string $nim, array $data): void
    {
        $semua = $this->baca();
        $semua[$nim] = $data;
        if (!is_dir(dirname($this->path))) {
            mkdir(dirname($this->path), 0777, true);
        }
        file_put_contents($this->path, json_encode($semua, JSON_PRETTY_PRINT), LOCK_EX);
    }

    /** @return array<array-key, array{nama: string, peran: string, ipk: float, sandi: string}> */
    private function baca(): array
    {
        if (!is_file($this->path)) {
            return [];
        }
        $data = json_decode((string) file_get_contents($this->path), true);
        return is_array($data) ? $data : [];
    }
}
