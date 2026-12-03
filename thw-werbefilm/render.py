#!/usr/bin/env python3
"""Rendert einen ca. 32-sekündigen Werbefilm (Motion Graphics) für das Ehrenamt im THW.

Ausgabe: thw_werbefilm.mp4 (1920x1080, 30 fps, H.264 + AAC) im selben Ordner.
Benötigt: Python 3, numpy, Pillow, ffmpeg.
Aufruf:   python3 render.py
"""
import math
import os
import random
import subprocess
import wave

import numpy as np
from PIL import Image, ImageDraw, ImageFilter, ImageFont

W, H, FPS = 1920, 1080, 30
DUR = 32.0
HERE = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.join(HERE, "thw_werbefilm.mp4")
WAV = os.path.join(HERE, "_audio.wav")

BLUE = (0, 51, 153)
BLUE_LIGHT = (40, 110, 230)
NIGHT = (6, 10, 22)
WHITE = (255, 255, 255)
YELLOW = (255, 204, 0)

FONT_DIR = "/usr/share/fonts/opentype/inter"
_fonts = {}


def font(size, weight="Black"):
    key = (size, weight)
    if key not in _fonts:
        _fonts[key] = ImageFont.truetype(f"{FONT_DIR}/Inter-{weight}.otf", size)
    return _fonts[key]


def clamp(x, a=0.0, b=1.0):
    return max(a, min(b, x))


def ease(x):
    x = clamp(x)
    return 1 - (1 - x) ** 3


def fade(t, start, end, fin=0.4, fout=0.4):
    """Deckkraft 0..1 für ein Element, das zwischen start und end sichtbar ist."""
    if t < start or t > end:
        return 0.0
    return clamp(min((t - start) / fin, (end - t) / fout))


def text(img, s, size, y, t, start, end, color=WHITE, weight="Black", rise=40, x=None):
    a = fade(t, start, end)
    if a <= 0:
        return
    f = font(size, weight)
    layer = Image.new("RGBA", img.size, (0, 0, 0, 0))
    d = ImageDraw.Draw(layer)
    w = d.textlength(s, font=f)
    dy = (1 - ease((t - start) / 0.6)) * rise
    xx = (W - w) / 2 if x is None else x
    d.text((xx, y + dy), s, font=f, fill=color + (int(255 * a),))
    img.alpha_composite(layer)


# ---------------------------------------------------------------- Hintergründe
random.seed(7)
RAIN = [(random.uniform(0, W), random.uniform(0, H), random.uniform(18, 40)) for _ in range(260)]


def bg_night(img, t, beacon=0.0):
    d = ImageDraw.Draw(img)
    d.rectangle([0, 0, W, H], fill=NIGHT + (255,))
    # Blaulicht-Schwenk
    if beacon > 0:
        layer = Image.new("RGBA", (W, H), (0, 0, 0, 0))
        ld = ImageDraw.Draw(layer)
        cx = W / 2 + math.sin(t * 6.0) * W * 0.45
        for r, al in ((900, 30), (600, 45), (320, 70)):
            ld.ellipse([cx - r, H * 0.25 - r * 0.6, cx + r, H * 0.25 + r * 0.6],
                       fill=BLUE_LIGHT + (int(al * beacon),))
        layer = layer.filter(ImageFilter.GaussianBlur(80))
        img.alpha_composite(layer)
    # Regen
    rl = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    rd = ImageDraw.Draw(rl)
    for x0, y0, sp in RAIN:
        y = (y0 + t * sp * 60) % (H + 80) - 40
        x = (x0 - t * sp * 8) % W
        rd.line([x, y, x - 6, y + 34], fill=(150, 170, 210, 90), width=2)
    img.alpha_composite(rl)


def bg_blue(img):
    d = ImageDraw.Draw(img)
    for y in range(0, H, 4):
        k = y / H
        c = tuple(int(BLUE[i] * (1 - 0.35 * k)) for i in range(3))
        d.rectangle([0, y, W, y + 4], fill=c + (255,))


# ---------------------------------------------------------------- Illustrationen
def scene_flood(img, t, start):
    """Steigendes Wasser und eine wachsende Sandsackmauer."""
    p = clamp((t - start) / 2.0)
    d = ImageDraw.Draw(img)
    base = H * 0.78
    # Sandsäcke
    n_rows = int(1 + p * 4)
    for r in range(n_rows):
        y = base - r * 46
        offs = 0 if r % 2 == 0 else 55
        for i in range(9 - r):
            x = W * 0.5 - 300 + offs + r * 30 + i * 110 - 160
            d.rounded_rectangle([x, y - 40, x + 104, y], radius=18, fill=(196, 170, 120, 255),
                                outline=(120, 100, 70, 255), width=3)
    # Wasser links der Mauer
    level = base - 40 - p * 140
    pts = [(0, H)]
    for x in range(0, int(W * 0.30), 20):
        pts.append((x, level + math.sin(x / 60 + t * 4) * 10))
    pts += [(W * 0.30, H)]
    d.polygon(pts, fill=(40, 90, 170, 230))


def scene_power(img, t, start):
    """Notstromaggregat mit Lichtmast, der das Dunkel erhellt."""
    p = clamp((t - start) / 1.2)
    d = ImageDraw.Draw(img)
    cx = W / 2
    # Lichtkegel
    if p > 0.3:
        layer = Image.new("RGBA", (W, H), (0, 0, 0, 0))
        ld = ImageDraw.Draw(layer)
        flick = 0.85 + 0.15 * math.sin(t * 40)
        ld.polygon([(cx - 20, 330), (cx + 20, 330), (cx + 520, H), (cx - 520, H)],
                   fill=(255, 240, 180, int(90 * flick * ease((p - 0.3) / 0.7))))
        layer = layer.filter(ImageFilter.GaussianBlur(30))
        img.alpha_composite(layer)
    d.rectangle([cx - 6, 340, cx + 6, H * 0.8], fill=(180, 180, 190, 255))
    d.rounded_rectangle([cx - 70, 300, cx + 70, 345], radius=10,
                        fill=(255, 250, 220, 255) if p > 0.3 else (70, 70, 80, 255))
    d.rounded_rectangle([cx - 220, H * 0.78, cx + 220, H * 0.92], radius=14, fill=BLUE + (255,))
    d.text((cx - 70, H * 0.80), "THW", font=font(70), fill=WHITE + (255,))


def scene_rubble(img, t, start):
    """Trümmer, die von einer Hand voll Balken abgestützt werden."""
    p = ease((t - start) / 1.5)
    d = ImageDraw.Draw(img)
    random.seed(3)
    for i in range(14):
        x = W * 0.25 + random.uniform(0, W * 0.5)
        y = H * 0.62 + random.uniform(0, H * 0.25)
        s = random.uniform(50, 130)
        a = random.uniform(-0.6, 0.6) * (1 - p)
        pts = [(x + s * math.cos(a + k * math.pi / 2), y + s * 0.5 * math.sin(a + k * math.pi / 2))
               for k in range(4)]
        d.polygon(pts, fill=(110, 110, 120, 255), outline=(60, 60, 70, 255))
    # Abstützung
    for i, x in enumerate((W * 0.38, W * 0.5, W * 0.62)):
        h = 380 * clamp(p * 1.4 - i * 0.2)
        d.rectangle([x - 16, H * 0.88 - h, x + 16, H * 0.88], fill=(200, 150, 80, 255))
    d.rectangle([W * 0.3, H * 0.88 - 380 * p - 30, W * 0.7, H * 0.88 - 380 * p],
                fill=(200, 150, 80, int(255 * p)))


# ---------------------------------------------------------------- Frame
def frame(t):
    img = Image.new("RGBA", (W, H), (0, 0, 0, 255))

    if t < 8:
        bg_night(img, t, beacon=clamp((t - 3.6) / 0.6))
        text(img, "Wenn andere aufhören …", 110, H * 0.40, t, 0.5, 3.6)
        text(img, "… fangen wir an.", 140, H * 0.38, t, 4.0, 7.8, color=WHITE)
    elif t < 15:
        bg_night(img, t)
        if t < 10.4:
            scene_flood(img, t, 8.0)
            text(img, "Hochwasser.", 120, H * 0.12, t, 8.1, 10.3)
        elif t < 12.7:
            scene_power(img, t, 10.4)
            text(img, "Stromausfall.", 120, H * 0.08, t, 10.5, 12.6)
        else:
            scene_rubble(img, t, 12.7)
            text(img, "Einsturz.", 120, H * 0.12, t, 12.8, 14.9)
    elif t < 26:
        bg_blue(img)
        text(img, "Ehrenamtlich.", 130, H * 0.20, t, 15.2, 25.8)
        text(img, "Bundesweit.", 130, H * 0.38, t, 16.2, 25.8)
        text(img, "In deiner Nähe.", 130, H * 0.56, t, 17.2, 25.8, color=YELLOW)
        if t > 20.5:
            # Wischblende für den zweiten Block
            d = ImageDraw.Draw(img)
            wx = ease((t - 20.5) / 0.5) * W
            d.rectangle([0, 0, wx, H], fill=BLUE + (255,))
            text(img, "Keine Vorkenntnisse nötig.", 96, H * 0.30, t, 20.9, 25.8)
            text(img, "Wir bilden dich aus.", 96, H * 0.46, t, 21.7, 25.8, color=YELLOW)
            text(img, "Für Jüngere gibt es die THW-Jugend.", 56, H * 0.66, t, 22.6, 25.8,
                 weight="Regular")
    else:
        d = ImageDraw.Draw(img)
        d.rectangle([0, 0, W, H], fill=WHITE + (255,))
        p = ease((t - 26) / 0.8)
        d.rectangle([0, H * 0.5 - 6, W * p, H * 0.5 + 6], fill=BLUE + (255,))
        text(img, "Technisches Hilfswerk", 120, H * 0.30, t, 26.3, DUR + 1, color=BLUE)
        text(img, "Mach mit. Hilf mit.", 90, H * 0.56, t, 27.2, DUR + 1, color=(30, 30, 40))
        text(img, "thw.de", 64, H * 0.72, t, 28.2, DUR + 1, color=BLUE, weight="Bold")
        # Abblende
        if t > DUR - 1.0:
            ov = Image.new("RGBA", (W, H), (0, 0, 0, int(255 * clamp((t - DUR + 1.0)))))
            img.alpha_composite(ov)

    # weiche Aufblende am Anfang
    if t < 0.5:
        img.alpha_composite(Image.new("RGBA", (W, H), (0, 0, 0, int(255 * (1 - t / 0.5)))))
    return img.convert("RGB")


# ---------------------------------------------------------------- Ton
def make_audio():
    sr = 48000
    n = int(sr * DUR)
    t = np.arange(n) / sr
    rng = np.random.default_rng(1)
    # Regenrauschen (Teil 1)
    rain = rng.normal(0, 1, n)
    rain = np.convolve(rain, np.ones(8) / 8, mode="same") * 0.05 * np.clip((15 - t) / 2, 0, 1)
    # Tiefe Fläche (D-Moll -> F-Dur ab Sek. 15)
    def pad(freqs, env):
        s = sum(np.sin(2 * np.pi * f * t) + 0.3 * np.sin(4 * np.pi * f * t) for f in freqs)
        return s * env
    env1 = np.clip(t / 2, 0, 1) * np.clip((15.5 - t) / 1, 0, 1)
    env2 = np.clip((t - 14.5) / 1, 0, 1) * np.clip((DUR - t) / 1.5, 0, 1)
    music = 0.05 * pad([73.42, 110.0, 174.61], env1) + 0.05 * pad([87.31, 130.81, 220.0, 261.63], env2)
    # Pulsierender Herzschlag-Kick ab Sek. 4
    kick = np.zeros(n)
    beat = 60 / 96
    bt = 4.0
    while bt < DUR - 1.5:
        i = int(bt * sr)
        L = int(0.25 * sr)
        tt = np.arange(min(L, n - i)) / sr
        kick[i:i + len(tt)] += np.sin(2 * np.pi * (50 + 90 * np.exp(-tt * 30)) * tt) * np.exp(-tt * 12)
        bt += beat
    audio = rain + music + 0.35 * kick
    audio = audio / np.max(np.abs(audio)) * 0.8
    pcm = (audio * 32767).astype(np.int16)
    stereo = np.column_stack([pcm, pcm]).ravel()
    with wave.open(WAV, "wb") as w:
        w.setnchannels(2)
        w.setsampwidth(2)
        w.setframerate(sr)
        w.writeframes(stereo.tobytes())


def main():
    make_audio()
    cmd = ["ffmpeg", "-y", "-loglevel", "error",
           "-f", "rawvideo", "-pix_fmt", "rgb24", "-s", f"{W}x{H}", "-r", str(FPS), "-i", "-",
           "-i", WAV, "-c:v", "libx264", "-preset", "medium", "-crf", "20", "-pix_fmt", "yuv420p",
           "-c:a", "aac", "-b:a", "160k", "-shortest", "-movflags", "+faststart", OUT]
    proc = subprocess.Popen(cmd, stdin=subprocess.PIPE)
    total = int(DUR * FPS)
    for i in range(total):
        proc.stdin.write(frame(i / FPS).tobytes())
    proc.stdin.close()
    proc.wait()
    os.remove(WAV)
    print("fertig:", OUT)


if __name__ == "__main__":
    main()
