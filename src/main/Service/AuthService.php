<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Akun;
use App\Domain\AkunRepository;
use App\Infrastructure\InMemoryAkunRepository;
use DomainException;

final class AuthService
{
    private const AKUN = [
        '244107060163' => [
            'nama' => 'Aureylio Rangga',
            'peran' => 'mahasiswa',
            'ipk' => 3.65,
            'sandi' => '$2y$10$i5CS8llU.HU2Eu1YyFdRKOPkFh46tUb.OeR203USNWoPUHsUtfdXC',
        ],
        '244107060999' => [
            'nama' => 'Dewi Lestari',
            'peran' => 'mahasiswa',
            'ipk' => 2.50,
            'sandi' => '$2y$10$i5CS8llU.HU2Eu1YyFdRKOPkFh46tUb.OeR203USNWoPUHsUtfdXC',
        ],
        'verifikator01' => [
            'nama' => 'Petugas Verifikasi',
            'peran' => 'verifikator',
            'ipk' => 0.0,
            'sandi' => '$2y$10$jbvJKHGoyNT4/TuNw9aJb.XgrdVnaiSaQXYWxHA0w6vOUAov0bFRa',
        ],
    ];

    public function __construct(private AkunRepository $repo = new InMemoryAkunRepository())
    {
    }

    public function daftar(string $nim, string $nama, string $ipk, string $sandi): Akun
    {
        if (preg_match('/^\d{8,15}$/', $nim) !== 1) {
            throw new DomainException('NIM harus 8 sampai 15 digit angka');
        }
        if ($this->data($nim) !== null) {
            throw new DomainException('NIM sudah terdaftar');
        }
        if (strlen($sandi) < 8) {
            throw new DomainException('Kata sandi minimal 8 karakter');
        }
        $akun = $this->profilBaru($nim, $nama, $ipk);
        $this->simpan($akun, password_hash($sandi, PASSWORD_BCRYPT));

        return $akun;
    }

    /** Memvalidasi nama dan IPK tanpa menyimpannya. */
    public function profilBaru(string $nim, string $nama, string $ipk): Akun
    {
        $nama = trim($nama);
        if (preg_match("/^[\p{L} .'-]{3,60}$/u", $nama) !== 1) {
            throw new DomainException('Nama harus 3 sampai 60 huruf');
        }
        $nilai = filter_var(str_replace(',', '.', trim($ipk)), FILTER_VALIDATE_FLOAT);
        if ($nilai === false || $nilai < 0 || $nilai > 4) {
            throw new DomainException('IPK harus berupa angka 0 sampai 4');
        }
        return new Akun($nim, $nama, 'mahasiswa', round($nilai, 2));
    }

    public function ubahProfil(string $nim, string $nama, string $ipk): Akun
    {
        $data = $this->data($nim);
        if ($data === null || $data['peran'] !== 'mahasiswa') {
            throw new DomainException('Profil mahasiswa tidak ditemukan');
        }
        $akun = $this->profilBaru($nim, $nama, $ipk);
        $this->simpan($akun, $data['sandi']);

        return $akun;
    }

    public function masuk(string $nim, string $sandi): Akun
    {
        $data = $this->data($nim);
        if ($data === null || !password_verify($sandi, $data['sandi'])) {
            throw new DomainException('NIM atau kata sandi salah');
        }
        return new Akun($nim, $data['nama'], $data['peran'], $data['ipk']);
    }

    public function cari(string $nim): ?Akun
    {
        $data = $this->data($nim);
        return $data === null ? null : new Akun($nim, $data['nama'], $data['peran'], $data['ipk']);
    }

    /** @return array{nama: string, peran: string, ipk: float, sandi: string}|null */
    private function data(string $nim): ?array
    {
        // Data tersimpan didahulukan agar perubahan profil akun demo tetap berlaku.
        return $this->repo->cari($nim) ?? self::AKUN[$nim] ?? null;
    }

    private function simpan(Akun $akun, string $hash): void
    {
        $this->repo->simpan($akun->nim, [
            'nama' => $akun->nama,
            'peran' => $akun->peran,
            'ipk' => $akun->ipk,
            'sandi' => $hash,
        ]);
    }
}
