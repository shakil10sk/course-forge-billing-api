#!/usr/bin/env bash
# Comprehensive endpoint sweep for CourseForge API.
# Hits every route with the right auth + body and reports PASS/FAIL.
#
# Usage:
#   ./scripts/sweep.sh                                  # against http://localhost:8000
#   BASE=https://billing.example.com ./scripts/sweep.sh # against any URL
#
# Requires:
#   - The API server reachable at $BASE
#   - php artisan tinker working (script mints a Sanctum token for user id=6)
#   - Seeded admin (admin@courseforge.test / admin123) and demo (demo@courseforge.test / demo123) users
#   - At least one user with an active subscription (id=6 by default)

BASE=${BASE:-http://localhost:8000}
LAST_CODE=""
PASS=0
FAIL=0
SKIP=0
RESULTS_FILE=/tmp/cf_results.txt
: > "$RESULTS_FILE"

# pretty colors
G='\033[32m'; R='\033[31m'; Y='\033[33m'; D='\033[0m'

# log + classify a result based on expected status codes (space-separated list)
record() {
  local label="$1" actual="$2" expected="$3" body="$4"
  if echo " $expected " | grep -q " $actual "; then
    echo -e "${G}PASS${D} [$actual] $label"
    PASS=$((PASS+1))
    echo "PASS [$actual] $label" >> "$RESULTS_FILE"
  else
    echo -e "${R}FAIL${D} [$actual, expected one of: $expected] $label"
    echo "  body: $(echo "$body" | head -c 200)"
    FAIL=$((FAIL+1))
    echo "FAIL [$actual exp $expected] $label :: $(echo "$body" | head -c 200)" >> "$RESULTS_FILE"
  fi
}

# helper: do request, write status to /tmp/cf_code, body to /tmp/cf_body, echo body
req() {
  local method="$1" path="$2"; shift 2
  curl -s -o /tmp/cf_body.txt -w "%{http_code}" -X "$method" "$BASE$path" "$@" > /tmp/cf_code.txt
  cat /tmp/cf_body.txt
}
get_code() { cat /tmp/cf_code.txt; }

#=================================================
# Phase 1 — public endpoints
#=================================================
echo ""
echo "=== Phase 1: public endpoints ==="

B=$(req GET /); record "GET /"            "$(get_code)" "200" "$B"
B=$(req GET /up); record "GET /up"        "$(get_code)" "200" "$B"
B=$(req GET /api/plans -H "Accept: application/json"); record "GET /api/plans" "$(get_code)" "200" "$B"
B=$(req GET /api/plans/starter -H "Accept: application/json"); record "GET /api/plans/starter" "$(get_code)" "200" "$B"
B=$(req GET /api/plans/nonexistent -H "Accept: application/json"); record "GET /api/plans/nonexistent (404)" "$(get_code)" "404" "$B"

#=================================================
# Phase 2 — auth flows
#=================================================
echo ""
echo "=== Phase 2: auth flows ==="

# 2.1 register a fresh user
EMAIL="sweep+$(date +%s)@example.com"
B=$(req POST /api/auth/register \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d "{\"name\":\"Sweep\",\"email\":\"$EMAIL\",\"password\":\"Password123!\",\"password_confirmation\":\"Password123!\",\"device_name\":\"sweep\"}")
record "POST /api/auth/register (new user)" "$(get_code)" "200 201" "$B"
USER_TOKEN=$(echo "$B" | python3 -c "import sys,json;print(json.load(sys.stdin).get('token',''))" 2>/dev/null)

# 2.2 register with same email (should fail validation)
B=$(req POST /api/auth/register \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d "{\"name\":\"Dup\",\"email\":\"$EMAIL\",\"password\":\"Password123!\",\"password_confirmation\":\"Password123!\",\"device_name\":\"sweep\"}")
record "POST /api/auth/register (duplicate, 422)" "$(get_code)" "422" "$B"

# 2.3 login admin
B=$(req POST /api/auth/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"admin@courseforge.test","password":"admin123","device_name":"sweep"}')
record "POST /api/auth/login (admin)" "$(get_code)" "200 201" "$B"
ADMIN_TOKEN=$(echo "$B" | python3 -c "import sys,json;print(json.load(sys.stdin).get('token',''))" 2>/dev/null)

# 2.4 login with wrong password
B=$(req POST /api/auth/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"admin@courseforge.test","password":"WRONG","device_name":"sweep"}')
record "POST /api/auth/login (wrong pw, 422)" "$(get_code)" "422" "$B"

# 2.5 login as demo@ (existing fixture user)
B=$(req POST /api/auth/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"demo@courseforge.test","password":"demo123","device_name":"sweep"}')
record "POST /api/auth/login (demo)" "$(get_code)" "200 201" "$B"
DEMO_TOKEN=$(echo "$B" | python3 -c "import sys,json;print(json.load(sys.stdin).get('token',''))" 2>/dev/null)

# 2.6 password forgot
B=$(req POST /api/auth/password/forgot \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d "{\"email\":\"$EMAIL\"}")
record "POST /api/auth/password/forgot" "$(get_code)" "200 202 422" "$B"

# 2.7 refresh token (rotates — capture new token)
B=$(req POST /api/auth/refresh \
  -H "Authorization: Bearer $USER_TOKEN" -H "Accept: application/json" \
  -d '{"device_name":"sweep"}' -H "Content-Type: application/json")
record "POST /api/auth/refresh" "$(get_code)" "200 201" "$B"
NEW_TOKEN=$(echo "$B" | python3 -c "import sys,json;print(json.load(sys.stdin).get('token',''))" 2>/dev/null)
[ -n "$NEW_TOKEN" ] && USER_TOKEN="$NEW_TOKEN"

# 2.8 email resend
B=$(req POST /api/auth/email/resend \
  -H "Authorization: Bearer $USER_TOKEN" -H "Accept: application/json")
record "POST /api/auth/email/resend" "$(get_code)" "200 202 204 422" "$B"

#=================================================
# Phase 3 — me / profile
#=================================================
echo ""
echo "=== Phase 3: profile ==="

B=$(req GET /api/me -H "Authorization: Bearer $USER_TOKEN" -H "Accept: application/json")
record "GET /api/me" "$(get_code)" "200" "$B"

B=$(req GET /api/me -H "Accept: application/json")
record "GET /api/me (no auth, 401)" "$(get_code)" "401" "$B"

B=$(req PATCH /api/me \
  -H "Authorization: Bearer $USER_TOKEN" -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"name":"Sweep Renamed"}')
record "PATCH /api/me" "$(get_code)" "200" "$B"

#=================================================
# Phase 4 — plans, courses, usage
#=================================================
echo ""
echo "=== Phase 4: courses + usage ==="

# courses require active subscription — mint subbed user's token early for these tests
SUBBED_TOKEN=$(php artisan tinker --execute="echo App\Models\User::find(6)->createToken('sweep')->plainTextToken;" 2>/dev/null | tail -1)

B=$(req GET /api/courses -H "Authorization: Bearer $SUBBED_TOKEN" -H "Accept: application/json")
record "GET /api/courses (subbed user)" "$(get_code)" "200" "$B"

B=$(req POST /api/courses/1/summarize \
  -H "Authorization: Bearer $SUBBED_TOKEN" -H "Accept: application/json")
record "POST /api/courses/1/summarize (subbed user)" "$(get_code)" "200 201" "$B"

# 402 expected when caller has no active plan
B=$(req GET /api/courses -H "Authorization: Bearer $USER_TOKEN" -H "Accept: application/json")
record "GET /api/courses (no plan, 402)" "$(get_code)" "402" "$B"

B=$(req GET /api/usage -H "Authorization: Bearer $USER_TOKEN" -H "Accept: application/json")
record "GET /api/usage" "$(get_code)" "200" "$B"

#=================================================
# Phase 5 — payment methods + subscription (against existing subscribed user)
#=================================================
echo ""
echo "=== Phase 5: payment methods ==="

# Login as the user that already has a subscription (lumindev4@gmail.com).
# We don't know that user's password; use a Laravel artisan tinker to mint a token.
SUBBED_TOKEN=$(php artisan tinker --execute="echo App\Models\User::find(6)->createToken('sweep')->plainTextToken;" 2>/dev/null | tail -1)

B=$(req GET /api/payment-methods \
  -H "Authorization: Bearer $SUBBED_TOKEN" -H "Accept: application/json")
record "GET /api/payment-methods (subbed user)" "$(get_code)" "200" "$B"

B=$(req POST /api/payment-methods/setup-intent \
  -H "Authorization: Bearer $SUBBED_TOKEN" -H "Accept: application/json")
record "POST /api/payment-methods/setup-intent" "$(get_code)" "200 201" "$B"

B=$(req GET /api/subscription \
  -H "Authorization: Bearer $SUBBED_TOKEN" -H "Accept: application/json")
record "GET /api/subscription (active)" "$(get_code)" "200" "$B"

#=================================================
# Phase 6 — invoices
#=================================================
echo ""
echo "=== Phase 6: invoices ==="

B=$(req GET /api/invoices -H "Authorization: Bearer $SUBBED_TOKEN" -H "Accept: application/json")
record "GET /api/invoices" "$(get_code)" "200" "$B"

INV_ID=$(echo "$B" | python3 -c "import sys,json;d=json.load(sys.stdin);print(d.get('data',[{}])[0].get('id','') if d.get('data') else '')" 2>/dev/null)

if [ -n "$INV_ID" ]; then
  B=$(req GET /api/invoices/$INV_ID \
    -H "Authorization: Bearer $SUBBED_TOKEN" -H "Accept: application/json")
  record "GET /api/invoices/$INV_ID" "$(get_code)" "200" "$B"

  B=$(req GET /api/invoices/$INV_ID/download \
    -H "Authorization: Bearer $SUBBED_TOKEN" -H "Accept: application/json")
  record "GET /api/invoices/$INV_ID/download" "$(get_code)" "200 302 303" "$B"
else
  echo -e "${Y}SKIP${D} no invoice id available — show + download skipped"
  SKIP=$((SKIP+2))
fi

#=================================================
# Phase 7 — admin
#=================================================
echo ""
echo "=== Phase 7: admin ==="

B=$(req GET /api/admin/metrics -H "Authorization: Bearer $ADMIN_TOKEN" -H "Accept: application/json")
record "GET /api/admin/metrics (admin)" "$(get_code)" "200" "$B"

B=$(req GET /api/admin/metrics -H "Authorization: Bearer $USER_TOKEN" -H "Accept: application/json")
record "GET /api/admin/metrics (user, 403)" "$(get_code)" "403" "$B"

B=$(req GET /api/admin/users -H "Authorization: Bearer $ADMIN_TOKEN" -H "Accept: application/json")
record "GET /api/admin/users (admin)" "$(get_code)" "200" "$B"

B=$(req GET /api/admin/users/1 -H "Authorization: Bearer $ADMIN_TOKEN" -H "Accept: application/json")
record "GET /api/admin/users/1 (admin)" "$(get_code)" "200" "$B"

#=================================================
# Phase 8 — webhook signature
#=================================================
echo ""
echo "=== Phase 8: webhook signature gate ==="

B=$(req POST /api/stripe/webhook \
  -H "Content-Type: application/json" \
  -d '{"id":"evt_unsigned","type":"invoice.payment_succeeded"}')
record "POST /api/stripe/webhook (unsigned, 403)" "$(get_code)" "403" "$B"

#=================================================
# Phase 9 — auth logout
#=================================================
echo ""
echo "=== Phase 9: logout ==="

B=$(req POST /api/auth/logout -H "Authorization: Bearer $USER_TOKEN" -H "Accept: application/json")
record "POST /api/auth/logout" "$(get_code)" "200 204" "$B"

# token should be revoked now
B=$(req GET /api/me -H "Authorization: Bearer $USER_TOKEN" -H "Accept: application/json")
record "GET /api/me (post-logout, 401)" "$(get_code)" "401" "$B"

#=================================================
# Summary
#=================================================
echo ""
echo "================================================"
echo -e "PASS: ${G}$PASS${D}    FAIL: ${R}$FAIL${D}    SKIP: $SKIP"
echo "Results saved: $RESULTS_FILE"
echo "================================================"
exit $FAIL
