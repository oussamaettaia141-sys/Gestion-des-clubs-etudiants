// Notifications
const nb = document.querySelector('.notif'), np = document.querySelector('.notif-panel');
if (nb) nb.addEventListener('click', () => np.classList.toggle('open'));

// Boutons d'action (démo) : remplace les boutons par le résultat et met à jour le statut
document.querySelectorAll('.js-act').forEach(b => b.addEventListener('click', () => {
  if (b.dataset.motif !== undefined) {
    const m = prompt('Motif du refus (obligatoire) :');
    if (!m || !m.trim()) { alert('Le motif du refus est obligatoire.'); return; }
  }
  const zone = b.closest('.act');
  zone.innerHTML = '<span class="done">' + b.dataset.done + '</span>';
  const s = b.closest('tr, .row-club');
  const st = s ? s.querySelector('.st') : null;
  if (st && b.dataset.st) { st.textContent = '[' + b.dataset.st + ']'; st.className = 'st st-' + b.dataset.st; }
}));

// Recherche instantanée
const sr = document.querySelector('.js-search');
if (sr) sr.addEventListener('input', () => {
  const v = sr.value.toLowerCase();
  document.querySelectorAll('.js-item').forEach(i => i.style.display = i.textContent.toLowerCase().includes(v) ? '' : 'none');
});

// Filtres par catégorie
document.querySelectorAll('.chip').forEach(c => c.addEventListener('click', () => {
  document.querySelectorAll('.chip').forEach(x => x.classList.remove('on'));
  c.classList.add('on');
  document.querySelectorAll('[data-cat]').forEach(r => r.style.display = (c.dataset.f === '*' || r.dataset.cat === c.dataset.f) ? '' : 'none');
}));

// Menu latéral admin
const bg = document.querySelector('.burger');
if (bg) bg.addEventListener('click', () => document.querySelector('.adm').classList.toggle('closed'));
