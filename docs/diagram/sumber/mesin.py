"""Mesin gambar: satu tata letak, dua keluaran (SVG untuk PNG, dan XML draw.io)."""
import textwrap
from xml.sax.saxutils import escape, quoteattr

FONT = 'Arial'


def wrap(text, n):
    out = []
    for part in text.split('\n'):
        out += textwrap.wrap(part, n, break_long_words=False) or ['']
    return out


class Canvas:
    def __init__(self, name):
        self.name, self.svg, self.mx, self.n = name, [], [], 1
        self.w = self.h = 0

    def _id(self):
        self.n += 1
        return f'n{self.n}'

    def _grow(self, x, y):
        self.w, self.h = max(self.w, x), max(self.h, y)

    def _vertex(self, x, y, w, h, style, text=''):
        i = self._id()
        self.mx.append(f'<mxCell id="{i}" value={quoteattr(escape(text).replace(chr(10), "<br>"))} style={quoteattr(style)} vertex="1" parent="1">'
                       f'<mxGeometry x="{x:g}" y="{y:g}" width="{w:g}" height="{h:g}" as="geometry"/></mxCell>')
        self._grow(x + w, y + h)
        return i

    def label(self, cx, cy, lines, size=12, anchor='middle', bold=False, halo=False, italic=False):
        lh = size * 1.22
        y = cy - lh * (len(lines) - 1) / 2 + size * .35
        st = f'font-family="{FONT}" font-size="{size}" text-anchor="{anchor}"' + (' font-weight="bold"' if bold else '') + (' font-style="italic"' if italic else '')
        if halo:
            st += ' stroke="#fff" stroke-width="4" paint-order="stroke" stroke-linejoin="round"'
        self.svg.append(f'<text {st} fill="#000">' + ''.join(f'<tspan x="{cx:g}" y="{y + k * lh:g}">{escape(t)}</tspan>' for k, t in enumerate(lines)) + '</text>')

    def box(self, x, y, w, h, text='', r=0, fill='#fff', size=12, bold=False, chars=26):
        self.svg.append(f'<rect x="{x:g}" y="{y:g}" width="{w:g}" height="{h:g}" rx="{r}" fill="{fill}" stroke="#000" stroke-width="1.2"/>')
        if text:
            self.label(x + w / 2, y + h / 2, wrap(text, chars), size, bold=bold)
        arc = f'rounded=1;absoluteArcSize=1;arcSize={r * 2};' if r else ''
        return self._vertex(x, y, w, h, f'{arc}whiteSpace=wrap;html=1;fillColor={fill};strokeColor=#000000;fontColor=#000000;fontFamily={FONT};fontSize={size};' + ('fontStyle=1;' if bold else ''), text)

    def text(self, x, y, w, h, lines, size=12, bold=False, align='center', halo=True, italic=False):
        ax = {'center': x + w / 2, 'left': x, 'right': x + w}[align]
        self.label(ax, y + h / 2, lines, size, {'center': 'middle', 'left': 'start', 'right': 'end'}[align], bold, halo, italic)
        style = f'text;html=1;strokeColor=none;fillColor=none;labelBackgroundColor=#FFFFFF;align={align};verticalAlign=middle;spacing=0;whiteSpace=nowrap;fontColor=#000000;fontFamily={FONT};fontSize={size};'
        return self._vertex(x, y, w, h, style + (f'fontStyle={(1 if bold else 0) + (2 if italic else 0)};'), '\n'.join(lines))

    def diamond(self, cx, cy, w, h, text):
        p = f'{cx:g},{cy - h / 2:g} {cx + w / 2:g},{cy:g} {cx:g},{cy + h / 2:g} {cx - w / 2:g},{cy:g}'
        self.svg.append(f'<polygon points="{p}" fill="#fff" stroke="#000" stroke-width="1.2"/>')
        self.label(cx, cy, wrap(text, 14), 11.5)
        return self._vertex(cx - w / 2, cy - h / 2, w, h, f'rhombus;whiteSpace=wrap;html=1;fillColor=#FFFFFF;strokeColor=#000000;fontColor=#000000;fontFamily={FONT};fontSize=11;', chr(10).join(wrap(text, 14)))

    def start(self, cx, cy):
        self.svg.append(f'<circle cx="{cx}" cy="{cy}" r="11"/>')
        return self._vertex(cx - 11, cy - 11, 22, 22, 'ellipse;html=1;fillColor=#000000;strokeColor=#000000;')

    def end(self, cx, cy):
        self.svg.append(f'<circle cx="{cx}" cy="{cy}" r="13" fill="#fff" stroke="#000" stroke-width="1.4"/><circle cx="{cx}" cy="{cy}" r="8"/>')
        return self._vertex(cx - 13, cy - 13, 26, 26, 'ellipse;html=1;shape=endState;fillColor=#000000;strokeColor=#000000;')

    def edge(self, pts, src=None, dst=None, dashed=False, head='block', arrow=True):
        d = ' '.join(f'{x:g},{y:g}' for x, y in pts)
        mark = f' marker-end="url(#{head})"' if arrow else ''
        self.svg.append(f'<polyline points="{d}" fill="none" stroke="#000" stroke-width="1.2"{" stroke-dasharray=%s" % chr(34) + "6 4" + chr(34) if dashed else ""}{mark}/>')
        ends = {}
        for nid, key, pt in ((src, 'exit', pts[0]), (dst, 'entry', pts[-1])):
            if nid:
                x, y, w, h = self.geo[nid]
                ends[key] = f'{key}X={(pt[0] - x) / w:g};{key}Y={(pt[1] - y) / h:g};{key}Dx=0;{key}Dy=0;'
        style = f'html=1;rounded=0;strokeColor=#000000;endArrow={("block" if head == "block" else "open") if arrow else "none"};endFill=1;endSize=8;{"dashed=1;" if dashed else ""}' + ''.join(ends.values())
        mid = ''.join(f'<mxPoint x="{x:g}" y="{y:g}"/>' for x, y in pts[1:-1])
        self.mx.append(f'<mxCell id="{self._id()}" style="{style}" edge="1" parent="1"' + (f' source="{src}"' if src else '') + (f' target="{dst}"' if dst else '') +
                       f'><mxGeometry relative="1" as="geometry"><mxPoint x="{pts[0][0]:g}" y="{pts[0][1]:g}" as="sourcePoint"/><mxPoint x="{pts[-1][0]:g}" y="{pts[-1][1]:g}" as="targetPoint"/>'
                       f'<Array as="points">{mid}</Array></mxGeometry></mxCell>')
        for x, y in pts:
            self._grow(x, y)

    def line(self, x1, y1, x2, y2, dashed=False):
        self.edge([(x1, y1), (x2, y2)], dashed=dashed, arrow=False)

    # ---- simbol sequence ----
    def icon(self, kind, cx, y):
        """Gambar simbol di kotak 40x40 mulai y."""
        s, k = 'fill="#fff" stroke="#000" stroke-width="1.4"', 'stroke="#000" stroke-width="1.4" fill="none"'
        base = 'html=1;fillColor=#FFFFFF;strokeColor=#000000;'
        if kind == 'actor':
            self.svg.append(f'<circle cx="{cx}" cy="{y + 7}" r="6.5" {s}/><path d="M{cx} {y + 13.5}V{y + 27}M{cx - 12} {y + 18}H{cx + 12}M{cx} {y + 27}L{cx - 10} {y + 40}M{cx} {y + 27}L{cx + 10} {y + 40}" {k}/>')
            self._vertex(cx - 12, y, 24, 40, 'shape=umlActor;' + base)
        elif kind == 'boundary':
            self.svg.append(f'<path d="M{cx - 24} {y + 8}V{y + 36}M{cx - 24} {y + 22}H{cx - 12}" {k}/><circle cx="{cx + 2}" cy="{y + 22}" r="14" {s}/>')
            self._vertex(cx - 24, y + 8, 40, 28, 'shape=umlBoundary;' + base)
        elif kind == 'control':
            self.svg.append(f'<circle cx="{cx}" cy="{y + 23}" r="14" {s}/><path d="M{cx + 6} {y + 4}L{cx - 1} {y + 9}L{cx + 6} {y + 14}" {k}/>')
            self._vertex(cx - 14, y + 5, 28, 32, 'ellipse;shape=umlControl;' + base)
        else:
            self.svg.append(f'<circle cx="{cx}" cy="{y + 22}" r="14" {s}/><path d="M{cx - 14} {y + 37}H{cx + 14}" {k}/>')
            self._vertex(cx - 14, y + 8, 28, 29, 'ellipse;shape=umlEntity;' + base)

    @property
    def geo(self):
        import re
        g = {}
        for c in self.mx:
            m = re.match(r'<mxCell id="(\w+)".*vertex="1".*?<mxGeometry x="([-\d.e]+)" y="([-\d.e]+)" width="([\d.e]+)" height="([\d.e]+)"', c, re.S)
            if m:
                g[m[1]] = tuple(map(float, m.groups()[1:]))
        return g

    def to_svg(self):
        w, h = self.w + 16, self.h + 16
        return (f'<svg xmlns="http://www.w3.org/2000/svg" width="{w:g}" height="{h:g}" viewBox="0 0 {w:g} {h:g}"><defs>'
                '<marker id="block" viewBox="0 0 10 10" refX="10" refY="5" markerWidth="9" markerHeight="9" markerUnits="userSpaceOnUse" orient="auto"><path d="M0 0L10 5L0 10z"/></marker>'
                '<marker id="open" viewBox="0 0 10 10" refX="9.5" refY="5" markerWidth="10" markerHeight="10" markerUnits="userSpaceOnUse" orient="auto"><path d="M1 1L9.5 5L1 9" fill="none" stroke="#000" stroke-width="1.3"/></marker>'
                '</defs><rect width="100%" height="100%" fill="#fff"/>' + ''.join(self.svg) + '</svg>')

    def to_page(self, pid):
        return (f'<diagram id="{pid}" name={quoteattr(self.name)}><mxGraphModel grid="1" gridSize="10" page="1" pageWidth="{int(self.w + 40)}" pageHeight="{int(self.h + 40)}"><root>'
                '<mxCell id="0"/><mxCell id="1" parent="0"/>' + ''.join(self.mx) + '</root></mxGraphModel></diagram>')


# =================================================================== ACTIVITY
def activity(name, actor, nodes, edges):
    """nodes: (id, kolom 0/1/2, baris, jenis, teks). Kolom 0 = aktor, 1-2 = sistem.
    edges: (asal, tujuan, label, rute) ; rute: '' | 'ulang' | 'gabung'."""
    c = Canvas(name)
    X, RH, TOP, W, H = [150, 425, 650], 86, 72, 196, 48
    # baris kosong (jalur panah balik) dibuat pendek
    terisi = {n[2] for n in nodes}
    ypos, y = {}, TOP
    for k in range(max(terisi) + 1):
        ypos[k] = y
        y += RH if k in terisi else RH * .4
    total = ypos[max(terisi)] + 40
    c.box(10, 10, 280, 34, actor, fill='#EDEDED', size=13, bold=True, chars=36)
    c.box(290, 10, 480, 34, 'Sistem', fill='#EDEDED', size=13, bold=True)
    c.box(10, 44, 280, total - 44, fill='none')
    c.box(290, 44, 480, total - 44, fill='none')

    pos, half = {}, {}
    for i, col, row, kind, text in nodes:
        pos[i] = (X[col], ypos[row], col)
        half[i] = {'aksi': (W / 2, H / 2), 'cek': (70, 33), 'mulai': (11, 11), 'selesai': (13, 13)}[kind]
    ids = {}
    draw = []
    for i, col, row, kind, text in nodes:
        x, y, _ = pos[i]
        if kind == 'aksi':
            ids[i] = c.box(x - W / 2, y - H / 2, W, H, text, r=14, chars=30)
        elif kind == 'cek':
            ids[i] = c.diamond(x, y, 140, 66, text)
        elif kind == 'mulai':
            ids[i] = c.start(x, y)
        else:
            ids[i] = c.end(x, y)

    for a, b, label, route in edges:
        (x1, y1, c1), (x2, y2, c2) = pos[a], pos[b]
        (w1, h1), (w2, h2) = half[a], half[b]
        if route == 'ulang':            # kembali ke aktor: naik, ke kiri, masuk dari atas
            ym = y2 - RH / 2
            pts = [(x1, y1 - h1), (x1, ym), (x2, ym), (x2, y2 - h2)]
            lx, ly, al = x1 + 6, y1 - h1 - 12, 'left'
        elif route == 'gabung':         # turun lalu ke kiri masuk sisi kanan
            pts = [(x1, y1 + h1), (x1, y2), (x2 + w2, y2)]
            lx, ly, al = x1 + 6, y1 + h1 + 12, 'left'
        elif x1 == x2:
            pts = [(x1, y1 + h1), (x2, y2 - h2)]
            lx, ly, al = x1 + 7, y1 + h1 + 10, 'left'
        elif y1 == y2:
            s = 1 if x2 > x1 else -1
            pts = [(x1 + s * w1, y1), (x2 - s * w2, y2)]
            lx, ly, al = x1 + s * (w1 + 4), y1 - 9, 'left' if s > 0 else 'right'
        elif x2 < x1:                   # sistem ke aktor: turun, ke kiri, turun
            ym = y2 - RH / 2
            pts = [(x1, y1 + h1), (x1, ym), (x2, ym), (x2, y2 - h2)]
            lx, ly, al = x1 + 7, y1 + h1 + 10, 'left'
        else:                           # mendatar lalu turun
            s = 1 if x2 > x1 else -1
            pts = [(x1 + s * w1, y1), (x2, y1), (x2, y2 - h2)]
            lx, ly, al = x1 + s * (w1 + 4), y1 - 9, 'left' if s > 0 else 'right'
        c.edge(pts, ids[a], ids[b])
        if label:
            w = len(label) * 7
            c.text(lx if al == 'left' else lx - w, ly - 8, w, 16, [label], 11.5, align=al)
    return c


# =================================================================== SEQUENCE
def sequence(name, parts, steps, gap=176):
    """parts: (kunci, jenis, label). steps: ('>'|'<'|'self', asal, tujuan, teks) atau
    ('alt'|'opt'|'loop', syarat), ('else', syarat), ('end',)."""
    c = Canvas(name)
    X = {k: 96 + i * gap for i, (k, _, _) in enumerate(parts)}
    last = parts[-1][0]
    # 1) hitung posisi vertikal dulu
    y, rows, stack, frames, span = 132, [], [], [], {}
    used = lambda k, yy: span.__setitem__(k, (min(span.get(k, (yy, yy))[0], yy), max(span.get(k, (yy, yy))[1], yy)))
    for s in steps:
        if s[0] in ('alt', 'opt', 'loop'):
            f = {'k': s[0], 'y': y - 2, 'g': [(y + 9, s[1])], 'sep': [], 'd': len(stack), 'keys': []}
            stack.append(f)
            frames.append(f)
            y += 34
        elif s[0] == 'else':
            stack[-1]['sep'].append(y - 2)
            stack[-1]['g'].append((y + 10, s[1]))
            y += 30
        elif s[0] == 'end':
            stack.pop()['y2'] = y
            y += 12
        else:
            kind, a, b, text = s
            if kind == 'self':
                lines = wrap('00. ' + text, 21)
                lines[0] = lines[0][4:]
                y += 10 + 7 * (len(lines) - 1)
                rows.append((kind, a, b, lines, y))
                used(a, y - 6)
                used(a, y + 22)
                y += 34 + 7 * (len(lines) - 1)
            else:
                d = abs(X[a] - X[b])
                lines = wrap('00. ' + text, max(22, int(d / 6.6)))
                lines[0] = lines[0][4:]
                y += 14 * len(lines) + 4
                rows.append((kind, a, b, lines, y))
                used(a, y)
                used(b, y)
                y += 16
            for f in stack:
                f['keys'] += [a, b]
    bottom = y + 14

    # 2) garis hidup, aktivasi
    for k, kind, lab in parts:
        c.line(X[k], 108, X[k], bottom, dashed=True)
    for k, kind, lab in parts:
        if kind != 'actor' and k in span:
            a, b = span[k]
            c.box(X[k] - 5, a - 4, 10, b - a + 8)
    # 3) bingkai alt/opt/loop
    xs = [X[k] for k, _, _ in parts]
    for f in frames:
        left, right = min(xs) - 70 + f['d'] * 9, max(xs) + 150 - f['d'] * 9
        c.svg.append(f'<rect x="{left}" y="{f["y"]:g}" width="{right - left}" height="{f["y2"] - f["y"]:g}" fill="none" stroke="#000"/>'
                     f'<path d="M{left} {f["y"]:g}h44v12l-8 8h-36z" fill="#EDEDED" stroke="#000"/>')
        c._vertex(left, f['y'], right - left, f['y2'] - f['y'], f'shape=umlFrame;html=1;width=44;height=20;strokeColor=#000000;fillColor=#EDEDED;fontColor=#000000;fontFamily={FONT};fontSize=11;fontStyle=1;', f['k'])
        c.label(left + 20, f['y'] + 10, [f['k']], 11, bold=True)
        for sy in f['sep']:
            c.line(left, sy, right, sy, dashed=True)
        for n, (gy, g) in enumerate(f['g']):
            gx = left + (52 if n == 0 else 10)
            c.text(gx, gy - 8, len(g) * 6.3 + 10, 16, [f'[{g}]'], 11, bold=True, align='left')
    # 4) pesan
    for num, (kind, a, b, lines, yy) in enumerate(rows, 1):
        lines = [f'{num}. {lines[0]}'] + lines[1:]
        off = lambda k: 0 if k == parts[0][0] else 5
        if kind == 'self':
            x = X[a] + 5
            c.edge([(x, yy), (x + 26, yy), (x + 26, yy + 18), (x, yy + 18)])
            c.text(x + 32, yy + 9 - 7.5 * len(lines), 120, 15 * len(lines), lines, 11.5, align='left')
        else:
            s = 1 if X[b] > X[a] else -1
            x1, x2 = X[a] + s * off(a), X[b] - s * off(b)
            c.edge([(x1, yy), (x2, yy)], dashed=kind == '<', head='open' if kind == '<' else 'block')
            h = 14 * len(lines)
            c.text(min(x1, x2), yy - h - 3, abs(x2 - x1), h, lines, 11.5)
    # 5) kepala
    for k, kind, lab in parts:
        c.icon(kind, X[k], 18)
        c.text(X[k] - gap / 2 + 4, 62, gap - 8, 40, wrap(lab, 22), 12, bold=True)
    c._grow(max(xs) + 160, bottom)
    return c
