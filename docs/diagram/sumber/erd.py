"""ERD notasi James Martin (crow's foot)."""
from xml.sax.saxutils import escape, quoteattr

from mesin import FONT, Canvas

W, HEAD, ROW = 250, 28, 20
PANAH = {'satu': 'ERmandOne', 'nol_satu': 'ERzeroToOne', 'nol_banyak': 'ERzeroToMany', 'satu_banyak': 'ERoneToMany'}


def entitas(c, box, nama, x, y, kolom):
    h = HEAD + ROW * len(kolom)
    c.svg.append(f'<rect x="{x}" y="{y}" width="{W}" height="{h}" fill="#fff" stroke="#000" stroke-width="1.3"/>'
                 f'<rect x="{x}" y="{y}" width="{W}" height="{HEAD}" fill="#E3E3E3" stroke="#000" stroke-width="1.3"/>')
    c.label(x + W / 2, y + HEAD / 2, [nama], 13, bold=True)
    pid = c._vertex(x, y, W, h, f'swimlane;html=1;fontStyle=1;startSize={HEAD};horizontal=1;childLayout=stackLayout;horizontalStack=0;resizeParent=1;resizeLast=0;collapsible=0;marginBottom=0;fillColor=#E3E3E3;strokeColor=#000000;fontColor=#000000;fontFamily={FONT};fontSize=13;', nama)
    for i, (kunci, kol, tipe) in enumerate(kolom):
        yy = y + HEAD + i * ROW
        tebal = kunci == 'PK'
        c.label(x + 8, yy + ROW / 2, [kunci], 10.5, 'start', bold=True)
        c.label(x + 40, yy + ROW / 2, [kol], 11.5, 'start', bold=tebal)
        c.label(x + W - 8, yy + ROW / 2, [tipe], 10.5, 'end')
        if tebal:
            c.svg.append(f'<path d="M{x} {yy + ROW}h{W}" stroke="#000" stroke-width="1"/>')
        rid = c._id()
        isi = (f'<table width="100%" cellpadding="0" cellspacing="0"><tr><td width="32" style="padding:4px 0 0 8px"><b>{kunci}</b></td><td style="padding-top:4px">{"<b>" + escape(kol) + "</b>" if tebal else escape(kol)}</td>'
               f'<td align="right" style="padding:4px 8px 0 0">{escape(tipe)}</td></tr></table>')
        c.mx.append(f'<mxCell id="{rid}" value={quoteattr(isi)} style="text;html=1;strokeColor={"#000000" if tebal else "none"};fillColor=none;align=left;verticalAlign=middle;spacingLeft=6;spacingRight=6;overflow=fill;rotatable=0;'
                    f'fontColor=#000000;fontFamily={FONT};fontSize=11;" vertex="1" parent="{pid}"><mxGeometry y="{HEAD + i * ROW}" width="{W}" height="{ROW}" as="geometry"/></mxCell>')
    box[nama] = (pid, x, y, W, h)


def ujung(c, p, q, jenis):
    """Simbol kardinalitas di titik p; q = titik tetangga sepanjang garis."""
    dx, dy = (q[0] > p[0]) - (q[0] < p[0]), (q[1] > p[1]) - (q[1] < p[1])
    nx, ny = -dy, dx
    at = lambda d, s=0: (p[0] + dx * d + nx * s, p[1] + dy * d + ny * s)
    garis = lambda a, b: c.svg.append(f'<path d="M{a[0]:g} {a[1]:g}L{b[0]:g} {b[1]:g}" stroke="#000" stroke-width="1.3"/>')
    if 'banyak' in jenis:
        garis(at(14), at(0, 8))
        garis(at(14), at(0, -8))
    else:
        garis(at(9, 7), at(9, -7))
    if jenis.startswith('nol'):
        x, y = at(20 if 'banyak' in jenis else 18)
        c.svg.append(f'<circle cx="{x:g}" cy="{y:g}" r="5" fill="#fff" stroke="#000" stroke-width="1.3"/>')
    else:
        d = 19 if 'banyak' in jenis else 15
        garis(at(d, 7), at(d, -7))


def relasi(c, box, a, b, pts, ja, jb, teks, lab, putus=False):
    c.svg.append('<polyline points="' + ' '.join(f'{x},{y}' for x, y in pts) + f'" fill="none" stroke="#000" stroke-width="1.3"{" stroke-dasharray=" + chr(34) + "6 4" + chr(34) if putus else ""}/>')
    ujung(c, pts[0], pts[1], ja)
    ujung(c, pts[-1], pts[-2], jb)
    st = ''
    for n, (k, p) in ((a, ('exit', pts[0])), (b, ('entry', pts[-1]))):
        _, x, y, w, h = box[n]
        st += f'{k}X={(p[0] - x) / w:g};{k}Y={(p[1] - y) / h:g};{k}Dx=0;{k}Dy=0;{k}Perimeter=0;'
    mid = ''.join(f'<mxPoint x="{x}" y="{y}"/>' for x, y in pts[1:-1])
    c.mx.append(f'<mxCell id="{c._id()}" style="html=1;rounded=0;strokeColor=#000000;startArrow={PANAH[ja]};startFill=0;startSize=12;endArrow={PANAH[jb]};endFill=0;endSize=12;{"dashed=1;" if putus else ""}{st}" '
                f'edge="1" parent="1" source="{box[a][0]}" target="{box[b][0]}"><mxGeometry relative="1" as="geometry"><Array as="points">{mid}</Array></mxGeometry></mxCell>')
    for x, y in pts:
        c._grow(x, y)
    w = len(teks) * 6.4
    c.text(lab[0] - w / 2, lab[1] - 8, w, 16, [teks], 11, italic=True)


def legenda(c, x, y):
    c.text(x, y - 10, 160, 20, ['Keterangan notasi James Martin'], 12, bold=True, align='left')
    for i, (j, t) in enumerate((('satu', 'tepat satu'), ('nol_satu', 'nol atau satu'), ('nol_banyak', 'nol atau banyak'), ('satu_banyak', 'satu atau banyak'))):
        xx = x + i * 185
        c.svg.append(f'<path d="M{xx} {y + 24}h52" stroke="#000" stroke-width="1.3"/>')
        ujung(c, (xx + 52, y + 24), (xx, y + 24), j)
        c.mx.append(f'<mxCell id="{c._id()}" style="html=1;strokeColor=#000000;startArrow=none;endArrow={PANAH[j]};endFill=0;endSize=12;" edge="1" parent="1"><mxGeometry relative="1" as="geometry">'
                    f'<mxPoint x="{xx}" y="{y + 24}" as="sourcePoint"/><mxPoint x="{xx + 52}" y="{y + 24}" as="targetPoint"/></mxGeometry></mxCell>')
        c.text(xx + 62, y + 16, 110, 16, [t], 11.5, align='left')


def K(teks):
    """'PK id bigint, FK student_id bigint, name varchar' -> daftar kolom"""
    out = []
    for p in teks.split(','):
        b = p.split()
        out.append((b[0], b[1], b[2]) if b[0] in ('PK', 'FK', 'UK') else ('', b[0], b[1]))
    return out


# ============================================================ ERD (sesuai database)
def indonesia():
    c, b = Canvas('ERD SPK Calista Music'), {}
    e = lambda n, x, y, k: entitas(c, b, n, x, y, K(k))
    e('peran', 40, 80, 'PK id_peran bigint, UK nama_peran varchar(20)')
    e('pengguna', 420, 80, 'PK id_pengguna bigint, FK id_peran bigint, FK id_murid bigint, nama varchar(255), UK email varchar(255), kata_sandi varchar(255), waktu_ganti_sandi timestamp, status_aktif boolean, dibuat_pada timestamp, diubah_pada timestamp')
    e('murid', 800, 80, 'PK id_murid bigint, FK id_instrumen bigint, UK kode_murid varchar(50), nama_murid varchar(255), status varchar(10), dibuat_pada timestamp, diubah_pada timestamp')
    e('instrumen', 1180, 80, 'PK id_instrumen bigint, UK nama_instrumen varchar(50)')
    e('kriteria', 40, 350, 'PK id_kriteria bigint, UK kode_kriteria varchar(5), nama_kriteria varchar(255), bobot double, jenis enum')
    e('penilaian', 420, 350, 'PK id_penilaian bigint, FK id_murid bigint, FK id_kriteria bigint, nilai tinyint, dibuat_pada timestamp, diubah_pada timestamp')
    e('indikator_c3', 40, 590, 'PK id_indikator bigint, nama_indikator varchar(100), urutan tinyint')
    e('nilai_indikator_c3', 420, 590, 'PK id_nilai_indikator bigint, FK id_penilaian bigint, FK id_indikator bigint, nilai tinyint')
    e('prestasi', 800, 520, 'PK id_prestasi bigint, FK id_murid bigint, FK id_tingkat bigint, nama_acara varchar(255), penyelenggara varchar(255), tanggal_acara date, keterangan text, status varchar(10), dibuat_pada timestamp, diubah_pada timestamp')
    e('tingkat_prestasi', 1180, 520, 'PK id_tingkat bigint, nama_tingkat varchar(100), poin tinyint')
    e('berkas_bukti', 800, 850, 'PK id_berkas bigint, FK id_prestasi bigint, jenis_bukti varchar(12), lokasi_berkas varchar(255), nama_berkas varchar(255), tipe_berkas varchar(255), revisi int')
    e('verifikasi_prestasi', 1180, 850, 'PK id_verifikasi bigint, FK id_prestasi bigint, FK id_pengguna bigint, FK id_tingkat bigint, keputusan varchar(10), catatan text, waktu_verifikasi timestamp')
    r = lambda *a, **k: relasi(c, b, *a, **k)
    r('peran', 'pengguna', [(290, 120), (420, 120)], 'satu', 'nol_banyak', 'dimiliki', (350, 106))
    r('murid', 'pengguna', [(800, 150), (670, 150)], 'nol_satu', 'nol_satu', 'memiliki akun', (736, 136))
    r('instrumen', 'murid', [(1180, 120), (1050, 120)], 'satu', 'nol_banyak', 'dipelajari', (1118, 106))
    r('murid', 'penilaian', [(860, 248), (860, 400), (670, 400)], 'satu', 'nol_banyak', 'memperoleh', (765, 386))
    r('kriteria', 'penilaian', [(290, 400), (420, 400)], 'satu', 'nol_banyak', 'menjadi acuan', (350, 386))
    r('penilaian', 'nilai_indikator_c3', [(545, 498), (545, 590)], 'satu', 'nol_banyak', 'dirinci', (572, 544))
    r('indikator_c3', 'nilai_indikator_c3', [(290, 630), (420, 630)], 'satu', 'nol_banyak', 'mengukur', (350, 616))
    r('murid', 'prestasi', [(960, 248), (960, 520)], 'satu', 'nol_banyak', 'mengirim', (990, 320))
    r('tingkat_prestasi', 'prestasi', [(1180, 570), (1050, 570)], 'satu', 'nol_banyak', 'mengategorikan', (1118, 556))
    r('prestasi', 'berkas_bukti', [(925, 748), (925, 850)], 'satu', 'satu_banyak', 'dilampiri', (957, 799))
    r('prestasi', 'verifikasi_prestasi', [(1050, 710), (1115, 710), (1115, 920), (1180, 920)], 'satu', 'nol_banyak', 'diperiksa', (1115, 810))
    r('tingkat_prestasi', 'verifikasi_prestasi', [(1305, 608), (1305, 850)], 'nol_satu', 'nol_banyak', 'ditetapkan', (1340, 730))
    r('pengguna', 'verifikasi_prestasi', [(545, 80), (545, 40), (1490, 40), (1490, 940), (1430, 940)], 'satu', 'nol_banyak', 'memverifikasi', (1000, 40))
    legenda(c, 40, 860)
    return c


erds = [('erd-spk-calista', indonesia())]
