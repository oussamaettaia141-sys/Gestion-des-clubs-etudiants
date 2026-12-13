import { NAV_CONFIG, ROLE_LABELS, state } from '../core/state.js';
import { esc, initials, materialIcon } from '../core/formatters.js';
import { brand } from './ui.js';

export function appShell(route) {
  const role = state.user.role;
  const nav = NAV_CONFIG[role] || [];
  const active = route.page || 'dashboard';

  const links = nav
    .map(([label, key, ico]) => {
      const badge = key === 'students' && role === 'admin'
        ? '<span class="count" id="student-pending-count"></span>'
        : '';
      return `<a class="side-link ${active === key ? 'active' : ''}" href="#${role}/${key}" ${active === key ? 'aria-current="page"' : ''}><span class="nav-ico">${materialIcon(ico)}</span><span class="side-link-label">${label}</span>${badge}</a>`;
    })
    .join('');

  const dotClass = state.unreadNotifications > 0 ? 'notification-dot' : 'notification-dot hidden';

  return `
    <div class="app-shell">
      <div class="mobile-overlay" data-action="close-menu" aria-hidden="true"></div>
      <aside class="sidebar" id="sidebar" aria-label="Navigation principale">
        <div class="sidebar-top">
          <div class="sidebar-brand">${brand()}</div>
          <div class="sidebar-label">${esc(ROLE_LABELS[role])}</div>
          <nav class="side-nav">${links}</nav>
        </div>
        <div class="sidebar-bottom">
          <a class="side-link" href="#${role}/profile"><span class="nav-ico">${materialIcon('settings')}</span><span class="side-link-label">Paramètres du compte</span></a>
          <button class="side-link side-logout" data-action="logout" type="button"><span class="nav-ico">${materialIcon('logout')}</span><span class="side-link-label">Se déconnecter</span></button>
          <div class="sidebar-user">
            <div class="avatar">${esc(initials(state.user.full_name))}</div>
            <div class="sidebar-user-copy">
              <b>${esc(state.user.full_name)}</b>
              <small>${esc(state.user.email)}</small>
            </div>
          </div>
        </div>
      </aside>
      <main class="main-area">
        <header class="topbar">
          <div class="topbar-left">
            <button class="btn-icon menu-toggle" data-action="toggle-menu" type="button" aria-label="Ouvrir le menu">${materialIcon('menu')}</button>
            <div class="topbar-heading">
              <span class="topbar-kicker">ENSAJ Clubs</span>
              <h2>${esc(ROLE_LABELS[role])}</h2>
            </div>
          </div>
          <div class="topbar-right">
            <button class="icon-btn" title="Notifications" aria-label="Notifications" data-action="open-notifications">
              ${materialIcon('notifications')}
              <span class="${dotClass}"></span>
            </button>
            <div class="user-chip">
              <div class="avatar">${esc(initials(state.user.full_name))}</div>
              <span>${esc(state.user.full_name)}</span>
            </div>
          </div>
        </header>
        <div class="main-content" id="page-content">
          <div class="loading-state"><span class="loading-spinner"></span><span>Chargement de votre espace…</span></div>
        </div>
      </main>
    </div>
  `;
}

export function updateAdminPendingBadge(count) {
  const badge = document.getElementById('student-pending-count');
  if (!badge) return;
  const total = Number(count) || 0;
  badge.textContent = total > 0 ? String(total) : '';
}
