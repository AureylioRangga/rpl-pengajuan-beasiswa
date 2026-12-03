<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Akun;
use DomainException;

final class AuthService
{
    private const AKUN = [
        '244107060163' => [
            'nama' => 'Aureylio Rangga',
            'peran' => 'mahasiswa',
            'ipk' => 3.65,
            'sandi' => 'mahasiswa123',
        ],
        '244107060999' => [
            'nama' => 'Dewi Lestari',
            'peran' => 'mahasiswa',
            'ipk' => 3.70,
            'sandi' => 'mahasiswa123',
        ],
        'verifikator01' => [
            'nama' => 'Petugas Verifikasi',
            'peran' => 'verifikator',
            'ipk' => 0.0,
            'sandi' => 'verifikator123',
        ],

    ];

    public function masuk(string $nim, string $sandi): Akun
    {
        $data = self::AKUN[$nim] ?? null;
        if ($data === null || !hash_equals($data['sandi'], $sandi)) {
            throw new DomainException('NIM atau kata sandi salah');
        }
        return new Akun($nim, $data['nama'], $data['peran'], $data['ipk']);
    }

    public function cari(string $nim): ?Akun
    {
        $data = self::AKUN[$nim] ?? null;
        return $data === null ? null : new Akun($nim, $data['nama'], $data['peran'], $data['ipk']);
    }
}
