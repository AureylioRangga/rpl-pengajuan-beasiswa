<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;
use DomainException;

final class Pengajuan
{
    public function __construct(
        public readonly string $id,
        public readonly string $nim,
        public readonly string $idBeasiswa,
        public readonly DateTimeImmutable $tglAjuan,
        public StatusPengajuan $status = StatusPengajuan::DIAJUKAN,
        public ?string $catatan = null
    ) {
    }

    public function setujui(): void
    {
        $this->pastikanDiajukan();
        $this->status = StatusPengajuan::TERVERIFIKASI;
    }

    public function tolak(string $alasan): void
    {
        $this->pastikanDiajukan();
        if (trim($alasan) === '') {
            throw new DomainException('Alasan penolakan wajib diisi');
        }
        $this->status = StatusPengajuan::DITOLAK;
        $this->catatan = trim($alasan);
    }

    private function pastikanDiajukan(): void
    {
        if ($this->status !== StatusPengajuan::DIAJUKAN) {
            throw new DomainException('Hanya pengajuan berstatus DIAJUKAN yang dapat diverifikasi');
        }
    }
}
