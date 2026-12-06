<?php

declare(strict_types=1);

namespace App\Domain;

enum JenisBerkas: string
{
    case KTM = 'KTM';
    case TRANSKRIP = 'TRANSKRIP';
    case KK = 'KK';
    case SERTIFIKAT = 'SERTIFIKAT';

    public function label(): string
    {
        return match ($this) {
            self::KTM => 'Kartu Tanda Mahasiswa',
            self::TRANSKRIP => 'Transkrip Nilai / KHS',
            self::KK => 'Kartu Keluarga',
            self::SERTIFIKAT => 'Sertifikat Prestasi',
        };
    }

    public function wajib(): bool
    {
        return $this !== self::SERTIFIKAT;
    }
}
