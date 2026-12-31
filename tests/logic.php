<?php
/** 中身の試験（画面を通さない）: php tests/logic.php */
declare(strict_types=1);
$tmp = sys_get_temp_dir() . '/kkakunin_logic_' . bin2hex(random_bytes(4)); mkdir($tmp); define('KKN_DATA_DIR', $tmp . '/d'); define('KKN_NAVI_URL', ''); define('KKN_MCP_TOKEN', str_repeat('t', 32));
require __DIR__ . '/../public/kkakunin.php'; require __DIR__ . '/../public/kkakunin_mcp.php'; $_SESSION = array();
$n = 0; $bad = 0; function ok(string $t, $a, $b = true): void { global $n, $bad; $n++; if ($a !== $b) { $bad++; echo "NG $t\n   got: ", json_encode($a, JSON_UNESCAPED_UNICODE), "\n   want: ", json_encode($b, JSON_UNESCAPED_UNICODE), "\n"; } }
function has(string $t, string $hay, string $needle): void { ok($t . '「' . $needle . '」', mb_strpos($hay, $needle) !== false); }
function as_user(?int $id): void { if ($id === null) { unset($_SESSION['kkn_in']); return; } $u = kkn_get('users', $id); $_SESSION['kkn_in'] = array('id' => $id, 'fp' => kkn_fp($u)); }
function item(array $c, string $k): array { foreach (kkn_check(kkn_get('cases', (int)$c['id']))['items'] as $x) if ($x['k'] === $k) return $x; return array(); }

// ---- 数 ----
ok('面積を読む', kkn_cm2('165.30'), 16530); ok('全角と㎡', kkn_cm2('１６５．３㎡'), 16530); ok('コンマ', kkn_cm2('1,234.5'), 123450); ok('小数第3位は読まない', kkn_cm2('165.305'), null); ok('負の数は読まない', kkn_cm2('-1'), null); ok('字は読まない', kkn_cm2('約50'), null); ok('空は読まない', kkn_cm2(''), null);
ok('面積を書く', kkn_m2(16530), '165.30'); ok('割合は切り捨て', kkn_pct(7204, 16530), '43.58'); ok('数を拾う', kkn_nums('A-01 に ５９.６２㎡ と 2階'), array('01', '59.62', '2'));

// ---- 条文と様式（e-Gov から取り出したもの） ----
$L = kkn_law(); ok('取り出した条文がある', count($L['art']) >= 20); has('第6条第2項', $L['art']['法:6:2']['text'], '十平方メートル以内'); has('第6条第2項', $L['art']['法:6:2']['text'], '防火地域及び準防火地域外'); has('第6条第2項', $L['art']['法:6:2']['text'], '適用しない');
has('第6条第1項第2号', $L['art']['法:6:1:2']['text'], '二以上の階数'); has('第6条第1項第2号', $L['art']['法:6:1:2']['text'], '二百平方メートルを超える'); has('第6条第1項第1号', $L['art']['法:6:1:1']['text'], '二百平方メートルを超える'); has('第6条第1項第3号', $L['art']['法:6:1:3']['text'], '都市計画区域若しくは準都市計画区域');
has('第6条第1項', $L['art']['法:6:1']['text'], '大規模の修繕若しくは大規模の模様替'); has('建築の定義', $L['art']['法:2:1:13']['text'], '増築し'); has('建蔽率', $L['art']['法:53:1']['text'], '建築面積'); has('容積率', $L['art']['法:52:1']['text'], '延べ面積'); has('延べ面積', $L['art']['令:2:1:4']['text'], '各階の床面積の合計');
has('様式', $L['art']['規則:1_3:1:1']['text'], '別記第二号様式'); has('様式', $L['art']['規則:1_3:1:2']['text'], '別記第三号様式'); ok('第二号様式の版が記録されている', (bool)preg_match('/^325M50004000040_\d{8}_/', $L['form']['2']['rev'])); ok('条の書き方', $L['art']['法:6:2']['cite'], '建築基準法第6条第2項');
foreach (array('jourei', 'kanwa', 'douro', 'shasen', 'hikage', 'saikou', 'kouzou', 'shoene', 'shihou', 'tokurei', 'youshiki', 'navi') as $k) ok('人が確かめる項目に ' . $k, isset(KKN_LOOKS[$k]));

// ---- 建築会社・使う人 ----
$f1 = kkn_insert('firms', array('name' => '試験工務店', 'office' => '試験工務店一級建築士事務所', 'office_kind' => '一級', 'office_reg' => '試験県知事登録第1号', 'zip' => '000-0000', 'addr' => '試験市1', 'tel' => '000')); $f2 = kkn_insert('firms', array('name' => '別の工務店'));
$U = fn(string $l, string $role, array $m = array()) => kkn_insert('users', array('login' => $l, 'name' => $l . ' さん', 'role' => $role, 'hash' => 'x', 'stamp' => kkn_new_stamp()) + $m);
$hojo = $U('hojo', 'hojo', array('admin' => 1)); $shi = $U('shi', 'shi', array('firm_id' => $f1, 'shikaku' => '一級', 'reg_by' => '大臣', 'reg_no' => '123456')); $shi2 = $U('shi2', 'shi', array('firm_id' => $f2, 'shikaku' => '二級', 'reg_by' => '試験県知事', 'reg_no' => '777')); $noreg = $U('noreg', 'shi', array('firm_id' => $f1));
ok('設計者に選べるのは、その会社の登録された建築士だけ', array_column(kkn_shi_of($f1), 'login'), array('shi')); ok('作成の補助は選べない', kkn_shi($hojo, $f1), null); ok('別の会社の建築士は選べない', kkn_shi($shi2, $f1), null); ok('登録番号の無い人は選べない', kkn_shi($noreg, $f1), null);

// ---- 面積表 ----
$csv = "区分,階,部分,面積\n敷地面積,,,165.30\n建築面積,,既存,52.17\n建築面積,,増築,9.93\n床面積,1階,既存,52.17\n床面積,1階,増築,9.93\n床面積,2階,既存,46.37";
list($rows, $e) = kkn_area_parse($csv); ok('面積表を読む', count($rows), 6); ok('エラーなし', $e, array()); ok('部分', array_column($rows, 'part'), array('', 'igai', 'shinsei', 'igai', 'shinsei', 'igai'));
list($rows, $e) = kkn_area_parse("敷地面積\t\t\t１６５．３０\n建築面積\t\t\t60\n床面積\t1F\t\t60\n床面積\tB1\t\t20"); ok('タブ区切りと全角', array_column($rows, 'cm2'), array(16530, 6000, 6000, 2000)); ok('階の書き方をそろえる', array($rows[2]['floor'], $rows[3]['floor']), array('1階', '地下1階'));
foreach (array("敷地面積,,,100\n延床,,,50" => '区分', "敷地面積,,,100\n床面積,,,50" => '階', "敷地面積,,,100\n建築面積,,,50.123" => '面積', "敷地面積,,,100\n敷地面積,,,50" => '1つだけ', "建築面積,,,50" => '1つだけ', "敷地面積,,,100\n建築面積,,解体,5" => '部分', "敷地面積,,既存,100" => '部分を入れない') as $t => $w) { list($rows, $e) = kkn_area_parse($t); ok('読めない面積表は何も入れない：' . $w, $rows, array()); has('読めない理由', implode(' ', $e), $w); }

// ---- 案件と点検 ----
$C = function (array $m = array()) use ($f1, $shi) { return kkn_get('cases', kkn_insert('cases', $m + array('name' => '試験', 'firm_id' => $f1, 'designer_id' => $shi, 'owner_name' => '試験 建主', 'site_addr' => '試験市', 'work' => 'zouchiku', 'floors' => 2, 'special' => 'no', 'youto' => '第一種住居地域', 'bcr' => '60', 'far' => '200', 'bouka' => 'none', 'tokei' => 'in', 'site_src' => 'hand', 'site_at' => '2026-12-31'))); };
as_user($hojo); $c = $C(); $id = (int)$c['id']; ok('面積表を入れる', kkn_area_save($id, $csv), array()); $s = kkn_sums($id); ok('合計', array($s['shikichi'], $s['kenchiku'], $s['nobe']), array(16530, array(993, 5217, 6210), array(993, 9854, 10847)));
$x = item($c, 'kenpei'); ok('建ぺい率は値以下', $x['lv'], 'ok'); has('計算を出す', implode("\n", $x['calc']), '62.10㎡ ÷ 敷地面積 165.30㎡ × 100 = 37.56%'); has('指定の値の出どころ', implode("\n", $x['calc']), '手入力・2026-12-31'); ok('根拠の条文', in_array('法:53:1', $x['law'], true)); has('入れていないもの', implode(' ', $x['note']), '角地');
$x = item($c, 'youseki'); ok('容積率は値以下', $x['lv'], 'ok'); has('計算', implode("\n", $x['calc']), '108.47㎡ ÷ 敷地面積 165.30㎡ × 100 = 65.62%'); has('入れていないもの', implode(' ', $x['note']), '前面道路');
// ちょうど・1つ超える
$b = $C(array('work' => 'shinchiku', 'floors' => 1)); kkn_area_save((int)$b['id'], "敷地面積,,,100.00\n建築面積,,,60.00\n床面積,1階,,200.00"); ok('ちょうど60%は値以下', item($b, 'kenpei')['lv'], 'ok'); ok('ちょうど200%は値以下', item($b, 'youseki')['lv'], 'ok');
kkn_area_save((int)$b['id'], "敷地面積,,,100.00\n建築面積,,,60.01\n床面積,1階,,200.01"); $x = item($b, 'kenpei'); ok('0.01㎡超えると超える', $x['lv'], 'ng'); has('言い方', $x['head'], '超えています'); has('緩和は入れていない', $x['head'], '緩和は計算に入れていません'); ok('容積率も', item($b, 'youseki')['lv'], 'ng');
kkn_update('cases', (int)$b['id'], array('site_multi' => 1)); ok('2つ以上の地域は、比べた結果を出さない', item($b, 'kenpei')['lv'], 'look'); kkn_update('cases', (int)$b['id'], array('site_multi' => 0, 'bcr' => '')); ok('指定の値が無い', item($b, 'kenpei')['lv'], 'need'); kkn_update('cases', (int)$b['id'], array('bcr' => '60'));
$e0 = $C(); ok('面積表が無い', item($e0, 'kenpei')['lv'], 'need'); ok('面積表が無い（申請）', item($e0, 'shinsei')['lv'], 'need');
// 確認の申請が要る場合に当たるか（第6条）
$N = function (array $m, string $csv) use ($C) { $c = $C($m); kkn_area_save((int)$c['id'], $csv); return item($c, 'shinsei'); }; $zou = fn(string $add) => "敷地面積,,,300\n建築面積,,既存,50\n建築面積,,増築,$add\n床面積,1階,既存,50\n床面積,1階,増築,$add";
$x = $N(array('floors' => 1), $zou('9.93')); ok('10㎡以内・防火の外 → 人が確かめる', $x['lv'], 'look'); has('第2項', $x['head'], '第6条第2項'); ok('「要らない」と言い切らない', mb_strpos($x['head'], '要りません') === false && mb_strpos($x['head'], '不要') === false);
ok('ちょうど10㎡は以内', $N(array('floors' => 1), $zou('10.00'))['lv'], 'look'); $x = $N(array('floors' => 1), $zou('10.01')); ok('10.01㎡は第1項へ', $x['lv'], 'info'); has('第3号', $x['head'], '第6条第1項第3号');
$x = $N(array('floors' => 1, 'bouka' => 'jun'), $zou('9.93')); ok('準防火の中は第2項に当たらない', $x['lv'], 'info'); has('計算', implode("\n", $x['calc']), '第6条第2項には当たらない'); ok('防火地域の中も', $N(array('floors' => 1, 'bouka' => 'bouka'), $zou('9.93'))['lv'], 'info');
ok('防火の指定が分からない → 計算できない', $N(array('floors' => 1, 'bouka' => 'unknown'), $zou('9.93'))['lv'], 'need'); ok('防火の指定が空 → 計算できない', $N(array('floors' => 1, 'bouka' => ''), $zou('9.93'))['lv'], 'need');
$x = $N(array('floors' => 2), $zou('30')); ok('2階建ての増築', $x['lv'], 'info'); has('第2号', $x['head'], '第6条第1項第2号'); ok('増築なのに申請部分が無い', $N(array('floors' => 1), "敷地面積,,,300\n建築面積,,既存,50\n床面積,1階,既存,50")['lv'], 'need');
$new = fn(string $m2) => "敷地面積,,,900\n建築面積,,,$m2\n床面積,1階,,$m2"; $x = $N(array('work' => 'shinchiku', 'floors' => 2), "敷地面積,,,300\n建築面積,,,50\n床面積,1階,,50\n床面積,2階,,40"); has('新築2階建て', $x['head'], '第6条第1項第2号');
has('平屋200㎡ちょうどは第2号でない', $N(array('work' => 'shinchiku', 'floors' => 1), $new('200.00'))['head'], '第3号'); has('平屋200.01㎡は第2号', $N(array('work' => 'shinchiku', 'floors' => 1), $new('200.01'))['head'], '第2号');
has('特殊建築物', $N(array('work' => 'shinchiku', 'floors' => 1, 'special' => 'yes'), $new('250'))['head'], '第6条第1項第1号');
$x = $N(array('work' => 'shinchiku', 'floors' => 1, 'tokei' => 'out'), $new('80')); ok('都市計画区域の外の平屋 → 人が確かめる', $x['lv'], 'look'); has('知事の指定する区域', $x['head'], '知事が指定する区域'); ok('区域が分からない', $N(array('work' => 'shinchiku', 'floors' => 1, 'tokei' => 'unknown'), $new('80'))['lv'], 'need'); ok('区域の外で、用途が分からない', $N(array('work' => 'shinchiku', 'floors' => 1, 'tokei' => 'out', 'special' => 'unknown'), $new('80'))['lv'], 'need');
has('準都市計画区域', $N(array('work' => 'shinchiku', 'floors' => 1, 'tokei' => 'jun'), $new('80'))['head'], '第3号');
$x = $N(array('work' => 'shuzen', 'floors' => 2), $new('80')); has('2階建ての大規模の修繕', $x['head'], '第2号'); $x = $N(array('work' => 'moyou', 'floors' => 1), $new('80')); ok('平屋の模様替 → 人が確かめる', $x['lv'], 'look'); has('第1号・第2号の建築物', $x['head'], '第1号・第2号の建築物'); ok('修繕で用途が分からない', $N(array('work' => 'shuzen', 'floors' => 1, 'special' => 'unknown'), $new('80'))['lv'], 'need');
ok('階数が無い', $N(array('work' => 'shinchiku', 'floors' => 0), $new('80'))['lv'], 'need'); foreach (kkn_check($c)['items'] as $x) if ($x['k'] === 'shinsei') ok('根拠の条文が全部ある', array_diff($x['law'], array_keys($L['art'])), array());

// ---- 食い違い ----
ok('下書きがまだ', kkn_check(kkn_get('cases', $id))['diffs'][0]['text'], '申請書の下書きに、面積がまだ写されていません');
$copy = function (int $id, array $m = array()) { $c = kkn_get('cases', $id); kkn_update('cases', $id, array('draft' => (string)json_encode($m + kkn_draft_from(kkn_sums($id), kkn_draft($c)), JSON_UNESCAPED_UNICODE))); }; $copy($id); ok('写したら食い違いなし', kkn_check(kkn_get('cases', $id))['diffs'], array());
kkn_area_save($id, str_replace('建築面積,,増築,9.93', '建築面積,,増築,9.39', $csv)); $d = kkn_check(kkn_get('cases', $id))['diffs']; ok('面積表を入れ直すと食い違い（同じ原因は1回だけ）', count($d), 1); ok('食い違いは直すもの', $d[0]['lv'], 'ng'); ok('見た所：下書き', $d[0]['where'][0], array('申請書の下書き', '第三面 10イ 建築物全体（申請部分）', '9.93㎡')); ok('見た所：面積表', $d[0]['where'][1], array('面積表', '建築面積の行の申請部分', '9.39㎡'));
kkn_area_save($id, $csv); ok('戻すと消える', kkn_check(kkn_get('cases', $id))['diffs'], array());
$copy($id, array('bcr_form' => '37.56', 'far_form' => '65.62')); ok('切り捨ての割合は合う', kkn_check(kkn_get('cases', $id))['diffs'], array()); $copy($id, array('bcr_form' => '37.57', 'far_form' => '65.62')); ok('四捨五入の割合も合う', kkn_check(kkn_get('cases', $id))['diffs'], array());
$copy($id, array('bcr_form' => '38.00')); $d = kkn_check(kkn_get('cases', $id))['diffs']; ok('違う割合は食い違い', count($d), 1); has('見た所に計算', $d[0]['where'][1][2], '62.10 ÷ 165.30 × 100 = 37.56%'); $copy($id, array('bcr_form' => '37.56'));
$dd = kkn_draft(kkn_get('cases', $id)); $dd['kenchiku'][2] = '63.00'; kkn_update('cases', $id, array('draft' => json_encode($dd))); $t = implode(' ', array_column(kkn_check(kkn_get('cases', $id))['diffs'], 'text')); has('合計の足し算', $t, '建築面積の合計が、申請部分と申請以外の部分を足した数と違います'); $copy($id);
kkn_update('cases', $id, array('floors' => 3)); $d = kkn_check(kkn_get('cases', $id))['diffs']; ok('階数の違いは、人が確かめる', array($d[0]['lv'], $d[0]['where'][1][2]), array('look', '2（1階・2階）')); kkn_update('cases', $id, array('floors' => 2));
$z = $C(array('work' => 'shinchiku')); kkn_area_save((int)$z['id'], $csv); has('新築なのに既存', implode(' ', array_column(kkn_check($z)['diffs'], 'text')), '新築なのに');

// ---- 申請書の下書き（欄と値） ----
$c = kkn_get('cases', $id); $v = kkn_form_vals($c); $rows2 = array(); foreach ($L['form']['2']['rows'] as $r) $rows2[$r['men'] . ':' . $r['no'] . ':' . $r['sub']] = $r['label']; $rows3 = array(); foreach ($L['form']['3']['rows'] as $r) $rows3[$r['men'] . ':' . $r['no'] . ':' . $r['sub']] = $r['label'];
$sh = array('二' => '一', '三' => '二'); foreach (array_keys($v) as $k) { ok('第二号様式に欄がある ' . $k, isset($rows2[$k])); $p = explode(':', $k); if (isset($sh[$p[0]])) ok('第三号様式の同じ欄は同じ名前 ' . $k, $rows3[$sh[$p[0]] . ':' . $p[1] . ':' . $p[2]] ?? null, $rows2[$k] ?? ''); }
foreach (array('二:3:ロ' => '氏名', '二:3:イ' => '資格', '三:4:' => '防火地域', '三:7:イ' => '敷地面積', '三:7:ハ' => '容積率', '三:7:ニ' => '建蔽率', '三:10:イ' => '建築物全体', '三:10:ハ' => '建蔽率', '三:11:イ' => '建築物全体', '三:11:タ' => '容積率', '三:9:' => '工事種別', '四:12:イ' => '階別', '四:8:イ' => '地階を除く階数') as $k => $w) has('欄の名前 ' . $k, $rows2[$k] ?? '', $w);
ok('設計者の氏名', $v['二:3:ロ'][0], 'shi さん'); has('設計者の資格', $v['二:3:イ'][0], '一級建築士　大臣登録第123456号'); ok('代理者は選んでいない', isset($v['二:2:ロ']), false); $f = kkn_form($c, '2'); ok('欄の数', count($f), count($L['form']['2']['rows'])); ok('入れない欄は空', count(array_filter($f, fn($r) => !$r['auto'] && $r['value'] !== '')), 0);
has('容積率の欄には注', $v['三:7:ハ'][2], '前面道路'); kkn_update('users', $shi, array('active' => 0)); ok('建築士が停止されたら、設計者の欄は空', kkn_form_vals(kkn_get('cases', $id))['二:3:ロ'][0], ''); ok('点検にも出る', item($c, 'hito')['lv'], 'need'); kkn_update('users', $shi, array('active' => 1)); ok('設計者あり', item($c, 'hito')['lv'], 'info');

// ---- 建築士の確認 ----
$c = kkn_get('cases', $id); has('作成の補助は押せない', kkn_confirm($c), '建築士として登録された人だけ'); as_user($shi2); has('別の会社の建築士は押せない', kkn_confirm($c), 'この案件の建築会社の建築士ではありません'); ok('別の会社の建築士には見えない', kkn_case($id), null); ok('一覧にも出ない', array_column(kkn_cases(), 'id'), array());
as_user($noreg); has('登録番号の無い建築士は押せない', kkn_confirm($c), '建築士として登録された人だけ'); as_user($shi); ok('自分の会社の案件は見える', kkn_case($id) !== null); has('印が無いと押せない', kkn_confirm($c), '印の無いものが ' . count(KKN_LOOKS) . ' つ');
foreach (KKN_LOOKS as $k => $_) kkn_insert('looks', array('case_id' => $id, 'k' => $k, 'state' => $k === 'hikage' ? 'na' : 'ok', 'by_' => 'shi さん', 'at' => kkn_now())); ok('押せる', kkn_confirm($c), ''); $ok = kkn_confirmed(kkn_get('cases', $id)); ok('押した人が残る', array($ok['name'], $ok['reg'], (int)$ok['user_id']), array('shi さん', '一級建築士　大臣登録第123456号', $shi)); ok('日時が残る', (bool)preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $ok['at']));
as_user($hojo); kkn_update('cases', $id, array('use_' => '物置')); kkn_touch($id, '案件を直した'); ok('中身を変えると確認が外れる', kkn_confirmed(kkn_get('cases', $id)), null); ok('外れた記録が残る', kkn_count("SELECT COUNT(*) FROM hist WHERE case_id = ? AND act = '建築士の確認が外れた'", array($id)), 1); kkn_touch($id, 'もう一度'); ok('外れた記録は1回だけ', kkn_count("SELECT COUNT(*) FROM hist WHERE case_id = ? AND act = '建築士の確認が外れた'", array($id)), 1);
kkn_update('cases', $id, array('use_' => '')); ok('元に戻せば、確かめた中身と同じなので有効', kkn_confirmed(kkn_get('cases', $id)) !== null);
foreach (array('面積表' => fn() => kkn_area_save($id, str_replace('46.37', '46.38', $csv)), '敷地の値' => fn() => kkn_update('cases', $id, array('bcr' => '50')), '下書きの値' => fn() => kkn_update('cases', $id, array('draft' => '{"shikichi":"1"}')), '建築士の登録番号' => fn() => kkn_update('users', $shi, array('reg_no' => '999')), '建築会社の登録' => fn() => kkn_update('firms', $f1, array('office_reg' => '変えた')), '図面' => fn() => kkn_insert('files', array('case_id' => $id, 'name' => 'a.pdf', 'sha' => 'abc'))) as $t => $fn) { $before = kkn_one('SELECT * FROM cases WHERE id = ?', array($id)); $fn(); ok($t . 'を変えると確認が外れる', kkn_confirmed(kkn_get('cases', $id)), null); kkn_area_save($id, $csv); kkn_update('cases', $id, array('bcr' => '60', 'draft' => $before['draft'])); kkn_update('users', $shi, array('reg_no' => '123456')); kkn_update('firms', $f1, array('office_reg' => '試験県知事登録第1号')); kkn_exec('DELETE FROM files WHERE case_id = ?', array($id)); ok($t . 'を戻した', kkn_confirmed(kkn_get('cases', $id)) !== null); }
kkn_area_save($id, str_replace('9.93', '9.39', $csv)); as_user($shi); has('食い違いがあると押せない', kkn_confirm(kkn_get('cases', $id)), '食い違い'); kkn_area_save($id, $csv);

// ---- 敷地の下調べ ----
$j = kkn_json((string)file_get_contents(__DIR__ . '/fixtures/navi_ok.json')); list($v, $note) = kkn_site_from($j); ok('ナビの返事を入れる', array($v['youto'], $v['bcr'], $v['far'], $v['bouka'], $v['tokei'], $v['senbiki'], $v['site_src'], $v['site_multi']), array('第一種住居地域', '60', '200', 'none', 'in', '市街化区域', 'navi', 0)); ok('取った日', $v['site_at'], substr($j['checked_at'], 0, 10)); ok('注なし', $note, array());
list($v, $note) = kkn_site_from(array('status' => 'ok', 'covered' => false, 'layers' => array())); ok('収録の無い市区町村は「分からない」', array($v['bouka'], $v['tokei'], $v['youto']), array('unknown', 'unknown', '')); has('区域の外とは言わない', implode(' ', $note), '「区域の外」という意味ではありません');
$j2 = $j; $j2['layers']['youto'][] = array('name' => '商業地域', 'bcr' => '80', 'far' => '400'); $j2['layers']['bouka'] = array(array('name' => '準防火地域')); list($v, $note) = kkn_site_from($j2); ok('用途地域が2つ → 値を入れない', array($v['site_multi'], $v['bcr'], $v['far'], $v['bouka']), array(1, '', '', 'jun')); has('2つとも名前は残す', $v['youto'], '商業地域（建ぺい率80%・容積率400%）');
$j3 = $j; $j3['layers'] = array('bouka' => array(array('name' => '防火地域'))); list($v, $note) = kkn_site_from($j3); ok('層が無ければ区域の外・用途地域の指定なし', array($v['tokei'], $v['youto'], $v['bouka'], $v['bcr']), array('out', '指定なし', 'bouka', '')); list($x, $e) = kkn_navi('試験市'); has('つなぎ先が空なら手入力', $e, '手で入れてください');

// ---- 指摘 ----
as_user($hojo); $i = kkn_get('issues', kkn_insert('issues', array('case_id' => $id, 'no' => 1, 'text' => '配置図（A-02）の建築面積 59.62㎡ が申請書と違います。', 'got_on' => '2026-12-30', 'fixed' => '申請書第三面を 59.62㎡ に直した。', 'state' => 'new'))); kkn_issue_reply($i, '申請書第三面を59.62㎡に直しました。', 'hand'); $i = kkn_get('issues', (int)$i['id']); ok('下書き中になる', $i['state'], 'draft'); ok('材料にある数だけ', kkn_reply_odd($i, $i['reply']), array()); ok('材料に無い数を見つける', kkn_reply_odd($i, '99.99㎡ に直し、3か所を修正しました'), array('99.99', '3'));
kkn_update('issues', (int)$i['id'], array('state' => 'seen', 'seen_by' => 'shi さん', 'seen_at' => kkn_now())); kkn_issue_reply(kkn_get('issues', (int)$i['id']), '書き直した回答', 'mcp', 'x'); $i = kkn_get('issues', (int)$i['id']); ok('回答を変えると、建築士が確かめた印は外れる', array($i['state'], $i['seen_by']), array('draft', '')); has('AI の設定が無い', kkn_ai_reply($i), '設定がありません'); has('材料が無いと頼めない', kkn_ai_reply(array('fixed' => ' ') + $i), '先に「直した図面・書類」');
$docs = kkn_ai_docs(kkn_get('cases', $id)); ok('AI に渡す書類', array_keys($docs), array('面積表', '申請書の下書き', '案件の入力')); $all = json_encode($docs, JSON_UNESCAPED_UNICODE); ok('建て主・建築士・建築会社の名前を渡さない', mb_strpos($all, '試験 建主') === false && mb_strpos($all, 'shi さん') === false && mb_strpos($all, '試験工務店') === false && mb_strpos($all, '試験市') === false);

// ---- AI の入口（MCP） ----
as_user(null); $GLOBALS['kkn_agent'] = 'AI（MCP）'; $names = array_column(kkn_mcp_tools(), 'name'); ok('入口の数', count($names), 8); ok('確認・印・消す入口が無い', array_values(array_filter($names, fn($x) => preg_match('/confirm|look|seen|done|delete|area|site|case_new|case_edit/', $x))), array()); ok('書く入口は1つ', array_values(array_map(fn($t) => $t['name'], array_filter(kkn_mcp_tools(), fn($t) => !$t['annotations']['readOnlyHint']))), array('issue_reply_draft'));
has('AI からは確認を押せない', kkn_confirm(kkn_get('cases', $id)), '建築士として登録された人だけ'); $r = kkn_mcp_run('kakunin_rules', array()); has('守る線', implode(' ', $r['守る線']), '言い切らない'); ok('扱わないことを全部返す', count($r['扱わないこと（人が確かめる項目）']), count(KKN_LOOKS));
$r = kkn_mcp_run('case_list', array()); ok('案件の一覧', count($r['案件']) >= 3); $r = kkn_mcp_run('case_get', array('id' => $id)); ok('面積表を返す', count($r['面積表']), 6); has('設計者', $r['設計者'], '登録第123456号'); has('出どころ', $r['敷地']['出どころ'], '手入力');
$r = kkn_mcp_run('case_check', array('id' => $id)); ok('規則の計算を返す', array_column($r['規則の計算'], '項目'), array('建ぺい率', '容積率', '確認の申請が要る場合に当たるか', '設計者の欄')); has('計算の中身', implode(' ', $r['規則の計算'][0]['どの数からどう計算したか']), '37.56%'); ok('条文の番号', $r['規則の計算'][0]['根拠の条文'][0], '建築基準法第53条第1項'); ok('人が確かめる項目', count($r['人が確かめる項目']), count(KKN_LOOKS)); has('注意', $r['注意'], '判断ではありません');
$r = kkn_mcp_run('form_get', array('id' => $id, 'form' => '3')); has('概要書', $r['様式'], '第三号様式'); $r = kkn_mcp_run('law_get', array('key' => '法:6:2')); has('条文', $r['本文'], '十平方メートル以内'); ok('条文の一覧', count(kkn_mcp_run('law_get', array())['条文']), count($L['art']));
$r = kkn_mcp_run('issue_reply_draft', array('issue_id' => (int)$i['id'], 'reply' => '申請書第三面を 59.62㎡ に直しました。7日に再提出します。')); ok('下書きを書ける', $r['状態'], '回答を下書き中'); ok('材料に無い数を返す', $r['回答の下書きにある、材料に無い数'], array('7')); ok('書いたのは AI と残る', kkn_get('issues', (int)$i['id'])['reply_src'], 'mcp');
foreach (array(array('case_get', array('id' => 99999)), array('issue_reply_draft', array('issue_id' => 99999, 'reply' => 'x')), array('confirm', array('id' => $id)), array('law_get', array('key' => '法:999'))) as $q) { try { kkn_mcp_run($q[0], $q[1]); ok('断る ' . $q[0], false); } catch (RuntimeException $e) { ok('断る ' . $q[0], true); } }
ok('形の違う引数を断る', kkn_mcp_bad(kkn_mcp_tools()[2]['inputSchema'], array('id' => '1')) !== ''); ok('知らない引数を断る', kkn_mcp_bad(kkn_mcp_tools()[2]['inputSchema'], array('id' => 1, 'x' => 1)) !== ''); unset($GLOBALS['kkn_agent']);

// ---- CSV ----
ok('式になる頭の字に印を付ける', kkn_csv_cell('=1+1'), "'=1+1"); ok('数はそのまま', kkn_csv_cell('-12.5'), '-12.5');

kkn_rmtree($tmp); echo $bad ? "NG {$bad} / {$n}\n" : "OK {$n}\n"; exit($bad ? 1 : 0);
