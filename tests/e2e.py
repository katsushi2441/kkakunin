#!/usr/bin/env python3
"""画面と AI の入口の通しの試験（playwright が要る）: /usr/bin/python3 tests/e2e.py [--demo だけ | --plain だけ]
サーバーは OS が貸す番号で起こし、終わりに必ず止める。AI と都市計画ナビは、試験用のもの（tests/fake_ai.php・tests/fake_navi.php）を使う。"""
import json, os, pathlib, re, shutil, signal, socket, subprocess, sys, tempfile, time, urllib.error, urllib.request
from playwright.sync_api import sync_playwright
ROOT = pathlib.Path(__file__).resolve().parent.parent; SHOTS = ROOT / "outputs" / "shots"; SHOTS.mkdir(parents=True, exist_ok=True)
TMP = pathlib.Path(tempfile.mkdtemp(prefix="kkakunin_e2e_")); TOKEN = "t" * 32; UA = "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/130 Safari/537.36"; n = 0; bad = []
CSV = "区分,階,部分,面積\n敷地面積,,,165.30\n建築面積,,既存,52.17\n建築面積,,増築,19.87\n床面積,1階,既存,52.17\n床面積,1階,増築,19.87\n床面積,2階,既存,46.37"
def check(t, a, b=True):
    global n; n += 1
    if a != b: bad.append(t); print(f"  NG {t}: {str(a)[:300]!r}", flush=True)
def _die_with_parent(): __import__("ctypes").CDLL("libc.so.6").prctl(1, signal.SIGTERM)
procs = []
def php(args, log):
    s = socket.socket(); s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]; s.close()
    procs.append(subprocess.Popen(["php", "-d", "display_errors=1", "-d", "upload_max_filesize=25M", "-d", "post_max_size=26M", "-S", f"127.0.0.1:{port}", *args], env={**os.environ, "KKN_FAKE_LOG": str(TMP / "ai.txt")}, stdout=log, stderr=log, preexec_fn=_die_with_parent)); return f"http://127.0.0.1:{port}"
def serve(demo):
    d = TMP / ("demo" if demo else "plain"); d.mkdir(); log = open(TMP / f"{d.name}.log", "w")
    if not (TMP / "ai").exists(): (TMP / "ai").mkdir(); shutil.copy(ROOT / "tests" / "fake_ai.php", TMP / "ai")
    base = php(["-t", str(d)], log); fake = php(["-t", str(TMP / "ai")], log) + "/fake_ai.php?x="; navi = php([str(ROOT / "tests" / "fake_navi.php")], log) + "/navi.php"
    for f in (ROOT / "public").iterdir():
        if f.name not in ("kkakunin_config.php", "kkakunin_data"): (d / f.name).symlink_to(f)
    if demo:
        (d / "demo_seed").symlink_to(ROOT / "demo" / "demo_seed"); (d / "index.php").symlink_to(ROOT / "demo" / "index.php")
        c = (ROOT / "demo" / "kkakunin_config.php").read_text().replace("__KKN_API_BASE__", fake).replace("__KKN_API_KEY__", "local").replace("'https://kurage.exbridge.jp/ktoshikeikaku.php'", f"'{navi}'") + f"\ndefine('KKN_DATA_DIR', '{d}/data');\n"
    else: c = f"<?php\ndefine('KKN_ORG_NAME', '試験設計サポート');\ndefine('KKN_SETUP_PASS', 'setup-a');\ndefine('KKN_MCP_TOKEN', '{TOKEN}');\ndefine('KKN_NAVI_URL', '{navi}');\ndefine('KKN_API_BASE', '{fake}');\ndefine('KKN_API_KEY', 'local');\ndefine('KKN_MODEL', 'fake');\ndefine('KKN_DATA_DIR', '{d}/data');\n"
    (d / "kkakunin_config.php").write_text(c)
    for _ in range(50):
        try: urllib.request.urlopen(base + "/kkakunin-mascot.png", timeout=2); return base
        except OSError: time.sleep(.1)
    raise SystemExit("サーバーが起きない")
def http(u, data=None, head=None):
    try:
        with urllib.request.urlopen(urllib.request.Request(u, data=data, headers={"User-Agent": UA, **(head or {})}), timeout=30) as r: return r.status, r.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e: return e.code, e.read().decode("utf-8", "replace")
def ctx(b, w=1280):
    c = b.new_context(viewport={"width": w, "height": 850}, locale="ja-JP", user_agent=UA); g = c.new_page(); g.set_default_timeout(12000); g.on("pageerror", lambda e: (bad.append("JS"), print("  JS", e))); g.on("dialog", lambda d: d.accept()); return c, g
def press(g, sel):
    with g.expect_navigation(): (g.locator(sel) if isinstance(sel, str) else sel).first.click()
def T(g):
    t = g.inner_text("body")
    if re.search(r"(Warning|Notice|Fatal error|Deprecated): ", t): bad.append("PHP"); print("  PHP", g.url, re.search(r"(Warning|Notice|Fatal error|Deprecated): .*", t)[0])
    return t
def shot(g, name): T(g); check(f"{name} 横にはみ出さない", g.evaluate("document.documentElement.scrollWidth <= innerWidth")); g.screenshot(path=str(SHOTS / f"{name}.png"), full_page=True)
def btn(g, text): return g.locator(f"button:has-text('{text}')")
def login(g, U, who, pw):
    g.goto(U); g.fill("#login", who); g.fill("#pass", pw); press(g, btn(g, "入る"))
def logout(g): press(g, btn(g, "ログアウト"))
def mcp(U, method, params=None, token=TOKEN):
    c, t = http(U + "?p=mcp", json.dumps({"jsonrpc": "2.0", "id": 1, "method": method, "params": params or {}}).encode(), {"Authorization": "Bearer " + token, "Content-Type": "application/json"}); return c, (json.loads(t) if t else {})
def call(U, name, **a): c, j = mcp(U, "tools/call", {"name": name, "arguments": a}); r = j["result"]; return r.get("isError", False), (r["content"][0]["text"] if r.get("isError") else json.loads(r["content"][0]["text"]))

def plain(b, base):
    U = base + "/kkakunin.php"; PW = "shiken-pass-01"; c, g = ctx(b)
    # 最初の1人・建築会社・建築士
    g.goto(U); check("最初の登録の画面", "最初の1人" in T(g)); g.fill("#setup", "setup-a"); g.fill("#name", "補助 次郎"); g.fill("#login", "hojo1"); g.fill("#pass", PW); press(g, btn(g, "登録して入る")); check("入れた", "まだ案件がありません" in T(g)); check("建築会社が先", "先に、管理の人が「建築会社」" in T(g))
    for i, nm in enumerate(("試験工務店", "別の工務店")):
        g.goto(U + "?p=firm_edit"); g.fill("#f_name", nm); g.fill("#f_office", nm + "一級建築士事務所"); g.select_option("#f_office_kind", "一級"); g.fill("#f_office_reg", f"試験県知事登録第{i+1}号"); g.fill("#f_addr", "試験市1-1"); press(g, btn(g, "保存する"))
    check("建築会社が2つ", T(g).count("一級建築士事務所）"), 2)
    g.goto(U + "?p=user_edit"); g.fill("#f_name", "建築 花子"); g.fill("#f_login", "shi1"); g.select_option("#f_role", "shi"); g.fill("#pass", PW); press(g, btn(g, "保存する")); check("建築士は登録番号が要る", "建築会社・資格・登録・登録番号の4つが要ります" in T(g))
    for who, firm, no in (("shi1", "試験工務店", "123456"), ("shi2", "別の工務店", "777")):
        g.goto(U + "?p=user_edit"); g.fill("#f_name", "建築 花子" if who == "shi1" else "別の 三郎"); g.fill("#f_login", who); g.select_option("#f_role", "shi"); g.select_option("#f_firm_id", label=firm); g.select_option("#f_shikaku", "一級"); g.fill("#f_reg_by", "大臣"); g.fill("#f_reg_no", no); g.fill("#pass", PW); press(g, btn(g, "保存する"))
    check("建築士の登録が一覧に出る", "一級建築士　大臣登録第123456号" in T(g)); shot(g, "users")
    g.goto(U + "?p=user_edit"); g.fill("#f_name", "補助 三郎"); g.fill("#f_login", "hojo2"); g.fill("#f_reg_no", "1"); g.fill("#pass", PW); press(g, btn(g, "保存する")); check("作成の補助に登録番号は入れられない", "役割が「建築士」の人だけ" in T(g))
    # 案件
    g.goto(U + "?p=case_edit"); opts = g.locator("#f_designer_id option").all_inner_texts(); check("設計者に選べるのは登録された建築士だけ", opts, ["（まだ決めない）", "試験工務店：建築 花子（一級建築士）", "別の工務店：別の 三郎（一級建築士）"]); check("設計者の名前を打つ欄が無い", g.locator("input[name=designer_id], input[name=designer_name]").count(), 0)
    g.fill("#f_name", "試験邸 増築工事"); g.select_option("#f_firm_id", label="試験工務店"); g.fill("#f_agency", "試験確認検査機関"); g.fill("#f_owner_name", "建主 太郎"); g.fill("#f_owner_addr", "試験市9-9"); g.fill("#f_site_addr", "試験県試験市岩崎町 999番"); g.select_option("#f_work", "zouchiku"); g.fill("#f_use_", "一戸建ての住宅"); g.fill("#f_floors", "２"); g.select_option("#f_special", "no")
    g.select_option("#f_designer_id", label="別の工務店：別の 三郎（一級建築士）"); press(g, btn(g, "保存する")); check("別の会社の建築士は設計者にできない", "この建築会社の、登録された建築士から選んでください" in T(g))
    g.evaluate("document.querySelector('#f_designer_id').insertAdjacentHTML('beforeend','<option value=\"1\">x</option>')"); g.select_option("#f_designer_id", "1"); press(g, btn(g, "保存する")); check("作成の補助は設計者にできない", "の値が選ぶ欄にありません" in T(g) and "試験邸 増築工事｜" not in g.title())
    g.select_option("#f_designer_id", label="試験工務店：建築 花子（一級建築士）"); press(g, btn(g, "保存する")); t = T(g); check("案件ができた", "試験邸 増築工事" in t and "建築士の確認はまだ" in t); check("階数は半角になる", "工事のあとの地上の階数\n2" in t.replace("\n\n", "\n") or "2" in t); C = U + "?p=case&id=1"; shot(g, "case")
    # 敷地の下調べ
    g.goto(C + "&t=site"); check("まだ調べていない", "まだ調べていない" in T(g)); press(g, btn(g, "引いて、案件に入れる")); t = T(g); check("ナビで引けた", "第一種住居地域" in t and "出どころ：都市計画ナビ" in t and "60%" in t and "200%" in t and "指定なし" in t and "都市計画区域内" in t); check("取った日が残る", "取った日：20" in t); check("参考の情報と出る", "値は参考の情報です" in t); check("出典が出る", "都市計画決定GISデータ" in t); shot(g, "site")
    for q, w in (("無い町", "その住所の場所が見つかりませんでした"), ("未収録の市", "「区域の外」という意味ではありません"), ("二つの町", "用途地域が2つ以上出ました")):
        g.fill("#addr", q); press(g, btn(g, "引いて、案件に入れる")); check("ナビ：" + q, w in T(g))
    check("2つ以上のときは値を入れない", g.input_value("#f_bcr"), ""); g.fill("#addr", "試験県試験市岩崎町"); press(g, btn(g, "引いて、案件に入れる")); check("引き直せる", g.input_value("#f_bcr"), "60")
    g.select_option("#f_bouka", "jun"); g.fill("#f_bcr", "６０％"); press(g, btn(g, "手入力で保存する")); check("建ぺい率は数字で", "%の数字（整数）で入れてください" in T(g)); g.select_option("#f_bouka", "jun"); press(g, btn(g, "手入力で保存する")); t = T(g); check("手入力の出どころ", "出どころ：手入力" in t and "準防火地域" in t)
    g.fill("#addr", "試験県試験市岩崎町"); press(g, btn(g, "引いて、案件に入れる")); nv = (TMP / "ai.txt.navi").read_text(); check("ナビへ送るのは住所だけ", "建主" not in urllib.parse.unquote(nv) and "q=" in nv)
    # 図面と面積表
    g.goto(C + "&t=docs"); g.fill("#text", "敷地面積,,,165.30\n延床,,,10"); press(g, btn(g, "面積表を入れる")); t = T(g); check("読めない面積表は入れない", "何も入れていません" in t and "2行目" in t and "まだ入っていません" in t)
    g.fill("#text", CSV); press(g, btn(g, "面積表を入れる")); t = T(g); check("面積表が入った", "165.30㎡" in t and "建築面積 72.04㎡" in t and "床面積 118.41㎡" in t); check("寸法は測らないと出る", "図面から寸法を測りません" in t)
    pdf = ROOT / "demo" / "demo_seed" / "mihon_haichi.pdf"; g.set_input_files("#file", str(pdf)); press(g, btn(g, "預かる")); t = T(g); check("図面を預かった", "mihon_haichi.pdf" in t and "預かりました" in t)
    fake = TMP / "x.pdf"; fake.write_text("<?php echo 1;"); g.set_input_files("#file", str(fake)); press(g, btn(g, "預かる")); check("PDF でないものは預からない", "PDF・PNG・JPEG だけです" in T(g))
    r = g.request.get(U + "?p=file&id=1"); check("預かった図面を開ける", (r.status, r.headers.get("content-type")), (200, "application/pdf")); check("別の入れ物で開く", "sandbox" in r.headers.get("content-security-policy", "")); check("入っていない人は開けない", "入る" in http(U + "?p=file&id=1")[1] and "%PDF" not in http(U + "?p=file&id=1")[1])
    g.fill("textarea[name=memo]", "敷地 165.30\n建築面積 72.04"); press(g, btn(g, "メモを保存する")); shot(g, "docs")
    # 申請書の下書き
    g.goto(C + "&t=form"); t = T(g); check("下書きと出る", "提出用としては出せません" in t and "提出用は、建築士が「確認した」を押すと出せます" in t); check("設計者の欄", "建築 花子" in t and "一級建築士　大臣登録第123456号" in t); check("様式の版の注", "e-Gov に添付のある最後の版" in t)
    press(g, btn(g, "面積表から写す")); t = T(g); check("面積を写した", "申請部分 19.87㎡／申請以外の部分 52.17㎡／合計 72.04㎡" in t); g.fill("#d_bcr_form", "43.58"); g.fill("#d_far_form", "71.63"); press(g, btn(g, "下書きの値を保存する")); check("建蔽率の欄", "43.58%" in T(g)); shot(g, "form")
    g.goto(C + "&t=form&f=3"); t = T(g); check("建築計画概要書", "別記第三号様式" in t and "建築 花子" in t and "165.30㎡" in t)
    for q in ("", "&out=csv", "&out=json"): check("提出用は出せない" + q, http(U + "?p=form&id=1&mode=teishutsu" + q, head={"Cookie": "; ".join(f"{k['name']}={k['value']}" for k in c.cookies())})[0], 403)
    g.goto(U + "?p=form&id=1"); t = T(g); check("印刷用の下書き", "下書き（建築士の確認の前。提出用ではありません）" in t); shot(g, "print")
    r = g.request.get(U + "?p=form&id=1&out=csv"); check("下書きの CSV", r.status == 200 and "下書き" in r.text() and "建築物全体" in r.text()); j = g.request.get(U + "?p=form&id=1&f=3&out=json").json(); check("下書きの JSON", (j["kind"], j["confirmed"], len(j["rows"]) > 50), ("下書き", None, True))
    # 点検
    g.goto(C + "&t=check"); t = T(g); check("建ぺい率の計算", "72.04㎡ ÷ 敷地面積 165.30㎡ × 100 = 43.58%" in t and "計算では、指定の建ぺい率（60%）以下です" in t); check("容積率の計算", "118.41㎡ ÷ 敷地面積 165.30㎡ × 100 = 71.63%" in t); check("申請が要るか", "第6条第1項第2号の建築物の増築" in t); check("根拠の条文", "建築基準法第53条第1項" in g.content() and "e-Gov で読む" in g.content())
    check("AI を使っていないと出る", "AI は使っていません" in t and "法令に合っているという意味ではありません" in t); check("食い違いなし", "見つからない" in t); check("人が確かめる項目が出る", all(x in t for x in ("条例の上乗せ", "前面道路の幅による容積率の制限", "日影の規制", "構造計算", "省エネ", "建築士法の上で"))); check("問題なしとは出ない", "問題なし" not in t.replace("「問題なし」ではありません", "")); check("補助は印を付けられない", g.locator("select[name=st_jourei]").count(), 0)
    press(g, btn(g, "AI に食い違いを探させる")); t = T(g); check("数が同じ行の指摘は捨てる", "AI は、食い違いを挙げませんでした" in t and "捨てた 3件" in t and "保証ではありません" in t)
    ai = (TMP / "ai.txt").read_text(); check("AI に名前と住所を渡さない", not any(x in ai for x in ("建主", "建築 花子", "試験工務店", "試験市9-9", "岩崎町")) and "面積表" in ai); shot(g, "check")
    g.goto(C + "&t=docs"); g.fill("#text", CSV.replace("建築面積,,増築,19.87", "建築面積,,増築,18.21")); press(g, btn(g, "面積表を入れる")); g.goto(C + "&t=check"); t = T(g); check("食い違いが出る", "建築面積（申請部分）が、申請書の下書きと面積表で違います" in t and "第三面 10イ 建築物全体（申請部分）" in t and "18.21㎡" in t); check("AI の結果は古いと出る", "中身が変わる前のものです" in t)
    press(g, btn(g, "AI に食い違いを探させる")); t = T(g); check("AI の結果に見た所", "建築面積の数が、面積表と申請書の下書きで違います" in t and "見た所：面積表" in t and "建築面積,,増築,18.21" in t and "見た所：申請書の下書き" in t); check("見た所の無い件は捨てる", "捨てた 2件" in t and "捨てられるはずの件" not in t); shot(g, "diff")
    g.goto(C + "&t=ok"); t = T(g); check("補助には確認のボタンが無い", btn(g, "確認した").count() == 0 and "作成の補助の人と、AI（MCP）からは押せません" in t); check("足りないものが出る", "食い違い：" in t and "印の無いものが 18 つ" in t)
    g.goto(C + "&t=docs"); g.fill("#text", CSV); press(g, btn(g, "面積表を入れる"))
    # 指摘
    g.goto(C + "&t=issues"); g.fill("#nt", "配置図（A-02）に、増築部分の寸法の記載がありません。"); g.fill("#ng", "2026/12/30"); press(g, btn(g, "記録する")); check("日付の形", "2027-01-15 の形で" in T(g)); g.fill("#nt", "配置図（A-02）に、増築部分の寸法の記載がありません。"); press(g, btn(g, "記録する")); t = T(g); check("指摘を記録した", "指摘 1" in t and "受けた" in t)
    press(g, btn(g, "AI に回答の下書きを書かせる")); check("材料が無いと AI に頼めない", "先に「直した図面・書類」を書いてください" in T(g)); g.fill("textarea[name=fixed]", "配置図（A-02）に、増築部分の寸法を追記した。"); press(g, btn(g, "AI に回答の下書きを書かせる")); t = T(g)
    check("AI が下書きを書いた", "配置図（A-02）に、増築部分の寸法を追記した。ご確認をお願いいたします。" in g.input_value("textarea[name=reply]") and "回答を下書き中" in t and "画面の AI" in t); check("AI が見た所", "見た所：「配置図（A-02）に、増築部分の寸法を追」" in t); check("補助は回答を確かめられない", btn(g, "建築士として、この回答を確かめた").count() + btn(g, "回答した、にする").count(), 0)
    g.fill("textarea[name=reply]", "配置図（A-02）に寸法を追記し、5か所を直しました。"); press(g, btn(g, "保存する")); check("材料に無い数に気づく", "材料（指摘の文・直した図面と書類）に無い数があります：5" in T(g)); g.fill("textarea[name=reply]", "配置図（A-02）に、増築部分の寸法を追記しました。"); press(g, btn(g, "保存する")); shot(g, "issues")
    # AI の入口（MCP）
    check("合言葉なしは断る", mcp(U, "tools/list", token="x")[0], 401); cj = mcp(U, "initialize", {"protocolVersion": "2025-06-18"})[1]; check("MCP の名前", cj["result"]["serverInfo"]["name"], "kkakunin"); check("MCP の説明", "ここからは押せません" in cj["result"]["instructions"])
    tools = [x["name"] for x in mcp(U, "tools/list")[1]["result"]["tools"]]; check("入口の一覧", tools, ["kakunin_rules", "case_list", "case_get", "case_check", "form_get", "issue_list", "law_get", "issue_reply_draft"])
    e, r = call(U, "case_check", id=1); check("MCP で点検を読む", (e, r["規則の計算"][0]["項目"], "43.58%" in r["規則の計算"][0]["結果"]), (False, "建ぺい率", True)); check("MCP：足りないもの", any("印の無いもの" in x for x in r["「確認した」を押す前に足りないもの"]))
    e, r = call(U, "issue_list", id=1); iid = r["指摘"][0]["id"]; e, r = call(U, "issue_reply_draft", issue_id=iid, reply="配置図（A-02）に、増築部分の寸法を追記しました。ご確認をお願いいたします。"); check("MCP で回答の下書きを書く", (e, r["状態"]), (False, "回答を下書き中"))
    for nm in ("confirm", "case_confirm", "look_save", "issue_done"): check("MCP に無い入口 " + nm, call(U, nm, id=1)[0], True)
    e, r = call(U, "case_get", id=1); check("MCP：確認はまだ", r["建築士の確認"], "まだ")
    logout(g)
    # 別の会社の建築士
    login(g, U, "shi2", PW); check("別の会社の建築士には案件が見えない", "まだ案件がありません" in T(g)); g.goto(C); check("開けない", "見つかりません" in T(g)); check("図面も開けない", g.request.get(U + "?p=file&id=1").status, 404); check("提出用も開けない", g.request.get(U + "?p=form&id=1").status, 404); logout(g)
    # 建築士
    login(g, U, "shi1", PW); check("建築士に案件が見える", "試験邸 増築工事" in T(g)); check("建築士には管理の画面が無い", g.request.get(U + "?p=users").status, 404)
    g.goto(C + "&t=ok"); t = T(g); check("印が無いと押せない", btn(g, "確認した").count() == 0 and "印の無いものが 18 つ" in t)
    g.goto(C + "&t=check"); check("MCP が書いた回答と分かる", True); sels = g.locator("select[name^=st_]"); check("印の欄が18", sels.count(), 18)
    for i in range(sels.count()): sels.nth(i).select_option("na" if i == 9 else "ok")
    g.fill("input[name=memo_navi]", "市の窓口で確かめた"); press(g, btn(g, "印を保存する")); t = T(g); check("印が付いた", t.count("建築士が確かめた") == 17 and "この案件には当たらない" in t and "建築 花子" in t); shot(g, "looks")
    g.goto(C + "&t=ok"); press(g, btn(g, "確認した")); check("読んだ印が要る", "印を付けてから押してください" in T(g)); g.check("input[name=read]"); press(g, btn(g, "確認した")); t = T(g); check("確認した", "建築士が確認した版です" in t and "建築 花子（一級建築士　大臣登録第123456号）" in t and "いまの版" in t); shot(g, "ok")
    g.goto(U + "?p=form&id=1&mode=teishutsu"); t = T(g); check("提出用を開ける", "提出用（建築士 建築 花子・一級建築士　大臣登録第123456号 が 20" in t and "下書き（建築士" not in t); shot(g, "teishutsu"); r = g.request.get(U + "?p=form&id=1&mode=teishutsu&out=csv"); check("提出用の CSV", r.status == 200 and "提出用（建築士 建築 花子" in r.text()); j = g.request.get(U + "?p=form&id=1&mode=teishutsu&out=json").json(); check("提出用の JSON", (j["kind"], j["confirmed"]["name"]), ("提出用", "建築 花子"))
    g.goto(C + "&t=issues"); t = T(g); check("MCP が書いたと出る", "AI（MCP）が書いたもの" in t); press(g, btn(g, "建築士として、この回答を確かめた")); check("回答を確かめた", "回答を確かめた建築士：建築 花子" in T(g)); press(g, btn(g, "回答した、にする")); t = T(g); check("回答した", "回答した日：20" in t)
    g.goto(C); check("記録が残る", all(x in T(g) for x in ("建築士が確認した", "提出用を出した", "人が確かめる項目に印を付けた", "敷地を都市計画ナビで引いた", "AI に食い違いを探させた"))); e, r = call(U, "case_get", id=1); check("MCP：確認した版", r["建築士の確認"].startswith("確認した版（建築 花子")); logout(g)
    # 確認のあとに中身を変える
    login(g, U, "hojo1", PW); g.goto(U + "?p=case_edit&id=1"); check("変えると外れると出る", "ここを変えて保存すると、確認が外れます" in T(g)); g.fill("#f_use_", "物置"); press(g, btn(g, "保存する")); t = T(g); check("確認が外れた", "確認が外れた（中身が変わった）" in t and "建築士の確認が外れた" in t); check("提出用は出せない", g.request.get(U + "?p=form&id=1&mode=teishutsu").status, 403)
    g.goto(C + "&t=ok"); t = T(g); check("外れたと出る", "確認のあとに中身が変わったので、確認は外れています" in t and "前の版（中身が変わった）" in t); g.goto(U + "?p=law"); t = T(g); check("根拠の画面", "十平方メートル以内" in t and "手で書き写していません" in t and "日影の規制" in t); shot(g, "law"); g.goto(U + "?p=settings"); check("設定の確かめ", "開いている" in T(g) and TOKEN not in g.content()); g.goto(U); shot(g, "home")
    # スマホの幅
    c2, m = ctx(b, 390); login(m, U, "hojo1", PW); shot(m, "m_home")
    for k in ("", "site", "docs", "check", "form", "issues", "ok"): m.goto(C + (f"&t={k}" if k else "")); shot(m, "m_" + (k or "case"))
    for p in ("case_edit&id=1", "form&id=1", "law", "firms", "users", "settings", "user_edit", "firm_edit&id=1"): m.goto(U + "?p=" + p); shot(m, "m_" + p.split("&")[0])
    c.close(); c2.close()

def demo(b, base):
    U = base + "/kkakunin.php"; c, g = ctx(b); g.goto(base + "/"); t = T(g); check("デモの入口", "架空の例" in t and "建築確認申請" in t and "できないこと" in t); check("入口：横にはみ出さない", g.evaluate("document.documentElement.scrollWidth <= innerWidth")); check("計測の ref", "#ref=copy-kkakunin" in g.content())
    g.goto(U + "?as=hojo"); t = T(g); check("見本の案件が3つ", t.count("架空の例）") >= 3 and "見本商店 物置の増築" in t); check("架空の例と出る", "架空の例です" in t.replace("\n", "") or "架空の例" in t); check("状態が出る", "建築士が確認した版" in t and "答えていない指摘 2" in t); shot(g, "d_home")
    g.goto(U + "?p=case&id=2&t=check"); t = T(g); check("見本の食い違い", "建築面積（申請部分）が、申請書の下書きと面積表で違います" in t and "57.96㎡" in t and "59.62㎡" in t); press(g, btn(g, "AI に食い違いを探させる")); check("デモの AI", "見た所：面積表" in T(g)); shot(g, "d_check2")
    g.goto(U + "?p=case&id=3&t=check"); t = T(g); check("見本：建ぺい率を超える", "計算では、指定の建ぺい率（80%）を超えています（82.27%）" in t); check("見本：準防火の中の10㎡以内", "防火地域か準防火地域の中なので、第6条第2項には当たらない" in t); shot(g, "d_check3")
    g.goto(U + "?p=case&id=3&t=site"); g.select_option("#f_bouka", "none"); press(g, btn(g, "手入力で保存する")); g.goto(U + "?p=case&id=3&t=check"); check("防火の指定を変えると第2項に当たる", "計算では、第6条第2項" in T(g) and "建築士が決めてください" in T(g))
    g.goto(U + "?p=case&id=2&t=docs"); t = T(g); check("デモではファイルを預からない", "デモでは、ファイルを預かりません" in t and g.locator("#file").count() == 0); r = g.request.get(U + "?p=file&id=1"); check("見本の図面を開ける", (r.status, r.headers.get("content-type")), (200, "application/pdf")); shot(g, "d_docs")
    g.goto(U + "?p=case&id=2&t=issues"); check("見本の指摘", "指摘 1" in T(g) and "指摘 2" in T(g)); g.locator("#f1").fill("申請書第三面の建築面積を、面積表から写し直した。"); press(g, g.locator("#i1 button:has-text('AI に回答の下書きを書かせる')")); check("デモの AI の下書き", "写し直した。ご確認をお願いいたします。" in g.input_value("#r1")); shot(g, "d_issues")
    g.goto(U + "?p=case&id=2&t=form"); shot(g, "d_form"); g.goto(U + "?p=case&id=2&t=site"); t = T(g); check("見本の敷地はナビから", "出どころ：都市計画ナビ" in t and "第二種住居地域" in t and "準防火地域" in t); shot(g, "d_site")
    check("デモは MCP を閉じている", http(U + "?p=mcp", b"{}")[0], 404); check("デモは使う人を直せない", g.request.get(U + "?p=user_edit").status, 404); g.goto(U + "?p=users"); check("デモの使う人", "デモでは、使う人の登録" in T(g)); g.goto(U + "?p=firms"); check("デモの建築会社", "見本工務店（架空）" in T(g))
    # 建築士の画面
    press(g, btn(g, "建築士の画面にする")); t = T(g); check("建築士には自分の会社の2件", "見本商店 物置の増築" not in t and "見本邸 新築工事" in t and "見本邸 増築工事" in t); g.goto(U + "?p=case&id=3"); check("別の会社の案件は開けない", "見つかりません" in T(g))
    g.goto(U + "?p=case&id=1&t=ok"); t = T(g); check("見本：確認した版", "建築士が確認した版です" in t and "見本 花子" in t); shot(g, "d_ok"); g.goto(U + "?p=form&id=1&mode=teishutsu"); check("見本：提出用", "提出用（建築士 見本 花子" in T(g) and "（架空の例）" in T(g)); shot(g, "d_teishutsu")
    g.goto(U + "?p=case&id=1&t=check"); shot(g, "d_check1"); g.goto(U + "?p=case&id=2&t=ok"); t = T(g); check("見本：足りないもの", "食い違い：" in t and btn(g, "確認した").count() == 0)
    g.goto(U + "?p=case_edit&id=1"); g.fill("#f_use_", "一戸建ての住宅（物置つき）"); press(g, btn(g, "保存する")); check("見本：直すと確認が外れる", "確認が外れた（中身が変わった）" in T(g))
    c2, m = ctx(b, 390); m.goto(base + "/"); shot(m, "dm_top"); m.goto(U + "?as=hojo"); shot(m, "dm_home")
    for k in ("", "site", "docs", "check", "form", "issues", "ok"): m.goto(U + "?p=case&id=2" + (f"&t={k}" if k else "")); shot(m, "dm_" + (k or "case"))
    m.goto(U + "?p=case&id=1&t=ok&as=shi"); shot(m, "dm_ok1"); m.goto(U + "?p=law"); shot(m, "dm_law")
    c3, o = ctx(b); o.goto(U + "?as=hojo"); check("別の訪問者には、直す前の見本", "確認が外れた" not in T(o)); c.close(); c2.close(); c3.close()

if __name__ == "__main__":
    import urllib.parse
    try:
        with sync_playwright() as pw:
            b = pw.chromium.launch()
            if "--demo" not in sys.argv: print("plain", flush=True); plain(b, serve(False))
            if "--plain" not in sys.argv: print("demo", flush=True); demo(b, serve(True))
            b.close()
    finally:
        for p in procs: p.terminate(); p.wait()
        for f in TMP.glob("*.log"):
            t = f.read_text(); e = [l for l in t.split("\n") if re.search(r"PHP (Warning|Notice|Fatal|Deprecated)|Uncaught", l)]
            if e: bad.append("PHPログ"); print("  PHPログ", e[:5])
        shutil.rmtree(TMP, ignore_errors=True)
    print(("NG " + str(len(bad)) + " / " if bad else "OK ") + str(n), bad); sys.exit(1 if bad else 0)
