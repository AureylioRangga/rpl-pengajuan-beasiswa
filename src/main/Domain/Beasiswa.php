<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

final class Beasiswa
{
    public function __construct(
        public readonly string $id,
        public readonly string $nama,
        public readonly float $minIpk,
        public readonly DateTimeImmutable $tglBuka,
        public readonly DateTimeImmutable $tglTutup
    ) {
    }

    public function periodeAktif(DateTimeImmutable $sekarang): bool
    {
        return $sekarang >= $this->tglBuka && $sekarang <= $this->tglTutup;
    }

    public function cekKelayakan(float $ipk): bool
    {
        return $ipk >= $this->minIpk;
    }
}
