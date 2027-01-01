# Group 4 — Peer Group Integration Guide (REST & SOAP)

Welcome **Groups 1, 2, 3, 5, 6, 7, 8, and 9**!  
Group 4 exposes **Taxi Service Management** over **both**:
1. **RESTful API (JSON default, XML via `?format=xml` or `Accept: application/xml`)**  
   - Base URL: `http://<GROUP4_HOST>:8080/api/v1`  
   - Supports incoming **JSON**, **XML (`Content-Type: text/xml` / `application/xml`)**, and **form-encoded** bodies, plus `HEAD` on `GET` routes and full CORS.
2. **SOAP 1.1 / WSDL Server** *(requires `ext-soap`, enabled in XAMPP)*  
   - WSDL URL: `http://<GROUP4_HOST>:8080/soap/server.php?wsdl`  
   - Operations: `listServices`, `checkAvailability`, `estimateFare`, `createBooking` (with `SoapFault` error handling).

---

## 1. Quick LAN Setup (Class Integration)
On Group 4's host laptop (same Wi-Fi / LAN):
```bash
/opt/lampp/bin/php -S 0.0.0.0:8080 -t public public/router.php
```
Share `http://<YOUR_LAN_IP>:8080` with peer groups.

## 2. Authentication Headers for Booking
| Method | Header | Example |
| :--- | :--- | :--- |
| Peer Group API Key | `X-API-Key` | `g4_key_for_g1_tour` |
| Group Attribution (analytics) | `X-Consumer-Group` | `G1` |
| User Bearer Token | `Authorization` | `Bearer <token from /auth/login>` |

## 3. REST Endpoints Summary
- `GET /health` — Live DB status, version, SOAP readiness
- `GET /meta` — Self-describing API catalog
- `GET /services?city=Harar&vehicle_type=Sedan&min_seats=2` — Search taxi offerings
- `GET /availability?city=Harar&pickup_time=2027-01-15%2009:00:00&passengers=2` — Free drivers/vehicles
- `POST /fare-estimate` — `{ "service_id": 1, "distance_km": 18.5 }` (also accepts XML body!)
- `POST /bookings` — Transactional booking creation (prevents overlapping 90-min double-booking with `409 Conflict`)
- `GET /bookings` / `GET /bookings/{code}` / `DELETE /bookings/{code}` — Scoped history & cancellation

## 4. XML Request Example (`chap 2-REST` style)
```bash
curl -X POST "http://127.0.0.1:8080/api/v1/fare-estimate?format=xml" \
  -H "Content-Type: application/xml" \
  -d "<request><service_id>1</service_id><distance_km>18.5</distance_km></request>"
```

## 5. SOAP Client Example (`chap 3 & 4` style)
```php
<?php
$soap = new SoapClient("http://127.0.0.1:8080/soap/server.php?wsdl", ["cache_wsdl" => WSDL_CACHE_NONE]);
echo $soap->listServices("Harar") . PHP_EOL;
echo $soap->estimateFare(1, 18.5) . PHP_EOL;
```
