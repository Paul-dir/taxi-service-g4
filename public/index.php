<?php
declare(strict_types=1);
/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: public/index.php
 */

?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Group 4 — Taxi Service Management System</title>
  <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
  <header class="topbar">
    <div class="brand">
      <span class="brand-badge">GROUP 4</span>
      <span>Taxi Service Management System</span>
    </div>
    <nav class="nav-links">
      <a href="/" class="active">Overview</a>
      <a href="/provider/">Provider Portal</a>
      <a href="/docs/">API Docs &amp; Tester</a>
      <a href="/tourist/">Tourist Testing Page</a>
    </nav>
  </header>

  <main class="container">
    <section class="hero">
      <div class="flex between mb-1">
        <span class="badge badge-warn">Haramaya University · SEng 4121 Web Services</span>
        <span id="health-pill" class="badge badge-neutral">Checking API health…</span>
      </div>
      <h1>Reliable Taxi Web Services — Built for Cross-Group Integration</h1>
      <p>
        Group 4's independent <strong>Plain PHP 8 OOP + MySQL RESTful</strong> platform competing with Group 8.
        Exposes clean JSON &amp; XML APIs for Tour, Hotel, and Restaurant groups while actively consuming their
        services inside our standalone Tourist Testing Web Page.
      </p>
      <div class="flex">
        <a href="/provider/" class="btn btn-primary">Open Provider Portal</a>
        <a href="/tourist/" class="btn btn-accent">Launch Tourist Testing Page</a>
        <a href="/docs/" class="btn btn-outline">Interactive API Docs</a>
        <a href="/soap/server.php?wsdl" class="btn btn-outline">SOAP WSDL</a>
      </div>
    </section>

    <section class="grid grid-3 mb-2">
      <article class="card">
        <h3>1. Provider Management Portal</h3>
        <p class="card-muted">
          Role-based dashboard (Admin, Manager, Driver) for managing Taxi Services, Vehicle Types,
          Drivers, Bookings lifecycle, Visitor Analytics, and Peer Group URLs with live health probes.
        </p>
        <div class="mt-2"><a href="/provider/" class="btn btn-dark btn-sm">Go to /provider/ →</a></div>
      </article>
      <article class="card">
        <h3>2. Interactive API Docs (G4 Edge)</h3>
        <p class="card-muted">
          Why peer groups choose Group 4 over Group 8: zero-friction REST docs, dual JSON / XML output
          (<code>?format=xml</code>), live endpoint tester, CORS enabled, and copy-ready cURL examples.
        </p>
        <div class="mt-2"><a href="/docs/" class="btn btn-primary btn-sm">Go to /docs/ →</a></div>
      </article>
      <article class="card">
        <h3>3. Separate Tourist Testing Page</h3>
        <p class="card-muted">
          Dedicated tourist experience fulfilling every project testing requirement: Auth, Browse Places,
          Search Services across G1–G9, Book Tours, Hotels, Restaurants, and Order Taxis.
        </p>
        <div class="mt-2"><a href="/tourist/" class="btn btn-accent btn-sm">Go to /tourist/ →</a></div>
      </article>
    </section>

    <section class="card">
      <h2>Inter-Group Ecosystem Matrix</h2>
      <p class="card-muted mb-1">Provider &amp; Consumer integration map from the Course Project Specification.</p>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Domain</th>
              <th>Assigned Provider Groups</th>
              <th>Group 4 Role</th>
              <th>Supported Protocols</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td><strong>Taxi Service Management</strong></td>
              <td><strong>Group 4 (Us)</strong> · Group 8 (Competitor)</td>
              <td><span class="badge badge-warn">Service Provider + Self/Failover Consumer</span></td>
              <td>REST JSON · REST XML · SOAP Ready</td>
            </tr>
            <tr>
              <td><strong>Tour Management / Guide</strong></td>
              <td>Group 1 · Group 5 · Group 9</td>
              <td><span class="badge badge-teal">Service Consumer</span></td>
              <td>REST JSON / XML / SOAP Bridge</td>
            </tr>
            <tr>
              <td><strong>Hotel Management</strong></td>
              <td>Group 2 · Group 6</td>
              <td><span class="badge badge-teal">Service Consumer</span></td>
              <td>REST JSON / XML / SOAP Bridge</td>
            </tr>
            <tr>
              <td><strong>Restaurant Management</strong></td>
              <td>Group 3 · Group 7</td>
              <td><span class="badge badge-teal">Service Consumer</span></td>
              <td>REST JSON / XML / SOAP Bridge</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </main>

  <footer class="footer">
    Group 4: Pawulos Diriba · Sinishaw Bezabih · Yoseph Tadesse · Marta Tesema · Eden Sahlie — Plain PHP OOP · No Framework
  </footer>

  <script src="/assets/js/app.js"></script>
  <script>
    (async () => {
      const pill = document.getElementById('health-pill');
      try {
        const res = await G4.api('/health');
        if (res.ok && res.json?.data?.database === 'connected') {
          pill.className = 'badge badge-ok';
          pill.textContent = `● API Online · DB Connected · v${res.json.data.version}`;
        } else {
          pill.className = 'badge badge-warn';
          pill.textContent = '● API Running · Import schema.sql to connect DB';
        }
      } catch {
        pill.className = 'badge badge-danger';
        pill.textContent = '● API Unreachable';
      }
    })();
  </script>
</body>
</html>
