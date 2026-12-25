#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${1:-http://127.0.0.1:8080}"
echo "=== Group 4 Taxi Service API Smoke Test ==="
echo "Target: ${BASE_URL}"

echo -e "\n1. GET /api/v1/health (JSON)"
curl -sS -w "\nHTTP_CODE:%{http_code}\n" "${BASE_URL}/api/v1/health"

echo -e "\n2. GET /api/v1/meta?format=xml (Lab 2 XML compatibility)"
curl -sS -w "\nHTTP_CODE:%{http_code}\n" "${BASE_URL}/api/v1/meta?format=xml"

echo -e "\n3. GET /api/v1/services?city=Harar"
curl -sS -w "\nHTTP_CODE:%{http_code}\n" -H "X-Consumer-Group: G1" "${BASE_URL}/api/v1/services?city=Harar"

echo -e "\n4. POST /api/v1/fare-estimate"
curl -sS -w "\nHTTP_CODE:%{http_code}\n" -X POST \
  -H "Content-Type: application/json" \
  -d '{"service_id":1,"distance_km":18.5}' \
  "${BASE_URL}/api/v1/fare-estimate"

echo -e "\n5. POST /api/v1/bookings (Peer Group G1 API Key)"
curl -sS -w "\nHTTP_CODE:%{http_code}\n" -X POST \
  -H "Content-Type: application/json" \
  -H "X-API-Key: g4_key_for_g1_tour" \
  -H "X-Consumer-Group: G1" \
  -d '{"service_id":1,"passenger_name":"Smoke Test","passenger_phone":"+251911000999","pickup_location":"Haramaya","dropoff_location":"Harar","pickup_datetime":"2026-12-31 11:00:00","passenger_count":2,"estimated_distance_km":18.5,"external_ref":"G1-SMOKE-1"}' \
  "${BASE_URL}/api/v1/bookings"

echo -e "\nDone."
