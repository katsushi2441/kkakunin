#!/usr/bin/env bash
# 手元の確かめ用に、デモと同じ形の公開フォルダを outputs/devgate/ に作る（サーバーは起こさない）。
# 共有の入口（devgate）に載せて見る。画面の AI は「使わない」にしてある。データは公開フォルダの外（outputs/devgate_data/）。
set -euo pipefail
cd "$(dirname "$0")/.."; d=outputs/devgate; rm -rf "$d"; mkdir -p "$d/demo_seed" outputs/devgate_data
cp public/*.php public/kkakunin-mascot.png public/kkakunin_law.json "$d/"; rm -f "$d/kkakunin_config.php"
cp demo/index.php "$d/"; cp demo/demo_seed/* "$d/demo_seed/"
for f in kkakunin-ogp.png kkakunin-gamen.png; do [ -f "outputs/$f" ] && cp "outputs/$f" "$d/"; done
sed -e "s/__KKN_API_KEY__//" -e "s#__KKN_API_BASE__##" demo/kkakunin_config.php > "$d/kkakunin_config.php"
printf "define('KKN_DATA_DIR', '%s');\n" "$(pwd)/outputs/devgate_data" >> "$d/kkakunin_config.php"
php -l "$d/kkakunin_config.php" >/dev/null; echo "$(pwd)/$d"
