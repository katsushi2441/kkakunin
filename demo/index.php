<?php
// デモのトップ：Kurage 確認申請 の説明。画面は kkakunin.php
$url = 'https://proto.exbridge.jp/kkakunin/';
$kapp = '4a60f8d5d061b3a5';   // Kurage App Store の商品の番号（出品したら入れる）
$title = '建築確認申請の書類づくりを、点検と建築士の確認まで支えるシステム（Kurage 確認申請）';
$desc = '建築確認申請の図面と申請書類を作る人と、建築士が使うシステムのデモです。住所から用途地域・建ぺい率・容積率を引き、面積表から建ぺい率と容積率を計算し、書類どうしの数字の食い違いを探します。提出用を出せるのは、建築士が確認した版だけです。';
$share = '【Kurage 確認申請】建築確認申請の書類づくりを支えるシステム。建ぺい率・容積率の計算、書類どうしの食い違い探し、検査機関からの指摘の管理。提出用は、建築士が確認した版だけ。架空の例で試せます。';
$faq = array(
    array('このシステムは、建築確認申請を代わりに出してくれますか？', '出しません。申請書類を作る人と建築士が使う、点検と記録のシステムです。適法かどうかの判断もしません。計算できるものを規則で出し、どの数からどう計算したかと、根拠の条文を出します。'),
    array('建ぺい率・容積率は、どう計算しますか？', 'CAD が出した面積表（敷地面積・建築面積・各階の床面積）を、CSV か貼り付けで入れます。建築面積の合計 ÷ 敷地面積、床面積の合計 ÷ 敷地面積を計算し、指定の建ぺい率・容積率と比べます。角地などの緩和、前面道路の幅による制限、容積率に入れない部分は、計算に入れていません。「人が確かめる項目」として出します。'),
    array('図面を AI に読ませて、寸法を測りますか？', '測りません。図面の PDF と画像は預かるだけです。数は、CAD の面積表と、人が入れた値だけを使います。'),
    array('AI は、どこに使っていますか？', '書類どうしの食い違い探しと、検査機関からの指摘への回答の下書きの2つだけです。AI が挙げた食い違いには、どの書類のどの行を見たかが付きます。渡した書類にその行が無いものは、捨てます。'),
    array('10㎡以内の増築は、確認申請が要らないと出ますか？', '建築基準法第6条第2項（防火地域及び準防火地域の外で、増築に係る部分の床面積の合計が10㎡以内）に当たるかを、面積表と防火の指定から計算します。当たるときも「申請は要りません」とは言い切らず、建築士が確かめる項目として出します。'),
    array('用途地域や建ぺい率は、どこから取りますか？', '住所から「Kurage 都市計画ナビ」を引いて、案件に入れます。出どころと、取った日が残ります。国土交通省の都市計画決定GISデータにもとづく参考の情報なので、窓口で確かめる項目として出します。引けないときは、手で入れます。'),
    array('資格の無い人が、設計者の欄に名前を入れられますか？', '入れられません。設計者・代理者の欄は、建築士として登録番号つきで登録した人から選ぶだけで、名前を手で打つ欄がありません。'),
    array('Claude Code などの AI から使えますか？', '使えます（MCP）。案件・点検の結果・指摘を読み、指摘の回答の下書きを書くところまでです。「確認した」を押す命令は作っていません。このデモでは閉じています。'),
);
$ld = array('@context' => 'https://schema.org', '@graph' => array(
    array('@type' => 'WebPage', 'name' => $title, 'url' => $url, 'description' => $desc, 'inLanguage' => 'ja'),
    array('@type' => 'SoftwareApplication', 'name' => 'Kurage 確認申請', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web（PHP）', 'url' => $url, 'image' => $url . 'kkakunin-ogp.png', 'description' => $desc, 'publisher' => array('@type' => 'Organization', 'name' => '株式会社エクスブリッジ', 'url' => 'https://exbridge.jp/')),
    array('@type' => 'FAQPage', 'mainEntity' => array_map(fn($q) => array('@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => array('@type' => 'Answer', 'text' => $q[1])), $faq)),
    array('@type' => 'BreadcrumbList', 'itemListElement' => array(array('@type' => 'ListItem', 'position' => 1, 'name' => 'デモ一覧', 'item' => 'https://proto.exbridge.jp/'), array('@type' => 'ListItem', 'position' => 2, 'name' => 'Kurage 確認申請', 'item' => $url))),
));
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?><!doctype html>
<html lang="ja"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="canonical" href="<?= e($url) ?>">
<meta name="robots" content="index,follow,max-image-preview:large">
<meta name="color-scheme" content="light only">
<meta property="og:type" content="website"><meta property="og:site_name" content="株式会社エクスブリッジ">
<meta property="og:title" content="<?= e($title) ?>"><meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($url) ?>"><meta property="og:image" content="<?= e($url) ?>kkakunin-ogp.png"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta property="og:locale" content="ja_JP">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:image" content="<?= e($url) ?>kkakunin-ogp.png">
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<style>
:root{--b:#2b5fa8;--bd:#1d457d;--ink:#1b2329;--mut:#55626c;--line:#cfdcef;--paper:#f5f8fc}
*{box-sizing:border-box}html,body{overflow-x:hidden;max-width:100%}
body{margin:0;background:var(--paper);color:var(--ink);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","Hiragino Sans","Noto Sans JP",sans-serif;line-height:1.8}
img{max-width:100%;height:auto}a{color:var(--bd)}
.wrap{width:min(1060px,calc(100% - 32px));margin:0 auto}
header{background:#fff;border-bottom:1px solid var(--line)}
header .wrap{display:flex;align-items:center;gap:10px;padding:12px 0}
header a.brand{display:flex;align-items:center;gap:9px;color:var(--ink);text-decoration:none;font-weight:900}
.brand-mark{width:32px;height:32px;object-fit:contain}
.hero{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,.8fr);gap:28px;align-items:center;padding:36px 0 18px}
.hero>*{min-width:0}
.eyebrow{display:inline-block;background:#e3ecf8;color:var(--bd);border-radius:99px;padding:4px 12px;font-size:12.5px;font-weight:900}
h1{font-size:clamp(25px,5.4vw,40px);line-height:1.35;margin:12px 0}
.lead{color:var(--mut);font-size:16.5px;margin:0 0 14px}
.mascot{width:240px;height:auto;object-fit:contain;justify-self:center}
.btns{display:flex;gap:10px;flex-wrap:wrap}
.btn{display:inline-flex;align-items:center;gap:6px;background:var(--b);color:#fff;font-weight:900;text-decoration:none;padding:13px 24px;border-radius:999px;border:0;font-size:16px;font-family:inherit;cursor:pointer}
.btn.ghost{background:#fff;color:var(--bd);border:1.5px solid var(--b)}
.pshare{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 18px}
.pshare .btn{padding:7px 15px;font-size:13.5px;background:#fff;color:var(--ink);border:1.5px solid #a9c3e6}
.pshare .btn.xb{background:#1b2329;color:#fff;border-color:#1b2329}.pshare .ok{font-size:13px;color:var(--bd);font-weight:800}
.hint{font-size:13px;color:var(--mut);margin-top:8px}
section{padding:22px 0}
h2{font-size:23px;margin:0 0 12px}
h3{font-size:17px;margin:0 0 6px}
.grid3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.grid2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:18px 20px;box-shadow:0 1px 2px rgba(20,40,25,.04);min-width:0}
.card p{margin:0;font-size:15px;color:#2c373f}
.tag{display:inline-block;font-size:12px;font-weight:900;color:var(--bd);background:#e3ecf8;border-radius:99px;padding:2px 10px;margin-bottom:8px}
.rule{border-left:6px solid var(--b)}
.scroll-x{overflow-x:auto;-webkit-overflow-scrolling:touch}
table{border-collapse:collapse;width:100%;font-size:14.5px;background:#fff}th,td{border:1px solid var(--line);padding:8px 10px;text-align:left;vertical-align:top}th{background:#e3ecf8}
.steps{counter-reset:s;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.steps .card::before{counter-increment:s;content:counter(s);display:inline-flex;width:30px;height:30px;border-radius:50%;background:var(--b);color:#fff;font-weight:900;align-items:center;justify-content:center;margin-bottom:8px}
details{background:#fff;border:1px solid var(--line);border-radius:12px;padding:12px 16px;margin:0 0 10px}
summary{font-weight:800;cursor:pointer}details p{margin:8px 0 0;color:#2c373f}
footer{padding:26px 0 36px;text-align:center;font-size:13px;color:var(--mut)}footer a{color:var(--mut)}
@media(max-width:820px){.hero,.grid3,.grid2,.steps{grid-template-columns:minmax(0,1fr)}.mascot{width:150px}}</style><?php if (($_SERVER['HTTP_HOST'] ?? '') === 'proto.exbridge.jp'): ?><script>(function(){var s=document.createElement("script");s.src="https://kurage.exbridge.jp/simpletrack.php?url="+encodeURIComponent(location.href)+"&ref="+encodeURIComponent(document.referrer);s.async=true;document.head.appendChild(s)})();</script><?php endif; ?></head><body>
<header><div class="wrap"><a class="brand" href="./"><img class="brand-mark" src="https://exbridge.jp/images/logo-mark-128.png" width="32" height="32" alt="株式会社エクスブリッジ">Kurage 確認申請</a></div></header>
<main class="wrap">
<div class="hero">
  <div>
    <span class="eyebrow">建築確認申請の書類を作る人と、建築士へ</span>
    <h1>建築確認申請の書類を、<br>点検してから建築士へ。</h1>
    <p class="lead">住所から用途地域・建ぺい率・容積率を引き、CAD の面積表から建ぺい率と容積率を計算し、書類どうしの数字の食い違いを探します。計算には、どの数からどう出したかと、根拠の条文が付きます。提出用を出せるのは、建築士が「確認した」を押した版だけです。</p>
    <div class="pshare">
      <a class="btn xb" target="_blank" rel="noopener" href="https://x.com/intent/post?<?= e(http_build_query(array('text' => $share, 'url' => $url . '#ref=x-share-kkakunin'))) ?>">𝕏 Xで共有</a>
      <button class="btn cp" type="button" data-copy="<?= e($share . "\n" . $url . '#ref=copy-kkakunin') ?>">紹介文とURLをコピー</button>
      <span class="ok" hidden>コピーしました</span>
    </div>
    <div class="btns"><a class="btn" href="kkakunin.php?as=hojo">作成の補助の画面を開く</a> <a class="btn ghost" href="kkakunin.php?as=shi">建築士の画面を開く</a><?php if ($kapp !== ''): ?> <a class="btn ghost" href="https://kappstore.exbridge.jp/app.php?id=<?= e($kapp) ?>#ref=kkakunin-demo">導入版を見る</a><?php endif; ?></div>
    <p class="hint">入っているのは、<b>架空の例</b>です。会社・人・番地・面積・指摘は、すべて作りものです。あなた専用で、2日で消えます。デモの AI は回数に上限があります。</p>
  </div>
  <img class="mascot" src="kkakunin-mascot.png" width="213" height="240" alt="Kurage のマスコット">
</div>
<section><h2>点検の画面と、建築士の確認</h2><img src="kkakunin-gamen.png" width="1500" height="900" alt="左は、建ぺい率の計算と根拠を並べた点検の画面。中央は、面積表と申請書の下書きの食い違い。右は、建築士の確認の画面" style="border:1px solid var(--line);border-radius:14px;display:block"></section>
<section><h2>まず試すこと</h2><div class="steps">
  <div class="card"><h3>食い違いを見つける</h3><p>CAD の図面が変わって面積表を入れ直したのに、申請書の下書きが前のままの案件です。どの書類の、どの欄の、どの値が違うかが出ます。</p><p style="margin-top:10px"><a href="kkakunin.php?p=case&amp;id=2&amp;t=check&amp;as=hojo">新築の案件の点検を開く</a></p></div>
  <div class="card"><h3>10㎡以内の増築を見る</h3><p>物置を9.93㎡、増築する案件です。準防火地域の中なので、第6条第2項には当たらないと計算されます。防火の指定を変えると、結果が変わります。</p><p style="margin-top:10px"><a href="kkakunin.php?p=case&amp;id=3&amp;t=check&amp;as=hojo">物置の増築の点検を開く</a></p></div>
  <div class="card"><h3>建築士として確認する</h3><p>建築士の画面で、人が確かめる項目に印を付け、「確認した」を押します。そのあと案件を直すと、確認が外れます。</p><p style="margin-top:10px"><a href="kkakunin.php?p=case&amp;id=1&amp;t=ok&amp;as=shi">確認した版を開く</a></p></div>
</div></section>
<section><h2>できること</h2><div class="grid3">
  <div class="card"><span class="tag">案件</span><h3>頼まれた仕事を1件ずつ</h3><p>建築会社、建て主、敷地の住所、工事の種類（新築・増築・大規模の修繕・模様替）、提出先の検査機関を登録します。</p></div>
  <div class="card"><span class="tag">敷地</span><h3>住所から、用途地域を引く</h3><p>Kurage 都市計画ナビを引いて、用途地域・建ぺい率・容積率・防火の指定を案件に入れます。出どころと、取った日が残ります。</p></div>
  <div class="card"><span class="tag">面積表</span><h3>CAD の値を、そのまま</h3><p>敷地面積・建築面積・各階の床面積を、CSV か貼り付けで入れます。既存と増築を分けます。図面から寸法は測りません。</p></div>
  <div class="card"><span class="tag">点検</span><h3>規則で計算し、根拠を出す</h3><p>建ぺい率、容積率、確認の申請が要る場合に当たるか（建築基準法第6条）。条文は、e-Gov から取り出した本文を出します。</p></div>
  <div class="card"><span class="tag">下書き</span><h3>申請書の、欄と値の一覧</h3><p>確認申請書（別記第二号様式）と建築計画概要書（別記第三号様式）の欄に、案件と面積表の値を入れます。印刷・CSV・JSON で出せます。</p></div>
  <div class="card"><span class="tag">指摘</span><h3>検査機関からの指摘を1件ずつ</h3><p>指摘の文、受けた日、直した図面・書類、回答の下書き、状態。回答の下書きは、AI にも書かせられます。</p></div>
  <div class="card"><span class="tag">確認</span><h3>建築士が押した版だけを出す</h3><p>押した人と日時が残ります。確認のあとに中身を変えると、確認が外れ、提出用は出せなくなります。</p></div>
  <div class="card"><span class="tag">役割</span><h3>作成の補助と、建築士</h3><p>設計者・代理者の欄には、登録番号つきで登録した建築士の名前だけが入ります。建築士は、自分の建築会社の案件だけを見ます。</p></div>
  <div class="card"><span class="tag">AI の入口</span><h3>Claude Code から読む（MCP）</h3><p>案件、点検の結果、指摘を読めます。書けるのは、指摘の回答の下書きだけです。</p></div>
</div></section>
<section><h2>守っている線</h2><div class="card rule"><p>適法かどうかを、システムも AI も判断しません。計算できるものは規則で出し、どの数からどう計算したかを出します。条文と様式の欄は、手で書き写さず、e-Gov 法令API から取り出しています。AI を使うのは、食い違い探しと、回答の下書きだけです。図面から寸法を測りません。</p></div></section>
<section><h2>できないこと</h2><div class="card rule"><p>条例の上乗せ、角地などの緩和、前面道路の幅による容積率の制限、容積率に入れない部分、斜線・高さの制限、日影、採光、構造計算、省エネの計算、用途の制限、接道、確認の特例の当てはめ、建築士法の上の判断は、扱っていません。画面に「人が確かめる項目」として出し、建築士が印を付けるまで、確認は押せません。改築・移転・用途の変更・工作物は、扱っていません。申請書は、様式そのものの再現ではなく、欄と値の一覧です。確認申請書の欄は、e-Gov に添付のある最後の版（2026年10月1日施行）から取り出しており、その後の改正の版は確かめられていません。検査機関へ送る機能はありません。実際の建築会社での試験は、まだしていません。</p></div></section>
<section><h2>よくある質問</h2><?php foreach ($faq as $q): ?><details><summary><?= e($q[0]) ?></summary><p><?= e($q[1]) ?></p></details><?php endforeach; ?></section>
</main>
<footer>株式会社エクスブリッジ　<a href="https://exbridge.jp/">exbridge.jp</a></footer>
<script>document.querySelectorAll('.cp').forEach(function(b){b.addEventListener('click',function(){navigator.clipboard.writeText(b.dataset.copy).then(function(){var o=b.parentNode.querySelector('.ok');o.hidden=false;setTimeout(function(){o.hidden=true},2000)})})})</script>
</body></html>
