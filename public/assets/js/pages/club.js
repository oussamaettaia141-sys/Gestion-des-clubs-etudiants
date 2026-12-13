import { safeGet } from '../core/api.js';
import { state } from '../core/state.js';
import { esc, frDate, initials, materialIcon } from '../core/formatters.js';
import { empty, field, image, pageTitle, pill, selectField, stat } from '../components/ui.js';
import { renderNotifications, renderPassword } from './shared.js';

export function poleRow(name = '', description = '') {
  return `
    <div class="card-flat pole-row" style="margin-bottom:10px">
      <div class="form-grid">
        <div class="field">
          <label>Nom du pôle</label>
          <input name="pole_name[]" value="${esc(name)}" placeholder="Ex. IA & Vision">
        </div>
        <div class="field">
          <label>Description du pôle</label>
          <input name="pole_description[]" value="${esc(description)}" placeholder="Missions et activités">
        </div>
      </div>
      <div style="display:flex;justify-content:flex-end">
        <button type="button" class="btn btn-light btn-sm" data-action="remove-field-row">Supprimer ce pôle</button>
      </div>
    </div>
  `;
}

export function boardRow(name = '', title = '', email = '') {
  return `
    <div class="card-flat board-row" style="margin-bottom:10px">
      <div class="form-grid">
        <div class="field">
          <label>Nom complet</label>
          <input name="board_name[]" value="${esc(name)}" placeholder="Nom du membre">
        </div>
        <div class="field">
          <label>Fonction au bureau</label>
          <input name="board_title[]" value="${esc(title)}" placeholder="Président, Secrétaire…">
        </div>
        <div class="field full">
          <label>E-mail (facultatif)</label>
          <input type="email" name="board_email[]" value="${esc(email)}" placeholder="contact@ucd.ac.ma">
        </div>
      </div>
      <div style="display:flex;justify-content:flex-end">
        <button type="button" class="btn btn-light btn-sm" data-action="remove-field-row">Supprimer ce membre</button>
      </div>
    </div>
  `;
}

export async function bindClub(route) {
  const box = document.getElementById('page-content');

  if (route.page === 'dashboard') {
    const data = await safeGet('dashboard');
    if (!data) return;

    const membershipRows = data.memberships.length
      ? data.memberships.map((m) => `
          <div class="list-row">
            <div class="avatar">${esc(initials(m.full_name))}</div>
            <div class="list-row-main">
              <b>${esc(m.full_name)}</b>
              <small>${esc(m.student_code || '')} · ${esc(m.email)}</small>
            </div>
            <div class="table-actions">
              <button class="btn btn-success btn-sm" type="button" data-action="review-membership" data-id="${m.id}" data-status="accepted">Accepter</button>
              <button class="btn btn-danger btn-sm" type="button" data-action="review-membership" data-id="${m.id}" data-status="refused">Refuser</button>
            </div>
          </div>
        `).join('')
      : empty('Aucune demande en attente');

    const eventRows = data.events.length
      ? data.events.map((ev) => `
          <div class="list-row">
            <div class="stat-icon">${materialIcon('event')}</div>
            <div class="list-row-main">
              <b>${esc(ev.title)}</b>
              <small>${frDate(ev.event_date)}</small>
            </div>
            ${pill(ev.status)}
          </div>
        `).join('')
      : empty('Aucun événement créé');

    box.innerHTML = `
      <div class="welcome-banner">
        <div>
          <div class="eyebrow">Espace Club</div>
          <h1>${esc(data.club.name)}</h1>
          <p>Gère les membres, anime ton club et propose tes prochains événements à l’AEI.</p>
        </div>
        ${image(data.club.logo_path, 'welcome-mark', data.club.name)}
      </div>
      <div class="stats-grid section">
        ${stat('Membres actifs', data.stats.members, '♙')}
        ${stat('Adhésions en attente', data.stats.pending_memberships, '◷')}
        ${stat('Événements du club', data.stats.events, '▣')}
        ${stat('Participants inscrits', data.stats.participants, '✓')}
      </div>
      <div class="content-grid">
        <section class="card">
          <div class="section-head">
            <div><h2>Demandes d’adhésion</h2><p>Les étudiants qui souhaitent rejoindre le club.</p></div>
            <a class="link" href="#club/members">Tout voir →</a>
          </div>
          ${membershipRows}
        </section>
        <section class="card">
          <div class="section-head">
            <div><h2>Suivi des événements</h2><p>État des propositions et rencontres.</p></div>
            <a class="link" href="#club/events">Voir tout →</a>
          </div>
          ${eventRows}
        </section>
      </div>
    `;
    return;
  }

  if (route.page === 'profile') {
    const data = await safeGet('club-profile-data');
    if (!data) return;

    const club = data.club;
    state.club = club;

    const poleRows = (club.poles || []).length
      ? club.poles.map((p) => poleRow(p.name, p.description)).join('')
      : poleRow();
    const boardRows = (club.board_members || []).length
      ? club.board_members.map((m) => boardRow(m.full_name, m.title, m.email)).join('')
      : boardRow();

    const categories = [
      'Technologie & IA',
      'Entrepreneuriat',
      'Solidaire & Social',
      'Culture & Arts',
      'Sport',
      'Autre',
    ];

    box.innerHTML = `
      ${pageTitle('Profil & informations du club', 'Présente ton club à la communauté étudiante.')}
      <form class="card" data-form="club-profile" enctype="multipart/form-data">
        <div class="section-head">
          <div><h2>Identité & visuel</h2><p>Informations visibles sur la fiche publique.</p></div>
        </div>
        <div class="form-grid">
          <div class="field">
            <label for="club-name">Nom officiel du club *</label>
            <input id="club-name" name="name" value="${esc(club.name || '')}" required>
          </div>
          <div class="field">
            <label for="club-category">Catégorie *</label>
            <select id="club-category" name="category">
              ${categories.map((cat) => `<option ${club.category === cat ? 'selected' : ''}>${esc(cat)}</option>`).join('')}
            </select>
          </div>
          <div class="field">
            <label for="club-faculty">Filière</label>
            <input id="club-faculty" name="faculty" value="${esc(club.faculty || '')}" placeholder="Filière ENSAJ">
          </div>
          <div class="field">
            <label for="club-year">Année de fondation</label>
            <input id="club-year" type="number" name="founding_year" value="${esc(club.founding_year || '')}" min="1900" max="2100">
          </div>
          <div class="field">
            <label for="club-contact-email">E-mail de contact officiel</label>
            <input id="club-contact-email" type="email" name="contact_email" value="${esc(club.contact_email || '')}">
          </div>
          <div class="field">
            <label for="club-contact-phone">Téléphone de contact</label>
            <input id="club-contact-phone" type="tel" name="contact_phone" value="${esc(club.contact_phone || '')}">
          </div>
          ${field('Changer le logo', 'logo', 'file', '', false, 'accept="image/png,image/jpeg,image/webp"')}
          ${field('Changer la couverture', 'cover', 'file', '', false, 'accept="image/png,image/jpeg,image/webp"')}
          <div class="field full">
            <label for="club-description">Présentation complète du club</label>
            <textarea id="club-description" name="description" rows="4">${esc(club.description || '')}</textarea>
          </div>
          <div class="field full">
            <label for="club-objectives">Objectifs & activités</label>
            <textarea id="club-objectives" name="objectives" rows="3">${esc(club.objectives || '')}</textarea>
          </div>
          <div class="field full">
            <label for="club-awards">Trophées ENSAJ obtenus</label>
            <textarea id="club-awards" name="awards" rows="2" placeholder="Liste les distinctions et trophées obtenus">${esc(club.awards || '')}</textarea>
          </div>
        </div>

        <hr style="border:0;border-top:1px solid var(--line);margin:20px 0">
        <div class="section-head">
          <div><h2>Pôles & activités</h2><p>Présente les différentes équipes et leurs missions.</p></div>
          <button type="button" class="btn btn-outline btn-sm" data-action="add-pole">＋ Ajouter un pôle</button>
        </div>
        <div id="club-poles">${poleRows}</div>

        <hr style="border:0;border-top:1px solid var(--line);margin:20px 0">
        <div class="section-head">
          <div><h2>Bureau exécutif</h2><p>Les membres du bureau et leurs fonctions officielles.</p></div>
          <button type="button" class="btn btn-outline btn-sm" data-action="add-board">＋ Ajouter un membre</button>
        </div>
        <div id="club-board">${boardRows}</div>

        <div style="display:flex;justify-content:flex-end;margin-top:24px">
          <button class="btn btn-primary" type="submit">Enregistrer et publier</button>
        </div>
      </form>
    `;
    return;
  }

  if (route.page === 'members') {
    const data = await safeGet('memberships');
    if (!data) return;

    const filter = state.filters.members || 'all';
    const list = filter === 'all' ? data.memberships : data.memberships.filter((m) => m.status === filter);
    const tabs = [
      ['all', 'Tous'],
      ['pending', 'En attente'],
      ['accepted', 'Accepté'],
      ['refused', 'Refusé'],
    ].map(([val, label]) =>
      `<button class="tab ${filter === val ? 'active' : ''}" type="button" data-action="filter-members" data-status="${val}">${label}</button>`
    ).join('');

    box.innerHTML = `
      ${pageTitle('Membres & Adhésions', 'Traiter les candidatures et consulter les membres du club.')}
      <div class="toolbar">
        <div class="tabs">${tabs}</div>
        <span class="muted small">${list.length} résultat(s)</span>
      </div>
      ${list.length ? `
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>Étudiant</th><th>Code étudiant</th><th>Filière / Niveau</th><th>Pôle souhaité</th><th>Date</th><th>Statut</th><th>Actions</th></tr>
            </thead>
            <tbody>
              ${list.map((m) => `
                <tr>
                  <td><div class="table-title">${esc(m.full_name)}</div><div class="table-sub">${esc(m.email)}</div></td>
                  <td class="mono">${esc(m.student_code || '—')}</td>
                  <td>${esc(m.faculty || '—')}<div class="table-sub">${esc(m.study_year || '')}</div></td>
                  <td>${esc(m.desired_pole || '—')}</td>
                  <td>${frDate(m.created_at)}</td>
                  <td>${pill(m.status)}</td>
                  <td>
                    ${m.status === 'pending'
                      ? `<div class="table-actions">
                          <button class="btn btn-success btn-sm" type="button" data-action="review-membership" data-id="${m.id}" data-status="accepted">Accepter</button>
                          <button class="btn btn-danger btn-sm" type="button" data-action="review-membership" data-id="${m.id}" data-status="refused">Refuser</button>
                        </div>`
                      : '—'}
                  </td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      ` : empty('Aucun membre dans cette catégorie')}
    `;
    return;
  }

  if (route.page === 'events') {
    const data = await safeGet('events');
    if (!data) return;

    box.innerHTML = `
      ${pageTitle('Événements du club', 'Créer des événements et suivre leur validation par l’AEI.', '<a class="btn btn-primary" href="#club/create-event">＋ Créer un événement</a>')}
      ${data.events.length ? `
        <div class="table-wrap">
          <table>
            <thead><tr><th>Événement</th><th>Date & lieu</th><th>Capacité</th><th>Inscriptions</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
              ${data.events.map((ev) => `
                <tr>
                  <td><div class="table-title">${esc(ev.title)}</div><div class="table-sub">${esc(ev.category)}</div></td>
                  <td>${frDate(ev.event_date)}<div class="table-sub">${esc(ev.location)}</div></td>
                  <td>${ev.capacity}</td>
                  <td>${ev.registered_count || 0}</td>
                  <td>${pill(ev.status)}</td>
                  <td><button class="btn btn-outline btn-sm" type="button" data-action="show-participants" data-id="${ev.id}">Participants</button></td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      ` : empty('Aucun événement', 'Crée ton premier événement puis soumets-le à l’AEI pour validation.')}
    `;
    return;
  }

  if (route.page === 'create-event') {
    box.innerHTML = `
      ${pageTitle('Créer un événement', 'Complète la fiche de ton événement puis enregistre-la ou soumets-la à l’AEI.')}
      <form class="card" data-form="create-event" enctype="multipart/form-data">
        <div class="section-head">
          <div><h2>Affiche & présentation</h2><p>Les informations visibles dans le catalogue étudiant.</p></div>
        </div>
        <div class="form-grid">
          ${field('Titre de l’événement', 'title', 'text', 'Ex. Atelier Arduino & IoT')}
          ${selectField('Format / catégorie', 'category', [
            ['Atelier technique', 'Atelier technique'],
            ['Conférence', 'Conférence'],
            ['Compétition / Hackathon', 'Compétition / Hackathon'],
            ['Action solidaire', 'Action solidaire'],
            ['Autre', 'Autre'],
          ])}
          <div class="field full">
            <label for="ev-desc">Description détaillée *</label>
            <textarea id="ev-desc" name="description" required placeholder="Présente le contenu et les objectifs de l’événement…"></textarea>
          </div>
          <div class="field full">
            <label for="ev-prereq">Prérequis & matériel</label>
            <textarea id="ev-prereq" name="prerequisites" placeholder="Prérequis, matériel à apporter…"></textarea>
          </div>
          ${field('Affiche de l’événement', 'poster', 'file', '', false, 'accept="image/png,image/jpeg,image/webp"')}
        </div>

        <hr style="border:0;border-top:1px solid var(--line);margin:18px 0">
        <div class="section-head">
          <div><h2>Date, lieu & inscriptions</h2><p>Organisation et capacité d’accueil.</p></div>
        </div>
        <div class="form-grid">
          ${field('Date', 'event_date', 'date', '')}
          ${field('Heure de début', 'start_time', 'time', '')}
          ${field('Heure de fin', 'end_time', 'time', '')}
          ${field('Salle / Lieu demandé', 'location', 'text', 'Laboratoire ENSAJ')}
          ${field('Capacité (places)', 'capacity', 'number', '30', true, 'min="1" max="1000" value="30"')}
          ${selectField('Public autorisé', 'audience', [
            ['all_students', 'Tous les étudiants ENSAJ'],
            ['club_members', 'Membres du club uniquement'],
          ])}
          <div class="field full">
            <label><input type="checkbox" name="certificate_enabled" value="1" style="width:auto;margin-right:7px">Délivrer une attestation de participation aux présents</label>
          </div>
        </div>

        <hr style="border:0;border-top:1px solid var(--line);margin:18px 0">
        <div class="section-head">
          <div><h2>Programme de la séance</h2><p>Tu pourras détailler les étapes dans le programme.</p></div>
        </div>
        <div id="program-steps">
          <div class="form-grid program-step">
            ${field('Étape 1', 'program_title[]', 'text', 'Accueil et introduction', false)}
            ${field('Heure', 'program_time[]', 'time', '', false)}
          </div>
        </div>
        <button type="button" class="btn btn-outline btn-sm" data-action="add-program-step">＋ Ajouter une étape</button>

        <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:25px;flex-wrap:wrap">
          <button type="submit" name="submit" value="draft" class="btn btn-light" data-submit-mode="draft">Enregistrer le brouillon</button>
          <button type="submit" name="submit" value="submit" class="btn btn-primary" data-submit-mode="submit">Soumettre à l’AEI →</button>
        </div>
      </form>
    `;
    return;
  }

  if (route.page === 'participants') {
    const evData = await safeGet('events');
    if (!evData) return;

    box.innerHTML = `
      ${pageTitle('Suivi des participants', 'Consulter la liste et marquer les présences.')}
      <div class="card">
        <div class="field">
          <label for="participant-event">Choisir un événement</label>
          <select id="participant-event">
            <option value="">Sélectionner un événement</option>
            ${evData.events.map((ev) => `<option value="${ev.id}">${esc(ev.title)} — ${frDate(ev.event_date)}</option>`).join('')}
          </select>
        </div>
        <div id="participants-data">${empty('Choisis un événement', 'La liste des participants apparaîtra ici.')}</div>
      </div>
    `;
    return;
  }

  if (route.page === 'notifications') return renderNotifications(box);
  if (route.page === 'security') return renderPassword(box, 'Sécurité du compte Club');
  box.innerHTML = empty('Page introuvable');
}
