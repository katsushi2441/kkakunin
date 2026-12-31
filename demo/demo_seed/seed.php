<?php
/** デモの見本。会社・人・番地・面積・指摘は、すべて作りもの（架空の例）。町名までは実在し、都市計画の値は、その町名で Kurage 都市計画ナビを引いた返事（navi_*.json）をそのまま使っている。 */
declare(strict_types=1);
function kkn_demo_seed(): void
{
    $pw = password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT, array('cost' => 4)); $t = kkn_today(); $d = fn(int $n) => kkn_add_days($t, $n);
    $f1 = kkn_insert('firms', array('name' => '見本工務店（架空）', 'office' => '見本工務店一級建築士事務所', 'office_kind' => '一級', 'office_reg' => '見本県知事登録第(架空)00000号', 'zip' => '000-0000', 'addr' => '見本県見本市中央1-2-3（架空）', 'tel' => '000-000-0000'));
    $f2 = kkn_insert('firms', array('name' => 'くらげホーム（架空）', 'office' => 'くらげホーム二級建築士事務所', 'office_kind' => '二級', 'office_reg' => '見本県知事登録第(架空)00001号', 'zip' => '000-0000', 'addr' => '見本県見本市南4-5-6（架空）', 'tel' => '000-000-0001'));
    kkn_insert('users', array('login' => 'demo-hojo', 'name' => '見本 次郎', 'role' => 'hojo', 'admin' => 1, 'hash' => $pw, 'stamp' => kkn_new_stamp()));
    $shi = kkn_insert('users', array('login' => 'demo-shi', 'name' => '見本 花子', 'role' => 'shi', 'firm_id' => $f1, 'shikaku' => '一級', 'reg_by' => '大臣', 'reg_no' => '000000（架空）', 'hash' => $pw, 'stamp' => kkn_new_stamp()));
    $shi2 = kkn_insert('users', array('login' => 'mihon-shi2', 'name' => '見本 三郎', 'role' => 'shi', 'firm_id' => $f2, 'shikaku' => '二級', 'reg_by' => '見本県知事', 'reg_no' => '00000（架空）', 'hash' => $pw, 'stamp' => kkn_new_stamp()));
    $site = function (int $n): array { list($v, ) = kkn_site_from(kkn_json((string)file_get_contents(__DIR__ . '/navi_' . $n . '.json'))); return $v; };
    $h = fn(int $id, string $who, string $act, string $body, string $at) => kkn_insert('hist', array('case_id' => $id, 'who' => $who, 'act' => $act, 'body' => $body, 'created_at' => $at));
    $area = function (int $id, string $text, string $at) { list($rows, $e) = kkn_area_parse($text); foreach ($rows as $r) kkn_insert('areas', array('case_id' => $id) + $r); kkn_update('cases', $id, array('area_raw' => $text, 'area_at' => $at)); };
    $draft = function (int $id, array $more = array()) { kkn_update('cases', $id, array('draft' => (string)json_encode($more + kkn_draft_from(kkn_sums($id), array()), JSON_UNESCAPED_UNICODE), 'draft_at' => kkn_now())); };

    // 1 増築（建築士が確認した版）
    $a = kkn_insert('cases', array('name' => '見本邸 増築工事（架空の例）', 'firm_id' => $f1, 'designer_id' => $shi, 'agent_id' => $shi, 'owner_name' => '見本 太郎', 'owner_kana' => 'ミホン タロウ', 'owner_zip' => '000-0000', 'owner_addr' => '愛知県日進市岩崎町 架空999番99', 'site_addr' => '愛知県日進市岩崎町 架空999番99', 'work' => 'zouchiku', 'agency' => '見本確認検査機関（架空）', 'use_' => '一戸建ての住宅', 'floors' => 2, 'special' => 'no', 'by_' => '見本 次郎') + $site(1));
    $area($a, "区分,階,部分,面積\n敷地面積,,,165.30\n建築面積,,既存,52.17\n建築面積,,増築,19.87\n床面積,1階,既存,52.17\n床面積,1階,増築,19.87\n床面積,2階,既存,46.37", $d(-6) . ' 10:05:00'); $draft($a, array('bcr_form' => '43.58', 'far_form' => '71.63'));
    foreach (KKN_LOOKS as $k => $_) kkn_insert('looks', array('case_id' => $a, 'k' => $k, 'state' => in_array($k, array('hikage', 'matagi'), true) ? 'na' : 'ok', 'memo' => $k === 'navi' ? '市の都市計画課の窓口で確かめた（架空の例）' : '', 'by_' => '見本 花子', 'at' => $d(-4) . ' 16:30:00'));
    $h($a, '見本 次郎', '案件を登録した', '', $d(-7) . ' 09:40:00'); $h($a, '見本 次郎', '敷地を都市計画ナビで引いた', '愛知県日進市岩崎町', $d(-7) . ' 09:42:00'); $h($a, '見本 次郎', '面積表を入れた', '6行', $d(-6) . ' 10:05:00'); $h($a, '見本 花子', '人が確かめる項目に印を付けた', count(KKN_LOOKS) . '項目', $d(-4) . ' 16:30:00');
    $c = kkn_get('cases', $a); $u = kkn_get('users', $shi); kkn_insert('confirms', array('case_id' => $a, 'user_id' => $shi, 'name' => $u['name'], 'reg' => kkn_shi_text($u), 'hash' => kkn_hash($c), 'at' => $d(-4) . ' 16:42:00', 'snap' => '{}')); $h($a, '見本 花子', '建築士が確認した', $u['name'] . '（' . kkn_shi_text($u) . '）', $d(-4) . ' 16:42:00');

    // 2 新築（面積表を入れ直したあと、下書きが前のまま。指摘が2件）
    $b = kkn_insert('cases', array('name' => '見本邸 新築工事（架空の例）', 'firm_id' => $f1, 'designer_id' => $shi, 'owner_name' => '見本 花江', 'owner_kana' => 'ミホン ハナエ', 'owner_zip' => '000-0000', 'owner_addr' => '見本県見本市北7-8-9（架空）', 'site_addr' => '愛知県名古屋市守山区上志段味 架空999番98', 'work' => 'shinchiku', 'agency' => '見本確認検査機関（架空）', 'use_' => '一戸建ての住宅', 'floors' => 2, 'special' => 'no', 'by_' => '見本 次郎') + $site(2));
    $area($b, "区分,階,部分,面積\n敷地面積,,,132.00\n建築面積,,,57.96\n床面積,1階,,57.96\n床面積,2階,,49.68", $d(-5) . ' 11:00:00'); $draft($b, array('bcr_form' => '43.90'));
    kkn_exec('DELETE FROM areas WHERE case_id = ?', array($b)); $area($b, "区分,階,部分,面積\n敷地面積,,,132.00\n建築面積,,,59.62\n床面積,1階,,59.62\n床面積,2階,,49.68", $d(-2) . ' 14:20:00');
    $pdf = __DIR__ . '/mihon_haichi.pdf'; if (is_file($pdf)) { $fid = kkn_insert('files', array('case_id' => $b, 'name' => 'A-02_配置図（架空の例）.pdf', 'kind' => 'zumen', 'mime' => 'application/pdf', 'sha' => (string)hash_file('sha256', $pdf), 'size' => (int)filesize($pdf), 'memo' => "敷地 132.00\n建築面積 59.62\n階数 2", 'by_' => '見本 次郎')); @copy($pdf, kkn_file_dir() . '/' . $fid . '.bin'); }
    $h($b, '見本 次郎', '案件を登録した', '', $d(-6) . ' 13:10:00'); $h($b, '見本 次郎', '面積表を入れた', '4行', $d(-5) . ' 11:00:00'); $h($b, '見本 次郎', '面積表から申請書の下書きに写した', '', $d(-5) . ' 11:02:00'); $h($b, '見本 次郎', '面積表を入れた', '4行（CAD の図面が変わったため）', $d(-2) . ' 14:20:00');
    kkn_insert('issues', array('case_id' => $b, 'no' => 1, 'text' => '配置図に記載の建築面積（59.62㎡）と、申請書第三面の建築面積（57.96㎡）が一致しません。整合させてください。', 'got_on' => $d(-1), 'state' => 'new', 'by_' => '見本 次郎'));
    kkn_insert('issues', array('case_id' => $b, 'no' => 2, 'text' => '付近見取図に方位の記載がありません。追記してください。', 'got_on' => $d(-1), 'fixed' => '付近見取図（A-01）の右上に、方位を追記した。', 'reply' => '付近見取図（A-01）の右上に、方位を追記しました。ご確認をお願いいたします。', 'reply_src' => 'hand', 'state' => 'draft', 'by_' => '見本 次郎'));

    // 3 別の建築会社の案件（建築士 見本 花子 の画面には出ない）。10㎡以内の増築だが、準防火地域の中。計算では、指定の建ぺい率を超える
    $e = kkn_insert('cases', array('name' => '見本商店 物置の増築（架空の例）', 'firm_id' => $f2, 'designer_id' => $shi2, 'owner_name' => '見本 四郎', 'owner_kana' => 'ミホン シロウ', 'owner_zip' => '000-0000', 'owner_addr' => '愛知県名古屋市千種区今池一丁目 架空999番97', 'site_addr' => '愛知県名古屋市千種区今池一丁目 架空999番97', 'work' => 'zouchiku', 'agency' => 'くらげ確認検査機関（架空）', 'use_' => '店舗', 'floors' => 1, 'special' => 'no', 'by_' => '見本 次郎') + $site(3));
    $area($e, "区分,階,部分,面積\n敷地面積,,,85.00\n建築面積,,既存,60.00\n建築面積,,増築,9.93\n床面積,1階,既存,60.00\n床面積,1階,増築,9.93", $d(-1) . ' 15:00:00'); $draft($e); $h($e, '見本 次郎', '案件を登録した', '', $d(-1) . ' 14:50:00');
}
