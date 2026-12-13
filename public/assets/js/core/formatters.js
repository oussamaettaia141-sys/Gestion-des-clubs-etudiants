export const esc = (value = '') =>
  String(value ?? '').replace(/[&<>"']/g, (char) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;',
  }[char]));

export const img = (path, fallback = 'assets/img/clubs/aei.png') => {
  const resolved = path || fallback;
  return resolved.startsWith('http') ? resolved : resolved.replace(/^\//, '');
};

export const initials = (name = '') =>
  name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0])
    .join('')
    .toUpperCase() || 'U';

export const frDate = (value, opts = { day: '2-digit', month: 'short', year: 'numeric' }) => {
  if (!value) return '—';
  const date = new Date(String(value).replace(' ', 'T'));
  if (Number.isNaN(date.getTime())) return value;
  return new Intl.DateTimeFormat('fr-FR', opts).format(date);
};

const STATUS_LABELS = {
  pending: 'En attente',
  accepted: 'Accepté',
  active: 'Actif',
  refused: 'Refusé',
  rejected: 'Rejeté',
  suspended: 'Suspendu',
  draft: 'Brouillon',
  cancelled: 'Annulé',
  registered: 'Inscrit',
  waitlisted: 'Liste d’attente',
  attended: 'Présent',
  absent: 'Absent',
  archived: 'Archivé',
};

export const statusLabel = (status) => STATUS_LABELS[status] || status || '—';

export const statusClass = (status) => {
  if (['accepted', 'active', 'registered', 'attended'].includes(status)) return 'success';
  if (['pending', 'draft', 'waitlisted'].includes(status)) return 'pending';
  if (['refused', 'rejected', 'suspended', 'cancelled', 'absent'].includes(status)) return 'refused';
  return 'neutral';
};

const GLYPH_MAP = {
  '◈': 'groups',
  '♙': 'person',
  '◷': 'schedule',
  '▣': 'event',
  '✦': 'auto_awesome',
  '✓': 'check_circle',
  '🎓': 'school',
  '🤝': 'handshake',
  '🛡': 'shield_person',
  '⚙': 'settings',
  '♧': 'notifications',
  '↪': 'logout',
  '☰': 'menu',
};

export const materialIcon = (name, extra = '') =>
  `<span class="material-symbols-outlined ${extra}" aria-hidden="true">${esc(name)}</span>`;

export const iconFor = (value) => materialIcon(GLYPH_MAP[value] || value);
