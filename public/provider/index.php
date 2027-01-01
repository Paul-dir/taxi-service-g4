<?php
declare(strict_types=1);
/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: public/provider/index.php
 */

?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Provider Portal — Group 4 Taxi Service Management</title>
  <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
  <header class="topbar">
    <div class="brand">
      <span class="brand-badge">G4 PROVIDER</span>
      <span>Taxi Fleet &amp; Service Console</span>
    </div>
    <nav class="nav-links">
      <a href="/">Overview</a>
      <a href="/provider/" class="active">Provider Portal</a>
      <a href="/docs/">API Docs</a>
      <a href="/tourist/">Tourist Page</a>
      <button id="theme-toggle" onclick="G4.toggleTheme()">☾ Dark</button>
      <button id="btn-logout" class="hidden" onclick="logout()">Logout</button>
    </nav>
  </header>

  <main class="container">
    <!-- Auth Panel -->
    <section id="auth-view" class="grid grid-2">
      <div class="card">
        <h2>Provider Sign In</h2>
        <p class="card-muted mb-1">Admin, Manager, or Driver login.</p>
        <div class="alert alert-info">
          Demo: <code>admin@g4taxi.et</code> / <code>Admin@123</code><br>
          Manager: <code>manager@g4taxi.et</code> / <code>Manager@123</code> · Driver: <code>driver1@g4taxi.et</code> / <code>Driver@123</code>
        </div>
        <form onsubmit="handleLogin(event)">
          <div class="mb-1"><label>Email</label><input id="login-email" type="email" value="admin@g4taxi.et" required></div>
          <div class="mb-1"><label>Password</label><input id="login-pass" type="password" value="Admin@123" required></div>
          <button class="btn btn-primary" type="submit">Sign In</button>
        </form>
      </div>

      <div class="card">
        <h2>Driver / Operator Registration</h2>
        <p class="card-muted mb-1">Register as a taxi driver/operator with professional details.</p>
        <form onsubmit="handleRegister(event)">
          <div class="form-grid">
            <div><label>Full Name</label><input id="reg-name" required></div>
            <div><label>Phone</label><input id="reg-phone" placeholder="+2519..."></div>
          </div>
          <div class="form-grid mt-1">
            <div><label>Email</label><input id="reg-email" type="email" required></div>
            <div><label>Password (min 6)</label><input id="reg-pass" type="password" minlength="6" required></div>
          </div>
          <div class="mt-1"><label>Professional Details (License / Experience / Languages)</label><input id="reg-prof" placeholder="e.g. License ET-HR-..., 5 yrs tourism transfer"></div>
          <button class="btn btn-dark mt-2" type="submit">Register as Driver</button>
        </form>
      </div>
    </section>

    <!-- Authenticated Console -->
    <section id="app-view" class="hidden">
      <div class="flex between mb-2">
        <div>
          <h1 style="margin:0;">Welcome, <span id="user-name">User</span></h1>
          <span class="card-muted" id="user-meta"></span>
        </div>
        <span id="user-role" class="badge badge-warn"></span>
      </div>

      <div class="tabs">
        <button class="tab-btn active" data-tab="overview" onclick="switchTab('overview')">Overview &amp; Analytics</button>
        <button class="tab-btn" data-tab="services" onclick="switchTab('services')">Taxi Services (CRUD)</button>
        <button class="tab-btn" data-tab="drivers" onclick="switchTab('drivers')">Drivers</button>
        <button class="tab-btn" data-tab="vehicles" onclick="switchTab('vehicles')">Vehicle Types</button>
        <button class="tab-btn" data-tab="bookings" onclick="switchTab('bookings')">Bookings</button>
        <button class="tab-btn" data-tab="peers" onclick="switchTab('peers')">Peer Services (Consumer)</button>
        <button class="tab-btn" data-tab="profile" onclick="switchTab('profile')">My Profile</button>
      </div>

      <!-- TAB: Overview -->
      <div id="tab-overview" class="tab-panel">
        <div class="grid grid-4 mb-2" id="kpi-grid"></div>
        <div class="grid grid-2 mb-2">
          <div class="card">
            <h3>API Hits by Consumer Group</h3>
            <div id="chart-groups" class="mt-1"></div>
            <h4 class="mt-2 mb-1">Bookings by Status</h4>
            <div id="status-breakdown" class="flex"></div>
          </div>
          <div class="card">
            <h3>Top Taxi Services</h3>
            <div class="table-wrap mt-1">
              <table>
                <thead><tr><th>Service</th><th>City</th><th>Views</th><th>Bookings</th></tr></thead>
                <tbody id="top-services-body"></tbody>
              </table>
            </div>
          </div>
        </div>
        <div class="card">
          <h3>Recent API Requests Log</h3>
          <div class="table-wrap mt-1">
            <table>
              <thead><tr><th>Group</th><th>Method</th><th>Endpoint</th><th>HTTP</th><th>Latency</th><th>Timestamp</th></tr></thead>
              <tbody id="recent-logs-body"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- TAB: Services -->
      <div id="tab-services" class="tab-panel hidden">
        <div class="card mb-2">
          <h3 id="svc-form-title">Create Taxi Service Offering</h3>
          <form onsubmit="saveService(event)" class="mt-1">
            <input type="hidden" id="svc-id">
            <div class="form-grid">
              <div><label>Title</label><input id="svc-title" required></div>
              <div><label>City</label><input id="svc-city" placeholder="Harar / Dire Dawa" required></div>
              <div><label>Zone / Route</label><input id="svc-route" placeholder="Haramaya <-> Jugol" required></div>
              <div><label>Vehicle Type</label><select id="svc-vehicle" required></select></div>
              <div><label>Assigned Driver</label><select id="svc-driver"></select></div>
              <div><label>Base Fare (ETB)</label><input id="svc-base" type="number" step="0.01" min="0" value="150" required></div>
              <div><label>Rate / km (ETB)</label><input id="svc-km" type="number" step="0.01" min="0" value="25" required></div>
            </div>
            <div class="mt-1"><label>Description</label><textarea id="svc-desc" rows="2"></textarea></div>
            <div class="flex mt-1">
              <button class="btn btn-primary" type="submit">Save Offering</button>
              <button class="btn btn-outline btn-sm" type="button" onclick="resetServiceForm()">Clear</button>
            </div>
          </form>
        </div>
        <div class="card">
          <div class="flex between mb-1">
            <h3 style="margin:0;">Active &amp; Archived Offerings</h3>
            <input id="svc-filter" placeholder="Filter by title or city…" oninput="renderServicesTable()" style="max-width:240px;">
          </div>
          <div class="table-wrap mt-1">
            <table>
              <thead><tr><th>ID</th><th>Title &amp; Route</th><th>Vehicle</th><th>Driver</th><th>Pricing</th><th>Views</th><th>Actions</th></tr></thead>
              <tbody id="services-body"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- TAB: Drivers -->
      <div id="tab-drivers" class="tab-panel hidden">
        <div class="card mb-2" id="driver-add-card">
          <h3 id="drv-form-title">Register New Driver</h3>
          <form onsubmit="saveDriver(event)" class="form-grid mt-1">
            <input type="hidden" id="drv-id">
            <div><label>Full Name</label><input id="drv-name" required></div>
            <div><label>Phone</label><input id="drv-phone" required></div>
            <div><label>License Number</label><input id="drv-lic" required></div>
            <div><label>Vehicle Plate</label><input id="drv-plate" required></div>
            <div><label>City</label><input id="drv-city" required></div>
            <div><label>Vehicle Type</label><select id="drv-vehicle" required></select></div>
            <div class="flex" style="align-self:end;">
              <button class="btn btn-primary" type="submit">Save Driver</button>
              <button class="btn btn-outline btn-sm" type="button" onclick="resetDriverForm()">Clear</button>
            </div>
          </form>
        </div>
        <div class="card">
          <h3>Fleet Drivers</h3>
          <div class="table-wrap mt-1">
            <table>
              <thead><tr><th>Name</th><th>Vehicle / Plate</th><th>City</th><th>License</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody id="drivers-body"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- TAB: Vehicle Types -->
      <div id="tab-vehicles" class="tab-panel hidden">
        <div class="card mb-2">
          <h3 id="vt-form-title">Add Vehicle Type</h3>
          <form onsubmit="saveVehicleType(event)" class="form-grid mt-1">
            <input type="hidden" id="vt-id">
            <div><label>Name</label><input id="vt-name" required></div>
            <div><label>Seat Capacity</label><input id="vt-seats" type="number" min="1" value="4" required></div>
            <div><label>Luggage Capacity</label><input id="vt-lug" type="number" min="0" value="2" required></div>
            <div><label>Fare Multiplier</label><input id="vt-mult" type="number" step="0.05" min="0.5" value="1.00" required></div>
            <div><label>Description</label><input id="vt-desc" placeholder="Short description"></div>
            <div class="flex" style="align-self:end;">
              <button class="btn btn-primary" type="submit">Save Type</button>
              <button class="btn btn-outline btn-sm" type="button" onclick="resetVehicleForm()">Clear</button>
            </div>
          </form>
        </div>
        <div class="card">
          <h3>Vehicle Categories</h3>
          <div class="table-wrap mt-1">
            <table>
              <thead><tr><th>Name</th><th>Seats</th><th>Luggage</th><th>Multiplier</th><th>Description</th><th>Actions</th></tr></thead>
              <tbody id="vehicles-body"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- TAB: Bookings -->
      <div id="tab-bookings" class="tab-panel hidden">
        <div class="card">
          <div class="flex between mb-1">
            <h3 style="margin:0;">Booking History &amp; Dispatch</h3>
            <div class="flex">
              <select id="bk-filter-status" onchange="renderBookingsTable()" style="width:auto;">
                <option value="">All Statuses</option>
                <option>PENDING</option><option>CONFIRMED</option><option>ON_TRIP</option><option>COMPLETED</option><option>CANCELLED</option>
              </select>
              <input id="bk-filter-q" placeholder="Search code / passenger…" oninput="renderBookingsTable()" style="max-width:220px;">
              <button class="btn btn-outline btn-sm" onclick="loadBookings()">Refresh</button>
            </div>
          </div>
          <div class="table-wrap mt-1">
            <table>
              <thead><tr><th>Code / Ref</th><th>Passenger</th><th>Route &amp; Time</th><th>Service / Driver</th><th>Fare</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody id="bookings-body"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- TAB: Peer Services -->
      <div id="tab-peers" class="tab-panel hidden">
        <div class="card mb-2">
          <h3>Add / Update External Peer Group Endpoint</h3>
          <p class="card-muted mb-1">Configure real LAN URLs for Groups 1–9 (REST JSON, REST XML, or SOAP WSDL).</p>
          <form onsubmit="savePeer(event)" class="form-grid mt-1">
            <div>
              <label>Domain</label>
              <select id="peer-domain"><option>TOUR</option><option>HOTEL</option><option>RESTAURANT</option><option>TAXI</option></select>
            </div>
            <div><label>Group Code</label><input id="peer-code" placeholder="G1" required></div>
            <div><label>Group Name</label><input id="peer-name" placeholder="Group 1 - Tour Management" required></div>
            <div><label>Base URL</label><input id="peer-url" placeholder="http://192.168.1.20/api/v1" required></div>
            <div>
              <label>Protocol</label>
              <select id="peer-proto"><option>REST_JSON</option><option>REST_XML</option><option>SOAP</option></select>
            </div>
            <div><label>Peer API Key (optional)</label><input id="peer-key"></div>
            <div style="align-self:end;"><button class="btn btn-accent" type="submit">Save Peer</button></div>
          </form>
        </div>
        <div class="card">
          <div class="flex between mb-1">
            <h3 style="margin:0;">Registered Peer Providers</h3>
            <button class="btn btn-primary btn-sm" onclick="probeAllPeers()">Probe All Peers</button>
          </div>
          <div class="table-wrap mt-1">
            <table>
              <thead><tr><th>Group</th><th>Domain</th><th>Base URL</th><th>Protocol</th><th>Health</th><th>Action</th></tr></thead>
              <tbody id="peers-body"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- TAB: My Profile -->
      <div id="tab-profile" class="tab-panel hidden">
        <div class="card" style="max-width:620px;">
          <h3>My Profile Management</h3>
          <p class="card-muted mb-1">Update your contact and professional details.</p>
          <form onsubmit="saveProviderProfile(event)" class="mt-1">
            <div class="mb-1"><label>Full Name</label><input id="pf-name" required></div>
            <div class="mb-1"><label>Email (read-only)</label><input id="pf-email" disabled></div>
            <div class="mb-1"><label>Phone</label><input id="pf-phone" placeholder="+2519..."></div>
            <div class="mb-1"><label>Professional Details</label><input id="pf-prof" placeholder="Role / license / experience"></div>
            <button class="btn btn-primary mt-1" type="submit">Save Profile</button>
          </form>
        </div>
      </div>
    </section>
  </main>

  <script src="/assets/js/app.js"></script>
  <script>
    let servicesList = [];
    let bookingsList = [];
    let peersList = [];
    let vehicleTypes = [];
    let driversList = [];

    async function renderAuthState() {
      const user = G4.getUser();
      const token = G4.getToken();
      let loggedIn = Boolean(user && token);

      if (loggedIn) {
        const check = await G4.api('/auth/profile');
        if (!check.ok) {
          G4.setToken('');
          G4.setUser(null);
          loggedIn = false;
          G4.toast('Session expired — please sign in again.', 'err');
        } else {
          const freshUser = check.json.data;
          if (!['ADMIN', 'MANAGER', 'DRIVER'].includes(freshUser.role)) {
            G4.setToken('');
            G4.setUser(null);
            loggedIn = false;
            G4.toast('Please sign in with an Admin, Manager, or Driver account for Provider Portal.', 'err');
          } else {
            G4.setUser(freshUser);
          }
        }
      }

      const activeUser = G4.getUser();
      document.getElementById('auth-view').classList.toggle('hidden', loggedIn);
      document.getElementById('app-view').classList.toggle('hidden', !loggedIn);
      document.getElementById('btn-logout').classList.toggle('hidden', !loggedIn);
      if (loggedIn && activeUser) {
        document.getElementById('user-name').textContent = activeUser.full_name;
        document.getElementById('user-meta').textContent = `${activeUser.email} · ${activeUser.professional_details || 'Taxi Operations'}`;
        document.getElementById('user-role').textContent = activeUser.role;
        document.getElementById('pf-name').value = activeUser.full_name || '';
        document.getElementById('pf-email').value = activeUser.email || '';
        document.getElementById('pf-phone').value = activeUser.phone || '';
        document.getElementById('pf-prof').value = activeUser.professional_details || '';
        loadAll();
      }
    }

    async function handleLogin(e) {
      e.preventDefault();
      const res = await G4.api('/auth/login', {
        method: 'POST',
        body: {
          email: document.getElementById('login-email').value,
          password: document.getElementById('login-pass').value,
        },
      });
      if (!res.ok) return G4.toast(res.json?.error?.message || 'Login failed', 'err');
      G4.setToken(res.json.data.token);
      G4.setUser(res.json.data.user);
      G4.toast('Signed in!');
      renderAuthState();
    }

    async function handleRegister(e) {
      e.preventDefault();
      const res = await G4.api('/auth/register', {
        method: 'POST',
        body: {
          full_name: document.getElementById('reg-name').value,
          phone: document.getElementById('reg-phone').value,
          email: document.getElementById('reg-email').value,
          password: document.getElementById('reg-pass').value,
          professional_details: document.getElementById('reg-prof').value,
          role: 'DRIVER',
        },
      });
      if (!res.ok) return G4.toast(res.json?.error?.message || 'Registration failed', 'err');
      G4.setToken(res.json.data.token);
      G4.setUser(res.json.data.user);
      G4.toast('Driver account registered!');
      renderAuthState();
    }

    async function logout() {
      await G4.api('/auth/logout', { method: 'POST' });
      G4.setToken('');
      G4.setUser(null);
      renderAuthState();
    }

    function switchTab(name) {
      document.querySelectorAll('.tab-btn').forEach(b => b.classList.toggle('active', b.dataset.tab === name));
      document.querySelectorAll('.tab-panel').forEach(p => p.classList.toggle('hidden', p.id !== 'tab-' + name));
    }

    async function loadAll() {
      await Promise.all([loadVehicles(), loadDrivers()]);
      await Promise.all([loadOverview(), loadServices(), loadBookings(), loadPeers()]);
    }

    async function loadOverview() {
      const res = await G4.api('/stats/summary');
      const grid = document.getElementById('kpi-grid');
      if (!res.ok) {
        grid.innerHTML = `<div class="card" style="grid-column:1/-1;"><p class="card-muted">Analytics summary is available to Admin &amp; Manager roles.</p></div>`;
        return;
      }
      const t = res.json.data.totals;
      const kpis = [
        ['Active Services', t.active_services],
        ['Available Drivers', `${t.available_drivers}/${t.total_drivers}`],
        ['Total Bookings', t.total_bookings],
        ['Est. Revenue (ETB)', Number(t.estimated_revenue || 0).toLocaleString()],
      ];
      grid.innerHTML = kpis.map(([l, v]) => `<div class="card"><div class="kpi-label">${G4.esc(l)}</div><div class="kpi">${G4.esc(v)}</div></div>`).join('');

      const groups = res.json.data.hits_by_group || [];
      const maxHits = Math.max(1, ...groups.map(g => Number(g.hits)));
      document.getElementById('chart-groups').innerHTML = groups.length ? groups.map(g => {
        const pct = Math.max(4, Math.round((Number(g.hits) / maxHits) * 100));
        return `<div class="mb-1">
          <div class="flex between" style="font-size:0.84rem;"><strong>${G4.esc(g.consumer_group)}</strong><span>${G4.esc(g.hits)} hits · ${G4.esc(g.avg_latency_ms)} ms</span></div>
          <div style="background:#e2e8f0;height:10px;border-radius:999px;overflow:hidden;"><div style="width:${pct}%;height:100%;background:#d97706;"></div></div>
        </div>`;
      }).join('') : '<p class="card-muted">No API logs yet.</p>';

      document.getElementById('top-services-body').innerHTML = (res.json.data.top_services || []).map(s => `
        <tr><td>${G4.esc(s.title)}</td><td>${G4.esc(s.city)}</td><td>${G4.esc(s.view_count)}</td><td><strong>${G4.esc(s.booking_count)}</strong></td></tr>
      `).join('');

      document.getElementById('status-breakdown').innerHTML = (res.json.data.bookings_by_status || []).map(st => `
        <span>${G4.statusBadge(st.status)} <strong>${G4.esc(st.count)}</strong></span>
      `).join('') || '<span class="card-muted">No bookings yet.</span>';

      document.getElementById('recent-logs-body').innerHTML = (res.json.data.recent_api_logs || []).map(l => `
        <tr>
          <td><span class="badge badge-teal">${G4.esc(l.consumer_group)}</span></td>
          <td><code>${G4.esc(l.http_method)}</code></td>
          <td><code>${G4.esc(l.endpoint)}</code></td>
          <td><span class="badge ${Number(l.response_code) < 400 ? 'badge-ok' : 'badge-danger'}">${G4.esc(l.response_code)}</span></td>
          <td>${G4.esc(l.latency_ms)} ms</td>
          <td class="card-muted">${G4.esc(l.visited_at)}</td>
        </tr>
      `).join('') || '<tr><td colspan="6" class="card-muted">No API logs yet.</td></tr>';
    }

    async function loadVehicles() {
      const res = await G4.api('/vehicle-types');
      if (!res.ok) return;
      vehicleTypes = res.json.data || [];
      const opts = vehicleTypes.map(v => `<option value="${v.id}">${G4.esc(v.name)} (${v.seat_capacity} seats, x${v.fare_multiplier})</option>`).join('');
      document.getElementById('svc-vehicle').innerHTML = opts;
      document.getElementById('drv-vehicle').innerHTML = opts;
      document.getElementById('vehicles-body').innerHTML = vehicleTypes.map(v => `
        <tr>
          <td><strong>${G4.esc(v.name)}</strong></td>
          <td>${v.seat_capacity}</td>
          <td>${v.luggage_capacity}</td>
          <td>${v.fare_multiplier}x</td>
          <td class="card-muted">${G4.esc(v.description || '')}</td>
          <td class="flex">
            <button class="btn btn-outline btn-sm" onclick="editVehicleById(${Number(v.id)})">Edit</button>
            <button class="btn btn-danger btn-sm" onclick="deleteVehicleType(${Number(v.id)})">Delete</button>
          </td>
        </tr>
      `).join('');
    }

    function editVehicleById(id) {
      const v = vehicleTypes.find(item => Number(item.id) === Number(id));
      if (!v) return;
      document.getElementById('vt-form-title').textContent = `Edit Vehicle Type #${v.id}`;
      document.getElementById('vt-id').value = v.id;
      document.getElementById('vt-name').value = v.name;
      document.getElementById('vt-seats').value = v.seat_capacity;
      document.getElementById('vt-lug').value = v.luggage_capacity;
      document.getElementById('vt-mult').value = v.fare_multiplier;
      document.getElementById('vt-desc').value = v.description || '';
    }

    function resetVehicleForm() {
      document.getElementById('vt-form-title').textContent = 'Add Vehicle Type';
      document.getElementById('vt-id').value = '';
      document.getElementById('vt-name').value = '';
      document.getElementById('vt-seats').value = '4';
      document.getElementById('vt-lug').value = '2';
      document.getElementById('vt-mult').value = '1.00';
      document.getElementById('vt-desc').value = '';
    }

    async function loadDrivers() {
      const res = await G4.api('/drivers');
      if (!res.ok) return;
      driversList = res.json.data || [];
      document.getElementById('svc-driver').innerHTML = `<option value="">— Unassigned —</option>` +
        driversList.map(d => `<option value="${d.id}">${G4.esc(d.full_name)} (${G4.esc(d.city)} · ${G4.esc(d.status)})</option>`).join('');
      document.getElementById('drivers-body').innerHTML = driversList.map(d => `
        <tr>
          <td><strong>${G4.esc(d.full_name)}</strong><br><span class="card-muted">${G4.esc(d.phone)}</span></td>
          <td>${G4.esc(d.vehicle_type_name)}<br><code>${G4.esc(d.vehicle_plate)}</code></td>
          <td>${G4.esc(d.city)}</td>
          <td><code>${G4.esc(d.license_number)}</code></td>
          <td>${G4.statusBadge(d.status)}</td>
          <td class="flex">
            <select onchange="setDriverStatus(${Number(d.id)}, this.value)" style="width:auto;">
              ${['AVAILABLE','ON_TRIP','OFFLINE','SUSPENDED'].map(st => `<option ${d.status===st?'selected':''}>${st}</option>`).join('')}
            </select>
            <button class="btn btn-outline btn-sm" onclick="editDriverById(${Number(d.id)})">Edit</button>
          </td>
        </tr>
      `).join('');
    }

    function editDriverById(id) {
      const d = driversList.find(item => Number(item.id) === Number(id));
      if (!d) return;
      document.getElementById('drv-form-title').textContent = `Edit Driver #${d.id}`;
      document.getElementById('drv-id').value = d.id;
      document.getElementById('drv-name').value = d.full_name;
      document.getElementById('drv-phone').value = d.phone;
      document.getElementById('drv-lic').value = d.license_number;
      document.getElementById('drv-plate').value = d.vehicle_plate;
      document.getElementById('drv-city').value = d.city;
      document.getElementById('drv-vehicle').value = d.vehicle_type_id;
    }

    function resetDriverForm() {
      document.getElementById('drv-form-title').textContent = 'Register New Driver';
      document.getElementById('drv-id').value = '';
      document.getElementById('drv-name').value = '';
      document.getElementById('drv-phone').value = '';
      document.getElementById('drv-lic').value = '';
      document.getElementById('drv-plate').value = '';
      document.getElementById('drv-city').value = '';
    }

    async function loadServices() {
      const res = await G4.api('/services?include_inactive=1');
      if (!res.ok) return;
      servicesList = res.json.data || [];
      renderServicesTable();
    }

    function renderServicesTable() {
      const q = (document.getElementById('svc-filter')?.value || '').trim().toLowerCase();
      const filtered = servicesList.filter(s =>
        !q || `${s.title} ${s.city} ${s.zone_route}`.toLowerCase().includes(q)
      );
      document.getElementById('services-body').innerHTML = filtered.map(s => `
        <tr style="${s.is_active == 0 ? 'opacity:0.55;' : ''}">
          <td>#${s.id}</td>
          <td><strong>${G4.esc(s.title)}</strong><br><span class="card-muted">${G4.esc(s.city)} · ${G4.esc(s.zone_route)}</span></td>
          <td>${G4.esc(s.vehicle_type_name)} (${s.seat_capacity}p)</td>
          <td>${G4.esc(s.driver_name || 'Unassigned')}</td>
          <td>${Number(s.base_fare).toFixed(0)} + ${Number(s.per_km_rate).toFixed(0)}/km</td>
          <td>${s.view_count}</td>
          <td class="flex">
            <button class="btn btn-outline btn-sm" onclick="editServiceById(${Number(s.id)})">Edit</button>
            ${s.is_active == 1 ? `<button class="btn btn-danger btn-sm" onclick="archiveService(${Number(s.id)})">Archive</button>` : '<span class="badge badge-neutral">Archived</span>'}
          </td>
        </tr>
      `).join('') || '<tr><td colspan="7" class="card-muted">No matching offerings.</td></tr>';
    }

    function editServiceById(id) {
      const s = servicesList.find(item => Number(item.id) === Number(id));
      if (s) editService(s);
    }

    function editService(s) {
      document.getElementById('svc-form-title').textContent = `Edit Offering #${s.id}`;
      document.getElementById('svc-id').value = s.id;
      document.getElementById('svc-title').value = s.title;
      document.getElementById('svc-city').value = s.city;
      document.getElementById('svc-route').value = s.zone_route;
      document.getElementById('svc-vehicle').value = s.vehicle_type_id;
      document.getElementById('svc-driver').value = s.driver_id || '';
      document.getElementById('svc-base').value = s.base_fare;
      document.getElementById('svc-km').value = s.per_km_rate;
      document.getElementById('svc-desc').value = s.description || '';
    }

    function resetServiceForm() {
      document.getElementById('svc-form-title').textContent = 'Create Taxi Service Offering';
      document.getElementById('svc-id').value = '';
      document.getElementById('svc-title').value = '';
      document.getElementById('svc-city').value = '';
      document.getElementById('svc-route').value = '';
      document.getElementById('svc-desc').value = '';
    }

    async function saveService(e) {
      e.preventDefault();
      const id = document.getElementById('svc-id').value;
      const payload = {
        title: document.getElementById('svc-title').value,
        city: document.getElementById('svc-city').value,
        zone_route: document.getElementById('svc-route').value,
        vehicle_type_id: Number(document.getElementById('svc-vehicle').value),
        driver_id: document.getElementById('svc-driver').value || null,
        base_fare: Number(document.getElementById('svc-base').value),
        per_km_rate: Number(document.getElementById('svc-km').value),
        description: document.getElementById('svc-desc').value,
      };
      const res = await G4.api(id ? `/services/${id}` : '/services', { method: id ? 'PUT' : 'POST', body: payload });
      if (!res.ok) return G4.toast(res.json?.error?.message || 'Save failed', 'err');
      G4.toast(id ? 'Service updated!' : 'Service created!');
      resetServiceForm();
      loadServices();
    }

    async function archiveService(id) {
      const res = await G4.api(`/services/${id}`, { method: 'DELETE' });
      if (!res.ok) return G4.toast(res.json?.error?.message || 'Archive failed', 'err');
      G4.toast('Service archived.');
      loadServices();
    }

    async function saveDriver(e) {
      e.preventDefault();
      const id = document.getElementById('drv-id').value;
      const res = await G4.api(id ? `/drivers/${id}` : '/drivers', {
        method: id ? 'PUT' : 'POST',
        body: {
          full_name: document.getElementById('drv-name').value,
          phone: document.getElementById('drv-phone').value,
          license_number: document.getElementById('drv-lic').value,
          vehicle_plate: document.getElementById('drv-plate').value,
          city: document.getElementById('drv-city').value,
          vehicle_type_id: Number(document.getElementById('drv-vehicle').value),
        },
      });
      if (!res.ok) return G4.toast(res.json?.error?.message || 'Could not save driver', 'err');
      G4.toast(id ? 'Driver updated!' : 'Driver registered!');
      resetDriverForm();
      loadDrivers();
    }

    async function setDriverStatus(id, status) {
      const res = await G4.api(`/drivers/${id}/status`, { method: 'PATCH', body: { status } });
      if (!res.ok) return G4.toast(res.json?.error?.message || 'Update failed', 'err');
      G4.toast('Driver status updated.');
      loadDrivers();
    }

    async function saveVehicleType(e) {
      e.preventDefault();
      const id = document.getElementById('vt-id').value;
      const res = await G4.api(id ? `/vehicle-types/${id}` : '/vehicle-types', {
        method: id ? 'PUT' : 'POST',
        body: {
          name: document.getElementById('vt-name').value,
          seat_capacity: Number(document.getElementById('vt-seats').value),
          luggage_capacity: Number(document.getElementById('vt-lug').value),
          fare_multiplier: Number(document.getElementById('vt-mult').value),
          description: document.getElementById('vt-desc').value,
        },
      });
      if (!res.ok) return G4.toast(res.json?.error?.message || 'Failed to save type', 'err');
      G4.toast(id ? 'Vehicle type updated!' : 'Vehicle type added!');
      resetVehicleForm();
      loadVehicles();
    }

    async function deleteVehicleType(id) {
      const res = await G4.api(`/vehicle-types/${id}`, { method: 'DELETE' });
      if (!res.ok) return G4.toast(res.json?.error?.message || 'Cannot delete vehicle type', 'err');
      G4.toast('Vehicle type deleted.');
      loadVehicles();
    }

    async function saveProviderProfile(e) {
      e.preventDefault();
      const res = await G4.api('/auth/profile', {
        method: 'PUT',
        body: {
          full_name: document.getElementById('pf-name').value,
          phone: document.getElementById('pf-phone').value,
          professional_details: document.getElementById('pf-prof').value,
        },
      });
      if (!res.ok) return G4.toast(res.json?.error?.message || 'Profile update failed', 'err');
      G4.setUser(res.json.data);
      document.getElementById('user-name').textContent = res.json.data.full_name;
      document.getElementById('user-meta').textContent = `${res.json.data.email} · ${res.json.data.professional_details || 'Taxi Operations'}`;
      G4.toast('Profile updated!');
    }

    async function loadBookings() {
      const res = await G4.api('/bookings');
      if (!res.ok) return;
      bookingsList = res.json.data || [];
      renderBookingsTable();
    }

    function renderBookingsTable() {
      const stFilter = (document.getElementById('bk-filter-status')?.value || '').trim();
      const q = (document.getElementById('bk-filter-q')?.value || '').trim().toLowerCase();
      const rows = bookingsList.filter(b =>
        (!stFilter || b.status === stFilter) &&
        (!q || `${b.booking_code} ${b.passenger_name} ${b.pickup_location} ${b.dropoff_location} ${b.external_ref || ''}`.toLowerCase().includes(q))
      );
      document.getElementById('bookings-body').innerHTML = rows.map(b => `
        <tr>
          <td><strong><code>${G4.esc(b.booking_code)}</code></strong><br>${b.external_ref ? `<span class="badge badge-info">${G4.esc(b.external_ref)}</span>` : ''}${b.consumer_group_code ? ` <span class="badge badge-teal">${G4.esc(b.consumer_group_code)}</span>` : ''}</td>
          <td>${G4.esc(b.passenger_name)}<br><span class="card-muted">${G4.esc(b.passenger_phone)}</span></td>
          <td>${G4.esc(b.pickup_location)} → ${G4.esc(b.dropoff_location)}<br><span class="card-muted">${G4.esc(b.pickup_datetime)}</span></td>
          <td>${G4.esc(b.service_title)}<br><span class="card-muted">${G4.esc(b.driver_name || 'N/A')}</span></td>
          <td><strong>${Number(b.estimated_fare).toFixed(2)} ETB</strong></td>
          <td>${G4.statusBadge(b.status)}</td>
          <td>
            <select onchange="setBookingStatus('${G4.esc(b.booking_code)}', this.value)" style="width:auto;">
              ${['PENDING','CONFIRMED','ON_TRIP','COMPLETED','CANCELLED'].map(st => `<option ${b.status===st?'selected':''}>${st}</option>`).join('')}
            </select>
          </td>
        </tr>
      `).join('') || '<tr><td colspan="7" class="card-muted">No matching bookings.</td></tr>';
    }

    async function setBookingStatus(code, status) {
      const res = await G4.api(`/bookings/${encodeURIComponent(code)}/status`, { method: 'PATCH', body: { status } });
      if (!res.ok) return G4.toast(res.json?.error?.message || 'Status update failed', 'err');
      G4.toast(`Booking ${code} -> ${status}`);
      loadBookings();
      loadDrivers();
    }

    async function loadPeers() {
      const res = await G4.api('/consumer/peers');
      if (!res.ok) return;
      peersList = res.json.data || [];
      document.getElementById('peers-body').innerHTML = peersList.map(p => `
        <tr>
          <td><strong>${G4.esc(p.group_code)}</strong><br><span class="card-muted">${G4.esc(p.group_name)}</span></td>
          <td><span class="badge badge-teal">${G4.esc(p.domain)}</span></td>
          <td><code>${G4.esc(p.base_url)}</code></td>
          <td>${G4.esc(p.protocol)}</td>
          <td>${G4.statusBadge(p.last_health_status)}</td>
          <td><button class="btn btn-outline btn-sm" onclick="probePeer(${p.id})">Check Health</button></td>
        </tr>
      `).join('');
    }

    async function probeAllPeers() {
      if (!peersList.length) return;
      G4.toast(`Probing ${peersList.length} peer endpoints…`);
      await Promise.all(peersList.map(p => G4.api(`/consumer/peers/${p.id}/health`, { method: 'POST' })));
      await loadPeers();
      G4.toast('All peer health checks completed!');
    }

    async function savePeer(e) {
      e.preventDefault();
      const res = await G4.api('/consumer/peers', {
        method: 'POST',
        body: {
          domain: document.getElementById('peer-domain').value,
          group_code: document.getElementById('peer-code').value,
          group_name: document.getElementById('peer-name').value,
          base_url: document.getElementById('peer-url').value,
          protocol: document.getElementById('peer-proto').value,
          api_key: document.getElementById('peer-key').value,
        },
      });
      if (!res.ok) return G4.toast(res.json?.error?.message || 'Save failed', 'err');
      G4.toast('Peer endpoint saved!');
      loadPeers();
    }

    async function probePeer(id) {
      G4.toast('Probing peer health…');
      const res = await G4.api(`/consumer/peers/${id}/health`, { method: 'POST' });
      if (res.ok) {
        const d = res.json.data;
        G4.toast(`${d.group_code}: ${d.status} (${d.latency_ms} ms)`, d.ok ? 'ok' : 'err');
      }
      loadPeers();
    }

    renderAuthState();
  </script>
</body>
</html>
