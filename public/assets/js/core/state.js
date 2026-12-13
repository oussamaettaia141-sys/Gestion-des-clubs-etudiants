export const ROLE_LABELS = {
  admin: 'Administration AEI',
  club: 'Espace Club',
  student: 'Espace Étudiant',
};

export const NAV_CONFIG = {
  admin: [
    ['Vue générale', 'dashboard', 'dashboard'],
    ['Clubs & Comptes', 'clubs', 'groups'],
    ['Étudiants & Inscriptions', 'students', 'person_check'],
    ['Validation des événements', 'events', 'event_available'],
    ['Notifications', 'notifications', 'notifications'],
  ],
  club: [
    ['Tableau de bord', 'dashboard', 'dashboard'],
    ['Profil du club', 'profile', 'storefront'],
    ['Membres & Adhésions', 'members', 'group_add'],
    ['Événements du club', 'events', 'event'],
    ['Suivi des participants', 'participants', 'how_to_reg'],
    ['Sécurité du compte', 'security', 'lock'],
  ],
  student: [
    ['Mon tableau de bord', 'dashboard', 'dashboard'],
    ['Catalogue des clubs', 'clubs', 'explore'],
    ['Mes adhésions', 'memberships', 'assignment'],
    ['Événements', 'events', 'event'],
    ['Mon profil', 'profile', 'account_circle'],
  ],
};

export const state = {
  user: null,
  club: null,
  unreadNotifications: 0,
  csrf: document.querySelector('meta[name="csrf-token"]')?.content || '',
  modal: null,
  filters: {},
};
