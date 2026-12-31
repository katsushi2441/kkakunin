#!/usr/bin/env python3
"""デモの入口に出す画面の絵を、試験で撮った画面から作る: 先に tests/e2e.py --demo → /usr/bin/python3 scripts/make_gamen.py"""
import pathlib
from PIL import Image
O = pathlib.Path(__file__).resolve().parent.parent / "outputs"; S = lambda n: Image.open(O / "shots" / f"{n}.png").convert("RGB"); c = Image.new("RGB", (1500, 900), "#dce6f3")
def top(im, word_y): return word_y
for i, (n, t) in enumerate((("dm_check", 560), ("dm_check", 3540), ("dm_ok1", 330))):
    m = S(n); t = min(t, max(0, m.height - 772)); k = m.crop((0, t, 390, t + 772)).resize((440, 871)); c.paste(k, (45 + i * 485, 14))
c.save(O / "kkakunin-gamen.png", optimize=True); print(O / "kkakunin-gamen.png")
