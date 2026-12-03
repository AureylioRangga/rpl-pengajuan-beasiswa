<?php

declare(strict_types=1);

namespace App\Domain;

final class Akun
{
    public function __construct(
        public readonly string $nim,
        public readonly string $nama,
        public readonly string $peran,
        public readonly float $ipk
    ) {
    }
}
