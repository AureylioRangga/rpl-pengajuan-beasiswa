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
        // Dibandingkan per tanggal agar hari penutupan tetap terbuka sampai tengah malam.
        $hari = $sekarang->format('Y-m-d');
        return $hari >= $this->tglBuka->format('Y-m-d') && $hari <= $this->tglTutup->format('Y-m-d');
    }

    public function cekKelayakan(float $ipk): bool
    {
        return $ipk >= $this->minIpk;
    }
}
