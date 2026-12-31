<?php
/** Kurage 確認申請 — ログインと、使う人の画面。MIT License / (c) 株式会社エクスブリッジ */
declare(strict_types=1);

/* ================= ログイン ================= */
function kkn_page_login(): void
{
    $first = kkn_count('SELECT COUNT(*) FROM users') === 0; $err = ''; $login = kkn_post_s('login', 60); $name = kkn_post_s('name', 60);
    $pw = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
    if (kkn_post() && isset($_POST['enter'])) {
        if (!kkn_csrf_ok()) $err = '画面が古くなっています。もう一度入れてください。';
        elseif (!kkn_gate('gate.json', $login)) $err = '続けて間違えたため、しばらく入れません。10分ほど待ってください。';
        elseif ($first) {
            if (KKN_SETUP_PASS === '' || !hash_equals(KKN_SETUP_PASS, is_string($_POST['setup'] ?? null) ? $_POST['setup'] : '')) $err = '登録の合言葉が違います（設定ファイルの KKN_SETUP_PASS）。';
            elseif ($name === '' || !preg_match('/^[A-Za-z0-9._@-]{2,60}$/', $login)) $err = '名前と、入るときの名前（半角の英数字）を入れてください。';
            elseif (($err = kkn_pass_check($pw, $login)) === '') {
                $id = kkn_tx(fn() => kkn_count('SELECT COUNT(*) FROM users') ? 0 : kkn_insert('users', array('login' => $login, 'name' => $name, 'role' => 'hojo', 'admin' => 1, 'hash' => password_hash($pw, PASSWORD_DEFAULT), 'stamp' => kkn_new_stamp())));
                if ($id) { kkn_gate('gate.json', $login, true); kkn_enter(kkn_get('users', $id)); kkn_log('最初の1人を登録した'); kkn_go(kkn_u()); return; }
                $err = 'もう登録されています。';
            }
        } else {
            $u = kkn_one('SELECT * FROM users WHERE login = ?', array($login));
            // 名前が無いときも同じだけ時間を使う（登録があるかどうかを、かかる時間から分からないように）
            $hit = password_verify($pw, $u ? $u['hash'] : '$2y$10$1atPin6PcKS3MbtDcVAfOuSbV5vjP/whyxyihdOtkqLr4q1F6btAi') && $u && (int)$u['active'] === 1;
            if ($hit) { kkn_gate('gate.json', $login, true); kkn_enter($u); kkn_go(kkn_u()); return; }
            $err = '入るときの名前か、合言葉が違います。';
        }
    }
    kkn_head(($first ? '最初の1人の登録' : '入る') . '｜' . KKN_NAME); kkn_top('login');
    echo '<div class="card" style="max-width:480px;margin:20px auto"><h1>' . ($first ? '最初の1人（作成の補助・管理）を登録する' : KKN_NAME . 'に入る') . '</h1>' . kkn_msgs('', $err) . '<form method="post">' . kkn_csrf();
    if ($first) echo '<label class="f" for="setup">登録の合言葉（設定ファイルの KKN_SETUP_PASS）</label><input type="password" id="setup" name="setup" autocomplete="off"><label class="f" for="name">名前</label><input type="text" id="name" name="name" value="' . h($name) . '">';
    echo '<label class="f" for="login">入るときの名前</label><input type="text" id="login" name="login" value="' . h($login) . '" autocomplete="username" autocapitalize="none"><label class="f" for="pass">合言葉' . ($first ? '（' . KKN_PASS_MIN . '文字以上）' : '') . '</label><input type="password" id="pass" name="pass" autocomplete="' . ($first ? 'new-password' : 'current-password') . '"><p style="margin-top:14px"><button class="btn" name="enter" value="1">' . ($first ? '登録して入る' : '入る') . '</button></p></form></div>';
    kkn_foot();
}
function kkn_page_logout(int $id): void { if (kkn_post()) { $_SESSION = array(); session_regenerate_id(true); } kkn_go(kkn_u()); }
function kkn_page_password(int $id): void
{
    $me = kkn_me(); $err = '';
    if (kkn_post()) {
        $a = is_string($_POST['now'] ?? null) ? $_POST['now'] : ''; $b = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
        if (!kkn_gate('gate.json', $me['login'])) $err = '続けて間違えたため、しばらく変えられません。';
        elseif (!password_verify($a, $me['hash'])) $err = 'いまの合言葉が違います。';
        elseif (($err = kkn_pass_check($b, $me['login'])) === '') { kkn_gate('gate.json', $me['login'], true); kkn_update('users', (int)$me['id'], array('hash' => password_hash($b, PASSWORD_DEFAULT), 'stamp' => kkn_new_stamp())); kkn_enter(kkn_get('users', (int)$me['id'])); kkn_flash('合言葉を変えました。'); kkn_go(kkn_u()); return; }
    }
    kkn_begin('自分の合言葉を変える', '', '', $err);
    echo '<div class="card" style="max-width:480px"><form method="post">' . kkn_csrf() . '<label class="f" for="now">いまの合言葉</label><input type="password" id="now" name="now" autocomplete="current-password"><label class="f" for="pass">新しい合言葉（' . KKN_PASS_MIN . '文字以上）</label><input type="password" id="pass" name="pass" autocomplete="new-password"><p style="margin-top:14px"><button class="btn">変える</button></p></form></div>'; kkn_foot();
}

/** 建築士の資格の書き方。様式の「（　）建築士（　）登録第　号」に入る。 */
function kkn_shi_text(array $u): string { return $u['shikaku'] . '建築士　' . $u['reg_by'] . '登録第' . $u['reg_no'] . '号'; }
function kkn_firm_opts(): array { $o = array('0' => '（なし）'); foreach (kkn_all('SELECT id, name FROM firms ORDER BY id') as $f) $o[(string)$f['id']] = $f['name']; return $o; }
function kkn_page_user_edit(int $id): void
{
    $u = $id ? kkn_get('users', $id) : null; if ($id && !$u) { kkn_404(); return; } $err = '';
    $spec = array(array('k' => 'name', 'l' => '名前', 'req' => 1, 'max' => 60), array('k' => 'login', 'l' => '入るときの名前（半角の英数字）', 'req' => 1, 'max' => 60), array('k' => 'role', 'l' => '役割', 't' => 'select', 'o' => kkn_roles()),
        array('k' => 'admin', 'l' => '管理もする（建築会社と使う人を決められる）', 't' => 'check'), array('k' => 'firm_id', 'l' => '建築会社（建築士は必ず選ぶ）', 't' => 'select', 'o' => kkn_firm_opts(), 'g' => '建築士として登録する人だけ', 'help' => '建築士は、自分の建築会社の案件だけを見て、確かめます'),
        array('k' => 'shikaku', 'l' => '資格', 't' => 'select', 'o' => array('' => '（なし）', '一級' => '一級建築士', '二級' => '二級建築士', '木造' => '木造建築士')), array('k' => 'reg_by', 'l' => '登録（大臣・◯◯県知事）', 'max' => 20, 'ph' => '例 愛知県知事'), array('k' => 'reg_no', 'l' => '登録番号', 'max' => 20, 'help' => '免許証を見て入れてください。申請書の設計者・代理者の欄には、ここに登録番号のある人だけが入ります'),
        array('k' => 'active', 'l' => '使える（外すと、すぐに入れなくなります）', 't' => 'check', 'w' => 1)); $v = $u ?? array('active' => 1, 'role' => 'hojo');
    if (kkn_post() && isset($_POST['del']) && $u) { if ($id === (int)kkn_me()['id']) $err = '自分は消せません。'; elseif ((int)$u['admin'] && !kkn_other_admin($id)) $err = '管理の人がいなくなるので、消せません。'; elseif (kkn_count('SELECT COUNT(*) FROM cases WHERE designer_id = ? OR agent_id = ?', array($id, $id)) || kkn_count('SELECT COUNT(*) FROM confirms WHERE user_id = ?', array($id))) $err = '案件の設計者・代理者になっているか、確認の記録がある人は消せません。「使える」を外してください。'; else { kkn_exec('DELETE FROM users WHERE id = ?', array($id)); kkn_log('使う人を消した：' . $u['name']); kkn_flash('消しました。'); kkn_go(kkn_u('users')); return; } }
    elseif (kkn_post()) {
        list($v, $err) = kkn_read($spec, $_POST); $v['firm_id'] = (int)$v['firm_id']; $pw = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : ''; if ($err === '' && !preg_match('/^[A-Za-z0-9._@-]{2,60}$/', $v['login'])) $err = '入るときの名前は、半角の英数字と . _ @ - で2文字以上にしてください。'; if ($err === '' && kkn_one('SELECT 1 x FROM users WHERE login = ? AND id <> ?', array($v['login'], $id))) $err = '同じ「入るときの名前」の人がいます。';
        if ($err === '' && $v['role'] === 'shi' && (!$v['firm_id'] || $v['shikaku'] === '' || $v['reg_by'] === '' || $v['reg_no'] === '')) $err = '建築士として登録するには、建築会社・資格・登録・登録番号の4つが要ります。';
        if ($err === '' && $v['role'] !== 'shi' && ($v['shikaku'] !== '' || $v['reg_no'] !== '')) $err = '資格と登録番号は、役割が「建築士」の人だけに入れてください。';
        if ($err === '' && $u && $u['role'] === 'shi' && $v['role'] !== 'shi' && kkn_count('SELECT COUNT(*) FROM cases WHERE designer_id = ? OR agent_id = ?', array($id, $id))) $err = 'この人は、案件の設計者か代理者になっています。先に案件から外してください。';
        if ($err === '' && (!$u || $pw !== '')) $err = kkn_pass_check($pw, $v['login']); if ($err === '' && $u && (int)$u['admin'] && (!$v['admin'] || !$v['active']) && !kkn_other_admin($id)) $err = '管理の人がいなくなるので、変えられません。';
        if ($err === '') { if ($pw !== '') $v['hash'] = password_hash($pw, PASSWORD_DEFAULT); if (!$u || $pw !== '' || $u['role'] !== $v['role'] || (int)$u['active'] !== $v['active'] || (int)$u['admin'] !== $v['admin']) $v['stamp'] = kkn_new_stamp(); if ($u) kkn_update('users', $id, $v); else $id = kkn_insert('users', $v); if (($_SESSION['kkn_in']['id'] ?? 0) === $id) kkn_enter(kkn_get('users', $id)); kkn_log('使う人を保存した：' . $v['name']); kkn_flash('保存しました。'); kkn_go(kkn_u('users')); return; }
    }
    kkn_edit_form($u ? '使う人を直す' : '使う人を足す', $spec, $v, $err, 'users', '', '<label class="f" for="pass">' . ($u ? '新しい合言葉（変えないなら空）' : '合言葉（' . KKN_PASS_MIN . '文字以上）') . '</label><input type="password" id="pass" name="pass" autocomplete="new-password">', $u ? 'この人を消す' : '');
}

function kkn_page_users(int $id): void
{
    $f = kkn_firm_opts(); $rows = array(); foreach (kkn_all('SELECT * FROM users ORDER BY active DESC, id') as $u) $rows[] = array(KKN_DEMO ? h($u['name']) : '<a href="' . h(kkn_u('user_edit', array('id' => $u['id']))) . '">' . h($u['name']) . '</a>', h($u['login']), h(kkn_roles()[$u['role']]) . ((int)$u['admin'] ? '・管理' : '') . ((int)$u['active'] ? '' : ' ' . kkn_tag('gray', '停止中')), $u['role'] === 'shi' ? h(($f[(string)$u['firm_id']] ?? '') . '　' . kkn_shi_text($u)) : '');
    kkn_begin('使う人', 'users', KKN_DEMO ? '' : kkn_a('1人足す', 'user_edit', array(), 'btn sm')); if (KKN_DEMO) echo '<div class="info">デモでは、使う人の登録と合言葉の変更は止めています。</div>';
    echo '<div class="card"><p class="mut">作成の補助：案件を登録し、図面と面積表を入れ、点検し、下書きを作ります。「確認した」は押せません。<br>建築士：自分の建築会社の案件を読み、人が確かめる項目に印を付け、「確認した」を押します。提出用を出せるのは、建築士が確認した版だけです。</p>' . kkn_table(array('名前', '入るときの名前', '役割', '建築士の登録'), $rows, 'まだありません。', true) . '</div>'; kkn_foot();
}

/* ================= 建築会社 ================= */
function kkn_firm_spec(): array { return array(array('k' => 'name', 'l' => '建築会社の名前', 'req' => 1, 'max' => 80), array('k' => 'office', 'l' => '建築士事務所の名前', 'max' => 80), array('k' => 'office_kind', 'l' => '事務所の種別', 't' => 'select', 'o' => array('' => '（なし）', '一級' => '一級建築士事務所', '二級' => '二級建築士事務所', '木造' => '木造建築士事務所')), array('k' => 'office_reg', 'l' => '事務所の登録（◯◯県知事登録第…号）', 'max' => 60, 'ph' => '例 愛知県知事登録第(い-0)00000号'), array('k' => 'zip', 'l' => '郵便番号', 'max' => 10), array('k' => 'addr', 'l' => '所在地', 'max' => 120), array('k' => 'tel', 'l' => '電話番号', 'max' => 20)); }
function kkn_page_firm_edit(int $id): void
{
    $f = $id ? kkn_get('firms', $id) : null; if ($id && !$f) { kkn_404(); return; } $err = ''; $v = $f ?? array();
    if (kkn_post() && isset($_POST['del']) && $f) { if (kkn_count('SELECT COUNT(*) FROM cases WHERE firm_id = ?', array($id)) || kkn_count('SELECT COUNT(*) FROM users WHERE firm_id = ?', array($id))) $err = '案件か建築士が付いている建築会社は消せません。'; else { kkn_exec('DELETE FROM firms WHERE id = ?', array($id)); kkn_log('建築会社を消した：' . $f['name']); kkn_flash('消しました。'); kkn_go(kkn_u('firms')); return; } }
    elseif (kkn_post()) { list($v, $err) = kkn_read(kkn_firm_spec(), $_POST); if ($err === '') { if ($f) { kkn_update('firms', $id, $v); foreach (kkn_all('SELECT id FROM cases WHERE firm_id = ?', array($id)) as $c) kkn_touch((int)$c['id'], '建築会社の登録を直した'); } else kkn_insert('firms', $v); kkn_log('建築会社を保存した：' . $v['name']); kkn_flash('保存しました。'); kkn_go(kkn_u('firms')); return; } }
    kkn_edit_form($f ? '建築会社を直す' : '建築会社を足す', kkn_firm_spec(), $v, $err, 'firms', '仕事を頼んでくる建築会社です。建築士事務所の登録は、申請書の設計者・代理者の欄に入ります。', '', $f ? 'この建築会社を消す' : '');
}
function kkn_page_firms(int $id): void
{
    $rows = array(); foreach (kkn_all('SELECT * FROM firms ORDER BY id') as $f) $rows[] = array(KKN_DEMO ? h($f['name']) : '<a href="' . h(kkn_u('firm_edit', array('id' => $f['id']))) . '">' . h($f['name']) . '</a>', h($f['office'] . ($f['office_kind'] !== '' ? '（' . $f['office_kind'] . '建築士事務所）' : '')), h($f['office_reg']), (string)kkn_count("SELECT COUNT(*) FROM users WHERE firm_id = ? AND role = 'shi' AND active = 1", array((int)$f['id'])) . '人');
    kkn_begin('建築会社', 'firms', KKN_DEMO ? '' : kkn_a('1社足す', 'firm_edit', array(), 'btn sm')); if (KKN_DEMO) echo '<div class="info">デモでは、建築会社の登録は止めています。</div>';
    echo '<div class="card">' . kkn_table(array('建築会社', '建築士事務所', '事務所の登録', '建築士'), $rows, 'まだありません。先に建築会社を足し、その会社の建築士を「使う人」に足してください。', true) . '</div>'; kkn_foot();
}
