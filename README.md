# ENSAJ Clubs

Plateforme web de gestion de la vie associative de l’ENSA El Jadida (UCD). Elle permet de découvrir les clubs et événements, de gérer les adhésions et de suivre les inscriptions étudiantes.

## Fonctionnalités

- Portail public avec catalogue des clubs et événements à venir.
- Espaces étudiant, club et administration AEI.
- Inscription étudiante avec vérification par code OTP envoyé par e-mail.
- Gestion des adhésions, événements, inscriptions, présences et notifications.
- Contrôle des rôles, jeton CSRF, requêtes PDO préparées et journal d’audit.

## Technologies

- PHP 8.1+ et MySQL 8+ ou MariaDB.
- JavaScript natif en modules ES, HTML et CSS.
- PHPMailer pour l’envoi OTP par SMTP.
- XAMPP recommandé pour le développement local sous Windows.

## Démarrage local

1. Clone le dépôt dans le répertoire de ton serveur web.
2. Démarre Apache et MySQL, puis crée la base en important `database/schema.sql` dans phpMyAdmin.
3. Importe `database/seed.sql` une seule fois pour créer les comptes et données de démonstration.
4. Copie `.env.example` en `.env`. Les valeurs par défaut conviennent à une installation XAMPP locale; ajuste les variables `DB_*` si nécessaire.
5. Installe les dépendances PHP :

   ```bash
   composer install
   ```

6. Ouvre `http://localhost/club-ensaj/public/`.

Extensions PHP nécessaires : `pdo_mysql`, `fileinfo`, `mbstring` et `openssl`.

## E-mail et OTP

L’envoi OTP utilise SMTP via PHPMailer lorsque `SMTP_HOST` est renseigné. Pour activer l’envoi réel, complète les variables SMTP dans ton fichier local `.env` avec les valeurs de ton fournisseur :

```dotenv
SMTP_HOST=
SMTP_PORT=587
SMTP_AUTH=true
SMTP_USERNAME=
SMTP_PASSWORD=
SMTP_ENCRYPTION=tls
SMTP_FROM_EMAIL=
SMTP_FROM_NAME=ENSAJ Clubs
```

L’adresse d’expédition doit être autorisée par le fournisseur. Ne publie jamais `.env` ni le mot de passe SMTP. En développement, si SMTP et `mail()` échouent, le code est écrit dans `storage/logs/outbox.log`; ce fichier est ignoré par Git. Le code OTP expire après 10 minutes par défaut.

## Comptes de démonstration

Après l’import du seed, les comptes utilisent le mot de passe initial `Admin@12345`. Ces identifiants sont réservés aux essais locaux : change-les avant tout déploiement.

| Espace | E-mail |
|---|---|
| Administrateur AEI | `admin@ucd.ac.ma` |
| Club Robotique ENSAJ | `robotique@ucd.ac.ma` |
| Enactus ENSAJ | `enactus@ucd.ac.ma` |
| Hackademy ENSAJ | `hackademy@ucd.ac.ma` |
| Civil Engineering Club | `civil@ucd.ac.ma` |
| SHIP Club ENSAJ | `ship@ucd.ac.ma` |
| Étudiant — Oussama Ettaia | `oussama@ucd.ac.ma` |

## Arborescence

```text
config/                  Configuration de l’application
database/                Schéma MySQL et données de démonstration
docs/                    Architecture et références visuelles
public/                  Point d’entrée web, API et ressources statiques
  assets/css/            Styles par base, composants et mise en page
  assets/js/             Routeur, composants et pages
  uploads/               Fichiers téléversés (non suivis par Git)
routes/                  Définition des routes API
src/                     Contrôleurs, services, sécurité et classes principales
storage/logs/             Journaux locaux (non suivis par Git)
tests/                   Suite de vérification du projet
.env.example              Modèle de configuration sans secrets
composer.json/lock        Dépendances PHP
.gitignore                Secrets, dépendances et fichiers locaux exclus
LICENSE                   Licence MIT
```

Les détails de l’architecture et du modèle de données sont dans [docs/architecture.md](docs/architecture.md).

## Vérifications

Pour lancer la suite fournie :

```bash
php tests/run.php
```

Elle vérifie la syntaxe PHP et JavaScript, la configuration, les routes et la connexion à MySQL.

## Avant tout déploiement

- Configure `APP_ENV=production`, HTTPS, un compte MySQL dédié et un compte SMTP autorisé.
- Change les mots de passe de démonstration et vérifie les comptes créés par le seed.
- Garde `.env`, les journaux et les fichiers téléversés hors du dépôt.

## Licence

Ce projet est distribué sous licence MIT. Voir [LICENSE](LICENSE).
