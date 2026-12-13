import { safeGet } from '../core/api.js';
import { ROLE_LABELS, state } from '../core/state.js';
import { esc, frDate, initials, materialIcon } from '../core/formatters.js';
import { empty, field, pageTitle, pill } from '../components/ui.js';

export function renderPasswordMarkup() {
  return `
    <form class="card" data-form="change-password">
      <h2 style="margin:0 0 16px">Changer le mot de passe</h2>
      <div class="form-grid">
        ${field('Mot de passe actuel', 'current_password', 'password', 'Mot de passe actuel')}
        ${field('Nouveau mot de passe', 'new_password', 'password', '8 caractères minimum')}
        ${field('Confirmation', 'confirm_password', 'password', 'Répète le nouveau mot de passe')}
      </div>
      <p class="muted small">Utilise au moins 8 caractères, avec une lettre et un chiffre.</p>
      <button class="btn btn-primary" type="submit">Enregistrer le nouveau mot de passe</button>
    </form>
  `;
}

export function renderPassword(box, title) {
  box.innerHTML = `
    ${pageTitle(title, 'Modifie le mot de passe utilisé pour accéder à la plateforme.')}
    ${renderPasswordMarkup()}
  `;
}

export function renderProfile(box) {
  const user = state.user;
  const heading = user.role === 'admin' ? 'Mon profil AEI' : 'Mon profil étudiant';

  box.innerHTML = `
    ${pageTitle(heading, 'Gère tes informations personnelles et la sécurité de ton compte.')}
    <div class="profile-grid">
      <section class="card profile-side">
        <div class="avatar">${esc(initials(user.full_name))}</div>
        <h3>${esc(user.full_name)}</h3>
        <p>${esc(user.email)}</p>
        ${pill(user.account_status)}
        <div style="margin-top:18px" class="small muted">${esc(ROLE_LABELS[user.role])}</div>
      </section>
      <div class="stack">
        <form class="card" data-form="profile-update">
          <h2 style="margin:0 0 18px">Coordonnées</h2>
          ${field('Nom complet', 'full_name', 'text', user.full_name)}
          ${user.role === 'student' ? field('Téléphone', 'phone', 'tel', user.phone || '', false) : ''}
          <div class="field">
            <label>Adresse e-mail institutionnelle</label>
            <input value="${esc(user.email)}" disabled>
          </div>
          ${user.role === 'student' ? `
            <div class="field">
              <label>Code Massar / CNE</label>
              <input value="${esc(user.student_code || '')}" disabled>
            </div>
          ` : ''}
          <button class="btn btn-primary" type="submit">Enregistrer</button>
        </form>
        ${renderPasswordMarkup()}
      </div>
    </div>
  `;
}

export async function renderNotifications(box) {
  const data = await safeGet('notifications');
  if (!data) return;

  const unreadCount = data.notifications.filter((n) => !Number(n.is_read)).length;
  state.unreadNotifications = unreadCount;
  const dot = document.querySelector('.notification-dot');
  if (dot) {
    dot.classList.toggle('hidden', unreadCount === 0);
  }

  const listMarkup = data.notifications.length
    ? data.notifications.map((n) => `
        <div class="notification-item">
          <div class="notification-mark">
            ${materialIcon(n.type === 'success' ? 'check_circle' : n.type === 'warning' ? 'schedule' : 'notifications')}
          </div>
          <div style="flex:1">
            <b>${esc(n.title)}</b>
            ${!Number(n.is_read) ? '<span class="pill primary" style="margin-left:7px">Nouveau</span>' : ''}
            <p>${esc(n.message)}</p>
            <small>${frDate(n.created_at, { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' })}</small>
          </div>
          ${!Number(n.is_read) ? `<button class="btn btn-light btn-sm" type="button" data-action="mark-read" data-id="${n.id}">Marquer lu</button>` : ''}
        </div>
      `).join('')
    : empty('Aucune notification');

  box.innerHTML = `
    ${pageTitle(
      'Notifications & Demandes',
      'Retrouve les dernières actualités concernant ton espace.',
      '<button class="btn btn-outline btn-sm" type="button" data-action="mark-all-read">Tout marquer comme lu</button>'
    )}
    <div class="card">${listMarkup}</div>
  `;
}
