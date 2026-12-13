import { state } from './state.js';
import { toast } from '../components/ui.js';

const API = window.CLUB_APP?.api || 'api.php';

export async function get(action, params = {}) {
  const qs = new URLSearchParams({ action, ...params });
  const res = await fetch(`${API}?${qs.toString()}`, {
    credentials: 'same-origin',
    headers: { Accept: 'application/json' },
  });
  const json = await res.json().catch(() => ({ ok: false, message: 'Réponse serveur illisible.' }));
  if (!res.ok || !json.ok) {
    throw new Error(json.message || 'Une erreur est survenue.');
  }
  if (json.csrf) {
    state.csrf = json.csrf;
  }
  return json;
}

export async function post(action, data = {}, multipart = false) {
  const headers = {
    'X-CSRF-Token': state.csrf,
    Accept: 'application/json',
  };
  const options = { method: 'POST', credentials: 'same-origin', headers };

  if (multipart) {
    options.body = data;
  } else {
    headers['Content-Type'] = 'application/json';
    options.body = JSON.stringify(data);
  }

  const res = await fetch(`${API}?action=${encodeURIComponent(action)}`, options);
  const json = await res.json().catch(() => ({ ok: false, message: 'Réponse serveur illisible.' }));
  if (json.csrf) {
    state.csrf = json.csrf;
  }
  if (!res.ok || !json.ok) {
    const err = new Error(json.message || 'Une erreur est survenue.');
    err.data = json;
    throw err;
  }
  return json;
}

export async function safeGet(action, params = {}) {
  try {
    return await get(action, params);
  } catch (error) {
    toast(error.message, 'error');
    return null;
  }
}
