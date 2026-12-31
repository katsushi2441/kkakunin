#!/usr/bin/env bash
# 配布用の zip を作る。鍵・データ・デモの設定は入れない。
set -euo pipefail
cd "$(dirname "$0")/.."
out=outputs/kurage-kakunin.zip; tmp=$(mktemp -d); trap 'rm -rf "$tmp"' EXIT; d="$tmp/kurage-kakunin"; mkdir -p "$d/public" "$d/docs" "$d/tests/fixtures" "$d/demo" "$d/scripts" "$d/data/law" outputs
cp public/*.php public/kkakunin_config.php.example public/kkakunin-mascot.png public/kkakunin_law.json public/.htaccess "$d/public/"; rm -f "$d/public/kkakunin_config.php"
cp README.md LICENSE "$d/"; cp docs/*.md "$d/docs/"; cp tests/*.php tests/*.py "$d/tests/"; cp tests/fixtures/*.json "$d/tests/fixtures/"; cp -r demo/. "$d/demo/"; cp scripts/extract_law.py scripts/build_package.sh scripts/make_mihon.py "$d/scripts/"; cp data/law/*.pdf data/law/fetched.json "$d/data/law/"
if find "$d" \( -name '*.sqlite*' -o -name 'kkakunin_data' -o -name '.env*' -o -name '__pycache__' \) | grep -q . || [ -e "$d/public/kkakunin_config.php" ]; then echo "設定かデータが混ざった。止める" >&2; exit 1; fi
if grep -rqE --exclude=build_package.sh "sk-[A-Za-z0-9]{20}|/home/[a-z]+/|192\.168\.|RELAY_" "$d"; then echo "鍵か社内の場所らしい文字がある。止める" >&2; grep -rlE --exclude=build_package.sh "sk-[A-Za-z0-9]{20}|/home/[a-z]+/|192\.168\.|RELAY_" "$d" >&2; exit 1; fi
rm -f "$out"; (cd "$tmp" && zip -qrX - kurage-kakunin) > "$out"; unzip -l "$out"
