<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Domain\Berkas;
use App\Domain\DataFormulir;
use App\Domain\JenisBerkas;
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
            'nama_pemohon' => $pengajuan->namaPemohon,
            'ipk_pemohon' => $pengajuan->ipkPemohon,
            'formulir' => $pengajuan->formulir?->keArray(),
            'berkas' => array_map(fn (Berkas $b) => [
                'jenis' => $b->jenis->value,
                'nama_asli' => $b->namaAsli,
                'nama_simpan' => $b->namaSimpan,
                'mime' => $b->mime,
                'ukuran' => $b->ukuran,
            ], $pengajuan->semuaBerkas()),
        ];

        $this->tulis($data);
    }

    public function hapus(string $id): void
    {
        $data = $this->baca();
        unset($data[$id]);
        $this->tulis($data);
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
        $berkas = [];
        foreach ($r['berkas'] ?? [] as $b) {
            $berkas[$b['jenis']] = new Berkas(
                JenisBerkas::from($b['jenis']),
                $b['nama_asli'],
                $b['nama_simpan'],
                $b['mime'],
                $b['ukuran']
            );
        }

        return new Pengajuan(
            $r['id'],
            $r['nim'],
            $r['id_beasiswa'],
            new DateTimeImmutable($r['tgl_ajuan']),
            StatusPengajuan::from($r['status']),
            $r['catatan'] ?? null,
            isset($r['formulir']) ? DataFormulir::dariArray($r['formulir']) : null,
            $berkas,
            $r['nama_pemohon'] ?? null,
            isset($r['ipk_pemohon']) ? (float) $r['ipk_pemohon'] : null
        );
    }

    /** @param array<string, array<string, mixed>> $data */
    private function tulis(array $data): void
    {
        if (!is_dir(dirname($this->path))) {
            mkdir(dirname($this->path), 0777, true);
        }
        file_put_contents($this->path, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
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
