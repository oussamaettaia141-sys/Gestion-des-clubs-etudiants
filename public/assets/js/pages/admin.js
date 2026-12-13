import { safeGet } from '../core/api.js';
import { state } from '../core/state.js';
import { esc, frDate, materialIcon } from '../core/formatters.js';
import { btn, empty, image, pageTitle, pill, stat } from '../components/ui.js';
import { updateAdminPendingBadge } from '../components/shell.js';
import { renderNotifications, renderProfile } from './shared.js';

export async function bindAdmin(route) {
  const box = document.getElementById('page-content');

  if (route.page === 'dashboard') {
    const data = await safeGet('dashboard');
    if (!data) return;

    updateAdminPendingBadge(data.stats.pending_students);

    const studentsTable = data.students.length
      ? `<div class="table-wrap"><table>
          <thead><tr><th>Étudiant</th><th>Filière</th><th>Inscription</th><th>Actions</th></tr></thead>
          <tbody>
            ${data.students.map((s) => `
              <tr>
                <td>
                  <div class="table-title">${esc(s.full_name)}</div>
                  <div class="table-sub">${esc(s.email)} · ${esc(s.student_code)}</div>
                </td>
                <td>${esc(s.faculty || '—')}<div class="table-sub">${esc(s.study_year || '')}</div></td>
                <td>${frDate(s.created_at)}</td>
                <td>
                  <div class="table-actions">
                    <button class="btn btn-success btn-sm" type="button" data-action="review-student" data-id="${s.id}" data-status="active">Valider</button>
                    <button class="btn btn-danger btn-sm" type="button" data-action="review-student" data-id="${s.id}" data-status="refused">Refuser</button>
                  </div>
                </td>
              </tr>
            `).join('')}
          </tbody>
        </table></div>`
      : empty('Aucune inscription à valider', 'Les nouveaux dossiers apparaîtront ici après vérification de leur e-mail.');

    const eventsList = data.events.length
      ? data.events.map((ev) => `
          <div class="list-row">
            <div class="stat-icon">${materialIcon('event')}</div>
            <div class="list-row-main">
              <b>${esc(ev.title)}</b>
              <small>${esc(ev.club_name)} · ${frDate(ev.event_date)}</small>
            </div>
            <button class="btn btn-sm btn-outline" type="button" data-action="review-event-prompt" data-id="${ev.id}">Examiner</button>
          </div>
        `).join('')
      : empty('Aucun événement en attente');

    box.innerHTML = `
      ${pageTitle('Administration AEI', 'Vue d’ensemble de la vie associative et des demandes à traiter.', '<a class="btn btn-primary" href="#admin/clubs">＋ Nouveau club</a>')}
      <div class="stats-grid section">
        ${stat('Clubs actifs', data.stats.clubs, '◈')}
        ${stat('Étudiants inscrits', data.stats.students, '♙')}
        ${stat('Inscriptions à valider', data.stats.pending_students, '◷')}
        ${stat('Événements proposés', data.stats.pending_events, '▣')}
      </div>
      <div class="content-grid">
        <section class="card">
          <div class="section-head">
            <div><h2>Inscriptions étudiantes</h2><p>Les comptes vérifiés qui attendent une décision AEI.</p></div>
            <a class="link" href="#admin/students">Tout voir →</a>
          </div>
          ${studentsTable}
        </section>
        <section class="card">
          <div class="section-head">
            <div><h2>Événements à valider</h2><p>Propositions transmises par les clubs.</p></div>
            <a class="link" href="#admin/events">Voir tout →</a>
          </div>
          ${eventsList}
        </section>
      </div>
    `;
    return;
  }

  if (route.page === 'clubs') {
    const data = await safeGet('admin-clubs');
    if (!data) return;

    box.innerHTML = `
      ${pageTitle('Clubs & Comptes', 'Créer et administrer les comptes officiels de chaque club.', '<button class="btn btn-primary" type="button" data-action="create-club-modal">＋ Créer un club</button>')}
      <div class="toolbar">
        <div class="search"><input id="table-search" placeholder="Rechercher un club ou un compte…"></div>
        <span class="muted small">${data.clubs.length} club(s)</span>
      </div>
      <div class="table-wrap">
        <table id="data-table">
          <thead><tr><th>Club</th><th>Catégorie</th><th>Compte Club</th><th>Membres</th><th>Statut</th><th>Actions</th></tr></thead>
          <tbody>
            ${data.clubs.map((c) => `
              <tr data-search="${esc(`${c.name} ${c.account_email} ${c.category}`.toLowerCase())}">
                <td>
                  <div style="display:flex;align-items:center;gap:10px">
                    ${image(c.logo_path, '', 'logo')}
                    <div>
                      <div class="table-title">${esc(c.name)}</div>
                      <div class="table-sub">${esc(c.faculty || '')}</div>
                    </div>
                  </div>
                </td>
                <td>${esc(c.category)}</td>
                <td><span class="mono small">${esc(c.account_email)}</span></td>
                <td>${c.member_count}</td>
                <td>${pill(c.status)}</td>
                <td>
                  <div class="table-actions">
                    ${btn(
                      c.status === 'active' ? 'Suspendre' : 'Activer',
                      'toggle-club',
                      `type="button" data-id="${c.id}" data-status="${c.status === 'active' ? 'suspended' : 'active'}"`,
                      'btn btn-outline btn-sm'
                    )}
                  </div>
                </td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      </div>
    `;
    return;
  }

  if (route.page === 'students') {
    const filter = state.filters.students || 'pending';
    const data = await safeGet('admin-students', { status: filter });
    if (!data) return;

    if (filter === 'pending') {
      updateAdminPendingBadge(data.students.length);
    }

    const tabs = [
      ['pending', 'En attente'],
      ['active', 'Accepté'],
      ['refused', 'Refusé'],
      ['rejected', 'Rejeté'],
      ['all', 'Tous'],
    ].map(([val, label]) =>
      `<button class="tab ${filter === val ? 'active' : ''}" type="button" data-action="filter-students" data-status="${val}">${label}</button>`
    ).join('');

    box.innerHTML = `
      ${pageTitle('Étudiants & Inscriptions', 'Vérifier les dossiers étudiants et décider de l’activation des comptes.')}
      <div class="toolbar">
        <div class="toolbar-left"><div class="tabs">${tabs}</div></div>
        <div class="search"><input id="table-search" placeholder="Nom, e-mail ou CNE…"></div>
      </div>
      <div class="table-wrap">
        <table id="data-table">
          <thead><tr><th>Étudiant</th><th>Identifiant</th><th>Filière / Niveau</th><th>E-mail vérifié</th><th>Statut</th><th>Décision</th></tr></thead>
          <tbody>
            ${data.students.map((s) => `
              <tr data-search="${esc(`${s.full_name} ${s.email} ${s.student_code}`.toLowerCase())}">
                <td>
                  <div class="table-title">${esc(s.full_name)}</div>
                  <div class="table-sub">${esc(s.email)}</div>
                </td>
                <td class="mono">${esc(s.student_code || '—')}</td>
                <td>${esc(s.faculty || '—')}<div class="table-sub">${esc(s.study_year || '')}</div></td>
                <td>${s.email_verified_at ? '<span class="pill success">Vérifié</span>' : '<span class="pill pending">À vérifier</span>'}</td>
                <td>${pill(s.account_status)}</td>
                <td>
                  ${s.account_status === 'pending'
                    ? `<div class="table-actions">
                        <button class="btn btn-success btn-sm" type="button" data-action="review-student" data-id="${s.id}" data-status="active">Valider</button>
                        <button class="btn btn-danger btn-sm" type="button" data-action="review-student" data-id="${s.id}" data-status="refused">Refuser</button>
                      </div>`
                    : '—'}
                </td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      </div>
    `;
    return;
  }

  if (route.page === 'events') {
    const data = await safeGet('admin-events');
    if (!data) return;

    box.innerHTML = `
      ${pageTitle('Validation des événements', 'Examiner les événements proposés par les clubs et prendre une décision.')}
      <div class="toolbar">
        <div class="search"><input id="table-search" placeholder="Rechercher un événement ou un club…"></div>
        <span class="small muted">${data.events.length} proposition(s)</span>
      </div>
      <div class="table-wrap">
        <table id="data-table">
          <thead><tr><th>Événement</th><th>Club</th><th>Date / Lieu</th><th>Statut</th><th>Actions</th></tr></thead>
          <tbody>
            ${data.events.map((ev) => `
              <tr data-search="${esc(`${ev.title} ${ev.club_name}`.toLowerCase())}">
                <td><div class="table-title">${esc(ev.title)}</div><div class="table-sub">${esc(ev.category)}</div></td>
                <td>${esc(ev.club_name)}</td>
                <td>${frDate(ev.event_date)}<div class="table-sub">${esc(ev.location)}</div></td>
                <td>${pill(ev.status)}</td>
                <td>
                  ${ev.status === 'pending'
                    ? `<div class="table-actions">
                        <button class="btn btn-success btn-sm" type="button" data-action="review-event" data-id="${ev.id}" data-status="accepted">Valider</button>
                        <button class="btn btn-danger btn-sm" type="button" data-action="review-event" data-id="${ev.id}" data-status="refused">Refuser</button>
                      </div>`
                    : '—'}
                </td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      </div>
    `;
    return;
  }

  if (route.page === 'notifications') return renderNotifications(box);
  if (route.page === 'profile') return renderProfile(box);
  box.innerHTML = empty('Page introuvable');
}
