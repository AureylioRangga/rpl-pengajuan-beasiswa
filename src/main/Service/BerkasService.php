<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Berkas;
use App\Domain\JenisBerkas;
use App\Domain\Pengajuan;
use App\Domain\PengajuanRepository;
use App\Domain\PenyimpananBerkas;
use App\Domain\StatusPengajuan;
use DomainException;

final class BerkasService
{
    public const MAKS_UKURAN = 2 * 1024 * 1024;

    /** Ekstensi yang diizinkan beserta tipe MIME dan byte pembuka isinya. */
    private const TIPE = [
        'pdf' => ['application/pdf', '%PDF-'],
        'jpg' => ['image/jpeg', "\xFF\xD8\xFF"],
        'jpeg' => ['image/jpeg', "\xFF\xD8\xFF"],
        'png' => ['image/png', "\x89PNG\r\n\x1A\n"],
    ];

    public function __construct(
        private PengajuanRepository $repo,
        private PenyimpananBerkas $penyimpanan,
        private PengajuanService $pengajuan
    ) {
    }

    public function unggah(string $id, string $nim, JenisBerkas $jenis, string $namaAsli, string $isi): Pengajuan
    {
        $p = $this->pengajuan->milik($id, $nim);
        $ekstensi = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));
        if (!isset(self::TIPE[$ekstensi])) {
            throw new DomainException('Tipe berkas harus PDF, JPG, atau PNG');
        }
        if ($isi === '') {
            throw new DomainException('Berkas kosong');
        }
        if (strlen($isi) > self::MAKS_UKURAN) {
            throw new DomainException('Ukuran berkas maksimal 2 MB');
        }
        [$mime, $pembuka] = self::TIPE[$ekstensi];
        if (!str_starts_with($isi, $pembuka)) {
            throw new DomainException('Isi berkas tidak sesuai dengan ekstensinya');
        }

        // Nama simpan dibuat sistem agar nama dari pengguna tidak pernah menjadi path.
        $namaSimpan = $p->id . '-' . $jenis->value . '-' . bin2hex(random_bytes(4)) . '.' . $ekstensi;
        $lama = $p->berkasJenis($jenis);
        $p->lampirkan(new Berkas($jenis, basename($namaAsli), $namaSimpan, $mime, strlen($isi)));
        $this->penyimpanan->simpan($namaSimpan, $isi);
        $this->repo->simpan($p);
        if ($lama !== null) {
            $this->penyimpanan->hapus($lama->namaSimpan);
        }

        return $p;
    }

    public function hapus(string $id, string $nim, JenisBerkas $jenis): Pengajuan
    {
        $p = $this->pengajuan->milik($id, $nim);
        $lama = $p->berkasJenis($jenis);
        $p->lepas($jenis);
        $this->repo->simpan($p);
        if ($lama !== null) {
            $this->penyimpanan->hapus($lama->namaSimpan);
        }

        return $p;
    }

    /** Menghapus pengajuan beserta berkasnya agar mahasiswa dapat mengajukan ulang. */
    public function hapusPengajuan(string $id): void
    {
        $p = $this->pengajuan->lihatStatus($id);
        if ($p->status === StatusPengajuan::DRAFT) {
            throw new DomainException('Draf milik mahasiswa tidak dapat dihapus verifikator');
        }
        $this->repo->hapus($p->id);
        foreach ($p->semuaBerkas() as $berkas) {
            $this->penyimpanan->hapus($berkas->namaSimpan);
        }
    }

    /** @return array{Berkas, string} */
    public function ambil(Pengajuan $p, JenisBerkas $jenis): array
    {
        $berkas = $p->berkasJenis($jenis);
        $isi = $berkas === null ? null : $this->penyimpanan->ambil($berkas->namaSimpan);
        if ($berkas === null || $isi === null) {
            throw new DomainException('Berkas tidak ditemukan');
        }
        return [$berkas, $isi];
    }
}
