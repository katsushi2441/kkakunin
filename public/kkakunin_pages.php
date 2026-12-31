<?php
/** Kurage 確認申請 — 画面。MIT License / (c) 株式会社エクスブリッジ */
declare(strict_types=1);

const KKN_LV = array('ok' => array('ok', '計算では値以下'), 'ng' => array('ng', '直す・確かめる'), 'need' => array('near', '入力が足りない'), 'look' => array('near', '人が確かめる'), 'info' => array('gray', '計算の結果'));
function kkn_firm_name(int $id): string { return (string)(kkn_get('firms', $id)['name'] ?? '（建築会社なし）'); }
/** 案件のいまの状態（一覧と見出しに出す印）。 */
function kkn_case_tags(array $c): string
{
    $ok = kkn_confirmed($c); $was = kkn_count('SELECT COUNT(*) FROM confirms WHERE case_id = ?', array((int)$c['id'])); $n = kkn_count("SELECT COUNT(*) FROM issues WHERE case_id = ? AND state <> 'done'", array((int)$c['id']));
    return ($ok ? kkn_tag('ok', '建築士が確認した版') : ($was ? kkn_tag('ng', '確認が外れた（中身が変わった）') : kkn_tag('near', '建築士の確認はまだ'))) . ($n ? ' ' . kkn_tag('near', '答えていない指摘 ' . $n) : '');
}
function kkn_demo_mark(): string { return KKN_DEMO ? ' ' . kkn_tag('gray', '架空の例') : ''; }

/* ================= 案件の一覧 ================= */
function kkn_page_home(int $id): void
{
    $l = kkn_cases(); kkn_begin('案件', '', kkn_a('案件を登録する', 'case_edit', array(), 'btn sm'));
    if (!$l) echo '<div class="card"><p>まだ案件がありません。' . (kkn_count('SELECT COUNT(*) FROM firms') ? '' : '先に、管理の人が「建築会社」と、その会社の建築士（使う人）を登録してください。') . '</p></div>';
    foreach ($l as $c) echo '<a class="rw" href="' . h(kkn_u('case', array('id' => $c['id']))) . '"><b>' . h($c['name']) . '</b>' . kkn_demo_mark() . ' ' . kkn_case_tags($c) . '<dl><div><dt>建築会社</dt><dd>' . h(kkn_firm_name((int)$c['firm_id'])) . '</dd></div><div><dt>工事</dt><dd>' . h(KKN_WORK[$c['work']] ?? '') . '</dd></div><div><dt>敷地</dt><dd>' . h($c['site_addr']) . '</dd></div><div><dt>提出先</dt><dd>' . h($c['agency']) . '</dd></div></dl></a>';
    echo '<div class="note">このシステムは、適法かどうかを判断しません。計算できるものを規則で出し、扱っていないものは「人が確かめる項目」として出します。提出用を出せるのは、建築士が「確認した」を押した版だけです。</div>'; kkn_foot();
}

/* ================= 案件の登録・直し ================= */
function kkn_case_spec(): array
{
    $shi = array('0' => '（まだ決めない）'); foreach (kkn_all("SELECT u.*, f.name fname FROM users u JOIN firms f ON f.id = u.firm_id WHERE u.role = 'shi' AND u.active = 1 AND u.reg_no <> '' ORDER BY f.id, u.id") as $u) $shi[(string)$u['id']] = $u['fname'] . '：' . $u['name'] . '（' . $u['shikaku'] . '建築士）'; $f = kkn_firm_opts(); unset($f['0']);
    return array(array('k' => 'name', 'l' => '案件の呼び名', 'req' => 1, 'max' => 80, 'w' => 1), array('k' => 'firm_id', 'l' => '建築会社（頼んできた会社）', 't' => 'select', 'o' => array('' => '（選ぶ）') + $f, 'req' => 1), array('k' => 'agency', 'l' => '提出先の検査機関', 'max' => 80),
        array('k' => 'owner_name', 'l' => '建て主の氏名', 'req' => 1, 'max' => 60, 'g' => '建て主'), array('k' => 'owner_kana', 'l' => '氏名のフリガナ', 'max' => 60), array('k' => 'owner_zip', 'l' => '郵便番号', 'max' => 10), array('k' => 'owner_addr', 'l' => '住所', 'max' => 120),
        array('k' => 'site_addr', 'l' => '敷地の住所（地名地番）', 'req' => 1, 'max' => 120, 'w' => 1, 'g' => '敷地と工事'), array('k' => 'work', 'l' => '工事の種類', 't' => 'select', 'o' => array('' => '（選ぶ）') + KKN_WORK, 'req' => 1, 'help' => '改築・移転・用途の変更は、扱っていません'), array('k' => 'use_', 'l' => '主要用途', 'max' => 60, 'ph' => '例 一戸建ての住宅'),
        array('k' => 'floors', 'l' => '工事のあとの地上の階数', 't' => 'int', 'help' => '増築なら、増築したあとの階数'), array('k' => 'special', 'l' => '別表第一（い）欄の用途の部分が200㎡を超える特殊建築物に当たるか', 't' => 'select', 'o' => KKN_SPECIAL, 'help' => '建築士に聞いて入れてください。システムは、この答えをそのまま使います'),
        array('k' => 'designer_id', 'l' => '設計者（代表となる設計者）', 't' => 'select', 'o' => $shi, 'g' => '設計者・代理者', 'help' => '選べるのは、建築士として登録され、登録番号が入っている人だけです。名前を手で打つ欄はありません'), array('k' => 'agent_id', 'l' => '代理者', 't' => 'select', 'o' => $shi));
}
function kkn_page_case_edit(int $id): void
{
    $c = $id ? kkn_case($id) : null; if ($id && !$c) { kkn_404(); return; } $err = ''; $spec = kkn_case_spec(); $v = $c ?? array('floors' => '');
    if ($c && (int)$c['floors'] === 0) $v['floors'] = '';
    if (kkn_post() && isset($_POST['del']) && $c) { if (!kkn_admin() || KKN_DEMO) $err = '案件を消せるのは、管理の人だけです。'; elseif (kkn_count('SELECT COUNT(*) FROM confirms WHERE case_id = ?', array($id))) $err = '建築士の確認の記録がある案件は、消せません。'; else { kkn_tx(function () use ($id) { foreach (kkn_files($id) as $f) @unlink(kkn_file_dir() . '/' . $f['id'] . '.bin'); foreach (array('areas', 'files', 'looks', 'issues', 'hist') as $t) kkn_exec("DELETE FROM $t WHERE case_id = ?", array($id)); kkn_exec('DELETE FROM cases WHERE id = ?', array($id)); }); kkn_log('案件を消した：' . $c['name']); kkn_flash('消しました。'); kkn_go(kkn_u()); return; } }
    elseif (kkn_post()) {
        if (($_POST['floors'] ?? '') === '') $_POST['floors'] = '0'; list($v, $err) = kkn_read($spec, $_POST); foreach (array('firm_id', 'floors', 'designer_id', 'agent_id') as $k) $v[$k] = (int)$v[$k]; $me = kkn_me();
        if ($err === '' && $me['role'] === 'shi' && $v['firm_id'] !== (int)$me['firm_id']) $err = '建築士は、自分の建築会社の案件だけを登録できます。';
        foreach (array('designer_id' => '設計者', 'agent_id' => '代理者') as $k => $l) if ($err === '' && $v[$k] && !kkn_shi($v[$k], $v['firm_id'])) $err = $l . 'は、この建築会社の、登録された建築士から選んでください。';
        if ($err === '') { if ($c) { kkn_update('cases', $id, $v); kkn_touch($id, '案件を直した'); } else { $id = kkn_insert('cases', $v + array('by_' => $me['name'])); kkn_hist($id, '案件を登録した'); } kkn_flash('保存しました。'); kkn_go(kkn_u('case', array('id' => $id))); return; }
        if ($v['floors'] === 0) $v['floors'] = '';
    }
    kkn_edit_form($c ? '案件を直す' : '案件を登録する', $spec, $v, $err, '', $c && kkn_confirmed($c) ? '建築士が確認した版です。ここを変えて保存すると、確認が外れます。' : '', '', $c && kkn_admin() && !KKN_DEMO ? 'この案件を消す' : '');
}

/* ================= 1つの案件 ================= */
function kkn_page_case(int $id): void
{
    $c = kkn_case($id); if (!$c) { kkn_404(); return; } $tabs = array('' => '案件', 'site' => '敷地の下調べ', 'docs' => '図面と面積表', 'check' => '点検', 'form' => '申請書の下書き', 'issues' => '指摘', 'ok' => '建築士の確認'); $t = kkn_get_s('t'); if (!isset($tabs[$t])) $t = '';
    if (kkn_post()) { $r = kkn_case_post($c, kkn_post_s('do', 30)); if ($r !== null) { kkn_flash($r); kkn_go(kkn_u('case', array('id' => $id) + ($t !== '' ? array('t' => $t) : array()) + (kkn_get_s('f') === '3' ? array('f' => '3') : array()))); return; } }
    $c = kkn_get('cases', $id); $msg = kkn_flash(); $bad = str_starts_with($msg, '!');
    kkn_head($c['name'] . '｜' . KKN_NAME); kkn_top(''); echo kkn_msgs($bad ? '' : $msg, $bad ? substr($msg, 1) : '') . kkn_h1($c['name'], kkn_a('案件を直す', 'case_edit', array('id' => $id)));
    echo '<p>' . kkn_demo_mark() . ' ' . kkn_case_tags($c) . '　<span class="mut">' . h(kkn_firm_name((int)$c['firm_id']) . '・' . (KKN_WORK[$c['work']] ?? '') . '・' . $c['site_addr']) . '</span></p><nav class="sub noprint">';
    foreach ($tabs as $k => $l) echo '<a class="' . ($k === $t ? 'on' : '') . '" href="' . h(kkn_u('case', array('id' => $id) + ($k !== '' ? array('t' => $k) : array()))) . '">' . h($l) . '</a>';
    echo '</nav>'; ('kkn_tab_' . ($t === '' ? 'top' : $t))($c); kkn_foot();
}
/** 案件の画面から送られたもの。戻り値は、次に出す言葉（頭が ! ならエラー）。 */
function kkn_case_post(array $c, string $do): ?string
{
    $id = (int)$c['id']; $me = kkn_me();
    switch ($do) {
        case 'site_navi':
            $a = kkn_post_s('addr', 100); if ($a === '') return '!引く住所を入れてください。'; if (KKN_DEMO && !kkn_gate('gate_navi.json')) return '!デモでは、続けて引ける回数に上限があります。少し待ってください。';
            list($j, $e) = kkn_navi($a); if ($e !== '') return '!' . $e; list($v, $note) = kkn_site_from($j); kkn_update('cases', $id, $v); kkn_touch($id, '敷地を都市計画ナビで引いた', $a . ' → ' . (string)($j['address'] ?? ''));
            return ($note ? '!' : '') . '都市計画ナビで引きました（' . (string)($j['address'] ?? $a) . '）。' . implode(' ', $note) . ' 値は参考の情報です。窓口で確かめてください。';
        case 'site_save':
            list($v, $e) = kkn_read(kkn_site_spec(), $_POST); if ($e !== '') return '!' . $e; foreach (array('bcr' => 3, 'far' => 4) as $k => $n) if ($v[$k] !== '' && (kkn_int($v[$k]) === null || strlen((string)kkn_int($v[$k])) > $n)) return '!建ぺい率と容積率は、%の数字（整数）で入れてください。'; else $v[$k] = $v[$k] === '' ? '' : (string)kkn_int($v[$k]);
            kkn_update('cases', $id, $v + array('site_src' => 'hand', 'site_at' => kkn_today())); kkn_touch($id, '敷地の値を手で入れた'); return '保存しました。出どころは「手入力」、取った日はきょうです。';
        case 'area_save':
            $text = is_string($_POST['text'] ?? null) ? $_POST['text'] : ''; $f = $_FILES['csv'] ?? null;
            if (is_array($f) && ($f['error'] ?? 4) === 0 && is_uploaded_file($f['tmp_name'])) { if ($f['size'] > 200000) return '!面積表のファイルが大きすぎます。'; $text = (string)file_get_contents($f['tmp_name']); if (!mb_check_encoding($text, 'UTF-8')) $text = mb_convert_encoding($text, 'UTF-8', 'SJIS-win'); }
            if (trim($text) === '') return '!面積表を貼るか、CSV を選んでください。'; $e = kkn_area_save($id, $text); return $e ? "!面積表を読めませんでした。何も入れていません。\n" . implode("\n", array_slice($e, 0, 8)) : '面積表を入れました。申請書の下書きの面積は、まだ前のままです。「申請書の下書き」で写してください。';
        case 'file_add':
            if (KKN_DEMO) return '!デモでは、ファイルを預かりません。'; $f = $_FILES['file'] ?? null; if (!is_array($f) || ($f['error'] ?? 4) !== 0 || !is_uploaded_file($f['tmp_name'])) return '!ファイルを選んでください（' . KKN_FILE_MAX_MB . 'MB まで）。'; if ($f['size'] > KKN_FILE_MAX_MB * 1048576) return '!ファイルが大きすぎます（' . KKN_FILE_MAX_MB . 'MB まで）。';
            $mime = (string)(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']); if (!in_array($mime, array('application/pdf', 'image/png', 'image/jpeg'), true)) return '!預かれるのは、PDF・PNG・JPEG だけです。'; $kind = kkn_post_s('kind', 10); if (!isset(KKN_FKIND[$kind])) $kind = 'zumen';
            $name = mb_substr(preg_replace('/[\x00-\x1F\/\\\\]/u', '', mb_scrub((string)$f['name'], 'UTF-8')), 0, 100) ?: '名前なし'; $fid = kkn_insert('files', array('case_id' => $id, 'name' => $name, 'kind' => $kind, 'mime' => $mime, 'sha' => (string)hash_file('sha256', $f['tmp_name']), 'size' => (int)$f['size'], 'memo' => kkn_post_s('memo', 2000), 'by_' => $me['name']));
            if (!move_uploaded_file($f['tmp_name'], kkn_file_dir() . '/' . $fid . '.bin')) { kkn_exec('DELETE FROM files WHERE id = ?', array($fid)); return '!ファイルを置けませんでした。'; } kkn_touch($id, 'ファイルを預かった', $name); return '預かりました。';
        case 'file_memo': case 'file_del':
            $f = kkn_get('files', (int)kkn_post_s('fid', 9)); if (!$f || (int)$f['case_id'] !== $id) return '!そのファイルはありません。';
            if ($do === 'file_del') { if (KKN_DEMO) return '!デモでは、消せません。'; @unlink(kkn_file_dir() . '/' . $f['id'] . '.bin'); kkn_exec('DELETE FROM files WHERE id = ?', array((int)$f['id'])); kkn_touch($id, 'ファイルを消した', $f['name']); return '消しました。'; }
            kkn_update('files', (int)$f['id'], array('memo' => str_replace("\r\n", "\n", kkn_post_s('memo', 2000)))); kkn_touch($id, '図面のメモを直した', $f['name']); return '保存しました。';
        case 'draft_copy':
            $s = kkn_sums($id); if (!$s['n']) return '!先に面積表を入れてください。'; kkn_update('cases', $id, array('draft' => (string)json_encode(kkn_draft_from($s, kkn_draft($c)), JSON_UNESCAPED_UNICODE), 'draft_at' => kkn_now())); kkn_touch($id, '面積表から申請書の下書きに写した'); return '面積表の値を、申請書の下書きに写しました。';
        case 'draft_save':
            $d = kkn_draft($c); $g = function (string $k) { $x = str_replace(array('㎡', '%', ',', ' '), '', mb_convert_kana(kkn_post_s($k, 20), 'as', 'UTF-8')); return $x; }; $d['shikichi'] = $g('shikichi'); foreach (array('kenchiku', 'nobe') as $k) foreach (array(0, 1, 2) as $i) $d[$k][$i] = $g($k . $i); foreach (array_keys($d['floors']) as $n => $f) foreach (array(0, 1, 2) as $i) $d['floors'][$f][$i] = $g('fl' . $n . '_' . $i); foreach (array('kenchiku_kiso', 'bcr_form', 'nobe_youseki', 'far_form') as $k) $d[$k] = $g($k);
            kkn_update('cases', $id, array('draft' => (string)json_encode($d, JSON_UNESCAPED_UNICODE), 'draft_at' => kkn_now())); kkn_touch($id, '申請書の下書きの値を手で直した'); return '保存しました。面積表と違う値は、「点検」に食い違いとして出ます。';
        case 'ai_find': $e = kkn_ai_find($c); return $e !== '' ? '!' . $e : 'AI が見ました。結果は、下の「AI が見つけた、食い違いかもしれない所」にあります。';
        case 'look_save':
            if (!kkn_is_shi() || (int)$me['firm_id'] !== (int)$c['firm_id']) return '!印を付けられるのは、この案件の建築会社の建築士だけです。'; $n = 0;
            foreach (KKN_LOOKS as $k => $_) { $st = kkn_post_s('st_' . $k, 4); if (!in_array($st, array('', 'ok', 'na'), true)) continue; $memo = kkn_post_s('memo_' . $k, 300); $o = kkn_one('SELECT * FROM looks WHERE case_id = ? AND k = ?', array($id, $k)); if ($o && $o['state'] === $st && $o['memo'] === $memo) continue; if (!$o && $st === '' && $memo === '') continue; $v = array('state' => $st, 'memo' => $memo, 'by_' => $me['name'], 'at' => kkn_now()); if ($o) kkn_update('looks', (int)$o['id'], $v); else kkn_insert('looks', array('case_id' => $id, 'k' => $k) + $v); $n++; }
            if ($n) kkn_hist($id, '人が確かめる項目に印を付けた', $n . '項目'); return '保存しました。';
        case 'confirm': if (kkn_post_s('read', 2) !== '1') return '!「点検の結果と、申請書の下書きを読んだ」に印を付けてから押してください。'; $e = kkn_confirm($c); return $e !== '' ? '!' . $e : '確認しました。この版を、提出用として出せます。中身を変えると、確認は外れます。';
        case 'issue_add':
            $text = str_replace("\r\n", "\n", kkn_post_s('text', 2000)); $on = kkn_post_s('got_on', 10); if ($text === '') return '!指摘の文を入れてください。'; if ($on !== '' && !kkn_date_ok($on)) return '!受けた日は、2027-01-15 の形で入れてください。';
            $no = kkn_count('SELECT COALESCE(MAX(no), 0) + 1 FROM issues WHERE case_id = ?', array($id)); kkn_insert('issues', array('case_id' => $id, 'no' => $no, 'text' => $text, 'got_on' => $on !== '' ? $on : kkn_today(), 'state' => 'new', 'by_' => $me['name'])); kkn_hist($id, '指摘' . $no . 'を記録した'); return '記録しました。';
        case 'issue_save': case 'issue_ai': case 'issue_seen': case 'issue_done':
            $i = kkn_get('issues', (int)kkn_post_s('iid', 9)); if (!$i || (int)$i['case_id'] !== $id) return '!その指摘はありません。';
            if ($do === 'issue_ai') { kkn_update('issues', (int)$i['id'], array('fixed' => str_replace("\r\n", "\n", kkn_post_s('fixed', 2000)))); $e = kkn_ai_reply(kkn_get('issues', (int)$i['id'])); return $e !== '' ? '!' . $e : 'AI が回答の下書きを書きました。読んで、直してください。'; }
            if ($do === 'issue_seen') { if (!kkn_is_shi() || (int)$me['firm_id'] !== (int)$c['firm_id']) return '!回答を確かめられるのは、この案件の建築会社の建築士だけです。'; if ($i['reply'] === '') return '!回答の下書きがありません。'; kkn_update('issues', (int)$i['id'], array('state' => 'seen', 'seen_by' => $me['name'] . '（' . kkn_shi_text($me) . '）', 'seen_at' => kkn_now())); kkn_hist($id, '指摘' . $i['no'] . 'の回答を建築士が確かめた', $me['name']); return '回答を確かめた印を付けました。'; }
            if ($do === 'issue_done') { if ($i['state'] !== 'seen') return '!「回答した」にできるのは、建築士が回答を確かめたあとです。'; $on = kkn_post_s('done_on', 10); if ($on !== '' && !kkn_date_ok($on)) return '!回答した日は、2027-01-20 の形で入れてください。'; kkn_update('issues', (int)$i['id'], array('state' => 'done', 'done_on' => $on !== '' ? $on : kkn_today())); kkn_hist($id, '指摘' . $i['no'] . 'を「回答した」にした'); return '「回答した」にしました。'; }
            $text = str_replace("\r\n", "\n", kkn_post_s('text', 2000)); $on = kkn_post_s('got_on', 10); if ($text === '' || !kkn_date_ok($on)) return '!指摘の文と、受けた日（2027-01-15 の形）を入れてください。'; $fixed = str_replace("\r\n", "\n", kkn_post_s('fixed', 2000)); $reply = str_replace("\r\n", "\n", kkn_post_s('reply', 1000));
            kkn_update('issues', (int)$i['id'], array('text' => $text, 'got_on' => $on, 'fixed' => $fixed)); if ($reply !== $i['reply'] || (in_array($i['state'], array('seen', 'done'), true) && ($text !== $i['text'] || $fixed !== $i['fixed']))) kkn_issue_reply(kkn_get('issues', (int)$i['id']), $reply, $reply !== $i['reply'] ? 'hand' : ($i['reply_src'] ?: 'hand'), $reply !== $i['reply'] ? '' : $i['reply_used']); return '保存しました。';
    }
    return null;
}
function kkn_dl(array $a): string { $o = '<dl class="meta">'; foreach ($a as $k => $v) $o .= '<dt>' . h($k) . '</dt><dd>' . ($v === '' ? '<span class="mut">（まだ）</span>' : nl2br(h($v))) . '</dd>'; return $o . '</dl>'; }
function kkn_form_open(string $do, string $extra = ''): string { return '<form method="post"' . $extra . '>' . kkn_csrf() . '<input type="hidden" name="do" value="' . h($do) . '">'; }

/* ---- 案件 ---- */
function kkn_tab_top(array $c): void
{
    $id = (int)$c['id']; $d = kkn_shi((int)$c['designer_id'], (int)$c['firm_id']); $a = kkn_shi((int)$c['agent_id'], (int)$c['firm_id']); $chk = kkn_check($c); $n = array('ng' => 0, 'need' => 0, 'look' => 0); foreach (array_merge($chk['items'], $chk['diffs']) as $x) if (isset($n[$x['lv']])) $n[$x['lv']]++;
    echo '<div class="grid4"><a class="stat" href="' . h(kkn_u('case', array('id' => $id, 't' => 'check'))) . '"><b' . ($n['ng'] ? ' class="ng"' : '') . '>' . $n['ng'] . '</b><span>直す・確かめる（点検）</span></a><a class="stat" href="' . h(kkn_u('case', array('id' => $id, 't' => 'check'))) . '"><b>' . $n['need'] . '</b><span>入力が足りない</span></a><a class="stat" href="' . h(kkn_u('case', array('id' => $id, 't' => 'check'))) . '#hito"><b>' . count(KKN_LOOKS) . '</b><span>人が確かめる項目</span></a><a class="stat" href="' . h(kkn_u('case', array('id' => $id, 't' => 'issues'))) . '"><b>' . kkn_count("SELECT COUNT(*) FROM issues WHERE case_id = ? AND state <> 'done'", array($id)) . '</b><span>答えていない指摘</span></a></div>';
    echo '<div class="grid2">' . kkn_card('案件', kkn_dl(array('建築会社' => kkn_firm_name((int)$c['firm_id']), '提出先の検査機関' => $c['agency'], '工事の種類' => KKN_WORK[$c['work']] ?? '', '主要用途' => $c['use_'], '工事のあとの地上の階数' => (int)$c['floors'] ? (string)(int)$c['floors'] : '', '別表第一（い）欄の用途で200㎡超' => $c['special'] === '' ? '' : KKN_SPECIAL[$c['special']], '敷地の住所' => $c['site_addr']))) . kkn_card('建て主と、設計者・代理者', kkn_dl(array('建て主' => $c['owner_name'], '建て主の住所' => $c['owner_addr'], '設計者' => $d ? $d['name'] . '（' . kkn_shi_text($d) . '）' : '', '代理者' => $a ? $a['name'] . '（' . kkn_shi_text($a) . '）' : '')) . '<p class="mut" style="margin-top:8px">設計者・代理者の欄に入るのは、建築士として登録された人の名前だけです。</p>') . '</div>';
    $rows = array(); foreach (kkn_all('SELECT * FROM hist WHERE case_id = ? ORDER BY id DESC LIMIT 30', array($id)) as $x) $rows[] = array('<span class="nw">' . h(substr($x['created_at'], 0, 16)) . '</span>', h($x['who']), h($x['act']) . ($x['body'] !== '' ? '<div class="mut">' . h($x['body']) . '</div>' : ''));
    echo kkn_card('記録（新しい順）', kkn_table(array('いつ', 'だれが', '何を'), $rows, 'まだありません。', true));
}

/* ---- 敷地の下調べ ---- */
function kkn_site_spec(): array { return array(array('k' => 'youto', 'l' => '用途地域', 'max' => 200), array('k' => 'bcr', 'l' => '指定の建ぺい率（%）', 'max' => 6, 'w' => 3, 'ph' => '例 60'), array('k' => 'far', 'l' => '指定の容積率（%）', 'max' => 6, 'w' => 3, 'ph' => '例 200'), array('k' => 'bouka', 'l' => '防火地域・準防火地域', 't' => 'select', 'o' => KKN_BOUKA, 'w' => 3), array('k' => 'tokei', 'l' => '都市計画区域の内外', 't' => 'select', 'o' => KKN_TOKEI), array('k' => 'senbiki', 'l' => '区域区分（市街化区域など）', 'max' => 40), array('k' => 'other_areas', 'l' => 'そのほかの区域・地域・地区', 'max' => 400, 'w' => 1), array('k' => 'site_multi', 'l' => '敷地が、2つ以上の用途地域にわたる（わたるときは、指定の値と比べた結果を出しません）', 't' => 'check', 'w' => 1)); }
function kkn_tab_site(array $c): void
{
    $raw = kkn_json($c['site_raw']); $src = $c['site_src'] === '' ? kkn_tag('near', 'まだ調べていない') : kkn_tag($c['site_src'] === 'navi' ? 'ok' : 'gray', '出どころ：' . KKN_SRC[$c['site_src']]) . '　取った日：' . h($c['site_at']);
    echo '<div class="card"><h2>いま案件に入っている値</h2><p>' . $src . '</p>' . kkn_dl(array('用途地域' => $c['youto'], '指定の建ぺい率' => $c['bcr'] !== '' ? $c['bcr'] . '%' : '', '指定の容積率' => $c['far'] !== '' ? $c['far'] . '%' : '', '防火地域・準防火地域' => $c['bouka'] === '' ? '' : KKN_BOUKA[$c['bouka']], '都市計画区域の内外' => $c['tokei'] === '' ? '' : KKN_TOKEI[$c['tokei']], '区域区分' => $c['senbiki'], 'そのほかの区域・地域・地区' => $c['other_areas'], '2つ以上の用途地域にわたる' => (int)$c['site_multi'] ? 'はい' : 'いいえ'));
    if ($c['site_src'] === 'navi' && $raw) echo '<div class="src"><small>都市計画ナビが返した場所と出典</small>' . h((string)($raw['address'] ?? '')) . '<small>' . h((string)($raw['source'] ?? '')) . '</small><small>' . h((string)($raw['note'] ?? '')) . '</small></div>';
    echo '<div class="note">ここの値は、参考の情報です。建ぺい率・容積率・防火の指定は、市区町村の窓口か都市計画図書で確かめてください（「人が確かめる項目」に入っています）。</div></div>';
    echo '<div class="card"><h2>Kurage 都市計画ナビで引く</h2>' . (KKN_NAVI_URL === '' ? '<p class="mut">つなぎ先が設定にありません（KKN_NAVI_URL）。下の欄に、手で入れてください。</p>' : kkn_form_open('site_navi') . '<label class="f" for="addr">引く住所（町名・丁目まででも引けます）</label><div class="bar"><input type="text" id="addr" name="addr" value="' . h($c['site_addr']) . '" style="flex:1 1 240px;min-width:0"><button class="btn">引いて、案件に入れる</button></div><p class="mut" style="margin-top:6px">つなぎ先へ送るのは、この住所だけです。引くと、下の手入力の値は置きかわります。収録の無い市区町村と、用途地域が2つ以上出た地点は、決めつけずに「分からない」にします。</p></form>') . '</div>';
    echo '<div class="card"><h2>手で入れる・直す</h2><p class="mut">ナビで引けないとき、窓口で確かめた値に直すときに使います。保存すると、出どころは「手入力」、取った日はきょうになります。</p>' . kkn_form_open('site_save') . kkn_fields(kkn_site_spec(), $c) . '<p style="margin-top:14px"><button class="btn ghost">手入力で保存する</button></p></form></div>';
}

/* ---- 図面と面積表 ---- */
function kkn_tab_docs(array $c): void
{
    $id = (int)$c['id']; $s = kkn_sums($id); $rows = array(); foreach (kkn_areas($id) as $a) $rows[] = array(h(KKN_KIND[$a['kind']]), h($a['floor']), h($a['kind'] === 'shikichi' ? '' : KKN_PART[$a['part']]), '<span class="nw">' . kkn_m2((int)$a['cm2']) . '㎡</span>');
    echo '<div class="card"><h2>面積表（CAD が出した値）</h2>' . ($c['area_at'] !== '' ? '<p class="mut">入れた日時：' . h($c['area_at']) . '</p>' : '') . kkn_table(array('区分', '階', '部分', '面積'), $rows, 'まだ入っていません。', false);
    if ($s['n']) echo '<div class="calc">合計　敷地面積 ' . kkn_m2($s['shikichi']) . '㎡／建築面積 ' . kkn_m2($s['kenchiku'][2]) . '㎡（申請部分 ' . kkn_m2($s['kenchiku'][0]) . '・申請以外 ' . kkn_m2($s['kenchiku'][1]) . '）／床面積 ' . kkn_m2($s['nobe'][2]) . '㎡（申請部分 ' . kkn_m2($s['nobe'][0]) . '・申請以外 ' . kkn_m2($s['nobe'][1]) . '）</div>';
    echo '</div><div class="card"><h2>面積表を入れる・入れ直す</h2><p class="mut">CAD の面積表の値を、CSV か貼り付けで入れます。列は「区分, 階, 部分, 面積」。区分は 敷地面積・建築面積・床面積。部分は 増築（申請部分）か 既存（申請以外の部分）。新築なら空でかまいません。入れると、前の面積表は全部置きかわります。<b>このシステムは、図面から寸法を測りません。AI にも測らせません。</b></p>' . kkn_form_open('area_save', ' enctype="multipart/form-data"') . '<label class="f" for="text">貼り付け（表計算からそのまま貼れます）</label><textarea id="text" name="text" style="min-height:170px;font-family:monospace" placeholder="区分,階,部分,面積&#10;敷地面積,,,165.30&#10;建築面積,,既存,52.17&#10;建築面積,,増築,9.93&#10;床面積,1階,既存,52.17&#10;床面積,1階,増築,9.93&#10;床面積,2階,既存,46.37">' . h($c['area_raw']) . '</textarea><label class="f" for="csv">または CSV ファイル</label><input type="file" id="csv" name="csv" accept=".csv,text/csv"><p style="margin-top:14px"><button class="btn">面積表を入れる</button></p></form></div>';
    echo '<div class="card"><h2>預かった図面・書類</h2>';
    foreach (kkn_files($id) as $f) echo '<div class="it"><p><b><a href="' . h(kkn_u('file', array('id' => $f['id']))) . '" target="_blank" rel="noopener">' . h($f['name']) . '</a></b>　' . kkn_tag('gray', KKN_FKIND[$f['kind']] ?? '') . '　<span class="mut">' . h(number_format((int)ceil($f['size'] / 1024)) . 'KB・' . substr($f['created_at'], 0, 10) . '・' . $f['by_']) . '</span></p>' . kkn_form_open('file_memo') . '<input type="hidden" name="fid" value="' . (int)$f['id'] . '"><label class="f" for="m' . (int)$f['id'] . '">図面のメモ（人が図面から写した数字や注記。1行に1つ。AI の食い違い探しは、ここを読みます）</label><textarea id="m' . (int)$f['id'] . '" name="memo">' . h($f['memo']) . '</textarea><p class="bar" style="margin-top:8px"><button class="btn ghost sm">メモを保存する</button>' . (KKN_DEMO ? '' : '<button class="btn gray sm" name="do" value="file_del" onclick="return confirm(\'このファイルを消します。よろしいですか？\')">消す</button>') . '</p></form></div>';
    if (!kkn_files($id)) echo '<p class="mut">まだありません。</p>';
    echo KKN_DEMO ? '<div class="info">デモでは、ファイルを預かりません。見本の図面は、新築の見本の案件に1つ入れてあります。</div>' : kkn_form_open('file_add', ' enctype="multipart/form-data"') . '<h3>ファイルを預かる</h3><div class="fg"><div class="w2"><label class="f" for="file">PDF・PNG・JPEG（' . KKN_FILE_MAX_MB . 'MB まで）</label><input type="file" id="file" name="file" accept=".pdf,.png,.jpg,.jpeg"></div><div class="w2"><label class="f" for="kind">種類</label><select id="kind" name="kind">' . implode('', array_map(fn($k, $l) => '<option value="' . $k . '">' . h($l) . '</option>', array_keys(KKN_FKIND), KKN_FKIND)) . '</select></div></div><p style="margin-top:14px"><button class="btn ghost">預かる</button></p></form>';
    echo '<p class="mut" style="margin-top:10px">ファイルを足す・消す、メモを直すと、建築士の確認は外れます。</p></div>';
}
function kkn_page_file(int $id): void
{
    $f = kkn_get('files', $id); $c = $f ? kkn_case((int)$f['case_id']) : null; $p = kkn_file_dir() . '/' . $id . '.bin'; if (!$f || !$c || !is_file($p) || !in_array($f['mime'], array('application/pdf', 'image/png', 'image/jpeg'), true)) { kkn_404(); return; }
    header('Content-Type: ' . $f['mime']); header('Content-Length: ' . filesize($p)); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, no-store'); header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox"); header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($f['name'])); readfile($p);
}

/* ---- 点検 ---- */
function kkn_tab_check(array $c): void
{
    $id = (int)$c['id']; $chk = kkn_check($c); $me = kkn_me(); $can = kkn_is_shi() && (int)$me['firm_id'] === (int)$c['firm_id'];
    echo '<div class="note">ここは、規則による計算です。AI は使っていません。「値以下」は、入力された数と指定の値を比べた結果で、法令に合っているという意味ではありません。計算に入れていないものは、下の「人が確かめる項目」にあります。</div>';
    foreach ($chk['items'] as $x) {
        echo '<div class="card" id="c-' . h($x['k']) . '"><h2>' . h($x['title']) . '　' . kkn_tag(KKN_LV[$x['lv']][0], KKN_LV[$x['lv']][1]) . '</h2><p class="big" style="font-size:16.5px">' . h($x['head']) . '</p>';
        if ($x['calc']) echo '<h3>どの数から、どう計算したか</h3><div class="calc">' . implode('<br>', array_map('h', $x['calc'])) . '</div>';
        if ($x['note']) echo '<h3>計算に入れていないもの</h3>' . '<ul class="ng">' . implode('', array_map(fn($y) => '<li>' . h($y) . '</li>', $x['note'])) . '</ul>';
        if ($x['law']) echo '<details class="box"><summary>根拠の条文（e-Gov から取り出したもの・' . count($x['law']) . '件）</summary>' . kkn_law_html($x['law']) . '</details>';
        echo '</div>';
    }
    echo '<div class="card" id="diff"><h2>書類どうしの数字の食い違い（規則で比べたもの）</h2>';
    if (!$chk['diffs']) echo '<p>' . kkn_tag('ok', '見つからない') . '　面積表・申請書の下書き・案件の入力のあいだで、比べられる数は合っています。</p>';
    foreach ($chk['diffs'] as $x) { echo '<div class="it"><p>' . kkn_tag(KKN_LV[$x['lv']][0], $x['lv'] === 'ng' ? '食い違い' : '人が確かめる') . '　<b>' . h($x['text']) . '</b></p>'; foreach ($x['where'] as $w) echo '<div class="src"><small>見た所：' . h($w[0]) . '　' . h($w[1]) . '</small>' . h($w[2]) . '</div>'; echo '</div>'; }
    echo '<p class="mut">比べているのは、面積表の合計と申請書の下書きの面積、下書きの中の足し算と割合、階数、工事の種類と面積表の分け方です。図面そのものは読んでいません。</p></div>';
    // AI
    $a = kkn_json($c['ai_find']); echo '<div class="card" id="ai"><h2>AI が見つけた、食い違いかもしれない所</h2><p class="mut">AI に渡すのは、面積表・申請書の下書きの数・案件の入力（工事の種類・用途・階数・用途地域・指定の値）・図面のメモだけです。建て主と建築士の名前・住所は渡しません。AI は、法令に合うかどうかを答えません。返ってきた「見た所」が、渡した書類の行にそのまま無いものと、2つの行の数が同じものは、捨てます。</p>';
    if ($a) { $stale = ($a['hash'] ?? '') !== kkn_hash($c); echo '<p>' . ($stale ? kkn_tag('near', 'この結果は、中身が変わる前のものです') : kkn_tag('gray', '見た日時：' . ($a['at'] ?? ''))) . '　<span class="mut">見た書類：' . h(implode('・', $a['docs'] ?? array())) . ((int)($a['drop'] ?? 0) ? '　捨てた ' . (int)$a['drop'] . '件（見た所が書類に無い、または2つの行の数が同じ）' : '') . '</span></p>'; if (!($a['items'] ?? array())) echo '<p>AI は、食い違いを挙げませんでした。「食い違いが無い」という保証ではありません。</p>'; foreach ($a['items'] ?? array() as $x) echo '<div class="it"><p>' . kkn_tag('near', 'AI・人が確かめる') . '　<b>' . h($x['why']) . '</b></p><div class="src"><small>見た所：' . h($x['doc_a']) . '</small>' . h($x['line_a']) . '</div><div class="src"><small>見た所：' . h($x['doc_b']) . '</small>' . h($x['line_b']) . '</div></div>'; }
    echo kkn_form_open('ai_find') . '<button class="btn ghost">AI に食い違いを探させる</button></form></div>';
    // 人が確かめる項目
    $lk = kkn_looks($id); echo '<div class="card" id="hito"><h2>人が確かめる項目（このシステムが計算も点検もしていないもの）</h2><p class="mut">ここに並ぶものは、「問題なし」ではありません。建築士が1つずつ確かめて、印を付けます。印が全部付くまで、「確認した」は押せません。' . ($can ? '' : '印を付けられるのは、この案件の建築会社の建築士だけです。') . '</p>' . ($can ? kkn_form_open('look_save') : '');
    foreach (KKN_LOOKS as $k => $x) { $o = $lk[$k] ?? array('state' => '', 'memo' => '', 'by_' => '', 'at' => ''); echo '<div class="it' . ($o['state'] !== '' ? '' : ' off') . '"><p><b>' . h($x[0]) . '</b>　' . ($o['state'] === 'ok' ? kkn_tag('ok', '建築士が確かめた') : ($o['state'] === 'na' ? kkn_tag('gray', 'この案件には当たらない') : kkn_tag('near', 'まだ'))) . ($o['state'] !== '' ? '　<span class="mut">' . h($o['by_'] . '・' . substr($o['at'], 0, 16)) . '</span>' : '') . '</p><p class="mut">' . h($x[1]) . '</p>';
        if ($can) echo '<div class="bar"><select name="st_' . $k . '" aria-label="' . h($x[0]) . 'の印"><option value="">まだ</option><option value="ok"' . ($o['state'] === 'ok' ? ' selected' : '') . '>確かめた</option><option value="na"' . ($o['state'] === 'na' ? ' selected' : '') . '>この案件には当たらない</option></select><input type="text" name="memo_' . $k . '" value="' . h($o['memo']) . '" placeholder="メモ（どこで何を見たか）" aria-label="' . h($x[0]) . 'のメモ" style="flex:1 1 200px;min-width:0"></div>'; elseif ($o['memo'] !== '') echo '<p>メモ：' . h($o['memo']) . '</p>'; echo '</div>'; }
    echo ($can ? '<p style="margin-top:14px"><button class="btn">印を保存する</button></p></form>' : '') . '</div>';
}

/* ---- 申請書の下書き ---- */
function kkn_tab_form(array $c): void
{
    $id = (int)$c['id']; $no = kkn_get_s('f') === '3' ? '3' : '2'; $ok = kkn_confirmed($c); $d = kkn_draft($c); $F = kkn_law()['form']; $q = array('id' => $id, 'f' => $no);
    echo '<div class="card"><h2>面積の欄に入れる値</h2><p class="mut">面積表から写した値です。手で直せます。面積表を入れ直しても、ここは自動では変わりません（写し直すまで、「点検」に食い違いとして出ます）。' . ($c['draft_at'] !== '' ? '最後に変えた日時：' . h($c['draft_at']) : '') . '</p>' . kkn_form_open('draft_copy') . '<button class="btn ghost sm">面積表から写す（写し直す）</button></form>';
    if ($c['draft'] !== '') {
        $in = fn(string $n, string $v, string $l) => '<input type="text" name="' . $n . '" value="' . h($v) . '" inputmode="decimal" aria-label="' . h($l) . '" style="min-width:0">'; $tri = fn(string $n, array $v, string $l) => '<tr><th style="white-space:normal">' . h($l) . '</th><td>' . $in($n . '0', (string)$v[0], $l . ' 申請部分') . '</td><td>' . $in($n . '1', (string)$v[1], $l . ' 申請以外の部分') . '</td><td>' . $in($n . '2', (string)$v[2], $l . ' 合計') . '</td></tr>';
        echo kkn_form_open('draft_save') . '<div class="scroll-x"><table style="min-width:520px"><tr><th>欄</th><th>申請部分（㎡）</th><th>申請以外の部分（㎡）</th><th>合計（㎡）</th></tr><tr><th>敷地面積</th><td colspan="3">' . $in('shikichi', $d['shikichi'], '敷地面積') . '</td></tr>' . $tri('kenchiku', $d['kenchiku'], '建築面積（建築物全体）') . $tri('nobe', $d['nobe'], '延べ面積（建築物全体）'); $n = 0; foreach ($d['floors'] as $f => $x) echo $tri('fl' . $n++ . '_', $x, (string)$f . 'の床面積');
        echo '</table></div><h3>人が入れる欄（システムは計算しません。入れると、同じ下書きの面積と合っているかだけを比べます）</h3><div class="fg">'; foreach (array('kenchiku_kiso' => '建蔽率の算定の基礎となる建築面積（㎡）', 'bcr_form' => '建蔽率（%）', 'nobe_youseki' => '容積率の算定の延べ面積（㎡。入れない部分を引いた数）', 'far_form' => '容積率（%）') as $k => $l) echo '<div class="w2"><label class="f" for="d_' . $k . '">' . h($l) . '</label><input type="text" id="d_' . $k . '" name="' . $k . '" value="' . h($d[$k]) . '" inputmode="decimal"></div>';
        echo '</div><p style="margin-top:14px"><button class="btn">下書きの値を保存する</button></p></form>';
    }
    echo '</div><nav class="sub noprint"><a class="' . ($no === '2' ? 'on' : '') . '" href="' . h(kkn_u('case', array('id' => $id, 't' => 'form'))) . '">確認申請書（別記第二号様式）</a><a class="' . ($no === '3' ? 'on' : '') . '" href="' . h(kkn_u('case', array('id' => $id, 't' => 'form', 'f' => '3'))) . '">建築計画概要書（別記第三号様式）</a></nav>';
    echo '<div class="card"><h2>' . h($F[$no]['title'] ?? '') . 'の、欄と値の一覧</h2>' . ($ok ? '<div class="okbar">建築士が確認した版です（' . h($ok['name'] . '・' . $ok['reg'] . '・' . $ok['at']) . '）</div>' : '<div class="wm">下書きです。建築士の確認の前なので、提出用としては出せません。</div>');
    echo '<p class="bar noprint">' . kkn_a('下書きを印刷用に開く', 'form', $q) . kkn_a('下書きの CSV', 'form', $q + array('out' => 'csv')) . kkn_a('下書きの JSON', 'form', $q + array('out' => 'json')) . ($ok ? kkn_a('提出用を開く', 'form', $q + array('mode' => 'teishutsu'), 'btn sm') . kkn_a('提出用の CSV', 'form', $q + array('mode' => 'teishutsu', 'out' => 'csv'), 'btn sm') . kkn_a('提出用の JSON', 'form', $q + array('mode' => 'teishutsu', 'out' => 'json'), 'btn sm') : '<span class="mut">提出用は、建築士が「確認した」を押すと出せます。</span>') . '</p>';
    echo kkn_form_table(kkn_form($c, $no)) . kkn_form_about($no) . '</div>';
}
function kkn_form_about(string $no): string { $m = kkn_law()['meta']; $f = kkn_law()['form'][$no] ?? array('rev' => ''); return '<p class="mut">様式そのものの再現ではありません。欄の名前は、e-Gov 法令API の添付（版 ' . h($f['rev']) . '）から取り出したものです（取った日 ' . h((string)($m['fetched'] ?? '')) . '）。' . ($no === '2' && empty($m['form2_current']) ? '<b>確認申請書の欄は、e-Gov に添付のある最後の版（2026-10-01 施行）のものです。その後の改正（2026-11-24 施行）の版は、e-Gov に様式の添付が無く、欄が変わったかを確かめられていません。提出先の様式で確かめてください。</b>' : '') . '値が空の欄は、このシステムでは入れない欄です。人が書きます。</p>'; }
function kkn_form_table(array $rows): string
{
    $o = '<div class="scroll-x"><table class="stack"><tr><th>面</th><th>欄</th><th>値</th><th>出どころ・注</th></tr>'; $men = '';
    foreach ($rows as $r) { $o .= '<tr' . ($r['sub'] === '' ? ' style="background:#f7f9fc"' : '') . '><td class="d">' . ($r['men'] !== $men ? '第' . h($r['men']) . '面' : '') . '</td><td>' . ($r['sub'] === '' ? '<b>' . h($r['no'] . '．' . $r['label']) . '</b>' : '　' . h($r['sub'] . '．' . $r['label'])) . '</td><td>' . ($r['value'] !== '' ? nl2br(h($r['value'])) : ($r['auto'] ? '<span class="lv near">まだ空</span>' : '')) . '</td><td class="mut">' . h($r['src']) . ($r['note'] !== '' ? '<br>' . h($r['note']) : '') . '</td></tr>'; $men = $r['men']; }
    return $o . '</table></div>';
}
/** 欄と値の一覧を、印刷用の HTML・CSV・JSON で出す。mode=teishutsu（提出用）は、建築士が確認した版だけ。 */
function kkn_page_form(int $id): void
{
    $c = kkn_case($id); if (!$c) { kkn_404(); return; } $no = kkn_get_s('f') === '3' ? '3' : '2'; $sub = kkn_get_s('mode') === 'teishutsu'; $ok = kkn_confirmed($c); $out = kkn_get_s('out');
    if ($sub && !$ok) { kkn_404('提出用は、建築士が「確認した」を押した版だけ出せます。いまの中身は、まだ確認されていないか、確認のあとに変わっています', 403); return; }
    $rows = kkn_form($c, $no); $title = (string)(kkn_law()['form'][$no]['title'] ?? ''); $head = $sub ? '提出用（建築士 ' . $ok['name'] . '・' . $ok['reg'] . ' が ' . $ok['at'] . ' に確認した版）' : '下書き（建築士の確認の前。提出用ではありません）'; $name = 'kkakunin_' . $id . '_form' . $no . '_' . ($sub ? 'teishutsu' : 'shitagaki');
    if ($sub) kkn_hist($id, '提出用を出した', $title . '・' . ($out === '' ? '印刷用' : strtoupper($out)));
    if ($out === 'csv') { $o = kkn_csv_out($name); kkn_put($o, array($head)); kkn_put($o, array('様式', '面', '項', '細目', '欄の名前', '値', '出どころ', '注')); foreach ($rows as $r) kkn_put($o, array($title, '第' . $r['men'] . '面', $r['no'], $r['sub'], $r['label'], $r['value'], $r['src'], $r['note'])); return; }
    if ($out === 'json') { header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($name . '_' . date('Ymd') . '.json')); echo json_encode(array('system' => KKN_NAME, 'kind' => $sub ? '提出用' : '下書き', 'form' => $title, 'form_rev' => kkn_law()['form'][$no]['rev'] ?? '', 'case' => $c['name'], 'confirmed' => $sub ? array('name' => $ok['name'], 'reg' => $ok['reg'], 'at' => $ok['at']) : null, 'rows' => $rows), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT); return; }
    kkn_head($title . '｜' . $c['name']); echo '<div class="wrap"><p class="noprint bar"><a class="btn ghost sm" href="' . h(kkn_u('case', array('id' => $id, 't' => 'form') + ($no === '3' ? array('f' => '3') : array()))) . '">案件に戻る</a><button class="btn sm" onclick="window.print()">印刷する</button></p><div class="kami"><h1>' . h($title) . '　欄と値の一覧</h1><p>' . h($c['name']) . (KKN_DEMO ? '（架空の例）' : '') . '</p>' . ($sub ? '<div class="okbar">' . h($head) . '</div>' : '<div class="wm">' . h($head) . '</div>') . kkn_form_table($rows) . kkn_form_about($no) . '</div></div></body></html>';
}

/* ---- 指摘 ---- */
function kkn_tab_issues(array $c): void
{
    $id = (int)$c['id']; $me = kkn_me(); $can = kkn_is_shi() && (int)$me['firm_id'] === (int)$c['firm_id']; $l = kkn_all('SELECT * FROM issues WHERE case_id = ? ORDER BY no', array($id));
    echo '<div class="note">回答の下書きは、AI にも書かせられます。AI の材料は、指摘の文と「直した図面・書類」の欄だけです。「回答した」にできるのは、建築士が回答を確かめたあとです。</div>';
    foreach ($l as $i) {
        $st = $i['state']; $odd = $i['reply'] !== '' ? kkn_reply_odd($i, $i['reply']) : array(); $n = (int)$i['id'];
        echo '<div class="card" id="i' . $n . '"><h2>指摘 ' . (int)$i['no'] . '　' . kkn_tag(array('new' => 'ng', 'draft' => 'near', 'seen' => 'ok', 'done' => 'gray')[$st] ?? 'gray', KKN_ISTATE[$st] ?? '') . '</h2>' . kkn_form_open('issue_save') . '<input type="hidden" name="iid" value="' . $n . '"><div class="fg"><div class="w1"><label class="f" for="t' . $n . '">指摘の文（検査機関から来た文を、そのまま）</label><textarea id="t' . $n . '" name="text">' . h($i['text']) . '</textarea></div><div class="w2"><label class="f" for="g' . $n . '">受けた日</label><input type="text" id="g' . $n . '" name="got_on" value="' . h($i['got_on']) . '"></div><div class="w1"><label class="f" for="f' . $n . '">直した図面・書類（どの図面・書類の、どこを、どう直したか）</label><textarea id="f' . $n . '" name="fixed">' . h($i['fixed']) . '</textarea></div><div class="w1"><label class="f" for="r' . $n . '">回答の下書き' . ($i['reply_src'] === 'ai' || $i['reply_src'] === 'mcp' ? '（' . ($i['reply_src'] === 'ai' ? '画面の AI' : 'AI（MCP）') . 'が書いたもの。読んで直してください）' : '') . '</label><textarea id="r' . $n . '" name="reply" style="min-height:120px">' . h($i['reply']) . '</textarea></div></div>';
        if ($i['reply_used'] !== '') echo '<div class="src"><small>AI が見た所</small>' . h($i['reply_used']) . '</div>'; if ($odd) echo '<div class="err">回答の下書きに、材料（指摘の文・直した図面と書類）に無い数があります：' . h(implode('、', $odd)) . '　確かめてください。</div>';
        if ($st === 'seen' || $st === 'done') echo '<div class="okbar">回答を確かめた建築士：' . h($i['seen_by'] . '・' . $i['seen_at']) . ($st === 'done' ? '　回答した日：' . h($i['done_on']) : '') . '</div>';
        echo '<p class="bar" style="margin-top:12px"><button class="btn">保存する</button><button class="btn ghost" name="do" value="issue_ai">AI に回答の下書きを書かせる</button>' . ($can && $i['reply'] !== '' && $st === 'draft' ? '<button class="btn ghost" name="do" value="issue_seen">建築士として、この回答を確かめた</button>' : '') . ($st === 'seen' ? '<button class="btn ghost" name="do" value="issue_done">回答した、にする</button>' : '') . '</p><p class="mut">回答や指摘の文を変えて保存すると、建築士が確かめた印は外れます。</p></form></div>';
    }
    if (!$l) echo '<div class="card"><p class="mut">まだ指摘はありません。</p></div>';
    echo '<div class="card"><h2>指摘を1件、記録する</h2>' . kkn_form_open('issue_add') . '<label class="f" for="nt">指摘の文（検査機関から来た文を、そのまま）</label><textarea id="nt" name="text"></textarea><label class="f" for="ng">受けた日（空なら、きょう）</label><input type="text" id="ng" name="got_on" placeholder="' . h(kkn_today()) . '" style="max-width:220px"><p style="margin-top:14px"><button class="btn">記録する</button></p></form></div>';
}

/* ---- 建築士の確認 ---- */
function kkn_tab_ok(array $c): void
{
    $id = (int)$c['id']; $me = kkn_me(); $can = kkn_is_shi() && (int)$me['firm_id'] === (int)$c['firm_id']; $ok = kkn_confirmed($c); $chk = kkn_check($c); $b = kkn_confirm_blocks($c, $chk); $all = kkn_all('SELECT * FROM confirms WHERE case_id = ? ORDER BY id DESC', array($id));
    echo '<div class="card"><h2>いまの版</h2>' . ($ok ? '<div class="okbar">建築士が確認した版です。' . h($ok['name'] . '（' . $ok['reg'] . '）・' . $ok['at']) . '</div><p>この版を、「申請書の下書き」から提出用として出せます。案件・敷地・面積表・図面・下書きの値のどれかを変えると、確認は外れます。</p>' : '<div class="wm">' . ($all ? '確認のあとに中身が変わったので、確認は外れています。' : 'まだ、建築士は確認していません。') . '提出用は出せません。</div>');
    if (!$ok) {
        if ($b) echo '<h3>「確認した」を押す前に、足りないもの</h3><ul class="ng">' . implode('', array_map(fn($x) => '<li>' . h($x) . '</li>', $b)) . '</ul>';
        $warn = array(); foreach (array_merge($chk['items'], $chk['diffs']) as $x) if ($x['lv'] === 'ng' && isset($x['head'])) $warn[] = $x['title'] . '：' . $x['head']; elseif ($x['lv'] === 'look') $warn[] = isset($x['head']) ? $x['title'] . '：' . $x['head'] : $x['text'];
        if ($warn) echo '<h3>押す前に、建築士が読むもの（押すことはできます）</h3><ul class="ng">' . implode('', array_map(fn($x) => '<li>' . h($x) . '</li>', $warn)) . '</ul>';
        if ($can && !$b) echo kkn_form_open('confirm') . '<div class="cf"><label><input type="checkbox" name="read" value="1"><span>点検の結果と、申請書の下書きを読みました。建築士として、この版を確認します。</span></label></div><p><button class="btn">確認した</button></p></form>';
        elseif (!$can) echo '<div class="info">「確認した」を押せるのは、この案件の建築会社の、建築士として登録された人だけです。作成の補助の人と、AI（MCP）からは押せません。</div>';
    }
    echo '</div>'; $rows = array(); foreach ($all as $x) $rows[] = array('<span class="nw">' . h($x['at']) . '</span>', h($x['name']), h($x['reg']), $ok && (int)$ok['id'] === (int)$x['id'] ? kkn_tag('ok', 'いまの版') : kkn_tag('gray', '前の版（中身が変わった）'));
    echo kkn_card('確認の記録', kkn_table(array('いつ', '建築士', '登録', ''), $rows, 'まだありません。', true));
}

/* ================= 根拠の条文と、扱わないもの ================= */
function kkn_page_law(int $id): void
{
    $L = kkn_law(); kkn_begin('根拠と、扱わないもの', 'law');
    echo '<div class="card"><h2>このシステムが計算すること</h2><ul class="ng"><li>建ぺい率：面積表の建築面積の合計 ÷ 敷地面積。指定の建ぺい率と比べます</li><li>容積率：面積表の各階の床面積の合計 ÷ 敷地面積。指定の容積率と比べます</li><li>確認の申請が要る場合に当たるか：建築基準法第6条第1項の第1号から第3号と、第2項（防火地域及び準防火地域の外で、増築に係る部分が10㎡以内）</li><li>書類どうしの数字の食い違い：面積表・申請書の下書き・案件の入力</li></ul><p class="mut">どれも、入力された数からの計算です。法令に合っているかどうかは、判断しません。</p></div>';
    echo '<div class="card"><h2>扱わないもの（人が確かめる項目）</h2><p class="mut">案件ごとに、「点検」の画面に必ず出します。</p>'; foreach (KKN_LOOKS as $x) echo '<div class="it"><b>' . h($x[0]) . '</b><p class="mut" style="margin:0">' . h($x[1]) . '</p></div>'; echo '</div>';
    echo '<div class="card"><h2>根拠の条文</h2><p class="mut">条文は、手で書き写していません。e-Gov 法令API の本文から、プログラムで取り出したものです（取った日 ' . h((string)($L['meta']['fetched'] ?? '')) . '・施行規則の版 ' . h((string)($L['meta']['rev'] ?? '')) . '）。法令は改正されます。いまの条文は、リンク先の e-Gov で読んでください。</p>' . kkn_law_html(array_keys($L['art'])) . '</div>';
    echo '<div class="card"><h2>様式の欄</h2>'; foreach ($L['form'] as $no => $f) echo '<p><b>' . h($f['title']) . '</b>　' . count($f['rows']) . '欄　<span class="mut">版 ' . h($f['rev']) . '</span></p>'; echo kkn_form_about('2') . '</div>'; kkn_foot();
}

/* ================= 設定の確かめ ================= */
function kkn_page_settings(int $id): void
{
    $L = kkn_law(); $r = array('PHP' => PHP_VERSION, 'データの置き場に書ける' => is_writable(kkn_dir()) ? 'はい' : 'いいえ（書けるようにしてください）', '条文と様式（kkakunin_law.json）' => count($L['art']) . '条・様式 ' . count($L['form']) . 'つ（' . ($L['meta']['fetched'] ?? '読めません') . ' に取った）', '都市計画ナビのつなぎ先' => KKN_NAVI_URL !== '' ? KKN_NAVI_URL : '使わない（手入力だけ）', '外へつなぐ部品（curl）' => function_exists('curl_init') ? 'ある' : '無い（都市計画ナビと画面の AI は使えません）', '画面の AI' => KKN_API_BASE !== '' && KKN_API_KEY !== '' ? 'つなぐ設定がある（モデル ' . KKN_MODEL . '）' : '使わない', 'AI の入口（MCP）' => KKN_DEMO ? 'デモでは閉じている' : (strlen(KKN_MCP_TOKEN) >= 24 ? '開いている' : '閉じている（合言葉が24字より短い）'), '預かるファイルの上限' => KKN_FILE_MAX_MB . 'MB（サーバーの上限 upload_max_filesize=' . ini_get('upload_max_filesize') . '）', 'ファイルの種類を調べる部品（fileinfo）' => class_exists('finfo') ? 'ある' : '無い（ファイルを預かれません）');
    kkn_begin('設定の確かめ', ''); echo '<div class="card">' . kkn_dl($r) . '<p class="mut" style="margin-top:8px">設定は kkakunin_config.php に書きます。合言葉と鍵は、この画面に出しません。</p></div>';
    $rows = array(); foreach (kkn_all('SELECT * FROM logs ORDER BY id DESC LIMIT 30') as $x) $rows[] = array('<span class="nw">' . h(substr($x['created_at'], 0, 16)) . '</span>', h($x['who']), h($x['act'])); echo kkn_card('管理の記録', kkn_table(array('いつ', 'だれが', '何を'), $rows, 'まだありません。', true)); kkn_foot();
}
