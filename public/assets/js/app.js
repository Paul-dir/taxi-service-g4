/**
 * Group 4 — Taxi Service Management
 * Shared Vanilla JS Helpers (No Framework)
 */
const G4 = (() => {
  const API_BASE = '/api/v1';

  function esc(value) {
    return String(value ?? '').replace(/[&<>"']/g, (ch) => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;',
    }[ch]));
  }

  function getToken(scope = 'g4_token') {
    return localStorage.getItem(scope) || '';
  }

  function setToken(token, scope = 'g4_token') {
    if (token) localStorage.setItem(scope, token);
    else localStorage.removeItem(scope);
  }

  function getUser(scope = 'g4_user') {
    try {
      return JSON.parse(localStorage.getItem(scope) || 'null');
    } catch {
      return null;
    }
  }

  function setUser(user, scope = 'g4_user') {
    if (user) localStorage.setItem(scope, JSON.stringify(user));
    else localStorage.removeItem(scope);
  }

  async function api(path, options = {}, tokenScope = 'g4_token') {
    const headers = {
      'Accept': 'application/json',
      'X-Consumer-Group': tokenScope === 'tourist_token' ? 'TOURIST-UI' : 'PROVIDER-UI',
      ...(options.headers || {}),
    };

    const token = getToken(tokenScope);
    if (token && !headers.Authorization) {
      headers.Authorization = 'Bearer ' + token;
    }

    let body = options.body;
    if (body && typeof body === 'object' && !(body instanceof FormData)) {
      headers['Content-Type'] = 'application/json';
      body = JSON.stringify(body);
    }

    const res = await fetch(API_BASE + path, {
      method: options.method || 'GET',
      headers,
      body,
    });

    const text = await res.text();
    let json = null;
    try {
      json = text ? JSON.parse(text) : null;
    } catch {
      json = { success: false, error: { message: text.slice(0, 240) || 'Invalid response' } };
    }

    return { ok: res.ok, status: res.status, json, raw: text };
  }

  function toast(message, type = 'ok') {
    let box = document.getElementById('toast-box');
    if (!box) {
      box = document.createElement('div');
      box.id = 'toast-box';
      box.className = 'toast-box';
      document.body.appendChild(box);
    }
    const el = document.createElement('div');
    el.className = 'toast ' + type;
    el.textContent = message;
    box.appendChild(el);
    setTimeout(() => el.remove(), 4000);
  }

  function statusBadge(status) {
    const s = String(status || '').toUpperCase();
    const map = {
      AVAILABLE: 'badge-ok',
      ONLINE: 'badge-ok',
      CONFIRMED: 'badge-ok',
      COMPLETED: 'badge-info',
      PENDING: 'badge-warn',
      ON_TRIP: 'badge-warn',
      OFFLINE: 'badge-neutral',
      UNKNOWN: 'badge-neutral',
      CANCELLED: 'badge-danger',
      SUSPENDED: 'badge-danger',
      TIMEOUT: 'badge-danger',
      FAILED: 'badge-danger',
    };
    return `<span class="badge ${map[s] || 'badge-neutral'}">${esc(s || 'N/A')}</span>`;
  }

  return { API_BASE, esc, getToken, setToken, getUser, setUser, api, toast, statusBadge };
})();
