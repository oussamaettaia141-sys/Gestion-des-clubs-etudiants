# Architecture fonctionnelle et technique — ENSAJ Clubs

## 1. Architecture applicative

```mermaid
flowchart LR
    Browser[Frontend ES Modules / CSS modulaire] --> Public[public/index.php]
    Browser --> Gateway[public/api.php]
    Gateway --> Bootstrap[src/bootstrap.php]
    Gateway --> Routes[routes/api.php]
    Routes --> Router[App\Core\Router]
    Router --> Controllers[App\Controllers\*]
    Controllers --> Security[App\Security\*]
    Controllers --> Services[App\Services\*]
    Controllers --> DB[App\Core\Database PDO]
    DB --> MySQL[(MySQL / MariaDB)]
    Services --> Uploads[public/uploads]
    Services --> Logs[storage/logs]
```

Le dossier `public/` est le seul répertoire à exposer en production. `public/api.php` délègue le routage à `App\Core\Router` et à la table déclarative `routes/api.php`, tandis que tous les dossiers applicatifs (`src/`, `config/`, `routes/`, `database/`, `storage/`, `tests/`) sont protégés par `.htaccess`.

## 2. Organisation du code source

### Backend (`src/`)
- **`src/Core/`** : `Autoloader` (PSR-4 `App\`), `Env` (chargeur `.env`), `Config`, `Database`, `Request`, `Response`, `Router`.
- **`src/Security/`** : `Auth` (session, rôles), `Csrf` (jetons synchronisés), `Sanitizer` (nettoyage, validation mot de passe, génération de slug).
- **`src/Services/`** : `AuditService`, `ClubService`, `MailerService`, `NotificationService`, `UploadService`.
- **`src/Controllers/`** : `BaseController`, `PublicController`, `AuthController`, `DashboardController`, `AdminController`, `ClubController`, `MembershipController`, `EventController`, `AccountController`.

### Frontend (`public/assets/`)
- **`js/main.js`** : point d'entrée ES module, écouteurs globaux et orchestration du rendu.
- **`js/core/`** : `api.js`, `state.js`, `router.js`, `formatters.js`.
- **`js/components/`** : `ui.js`, `modal.js`, `shell.js`.
- **`js/pages/`** : `public.js`, `auth.js`, `admin.js`, `club.js`, `student.js`, `shared.js`.
- **`css/`** : manifeste `app.css` structuré en `base/`, `components/` et `layouts/`.

## 3. Rôles et responsabilités

| Rôle | Responsabilités principales |
|---|---|
| `admin` | Valider les étudiants, créer/suspendre les comptes Club, examiner les événements, consulter les notifications. |
| `club` | Mettre à jour la fiche du club, traiter les demandes d'adhésion, créer les événements et suivre les présences. |
| `student` | Vérifier son e-mail, attendre la validation AEI, explorer les clubs, demander une adhésion et s'inscrire aux événements. |

Il n'existe pas de rôle séparé « Responsable du club ». Un club possède un seul compte de connexion de type `club`; les membres de son bureau sont des informations de présentation, pas des comptes applicatifs.

## 4. Cycle d'inscription étudiant

```mermaid
sequenceDiagram
    actor Etudiant
    participant UI as Interface web
    participant API as API PHP
    participant DB as MySQL
    participant Mail as Service e-mail
    participant AEI as Administrateur AEI
    Etudiant->>UI: Remplit le formulaire
    UI->>API: POST register
    API->>API: Vérifie @ucd.ac.ma et le mot de passe
    API->>DB: Crée student (pending) + hash OTP
    API->>Mail: Envoie le code OTP
    Mail-->>Etudiant: Code à 6 chiffres
    Etudiant->>UI: Saisit OTP
    UI->>API: POST verify-otp
    API->>DB: Marque email_verified_at
    API->>DB: Notifie AEI
    AEI->>UI: Accepte / refuse le dossier
    UI->>API: POST student-review
    API->>DB: Met à jour account_status
    API-->>Etudiant: Notification de décision
```

**Règle essentielle :** l'AEI ne peut activer un étudiant qu'après vérification OTP de son adresse institutionnelle.

## 5. Cycle de vie d'un événement

```mermaid
flowchart TD
    A[Compte Club crée un événement] --> B{Soumission à l'AEI ?}
    B -->|Non| C[Brouillon]
    B -->|Oui| D[En attente]
    D --> E{Décision AEI}
    E -->|Accepter| F[Publié dans le catalogue étudiant]
    E -->|Refuser| G[Refusé avec motif facultatif]
    F --> H[Étudiant réserve une place]
    H --> I{Capacité disponible ?}
    I -->|Oui| J[Inscription confirmée + billet]
    I -->|Non| K[Liste d'attente]
    J --> L[Compte Club marque la présence]
```

## 6. Modèle de données

- `users` centralise les comptes et leurs rôles. `admin_guard` garantit un seul administrateur AEI ; les triggers empêchent sa suppression ou la modification de son rôle.
- `clubs` relie chaque compte Club à une fiche de club. `club_poles` et `club_board_members` stockent ses pôles et son bureau exécutif.
- `memberships` gère les demandes d'adhésion des étudiants.
- `events` stocke les événements proposés par les clubs ; `event_program` stocke les étapes du programme.
- `event_registrations` stocke les réservations, les codes de billet et l'état de présence.
- `notifications` gère les alertes dans les espaces applicatifs.
- `audit_logs` conserve les principales décisions et actions de gestion.

```mermaid
erDiagram
    USERS ||--o| CLUBS : owns
    USERS ||--o{ MEMBERSHIPS : applies
    CLUBS ||--o{ MEMBERSHIPS : receives
    CLUBS ||--o{ EVENTS : proposes
    EVENTS ||--o{ EVENT_PROGRAM : contains
    USERS ||--o{ EVENT_REGISTRATIONS : books
    EVENTS ||--o{ EVENT_REGISTRATIONS : receives
    USERS ||--o{ NOTIFICATIONS : receives
    CLUBS ||--o{ CLUB_POLES : has
    CLUBS ||--o{ CLUB_BOARD_MEMBERS : has
    USERS ||--o{ AUDIT_LOGS : performs
```

## 7. Principaux endpoints

| Action | Méthode | Contrôleur | Accès |
|---|---|---|---|
| `register`, `verify-otp`, `resend-otp`, `login` | POST | `AuthController` | Public |
| `me`, `public-data`, `clubs`, `events` | GET | `AuthController` / `PublicController` / `ClubController` / `EventController` | Public / selon rôle |
| `student-review`, `club-create`, `club-toggle`, `event-review` | POST | `AdminController` | Admin AEI |
| `admin-students`, `admin-clubs`, `admin-events` | GET | `AdminController` | Admin AEI |
| `membership-request`, `membership-cancel`, `event-register` | POST | `MembershipController` / `EventController` | Étudiant |
| `membership-review`, `club-profile`, `event-create`, `attendance` | POST | `MembershipController` / `ClubController` / `EventController` | Compte Club |
| `notifications`, `notification-read`, `profile-update`, `change-password` | GET / POST | `AccountController` | Utilisateur connecté |

Toutes les actions d'écriture passent par le jeton CSRF (`App\Security\Csrf`) et les contrôles de rôle côté serveur (`App\Security\Auth`).
