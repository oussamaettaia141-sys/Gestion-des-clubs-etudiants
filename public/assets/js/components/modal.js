import { state } from '../core/state.js';
import { esc } from '../core/formatters.js';
import { field, selectField } from './ui.js';

export function closeModal() {
  document.getElementById('active-modal')?.remove();
  state.modal = null;
}

export function showModal(title, body) {
  closeModal();
  const wrap = document.createElement('div');
  wrap.className = 'modal-backdrop';
  wrap.id = 'active-modal';
  wrap.innerHTML = `
    <section class="modal" role="dialog" aria-modal="true" aria-label="${esc(title)}">
      <div class="modal-head">
        <h2>${title}</h2>
        <button class="btn-icon" data-action="close-modal" type="button" aria-label="Fermer">×</button>
      </div>
      ${body}
    </section>
  `;
  document.body.append(wrap);
  state.modal = wrap;
}

export function openClubModal() {
  showModal(
    'Créer un club & compte Club',
    `<form data-form="create-club" enctype="multipart/form-data">
      <div class="form-grid">
        ${field('Nom du club', 'name', 'text', 'Nom officiel')}
        ${field('E-mail du compte Club', 'email', 'email', 'club@ucd.ac.ma')}
        ${field('Mot de passe initial', 'password', 'password', '8 caractères minimum')}
        ${selectField('Catégorie', 'category', [
          ['Technologie & IA', 'Technologie & IA'],
          ['Entrepreneuriat', 'Entrepreneuriat'],
          ['Solidaire & Social', 'Solidaire & Social'],
          ['Culture & Arts', 'Culture & Arts'],
          ['Sport', 'Sport'],
          ['Autre', 'Autre'],
        ])}
        ${field('Filière', 'faculty', 'text', 'Filière ENSAJ', false)}
        ${field('Logo du club', 'logo', 'file', '', false, 'accept="image/png,image/jpeg,image/webp"')}
        <div class="field full">
          <label for="club-desc-modal">Description & objectifs</label>
          <textarea id="club-desc-modal" name="description" placeholder="Présentation du club…"></textarea>
        </div>
      </div>
      <div class="alert info">Seul le compte administrateur AEI peut créer un compte Club.</div>
      <div style="display:flex;justify-content:flex-end;gap:8px">
        <button type="button" class="btn btn-light" data-action="close-modal">Annuler</button>
        <button type="submit" class="btn btn-primary">Créer le compte</button>
      </div>
    </form>`
  );
}

export function openMembershipModal(clubId) {
  showModal(
    'Demande d’adhésion',
    `<form data-form="membership-request">
      <input type="hidden" name="club_id" value="${clubId}">
      <div class="field">
        <label for="membership-pole">Pôle souhaité</label>
        <select id="membership-pole" name="pole">
          <option value="">Sélectionner un pôle (facultatif)</option>
          <option>Systèmes embarqués</option>
          <option>IA & Vision</option>
          <option>Conception mécanique</option>
          <option>Compétitions & Drones</option>
          <option>Communication</option>
          <option>Organisation</option>
        </select>
      </div>
      <div class="field">
        <label for="membership-motivation">Motivation rapide</label>
        <textarea id="membership-motivation" name="motivation" placeholder="Pourquoi souhaites-tu rejoindre ce club ?"></textarea>
      </div>
      <div class="alert info">Ta demande sera transmise au compte Club pour examen.</div>
      <div style="display:flex;justify-content:flex-end;gap:8px">
        <button class="btn btn-light" type="button" data-action="close-modal">Fermer</button>
        <button class="btn btn-primary" type="submit">Envoyer ma demande</button>
      </div>
    </form>`
  );
}

export function openDecisionModal({ title, description, endpoint, id, status, submitLabel }) {
  showModal(
    title,
    `<form data-form="review-decision">
      <input type="hidden" name="endpoint" value="${esc(endpoint)}">
      <input type="hidden" name="id" value="${Number(id)}">
      <input type="hidden" name="status" value="${esc(status)}">
      <p class="muted small" style="margin-top:0">${esc(description)}</p>
      <div class="field">
        <label for="decision-note">Motif (facultatif)</label>
        <textarea id="decision-note" name="note" placeholder="Précise un motif si nécessaire…"></textarea>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:8px">
        <button class="btn btn-light" type="button" data-action="close-modal">Annuler</button>
        <button class="btn btn-danger" type="submit">${esc(submitLabel || 'Confirmer')}</button>
      </div>
    </form>`
  );
}
