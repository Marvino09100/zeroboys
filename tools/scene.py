"""Zeichnet die Hintergrundszene (public/assets/scene.svg, palm.svg). Aufruf: python3 tools/scene.py"""
import math, random
from pathlib import Path

OUT = Path(__file__).resolve().parent.parent / "public/assets"
R = random.Random(6)
W, H, SHORE = 1920, 460, 350


def poly(pts, fill, extra=""):
    return f'<path d="M{" ".join(f"{x:.0f},{y:.0f}" for x, y in pts)}z" fill="{fill}"{extra}/>'


def palm(cx, cy, base_x, base_y, size, fill, fronds=11, seed=1, leaf=26):
    """Stamm plus gefiederte Wedel: Fiedern hängen entlang einer gebogenen Rippe."""
    r = random.Random(seed)
    t = size * 0.045
    d = [f"M{base_x - t * 1.5:.1f},{base_y:.1f}Q{(cx + base_x) / 2 - t * 2:.1f},{(cy + base_y) / 2:.1f} {cx - t * .7:.1f},{cy:.1f}"
         f"L{cx + t * .7:.1f},{cy:.1f}Q{(cx + base_x) / 2 + t:.1f},{(cy + base_y) / 2:.1f} {base_x + t * 1.5:.1f},{base_y:.1f}z"]
    for i in range(fronds):
        a = math.radians(-205 + 230 * i / (fronds - 1) + r.uniform(-6, 6))
        ln = size * r.uniform(.85, 1.08)
        ex, ey = cx + math.cos(a) * ln, cy + math.sin(a) * ln * .75 + ln * .42
        mx, my = cx + math.cos(a) * ln * .6, cy + math.sin(a) * ln * .95 - ln * .08
        up, down = [], []
        for k in range(leaf + 1):
            u = k / leaf
            x = (1 - u) ** 2 * cx + 2 * u * (1 - u) * mx + u * u * ex
            y = (1 - u) ** 2 * cy + 2 * u * (1 - u) * my + u * u * ey
            tx, ty = 2 * (1 - u) * (mx - cx) + 2 * u * (ex - mx), 2 * (1 - u) * (my - cy) + 2 * u * (ey - my)
            n = math.hypot(tx, ty) or 1
            tx, ty = tx / n, ty / n
            w = size * .30 * math.sin(math.pi * min(1, u * .86 + .1)) ** .8 * r.uniform(.8, 1.1)
            for side, acc, f in ((1, down, 1), (-1, up, .6)):
                nx, ny = -ty * side, tx * side
                acc.append((x + nx * size * .012, y + ny * size * .012))
                if k < leaf:
                    acc.append((x + nx * w * f * .75 + tx * w * .75, y + ny * w * f * .75 + ty * w * .75 + w * .28))
        pts = down + [(ex, ey)] + up[::-1]
        d.append("M" + " ".join(f"{x:.1f},{y:.1f}" for x, y in pts) + "z")
    return f'<path d="{"".join(d)}" fill="{fill}"/>'


def tower(x, w, h, front, side, lights):
    top, s = SHORE - h, w * .28
    o = [poly([(x, SHORE), (x, top), (x + w - s, top), (x + w - s, SHORE)], front),
         poly([(x + w - s, SHORE), (x + w - s, top), (x + w, top + s * .35), (x + w, SHORE)], side)]
    if h > 150:
        o.append(poly([(x + w * .15, top), (x + w * .15, top - 9), (x + w * .5, top - 9), (x + w * .5, top)], side))
    dark, lit = [], []
    for yy in range(int(top) + 12, SHORE - 14, 13):
        for xx in range(int(x) + 7, int(x + w - s) - 8, 12):
            if R.random() < lights:
                lit.append(f"M{xx},{yy}h7v5h-7z")
            elif R.random() < .5:
                dark.append(f"M{xx},{yy}h7v5h-7z")
    return "".join(o) + f'<path d="{"".join(dark)}" fill="{side}" opacity=".45"/><path d="{"".join(lit)}" fill="#ffe0a0"/>'


p = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}"><defs>'
     '<linearGradient id="h" x2="0" y2="1"><stop stop-color="#f58fa5" stop-opacity="0"/><stop offset="1" stop-color="#ffc27a" stop-opacity=".75"/></linearGradient>'
     '<linearGradient id="w" x2="0" y2="1"><stop stop-color="#8a5bb0"/><stop offset="1" stop-color="#231a47"/></linearGradient></defs>']
# Ferne Häuser
x = -20
while x < W:
    w, h = R.randint(40, 85), R.randint(35, 105)
    p.append(poly([(x, SHORE), (x, SHORE - h), (x + w, SHORE - h), (x + w, SHORE)], "#f3a0a6"))
    x += w + R.randint(-6, 30)
# Türme
for x, w, h in [(40, 92, 236), (150, 70, 170), (238, 84, 205), (372, 60, 128), (520, 74, 262), (606, 96, 150), (740, 66, 186),
                (905, 104, 226), (1022, 60, 290), (1096, 84, 160), (1262, 70, 122), (1400, 90, 248), (1504, 66, 178), (1610, 100, 210), (1742, 72, 268), (1830, 90, 150)]:
    p.append(tower(x, w, h, "#c678b4", "#8a5bb0", .12))
p.append(f'<path d="M0,{SHORE - 130}h{W}v130H0z" fill="url(#h)"/>')
# Ufergrün und kleine Palmen
g = [f"M0,{SHORE + 3}V{SHORE - 14}"]
for x in range(0, W + 1, 24):
    g.append(f"q12,{-R.randint(5, 17)} 24,{R.randint(-2, 2)}")
p.append(f'<path d="{"".join(g)}V{SHORE + 3}z" fill="#6b479c"/>')
for i, x in enumerate([85, 330, 455, 700, 850, 1210, 1240, 1360, 1580, 1700]):
    hh = R.randint(48, 78)
    p.append(palm(x, SHORE - hh, x + R.randint(-6, 6), SHORE, 21, "#553a8c", 9, i + 3, 6))
# Wasser
p.append(f'<path d="M0,{SHORE}h{W}v{H - SHORE}H0z" fill="url(#w)"/>')
for _ in range(120):
    y = SHORE + 5 + (R.random() ** 1.5) * 85
    x, ln = R.uniform(-40, W), R.uniform(25, 150) * (.5 + (y - SHORE) / 80)
    c = R.choice(["#ffb98a", "#f58fa5", "#5a3f98", "#5a3f98", "#c678b4"])
    p.append(f'<path d="M{x:.0f},{y:.0f}q{ln / 2:.0f},{-2.6:.1f} {ln:.0f},0q{-ln / 2:.0f},{2.6:.1f} {-ln:.0f},0z" fill="{c}" opacity="{max(.12, .75 - (y - SHORE) / 120):.2f}"/>')
# Hochbrücke
def road(x):
    return SHORE - 26 - 46 * max(0, (x - 1000) / 920) ** 1.1
top = [(x, road(x)) for x in range(980, W + 21, 40)]
for x in range(1040, W, 118):
    y = road(x) + 8
    p.append(poly([(x - 20, y), (x + 20, y), (x + 9, y + 17), (x + 9, SHORE + 12), (x - 9, SHORE + 12), (x - 9, y + 17)], "#4a3385"))
p.append(poly(top + [(x, y + 13) for x, y in top[::-1]], "#6b479c"))
p.append(poly([(x, y - 4) for x, y in top] + top[::-1], "#e9a9c4"))
for x in (1130, 1290, 1335, 1560, 1700, 1790):
    y = road(x + 13) - 4
    p.append(f'<path d="M{x},{y:.0f}v-5l6,-1 5,-5h11l5,5 5,1v5z" fill="#4a3385"/>')
# Yacht
p.append(f'<path d="M600,{SHORE + 22}h118l-16,15h-92zM628,{SHORE + 22}l9,-12h44l12,12zM644,{SHORE + 10}l5,-8h24l7,8z" fill="#ffe3bd"/><path d="M640,{SHORE + 20}l4,-6h36l6,6z" fill="#8a5bb0"/>')
# Vögel
for x, y, s in ((820, 40, 1), (862, 62, .8), (300, 70, .7)):
    p.append(f'<path transform="translate({x} {y}) scale({s})" d="M0,0q14,-13 26,2q14,-13 28,-5q-16,0 -27,13q-11,-13 -27,-10z" fill="#553a8c"/>')
p.append("</svg>")
(OUT / "scene.svg").write_text("".join(p))
(OUT / "palm.svg").write_text('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 620 760"><defs><linearGradient id="g" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="0" y2="760"><stop stop-color="#33246b"/><stop offset=".6" stop-color="#4b3388"/><stop offset="1" stop-color="#3a2873"/></linearGradient></defs>'
    + palm(330, 235, 400, 770, 270, "url(#g)", 12, 4, 17) + "</svg>")
