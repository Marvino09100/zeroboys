"""Erzeugt server/public/assets/fe-kennzeichen.woff2 aus der amtlichen Abbildung der FE-Mittelschrift.

Vorlage: Anlage 4 der Fahrzeug-Zulassungsverordnung (amtliches Werk, § 5 UrhG)
https://www.gesetze-im-internet.de/normengrafiken/bgbl1_2025/j03820_0010.jpg
Aufruf: python3 kennzeichen-schrift.py VORLAGE.jpg ZIEL.woff2   (braucht potrace, fonttools, brotli, pillow, numpy, scipy)
"""
import re, subprocess, sys, tempfile, pathlib
import numpy as np
from PIL import Image
from scipy import ndimage
from fontTools.fontBuilder import FontBuilder
from fontTools.pens.cu2quPen import Cu2QuPen
from fontTools.pens.transformPen import TransformPen
from fontTools.pens.ttGlyphPen import TTGlyphPen
from fontTools.svgLib.path import parse_path

ROWS = ['AÄBCDEFGHIJ', 'KLMNOÖPQRST', 'UÜVWXYZ-123', '4567890']
Z = 12            # Vergrößerung vor dem Nachzeichnen
CAP = 700         # Versalhöhe in Schrifteinheiten, entspricht 75 mm
MM = CAP / 75
src = Image.open(sys.argv[1]).convert('L')
a = np.pad(np.asarray(src, float), 6, constant_values=255)
a[370:, :] = 255; a[285:, 372:] = 255   # Maßzeichnungen unten weglassen
big = ndimage.gaussian_filter(np.asarray(Image.fromarray(a.astype('uint8')).resize((a.shape[1] * Z, a.shape[0] * Z), Image.LANCZOS), float), Z * .45)
ink = big < 128
runs = lambda v: [(s.start, s.stop) for s in (x[0] for x in ndimage.find_objects(ndimage.label(v)[0]))]
rows = [r for r in runs(ink.any(1)) if r[1] - r[0] > 40 * Z]
assert len(rows) == 4, rows
glyphs, widths = {}, {}
for (y0, y1), chars in zip(rows, ROWS):
    band = ink[y0:y1]
    label, n = ndimage.label(band)
    parts = sorted((s[1].start, s[1].stop, i + 1) for i, s in enumerate(ndimage.find_objects(label)) if (label[s] == i + 1).sum() > 4 * Z * Z)
    groups = []   # Teile mit überlappender Breite gehören zusammen (Umlautpunkte, Schlitz der 0)
    for x0, x1, i in parts:
        if groups and x0 < groups[-1][1] - Z:
            groups[-1][1] = max(groups[-1][1], x1); groups[-1][2].append(i)
        else:
            groups.append([x0, x1, [i]])
    assert len(groups) == len(chars), (chars, [(g[0] // Z, g[1] // Z) for g in groups])
    height = np.median([np.ptp(np.where(np.isin(label, g[2]).any(1))[0]) + 1 for g in groups])
    base = np.median([np.where(np.isin(label, g[2]).any(1))[0].max() + 1 for g in groups])
    k = CAP / height
    for ch, (x0, x1, ids) in zip(chars, groups):
        with tempfile.TemporaryDirectory() as t:
            pbm, svg = pathlib.Path(t, 'g.pbm'), pathlib.Path(t, 'g.svg')
            Image.fromarray(~np.isin(label, ids)[:, x0:x1]).convert('1').save(pbm)
            subprocess.run(['potrace', '-s', '-a', '1.2', '-O', '0.6', '-t', str(Z * Z), pbm, '-o', svg], check=True)
            text = svg.read_text()
        sx, sy = map(float, re.search(r'scale\(([-\d.]+),([-\d.]+)\)', text).groups())
        tx, ty = map(float, re.search(r'translate\(([-\d.]+),([-\d.]+)\)', text).groups())
        box = (44.5 if ch.isdigit() else 47.5) * MM
        adv = round(box + 9 * MM)
        left = (adv - (x1 - x0) * k) / 2
        pen = TTGlyphPen(None)
        # potrace: y nach oben in Zehnteln, Ursprung unten links im Bild
        t = TransformPen(Cu2QuPen(pen, 1.0, reverse_direction=True), (sx * k, 0, 0, -sy * k, left + tx * k, (base - ty) * k))
        for d in re.findall(r'<path d="([^"]+)"', text):
            parse_path(d, t)
        glyphs[ch], widths[ch] = pen.glyph(), adv
name = lambda c: 'uni%04X' % ord(c)
order = ['.notdef', 'space'] + [name(c) for c in glyphs]
cmap = {ord(c): name(c) for c in glyphs}
cmap |= {ord(c.lower()): n for c, n in ((c, name(c)) for c in glyphs) if c.isalpha()} | {32: 'space', 0xA0: 'space', 0x2013: name('-')}
fb = FontBuilder(1000, isTTF=True)
fb.setupGlyphOrder(order); fb.setupCharacterMap(cmap)
empty = TTGlyphPen(None).glyph()
fb.setupGlyf({'.notdef': empty, 'space': empty} | {name(c): g for c, g in glyphs.items()})
glyf = fb.font['glyf']
fb.setupHorizontalMetrics({'.notdef': (500, 0), 'space': (260, 0)} | {name(c): (widths[c], glyf[name(c)].xMin) for c in glyphs})
fb.setupHorizontalHeader(ascent=760, descent=-60)
fb.setupNameTable({'familyName': 'FE Kennzeichen', 'styleName': 'Regular', 'copyright': 'Nach Anlage 4 FZV (amtliches Werk)'})
fb.setupOS2(sTypoAscender=760, sTypoDescender=-60, sTypoLineGap=0, usWinAscent=760, usWinDescent=60, sCapHeight=CAP)
fb.setupPost()
fb.font.flavor = 'woff2'; fb.save(sys.argv[2])
print(len(glyphs), 'Zeichen,', pathlib.Path(sys.argv[2]).stat().st_size, 'Bytes')
