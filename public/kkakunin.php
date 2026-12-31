<?php
/**
 * Kurage 確認申請（kkakunin）
 *
 * 建築確認申請の図面と申請書類を作る「作成の補助」の人と、その建築会社の建築士が使う。
 * 案件 → 敷地の下調べ（Kurage 都市計画ナビ）→ 図面と面積表 → 点検（規則で計算）→ 申請書の下書き → 指摘の管理 → 建築士の確認。
 * 適法かどうかは判断しない。計算できるものは規則で出し、どの数からどう計算したかと、根拠の条文（e-Gov から取り出したもの）を出す。
 * 扱っていないものは「人が確かめる項目」として出す。提出用を出せるのは、建築士が「確認した」を押した版だけ。
 *
 *   ?p=            案件の一覧   ?p=case&id= 1つの案件（t= site 敷地・docs 図面と面積表・check 点検・form 申請書の下書き・issues 指摘・ok 建築士の確認）
 *   ?p=case_edit   案件の登録・直し   ?p=form 欄と値の一覧（印刷・CSV・JSON。mode=teishutsu は確認した版だけ）   ?p=file 預かった図面
 *   ?p=law         根拠の条文と、扱わないもの   ?p=firms 建築会社   ?p=users 使う人   ?p=settings 設定の確かめ
 *   ?p=mcp         AI の入口（MCP。合言葉つき。読むのが中心。「確認した」を押す命令は無い）
 *
 * 置くもの: kkakunin.php / kkakunin_boot.php / kkakunin_lib.php / kkakunin_core.php / kkakunin_user.php / kkakunin_pages.php / kkakunin_mcp.php / kkakunin_law.json / kkakunin-mascot.png / kkakunin_config.php / .htaccess
 * データ : kkakunin_data/（SQLite と預かった図面。初回に .htaccess で外から読めないようにする）
 * 必要  : PHP 8.1 以上・PDO SQLite・mbstring・fileinfo（都市計画ナビと画面の AI を使うなら curl）
 *
 * MIT License / (c) 株式会社エクスブリッジ
 */
declare(strict_types=1);
require __DIR__ . '/kkakunin_boot.php';
if (PHP_SAPI !== 'cli' || getenv('KKN_WEB_TEST')) kkn_main();

function kkn_main(): void
{
    header('Referrer-Policy: same-origin'); $p = kkn_get_s('p'); $id = kkn_get_i('id');
    if ($p === 'mcp') { require __DIR__ . '/kkakunin_mcp.php'; kkn_mcp_main(); return; }
    kkn_session_start();
    if (KKN_DEMO && isset(kkn_roles()[kkn_get_s('as')])) $_SESSION['kkn_demo_role'] = kkn_get_s('as');
    if (KKN_DEMO && $p === 'role') { if (kkn_post() && kkn_csrf_ok() && isset(kkn_roles()[kkn_post_s('role')])) $_SESSION['kkn_demo_role'] = kkn_post_s('role'); kkn_go(kkn_u()); return; }
    if (!kkn_me()) { kkn_page_login(); return; }
    if (kkn_post() && !kkn_csrf_ok()) { kkn_404(empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 1000000 ? 'ファイルが、このサーバーで受け取れる大きさを超えています' : '画面が古くなっています。前の画面を開き直して、もう一度送ってください', 400); return; }
    $ok = in_array($p, array('', 'case', 'case_edit', 'form', 'file', 'law', 'logout', 'password'), true) || (kkn_admin() && in_array($p, array('firms', 'firm_edit', 'users', 'user_edit', 'settings'), true));
    if (KKN_DEMO && in_array($p, array('user_edit', 'firm_edit', 'password', 'logout'), true)) $ok = false;
    if (!$ok) { kkn_404(); return; }
    ('kkn_page_' . ($p === '' ? 'home' : $p))($id);
}
