<?php
/** デモ（https://proto.exbridge.jp/kkakunin/）の設定。架空の例。訪問者ごとに別の見本データを作り、2日で消す。
 *  AI は当社サーバーの gemma4。つなぎ先と合言葉は配置のときに入れる（リポジトリに置かない）。 */
define('KKN_ORG_NAME', '見本設計サポート（架空の例）');
define('KKN_DEMO', true);
define('KKN_NAVI_URL', 'https://kurage.exbridge.jp/ktoshikeikaku.php');
define('KKN_API_BASE', '__KKN_API_BASE__');
define('KKN_API_KEY', '__KKN_API_KEY__');
define('KKN_MODEL', 'gemma4:12b-it-qat');
define('KKN_JSON_MODE', 'schema');
define('KKN_EXTRA_PARAMS', array('reasoning_effort' => 'none'));
define('KKN_AI_TIMEOUT', 100);
define('KKN_DAY_MAX', 150);       // デモ全体の1日の回数（訪問者をまたいで数える）
define('KKN_PERSON_HOUR', 12);
