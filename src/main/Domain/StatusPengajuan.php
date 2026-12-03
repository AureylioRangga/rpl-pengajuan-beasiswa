<?php

declare(strict_types=1);

namespace App\Domain;

enum StatusPengajuan: string
{
    case DRAFT = 'DRAFT';
    case DIAJUKAN = 'DIAJUKAN';
    case TERVERIFIKASI = 'TERVERIFIKASI';
    case DITOLAK = 'DITOLAK';
    case LOLOS = 'LOLOS';
    case TIDAK_LOLOS = 'TIDAK_LOLOS';
}
