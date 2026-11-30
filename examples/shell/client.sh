#!/usr/bin/env bash
# EmailCheckPro API example: single, batch.
# Requires curl; bulk polling also needs jq.
#   export EMAILCHECKPRO_API_KEY=sk_your_api_key
#   MODE=single ./client.sh
# Environment: MODE, SERVICE_TYPE, IDENTIFIER, IDENTIFIERS, FILE, COUNTRY, TASK_ID, API_BASE_URL.
set -euo pipefail

BASE="${API_BASE_URL:-https://api.emailcheckpro.com}"
BASE="${BASE%/}"
KEY="${EMAILCHECKPRO_API_KEY:?Set EMAILCHECKPRO_API_KEY first.}"
MODE="${MODE:-single}"

case "$MODE" in
  single) DEFAULT_SERVICE="email_avatar" ;;
  batch) DEFAULT_SERVICE="email_avatar" ;;
  *) echo "MODE must be one of: single, batch" >&2; exit 1 ;;
esac
SERVICE="${SERVICE_TYPE:-$DEFAULT_SERVICE}"

case "$MODE" in
  single)
    curl --fail-with-body -sS --max-time 60 -X POST "$BASE/api/v1/check" \
      -H "X-API-Key: $KEY" -H "Content-Type: application/json" \
      -d "{\"service_type\":\"$SERVICE\",\"identifier\":\"${IDENTIFIER:-user0001@example.com}\"}"
    ;;
  batch)
    IDS="${IDENTIFIERS:-user0001@example.com,user0002@example.com,user0003@example.com}"
    JSON_IDS="\"${IDS//,/\",\"}\""
    curl --fail-with-body -sS --max-time 330 -X POST "$BASE/api/v1/batch-check" \
      -H "X-API-Key: $KEY" -H "Content-Type: application/json" \
      -d "{\"service_type\":\"$SERVICE\",\"identifiers\":[$JSON_IDS]}"
    ;;
  image)
    curl --fail-with-body -sS --max-time 60 -X POST "$BASE/api/v1/image/profile" \
      -H "X-API-Key: $KEY" -F "service_type=$SERVICE" -F "file=@${FILE:-portrait.jpg}"
    ;;
  bulk)
    TASK="${TASK_ID:-}"
    if [ -z "$TASK" ]; then
      COUNTRY="${COUNTRY-}"
      ARGS=(-F "service_type=$SERVICE")
      if [ -n "$COUNTRY" ]; then ARGS+=(-F "country=$COUNTRY"); fi  # country before file
      ARGS+=(-F "file=@${FILE:-../emails.txt}")
      TASK=$(curl --fail-with-body -sS --max-time 330 -X POST "$BASE/api/v1/bulk-tasks" -H "X-API-Key: $KEY" "${ARGS[@]}" | jq -r .data.id)
      echo "task id: $TASK" >&2
    fi
    while :; do
      RESULT=$(curl --fail-with-body -sS --max-time 60 "$BASE/api/v1/bulk-tasks/$TASK" -H "X-API-Key: $KEY")
      STATUS=$(printf '%s' "$RESULT" | jq -r .data.status)
      echo "status: $STATUS" >&2
      case "$STATUS" in processing) sleep 30 ;; *) break ;; esac  # poll no more often than every 30 seconds
    done
    printf '%s\n' "$RESULT" | jq .
    ;;
esac
