<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;
use DomainException;

final class Pengajuan
{
    /** @param array<string, Berkas> $berkas dikunci dengan nilai JenisBerkas */
    public function __construct(
        public readonly string $id,
        public readonly string $nim,
        public readonly string $idBeasiswa,
        public DateTimeImmutable $tglAjuan,
        public StatusPengajuan $status = StatusPengajuan::DRAFT,
        public ?string $catatan = null,
        public ?DataFormulir $formulir = null,
        private array $berkas = [],
        public ?string $namaPemohon = null,
        public ?float $ipkPemohon = null
    ) {
    }

    public function isiFormulir(DataFormulir $formulir): void
    {
        $this->pastikanDraft();
        $this->formulir = $formulir;
    }

    /** Nama dan IPK disalin agar perubahan profil tidak mengubah pengajuan yang sudah dikirim. */
    public function catatPemohon(Mahasiswa $mhs): void
    {
        $this->pastikanDraft();
        $this->namaPemohon = $mhs->nama;
        $this->ipkPemohon = $mhs->ipk;
    }

    public function lampirkan(Berkas $berkas): void
    {
        $this->pastikanDraft();
        $this->berkas[$berkas->jenis->value] = $berkas;
    }

    public function lepas(JenisBerkas $jenis): void
    {
        $this->pastikanDraft();
        unset($this->berkas[$jenis->value]);
    }

    public function berkasJenis(JenisBerkas $jenis): ?Berkas
    {
        return $this->berkas[$jenis->value] ?? null;
    }

    /** @return Berkas[] */
    public function semuaBerkas(): array
    {
        return array_values($this->berkas);
    }

    /** @return JenisBerkas[] */
    public function berkasKurang(): array
    {
        return array_values(array_filter(
            JenisBerkas::cases(),
            fn (JenisBerkas $j) => $j->wajib() && !isset($this->berkas[$j->value])
        ));
    }

    public function kirim(DateTimeImmutable $sekarang): void
    {
        $this->pastikanDraft();
        if ($this->formulir === null) {
            throw new DomainException('Formulir pengajuan belum diisi');
        }
        $kurang = $this->berkasKurang();
        if ($kurang !== []) {
            $nama = implode(', ', array_map(fn (JenisBerkas $j) => $j->label(), $kurang));
            throw new DomainException('Berkas wajib belum lengkap: ' . $nama);
        }
        $this->status = StatusPengajuan::DIAJUKAN;
        $this->tglAjuan = $sekarang;
    }

    public function setujui(): void
    {
        $this->pastikanDiajukan();
        $this->status = StatusPengajuan::TERVERIFIKASI;
    }

    public function tolak(string $alasan): void
    {
        $this->pastikanDiajukan();
        if (trim($alasan) === '') {
            throw new DomainException('Alasan penolakan wajib diisi');
        }
        $this->status = StatusPengajuan::DITOLAK;
        $this->catatan = trim($alasan);
    }

    private function pastikanDraft(): void
    {
        if ($this->status !== StatusPengajuan::DRAFT) {
            throw new DomainException('Pengajuan yang sudah dikirim tidak dapat diubah');
        }
    }

    private function pastikanDiajukan(): void
    {
        if ($this->status !== StatusPengajuan::DIAJUKAN) {
            throw new DomainException('Hanya pengajuan berstatus DIAJUKAN yang dapat diverifikasi');
        }
    }
}
