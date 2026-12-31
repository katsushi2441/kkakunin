<?php
/** 試験用の AI。決まった返事を返す。渡された文を残す（渡してはいけないものが混ざらないかを見るため）。 */
$j = json_decode((string)file_get_contents('php://input'), true); $sys = (string)($j['messages'][0]['content'] ?? ''); $u = (string)(end($j['messages'])['content'] ?? ''); if ($f = getenv('KKN_FAKE_LOG')) file_put_contents($f, $u . "\n----\n", FILE_APPEND); header('Content-Type: application/json');
$doc = function (string $name) use ($u): array { return preg_match('/【' . preg_quote($name, '/') . '】\n(.*?)(?:\n\n|$)/su', $u, $m) ? explode("\n", trim($m[1])) : array(); };
if (mb_strpos($sys, '食い違いを探す係') !== false) {
    $a = array_values(array_filter($doc('面積表'), fn($l) => mb_strpos($l, '建築面積') === 0)); $b = array_values(array_filter($doc('申請書の下書き'), fn($l) => mb_strpos($l, '建築面積') === 0));
    usort($a, fn($x, $y) => (int)(mb_strpos($b[0] ?? '', (string)substr(strrchr($x, ','), 1)) !== false) <=> (int)(mb_strpos($b[0] ?? '', (string)substr(strrchr($y, ','), 1)) !== false));   // 下書きに無い数の行を先に
    $o = array('items' => array(array('doc_a' => '面積表', 'line_a' => $a[0] ?? '', 'doc_b' => '申請書の下書き', 'line_b' => $b[0] ?? '', 'why' => '建築面積の数が、面積表と申請書の下書きで違います'), array('doc_a' => '面積表', 'line_a' => '建築面積,,,999.99', 'doc_b' => '申請書の下書き', 'line_b' => $b[0] ?? '', 'why' => '書類に無い行を見たことにした、捨てられるはずの件'), array('doc_a' => '【面積表】', 'line_a' => $doc('面積表')[1] ?? '', 'doc_b' => '申請書の下書き', 'line_b' => $doc('申請書の下書き')[0] ?? '', 'why' => '数は同じで書き方だけが違う、捨てられるはずの件')));
} else { $fx = $doc('直した図面・書類'); $o = array('reply' => 'ご指摘の点につきまして、' . rtrim($fx[0] ?? '', '。') . '。ご確認をお願いいたします。', 'used' => mb_substr($fx[0] ?? '', 0, 20)); }
echo json_encode(array('choices' => array(array('message' => array('content' => json_encode($o, JSON_UNESCAPED_UNICODE))))), JSON_UNESCAPED_UNICODE);
