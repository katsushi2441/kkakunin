#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""画面に出す条文と、様式の欄を、e-Gov 法令API の本文から機械的に取り出す。

  /usr/bin/python3 scripts/extract_law.py --fetch   # e-Gov から取り直す（data/law/ に置く）
  /usr/bin/python3 scripts/extract_law.py           # data/law/ → public/kkakunin_law.json

**条文と様式の欄を、手で書き写さない。** 条・項・号は本文の XML から、様式の欄は e-Gov の添付 PDF から
pdftotext で取り出す。取り出せないものは、止めて知らせる（黙って空にしない）。

様式について分かっていること（2026-12-31）:
  別記第二号様式（確認申請書）の添付 PDF は、2026-11-24 施行の版（令和8年国土交通省令第88号）では
  e-Gov に入っていない（Fig の src が空）。このため 2026-10-01 施行の版の PDF から取り出している。
  11月の改正で第二号様式の欄が変わったかどうかは、確かめられていない。
"""
import base64, io, json, os, re, subprocess, sys, urllib.parse, urllib.request, zipfile
import xml.etree.ElementTree as ET

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
LAWDIR = os.path.join(ROOT, "data", "law")
OUT = os.path.join(ROOT, "public", "kkakunin_law.json")
LAWS = {"法": ("建築基準法", "325AC0000000201"), "令": ("建築基準法施行令", "325CO0000000338"), "規則": ("建築基準法施行規則", "325M50004000040")}
FORM2_ASOF = "2026-10-01"   # 第二号様式の添付がある最後の版
# (法令, 条, 項, 号 or None)
WANT = [("法", "2", "1", "13"), ("法", "2", "1", "14"), ("法", "2", "1", "15"),
        ("法", "6", "1", None), ("法", "6", "1", "1"), ("法", "6", "1", "2"), ("法", "6", "1", "3"), ("法", "6", "2", None),
        ("法", "6_4", "1", None), ("法", "6_4", "1", "3"),
        ("法", "52", "1", None), ("法", "52", "2", None), ("法", "52", "7", None),
        ("法", "53", "1", None), ("法", "53", "2", None), ("法", "53", "3", None), ("法", "53", "6", None),
        ("令", "2", "1", "1"), ("令", "2", "1", "2"), ("令", "2", "1", "3"), ("令", "2", "1", "4"),
        ("規則", "1_3", "1", "1"), ("規則", "1_3", "1", "2")]
KAN = "〇一二三四五六七八九"


def kan(n: int) -> str:
    if n < 10: return KAN[n]
    if n < 20: return "十" + (KAN[n % 10] if n % 10 else "")
    return KAN[n // 10] + "十" + (KAN[n % 10] if n % 10 else "")


def clean(s: str) -> str: return re.sub(r"\s+", "", s)


def cite(law: str, art: str, para: str, item) -> str:
    a = art.split("_"); s = LAWS[law][0] + "第" + a[0] + "条" + ("の" + a[1] if len(a) > 1 else "")
    return s + "第" + para + "項" + ("第" + item + "号" if item else "")


def get(url: str) -> bytes:
    with urllib.request.urlopen(urllib.request.Request(url, headers={"User-Agent": "kkakunin-extract-law"}), timeout=300) as r: return r.read()


def fetch():
    os.makedirs(LAWDIR, exist_ok=True)
    for _, (_, fid) in LAWS.items():
        open(os.path.join(LAWDIR, fid + ".xml"), "wb").write(get("https://laws.e-gov.go.jp/api/1/lawdata/" + fid)); print("取った", fid)
    fid = LAWS["規則"][1]
    # 第三号様式: いまの版の XML に入っている添付（base64 の zip）から
    s = open(os.path.join(LAWDIR, fid + ".xml"), encoding="utf-8").read()
    z = zipfile.ZipFile(io.BytesIO(base64.b64decode(re.search(r"<ImageData>(.*?)</ImageData>", s, re.S).group(1))))
    src3 = form_src(s, "第三号様式"); rev = revision(fid, None)
    for f in os.listdir(LAWDIR):
        if f.startswith("form"): os.remove(os.path.join(LAWDIR, f))
    open(os.path.join(LAWDIR, f"form3_{rev}.pdf"), "wb").write(z.read(os.path.basename(src3)))
    # 第二号様式: いまの版に添付が無ければ、FORM2_ASOF の版から
    src2 = form_src(s, "第二号様式"); rev2 = rev
    if src2 == "":
        v2 = get(f"https://laws.e-gov.go.jp/api/2/law_data/{fid}?response_format=xml&law_full_text_format=xml&asof={FORM2_ASOF}").decode("utf-8")
        src2 = form_src(v2, "第二号様式"); rev2 = re.search(r"<revision_info>.*?<law_revision_id>([^<]+)", v2, re.S).group(1)
        if src2 == "": raise SystemExit("第二号様式の添付が、前の版にも無い")
    open(os.path.join(LAWDIR, f"form2_{rev2}.pdf"), "wb").write(get(f"https://laws.e-gov.go.jp/api/2/attachment/{rev2}?src=" + urllib.parse.quote(src2)))
    json.dump({"fetched": __import__("datetime").date.today().isoformat(), "rev": rev, "form2_rev": rev2, "form3_rev": rev, "form2_current": rev2 == rev}, open(os.path.join(LAWDIR, "fetched.json"), "w"), ensure_ascii=False)
    print("様式", rev2, rev)


def revision(fid: str, asof) -> str:
    v2 = get(f"https://laws.e-gov.go.jp/api/2/law_revisions/{fid}").decode("utf-8")
    cur = [r for r in json.loads(v2)["revisions"] if r.get("current_revision_status") == "CurrentEnforced"]
    return cur[0]["law_revision_id"]


def form_src(xml: str, title: str) -> str:
    i = xml.find(title + "</AppdxStyleTitle>")
    if i < 0: raise SystemExit("様式が見つからない: " + title)
    return re.search(r'<Fig src="([^"]*)"', xml[i:]).group(1)


def form(pdf: str, title: str) -> list:
    """様式の PDF から、面・項・細目の見出しを順に取り出す。同じ細目のくり返し（設計者の2人目など）は、初めの1つだけ。"""
    t = subprocess.run(["pdftotext", "-layout", pdf, "-"], capture_output=True, text=True, check=True).stdout
    if title not in clean(t)[:60]: raise SystemExit("様式の題が違う: " + pdf)
    rows = []; men = ""; top = ""; seen = set()
    for line in t.split("\n"):
        c = clean(line)
        if c.startswith("(注意)"): break
        m = re.search(r"\(第([一二三四五六七八九十]+)面\)", c)
        if m and "【" not in c and len(c) < 30: men = m.group(1); top = ""; continue
        m = re.match(r"^【(\d+)．(.*?)】", c)
        if m and men:
            top = m.group(1); k = (men, top, "")
            if k not in seen: seen.add(k); rows.append({"men": men, "no": top, "sub": "", "label": m.group(2)})
            continue
        m = re.match(r"^【([ア-ヶ])．(.*?)】", c)
        if m and men and top:
            k = (men, top, m.group(1))
            if k not in seen: seen.add(k); rows.append({"men": men, "no": top, "sub": m.group(1), "label": m.group(2)})
    if len(rows) < 30: raise SystemExit("様式の欄が少なすぎる: " + pdf)
    return rows


def main():
    if "--fetch" in sys.argv: fetch()
    meta = json.load(open(os.path.join(LAWDIR, "fetched.json")))
    out = {"meta": meta, "art": {}, "form": {}}
    roots = {k: ET.parse(os.path.join(LAWDIR, fid + ".xml")).getroot() for k, (_, fid) in LAWS.items()}
    for law, art, para, item in WANT:
        a = next((x for x in roots[law].iter("Article") if x.get("Num") == art), None)
        if a is None: raise SystemExit(f"条が見つからない: {law} {art}")
        p = next((x for x in a.findall("Paragraph") if x.get("Num") == para), None)
        if p is None: raise SystemExit(f"項が見つからない: {law} {art} {para}")
        if item:
            it = next((x for x in p.findall("Item") if x.get("Num") == item), None)
            if it is None: raise SystemExit(f"号が見つからない: {law} {art} {para} {item}")
            title = it.find("ItemTitle"); text = clean("".join(it.find("ItemSentence").itertext()))
            for sub in it.findall("Subitem1"): text += "　" + clean("".join(sub.itertext()))
        else: text = clean("".join(p.find("ParagraphSentence").itertext()))
        cap = a.find("ArticleCaption")
        out["art"][f"{law}:{art}:{para}" + (f":{item}" if item else "")] = {"cite": cite(law, art, para, item), "caption": clean("".join(cap.itertext())) if cap is not None else "", "text": text, "url": "https://laws.e-gov.go.jp/law/" + LAWS[law][1]}
    for no, title in (("2", "第二号様式"), ("3", "第三号様式")):
        f = [x for x in os.listdir(LAWDIR) if x.startswith(f"form{no}_")]
        if len(f) != 1: raise SystemExit("様式の PDF が1つでない: " + no)
        out["form"][no] = {"title": "建築基準法施行規則 別記" + title, "rev": f[0][6:-4], "rows": form(os.path.join(LAWDIR, f[0]), title)}
    # 確かめ: 規則1条の3が、2つの様式を名指ししていること
    assert "別記第二号様式" in out["art"]["規則:1_3:1:1"]["text"] and "別記第三号様式" in out["art"]["規則:1_3:1:2"]["text"]
    assert "十平方メートル以内" in out["art"]["法:6:2"]["text"] and "防火地域及び準防火地域外" in out["art"]["法:6:2"]["text"]
    assert "二以上の階数" in out["art"]["法:6:1:2"]["text"] and "二百平方メートルを超える" in out["art"]["法:6:1:2"]["text"]
    json.dump(out, open(OUT, "w", encoding="utf-8"), ensure_ascii=False, indent=1)
    print("条文", len(out["art"]), "様式の欄", {k: len(v["rows"]) for k, v in out["form"].items()}, "→", OUT)


if __name__ == "__main__":
    main()
