<?php

declare(strict_types=1);

namespace Tests;

use App\Domain\DataFormulir;
use DomainException;
use PHPUnit\Framework\TestCase;

final class DataFormulirTest extends TestCase
{
    private const VALID = [
        'email' => 'mahasiswa@example.com',
        'no_hp' => '081234567890',
        'semester' => '5',
        'penghasilan_ortu' => '3000000',
        'tanggungan' => '2',
        'alasan' => 'Saya membutuhkan beasiswa untuk mendukung biaya kuliah.',
    ];

    public function testDataValidDiterima(): void
    {
        $this->assertSame(5, DataFormulir::dariArray(self::VALID)->semester);
    }

    public function testEmailSalahDitolak(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Format email tidak valid');
        DataFormulir::dariArray(['email' => 'salah'] + self::VALID);
    }

    public function testAlasanTerlaluPendekDitolak(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Alasan pengajuan harus');
        DataFormulir::dariArray(['alasan' => 'butuh'] + self::VALID);
    }

    public function testPenghasilanBukanAngkaDitolak(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('harus berupa angka bulat');
        DataFormulir::dariArray(['penghasilan_ortu' => 'tiga juta'] + self::VALID);
    }
}
