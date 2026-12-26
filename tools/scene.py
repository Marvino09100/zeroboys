"""Zeichnet die Ebenen der Startszene (public/assets/scene-*.svg). Aufruf: python3 tools/scene.py

Alle Ebenen teilen sich ein Koordinatensystem von 1920 x 900 und liegen im Browser übereinander.
Jede ist auf ihren Inhalt zugeschnitten; die Lage steht in style.css (top/height = Ausschnitt / 900)."""
import math, random
from pathlib import Path

OUT = Path(__file__).resolve().parent.parent / "public/assets"
R = random.Random(6)
W, H, SHORE = 1920, 900, 760


def poly(pts, fill, extra=""):
    return f'<path d="M{" ".join(f"{x:.0f},{y:.0f}" for x, y in pts)}z" fill="{fill}"{extra}/>'


def palm(cx, cy, base_x, base_y, size, fill, fronds=11, seed=1, leaf=26, trunk=.045):
    """Stamm plus gefiederte Wedel: Fiedern hängen entlang einer gebogenen Rippe."""
    r = random.Random(seed)
    t = size * trunk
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


def save(name, body, defs="", box=f"0 0 {W} {H}"):
    (OUT / name).write_text(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{box}"><defs>{defs}</defs>{body}</svg>')


def grad(id_, y1, y2, *stops):
    st = "".join(f'<stop offset="{o}" stop-color="{c}" stop-opacity="{a}"/>' for o, c, a in stops)
    return f'<linearGradient id="{id_}" gradientUnits="userSpaceOnUse" x1="0" x2="0" y1="{y1}" y2="{y2}">{st}</linearGradient>'


lights = []


def tower(x, w, h, kind):
    """Zweiseitiger Turm: helle Front, dunkle Seite. Fenster kommen auf eine eigene Ebene, damit sie nachts angehen."""
    top, s, o = SHORE - h, w * .3, []
    f = w - s
    if kind == "round":
        o.append(f'<path d="M{x},{SHORE}V{top + 16}q{w / 2},-32 {w},0V{SHORE}z" fill="url(#f)"/><path d="M{x + f},{SHORE}V{top + 3}q{s * .7:.0f},4 {s:.0f},13V{SHORE}z" fill="url(#s)"/>')
        o.append('<path d="' + "".join(f"M{x},{y}q{w / 2},9 {w},0" for y in range(top + 30, SHORE - 10, 11)) + '" fill="none" stroke="#6d47a6" stroke-width="3" opacity=".45"/>')
    else:
        o.append(poly([(x, SHORE), (x, top), (x + f, top), (x + f, SHORE)], "url(#f)"))
        o.append(poly([(x + f, SHORE), (x + f, top), (x + w, top + s * .4), (x + w, SHORE)], "url(#s)"))
        if kind == "step":
            o.append(poly([(x + w * .14, top), (x + w * .14, top - 34), (x + w * .5, top - 34), (x + w * .5, top)], "url(#f)") + poly([(x + w * .5, top), (x + w * .5, top - 34), (x + w * .62, top - 28), (x + w * .62, top)], "url(#s)"))
            o.append(f'<path d="M{x + w * .32:.0f},{top - 34}v-46" stroke="#6d47a6" stroke-width="3"/>')
        if kind == "slab":
            o.append('<path d="' + "".join(f"M{x + k:.0f},{top + 10}V{SHORE}" for k in range(9, int(f) - 4, 10)) + '" stroke="#6d47a6" stroke-width="4" opacity=".38"/>')
        if kind in ("grid", "step"):
            o.append('<path d="' + "".join(f"M{x + 6},{y}h{f - 12:.0f}" for y in range(top + 16, SHORE - 10, 16)) + '" stroke="#6d47a6" stroke-width="7" opacity=".32"/>')
    for y in range(top + 18, SHORE - 30, 16):
        for xx in range(int(x) + 8, int(x + f) - 10, 13):
            if R.random() < .2:
                lights.append(f"M{xx},{y}h8v6h-8z")
    return "".join(o)


# Ferne Stadt
far, x = [], -20
while x < W:
    w, h = R.randint(45, 100), R.randint(50, 190)
    far.append(f"M{x},{SHORE}v{-h}h{w}V{SHORE}z")
    x += w + R.randint(-14, 26)
save("scene-far.svg", f'<path d="{"".join(far)}" fill="url(#a)"/>', grad("a", SHORE - 190, SHORE, (0, "#d8689c", .75), (1, "#ffb98a", .9)), "0 560 1920 210")

# Türme, zum Wasser hin im Dunst
T = [(-20, 130, 226, "round"), (118, 84, 140, "slab"), (214, 108, 186, "grid"), (404, 76, 120, "slab"), (520, 96, 204, "grid"), (624, 120, 150, "grid"),
     (770, 84, 268, "round"), (930, 126, 318, "slab"), (1064, 74, 408, "step"), (1146, 104, 226, "grid"), (1300, 86, 170, "slab"),
     (1420, 112, 350, "round"), (1540, 80, 250, "grid"), (1640, 124, 300, "slab"), (1776, 88, 384, "step"), (1866, 90, 210, "grid")]
body = "".join(tower(*t) for t in T)
fg = grad("f", 350, SHORE, (0, "#b06bb8", 1), (.55, "#d77cab", 1), (1, "#ffb088", 1)) + grad("s", 350, SHORE, (0, "#5f3d9c", 1), (.6, "#8a55a8", 1), (1, "#cf7b9c", 1))
save("scene-city.svg", body, fg, "0 265 1920 500")
save("scene-lights.svg", f'<path d="{"".join(lights)}" fill="#ffe6a6"/>', "", "0 265 1920 500")

# Ufer mit kleinen Palmen, davor die Hochbrücke
g = [f"M0,{SHORE + 8}V{SHORE - 16}"]
for x in range(0, W + 1, 24):
    g.append(f"q12,{-R.randint(6, 22)} 24,{R.randint(-2, 2)}")
o = [f'<path d="{"".join(g)}V{SHORE + 8}z" fill="#5a3a94"/>']
for i, x in enumerate([60, 96, 350, 372, 470, 742, 890, 912, 1040, 1262, 1290, 1600]):
    hh = R.randint(66, 122)
    o.append(palm(x, SHORE - hh, x + R.randint(-10, 10), SHORE, 34, "#432d80", 9, i + 3, 7))
# Fahrbahn: gerade von (1000, 742) nach (1960, 618); die Autos fahren im Browser dieselbe Linie
ry = lambda x: 742 - (x - 1000) * 124 / 960
for x in range(1090, W + 60, 150):
    y = ry(x) + 12
    o.append(poly([(x - 30, y), (x + 30, y), (x + 12, y + 26), (x + 12, SHORE + 22), (x - 12, SHORE + 22), (x - 12, y + 26)], "#3a2873"))
o.append(poly([(1000, 742), (1960, 618), (1960, 640), (1000, 764)], "#573791") + poly([(1000, 735), (1960, 611), (1960, 621), (1000, 745)], "#f0a8bf"))
save("scene-shore.svg", "".join(o), "", "0 595 1920 195")

# Palmen im Vordergrund, einzeln, damit sie sich wiegen können
pg = grad("g", 0, 760, (0, "#26195a", 1), (.6, "#3b2778", 1), (1, "#1f1549", 1))
save("palm-a.svg", palm(330, 235, 400, 770, 270, "url(#g)", 12, 4, 17), pg, "0 0 640 760")
save("palm-b.svg", palm(300, 230, 215, 770, 255, "url(#g)", 11, 9, 16, .038), pg, "0 0 640 760")
