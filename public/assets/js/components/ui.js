import { esc, iconFor, img, materialIcon, statusClass, statusLabel } from '../core/formatters.js';

export const pill = (status) =>
  `<span class="pill ${statusClass(status)}">${esc(statusLabel(status))}</span>`;

export const image = (path, cls = '', alt = '') =>
  `<img class="${cls}" src="${esc(img(path))}" alt="${esc(alt)}" onerror="this.src='assets/img/clubs/aei.png'">`;

export const brand = () =>
  `<a class="brand" href="#home">${image('assets/img/clubs/aei.png', 'brand-logo', 'AEI ENSAJ')}<span><b>ENSAJ Clubs</b><small>Vie associative · UCD</small></span></a>`;

export const btn = (label, action, attrs = '', cls = 'btn btn-primary') =>
  `<button class="${cls}" data-action="${esc(action)}" ${attrs}>${label}</button>`;

export const field = (label, name, type = 'text', placeholder = '', required = true, extra = '') =>
  `<div class="field"><label for="${esc(name)}">${esc(label)}${required ? ' *' : ''}</label><input id="${esc(name)}" name="${esc(name)}" type="${esc(type)}" placeholder="${esc(placeholder)}" ${required ? 'required' : ''} ${extra}></div>`;

export const selectField = (label, name, options, required = true) =>
  `<div class="field"><label for="${esc(name)}">${esc(label)}${required ? ' *' : ''}</label><select name="${esc(name)}" id="${esc(name)}" ${required ? 'required' : ''}>${options.map((opt) => `<option value="${esc(opt[0])}">${esc(opt[1])}</option>`).join('')}</select></div>`;

export const pageTitle = (title, desc, action = '') =>
  `<div class="page-title"><div><h1>${title}</h1><p>${desc || ''}</p></div>${action}</div>`;

export const stat = (label, value, icon, sub = '') =>
  `<div class="stat-card"><div><span class="stat-label">${label}</span><strong>${value ?? 0}</strong>${sub ? `<div class="small muted">${sub}</div>` : ''}</div><div class="stat-icon">${iconFor(icon)}</div></div>`;

export const empty = (title, desc = 'Aucun élément à afficher.') =>
  `<div class="empty"><strong>${title}</strong>${desc}</div>`;

export function toast(message, type = 'success') {
  let area = document.querySelector('.toast-area');
  if (!area) {
    area = document.createElement('div');
    area.className = 'toast-area';
    document.body.append(area);
  }

  const node = document.createElement('div');
  node.className = `toast ${type === 'error' ? 'error' : type === 'success' ? 'success' : ''}`;
  node.textContent = message;
  area.append(node);
  setTimeout(() => node.remove(), 4200);
}

export { materialIcon };
