<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Domain\PenyimpananBerkas;
use RuntimeException;

final class FolderPenyimpananBerkas implements PenyimpananBerkas
{
    public function __construct(private string $folder)
    {
    }

    public function simpan(string $nama, string $isi): void
    {
        if (!is_dir($this->folder)) {
            mkdir($this->folder, 0777, true);
        }
        if (file_put_contents($this->path($nama), $isi, LOCK_EX) === false) {
            throw new RuntimeException('Gagal menyimpan berkas');
        }
    }

    public function ambil(string $nama): ?string
    {
        $path = $this->path($nama);
        return is_file($path) ? (string) file_get_contents($path) : null;
    }

    public function hapus(string $nama): void
    {
        $path = $this->path($nama);
        if (is_file($path)) {
            unlink($path);
        }
    }

    private function path(string $nama): string
    {
        return $this->folder . '/' . basename($nama);
    }
}
