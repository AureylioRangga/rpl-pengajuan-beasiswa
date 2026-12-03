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

    public function testDaftarAkunBaruLaluMasuk(): void
    {
        $auth = new AuthService();
        $auth->daftar('244107060001', 'Budi Santoso', '3,40', 'rahasia123');
        $this->assertSame(3.4, $auth->masuk('244107060001', 'rahasia123')->ipk);
    }

    public function testDaftarNimGandaDitolak(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('NIM sudah terdaftar');
        (new AuthService())->daftar('244107060163', 'Orang Lain', '3.00', 'rahasia123');
    }

    public function testIpkDiLuarRentangDitolak(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('IPK harus berupa angka');
        (new AuthService())->daftar('244107060002', 'Budi', '4.50', 'rahasia123');
    }

    public function testUbahProfilTidakMengubahKataSandi(): void
    {
        $auth = new AuthService();
        $auth->ubahProfil('244107060163', 'Nama Baru', '3.80');
        $this->assertSame('Nama Baru', $auth->masuk('244107060163', 'mahasiswa123')->nama);
    }
}
