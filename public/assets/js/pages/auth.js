import { esc, materialIcon } from '../core/formatters.js';
import { brand, field, image, selectField } from '../components/ui.js';

export function loginView() {
  return `
    <div class="auth-layout">
      <aside class="auth-aside">
        ${brand()}
        <div>
          <div class="eyebrow">Bienvenue dans la communauté</div>
          <h1>Accédez à votre espace associatif.</h1>
          <p>Une seule plateforme pour gérer les clubs, suivre les adhésions et participer à la vie de l’ENSAJ.</p>
          <div class="auth-side-logos">
            ${image('assets/img/clubs/indensaj.jpg', '', 'INDENSAJ')}
            ${image('assets/img/clubs/enactus.jpg', '', 'Enactus')}
            ${image('assets/img/clubs/hackademy.jpg', '', 'Hackademy')}
          </div>
        </div>
        <div class="auth-aside-bottom">Université Chouaib Doukkali · ENSA El Jadida</div>
      </aside>
      <main class="auth-main">
        <div class="auth-form">
          <div class="auth-topline"><a href="#home">← Retour au portail</a></div>
          <h2>Connexion</h2>
          <p>Accède à ton espace personnel avec tes identifiants institutionnels.</p>
          <form data-form="login">
            ${field('Adresse e-mail institutionnelle', 'email', 'email', 'prenom.nom@ucd.ac.ma')}
            ${field('Mot de passe', 'password', 'password', 'Ton mot de passe')}
            <div style="display:flex;justify-content:flex-end;margin:-3px 0 18px">
              <span class="small muted">Mot de passe oublié ? Contacte l’AEI.</span>
            </div>
            <button class="btn btn-primary" type="submit" style="width:100%">Se connecter <span>→</span></button>
          </form>
          <div class="alert info hidden" id="login-alert"></div>
          <p style="margin-top:24px;text-align:center">Pas encore de compte ? <a class="link" href="#register">Créer un compte étudiant</a></p>
        </div>
      </main>
    </div>
  `;
}

export function registerView() {
  return `
    <div class="auth-layout">
      <aside class="auth-aside">
        ${brand()}
        <div>
          <div class="eyebrow">Rejoins-nous</div>
          <h1>Rejoins la vie associative de l’ENSAJ.</h1>
          <p>Crée ton compte étudiant, vérifie ton adresse universitaire et attends la validation de l’AEI pour accéder aux clubs.</p>
        </div>
        <div class="auth-aside-bottom">Une adresse @ucd.ac.ma est nécessaire pour s’inscrire.</div>
      </aside>
      <main class="auth-main">
        <div class="auth-form">
          <div class="auth-topline"><a href="#home">← Retour au portail</a></div>
          <h2>Inscription étudiant</h2>
          <p>Renseigne tes informations universitaires pour commencer.</p>
          <form data-form="register">
            <div class="form-grid">
              ${field('Nom complet', 'full_name', 'text', 'Nom et prénom')}
              ${field('Code Massar / CNE', 'student_code', 'text', 'Ton identifiant')}
              ${selectField('Filière ENSAJ', 'faculty', [
                ['', 'Sélectionner'],
                ['ISIC', 'ISIC'],
                ['GEE', 'GEE'],
                ['GI', 'GI'],
                ['CCN', 'CCN'],
                ['2ITE', '2ITE'],
                ['GC', 'GC'],
                ['Classe prépas', 'Classe prépas'],
              ])}
              ${selectField('Niveau d’études', 'study_year', [
                ['', 'Sélectionner'],
                ['1ère année', '1ère année'],
                ['2ème année', '2ème année'],
                ['3ème année', '3ème année'],
                ['4ème année', '4ème année'],
                ['5ème année', '5ème année'],
              ])}
              ${field('Adresse e-mail institutionnelle', 'email', 'email', 'prenom.nom@ucd.ac.ma', true, 'pattern=".+@ucd\\.ac\\.ma"')}
              ${field('Téléphone (facultatif)', 'phone', 'tel', '06 XX XX XX XX', false)}
              ${field('Mot de passe', 'password', 'password', '8 caractères minimum')}
              ${field('Confirmation du mot de passe', 'password_confirm', 'password', 'Confirme ton mot de passe')}
            </div>
            <div class="alert info">Après l’inscription, un code OTP sera envoyé à ton adresse @ucd.ac.ma. Ton compte sera ensuite soumis à la validation de l’AEI.</div>
            <button class="btn btn-primary" type="submit" style="width:100%">Continuer vers la vérification OTP →</button>
          </form>
          <p style="margin-top:22px;text-align:center">Déjà inscrit ? <a class="link" href="#login">Se connecter</a></p>
        </div>
      </main>
    </div>
  `;
}

export function otpView() {
  const email = sessionStorage.getItem('ensaj_otp_email') || '';
  const digits = Array.from({ length: 6 }, (_, i) =>
    `<input name="d${i + 1}" maxlength="1" inputmode="numeric" aria-label="Chiffre ${i + 1}" required>`
  ).join('');

  return `
    <div class="auth-layout">
      <aside class="auth-aside">
        ${brand()}
        <div>
          <div class="eyebrow">Sécurité du compte</div>
          <h1>Vérifie ton adresse universitaire.</h1>
          <p>Nous devons confirmer que tu as accès à ton adresse e-mail UCD avant de transmettre ta demande à l’AEI.</p>
        </div>
        <div class="auth-aside-bottom">Le code est valable pendant 10 minutes.</div>
      </aside>
      <main class="auth-main">
        <div class="auth-form">
          <div class="auth-topline"><a href="#register">← Retour à l’inscription</a></div>
          <h2>Vérification par code OTP</h2>
          <p>Entre le code à 6 chiffres envoyé à <b>${esc(email)}</b>.</p>
          <form data-form="otp">
            <div class="otp-boxes">${digits}</div>
            <button class="btn btn-primary" type="submit" style="width:100%">Vérifier mon e-mail ✓</button>
          </form>
          <div style="display:flex;justify-content:space-between;margin-top:18px;font-size:12px">
            <span class="muted">Tu n’as rien reçu ?</span>
            <button class="link" type="button" data-action="resend-otp">Renvoyer le code</button>
          </div>
          <div class="alert info hidden" id="otp-alert"></div>
        </div>
      </main>
    </div>
  `;
}

export function waitingView() {
  return `
    <div class="auth-layout">
      <aside class="auth-aside">
        ${brand()}
        <div>
          <div class="eyebrow">Dernière étape</div>
          <h1>Bienvenue dans la communauté ENSAJ.</h1>
          <p>Ton adresse e-mail est vérifiée. L’équipe AEI doit maintenant valider ton compte avant l’accès aux espaces étudiants.</p>
        </div>
        <div class="auth-aside-bottom">Merci pour ta patience.</div>
      </aside>
      <main class="auth-main">
        <div class="wait-box">
          <div class="wait-icon">${materialIcon('schedule')}</div>
          <span class="pill pending">Validation administrative</span>
          <h1>Ton compte est en cours de validation par l’AEI</h1>
          <p>Tu recevras une notification dès que ta demande sera acceptée ou si des informations complémentaires sont nécessaires.</p>
          <button class="btn btn-primary" type="button" data-action="refresh-status">Actualiser le statut</button>
          <p style="margin-top:24px">
            <a class="link" href="#home">Retour à l’accueil</a> ·
            <button class="link" type="button" data-action="logout">Se déconnecter</button>
          </p>
        </div>
      </main>
    </div>
  `;
}
