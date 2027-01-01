# Group 4 — Taxi Service Management System (`taxi-service-g4`)

Haramaya University · **SEng 4121 Web Services** · Academic Year 2026–2027  
Plain **PHP 8.2+ OOP (No Framework)** · **MySQL (PDO)** · **REST JSON + Optional XML (`?format=xml`)** · **PHP cURL & optional `ext-soap` Bridge** · **HTML5 / CSS3 / Vanilla JS**

## Project Structure
- `config/` — `env.php` (env overrides) & `database.php` (PDO DSN config)
- `database/` — `schema.sql` (`taxi_service_db`, 10 normalized InnoDB tables) & `seed.sql` (demo data + peer API keys)
- `src/core/` — `Database`, `Request`, `Response`, `Router`, `Auth`, `Validator`, `Logger`
- `src/models/` — `User`, `VehicleType`, `Driver`, `TaxiService`, `Booking`, `Analytics`
- `src/controllers/` — REST controllers for Auth, Services, Vehicles, Drivers, Bookings, Stats, and Consumer orchestration
- `src/consumers/` — `ExternalServiceClient` (cURL), `SoapBridge` (`ext-soap`), `ExternalRegistry`, and domain adapters (`Tour`, `Hotel`, `Restaurant`, `Taxi`)
- `public/api/` — Front controller (`/api/v1/*`) + `.htaccess`
- `public/provider/` — Provider Management Console (Admin / Manager / Driver)
- `public/docs/` — Interactive API Docs & Live Request Tester
- `public/tourist/` — **Mandatory Separate Tourist Testing Web Page**
- `tests/` — `core_self_test.php` (OOP unit checks) & `api_smoke_test.sh` (live cURL verification)

## Quick Start (Ubuntu / Linux)

### 1. Import MySQL Schema & Seed Data
```bash
sudo mysql < database/schema.sql
sudo mysql < database/seed.sql
```
If your MySQL `root` user uses `auth_socket`, create a dedicated app user once:
```bash
sudo mysql -e "CREATE USER IF NOT EXISTS 'g4taxi'@'127.0.0.1' IDENTIFIED BY 'G4Taxi@2026'; GRANT ALL PRIVILEGES ON taxi_service_db.* TO 'g4taxi'@'127.0.0.1'; FLUSH PRIVILEGES;"
```
Then create `config/env.local.php`:
```php
<?php
return [
    'DB_HOST' => '127.0.0.1',
    'DB_USER' => 'g4taxi',
    'DB_PASS' => 'G4Taxi@2026',
];
```

### 2. Run Locally (Zero Apache Config Needed)
```bash
php -S 127.0.0.1:8080 -t public public/router.php
```
*(Or copy/symlink `public/` under Apache/XAMPP `htdocs`.)*

### 3. Open the Portals
- Landing Hub: `http://127.0.0.1:8080/`
- Provider Portal: `http://127.0.0.1:8080/provider/`
- Interactive API Docs & Tester: `http://127.0.0.1:8080/docs/`
- **Separate Tourist Testing Page:** `http://127.0.0.1:8080/tourist/`
- API Health Check: `http://127.0.0.1:8080/api/v1/health`

## Demo Credentials
| Role | Email | Password |
| :--- | :--- | :--- |
| Admin | `admin@g4taxi.et` | `Admin@123` |
| Manager | `manager@g4taxi.et` | `Manager@123` |
| Driver 1 | `driver1@g4taxi.et` | `Driver@123` |
| Driver 2 | `driver2@g4taxi.et` | `Driver@123` |
| Tourist | `tourist@g4taxi.et` | `Tourist@123` |

## Peer Group Integration (Header: `X-API-Key`)
| Consumer Group | API Key |
| :--- | :--- |
| G1 (Tour) | `g4_key_for_g1_tour` |
| G2 (Hotel) | `g4_key_for_g2_hotel` |
| G3 (Restaurant) | `g4_key_for_g3_rest` |
| G5 (Tour) | `g4_key_for_g5_tour` |
| G6 (Hotel) | `g4_key_for_g6_hotel` |
| G7 (Restaurant) | `g4_key_for_g7_rest` |
| G8 (Taxi Peer) | `g4_key_for_g8_taxi` |
| G9 (Tour) | `g4_key_for_g9_tour` |

## Verification
```bash
php tests/core_self_test.php
./tests/api_smoke_test.sh http://127.0.0.1:8080
```

## Testing Consumer Flows Locally (Mock Peer Services)
Before real peer groups (G1–G9) share their URLs, run the included local mock simulator to test **Tour (G1:8081)**, **Hotel (G2:8082)**, **Restaurant (G3:8083)**, and **Taxi Peer (G8:8088)**:
```bash
./tests/mock_peers/start_mocks.sh
```
*(Press `Ctrl+C` to stop all 4 mocks. When real groups go live, just replace their URLs in **Provider Portal → Peer Services** — no code changes needed.)*
