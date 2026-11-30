"""Jalankan: python docs/diagram/sumber/buat.py  (butuh Microsoft Edge untuk PNG)"""
import pathlib
import re
import subprocess
import sys
import tempfile

from erd import erds
from mesin import activity, sequence

OUT = pathlib.Path(__file__).resolve().parent.parent
EDGE = r'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe'
A, C, M, S = 'aksi', 'cek', 'mulai', 'selesai'

# ------------------------------------------------------------------ ACTIVITY
acts = [
    ('activity-1-login', activity('Activity Login', 'Admin / Pemilik / Guru / Murid', [
        ('m', 0, 0, M, ''), ('a', 0, 1, A, 'Membuka halaman login'), ('b', 1, 1, A, 'Menampilkan halaman login'),
        ('c', 0, 3, A, 'Memasukkan email dan kata sandi'), ('d', 1, 4, A, 'Memeriksa email dan kata sandi'),
        ('e', 1, 5, C, 'Data cocok?'), ('f', 2, 5, A, 'Menampilkan pesan email atau kata sandi salah'),
        ('g', 1, 6, C, 'Akun active?'), ('h', 2, 6, A, 'Menampilkan pesan akun dinonaktifkan'),
        ('i', 1, 7, A, 'Membuat sesi dan memeriksa role'), ('j', 1, 8, A, 'Menampilkan halaman awal sesuai role'), ('s', 1, 9, S, ''),
    ], [('m', 'a', '', ''), ('a', 'b', '', ''), ('b', 'c', '', ''), ('c', 'd', '', ''), ('d', 'e', '', ''), ('e', 'f', 'Tidak', ''),
        ('f', 'c', '', 'ulang'), ('e', 'g', 'Ya', ''), ('g', 'h', 'Tidak', ''), ('h', 's', '', 'gabung'), ('g', 'i', 'Ya', ''), ('i', 'j', '', ''), ('j', 's', '', '')])),

    ('activity-2-kelola-murid', activity('Activity Kelola Murid', 'Admin / Pemilik', [
        ('m', 0, 0, M, ''), ('a', 0, 1, A, 'Memilih menu Data Murid'), ('b', 1, 1, A, 'Menampilkan daftar murid'),
        ('c', 0, 2, A, 'Memilih tambah atau edit murid'), ('d', 1, 2, A, 'Menampilkan formulir data murid'),
        ('e', 0, 4, A, 'Mengisi data murid atau mengubah status menjadi active / inactive'), ('f', 1, 5, A, 'Memvalidasi data murid'),
        ('g', 1, 6, C, 'Data valid?'), ('h', 2, 6, A, 'Menampilkan pesan kesalahan'),
        ('i', 1, 7, A, 'Menyimpan data murid'), ('j', 1, 8, C, 'Murid baru?'), ('k', 2, 8, A, 'Memberi nilai awal C5 = 1'),
        ('l', 1, 9, A, 'Menampilkan pesan berhasil'), ('s', 1, 10, S, ''),
    ], [('m', 'a', '', ''), ('a', 'b', '', ''), ('b', 'c', '', ''), ('c', 'd', '', ''), ('d', 'e', '', ''), ('e', 'f', '', ''), ('f', 'g', '', ''),
        ('g', 'h', 'Tidak', ''), ('h', 'e', '', 'ulang'), ('g', 'i', 'Ya', ''), ('i', 'j', '', ''), ('j', 'k', 'Ya', ''), ('j', 'l', 'Tidak', ''),
        ('k', 'l', '', 'gabung'), ('l', 's', '', '')])),

    ('activity-3-input-nilai-c1-c2-c4', activity('Activity Input C1 C2 C4', 'Admin / Pemilik', [
        ('m', 0, 0, M, ''), ('a', 0, 1, A, 'Memilih menu Nilai Evaluasi lalu Input Nilai'), ('b', 1, 1, A, 'Mengambil data murid active, kriteria, dan nilai tersimpan'),
        ('c', 1, 2, A, 'Menampilkan formulir nilai (C3 dan C5 terkunci)'),
        ('e', 0, 4, A, 'Memilih murid dan nilai C1, C2, C4 (skala 1–5)'), ('f', 1, 5, A, 'Memvalidasi nilai'),
        ('g', 1, 6, C, 'Nilai 1–5?'), ('h', 2, 6, A, 'Menampilkan pesan kesalahan'),
        ('i', 1, 7, A, 'Menyimpan nilai C1, C2, dan C4'), ('l', 1, 8, A, 'Menampilkan daftar nilai dan pesan berhasil'), ('s', 1, 9, S, ''),
    ], [('m', 'a', '', ''), ('a', 'b', '', ''), ('b', 'c', '', ''), ('c', 'e', '', ''), ('e', 'f', '', ''), ('f', 'g', '', ''), ('g', 'h', 'Tidak', ''),
        ('h', 'e', '', 'ulang'), ('g', 'i', 'Ya', ''), ('i', 'l', '', ''), ('l', 's', '', '')])),

    ('activity-4-input-nilai-c3', activity('Activity Input C3', 'Guru', [
        ('m', 0, 0, M, ''), ('a', 0, 1, A, 'Memilih menu Input Nilai C3'), ('b', 1, 1, A, 'Menampilkan daftar murid active dan 5 indikator'),
        ('e', 0, 3, A, 'Mengisi nilai indikator (1–100) tiap murid'), ('f', 1, 4, A, 'Memvalidasi nilai indikator'),
        ('g', 1, 5, C, 'Nilai 1–100?'), ('h', 2, 5, A, 'Menampilkan pesan kesalahan'),
        ('i', 1, 6, A, 'Menghitung rata-rata indikator tiap murid yang diisi'), ('j', 1, 7, A, 'Mengonversi rata-rata ke skala 1–5'),
        ('k', 1, 8, A, 'Menyimpan nilai C3 dan rinciannya'), ('l', 1, 9, A, 'Menampilkan daftar nilai dan pesan berhasil'), ('s', 1, 10, S, ''),
    ], [('m', 'a', '', ''), ('a', 'b', '', ''), ('b', 'e', '', ''), ('e', 'f', '', ''), ('f', 'g', '', ''), ('g', 'h', 'Tidak', ''), ('h', 'e', '', 'ulang'),
        ('g', 'i', 'Ya', ''), ('i', 'j', '', ''), ('j', 'k', '', ''), ('k', 'l', '', ''), ('l', 's', '', '')])),

    ('activity-5-kirim-bukti-c5', activity('Activity Kirim Bukti C5', 'Murid', [
        ('m', 0, 0, M, ''), ('a', 0, 1, A, 'Memilih menu Bukti Prestasi lalu Kirim Bukti'), ('b', 1, 1, C, 'Murid active?'),
        ('x', 2, 1, A, 'Menampilkan akses ditolak'), ('sx', 2, 2, S, ''), ('d', 1, 2, A, 'Menampilkan formulir bukti prestasi'),
        ('e', 0, 4, A, 'Mengisi data acara, memilih tingkat keikutsertaan dan jenis bukti'), ('e2', 0, 5, A, 'Mengunggah sertifikat, foto, atau video'),
        ('f', 1, 6, A, 'Memvalidasi data, format, dan ukuran berkas (maks. 35 MB)'),
        ('g', 1, 7, C, 'Data valid?'), ('h', 2, 7, A, 'Menampilkan pesan kesalahan'),
        ('i', 1, 8, A, 'Menyimpan berkas dan data bukti berstatus menunggu'), ('l', 1, 9, A, 'Menampilkan riwayat bukti dan pesan berhasil'), ('s', 1, 10, S, ''),
    ], [('m', 'a', '', ''), ('a', 'b', '', ''), ('b', 'x', 'Tidak', ''), ('x', 'sx', '', ''), ('b', 'd', 'Ya', ''), ('d', 'e', '', ''), ('e', 'e2', '', ''), ('e2', 'f', '', ''),
        ('f', 'g', '', ''), ('g', 'h', 'Tidak', ''), ('h', 'e', '', 'ulang'), ('g', 'i', 'Ya', ''), ('i', 'l', '', ''), ('l', 's', '', '')])),

    ('activity-6-verifikasi-bukti-c5', activity('Activity Verifikasi Bukti C5', 'Admin', [
        ('m', 0, 0, M, ''), ('a', 0, 1, A, 'Memilih menu Bukti Prestasi C5'), ('b', 1, 1, A, 'Menampilkan daftar bukti yang menunggu'),
        ('c', 0, 2, A, 'Memilih bukti yang akan diperiksa'), ('d', 1, 2, A, 'Menampilkan berkas dan keterangan bukti'),
        ('e', 0, 4, A, 'Mencocokkan bukti dengan tingkat keikutsertaan'), ('f', 0, 5, A, 'Menyetujui dengan kategori, atau menolak dengan catatan'),
        ('g', 1, 6, A, 'Memvalidasi keputusan'), ('v', 1, 7, C, 'Versi bukti masih sama?'), ('w', 2, 7, A, 'Menampilkan pesan periksa versi terbaru'),
        ('k', 1, 8, C, 'Disetujui?'), ('i', 1, 9, A, 'Menyimpan status disetujui dan kategori'), ('t', 2, 8, A, 'Menyimpan status ditolak dan catatan'),
        ('j', 1, 10, A, 'Menghitung ulang nilai C5 (tingkat tertinggi atau 1)'), ('l', 1, 11, A, 'Menampilkan pesan hasil pemeriksaan'), ('s', 1, 12, S, ''),
    ], [('m', 'a', '', ''), ('a', 'b', '', ''), ('b', 'c', '', ''), ('c', 'd', '', ''), ('d', 'e', '', ''), ('e', 'f', '', ''), ('f', 'g', '', ''), ('g', 'v', '', ''),
        ('v', 'w', 'Tidak', ''), ('w', 'e', '', 'ulang'), ('v', 'k', 'Ya', ''), ('k', 'i', 'Ya', ''), ('k', 't', 'Tidak', ''), ('t', 'j', '', 'gabung'),
        ('i', 'j', '', ''), ('j', 'l', '', ''), ('l', 's', '', '')])),

    ('activity-7-perankingan', activity('Activity Perankingan', 'Admin / Pemilik / Guru', [
        ('m', 0, 0, M, ''), ('a', 0, 1, A, 'Memilih menu Perankingan'), ('b', 1, 1, A, 'Mengambil bobot kriteria dan nilai murid active'),
        ('c', 1, 2, A, 'Mengelompokkan murid per instrumen'), ('d', 1, 3, C, 'Nilai C1–C5 lengkap?'), ('x', 2, 3, A, 'Menandai murid belum dapat dihitung'),
        ('e', 1, 4, A, 'SAW: normalisasi matriks keputusan (R)'), ('f', 1, 5, A, 'SAW: matriks terbobot (Y) dan skor SAW'),
        ('g', 1, 6, A, 'TOPSIS: solusi ideal positif (A+) dan negatif (A-)'), ('h', 1, 7, A, 'TOPSIS: jarak D+ dan D-'),
        ('i', 1, 8, A, 'TOPSIS: nilai preferensi (V) dan urutan peringkat'), ('j', 1, 9, A, 'Menampilkan peringkat tiap instrumen'),
        ('k', 0, 10, C, 'Cetak laporan?'), ('l', 1, 10, A, 'Menampilkan laporan 3 besar tiap instrumen'), ('s', 0, 11, S, ''),
        ('n', 0, 12, A, 'Mencetak atau menyimpan laporan sebagai PDF'), ('s2', 0, 13, S, ''),
    ], [('m', 'a', '', ''), ('a', 'b', '', ''), ('b', 'c', '', ''), ('c', 'd', '', ''), ('d', 'x', 'Tidak', ''), ('x', 'j', '', 'gabung'), ('d', 'e', 'Ya', ''),
        ('e', 'f', '', ''), ('f', 'g', '', ''), ('g', 'h', '', ''), ('h', 'i', '', ''), ('i', 'j', '', ''), ('j', 'k', '', ''), ('k', 'l', 'Ya', ''), ('k', 's', 'Tidak', ''),
        ('l', 'n', '', ''), ('n', 's2', '', '')])),
]

# ------------------------------------------------------------------ SEQUENCE
AK, BO, CO, EN = 'actor', 'boundary', 'control', 'entity'
seqs = [
    ('sequence-1-login', sequence('Sequence Login', [('a', AK, 'Pengguna'), ('v', BO, 'Halaman Login'), ('c', CO, 'AuthController'), ('m', EN, 'Pengguna')], [
        ('>', 'a', 'v', 'membuka halaman login'), ('>', 'a', 'v', 'mengisi email dan kata sandi'), ('>', 'v', 'c', 'login(request)'),
        ('self', 'c', 'c', 'validasi masukan'), ('>', 'c', 'm', 'mencocokkan email dan kata sandi'), ('<', 'm', 'c', 'hasil pencocokan'),
        ('alt', 'data tidak cocok'), ('<', 'c', 'v', 'pesan email atau kata sandi salah'), ('<', 'v', 'a', 'menampilkan pesan'),
        ('else', 'data cocok, akun inactive'), ('self', 'c', 'c', 'mengakhiri sesi'), ('<', 'c', 'v', 'pesan akun dinonaktifkan'), ('<', 'v', 'a', 'menampilkan pesan'),
        ('else', 'data cocok, akun active'), ('self', 'c', 'c', 'membuat sesi baru'), ('>', 'c', 'm', 'homeUrl()'), ('<', 'm', 'c', 'alamat sesuai role'), ('<', 'c', 'a', 'menampilkan halaman awal sesuai role'), ('end',)])),

    ('sequence-2-kelola-murid', sequence('Sequence Kelola Murid', [('a', AK, 'Admin / Pemilik'), ('v', BO, 'Halaman Data Murid'), ('c', CO, 'SpkController'), ('m', EN, 'Murid'), ('e', EN, 'Penilaian')], [
        ('>', 'a', 'v', 'membuka Data Murid'), ('>', 'v', 'c', 'indexStudents()'), ('>', 'c', 'm', 'mengambil data murid'), ('<', 'm', 'c', 'data murid'), ('<', 'c', 'v', 'daftar murid'),
        ('alt', 'tambah murid'), ('>', 'a', 'v', 'mengisi data murid baru'), ('>', 'v', 'c', 'storeStudent(request)'), ('self', 'c', 'c', 'validateStudent()'),
        ('>', 'c', 'm', 'create(data)'), ('self', 'm', 'm', 'syncC5()'), ('>', 'm', 'e', 'simpan nilai C5 = 1'), ('<', 'e', 'm', 'nilai tersimpan'), ('<', 'm', 'c', 'murid tersimpan'), ('<', 'c', 'v', 'pesan berhasil'),
        ('else', 'edit data atau status active / inactive'), ('>', 'a', 'v', 'mengubah data atau status'), ('>', 'v', 'c', 'updateStudent(request, id)'), ('self', 'c', 'c', 'validateStudent()'),
        ('>', 'c', 'm', 'update(data)'), ('<', 'm', 'c', 'data tersimpan'), ('<', 'c', 'v', 'pesan berhasil'), ('end',), ('<', 'v', 'a', 'menampilkan daftar terbaru')])),

    ('sequence-3-input-nilai-c1-c2-c4', sequence('Sequence Input C1 C2 C4', [('a', AK, 'Admin / Pemilik'), ('v', BO, 'Halaman Input Nilai'), ('c', CO, 'SpkController'), ('m', EN, 'Murid'), ('k', EN, 'Kriteria'), ('e', EN, 'Penilaian')], [
        ('>', 'a', 'v', 'membuka Input Nilai'), ('>', 'v', 'c', 'createEvaluation()'), ('>', 'c', 'm', 'mengambil murid active dan nilainya'), ('<', 'm', 'c', 'data murid'),
        ('>', 'c', 'k', 'mengambil kriteria'), ('<', 'k', 'c', 'data kriteria'), ('<', 'c', 'v', 'formulir nilai'), ('>', 'a', 'v', 'memilih murid dan nilai 1–5'), ('>', 'v', 'c', 'storeEvaluation(request)'),
        ('self', 'c', 'c', 'validasi nilai 1–5'),
        ('alt', 'nilai tidak valid'), ('<', 'c', 'v', 'pesan kesalahan'), ('else', 'nilai valid'), ('loop', 'untuk C1, C2, dan C4'), ('>', 'c', 'e', 'updateOrCreate(nilai)'), ('<', 'e', 'c', 'nilai tersimpan'), ('end',),
        ('<', 'c', 'v', 'pesan berhasil'), ('end',), ('<', 'v', 'a', 'menampilkan hasil')], gap=190)),

    ('sequence-4-input-nilai-c3', sequence('Sequence Input C3', [('a', AK, 'Guru'), ('v', BO, 'Halaman Input C3'), ('c', CO, 'SpkController'), ('m', EN, 'Murid'), ('e', EN, 'Penilaian'), ('i', EN, 'NilaiIndikatorC3')], [
        ('>', 'a', 'v', 'membuka Input Nilai C3'), ('>', 'v', 'c', 'createC3Evaluation()'), ('>', 'c', 'm', 'mengambil murid active'), ('<', 'm', 'c', 'data murid'),
        ('>', 'c', 'e', 'mengambil nilai C3 tersimpan'), ('<', 'e', 'c', 'nilai C3'), ('<', 'c', 'v', 'formulir 5 indikator'),
        ('>', 'a', 'v', 'mengisi indikator 1–100'), ('>', 'v', 'c', 'storeC3Evaluation(request)'), ('self', 'c', 'c', 'validasi nilai 1–100'),
        ('alt', 'nilai tidak valid'), ('<', 'c', 'v', 'pesan kesalahan'), ('else', 'nilai valid'), ('loop', 'setiap murid yang indikatornya diisi'),
        ('self', 'c', 'c', 'hitung rata-rata'), ('self', 'c', 'c', 'konversi ke skala 1–5'), ('>', 'c', 'e', 'updateOrCreate(nilai C3)'), ('<', 'e', 'c', 'nilai tersimpan'), ('>', 'c', 'i', 'updateOrCreate(nilai indikator)'), ('<', 'i', 'c', 'rincian tersimpan'), ('end',),
        ('<', 'c', 'v', 'pesan berhasil'), ('end',), ('<', 'v', 'a', 'menampilkan hasil')], gap=200)),

    ('sequence-5-kirim-bukti-c5', sequence('Sequence Kirim Bukti C5', [('a', AK, 'Murid'), ('v', BO, 'Halaman Bukti Prestasi'), ('c', CO, 'AchievementController'), ('m', EN, 'Murid'), ('f', EN, 'Penyimpanan Berkas'), ('e', EN, 'Prestasi'), ('b', EN, 'BerkasBukti')], [
        ('>', 'a', 'v', 'memilih Kirim Bukti'), ('>', 'v', 'c', 'create()'), ('>', 'c', 'm', 'memeriksa status murid'), ('<', 'm', 'c', 'status murid'),
        ('alt', 'murid inactive'), ('<', 'c', 'v', 'akses ditolak'),
        ('else', 'murid active'), ('<', 'c', 'v', 'formulir bukti'), ('>', 'a', 'v', 'mengisi data, tingkat, dan berkas'), ('>', 'v', 'c', 'store(request)'), ('self', 'c', 'c', 'validated()'),
        ('alt', 'data atau berkas tidak valid'), ('<', 'c', 'v', 'pesan kesalahan'),
        ('else', 'data dan berkas valid'), ('>', 'c', 'f', 'storeFile()'), ('<', 'f', 'c', 'lokasi berkas'), ('>', 'c', 'e', 'create(status = menunggu)'), ('<', 'e', 'c', 'prestasi tersimpan'), ('>', 'c', 'b', 'create(lokasi berkas, revisi = 1)'), ('<', 'b', 'c', 'berkas tercatat'), ('<', 'c', 'v', 'pesan menunggu pemeriksaan'),
        ('end',), ('end',), ('<', 'v', 'a', 'menampilkan hasil')], gap=164)),

    ('sequence-6-verifikasi-bukti-c5', sequence('Sequence Verifikasi Bukti C5', [('a', AK, 'Admin'), ('v', BO, 'Halaman Bukti Prestasi C5'), ('c', CO, 'AchievementController'), ('b', EN, 'BerkasBukti'), ('r', EN, 'VerifikasiPrestasi'), ('e', EN, 'Prestasi'), ('m', EN, 'Murid'), ('n', EN, 'Penilaian')], [
        ('>', 'a', 'v', 'membuka daftar bukti'), ('>', 'v', 'c', 'index()'), ('>', 'c', 'e', 'mengambil bukti menunggu'), ('<', 'e', 'c', 'daftar bukti'), ('<', 'c', 'v', 'daftar bukti'),
        ('>', 'a', 'v', 'memilih bukti'), ('>', 'v', 'c', 'show(prestasi) dan file(prestasi)'), ('>', 'c', 'e', 'mengambil detail dan berkas bukti'), ('<', 'e', 'c', 'detail dan lokasi berkas'), ('<', 'c', 'v', 'detail dan berkas bukti'),
        ('>', 'a', 'v', 'menyetujui atau menolak'), ('>', 'v', 'c', 'verify(request)'), ('self', 'c', 'c', 'validasi keputusan'), ('>', 'c', 'b', 'memeriksa revisi bukti'), ('<', 'b', 'c', 'nomor revisi'),
        ('alt', 'bukti sudah diubah murid'), ('<', 'c', 'v', 'pesan periksa versi terbaru'),
        ('else', 'revisi sama'), ('>', 'c', 'r', 'create(keputusan, tingkat, catatan)'), ('<', 'r', 'c', 'hasil tersimpan'), ('>', 'c', 'e', 'update(status)'), ('>', 'e', 'm', 'syncC5()'), ('self', 'm', 'm', 'tingkat tertinggi disetujui, atau 1'), ('>', 'm', 'n', 'simpan nilai C5'), ('<', 'n', 'm', 'nilai tersimpan'), ('<', 'm', 'e', 'nilai C5 terbaru'), ('<', 'e', 'c', 'bukti tersimpan'),
        ('<', 'c', 'v', 'pesan hasil pemeriksaan'), ('end',), ('<', 'v', 'a', 'menampilkan hasil')], gap=164)),

    ('sequence-7-perankingan', sequence('Sequence Perankingan', [('a', AK, 'Admin / Pemilik / Guru'), ('v', BO, 'Halaman Perankingan / Laporan'), ('c', CO, 'SpkController'), ('s', CO, 'SpkCalculator'), ('k', EN, 'Kriteria'), ('m', EN, 'Murid'), ], [
        ('>', 'a', 'v', 'membuka Perankingan'), ('>', 'v', 'c', 'calculateSpk()'), ('>', 'c', 's', 'calculate()'), ('>', 's', 'k', 'mengambil bobot kriteria'), ('<', 'k', 's', 'bobot kriteria'),
        ('>', 's', 'm', 'mengambil murid active dan nilainya'), ('<', 'm', 's', 'data murid dan nilai'),
        ('loop', 'setiap instrumen'), ('self', 's', 's', 'saring murid dengan nilai lengkap'), ('self', 's', 's', 'normalisasi SAW (R)'), ('self', 's', 's', 'matriks terbobot (Y)'),
        ('self', 's', 's', 'solusi ideal A+ dan A-'), ('self', 's', 's', 'jarak D+ dan D-'), ('self', 's', 's', 'nilai preferensi (V) dan peringkat'), ('end',),
        ('<', 's', 'c', 'hasil peringkat'), ('<', 'c', 'v', 'peringkat dan langkah hitung'), ('<', 'v', 'a', 'menampilkan peringkat'),
        ('opt', 'mencetak laporan'), ('>', 'a', 'v', 'membuka Laporan'), ('>', 'v', 'c', 'report()'), ('>', 'c', 's', 'calculate()'), ('<', 's', 'c', 'hasil peringkat'), ('self', 'c', 'c', 'ambil 3 besar'),
        ('<', 'c', 'v', 'laporan 3 besar'), ('>', 'a', 'v', 'cetak / simpan PDF'), ('end',)], gap=164)),
]

def gabungan():
    """Satu kanvas berisi semua diagram: baris atas activity, baris bawah sequence. Tiap diagram satu grup."""
    cells, y, lebar = [], 60, 0
    for judul, items in (('ACTIVITY DIAGRAM', acts), ('SEQUENCE DIAGRAM', seqs)):
        cells.append(f'<mxCell id="j{y}" value="{judul}" style="text;html=1;fontSize=28;fontStyle=1;fontFamily=Arial;align=left;verticalAlign=middle;" vertex="1" parent="1"><mxGeometry x="40" y="{y}" width="600" height="40" as="geometry"/></mxCell>')
        x, y = 40, y + 70
        for f, c in items:
            g = 'g_' + f
            cells.append(f'<mxCell id="t_{f}" value="{c.name}" style="text;html=1;fontSize=18;fontStyle=1;fontFamily=Arial;align=left;verticalAlign=middle;" vertex="1" parent="1"><mxGeometry x="{x}" y="{y}" width="{int(c.w)}" height="30" as="geometry"/></mxCell>')
            cells.append(f'<mxCell id="{g}" value="" style="group" vertex="1" connectable="0" parent="1"><mxGeometry x="{x}" y="{y + 40}" width="{int(c.w)}" height="{int(c.h)}" as="geometry"/></mxCell>')
            for cell in c.mx:
                cell = cell.replace('parent="1"', f'parent="{g}"')
                cells.append(re.sub(r'(?<= )(id|source|target)="(n\d+)"', rf'\1="{f}_\2"', cell))
            x += int(c.w) + 120
        lebar = max(lebar, x)
        y += int(max(c.h for _, c in items)) + 160
    return (f'<diagram id="semua" name="Semua Diagram"><mxGraphModel grid="1" gridSize="10" page="0" pageWidth="{lebar}" pageHeight="{y}"><root>'
            '<mxCell id="0"/><mxCell id="1" parent="0"/>' + ''.join(cells) + '</root></mxGraphModel></diagram>')


if __name__ == '__main__':
    png = OUT / 'png'
    png.mkdir(exist_ok=True)
    (OUT / 'diagram-spk-calista-lengkap.drawio').write_text(
        '<mxfile host="app.diagrams.net">' + gabungan() + ''.join(c.to_page(f) for f, c in acts + seqs + erds) + '</mxfile>', encoding='utf8')
    if '--tanpa-png' in sys.argv:
        sys.exit()
    for group, items in (('activity-diagram', acts), ('sequence-diagram', seqs), ('erd', erds)):
        (OUT / f'{group}.drawio').write_text('<mxfile host="app.diagrams.net">' + ''.join(c.to_page(f) for f, c in items) + '</mxfile>', encoding='utf8')
        for f, c in items:
            with tempfile.TemporaryDirectory() as t:
                html = pathlib.Path(t) / 'x.html'
                html.write_text('<!doctype html><meta charset=utf8><style>body{margin:0}svg{display:block}</style>' + c.to_svg(), encoding='utf8')
                subprocess.run([EDGE, '--headless', '--disable-gpu', '--hide-scrollbars', '--force-device-scale-factor=3', f'--user-data-dir={t}/p',
                                f'--window-size={int(c.w + 16)},{int(c.h + 16)}', f'--screenshot={png / (f + ".png")}', html.as_uri()], capture_output=True, timeout=90)
            print(f, int(c.w), int(c.h))
