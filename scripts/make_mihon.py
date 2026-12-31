#!/usr/bin/env python3
"""デモの見本に入れる図面（架空の配置図）の PDF を作る: /usr/bin/python3 scripts/make_mihon.py → demo/demo_seed/mihon_haichi.pdf"""
import pathlib
from PIL import Image, ImageDraw, ImageFont
O = pathlib.Path(__file__).resolve().parent.parent / "demo" / "demo_seed" / "mihon_haichi.pdf"
F = "/usr/share/fonts/opentype/noto/NotoSansCJK-Regular.ttc"; f = lambda s: ImageFont.truetype(F, s)
im = Image.new("RGB", (1684, 1190), "white"); d = ImageDraw.Draw(im)
d.rectangle((40, 40, 1644, 1150), outline="black", width=3); d.rectangle((1204, 1010, 1644, 1150), outline="black", width=2)
d.text((1220, 1020), "配置図（架空の例）", font=f(34), fill="black"); d.text((1220, 1072), "A-02　縮尺 1/100　見本邸 新築工事", font=f(22), fill="black"); d.text((1220, 1108), "実在の敷地・建物ではありません", font=f(20), fill="#a11d1d")
d.rectangle((260, 220, 1060, 900), outline="black", width=4); d.text((270, 180), "敷地　132.00㎡", font=f(26), fill="black")
d.rectangle((420, 360, 900, 760), outline="black", width=6); d.text((470, 520), "計画建物（2階建）", font=f(28), fill="black"); d.text((470, 570), "建築面積　59.62㎡", font=f(28), fill="black")
d.rectangle((160, 940, 1160, 990), fill="#dddddd"); d.text((560, 946), "道路", font=f(26), fill="black")
d.line((1100, 120, 1100, 200), fill="black", width=3); d.polygon(((1100, 100), (1088, 130), (1112, 130)), fill="black"); d.text((1090, 205), "N", font=f(24), fill="black")
im.save(O, "PDF", resolution=144.0); print(O, O.stat().st_size)
