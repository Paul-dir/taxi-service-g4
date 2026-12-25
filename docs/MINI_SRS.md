# Mini Software Requirements Specification (Mini-SRS)

## Taxi Service Management System — Web Services Integration Platform

| Field | Details |
| :--- | :--- |
| **Institution** | Haramaya University, College of Computing and Informatics, Department of Software Engineering |
| **Course** | Web Services (`SEng 4121`) — Academic Year 2026–2027 |
| **Project Title** | Tourism Management System — **Taxi Service Management** (Provider & Consumer) |
| **Assigned Group** | **Group 4** *(Competing Provider: Group 8)* |
| **Document Version** | `1.0` (Draft for Team Alignment & Integration Kickoff) |
| **Date** | December 21, 2026 |
| **Source Specification** | [`COURSE PROJECT-OCT 2026.pdf`](COURSE%20PROJECT-OCT%202026.pdf) |
| **Architecture Stack** | Plain PHP 8.2+ (OOP, **No Framework**) · MySQL (PDO) · RESTful API (JSON / optional XML) · PHP cURL · HTML5 / CSS3 / Vanilla JS |

### Group 4 Project Team

| No. | Member Full Name | Student ID | Primary Responsibility (Suggested) |
| :---: | :--- | :---: | :--- |
| 1 | Pawulos Diriba | `0864/15` | Lead Architecture, Core OOP Framework-less Router, REST API & Deployment |
| 2 | Sinishaw Bezabih | `0947/15` | MySQL Schema Design, PDO Data Access Layer, Booking & Transaction Integrity |
| 3 | Yoseph Tadesse | `1089/15` | External Service Consumer Adapters (cURL / JSON / XML / SOAP Bridge) & Integration |
| 4 | Marta Tesema | `0702/15` | Provider Management Portal UI (Admin / Manager / Driver Dashboard) & Visitor Analytics |
| 5 | Eden Sahlie | `0347/15` | Separate Tourist Testing Portal UI, Auth/RBAC Flows, API Docs & QA Verification |

> *Note: Responsibilities may be adjusted during the team kickoff meeting; every member should understand both the Provider and Consumer endpoints for the final defense.*

---

## 1. Introduction

### 1.1 Purpose
This Mini Software Requirements Specification (Mini-SRS) defines the functional, non-functional, interface, data, architectural, and integration requirements for **Group 4's Taxi Service Management System** within the class-wide **Tourism Management System** ecosystem. It serves as:
1. A binding implementation blueprint for Group 4 during the project timeline.
2. An integration contract reference that peer groups (**Groups 1, 2, 3, 5, 6, 7, 8, and 9**) can use to consume Group 4's Taxi web services.
3. A guide for building Group 4's **service consumer adapters** and the **mandatory separate Tourist Testing Web Page**.

### 1.2 Scope
Group 4's system fulfills **two distinct web-service roles** plus **one standalone testing portal**:

1. **Service Provider Role (Taxi Service Management):**
   Exposes standardized, database-backed web services over HTTP for user/operator authentication, taxi service offerings CRUD, vehicle type management, driver management, taxi availability lookup, taxi booking & status tracking, booking history, and visitor statistics.
2. **Service Consumer Role (Multi-System Integration):**
   Actively invokes external web services provided by other student groups whenever needed:
   - **Tour Management:** Groups `1`, `5`, and `9`
   - **Hotel Management:** Groups `2` and `6`
   - **Restaurant Management:** Groups `3` and `7`
   - **Taxi Service Management:** Group `4` (self) and Group `8` (peer/failover comparison)
3. **Standalone Tourist Testing Web Page:**
   A separate client-facing web page demonstrating end-to-end tourism workflows by consuming all four domain services (login/signup/logout, browse places, search services, book travel tickets, reserve hotel rooms, book restaurant seats, and order taxis).

### 1.3 Definitions, Acronyms, and Abbreviations

| Term | Meaning |
| :--- | :--- |
| **API** | Application Programming Interface |
| **CORS** | Cross-Origin Resource Sharing (HTTP headers permitting browser calls across group hosts) |
| **CRUD** | Create, Read, Update, Delete |
| **cURL** | Client URL library used for server-to-server HTTP requests (introduced in Lab 2) |
| **JSON / XML** | Data interchange formats (JSON primary for REST; XML supported optionally per Lab 2) |
| **PDO** | PHP Data Objects — parameterized database access layer preventing SQL injection |
| **RBAC** | Role-Based Access Control (`Admin`, `Manager`, `Driver`, `Customer`) |
| **REST** | Representational State Transfer web service architecture over HTTP |
| **SOAP / WSDL** | Simple Object Access Protocol / Web Services Description Language (covered in Lab 3) |
| **SRS** | Software Requirements Specification |
| **Service Consumer** | A group system calling another group's web service endpoint |
| **Service Provider** | A group system exposing web service endpoints for other groups to consume |

### 1.4 References
1. **Course Project Specification:** *COURSE PROJECT-OCT 2026.pdf* (Haramaya University, Web Services SEng 4121).
2. **Lab Practice 1 Report (Group 4):** Tomcat 9, JDK 21, Ant build/deploy, servlet descriptors (`web.xml`), HTTP/cURL probing.
3. **Lab Practice 2 Report (Group 4):** PHP RESTful Web Service with MySQL (`parts_service.php` + `parts_client.php` via cURL returning XML) and Java RESTful Service (`POST`/`PUT`/`DELETE`).
4. **Lab Practice 3 Report (Group 4):** PHP SOAP (`ext-soap`, WSDL & Non-WSDL RPC modes) and Java JAX-WS (Metro RI, `rand.war`, `?WSDL` & `?xsd=1`).

### 1.5 Clarifications on Source Specification Typos
During analysis of `COURSE PROJECT-OCT 2026.pdf`, two minor copy-paste artifacts were identified and resolved here so implementation remains accurate:
- **Page 7 (Group 4 & 8 User Authentication):** The PDF states *"The system shall allow tour guides to register with email, password, and professional details..."* — inherited from Group 1's template. In Group 4's Taxi Service Management system, this requirement is implemented for **Taxi Drivers / Fleet Managers / Service Operators** (email, password, phone, license number, and professional/company details), while retaining full RBAC (`Admin`, `Manager`, `Driver`, `Customer`).
- **Pages 3, 4, 6, 8 (Consumer Lists):** Those pages list *"Hotel management (group 2 and 4 are its providers)"*. Page 1 (*2.1 Product Perspective*) and the section headings establish the authoritative mapping: **Hotel Management = Groups 2 & 6**, **Taxi Service Management = Groups 4 & 8**. Group 4 treats Groups `2` and `6` as Hotel providers and Groups `4` and `8` as Taxi providers.

---

## 2. Overall Description

### 2.1 Product Perspective & Inter-Group Ecosystem
The class-wide Tourism Management System is a distributed, multi-group platform where each group owns one domain and exposes web services independently. **Group 4 competes directly with Group 8** as a Taxi Service Provider: consumer groups may integrate with **either** Group 4 or Group 8 based on service quality, documentation clarity, reliability, and ease of integration. No code or database may be shared or copied with Group 8.

```mermaid
flowchart TB
    subgraph Tour["Tour Management Providers"]
        G1["Group 1"]
        G5["Group 5"]
        G9["Group 9"]
    end

    subgraph Hotel["Hotel Management Providers"]
        G2["Group 2"]
        G6["Group 6"]
    end

    subgraph Rest["Restaurant Management Providers"]
        G3["Group 3"]
        G7["Group 7"]
    end

    subgraph Taxi["Taxi Service Providers (Competing)"]
        G4["Group 4: Taxi Service Management\n(Plain PHP OOP + MySQL + REST)"]
        G8["Group 8: Competitor Taxi Provider"]
    end

    TPORTAL["Group 4 Separate\nTourist Testing Web Page"]
    DB[("MySQL: taxi_service_db")]

    G4 <--> DB
    TPORTAL -->|"REST / HTTP"| G4
    G4 -->|"Consumes Tour APIs"| G1
    G4 -->|"Consumes Tour APIs"| G5
    G4 -->|"Consumes Tour APIs"| G9
    G4 -->|"Consumes Hotel APIs"| G2
    G4 -->|"Consumes Hotel APIs"| G6
    G4 -->|"Consumes Restaurant APIs"| G3
    G4 -->|"Consumes Restaurant APIs"| G7
    G4 -.->|"Optional Failover / Benchmark"| G8

    G1 -->|"Consumes Taxi API (Choice: G4 or G8)"| G4
    G2 -->|"Consumes Taxi API"| G4
    G3 -->|"Consumes Taxi API"| G4
    G5 -->|"Consumes Taxi API"| G4
    G6 -->|"Consumes Taxi API"| G4
    G7 -->|"Consumes Taxi API"| G4
    G9 -->|"Consumes Taxi API"| G4
```

### 2.2 Building on Previous Lab Practices (Lessons Learned)
Rather than starting from scratch, Group 4's architecture directly leverages verified skills and addresses limitations discovered across Labs 1–3:

| Previous Lab | What We Built & Verified | How It Applies to the Final Project |
| :--- | :--- | :--- |
| **Lab Practice 1** | Servlet container lifecycle, `web.xml` routing, Ant deployment, HTTP status probing via `cURL` (`200`, `401`, `404`), environment verification. | Structured URL routing, proper HTTP status code semantics (`200/201/400/401/403/404/409/500/502`), and `cURL`-based verification tests for every endpoint. |
| **Lab Practice 2** | **Exp 1:** PHP RESTful service (`parts_service.php`) querying MySQL via SQL `JOIN` + `parts_client.php` consuming via PHP cURL (XML output).<br>**Exp 2:** Java RESTful service (`POST`, `PUT`, `DELETE`) — *noted limitation: in-memory data lost on restart and no authentication.* | Direct foundation for our **Plain PHP + MySQL RESTful Provider & cURL Consumer**. Eliminates Lab 2 Exp 2's gaps by adding **persistent MySQL storage (PDO)**, **authentication/RBAC**, and **full CRUD (`GET`, `POST`, `PUT/PATCH`, `DELETE`)** with JSON primary + optional `?format=xml`. |
| **Lab Practice 3** | PHP `ext-soap` (WSDL & Non-WSDL RPC) and Java JAX-WS (Metro RI, WSDL & XSD schema introspection). | Equips our **Consumer Layer** with a lightweight `SoapBridge` adapter using PHP `ext-soap` in case any peer group (Groups 1–9) exposes SOAP/WSDL instead of REST. Also informs our clean self-describing API documentation endpoint. |

> **Stack Decision — Why Plain PHP 8.2 REST (Primary) over Java JAX-WS / SOAP:**
> - **Already proven in XAMPP/Apache:** PHP 8.2.4, Apache 2.4.58, `ext-curl`, `ext-soap`, and MySQL/phpMyAdmin are already in our lab toolchain.
> - **Fastest interoperability for peer groups:** REST over HTTP with JSON works seamlessly with PHP, Java (`HttpURLConnection` / `SimpleHttpClient`), and browser JavaScript (`fetch`).
> - **No framework compliance:** Clean, handwritten PHP OOP classes fulfill the strict ban on frameworks (no Laravel, Symfony, Slim, etc.).
> - **SOAP readiness:** PHP's built-in `SoapClient` (`ext-soap`) enables consuming any peer group that chooses SOAP.

### 2.3 Product Functions Summary
1. **Authentication & User Management:** Signup, Login, Logout, session/token issuance, profile update, role-based access control (`Admin`, `Manager`, `Driver`, `Customer`).
2. **Taxi Service Offerings Management (CRUD):** Create, view, search/filter, update, and delete taxi service packages/listings (routes, pickup zones, base fare, per-km rate, capacity, availability status).
3. **Vehicle Type Management:** Manage vehicle categories (e.g., Sedan, SUV, Minivan, Airport Shuttle, Electric Compact) with seating capacity and fare multiplier.
4. **Driver Management:** Manage driver profiles, license numbers, contact info, assigned vehicle, approval/availability status (`AVAILABLE`, `ON_TRIP`, `OFFLINE`, `SUSPENDED`).
5. **Taxi Booking System:** Check availability, calculate fare estimates, create bookings (local UI or external group API), prevent double-booking, cancel/complete bookings, assign drivers, and view booking history.
6. **Analytics & Visitor Statistics:** Track service views, API consumer hits (grouped by calling group ID), booking counts, revenue totals, and popular routes/vehicle types.
7. **External Service Consumption:** Discover, browse, and invoke Tour, Hotel, Restaurant, and Taxi peer services through a unified adapter layer with configurable endpoint URLs and graceful error handling.
8. **Tourist Testing Web Page:** Independent page proving end-to-end multi-group integration for a tourist user.

### 2.4 User Classes & RBAC Matrix

| Capability | Admin | Manager | Driver / Operator | Customer / Tourist | External Group API Client |
| :--- | :---: | :---: | :---: | :---: | :---: |
| Register / Login / Logout / Edit Own Profile | ✓ | ✓ | ✓ | ✓ | API Key / Token |
| Manage Users & Roles | ✓ | — | — | — | — |
| Manage Vehicle Types | ✓ | ✓ | View | View | View (`GET`) |
| Manage Drivers (Create / Approve / Assign) | ✓ | ✓ | Own Status | View Assigned | View Available (`GET`) |
| CRUD Taxi Service Offerings | ✓ | ✓ | Own Offerings | View / Search | View / Search (`GET`) |
| Create Taxi Booking | ✓ | ✓ | — | ✓ | ✓ (`POST`) |
| View Booking History | All | Fleet | Assigned | Own | Own Client Ref |
| Cancel / Update Booking Status | ✓ | ✓ | Assigned Trip | Own Pending | Own Pending |
| View Visitor & API Usage Statistics | ✓ | ✓ | Own Listings | — | — |
| Configure External Peer Group URLs | ✓ | ✓ | — | — | — |
| Use Tourist Testing Portal | ✓ | ✓ | ✓ | ✓ | — |

### 2.5 Operating Environment & Mandatory Constraints
1. **No Frameworks Allowed:** Must use **plain PHP 8.2+** with custom classes, objects, and methods (no Laravel, CodeIgniter, Symfony, Slim, Bootstrap-dependent JS frameworks, etc.).
2. **Client-Side:** HTML5, CSS3, and Vanilla JavaScript (`fetch` API for dynamic updates).
3. **Server-Side:** Plain PHP served via Apache 2.4+ (XAMPP / LAMP) with `mod_rewrite` enabled (or query-string fallback router so deployment works even without `.htaccess` tweaks).
4. **Database:** MySQL 8.x / MariaDB 10.4+ accessed strictly via **PDO** with prepared statements.
5. **Web Service Extensions:** `ext-curl` (for REST consumer), `ext-json`, `ext-simplexml` / `ext-dom` (for optional XML response mode), and `ext-soap` (optional bridge for SOAP-based peer groups).
6. **Network:** Accessible over HTTP on LAN/localhost during class integration testing (with configurable base URLs per group—never hardcoded `localhost` in business logic).

### 2.6 Assumptions & Dependencies
- **Peer Group Availability:** Other groups may finish at different times or be offline during testing. Group 4 will maintain a **Service Registry** with configurable base URLs, short timeouts (`5s`), and **clear mock/offline error states** (never crashing our UI when a peer group is down).
- **Schema Differences Across Groups:** Peer groups may return slightly different field names (e.g., `price` vs. `cost`, `hotel_name` vs. `name`) or formats (JSON, XML, or SOAP). Our **Adapter Layer** isolates those mappings per group.
- **Independent Operation:** Group 4 operates completely independently of Group 8 (separate repo, separate database, separate host/port).

---

## 3. Specific Requirements

### 3.1 Functional Requirements

#### A. Authentication & User Management (`FR-AUTH`)
- **FR-AUTH-01:** The system shall allow **Drivers/Operators** to register with full name, email, password, phone number, driver license number, and professional/service details (adapted from PDF p. 7).
- **FR-AUTH-02:** The system shall allow **Customers/Tourists** to register with name, email, phone, and password.
- **FR-AUTH-03:** The system shall hash all passwords using `password_hash()` (bcrypt/Argon2id) and verify using `password_verify()`.
- **FR-AUTH-04:** The system shall support **Login** (returning PHP session for browser UI and signed bearer token for API clients) and **Logout** (destroying session / revoking token).
- **FR-AUTH-05:** The system shall enforce Role-Based Access Control (`Admin`, `Manager`, `Driver`, `Customer`) on every protected web page and API endpoint.
- **FR-AUTH-06:** Authenticated users shall be able to view and update their own profile information (excluding role escalation).

#### B. Taxi Service Offerings Management (`FR-TAXI`)
- **FR-TAXI-01:** Authorized users (`Admin`, `Manager`, `Driver`) shall create taxi service offerings containing title, description, city/zone, route/pickup-dropoff scope, vehicle type ID, assigned driver ID, base fare, rate per km, passenger capacity, and active status.
- **FR-TAXI-02:** All users and external consumer groups shall view and search taxi offerings filtered by `city`, `vehicle_type`, `min_passengers`, `max_price`, `availability`, and `keyword`.
- **FR-TAXI-03:** Authorized users shall update existing service offerings (with ownership check for Drivers).
- **FR-TAXI-04:** Authorized users shall delete or soft-deactivate service offerings; deletion of an offering with active future bookings shall be rejected with HTTP `409 Conflict` (or soft-archived).
- **FR-TAXI-05:** The system shall increment visitor/view counters when offerings are fetched via UI or external API.

#### C. Vehicle Type Management (`FR-VEH`)
- **FR-VEH-01:** Admins/Managers shall create, view, update, and delete vehicle types (e.g., `Sedan`, `SUV`, `Minivan`, `Shuttle`), specifying seat capacity, luggage capacity, base multiplier, and description.
- **FR-VEH-02:** External consumers shall retrieve the list of vehicle types and available capacity rules.

#### D. Driver Management (`FR-DRV`)
- **FR-DRV-01:** Admins/Managers shall register, approve, edit, and suspend drivers, storing license number (unique), vehicle plate number, vehicle type, phone, and rating.
- **FR-DRV-02:** Drivers shall toggle their operational availability (`AVAILABLE`, `ON_TRIP`, `OFFLINE`).
- **FR-DRV-03:** The system shall expose available drivers filtered by city and vehicle type (masking sensitive private details like password hashes and raw license scans from public endpoints).

#### E. Taxi Booking System (`FR-BOOK`)
- **FR-BOOK-01:** The system shall provide a **Fare Estimate** endpoint/calculator based on service offering base fare, estimated distance (km), and vehicle type multiplier.
- **FR-BOOK-02:** Customers and **External Consumer Groups** shall create a taxi booking specifying service offering (or vehicle type), pickup location, dropoff location, pickup datetime, passenger count, contact info, and optional `external_ref` (e.g., tour ID, hotel booking ID, or consuming group name).
- **FR-BOOK-03:** The system shall wrap booking creation in a **MySQL transaction** to validate driver/service availability, prevent double-booking overlapping time slots, and generate a unique human-readable `booking_code` (e.g., `TX-G4-20261221-0001`).
- **FR-BOOK-04:** The system shall manage booking lifecycle states: `PENDING` → `CONFIRMED` → `ON_TRIP` → `COMPLETED` (or `CANCELLED`).
- **FR-BOOK-05:** Users and consuming groups shall retrieve booking details by `booking_code` and view booking history filtered by status or date range.
- **FR-BOOK-06:** Authorized users and originating consumer clients shall cancel `PENDING` or `CONFIRMED` bookings prior to pickup, automatically restoring driver availability.

#### F. Analytics & Visitor Statistics (`FR-STAT`)
- **FR-STAT-01:** The system shall log API requests (calling group ID / client key, endpoint, HTTP method, status code, response time, timestamp) into `visitor_logs`.
- **FR-STAT-02:** Admins and Managers shall view a statistics dashboard showing total visitors, API calls per peer group, total bookings by status, estimated revenue, and top requested routes/vehicle types.

#### G. External Service Consumer Module (`FR-CON`)
- **FR-CON-01:** The system shall store peer group endpoints in a configurable `external_services_registry` table (domain, group number, base URL, protocol `REST_JSON`/`REST_XML`/`SOAP`, health status, timeout).
- **FR-CON-02:** Admins/Managers shall add, edit, enable/disable, and run a **Live Health Check** against any registered peer group endpoint.
- **FR-CON-03:** Using domain adapters built on PHP `cURL` (and optional `SoapClient`), Group 4 shall consume:
  - **Tour Management (G1 / G5 / G9):** Browse places/trips/plans & submit tour ticket bookings.
  - **Hotel Management (G2 / G6):** Search hotels/rooms/availability & submit room reservations.
  - **Restaurant Management (G3 / G7):** Browse restaurants/menus & submit table/seat reservations.
  - **Taxi Management (G4 / G8):** Compare own offerings with Group 8 (optional failover/benchmarking).
- **FR-CON-04:** Every outbound booking request made to a peer group shall be recorded in `external_booking_logs` with `target_group`, `remote_booking_ref`, `request_summary`, `http_status`, and `status`.
- **FR-CON-05:** If a peer group is unreachable or times out (`> 5s`), the system shall fail gracefully, return HTTP `502 Bad Gateway` / `504 Gateway Timeout` with a clear message, and offer switching to an alternate provider for that domain (e.g., G1 → G5 → G9).

#### H. Separate Tourist Testing Web Page (`FR-TEST`)
Per `COURSE PROJECT-OCT 2026.pdf` (pp. 8–9), Group 4 shall deploy a **separate web page** (`/tourist/index.php`) allowing a tourist to execute every ecosystem flow:
- **FR-TEST-01:** Signup, Login, and Logout.
- **FR-TEST-02:** Browse places, trips, countries, cities, and travel plans (consuming Tour Management G1/G5/G9).
- **FR-TEST-03:** Search across all four service categories (Tour, Hotel, Restaurant, Taxi) with a **Provider Selector** dropdown (e.g., switch between G1/G5/G9, G2/G6, G3/G7, G4/G8 live!).
- **FR-TEST-04:** Book travel tickets from Tour agencies.
- **FR-TEST-05:** Reserve hotel rooms.
- **FR-TEST-06:** Book restaurant seats.
- **FR-TEST-07:** Order taxis (via Group 4 or Group 8) and view a consolidated **"My Trip Summary"** containing local and remote confirmation codes.

---

### 3.2 External Interface Requirements

#### 3.2.1 Provided Web Service API Contract (RESTful Endpoints)
Base URL: `http://<group4-host>/taxi-service/api/v1`  
Default format: **`application/json; charset=UTF-8`**  
Optional Lab-2 compatibility format: append `?format=xml` (returns `application/xml; charset=UTF-8`).  
CORS Headers enabled for integration: `Access-Control-Allow-Origin: *`, `Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key, X-Consumer-Group`, `Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS`.

**Standard JSON Envelope:**
```json
{
  "success": true,
  "provider": "Group 4 - Taxi Service Management",
  "timestamp": "2026-12-21T09:30:00+03:00",
  "message": "Taxi services retrieved successfully",
  "data": [],
  "meta": { "page": 1, "per_page": 20, "total": 42 }
}
```

**Complete Endpoint Table:**

| Domain | Method | Endpoint | Access / Auth | Purpose | Status Codes |
| :--- | :---: | :--- | :--- | :--- | :--- |
| **Discovery** | `GET` | `/health` | Public | Live uptime, DB status, API version & latency | `200`, `503` |
| **Discovery** | `GET` | `/meta` | Public | Self-describing JSON list of endpoints, schemas & Group 4 contact | `200` |
| **Auth** | `POST` | `/auth/register` | Public | Register customer or driver/operator | `201`, `400`, `409` |
| **Auth** | `POST` | `/auth/login` | Public | Authenticate & receive bearer token + user profile | `200`, `401` |
| **Auth** | `POST` | `/auth/logout` | Auth | Invalidate session/token | `200`, `401` |
| **Auth** | `GET` / `PUT` | `/auth/profile` | Auth | Get or update current user profile | `200`, `400`, `401` |
| **Services** | `GET` | `/services` | Public / Key | List/search taxi offerings (`city`, `vehicle_type`, `min_seats`, `max_price`, `q`) | `200` |
| **Services** | `GET` | `/services/{id}` | Public / Key | Retrieve single offering with driver & vehicle details | `200`, `404` |
| **Services** | `POST` | `/services` | Admin/Mgr/Drv | Create new taxi service offering | `201`, `400`, `401`, `403` |
| **Services** | `PUT` | `/services/{id}` | Admin/Mgr/Owner | Update offering details | `200`, `400`, `403`, `404` |
| **Services** | `DELETE` | `/services/{id}` | Admin/Mgr/Owner | Soft-delete/archive offering | `200`, `403`, `404`, `409` |
| **Vehicles** | `GET` | `/vehicle-types` | Public / Key | List all vehicle types & capacities | `200` |
| **Vehicles** | `POST` / `PUT` / `DELETE` | `/vehicle-types[/{id}]` | Admin/Mgr | Manage vehicle categories | `200`, `201`, `403`, `404` |
| **Drivers** | `GET` | `/drivers` | Public / Key | List drivers (supports `?status=AVAILABLE&city=...`) | `200` |
| **Drivers** | `POST` / `PUT` | `/drivers[/{id}]` | Admin/Mgr | Register or update driver profile | `200`, `201`, `403`, `404` |
| **Drivers** | `PATCH` | `/drivers/{id}/status` | Admin/Mgr/Self | Update driver availability (`AVAILABLE`/`ON_TRIP`/`OFFLINE`) | `200`, `400`, `403` |
| **Availability** | `GET` | `/availability` | Public / Key | Check available taxis (`city`, `pickup_time`, `passengers`, `vehicle_type`) | `200`, `400` |
| **Fare** | `POST` | `/fare-estimate` | Public / Key | Estimate trip fare (`service_id`, `distance_km`, `passengers`) | `200`, `400`, `404` |
| **Bookings** | `GET` | `/bookings` | Auth / Key | View booking history (scoped by role or `X-Consumer-Group`) | `200`, `401` |
| **Bookings** | `GET` | `/bookings/{code}` | Auth / Key | Track single booking by `booking_code` | `200`, `403`, `404` |
| **Bookings** | `POST` | `/bookings` | Auth / Key | Create new taxi booking (transactional, returns `booking_code`) | `201`, `400`, `409` |
| **Bookings** | `PATCH` | `/bookings/{code}/status` | Admin/Mgr/Drv | Transition booking status (`CONFIRMED`, `ON_TRIP`, `COMPLETED`) | `200`, `400`, `403`, `404` |
| **Bookings** | `DELETE` | `/bookings/{code}` | Auth / Owner | Cancel a `PENDING` or `CONFIRMED` booking | `200`, `403`, `404`, `409` |
| **Stats** | `GET` | `/stats/summary` | Admin/Mgr | Visitor counts, API hits per group, bookings & revenue summary | `200`, `401`, `403` |

> **Integration Note for Peer Groups (Low Friction):**
> Read-only catalog endpoints (`/health`, `/meta`, `/services`, `/vehicle-types`, `/drivers`, `/availability`) are intentionally **open** for peer testing (while optionally tagging `X-Consumer-Group: G2` for analytics). Booking creation (`POST /bookings`) accepts either a user Bearer token **or** a registered Group API key (`X-API-Key`).

#### 3.2.2 Consumed External Services Matrix

| Domain | Assigned Peer Groups | Operations Consumed by Group 4 | Local Adapter Class |
| :--- | :--- | :--- | :--- |
| **Tour Management** | Group 1, Group 5, Group 9 | List/browse places, search tour plans/trips, book travel tickets | `TourServiceAdapter` |
| **Hotel Management** | Group 2, Group 6 | Search hotels/rooms, check room availability, reserve hotel room | `HotelServiceAdapter` |
| **Restaurant Management** | Group 3, Group 7 | Browse restaurants/menus, check tables, book restaurant seats | `RestaurantServiceAdapter` |
| **Taxi Management** | Group 4 (self), Group 8 (peer) | List taxis, compare fares, order taxi (self or failover to G8) | `TaxiServiceAdapter` |

#### 3.2.3 Interoperability & Protocol Adapter Strategy
- All outbound HTTP calls route through `ExternalServiceClient` (wrapping PHP `cURL` with `CURLOPT_CONNECTTIMEOUT = 3`, `CURLOPT_TIMEOUT = 5`, header injection, JSON/XML auto-parsing, and error logging).
- If a peer group implements **SOAP/WSDL** (as practiced in Lab 3), `SoapBridge` wraps PHP's native `SoapClient` behind the same adapter interface so the rest of our app remains protocol-agnostic.

#### 3.2.4 User Interfaces
1. **Provider Portal (`/provider/`):** Clean responsive HTML5/CSS3/JS dashboard for Admins, Managers, and Drivers — offering login/signup, CRUD tables for Taxi Services, Vehicle Types, Drivers, Bookings management, Visitor Statistics charts (vanilla SVG/Canvas), and External Peer Service Registry status.
2. **Interactive API Documentation Page (`/docs/`):** Human-readable catalog of every endpoint, sample `cURL` commands, live **"Try It"** request tester, and status codes — directly helping peer groups adopt Group 4 over Group 8.
3. **Separate Tourist Testing Web Page (`/tourist/`):** Distinct tourist-facing experience fulfilling every mandatory PDF testing item (Auth, Browse Places, Search Services across all 4 domains, Book Travel Tickets, Reserve Hotel Rooms, Book Restaurant Seats, Order Taxis, and My Trip Summary).

---

### 3.3 Data Requirements (`taxi_service_db` — MySQL)

```mermaid
erDiagram
    USERS ||--o| DRIVERS : "optional profile"
    USERS ||--o{ TAXI_SERVICES : "owns/creates"
    USERS ||--o{ BOOKINGS : "places"
    VEHICLE_TYPES ||--o{ DRIVERS : "assigned"
    VEHICLE_TYPES ||--o{ TAXI_SERVICES : "categorizes"
    DRIVERS ||--o{ TAXI_SERVICES : "operates"
    DRIVERS ||--o{ BOOKINGS : "fulfills"
    TAXI_SERVICES ||--o{ BOOKINGS : "booked for"
    API_CLIENTS ||--o{ BOOKINGS : "originates"
    API_CLIENTS ||--o{ VISITOR_LOGS : "logged"
    EXTERNAL_SERVICES_REGISTRY ||--o{ EXTERNAL_BOOKING_LOGS : "targeted"

    USERS {
        int id PK
        string full_name
        string email UK
        string password_hash
        string phone
        enum role "ADMIN|MANAGER|DRIVER|CUSTOMER"
        string professional_details
        datetime created_at
    }
    VEHICLE_TYPES {
        int id PK
        string name UK
        int seat_capacity
        int luggage_capacity
        decimal fare_multiplier
        text description
    }
    DRIVERS {
        int id PK
        int user_id FK
        int vehicle_type_id FK
        string license_number UK
        string vehicle_plate UK
        string city
        enum status "AVAILABLE|ON_TRIP|OFFLINE|SUSPENDED"
        decimal rating
    }
    TAXI_SERVICES {
        int id PK
        int owner_user_id FK
        int vehicle_type_id FK
        int driver_id FK
        string title
        text description
        string city
        string zone_route
        decimal base_fare
        decimal per_km_rate
        int view_count
        boolean is_active
        datetime created_at
    }
    BOOKINGS {
        int id PK
        string booking_code UK
        int user_id FK
        int service_id FK
        int driver_id FK
        int api_client_id FK
        string passenger_name
        string passenger_phone
        string pickup_location
        string dropoff_location
        datetime pickup_datetime
        int passenger_count
        decimal estimated_distance_km
        decimal estimated_fare
        string external_ref
        enum status "PENDING|CONFIRMED|ON_TRIP|COMPLETED|CANCELLED"
        datetime created_at
    }
    API_CLIENTS {
        int id PK
        string group_code UK
        string client_name
        string api_key_hash
        boolean is_active
        datetime created_at
    }
    EXTERNAL_SERVICES_REGISTRY {
        int id PK
        enum domain "TOUR|HOTEL|RESTAURANT|TAXI"
        string group_code
        string base_url
        enum protocol "REST_JSON|REST_XML|SOAP"
        boolean is_enabled
        string last_health_status
        datetime last_checked_at
    }
    EXTERNAL_BOOKING_LOGS {
        int id PK
        int registry_id FK
        int local_user_id
        string booking_type
        string remote_booking_ref
        int http_status
        string status
        text request_payload
        text response_excerpt
        datetime created_at
    }
    VISITOR_LOGS {
        int id PK
        int api_client_id FK
        string consumer_group
        string endpoint
        string http_method
        int response_code
        int latency_ms
        string ip_address
        datetime visited_at
    }
```

**Data Integrity Rules:**
- All foreign keys use `InnoDB` engine with `utf8mb4_unicode_ci` collation.
- `email`, `license_number`, `vehicle_plate`, and `booking_code` have `UNIQUE` constraints.
- Bookings validate `passenger_count <= vehicle_types.seat_capacity` and `base_fare >= 0`.
- Soft delete (`is_active = 0`) preserves referential integrity on historical bookings.

---

### 3.4 Non-Functional Requirements

| ID | Category | Requirement |
| :--- | :--- | :--- |
| **NFR-SEC-01** | Security | 100% of SQL queries use **PDO prepared statements** (zero string-concatenated SQL). |
| **NFR-SEC-02** | Security | Passwords hashed with `password_hash()` (bcrypt); API keys hashed in `api_clients`. |
| **NFR-SEC-03** | Security | All HTML output escaped via `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` to prevent XSS. |
| **NFR-SEC-04** | Security | Never expose password hashes, stack traces, or raw DB errors in API responses. |
| **NFR-PERF-01** | Performance | Local read API endpoints respond within `< 300 ms` under normal lab load; write endpoints `< 600 ms`. |
| **NFR-PERF-02** | Performance | Outbound peer requests enforce `3s` connect timeout and `5s` total timeout to prevent hanging threads. |
| **NFR-REL-01** | Reliability | Double-booking prevention guaranteed through MySQL transactions (`BEGIN`/`COMMIT`/`ROLLBACK`). |
| **NFR-REL-02** | Reliability | Graceful degradation when any peer group server is offline; displays clear status and allows fallback selection. |
| **NFR-USE-01** | Usability | Responsive UI usable on desktop and mobile viewports; clear inline validation and confirmation feedback. |
| **NFR-INT-01** | Interoperability | Supports UTF-8 JSON (default) and optional XML (`?format=xml`) with standard HTTP status codes and CORS headers. |
| **NFR-MAIN-01** | Maintainability | Strict plain-PHP OOP separation (`config/`, `core/`, `models/`, `services/`, `controllers/`, `public/`), zero frameworks. |
| **NFR-PORT-01** | Portability | Runs unmodified on both XAMPP (Windows/Linux) and Apache2/PHP 8.2+ via a single `config/env.php` file. |

---

## 4. Proposed Plain-PHP OOP Architecture (No Framework)

```text
taxi-service-g4/
├── config/
│   ├── database.php              # PDO connection settings (utf8mb4, ERRMODE_EXCEPTION)
│   └── env.php                   # Base URL, CORS policy, API version, token secret
├── database/
│   ├── schema.sql                # Full InnoDB DDL for taxi_service_db
│   └── seed.sql                  # Demo users, vehicle types, drivers, services, API keys & peer registry
├── src/
│   ├── core/
│   │   ├── Database.php          # Singleton PDO wrapper with transaction helpers
│   │   ├── Router.php            # Custom REST route dispatcher (supports :id params)
│   │   ├── Request.php           # Parses JSON/form bodies, query params, headers
│   │   ├── Response.php          # Standardized JSON & optional XML responder + CORS
│   │   ├── Auth.php              # Session + HMAC bearer token + API key + RBAC checks
│   │   ├── Validator.php         # Reusable input validation rules
│   │   └── Logger.php            # Writes visitor_logs & external_booking_logs
│   ├── models/
│   │   ├── User.php
│   │   ├── VehicleType.php
│   │   ├── Driver.php
│   │   ├── TaxiService.php
│   │   ├── Booking.php
│   │   └── Analytics.php
│   ├── controllers/
│   │   ├── AuthController.php
│   │   ├── TaxiServiceController.php
│   │   ├── VehicleTypeController.php
│   │   ├── DriverController.php
│   │   ├── BookingController.php
│   │   ├── StatsController.php
│   │   └── ConsumerController.php # Proxy/orchestrator for Tourist Testing UI
│   └── consumers/
│       ├── ExternalServiceClient.php # Reusable cURL HTTP client (Lab 2 evolution)
│       ├── SoapBridge.php            # Optional ext-soap wrapper (Lab 3 evolution)
│       ├── TourServiceAdapter.php    # G1, G5, G9 adapter
│       ├── HotelServiceAdapter.php   # G2, G6 adapter
│       ├── RestaurantServiceAdapter.php # G3, G7 adapter
│       └── TaxiServiceAdapter.php    # G4 (self) & G8 (peer/failover) adapter
├── public/
│   ├── api/
│   │   ├── index.php             # Front controller for /api/v1/*
│   │   └── .htaccess             # Rewrite rules (with fallback router support)
│   ├── docs/
│   │   └── index.html            # Interactive API Documentation & Live Tester
│   ├── provider/                 # Admin / Manager / Driver Management Portal
│   │   ├── index.php
│   │   ├── login.php
│   │   ├── services.php
│   │   ├── drivers.php
│   │   ├── vehicles.php
│   │   ├── bookings.php
│   │   ├── analytics.php
│   │   └── peers.php             # External service registry & live health monitor
│   ├── tourist/                  # MANDATORY SEPARATE TOURIST TESTING WEB PAGE
│   │   ├── index.php
│   │   └── trip-summary.php
│   └── assets/
│       ├── css/styles.css
│       └── js/app.js
└── tests/
    └── api_smoke_test.sh         # Automated cURL verification script (Lab 1–3 style)
```

---

## 5. Competitive Advantage Strategy (Group 4 vs. Group 8)

Because Groups `1, 2, 3, 5, 6, 7, and 9` may choose **either Group 4 or Group 8** as their Taxi Service Provider, Group 4 will differentiate on developer experience, reliability, and integration polish:

1. **Zero-Friction Onboarding (`/docs/` + `/api/v1/meta`):** Interactive docs with ready-to-copy `cURL`, PHP, and JS snippets plus pre-seeded sandbox data (Haramaya, Harar, Dire Dawa, Addis Ababa routes).
2. **Dual Response Format:** Clean JSON by default, plus `?format=xml` for groups preferring XML parsing (building on Lab 2).
3. **Smart Endpoints Beyond Basic CRUD:** Live `/availability` check, `/fare-estimate` calculator, unique `booking_code` tracking, and transactional double-booking prevention.
4. **Live `/health` Probe & Reliable Error Codes:** Peer groups can verify Group 4 is online in one request and handle structured HTTP status codes (`200/201/400/401/403/404/409/502/504`) instead of HTML error pages.
5. **CORS & Consumer Attribution:** Out-of-the-box CORS headers and `X-Consumer-Group` analytics showing live integration stats during the final presentation!

---

## 6. Verification & Testing Strategy

| Level | Tool / Method | Pass Criteria |
| :--- | :--- | :--- |
| **Database & Schema** | MySQL CLI / phpMyAdmin | `schema.sql` and `seed.sql` import cleanly with zero FK errors. |
| **Provider API CRUD** | `tests/api_smoke_test.sh` (`cURL`) | All endpoints return valid JSON/XML, accurate HTTP status codes, and persist across restarts. |
| **Auth & Security** | `cURL` + Negative Tests | Unauthorized requests return `401`/`403`; SQL injection strings are neutralized; invalid payloads return `400`. |
| **Concurrency / Booking** | Parallel booking tests | Overlapping slot for same driver returns `409 Conflict`; valid booking creates unique `booking_code`. |
| **Format Compatibility** | `?format=xml` check | Well-formed XML parsed cleanly by `simplexml_load_string()`. |
| **Peer Integration** | Live LAN tests + Offline mock | Consumes at least one live Tour, Hotel, and Restaurant group; handles offline groups with `502`/`504` gracefully. |
| **Tourist Testing Portal** | Browser E2E Walkthrough | Complete flow: Signup → Login → Browse Places → Search Services → Book Tour → Reserve Hotel → Book Restaurant → Order Taxi → Logout. |

---

## 7. Project Timeline & Milestones

*(Adjustable to exact instructor submission/defense dates)*

| Phase | Target Window | Deliverables | Owner(s) |
| :--- | :---: | :--- | :--- |
| **Phase 1: Alignment & Design Freeze** | Days 1–2 | Finalize Mini-SRS, agree on API contract with Groups 1–3/5–7/9, collect peer base URLs & protocols | All Members |
| **Phase 2: DB & Core Engine** | Days 3–4 | `schema.sql`, `seed.sql`, `Database`, `Router`, `Request`, `Response`, `Auth`, `Validator`, `Logger` | Pawulos, Sinishaw |
| **Phase 3: Provider REST API** | Days 5–7 | Auth, Services CRUD, Vehicle Types, Drivers, Availability, Fare Estimate, Transactional Bookings, Stats, `/health` & `/meta` | Pawulos, Sinishaw, Marta |
| **Phase 4: Provider Portal & API Docs** | Days 8–9 | `/provider/` Dashboard (CRUD + Analytics + Peer Registry) and `/docs/` Interactive API Tester | Marta, Eden |
| **Phase 5: Consumer Adapters & Tourist Page** | Days 10–12 | `ExternalServiceClient`, `SoapBridge`, Domain Adapters (Tour/Hotel/Rest/Taxi), `/tourist/` Testing Portal | Yoseph, Eden |
| **Phase 6: Cross-Group Integration & QA** | Days 13–14 | Live integration testing with other groups, run `api_smoke_test.sh`, fix bugs, record proof screenshots | All Members |
| **Phase 7: Final Packaging & Defense** | Day 15 | Clean deployment check, final report/README, live demo rehearsal | All Members |

---

## Appendix A: Sample API Payloads

### A.1 `GET /api/v1/health` (Discovery & Health Check)
```json
{
  "success": true,
  "provider": "Group 4 - Taxi Service Management",
  "version": "1.0.0",
  "database": "connected",
  "protocols": ["REST_JSON", "REST_XML"],
  "timestamp": "2026-12-21T09:30:00+03:00"
}
```

### A.2 `POST /api/v1/bookings` (Request from External Group or Tourist UI)
```json
{
  "service_id": 3,
  "passenger_name": "Abebe Kebede",
  "passenger_phone": "+251911000111",
  "pickup_location": "Haramaya University Main Gate",
  "dropoff_location": "Harar Jugol Gate",
  "pickup_datetime": "2026-12-25 09:00:00",
  "passenger_count": 3,
  "estimated_distance_km": 18.5,
  "external_ref": "G1-TOUR-1042"
}
```

### A.3 `POST /api/v1/bookings` (`201 Created` Response)
```json
{
  "success": true,
  "provider": "Group 4 - Taxi Service Management",
  "message": "Taxi booking created successfully",
  "data": {
    "booking_code": "TX-G4-20261221-0001",
    "status": "CONFIRMED",
    "service_title": "Comfort Sedan City Transfer",
    "driver_name": "Dawit Alemu",
    "vehicle_plate": "OR-2-48120",
    "pickup_datetime": "2026-12-25 09:00:00",
    "estimated_fare": 647.50,
    "currency": "ETB",
    "external_ref": "G1-TOUR-1042"
  }
}
```

### A.4 `409 Conflict` Error Response (Double-Booking Prevention)
```json
{
  "success": false,
  "provider": "Group 4 - Taxi Service Management",
  "error": {
    "code": "DRIVER_UNAVAILABLE",
    "message": "Selected driver already has a confirmed trip overlapping 2026-12-25 09:00:00."
  }
}
```
