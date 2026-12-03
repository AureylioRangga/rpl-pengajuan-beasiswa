<?php

declare(strict_types=1);

namespace Tests;

use App\Service\AuthService;
use DomainException;
use PHPUnit\Framework\TestCase;

final class AuthServiceTest extends TestCase
{
    public function testMasukBerhasil(): void
    {
        $akun = (new AuthService())->masuk('244107060163', 'mahasiswa123');
        $this->assertSame('mahasiswa', $akun->peran);
    }

    public function testSandiSalahDitolak(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('NIM atau kata sandi salah');
        (new AuthService())->masuk('244107060163', 'salah');
    }

    public function testNimTidakTerdaftarDitolak(): void
    {
        $this->expectException(DomainException::class);
        (new AuthService())->masuk('000', 'apa saja');
    }

    public function testCariAkunTidakAdaMengembalikanNull(): void
    {
        $this->assertNull((new AuthService())->cari('000'));
    }
}
