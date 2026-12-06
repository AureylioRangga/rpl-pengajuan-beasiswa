const $ = id => document.getElementById(id);
const el = (tag, cls, text) => {
  const e = document.createElement(tag);
  if (cls) e.className = cls;
  if (text !== undefined) e.textContent = text;
  return e;
};
const tombol = (teks, cls, aksi) => {
  const b = el('button', 'btn ' + cls, teks);
  b.type = 'button';
  b.onclick = aksi;
  return b;
};
const WARNA = { DRAFT: 'b-warn', DIAJUKAN: 'b-info', TERVERIFIKASI: 'b-ok', DITOLAK: 'b-bad' };
const KOLOM = ['email', 'no_hp', 'semester', 'penghasilan_ortu', 'tanggungan', 'alasan'];
const rupiah = n => 'Rp ' + Number(n).toLocaleString('id-ID');
const ukuran = n => n < 1024 * 1024 ? Math.ceil(n / 1024) + ' KB' : (n / 1024 / 1024).toFixed(1) + ' MB';

let user = null, katalog = [], data = [], jenis = [], maks = 0;
let aktif = null; // { beasiswa, pengajuan } yang sedang dikerjakan di wizard
let timerToast;

async function api(metode, url, isi) {
  const opsi = { method: metode };
  if (isi instanceof FormData) {
    opsi.body = isi;
  } else if (isi) {
    opsi.headers = { 'Content-Type': 'application/json' };
    opsi.body = JSON.stringify(isi);
  }
  try {
    const r = await fetch(url, opsi);
    let json;
    try { json = await r.json(); } catch (e) { json = { error: 'Server membalas bukan JSON' }; }
    if (r.status === 401 && user) keluarLokal();
    return { ok: r.ok, status: r.status, data: json };
  } catch (e) {
    return { ok: false, status: 0, data: { error: 'Server tidak terhubung' } };
  }
}

function toast(pesan, ok) {
  const t = $('toast');
  t.textContent = pesan;
  t.className = 'toast ' + (ok ? 'ok' : 'bad');
  clearTimeout(timerToast);
  timerToast = setTimeout(() => { t.className = 'toast hidden'; }, 3500);
}

function layar(nama) {
  $('login').classList.toggle('hidden', nama !== 'login');
  $('app').classList.toggle('hidden', nama === 'login');
  $('beranda').classList.toggle('hidden', nama !== 'beranda');
  $('wizard').classList.toggle('hidden', nama !== 'wizard');
  window.scrollTo(0, 0);
}

function keluarLokal() {
  user = null;
  aktif = null;
  ['detail', 'akun'].forEach(id => { if ($(id).open) $(id).close(); });
  layar('login');
}

async function muat() {
  const [b, p, j] = await Promise.all([
    api('GET', '/api/v1/beasiswa'),
    api('GET', '/api/v1/pengajuan'),
    api('GET', '/api/v1/jenis-berkas'),
  ]);
  if (!user) return;
  katalog = b.ok ? b.data.data : [];
  data = p.ok ? p.data.data : [];
  jenis = j.ok ? j.data.data : [];
  maks = j.ok ? j.data.maks_ukuran : 0;
  gambar();
}

async function masukAplikasi() {
  const mhs = user.peran === 'mahasiswa';
  tampilProfil();
  $('btnProfil').classList.toggle('hidden', !mhs);
  $('secBs').classList.toggle('hidden', !mhs);
  $('jRiwayat').textContent = mhs ? 'Riwayat pengajuan saya' : 'Antrean dan riwayat verifikasi';
  const f = $('flt');
  f.textContent = '';
  f.add(new Option('Semua status', ''));
  (mhs ? ['DRAFT'] : []).concat('DIAJUKAN', 'TERVERIFIKASI', 'DITOLAK').forEach(s => f.add(new Option(s, s)));
  layar('beranda');
  await muat();
}

function tampilProfil() {
  $('uNama').textContent = user.nama;
  $('uPeran').textContent = user.peran === 'mahasiswa'
    ? 'Mahasiswa · NIM ' + user.nim + ' · IPK ' + user.ipk.toFixed(2)
    : 'Verifikator';
}

function bukaAkun(baru) {
  $('fAkun').reset();
  $('fAkun').dataset.baru = baru ? '1' : '';
  $('aJudul').textContent = baru ? 'Daftar akun mahasiswa' : 'Ubah profil';
  $('aSimpan').textContent = baru ? 'Daftar dan masuk' : 'Simpan perubahan';
  $('aNim').disabled = !baru;
  $('aKotakSandi').classList.toggle('hidden', !baru);
  $('aSandi').required = baru;
  if (!baru) {
    $('aNim').value = user.nim;
    $('aNama').value = user.nama;
    $('aIpk').value = user.ipk.toFixed(2);
  }
  $('errAkun').textContent = '';
  $('akun').showModal();
}

function gambar() {
  const mhs = user.peran === 'mahasiswa';
  const hitung = s => data.filter(d => d.status === s).length;
  const kotak = $('stats');
  kotak.textContent = '';
  [
    ['Total pengajuan', data.length],
    mhs ? ['Draf', hitung('DRAFT')] : ['Menunggu verifikasi', hitung('DIAJUKAN')],
    mhs ? ['Diajukan', hitung('DIAJUKAN')] : null,
    ['Terverifikasi', hitung('TERVERIFIKASI')],
    ['Ditolak', hitung('DITOLAK')],
  ].filter(Boolean).forEach(([label, n]) => {
    const c = el('div', 'card');
    c.append(el('b', '', String(n)), el('span', 'mu small', label));
    kotak.append(c);
  });
  if (mhs) gambarProgram();
  gambarRiwayat();
}

function gambarProgram() {
  const grid = $('gridBs');
  grid.textContent = '';
  katalog.forEach(b => {
    const p = data.find(d => d.id_beasiswa === b.id);
    const layak = user.ipk >= b.min_ipk;
    let teks = 'Isi formulir', ket = 'Kamu memenuhi syarat.', bisa = true, aksi = () => bukaWizard(b, p);
    if (p && p.status !== 'DRAFT') {
      teks = 'Lihat pengajuan';
      ket = 'Sudah diajukan · ' + p.status;
      aksi = () => bukaDetail(p);
    } else if (!b.aktif) {
      teks = 'Periode ditutup'; ket = 'Pendaftaran tidak tersedia.'; bisa = false;
    } else if (!layak) {
      teks = 'IPK belum memenuhi'; ket = 'IPK kamu ' + user.ipk.toFixed(2) + '.'; bisa = false;
    } else if (p) {
      teks = 'Lanjutkan draf'; ket = 'Draf tersimpan, belum dikirim.';
    }
    const c = el('div', 'card bs');
    const t = tombol(teks, bisa ? 'gold' : '', aksi);
    t.disabled = !bisa;
    c.append(
      el('span', 'tag ' + (b.aktif ? 'b-ok' : 'b-mute'), b.aktif ? 'Dibuka' : 'Ditutup'),
      el('h3', '', b.nama),
      el('p', 'mu', 'IPK minimal ' + b.min_ipk.toFixed(2)),
      el('p', 'mu small', 'Periode ' + b.tgl_buka + ' s.d. ' + b.tgl_tutup),
      el('p', 'small ket', ket),
      t
    );
    grid.append(c);
  });
}

function gambarRiwayat() {
  const saring = $('flt').value, box = $('riwayat');
  box.textContent = '';
  const daftar = data.filter(d => !saring || d.status === saring).reverse();
  if (!daftar.length) {
    box.append(el('p', 'mu', 'Belum ada pengajuan.'));
    return;
  }
  daftar.forEach(d => {
    const baris = el('div', 'row'), info = el('div', 'grow');
    const siapa = user.peran === 'mahasiswa' ? d.id : (d.nama_mahasiswa || d.nim) + ' · ' + d.nim;
    info.append(el('strong', '', d.nama_beasiswa), el('div', 'mu small', siapa + ' · ' + d.tgl_ajuan));
    if (d.catatan) info.append(el('div', 'small warn', 'Catatan: ' + d.catatan));
    const label = user.peran === 'verifikator' && d.status === 'DIAJUKAN' ? 'Periksa' : 'Detail';
    const b = katalog.find(x => x.id === d.id_beasiswa);
    const lanjut = d.status === 'DRAFT' && b && b.aktif;
    baris.append(
      info,
      el('span', 'tag ' + (WARNA[d.status] || 'b-info'), d.status),
      tombol(lanjut ? 'Lanjutkan' : label, 'small', () => lanjut ? bukaWizard(b, d) : bukaDetail(d))
    );
    box.append(baris);
  });
}

function daftarData(d) {
  const f = d.formulir, dl = el('dl', 'data');
  const baris = [['Nama', d.nama_mahasiswa], ['NIM', d.nim], ['IPK', d.ipk === null ? '-' : d.ipk.toFixed(2)]];
  if (f) {
    baris.push(
      ['Email', f.email], ['Nomor HP', f.no_hp], ['Semester', f.semester],
      ['Penghasilan orang tua', rupiah(f.penghasilan_ortu)], ['Tanggungan', f.tanggungan + ' orang'],
      ['Alasan', f.alasan]
    );
  }
  baris.forEach(([k, v]) => dl.append(el('dt', '', k), el('dd', '', String(v))));
  return dl;
}

const urlBerkas = (id, j) => '/api/v1/pengajuan/' + id + '/berkas/' + j;

function tautanLihat(id, j) {
  const a = el('a', 'btn small', 'Lihat');
  a.href = urlBerkas(id, j);
  a.target = '_blank';
  a.rel = 'noopener';
  return a;
}

function daftarLampiran(d) {
  const box = el('div');
  box.append(el('h3', '', 'Berkas persyaratan'));
  if (!d.berkas.length) box.append(el('p', 'mu', 'Tidak ada berkas.'));
  d.berkas.forEach(b => {
    const r = el('div', 'row'), i = el('div', 'grow');
    i.append(el('strong', '', b.label), el('div', 'mu small', b.nama + ' · ' + ukuran(b.ukuran)));
    r.append(i, tautanLihat(d.id, b.jenis));
    box.append(r);
  });
  return box;
}

function jejak(status) {
  const akhir = status === 'DITOLAK' ? 'DITOLAK' : 'TERVERIFIKASI';
  const urut = ['DRAFT', 'DIAJUKAN', akhir];
  const posisi = urut.indexOf(status);
  const ol = el('ol', 'jejak');
  urut.forEach((s, i) => ol.append(el('li', 'tag ' + (i <= posisi ? WARNA[s] : 'b-mute'), (i + 1) + '. ' + s)));
  return ol;
}

function bukaDetail(d) {
  $('dJudul').textContent = d.nama_beasiswa;
  const isi = $('dIsi');
  isi.textContent = '';
  isi.append(jejak(d.status));
  if (d.catatan) isi.append(el('p', 'warn', 'Catatan verifikator: ' + d.catatan));
  isi.append(daftarData(d), daftarLampiran(d));
  if (user.peran === 'verifikator' && d.status === 'DIAJUKAN') {
    const w = el('div', 'putus'), a = el('textarea', 'inp'), salah = el('div', 'err');
    a.rows = 2;
    a.placeholder = 'Alasan (wajib diisi jika ditolak)';
    const putus = async hasil => {
      const r = await api('PUT', '/api/v1/pengajuan/' + d.id + '/verifikasi', { hasil, alasan: a.value.trim() });
      if (!r.ok) { salah.textContent = r.data.error; return; }
      $('detail').close();
      toast('Status menjadi ' + r.data.status, true);
      await muat();
    };
    const aksi = el('div', 'aksi');
    aksi.append(tombol('Tolak', 't', () => putus('tolak')), tombol('Setujui', 's', () => putus('setuju')));
    const pesan = 'Cocokkan IPK dengan transkrip sebelum menyetujui.';
    w.append(el('label', '', 'Keputusan verifikasi'), el('p', 'small warn', pesan), a, salah, aksi);
    isi.append(w);
  }
  if (user.peran === 'verifikator') {
    const w = el('div', 'putus aksi'), salah = el('div', 'err');
    const hapus = tombol('Hapus pengajuan', 't small', async () => {
      if (!confirm('Hapus pengajuan ini beserta berkasnya? Mahasiswa dapat mengajukan ulang.')) return;
      const r = await api('DELETE', '/api/v1/pengajuan/' + d.id);
      if (!r.ok) { salah.textContent = r.data.error; return; }
      $('detail').close();
      toast(r.data.pesan, true);
      await muat();
    });
    w.append(el('span', 'mu small', 'Hapus agar mahasiswa bisa mengisi ulang.'), hapus);
    isi.append(w, salah);
  }
  $('detail').showModal();
}

function bukaWizard(beasiswa, pengajuan) {
  aktif = { beasiswa, pengajuan: pengajuan || null };
  $('wJudul').textContent = 'Pengajuan ' + beasiswa.nama;
  $('fForm').reset();
  $('fNama').value = user.nama;
  $('fNim').value = user.nim;
  $('fIpk').value = user.ipk.toFixed(2);
  if (pengajuan && pengajuan.formulir) KOLOM.forEach(k => { $(k).value = pengajuan.formulir[k]; });
  hitungAlasan();
  layar('wizard');
  langkah(pengajuan && pengajuan.formulir ? 2 : 1);
}

function langkah(n) {
  [...$('langkah').children].forEach((li, i) => {
    li.className = i + 1 === n ? 'aktif' : (i + 1 < n ? 'lewat' : '');
  });
  ['fForm', 'pBerkas', 'pPeriksa'].forEach((id, i) => $(id).classList.toggle('hidden', i + 1 !== n));
  ['errForm', 'errBerkas', 'errKirim'].forEach(id => { $(id).textContent = ''; });
  if (n === 2) gambarBerkas();
  if (n === 3) gambarRingkasan();
  window.scrollTo(0, 0);
}

function gambarBerkas() {
  const p = aktif.pengajuan, box = $('daftarBerkas');
  box.textContent = '';
  jenis.forEach(j => {
    const ada = p.berkas.find(b => b.jenis === j.jenis);
    const r = el('div', 'row'), i = el('div', 'grow');
    i.append(
      el('strong', '', j.label + (j.wajib ? ' *' : ' (opsional)')),
      el('div', 'small ' + (ada ? 'mu' : 'warn'), ada ? ada.nama + ' · ' + ukuran(ada.ukuran) : 'Belum diunggah')
    );
    const input = el('input', 'hidden');
    input.type = 'file';
    input.accept = '.pdf,.jpg,.jpeg,.png';
    input.dataset.jenis = j.jenis;
    input.onchange = () => unggah(j.jenis, input.files[0]);
    r.append(i, el('span', 'tag ' + (ada ? 'b-ok' : 'b-mute'), ada ? 'Terunggah' : 'Kosong'));
    if (ada) r.append(tautanLihat(p.id, j.jenis), tombol('Hapus', 'small t', () => hapusBerkas(j.jenis)));
    r.append(tombol(ada ? 'Ganti' : 'Pilih berkas', 'small', () => input.click()), input);
    box.append(r);
  });
  $('btnPeriksa').disabled = jenis.some(j => j.wajib && !p.berkas.some(b => b.jenis === j.jenis));
}

async function unggah(j, file) {
  if (!file) return;
  if (file.size > maks) { $('errBerkas').textContent = 'Ukuran berkas maksimal 2 MB'; return; }
  const isi = new FormData();
  isi.append('jenis', j);
  isi.append('file', file);
  await ubahBerkas(api('POST', '/api/v1/pengajuan/' + aktif.pengajuan.id + '/berkas', isi), 'Berkas terunggah');
}

async function hapusBerkas(j) {
  await ubahBerkas(api('DELETE', urlBerkas(aktif.pengajuan.id, j)), 'Berkas dihapus');
}

async function ubahBerkas(permintaan, pesan) {
  const r = await permintaan;
  if (!aktif) return;
  if (!r.ok) { gambarBerkas(); $('errBerkas').textContent = r.data.error; return; }
  aktif.pengajuan = r.data;
  $('errBerkas').textContent = '';
  gambarBerkas();
  toast(pesan, true);
}

function gambarRingkasan() {
  const box = $('ringkasan');
  box.textContent = '';
  box.append(daftarData(aktif.pengajuan), daftarLampiran(aktif.pengajuan));
  $('setuju').checked = false;
  $('btnKirim').disabled = true;
}

function hitungAlasan() {
  const n = $('alasan').value.trim().length;
  $('hitung').textContent = n + ' karakter (minimal 30)';
}

$('fForm').onsubmit = async e => {
  e.preventDefault();
  const isi = { id_beasiswa: aktif.beasiswa.id, nama: $('fNama').value.trim(), ipk: $('fIpk').value };
  KOLOM.forEach(k => { isi[k] = $(k).value.trim(); });
  const r = await api('POST', '/api/v1/pengajuan', isi);
  if (!aktif) return;
  if (!r.ok) { $('errForm').textContent = r.data.error; return; }
  aktif.pengajuan = r.data;
  user.nama = r.data.nama_mahasiswa;
  user.ipk = r.data.ipk;
  tampilProfil();
  toast('Draf formulir tersimpan', true);
  langkah(2);
};
$('alasan').oninput = hitungAlasan;
$('btnPeriksa').onclick = () => langkah(3);
$('setuju').onchange = () => { $('btnKirim').disabled = !$('setuju').checked; };
$('btnKirim').onclick = async () => {
  $('btnKirim').disabled = true;
  const r = await api('POST', '/api/v1/pengajuan/' + aktif.pengajuan.id + '/kirim');
  if (!aktif) return;
  if (!r.ok) { $('errKirim').textContent = r.data.error; $('btnKirim').disabled = false; return; }
  aktif = null;
  layar('beranda');
  await muat();
  toast('Pengajuan terkirim: ' + r.data.id, true);
};
document.querySelectorAll('[data-ke]').forEach(b => { b.onclick = () => langkah(Number(b.dataset.ke)); });
$('btnKembali').onclick = async () => { aktif = null; layar('beranda'); await muat(); };
$('btnDaftar').onclick = () => bukaAkun(true);
$('btnProfil').onclick = () => bukaAkun(false);
$('aTutup').onclick = () => $('akun').close();
$('fAkun').onsubmit = async e => {
  e.preventDefault();
  const baru = $('fAkun').dataset.baru === '1';
  const isi = { nama: $('aNama').value.trim(), ipk: $('aIpk').value };
  if (baru) Object.assign(isi, { nim: $('aNim').value.trim(), sandi: $('aSandi').value });
  const r = await api(baru ? 'POST' : 'PUT', baru ? '/api/v1/daftar' : '/api/v1/saya', isi);
  if (!r.ok) { $('errAkun').textContent = r.data.error; return; }
  $('akun').close();
  user = r.data;
  if (baru) {
    await masukAplikasi();
  } else {
    tampilProfil();
    await muat();
  }
  toast(baru ? 'Akun berhasil dibuat' : 'Profil diperbarui', true);
};
$('dTutup').onclick = () => $('detail').close();
$('flt').onchange = gambarRiwayat;
$('fLogin').onsubmit = async e => {
  e.preventDefault();
  const r = await api('POST', '/api/v1/login', { nim: $('nim').value.trim(), sandi: $('sandi').value });
  if (!r.ok) { $('errLogin').textContent = r.data.error || 'Gagal masuk'; return; }
  $('errLogin').textContent = '';
  $('sandi').value = '';
  user = r.data;
  await masukAplikasi();
  toast('Selamat datang, ' + user.nama, true);
};
$('btnKeluar').onclick = async () => {
  await api('POST', '/api/v1/logout');
  keluarLokal();
  toast('Anda sudah keluar', true);
};
document.querySelectorAll('[data-nim]').forEach(b => {
  b.onclick = () => { $('nim').value = b.dataset.nim; $('sandi').value = b.dataset.sandi; };
});

(async () => {
  const r = await api('GET', '/api/v1/saya');
  if (r.ok) { user = r.data; await masukAplikasi(); } else layar('login');
})();
