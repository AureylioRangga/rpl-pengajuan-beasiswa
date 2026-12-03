<?php

declare(strict_types=1);

namespace App\Domain;

final class Berkas
{
    public function __construct(
        public readonly JenisBerkas $jenis,
        public readonly string $namaAsli,
        public readonly string $namaSimpan,
        public readonly string $mime,
        public readonly int $ukuran
    ) {
    }
}
