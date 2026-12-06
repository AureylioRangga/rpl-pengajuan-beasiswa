<?php

declare(strict_types=1);

namespace App\Domain;

use DomainException;

final class DataFormulir
{
    public const MIN_ALASAN = 30;
    public const MAKS_ALASAN = 1000;

    public function __construct(
        public readonly string $email,
        public readonly string $noHp,
        public readonly int $semester,
        public readonly int $penghasilanOrtu,
        public readonly int $tanggungan,
        public readonly string $alasan
    ) {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new DomainException('Format email tidak valid');
        }
        if (preg_match('/^(\+62|0)8\d{7,12}$/', $noHp) !== 1) {
            throw new DomainException('Nomor HP tidak valid, contoh: 081234567890');
        }
        if ($semester < 1 || $semester > 8) {
            throw new DomainException('Semester harus antara 1 sampai 8');
        }
        if ($penghasilanOrtu < 0) {
            throw new DomainException('Penghasilan orang tua tidak boleh negatif');
        }
        if ($tanggungan < 0 || $tanggungan > 20) {
            throw new DomainException('Jumlah tanggungan harus antara 0 sampai 20');
        }
        $panjang = mb_strlen($alasan);
        if ($panjang < self::MIN_ALASAN || $panjang > self::MAKS_ALASAN) {
            throw new DomainException('Alasan pengajuan harus 30 sampai 1000 karakter');
        }
    }

    /** @param array<string, mixed> $data */
    public static function dariArray(array $data): self
    {
        $teks = static fn (string $k): string => is_scalar($data[$k] ?? null) ? trim((string) $data[$k]) : '';
        $angka = static function (string $k, string $label) use ($teks): int {
            $nilai = filter_var($teks($k), FILTER_VALIDATE_INT);
            if ($nilai === false) {
                throw new DomainException($label . ' harus berupa angka bulat');
            }
            return $nilai;
        };

        return new self(
            $teks('email'),
            $teks('no_hp'),
            $angka('semester', 'Semester'),
            $angka('penghasilan_ortu', 'Penghasilan orang tua'),
            $angka('tanggungan', 'Jumlah tanggungan'),
            $teks('alasan')
        );
    }

    /** @return array<string, int|string> */
    public function keArray(): array
    {
        return [
            'email' => $this->email,
            'no_hp' => $this->noHp,
            'semester' => $this->semester,
            'penghasilan_ortu' => $this->penghasilanOrtu,
            'tanggungan' => $this->tanggungan,
            'alasan' => $this->alasan,
        ];
    }
}
