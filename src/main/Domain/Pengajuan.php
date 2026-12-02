<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

final class Pengajuan
{
    public function __construct(
        public readonly string $id,
        public readonly string $nim,
        public readonly string $idBeasiswa,
        public readonly DateTimeImmutable $tglAjuan,
        public StatusPengajuan $status = StatusPengajuan::DIAJUKAN
    ) {
    }
}
