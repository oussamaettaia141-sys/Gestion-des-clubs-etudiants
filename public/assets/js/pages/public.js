import { get } from '../core/api.js';
import { esc, frDate, materialIcon } from '../core/formatters.js';
import { brand, empty, image } from '../components/ui.js';

export function landingView() {
  return `
    <header class="public-nav">
      ${brand()}
      <nav class="public-nav-links">
        <a href="#home">Accueil</a>
        <a href="#clubs-public">Les clubs</a>
        <a href="#events-public">Événements</a>
      </nav>
      <div class="public-actions">
        <a class="btn btn-light btn-sm" href="#login">Connexion</a>
        <a class="btn btn-primary btn-sm" href="#register">Créer un compte</a>
      </div>
    </header>

    <section class="hero">
      <div class="hero-copy">
        <div class="eyebrow">Vie associative · ENSA El Jadida</div>
        <h1>Fédérer les talents,<br>bâtir la vie associative.</h1>
        <p>Découvrez les clubs de l’ENSAJ, rejoignez une communauté qui vous ressemble et participez aux événements qui font vivre le campus.</p>
        <div class="hero-actions">
          <a class="btn btn-primary" href="#clubs-public">Explorer les clubs ${materialIcon('arrow_forward')}</a>
          <a class="btn btn-light" href="#register">Créer un compte étudiant</a>
        </div>
      </div>
      <div class="hero-visual">
        <div class="hero-collage">
          <div class="hero-collage-main">
            <div class="hero-collage-mark">${image('assets/img/clubs/indensaj.jpg', '', 'INDENSAJ')}</div>
            <div class="hero-collage-caption">
              <span>À la une</span>
              <b>Club Robotique INDENSAJ</b>
              <small>Projets · Innovation · Compétitions</small>
            </div>
          </div>
          <div class="hero-collage-logo hero-collage-logo-one">${image('assets/img/clubs/enactus.jpg', '', 'Enactus')}</div>
          <div class="hero-collage-logo hero-collage-logo-two">${image('assets/img/clubs/hackademy.jpg', '', 'Hackademy')}</div>
          <div class="hero-float one">${materialIcon('groups')} Une communauté active</div>
          <div class="hero-float two">${materialIcon('auto_awesome')} Clubs · Événements · Projets</div>
        </div>
      </div>
    </section>

    <section class="public-stats" aria-label="La vie associative en chiffres">
      <div class="public-stat"><strong data-public-stat="clubs">—</strong><span>Clubs actifs</span></div>
      <div class="public-stat"><strong data-public-stat="students">—</strong><span>Étudiants actifs</span></div>
      <div class="public-stat"><strong data-public-stat="events">—</strong><span>Événements à venir</span></div>
      <div class="public-stat"><strong data-public-stat="categories">—</strong><span>Domaines représentés</span></div>
    </section>

    <section class="public-content" id="clubs-public">
      <div class="section-head">
        <div>
          <div class="eyebrow">La communauté</div>
          <h2>Les clubs étudiants de l’ENSAJ</h2>
          <p>Des associations pour apprendre, entreprendre, partager et créer.</p>
        </div>
        <a class="link" href="#register">Rejoindre la communauté →</a>
      </div>
      <div id="public-clubs" class="club-grid">
        <div class="empty">Chargement des clubs…</div>
      </div>
    </section>

    <section class="public-content" id="events-public" style="padding-top:5px">
      <div class="section-head">
        <div>
          <div class="eyebrow">À venir sur le campus</div>
          <h2>Prochains événements ouverts</h2>
          <p>Ateliers, rencontres, compétitions et initiatives étudiantes.</p>
        </div>
        <a class="link" href="#register">Voir l’agenda →</a>
      </div>
      <div id="public-events" class="event-grid">
        <div class="empty">Chargement des événements…</div>
      </div>
    </section>

    <footer class="public-footer">
      ${brand()}
      <p>Plateforme de gestion des clubs étudiants<br>ENSA El Jadida · Université Chouaib Doukkali</p>
      <span class="small">© ${new Date().getFullYear()} — AEI ENSAJ</span>
    </footer>
  `;
}

export async function loadLanding() {
  try {
    const data = await get('public-data');
    const clubsBox = document.getElementById('public-clubs');
    const eventsBox = document.getElementById('public-events');

    Object.entries(data.stats || {}).forEach(([key, value]) => {
      const target = document.querySelector(`[data-public-stat="${key}"]`);
      if (target) {
        target.textContent = new Intl.NumberFormat('fr-FR').format(Number(value) || 0);
      }
    });

    if (clubsBox) {
      clubsBox.innerHTML = data.clubs
        .slice(0, 6)
        .map((club) => `
          <article class="club-card">
            <div class="club-card-top">
              ${image(club.logo_path, '', 'Logo')}
              <div>
                <span class="pill primary">${esc(club.category)}</span>
                <h3 style="margin:7px 0 0">${esc(club.name)}</h3>
              </div>
            </div>
            <div class="club-card-body">
              <p>${esc((club.description || '').slice(0, 120))}${(club.description || '').length > 120 ? '…' : ''}</p>
              <div class="club-meta">
                <span>${materialIcon('group')} ${club.member_count} membres</span>
                <span>${materialIcon('event')} ${club.event_count} événements</span>
              </div>
              <a class="link small" href="#register">Découvrir →</a>
            </div>
          </article>
        `)
        .join('') || empty('Aucun club publié');
    }

    if (eventsBox) {
      eventsBox.innerHTML = data.events
        .slice(0, 3)
        .map((ev) => `
          <article class="event-card">
            ${image(ev.poster_path, '', 'Affiche')}
            <div class="event-card-body">
              <div class="event-date">${frDate(ev.event_date)} · ${String(ev.start_time || '').slice(0, 5)}</div>
              <h3>${esc(ev.title)}</h3>
              <p>${esc((ev.description || '').slice(0, 115))}</p>
              <div class="club-meta">
                <span>${materialIcon('groups')} ${esc(ev.club_name)}</span>
                <span>${materialIcon('people')} ${ev.registered_count}/${ev.capacity}</span>
              </div>
              <a class="link small" href="#register">Participer →</a>
            </div>
          </article>
        `)
        .join('') || empty('Aucun événement disponible');
    }
  } catch {
    const clubsBox = document.getElementById('public-clubs');
    if (clubsBox) {
      clubsBox.innerHTML = empty(
        'Connexion à la base de données indisponible',
        'Importe le schéma SQL et vérifie la configuration MySQL.'
      );
    }
  }
}
