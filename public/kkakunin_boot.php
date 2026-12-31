<?php
/** Kurage 確認申請 — 設定の読み込みと、初めの値。MIT License / (c) 株式会社エクスブリッジ */
declare(strict_types=1);
date_default_timezone_set('Asia/Tokyo'); mb_internal_encoding('UTF-8');
define('KKN_HOME', PHP_SAPI === 'cli' && !getenv('KKN_WEB_TEST') ? __DIR__ : dirname((string)($_SERVER['SCRIPT_FILENAME'] ?? __FILE__)));
if (is_file(KKN_HOME . '/kkakunin_config.php')) require KKN_HOME . '/kkakunin_config.php';
function kkn_def(string $k, $v): void { if (!defined($k)) define($k, $v); }
kkn_def('KKN_ORG_NAME', 'サンプル設計サポート');   // 画面に出す、このシステムを使う事業者の名前
kkn_def('KKN_SETUP_PASS', '');                    // 最初の1人を登録するときだけ使う合言葉（空のままでは登録できない）
kkn_def('KKN_MCP_TOKEN', '');                     // AI の入口（MCP）の合言葉。24字以上。空なら閉じている
kkn_def('KKN_NAVI_URL', 'https://kurage.exbridge.jp/ktoshikeikaku.php');   // 敷地の下調べに使う Kurage 都市計画ナビ。空なら使わない（手入力だけ）
kkn_def('KKN_API_BASE', '');                      // 画面の AI（OpenAI 互換の API）の URL。空なら使わない
kkn_def('KKN_API_KEY', '');
kkn_def('KKN_MODEL', '');
kkn_def('KKN_JSON_MODE', true);                   // 'schema'＝形まで指定する・true＝JSON とだけ指定する・false＝指定しない
kkn_def('KKN_EXTRA_PARAMS', array());
kkn_def('KKN_AI_TIMEOUT', 90);
kkn_def('KKN_DAY_MAX', 200);                      // 1日の AI の回数
kkn_def('KKN_PERSON_HOUR', 40);                   // 1人の1時間の AI の回数
kkn_def('KKN_FILE_MAX_MB', 20);                   // 預かる図面1つの大きさの上限
kkn_def('KKN_DATA_DIR', KKN_HOME . '/kkakunin_data');
kkn_def('KKN_DEMO', false);
kkn_def('KKN_BRAND_COLOR', '#2b5fa8');
const KKN_NAME = 'Kurage 確認申請';
const KKN_SCHEMA = 1;
const KKN_PASS_MIN = 10;
require __DIR__ . '/kkakunin_lib.php';
require __DIR__ . '/kkakunin_core.php';
require __DIR__ . '/kkakunin_user.php';
require __DIR__ . '/kkakunin_pages.php';
if (KKN_DEMO) require KKN_HOME . '/demo_seed/seed.php';
