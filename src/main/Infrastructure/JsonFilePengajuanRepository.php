<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Domain\Pengajuan;
use App\Domain\PengajuanRepository;
use App\Domain\StatusPengajuan;
use DateTimeImmutable;

final class JsonFilePengajuanRepository implements PengajuanRepository
{
    public function __construct(private string $path)
    {
    }

    public function simpan(Pengajuan $pengajuan): void
    {
        $data = $this->baca();
        $data[$pengajuan->id] = [
            'id' => $pengajuan->id,
            'nim' => $pengajuan->nim,
            'id_beasiswa' => $pengajuan->idBeasiswa,
            'tgl_ajuan' => $pengajuan->tglAjuan->format('Y-m-d'),
            'status' => $pengajuan->status->value,
            'catatan' => $pengajuan->catatan,
        ];

        if (!is_dir(dirname($this->path))) {
            mkdir(dirname($this->path), 0777, true);
        }
        file_put_contents($this->path, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
    }

    public function cariById(string $id): ?Pengajuan
    {
        $baris = $this->baca()[$id] ?? null;
        return $baris === null ? null : $this->ubah($baris);
    }

    public function semua(): array
    {
        return array_values(array_map(fn (array $r) => $this->ubah($r), $this->baca()));
    }

    public function cariByMahasiswaDanBeasiswa(string $nim, string $idBeasiswa): ?Pengajuan
    {
        foreach ($this->baca() as $r) {
            if ($r['nim'] === $nim && $r['id_beasiswa'] === $idBeasiswa) {
                return $this->ubah($r);
            }
        }
        return null;
    }

    /** @param array<string, mixed> $r */
    private function ubah(array $r): Pengajuan
    {
        return new Pengajuan(
            $r['id'],
            $r['nim'],
            $r['id_beasiswa'],
            new DateTimeImmutable($r['tgl_ajuan']),
            StatusPengajuan::from($r['status']),
            $r['catatan'] ?? null
        );
    }

    /** @return array<string, array<string, mixed>> */
    private function baca(): array
    {
        if (!is_file($this->path)) {
            return [];
        }
        $data = json_decode((string) file_get_contents($this->path), true);
        return is_array($data) ? $data : [];
    }
}
