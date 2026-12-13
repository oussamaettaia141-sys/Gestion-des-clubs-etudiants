import { safeGet } from '../core/api.js';
import { state } from '../core/state.js';
import { esc, frDate, initials, materialIcon } from '../core/formatters.js';
import { empty, image, pageTitle, pill, stat } from '../components/ui.js';
import { renderNotifications, renderProfile } from './shared.js';

function studentClubCard(club) {
  return `
    <article class="club-card">
      <div class="club-card-top">
        ${image(club.logo_path, '', 'Logo')}
        <div>
          <span class="pill primary">${esc(club.category)}</span>
          <h3 style="margin:7px 0 0">${esc(club.name)}</h3>
        </div>
      </div>
      <div class="club-card-body">
        <p>${esc((club.description || '').slice(0, 130))}${(club.description || '').length > 130 ? '…' : ''}</p>
        <div class="club-meta">
          <span>${materialIcon('group')} ${club.member_count} membres</span>
          <span>${materialIcon('school')} ${esc(club.faculty || 'ENSAJ')}</span>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px">
          <a class="link small" href="#student/club/${club.id}">Découvrir →</a>
          ${club.my_status
            ? pill(club.my_status)
            : `<button class="btn btn-primary btn-sm" type="button" data-action="request-membership" data-id="${club.id}">Demander l’adhésion</button>`}
        </div>
      </div>
    </article>
  `;
}

export async function bindStudent(route) {
  const box = document.getElementById('page-content');

  if (route.page === 'dashboard') {
    const [dashData, clubsData, eventsData] = await Promise.all([
      safeGet('dashboard'),
      safeGet('clubs'),
      safeGet('events'),
    ]);
    if (!dashData || !clubsData || !eventsData) return;

    const firstName = (state.user.full_name || '').split(' ')[0];

    box.innerHTML = `
      <div class="welcome-banner">
        <div>
          <div class="eyebrow">Espace étudiant</div>
          <h1>Bonjour, ${esc(firstName)}</h1>
          <p>Découvre les clubs, suis tes demandes et prépare tes prochains événements.</p>
        </div>
        ${image('assets/img/clubs/aei.png', 'welcome-mark', 'AEI')}
      </div>
      <div class="stats-grid section">
        ${stat('Mes clubs rejoints', dashData.stats.clubs, '◈')}
        ${stat('Demandes en cours', dashData.stats.pending, '◷')}
        ${stat('Événements inscrits', dashData.stats.events, '▣')}
        ${stat('Clubs à découvrir', clubsData.clubs.length, '✦')}
      </div>
      <div class="content-grid">
        <section class="card">
          <div class="section-head">
            <div><h2>Catalogue des clubs UCD</h2><p>Des communautés pour développer tes idées.</p></div>
            <a class="link" href="#student/clubs">Explorer →</a>
          </div>
          ${clubsData.clubs.slice(0, 4).map((cl) => `
            <div class="list-row">
              ${image(cl.logo_path)}
              <div class="list-row-main">
                <b>${esc(cl.name)}</b>
                <small>${esc(cl.category)} · ${cl.member_count} membre(s)</small>
              </div>
              ${cl.my_status
                ? pill(cl.my_status)
                : `<button class="btn btn-outline btn-sm" type="button" data-action="request-membership" data-id="${cl.id}">Demander</button>`}
            </div>
          `).join('')}
        </section>
        <section class="card">
          <div class="section-head">
            <div><h2>Prochains événements</h2><p>À ne pas manquer sur le campus.</p></div>
            <a class="link" href="#student/events">Agenda →</a>
          </div>
          ${eventsData.events.slice(0, 5).map((ev) => `
            <div class="list-row">
              <div class="stat-icon">${materialIcon('event')}</div>
              <div class="list-row-main">
                <b>${esc(ev.title)}</b>
                <small>${frDate(ev.event_date)} · ${esc(ev.club_name || '')}</small>
              </div>
              ${ev.registration
                ? pill(ev.registration.status)
                : `<button class="btn btn-outline btn-sm" type="button" data-action="register-event" data-id="${ev.id}">S’inscrire</button>`}
            </div>
          `).join('') || empty('Pas encore d’événement')}
        </section>
      </div>
    `;
    return;
  }

  if (route.page === 'clubs') {
    const data = await safeGet('clubs');
    if (!data) return;

    const category = state.filters.clubCategory || 'Tous';
    const list = category === 'Tous' ? data.clubs : data.clubs.filter((c) => c.category === category);
    const categories = ['Tous', 'Technologie & IA', 'Entrepreneuriat', 'Solidaire & Social', 'Culture & Arts', 'Sport'];

    box.innerHTML = `
      ${pageTitle('Catalogue des clubs', 'Trouve une communauté qui correspond à tes centres d’intérêt.')}
      <div class="toolbar">
        <div class="tabs">
          ${categories.map((cat) => `<button class="tab ${category === cat ? 'active' : ''}" type="button" data-action="filter-clubs" data-category="${esc(cat)}">${esc(cat)}</button>`).join('')}
        </div>
        <div class="search"><input id="club-search" placeholder="Rechercher un club…"></div>
      </div>
      <div class="club-grid" id="club-grid">
        ${list.map((c) => studentClubCard(c)).join('') || empty('Aucun club pour cette catégorie')}
      </div>
    `;
    return;
  }

  if (route.page === 'memberships') {
    const data = await safeGet('memberships');
    if (!data) return;

    const filter = state.filters.studentMembership || 'all';
    const list = filter === 'all' ? data.memberships : data.memberships.filter((m) => m.status === filter);
    const tabs = [
      ['all', 'Toutes'],
      ['pending', 'En attente'],
      ['accepted', 'Accepté'],
      ['refused', 'Refusé'],
      ['rejected', 'Rejeté'],
    ].map(([val, label]) =>
      `<button class="tab ${filter === val ? 'active' : ''}" type="button" data-action="filter-student-memberships" data-status="${val}">${label}</button>`
    ).join('');

    box.innerHTML = `
      ${pageTitle('Mes demandes d’adhésion', 'Suis l’état de tes candidatures auprès des clubs.')}
      <div class="toolbar"><div class="tabs">${tabs}</div></div>
      ${list.length ? `
        <div class="table-wrap">
          <table>
            <thead><tr><th>Club</th><th>Pôle souhaité</th><th>Date de demande</th><th>Statut</th><th>Action</th></tr></thead>
            <tbody>
              ${list.map((m) => `
                <tr>
                  <td><div style="display:flex;align-items:center;gap:10px">${image(m.logo_path)}<span class="table-title">${esc(m.club_name)}</span></div></td>
                  <td>${esc(m.desired_pole || '—')}</td>
                  <td>${frDate(m.created_at)}</td>
                  <td>${pill(m.status)}</td>
                  <td>
                    ${m.status === 'pending'
                      ? `<button class="btn btn-outline btn-sm" type="button" data-action="cancel-membership" data-id="${m.id}">Annuler</button>`
                      : m.status === 'accepted'
                        ? '<span class="small muted">Adhésion active</span>'
                        : '—'}
                  </td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      ` : empty('Aucune demande dans cette catégorie')}
    `;
    return;
  }

  if (route.page === 'events') {
    const data = await safeGet('events');
    if (!data) return;

    box.innerHTML = `
      ${pageTitle('Événements & Inscriptions', 'Découvre les activités ouvertes aux étudiants ENSAJ.')}
      <div class="event-grid">
        ${data.events.map((ev) => `
          <article class="event-card">
            ${image(ev.poster_path, '', 'Affiche')}
            <div class="event-card-body">
              <div class="event-date">${frDate(ev.event_date)} · ${String(ev.start_time || '').slice(0, 5)}</div>
              <h3><a class="link" href="#student/event/${ev.id}">${esc(ev.title)}</a></h3>
              <p>${esc((ev.description || '').slice(0, 120))}${(ev.description || '').length > 120 ? '…' : ''}</p>
              <div class="club-meta">
                <span>${materialIcon('groups')} ${esc(ev.club_name || '')}</span>
                <span>${materialIcon('people')} ${ev.registered_count || 0}/${ev.capacity}</span>
              </div>
              ${ev.registration
                ? `<div>${pill(ev.registration.status)} ${ev.registration.ticket_code ? `<span class="mono small">${esc(ev.registration.ticket_code)}</span>` : ''}</div>`
                : `<button class="btn btn-primary btn-sm" type="button" data-action="register-event" data-id="${ev.id}">S’inscrire à l’événement</button>`}
            </div>
          </article>
        `).join('') || empty('Aucun événement ouvert', 'Les événements seront affichés après validation par l’AEI.')}
      </div>
    `;
    return;
  }

  if (route.page === 'event' && route.id) {
    const data = await safeGet('event-detail', { id: route.id });
    if (!data) return;
    const ev = data.event;

    const programMarkup = ev.program?.length
      ? ev.program.map((p) => `
          <div class="list-row">
            <div class="stat-icon">${materialIcon('schedule')}</div>
            <div class="list-row-main">
              <b>${esc(p.title)}</b>
              <small>${p.start_time ? String(p.start_time).slice(0, 5) : 'Horaire à confirmer'}</small>
            </div>
          </div>
        `).join('')
      : '<p class="muted small">Le programme détaillé sera communiqué par le club.</p>';

    box.innerHTML = `
      <a class="link small" href="#student/events">← Retour aux événements</a>
      <div class="club-profile-head" style="margin-top:15px">
        ${image(ev.club_logo, '', 'Logo du club')}
        <div>
          <div class="eyebrow" style="color:var(--lime)">${esc(ev.category)}</div>
          <h1>${esc(ev.title)}</h1>
          <p>${esc(ev.club_name)} · ${frDate(ev.event_date)} · ${String(ev.start_time || '').slice(0, 5)}</p>
        </div>
      </div>
      <div class="content-grid">
        <section class="card">
          <h2>Présentation</h2>
          <p class="muted" style="line-height:1.8">${esc(ev.description)}</p>
          <h3>Programme de la séance</h3>
          ${programMarkup}
          <h3>Prérequis & informations pratiques</h3>
          <p class="muted" style="line-height:1.7">${esc(ev.prerequisites || 'Aucun prérequis particulier annoncé.')}</p>
        </section>
        <section class="card">
          <h2>Participer à l’événement</h2>
          <div class="check-list">
            <div class="check-item">${frDate(ev.event_date)} · ${String(ev.start_time || '').slice(0, 5)} – ${String(ev.end_time || '').slice(0, 5)}</div>
            <div class="check-item">${esc(ev.location)}</div>
            <div class="check-item">${ev.capacity} places maximum</div>
            <div class="check-item">${ev.audience === 'club_members' ? 'Réservé aux membres du club' : 'Ouvert aux étudiants ENSAJ'}</div>
          </div>
          <div style="margin-top:20px">
            ${ev.registration
              ? `${pill(ev.registration.status)}<p class="mono small">${esc(ev.registration.ticket_code || '')}</p>`
              : `<button class="btn btn-primary" type="button" data-action="register-event" data-id="${ev.id}">Réserver ma place</button>`}
          </div>
        </section>
      </div>
    `;
    return;
  }

  if (route.page === 'club' && route.id) {
    const data = await safeGet('club-detail', { id: route.id });
    if (!data) return;
    const club = data.club;

    box.innerHTML = `
      <a class="link small" href="#student/clubs">← Retour au catalogue</a>
      <div class="club-profile-head" style="margin-top:15px">
        ${image(club.logo_path, '', 'Logo')}
        <div>
          <div class="eyebrow" style="color:var(--lime)">${esc(club.category)}</div>
          <h1>${esc(club.name)}</h1>
          <p>${esc(club.faculty || 'ENSAJ')} · ${club.member_count} membre(s)</p>
        </div>
      </div>
      <div class="content-grid">
        <section class="stack">
          <div class="card">
            <h2>Présentation du club</h2>
            <p class="muted" style="line-height:1.8">${esc(club.description || 'Aucune description renseignée.')}</p>
            <h3>Objectifs & activités</h3>
            <p class="muted" style="line-height:1.8">${esc(club.objectives || 'Les objectifs seront prochainement publiés.')}</p>
            ${club.awards ? `<h3>Trophées & distinctions</h3><p class="muted">${esc(club.awards)}</p>` : ''}
          </div>
          <div class="card">
            <h2>Pôles & Activités</h2>
            ${club.poles?.length
              ? club.poles.map((p) => `
                  <div class="list-row">
                    <div class="stat-icon">${materialIcon('auto_awesome')}</div>
                    <div class="list-row-main"><b>${esc(p.name)}</b><small>${esc(p.description || '')}</small></div>
                  </div>
                `).join('')
              : empty('Pôles non renseignés')}
          </div>
          <div class="card">
            <h2>Prochains événements du club</h2>
            ${club.upcoming_events?.length
              ? club.upcoming_events.map((ev) => `
                  <div class="list-row">
                    <div class="stat-icon">${materialIcon('event')}</div>
                    <div class="list-row-main"><b>${esc(ev.title)}</b><small>${frDate(ev.event_date)} · ${esc(ev.location)}</small></div>
                    <a class="link small" href="#student/event/${ev.id}">Détails →</a>
                  </div>
                `).join('')
              : empty('Aucun événement annoncé')}
          </div>
        </section>
        <section class="stack">
          <div class="card">
            <h2>Bureau exécutif</h2>
            ${club.board_members?.length
              ? club.board_members.map((m) => `
                  <div class="list-row">
                    <div class="avatar">${esc(initials(m.full_name))}</div>
                    <div class="list-row-main"><b>${esc(m.full_name)}</b><small>${esc(m.title)}</small></div>
                  </div>
                `).join('')
              : empty('Bureau non renseigné')}
            <h3>Envie de nous rejoindre ?</h3>
            <p class="muted small">Envoie une demande d’adhésion au club. Le compte Club étudiera ta candidature.</p>
            ${club.my_status
              ? pill(club.my_status)
              : `<button class="btn btn-primary" type="button" data-action="request-membership" data-id="${club.id}">Demander l’adhésion</button>`}
          </div>
          <div class="card">
            <h2>Informations</h2>
            <p class="status-line">${materialIcon('category')} ${esc(club.category)}</p>
            <p class="status-line">${materialIcon('groups')} ${club.member_count} membre(s)</p>
            <p class="status-line">${materialIcon('calendar_month')} Fondé en ${esc(club.founding_year || '—')}</p>
            ${club.contact_email ? `<p class="status-line">✉ ${esc(club.contact_email)}</p>` : ''}
          </div>
        </section>
      </div>
    `;
    return;
  }

  if (route.page === 'notifications') return renderNotifications(box);
  if (route.page === 'profile') return renderProfile(box);
  box.innerHTML = empty('Page introuvable');
}
