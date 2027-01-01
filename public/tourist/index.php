<?php
declare(strict_types=1);
/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: public/tourist/index.php
 */

?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tourist Testing Portal — Group 4 Tourism Ecosystem</title>
  <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body class="tourist-theme-page">
  <header class="topbar tourist-theme">
    <div class="brand">
      <span class="brand-badge">TOURIST</span>
      <span>Tourism Ecosystem Testing Portal (Group 4)</span>
    </div>
    <nav class="nav-links">
      <a href="/">Overview</a>
      <a href="/provider/">Provider Portal</a>
      <a href="/docs/">API Docs</a>
      <a href="/tourist/" class="active">Tourist Page</a>
      <button id="theme-toggle" onclick="G4.toggleTheme()">☾ Dark</button>
      <button id="t-logout-btn" class="hidden" onclick="touristLogout()">Logout</button>
    </nav>
  </header>

  <main class="container">
    <section class="hero tourist-hero" style="padding:1.85rem;">
      <span class="badge badge-teal mb-1">Mandatory Separate Testing Web Page</span>
      <h1>Plan &amp; Book Your Complete Trip in One Place</h1>
      <p>
        Browse places and search across all four student-group web services:
        <strong>Tour (G1/G5/G9)</strong>, <strong>Hotel (G2/G6)</strong>,
        <strong>Restaurant (G3/G7)</strong>, and <strong>Taxi (G4/G8)</strong>.
      </p>
      <div id="tourist-badge" class="badge badge-neutral">Not signed in — demo tourist: tourist@g4taxi.et / Tourist@123</div>
    </section>

    <!-- Tourist Auth -->
    <section id="tourist-auth" class="grid grid-2 mb-2">
      <div class="card">
        <h3>Tourist Sign In</h3>
        <form onsubmit="touristLogin(event)" class="mt-1">
          <div class="mb-1"><label>Email</label><input id="tl-email" type="email" value="tourist@g4taxi.et" required></div>
          <div class="mb-1"><label>Password</label><input id="tl-pass" type="password" value="Tourist@123" required></div>
          <button class="btn btn-accent" type="submit">Login</button>
        </form>
      </div>
      <div class="card">
        <h3>New Tourist Signup</h3>
        <form onsubmit="touristSignup(event)" class="mt-1">
          <div class="form-grid">
            <div><label>Full Name</label><input id="ts-name" required></div>
            <div><label>Phone</label><input id="ts-phone" placeholder="+2519..."></div>
          </div>
          <div class="form-grid mt-1">
            <div><label>Email</label><input id="ts-email" type="email" required></div>
            <div><label>Password</label><input id="ts-pass" type="password" minlength="6" required></div>
          </div>
          <button class="btn btn-dark mt-1" type="submit">Create Tourist Account</button>
        </form>
      </div>
    </section>

    <!-- Tourist Workspace -->
    <section id="tourist-workspace">
      <div class="stepper no-print" id="trip-stepper">
        <span class="step-pill" id="st-auth">1. Sign In</span>
        <span class="step-pill" id="st-tour">2. Tour (G1/5/9)</span>
        <span class="step-pill" id="st-hotel">3. Hotel (G2/6)</span>
        <span class="step-pill" id="st-rest">4. Restaurant (G3/7)</span>
        <span class="step-pill" id="st-taxi">5. Taxi (G4/8)</span>
        <span class="step-pill" id="st-trips">6. Receipt</span>
      </div>
      <div class="tabs">
        <button class="tab-btn active" data-tab="taxi" onclick="openTTab('taxi')">Order Taxis (G4 / G8)</button>
        <button class="tab-btn" data-tab="tour" onclick="openTTab('tour')">Browse Places &amp; Tours (G1/5/9)</button>
        <button class="tab-btn" data-tab="hotel" onclick="openTTab('hotel')">Reserve Hotels (G2/6)</button>
        <button class="tab-btn" data-tab="rest" onclick="openTTab('rest')">Book Restaurants (G3/7)</button>
        <button class="tab-btn" data-tab="trips" onclick="openTTab('trips')">My Trip Summary</button>
        <button class="tab-btn" data-tab="profile" onclick="openTTab('profile')">My Profile</button>
      </div>

      <!-- TAXI TAB (Group 4 live + Group 8 peer) -->
      <div id="ttab-taxi" class="t-panel">
        <div class="card mb-2">
          <div class="flex between mb-1">
            <h3>Search Taxi Services</h3>
            <div class="flex">
              <label style="margin:0;">Provider:</label>
              <select id="taxi-provider" style="width:auto;" onchange="searchTaxis()">
                <option value="G4">Group 4 (Live Local DB)</option>
                <option value="G8">Group 8 (Peer Competitor)</option>
              </select>
            </div>
          </div>
          <div class="form-grid">
            <div><label>City</label><input id="tx-city" placeholder="Harar / Dire Dawa / Haramaya"></div>
            <div><label>Min Passengers</label><input id="tx-seats" type="number" min="1" value="1"></div>
            <div><label>Keyword</label><input id="tx-q" placeholder="Airport, Sedan, Shuttle…"></div>
            <div style="align-self:end;"><button class="btn btn-accent" onclick="searchTaxis()">Search Taxis</button></div>
          </div>
          <div id="taxi-status-msg" class="mt-1"></div>
          <div id="taxi-results" class="grid grid-2 mt-2"></div>
        </div>

        <div class="card">
          <div class="flex between mb-1">
            <h3 style="margin:0;">Order a Taxi</h3>
            <div class="flex">
              <button type="button" class="btn btn-outline btn-sm" onclick="quickFillRoute('Haramaya Main Gate','Harar Jugol Gate',18.5)">Haramaya → Jugol</button>
              <button type="button" class="btn btn-outline btn-sm" onclick="quickFillRoute('Dire Dawa Airport','Ras Hotel Harar',52)">DD Airport → Harar</button>
            </div>
          </div>
          <form onsubmit="submitTaxiOrder(event)" class="mt-1">
            <div class="form-grid">
              <div><label>Service Offering</label><select id="ob-service" required></select></div>
              <div><label>Passenger Name</label><input id="ob-name" required></div>
              <div><label>Phone</label><input id="ob-phone" placeholder="+2519..." required></div>
              <div><label>Pickup Location</label><input id="ob-pickup" placeholder="Haramaya Main Gate" required></div>
              <div><label>Dropoff Location</label><input id="ob-dropoff" placeholder="Harar Jugol Gate" required></div>
              <div><label>Pickup Date &amp; Time</label><input id="ob-time" type="datetime-local" required></div>
              <div><label>Passengers</label><input id="ob-count" type="number" min="1" value="2" required></div>
              <div><label>Distance (km)</label><input id="ob-dist" type="number" step="0.5" min="1" value="18.5" required></div>
            </div>
            <div class="flex mt-2">
              <button type="button" class="btn btn-outline" onclick="previewFare()">Estimate Fare</button>
              <button type="submit" class="btn btn-accent">Confirm Taxi Order</button>
              <span id="fare-preview" class="badge badge-teal hidden"></span>
            </div>
          </form>
        </div>
      </div>

      <!-- TOUR TAB -->
      <div id="ttab-tour" class="t-panel hidden">
        <div class="card">
          <div class="flex between mb-1">
            <h3>Browse Places, Trips &amp; Travel Plans</h3>
            <div class="flex">
              <select id="tour-provider" style="width:auto;">
                <option value="G1">Group 1 — Tour Management</option>
                <option value="G5">Group 5 — Tour Management</option>
                <option value="G9">Group 9 — Tour Management</option>
              </select>
              <button class="btn btn-accent btn-sm" onclick="fetchExternal('tour')">Fetch Tours</button>
              <button class="btn btn-outline btn-sm" onclick="smartFailover('tour',['G5','G9','G1'])">Auto-Failover</button>
            </div>
          </div>
          <div id="tour-output"></div>
          <hr style="border:none;border-top:1px solid var(--border);margin:1.25rem 0;">
          <h4>Book Travel Ticket (Dispatched via <code>TourServiceAdapter</code>)</h4>
          <form onsubmit="submitExternalBooking(event,'tour')" class="form-grid mt-1">
            <div><label>Tour / Place ID</label><input id="ex-tour-id" placeholder="TOUR-101" required></div>
            <div><label>Travel Date</label><input id="ex-tour-date" type="date" required></div>
            <div><label>Tickets</label><input id="ex-tour-qty" type="number" min="1" value="1" required></div>
            <div style="align-self:end;"><button class="btn btn-accent" type="submit">Book Ticket</button></div>
          </form>
        </div>
      </div>

      <!-- HOTEL TAB -->
      <div id="ttab-hotel" class="t-panel hidden">
        <div class="card">
          <div class="flex between mb-1">
            <h3>Search &amp; Reserve Hotel Rooms</h3>
            <div class="flex">
              <select id="hotel-provider" style="width:auto;">
                <option value="G2">Group 2 — Hotel Management</option>
                <option value="G6">Group 6 — Hotel Management</option>
              </select>
              <button class="btn btn-accent btn-sm" onclick="fetchExternal('hotel')">Fetch Hotels</button>
            </div>
          </div>
          <div id="hotel-output"></div>
          <hr style="border:none;border-top:1px solid var(--border);margin:1.25rem 0;">
          <h4>Reserve Hotel Room (Dispatched via <code>HotelServiceAdapter</code>)</h4>
          <form onsubmit="submitExternalBooking(event,'hotel')" class="form-grid mt-1">
            <div><label>Hotel ID</label><input id="ex-hotel-hid" type="number" min="1" value="1" required></div>
            <div><label>Room Type ID</label><input id="ex-hotel-id" type="number" min="1" value="1" required></div>
            <div><label>Check-in</label><input id="ex-hotel-in" type="date" value="2027-01-15" required></div>
            <div><label>Check-out</label><input id="ex-hotel-out" type="date" value="2027-01-18" required></div>
            <div><label>Guests</label><input id="ex-hotel-guests" type="number" min="1" value="2" required></div>
            <div style="align-self:end;"><button class="btn btn-accent" type="submit">Reserve Room</button></div>
          </form>
        </div>
      </div>

      <!-- RESTAURANT TAB -->
      <div id="ttab-rest" class="t-panel hidden">
        <div class="card">
          <div class="flex between mb-1">
            <h3>Browse Restaurants &amp; Book Seats</h3>
            <div class="flex">
              <select id="rest-provider" style="width:auto;">
                <option value="G3">Group 3 — Restaurant Management</option>
                <option value="G7">Group 7 — Restaurant Management</option>
              </select>
              <button class="btn btn-accent btn-sm" onclick="fetchExternal('rest')">Fetch Restaurants</button>
            </div>
          </div>
          <div id="rest-output"></div>
          <hr style="border:none;border-top:1px solid var(--border);margin:1.25rem 0;">
          <h4>Book Restaurant Table (Dispatched via <code>RestaurantServiceAdapter</code>)</h4>
          <form onsubmit="submitExternalBooking(event,'rest')" class="form-grid mt-1">
            <div><label>Restaurant ID</label><input id="ex-rest-id" placeholder="REST-301" required></div>
            <div><label>Date &amp; Time</label><input id="ex-rest-time" type="datetime-local" required></div>
            <div><label>Seats</label><input id="ex-rest-qty" type="number" min="1" value="2" required></div>
            <div style="align-self:end;"><button class="btn btn-accent" type="submit">Book Seats</button></div>
          </form>
        </div>
      </div>

      <!-- MY TRIPS TAB -->
      <div id="ttab-trips" class="t-panel hidden">
        <div class="card mb-2">
          <div class="flex between">
            <h3>My Taxi Bookings (Group 4)</h3>
            <div class="flex">
              <button class="btn btn-outline btn-sm" onclick="window.print()">Print Receipt</button>
              <button class="btn btn-outline btn-sm" onclick="loadMyTrips()">Refresh</button>
            </div>
          </div>
          <div class="table-wrap mt-1">
            <table>
              <thead><tr><th>Code</th><th>Service</th><th>Route</th><th>Pickup</th><th>Fare</th><th>Status</th><th>Action</th></tr></thead>
              <tbody id="my-taxi-trips"></tbody>
            </table>
          </div>
        </div>
        <div class="card">
          <h3>My External Partner Bookings Log (Tours / Hotels / Restaurants / Peer Taxi)</h3>
          <div class="table-wrap mt-1">
            <table>
              <thead><tr><th>Type</th><th>Provider Group</th><th>Remote Ref</th><th>HTTP</th><th>Status</th><th>Date</th></tr></thead>
              <tbody id="my-ext-trips"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- MY PROFILE TAB -->
      <div id="ttab-profile" class="t-panel hidden">
        <div class="card" style="max-width:560px;">
          <h3>My Tourist Profile</h3>
          <p class="card-muted mb-1">Keep your contact details up to date for faster bookings.</p>
          <form onsubmit="saveTouristProfile(event)" class="mt-1">
            <div class="mb-1"><label>Full Name</label><input id="tp-name" required></div>
            <div class="mb-1"><label>Email (read-only)</label><input id="tp-email" disabled></div>
            <div class="mb-1"><label>Phone</label><input id="tp-phone" placeholder="+2519..."></div>
            <button class="btn btn-accent mt-1" type="submit">Save Profile</button>
          </form>
        </div>
      </div>
    </section>
  </main>

  <script src="/assets/js/app.js"></script>
  <script>
    const TOKEN_KEY = 'tourist_token';
    const USER_KEY = 'tourist_user';

    function updateTouristUI() {
      const user = G4.getUser(USER_KEY);
      const token = G4.getToken(TOKEN_KEY);
      const logged = Boolean(user && token);
      document.getElementById('tourist-auth').classList.toggle('hidden', logged);
      document.getElementById('t-logout-btn').classList.toggle('hidden', !logged);
      const badge = document.getElementById('tourist-badge');
      if (logged) {
        badge.className = 'badge badge-ok';
        badge.innerHTML = `<span class="pulse-dot"></span>Signed in as ${G4.esc(user.full_name)} (${G4.esc(user.email)})`;
        document.getElementById('st-auth')?.classList.add('done');
        document.getElementById('ob-name').value = user.full_name || '';
        document.getElementById('ob-phone').value = user.phone || '+251933445566';
        document.getElementById('tp-name').value = user.full_name || '';
        document.getElementById('tp-email').value = user.email || '';
        document.getElementById('tp-phone').value = user.phone || '';
      } else {
        badge.className = 'badge badge-neutral';
        badge.textContent = 'Not signed in — demo tourist: tourist@g4taxi.et / Tourist@123';
        document.getElementById('st-auth')?.classList.remove('done');
      }
      // Set default pickup time (+2h)
      if (!document.getElementById('ob-time').value) {
        const dt = new Date(Date.now() + 2 * 3600 * 1000);
        document.getElementById('ob-time').value = dt.toISOString().slice(0, 16);
      }
    }

    async function touristLogin(e) {
      e.preventDefault();
      const res = await G4.api('/auth/login', {
        method: 'POST',
        body: { email: document.getElementById('tl-email').value, password: document.getElementById('tl-pass').value },
      }, TOKEN_KEY);
      if (!res.ok) return G4.toast(res.json?.error?.message || 'Login failed', 'err');
      G4.setToken(res.json.data.token, TOKEN_KEY);
      G4.setUser(res.json.data.user, USER_KEY);
      G4.toast('Welcome aboard!');
      updateTouristUI();
      loadMyTrips();
    }

    async function touristSignup(e) {
      e.preventDefault();
      const res = await G4.api('/auth/register', {
        method: 'POST',
        body: {
          full_name: document.getElementById('ts-name').value,
          phone: document.getElementById('ts-phone').value,
          email: document.getElementById('ts-email').value,
          password: document.getElementById('ts-pass').value,
          role: 'CUSTOMER',
        },
      }, TOKEN_KEY);
      if (!res.ok) return G4.toast(res.json?.error?.message || 'Signup failed', 'err');
      G4.setToken(res.json.data.token, TOKEN_KEY);
      G4.setUser(res.json.data.user, USER_KEY);
      G4.toast('Account created!');
      updateTouristUI();
    }

    async function touristLogout() {
      await G4.api('/auth/logout', { method: 'POST' }, TOKEN_KEY);
      G4.setToken('', TOKEN_KEY);
      G4.setUser(null, USER_KEY);
      updateTouristUI();
    }

    function openTTab(name) {
      document.querySelectorAll('.tab-btn').forEach(b => b.classList.toggle('active', b.dataset.tab === name));
      document.querySelectorAll('.t-panel').forEach(p => p.classList.toggle('hidden', p.id !== 'ttab-' + name));
      if (name === 'trips') loadMyTrips();
    }

    async function searchTaxis() {
      const group = document.getElementById('taxi-provider').value;
      const params = new URLSearchParams({ group });
      const city = document.getElementById('tx-city').value.trim();
      const seats = document.getElementById('tx-seats').value;
      const q = document.getElementById('tx-q').value.trim();
      if (city) params.set('city', city);
      if (seats) params.set('min_seats', seats);
      if (q) params.set('q', q);

      const res = await G4.api('/consumer/taxis?' + params.toString(), {}, TOKEN_KEY);
      const data = res.json?.data || {};
      const msgBox = document.getElementById('taxi-status-msg');
      msgBox.innerHTML = `<div class="alert ${data.online ? 'alert-ok' : 'alert-warn'}">${G4.esc(data.message || 'Checked provider.')}</div>`;
      const items = data.items || [];
      document.getElementById('taxi-results').innerHTML = items.length ? items.map(s => `
        <div class="card card-interactive" style="box-shadow:none;cursor:pointer;" onclick="selectTaxiService(${Number(s.id || 0)}, this)">
          <div class="flex between"><strong>${G4.esc(s.title || s.name || 'Taxi Service')}</strong><span class="badge badge-teal">${G4.esc(data.source)}</span></div>
          <p class="card-muted mt-1">${G4.esc(s.city || '')} · ${G4.esc(s.zone_route || s.description || '')}</p>
          <div class="flex between mt-1">
            <span><strong>${G4.esc(s.base_fare || s.price || '')} ETB</strong> base + ${G4.esc(s.per_km_rate || '—')}/km</span>
            <span class="badge badge-neutral">${G4.esc(s.vehicle_type_name || 'Taxi')} (${G4.esc(s.seat_capacity || '?')} seats)</span>
          </div>
        </div>
      `).join('') : '<p class="card-muted">No taxi services returned from this provider.</p>';

      if (group === 'G4' && items.length) {
        document.getElementById('ob-service').innerHTML = items.map(s => `<option value="${s.id}">${G4.esc(s.title)} (${s.city} · ${s.base_fare} ETB base)</option>`).join('');
      }
    }

    function selectTaxiService(id, el) {
      document.querySelectorAll('#taxi-results .card-interactive').forEach(c => c.classList.remove('selected'));
      if (el) el.classList.add('selected');
      const sel = document.getElementById('ob-service');
      if (sel && id) {
        sel.value = String(id);
        previewFare();
      }
    }

    function quickFillRoute(pickup, dropoff, distKm) {
      document.getElementById('ob-pickup').value = pickup;
      document.getElementById('ob-dropoff').value = dropoff;
      document.getElementById('ob-dist').value = String(distKm);
      previewFare();
    }

    async function smartFailover(kind, candidates) {
      const box = document.getElementById(kind + '-output');
      const sel = document.getElementById(kind + '-provider');
      const trace = [];
      for (const grp of candidates) {
        const res = await G4.api(`/consumer/${kind}s?group=${encodeURIComponent(grp)}`, {}, TOKEN_KEY);
        const data = res.json?.data || {};
        trace.push(`${grp}: ${data.online ? 'ONLINE' : 'OFFLINE'}`);
        if (data.online) {
          sel.value = grp;
          box.innerHTML = `<div class="alert alert-ok"><strong>Smart Failover succeeded → ${G4.esc(grp)}</strong> (${G4.esc(trace.join(' → '))})</div>` +
            `<pre>${G4.esc(JSON.stringify(data.items, null, 2))}</pre>`;
          G4.toast(`Auto-selected live provider ${grp}!`);
          return;
        }
      }
      box.innerHTML = `<div class="alert alert-warn">No online provider found. Tried: ${G4.esc(trace.join(' → '))}</div>`;
    }

    async function previewFare() {
      const res = await G4.api('/fare-estimate', {
        method: 'POST',
        body: { service_id: Number(document.getElementById('ob-service').value), distance_km: Number(document.getElementById('ob-dist').value) },
      }, TOKEN_KEY);
      if (!res.ok) return G4.toast(res.json?.error?.message || 'Estimate failed', 'err');
      const fp = document.getElementById('fare-preview');
      fp.textContent = `Estimated: ${res.json.data.estimated_fare.toFixed(2)} ETB`;
      fp.classList.remove('hidden');
    }

    async function submitTaxiOrder(e) {
      e.preventDefault();
      if (!G4.getToken(TOKEN_KEY)) return G4.toast('Please log in first to order a taxi.', 'err');
      const targetGroup = document.getElementById('taxi-provider').value;
      const dtRaw = document.getElementById('ob-time').value.replace('T', ' ') + ':00';
      const res = await G4.api('/consumer/taxis/book', {
        method: 'POST',
        body: {
          target_group: targetGroup,
          service_id: Number(document.getElementById('ob-service').value),
          passenger_name: document.getElementById('ob-name').value,
          passenger_phone: document.getElementById('ob-phone').value,
          pickup_location: document.getElementById('ob-pickup').value,
          dropoff_location: document.getElementById('ob-dropoff').value,
          pickup_datetime: dtRaw,
          passenger_count: Number(document.getElementById('ob-count').value),
          estimated_distance_km: Number(document.getElementById('ob-dist').value),
        },
      }, TOKEN_KEY);
      if (!res.ok) return G4.toast(res.json?.error?.message || res.json?.message || 'Taxi order failed', 'err');
      G4.toast(`Taxi ordered! Ref: ${res.json.data?.remote_booking_ref || 'OK'}`);
      openTTab('trips');
    }

    async function fetchExternal(kind) {
      const cfg = {
        tour:  { sel: 'tour-provider',  path: '/consumer/tours',       out: 'tour-output' },
        hotel: { sel: 'hotel-provider', path: '/consumer/hotels',      out: 'hotel-output' },
        rest:  { sel: 'rest-provider',  path: '/consumer/restaurants', out: 'rest-output' },
      }[kind];
      const group = document.getElementById(cfg.sel).value;
      const res = await G4.api(`${cfg.path}?group=${encodeURIComponent(group)}`, {}, TOKEN_KEY);
      const data = res.json?.data || {};
      const box = document.getElementById(cfg.out);
      box.innerHTML = `<div class="alert ${data.online ? 'alert-ok' : 'alert-warn'}">${G4.esc(data.message || 'Checked peer service.')}</div>`;
      if (data.online && Array.isArray(data.items) && data.items.length) {
        box.innerHTML += `<pre>${G4.esc(JSON.stringify(data.items, null, 2))}</pre>`;
      }
    }

    async function submitExternalBooking(e, kind) {
      e.preventDefault();
      if (!G4.getToken(TOKEN_KEY)) return G4.toast('Please log in first.', 'err');
      const map = {
        tour: {
          path: '/consumer/tours/book',
          body: { target_group: document.getElementById('tour-provider').value, tour_id: document.getElementById('ex-tour-id').value, date: document.getElementById('ex-tour-date').value, tickets: Number(document.getElementById('ex-tour-qty').value) },
        },
        hotel: {
          path: '/consumer/hotels/book',
          body: { target_group: document.getElementById('hotel-provider').value, hotel_id: Number(document.getElementById('ex-hotel-hid').value), room_type_id: Number(document.getElementById('ex-hotel-id').value), room_id: document.getElementById('ex-hotel-id').value, check_in: document.getElementById('ex-hotel-in').value, check_out: document.getElementById('ex-hotel-out').value, guests: Number(document.getElementById('ex-hotel-guests').value) },
        },
        rest: {
          path: '/consumer/restaurants/book',
          body: { target_group: document.getElementById('rest-provider').value, restaurant_id: document.getElementById('ex-rest-id').value, reservation_time: document.getElementById('ex-rest-time').value, seats: Number(document.getElementById('ex-rest-qty').value) },
        },
      }[kind];

      const res = await G4.api(map.path, { method: 'POST', body: map.body }, TOKEN_KEY);
      G4.toast(res.json?.message || 'Booking request dispatched', res.ok ? 'ok' : 'err');
      openTTab('trips');
    }

    async function loadMyTrips() {
      if (!G4.getToken(TOKEN_KEY)) return;
      const [taxiRes, extRes] = await Promise.all([
        G4.api('/bookings', {}, TOKEN_KEY),
        G4.api('/consumer/logs', {}, TOKEN_KEY),
      ]);
      document.getElementById('my-taxi-trips').innerHTML = (taxiRes.json?.data || []).map(b => `
        <tr>
          <td><code>${G4.esc(b.booking_code)}</code></td>
          <td>${G4.esc(b.service_title)}</td>
          <td>${G4.esc(b.pickup_location)} → ${G4.esc(b.dropoff_location)}</td>
          <td>${G4.esc(b.pickup_datetime)}</td>
          <td><strong>${Number(b.estimated_fare).toFixed(2)} ETB</strong></td>
          <td>${G4.statusBadge(b.status)}</td>
          <td>${['PENDING','CONFIRMED'].includes(b.status) ? `<button class="btn btn-danger btn-sm" onclick="cancelTaxi('${G4.esc(b.booking_code)}')">Cancel</button>` : '—'}</td>
        </tr>
      `).join('') || '<tr><td colspan="7" class="card-muted">No taxi bookings yet.</td></tr>';

      document.getElementById('my-ext-trips').innerHTML = (extRes.json?.data || []).map(l => `
        <tr>
          <td><span class="badge badge-teal">${G4.esc(l.booking_type)}</span></td>
          <td><strong>${G4.esc(l.target_group)}</strong></td>
          <td><code>${G4.esc(l.remote_booking_ref || '—')}</code></td>
          <td>${G4.esc(l.http_status || '—')}</td>
          <td>${G4.statusBadge(l.status)}</td>
          <td>${G4.esc(l.created_at)}</td>
        </tr>
      `).join('') || '<tr><td colspan="6" class="card-muted">No outbound partner booking calls yet.</td></tr>';

      const ext = extRes.json?.data || [];
      if ((taxiRes.json?.data || []).length) document.getElementById('st-taxi')?.classList.add('done');
      if (ext.some(e => e.booking_type === 'TOUR')) document.getElementById('st-tour')?.classList.add('done');
      if (ext.some(e => e.booking_type === 'HOTEL')) document.getElementById('st-hotel')?.classList.add('done');
      if (ext.some(e => e.booking_type === 'RESTAURANT')) document.getElementById('st-rest')?.classList.add('done');
      if ((taxiRes.json?.data || []).length || ext.length) document.getElementById('st-trips')?.classList.add('done');
    }

    async function cancelTaxi(code) {
      const res = await G4.api(`/bookings/${encodeURIComponent(code)}`, { method: 'DELETE' }, TOKEN_KEY);
      G4.toast(res.ok ? `Cancelled ${code}` : (res.json?.error?.message || 'Cancel failed'), res.ok ? 'ok' : 'err');
      loadMyTrips();
    }

    async function saveTouristProfile(e) {
      e.preventDefault();
      if (!G4.getToken(TOKEN_KEY)) return G4.toast('Please sign in first.', 'err');
      const res = await G4.api('/auth/profile', {
        method: 'PUT',
        body: {
          full_name: document.getElementById('tp-name').value,
          phone: document.getElementById('tp-phone').value,
        },
      }, TOKEN_KEY);
      if (!res.ok) return G4.toast(res.json?.error?.message || 'Update failed', 'err');
      G4.setUser(res.json.data, USER_KEY);
      updateTouristUI();
      G4.toast('Profile updated!');
    }

    updateTouristUI();
    searchTaxis();
  </script>
</body>
</html>
