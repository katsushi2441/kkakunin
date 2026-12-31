<?php
/** 試験用の都市計画ナビ。本物の返事を保存したもの（tests/fixtures/navi_ok.json）を返す。「無い」を含む住所は見つからない、「未収録」は収録の無い市区町村、「二つ」は用途地域が2つ。 */
header('Content-Type: application/json; charset=UTF-8'); $q = (string)($_GET['q'] ?? ''); if ($f = getenv('KKN_FAKE_LOG')) file_put_contents($f . '.navi', $_SERVER['REQUEST_URI'] . "\n", FILE_APPEND);
if (strpos((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/api') === false) { http_response_code(404); echo '{}'; return; }
if (mb_strpos($q, '無い') !== false) { echo json_encode(array('status' => 'not_found', 'query' => $q), JSON_UNESCAPED_UNICODE); return; }
$j = json_decode((string)file_get_contents(__DIR__ . '/fixtures/navi_ok.json'), true); $j['query'] = $q;
if (mb_strpos($q, '未収録') !== false) { $j['covered'] = false; $j['layers'] = array(); }
if (mb_strpos($q, '二つ') !== false) $j['layers']['youto'][] = array('name' => '第一種低層住居専用地域', 'bcr' => '50', 'far' => '100');
echo json_encode($j, JSON_UNESCAPED_UNICODE);
