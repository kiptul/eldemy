#!/usr/bin/env bash
# Smoke-test API ELDEMY (read-only + auth). Jalankan di mesin yang bisa akses backend.
# Pakai:  ./smoke-test-api.sh <NIS> <PASSWORD>   (login siswa)
#     atau EMAIL=1 ./smoke-test-api.sh <EMAIL> <PASSWORD>   (login peserta umum)
# Opsional: AI=1 untuk ikut tes AI Tutor (konsumsi kuota harian).
set -u
BASE="${BASE:-https://eldemy.eltaimayu.my.id/api}"
USER_ID="${1:-}"; PASS="${2:-}"
if [ -z "$USER_ID" ] || [ -z "$PASS" ]; then echo "Pakai: $0 <NIS|EMAIL> <PASSWORD>"; exit 1; fi

pass=0; fail=0
hit() { # method path [expect] [data]
  local method="$1" path="$2" expect="${3:-200}" data="${4:-}"
  local args=(-s -m 25 -o /tmp/eldemy_body.txt -w "%{http_code}" -X "$method" "$BASE$path"
    -H "Accept: application/json" -H "Authorization: Bearer $TOKEN")
  [ -n "$data" ] && args+=(-H "Content-Type: application/json" -d "$data")
  local code; code=$(curl "${args[@]}")
  if [ "$code" = "$expect" ]; then printf "  \033[32m✓\033[0m %-6s %-40s %s\n" "$method" "$path" "$code"; pass=$((pass+1))
  else printf "  \033[31m✗\033[0m %-6s %-40s got %s (harap %s)\n" "$method" "$path" "$code" "$expect"; fail=$((fail+1))
    echo "      body: $(head -c 200 /tmp/eldemy_body.txt)"; fi
}

echo "== LOGIN =="
if [ "${EMAIL:-0}" = "1" ]; then
  LOGIN=$(curl -s -m 25 -X POST "$BASE/login-email" -H "Accept: application/json" -H "Content-Type: application/json" -d "{\"email\":\"$USER_ID\",\"password\":\"$PASS\"}")
else
  LOGIN=$(curl -s -m 25 -X POST "$BASE/login" -H "Accept: application/json" -H "Content-Type: application/json" -d "{\"nis\":\"$USER_ID\",\"password\":\"$PASS\"}")
fi
TOKEN=$(echo "$LOGIN" | python3 -c "import sys,json;print(json.load(sys.stdin).get('token',''))" 2>/dev/null)
if [ -z "$TOKEN" ]; then echo "  ✗ Login GAGAL. Respons: $(echo "$LOGIN" | head -c 300)"; exit 1; fi
echo "  ✓ Login OK, token len=${#TOKEN}"

echo "== ENDPOINT (read-only) =="
hit GET  /user
hit GET  /beranda
hit GET  /mapel-saya
hit GET  /my-courses
hit GET  /courses
hit GET  /notifications
hit GET  /nilai-saya
hit GET  /rapor-saya
hit GET  /history/last-learning

if [ "${AI:-0}" = "1" ]; then
  echo "== AI TUTOR (konsumsi kuota) =="
  hit POST /ai-tutor/chat 200 '{"character_id":"nara","message":"Jelaskan hukum Newton pertama secara singkat"}'
fi

echo ""
echo "HASIL: $pass lolos, $fail gagal"
