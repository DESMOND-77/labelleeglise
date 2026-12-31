# ⛪ La Belle Église Internationale Franceville - Application PHP modulaire

Application **PHP** (server-side rendering) de gestion d'église, construite sur un
**modèle de données MySQL/MariaDB**. Ce projet a été réorganisé selon une
**architecture modulaire professionnelle** inspirée de Laravel, tout en restant
**100 % compatible hébergement mutualisé** : aucune dépendance, aucun Composer,
aucun CLI, aucune installation. Il suffit de copier les fichiers dans la racine web.

- **Base de données** : `la_belle_eglise_db`
- **Contrôleur frontal** : `index.php` (toutes les URL passent par `index.php?page=...`)
- **Rendu** : server-side (PHP), JavaScript léger (Chart.js, confirmations, menu)

---

## 1. Installation

### Prérequis
- **PHP ≥ 8.0** avec `pdo_mysql` (mbstring recommandée, sinon repli automatique)
- **MySQL** ou **MariaDB ≥ 10.2**
- Un serveur web pointant vers ce dossier

### Étapes
1. **Copier le projet** dans votre dossier web (ex. `/var/www/html/labelleeglise`).
2. **Créer la base de données** et un utilisateur :

   ```sql
   CREATE DATABASE la_belle_eglise_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'lbegf'@'localhost' IDENTIFIED BY 'VOTRE_MOT_DE_PASSE';
   GRANT ALL PRIVILEGES ON la_belle_eglise_db.* TO 'lbegf'@'localhost';
   FLUSH PRIVILEGES;
   ```

3. **Copier `.env.example` en `.env`** et adapter les identifiants (base de
   données, SMTP, URL de l'application…) - voir §7.3. Ce fichier n'est jamais
   versionné (`.gitignore`) ; `Config/database.php`, `Config/app.php` et
   `Config/mail.php` lisent leurs valeurs depuis ces variables d'environnement
   (via `Bootstrap/env.php`), avec des valeurs par défaut neutres si `.env`
   est absent.
4. **Installer le schéma + les données de démonstration** (par CLI uniquement) :

   ```bash
   php install.php
   ```

   `install.php` est **bloqué par `.htaccess`** (règle `<Files "install.php">`),
   donc il ne peut **pas** être ouvert dans le navigateur. Utilisez toujours
   la ligne de commande `php install.php`.

5. Ouvrir `index.php` et se connecter.

> ⚠️ Après installation, **supprimez `install.php`**. Le relancer **réinitialise**
> entièrement la base (drop des tables + seed).

### Démarrage rapide en local

```bash
cd labelleeglise
php -S 127.0.0.1:8000
# puis http://127.0.0.1:8000/index.php
```

---

## 2. Comptes de démonstration (connexion par email)

| Email | Mot de passe | Périmètre |
|---|---|---|
| `admin@labelleeglise.ga` | `LBEGF` | Accès complet (admin) |
| `user@labelleeglise.ga` | `user1111` | Membre (pages publiques) |
| `resp.bacenta.sion@labelleeglise.ga` | `ESKLna` | Responsable du Bacenta Sion |
| `berger.eric.bongo@labelleeglise.ga` | `BergerEB1` | Berger (leader) - fiche, suivi, bacenta |

---

## 3. Structure du projet

```
labelleeglise/
├── index.php              # Point d'entrée unique (front controller)
├── install.php            # Installation (droppable en production)
├── Bootstrap/             # Autoloader PSR-4 léger + initialisation
├── Config/                # Configuration (BDD, app, auth, constantes, chemins)
├── Routes/                # Déclaration des routes (web.php)
├── app/
│   ├── Core/              # Noyau framework-libre (Router, Database, View…)
│   ├── Controllers/       # Contrôleurs (requêtes HTTP, rendu)
│   ├── Services/          # Logique métier (business layer)
│   ├── Repositories/      # Accès aux données (tout le SQL)
│   ├── Middleware/        # Auth, Admin, CSRF, Gate
│   ├── Auth/              # Session, RBAC, porte d'accès
│   ├── Helpers/           # Fonctions utilitaires
│   └── Compat/            # Wrappers de compatibilité pour les vues
├── Views/
│   ├── layouts/           # Coquille applicative
│   ├── pages/             # Templates de pages (+ forms/, partials/)
│   ├── pages/partials/    # Composants réutilisables (partiels partagés)
│   └── emails/            # Templates HTML des emails (PHPMailer)
├── Database/
│   ├── Migrations/        # Schéma SQL
│   └── Seeders/           # Données de démonstration
├── Storage/
│   ├── logs/              # Journaux
│   ├── cache/             # Cache
│   └── cache/             # Cache fichier (Storage/cache/)
├── assets/                # CSS modulaire + JS + images (public)
├── uploads/               # Photos téléversées (public)
└── docs (README, ARCHITECTURE, CONTRIBUTING, PROJECT_STRUCTURE)
```

---

## 4. Fonctionnalités

- **Authentification par email**, comptes actifs, mots de passe hachés (BCrypt).
- **Inscription publique + vérification email + validation admin** (voir §7 ci-dessous).
- **Centre de notifications** in-app (cloche topbar + page dédiée).
- **RBAC** : admin, responsable, berger (leader/pasteur/reverant), membre, porte d'accès.
- **Sections** : bacentas, centres, cultes (pointage), basontas, liste
  générale, bergers.
- **Affectation de membres aux bacentas** par leur responsable (voir §7.6).
- **Suivi & offrandes** : visites + offrandes par bacenta/centre, totaux mois/année.
- **Suivi hebdomadaire des bergers** : tableau Jour × Champ, % de réalisation.
- **Fiche berger** : infos, dîmes, examens, veillées.
- **Finances** : cumuls Bacentas/Centres, graphiques temporels, répartition,
  comparatifs par Centre/Bacenta, dîmes, retraits bus et flux consolidés.
- **Tableau de bord** : carrousel, compteurs, évolution sur 6 mois, synthèse.
- **Analyses statistiques** : pages admin dédiées pour comptes/membres,
  assiduité, rapports du jour, nouveaux membres, reporting, structure,
  formation, suivi spirituel, visites pastorales, événements, médias,
  système/PWA et tableaux croisés exécutifs.
- **Catalogue exhaustif** : `docs/graphs/catalogue_graphiques_statistiques_la_belle_eglise.md`
  recense les 201 visualisations/KPI possibles. Les pages analytiques sont
  regroupées dans le menu admin par domaine ; les pages avancées restent
  réservées au rôle `admin`.
- **Paramètres** : comptes (CRUD users) + attribution des responsables.
- **Présentation** : à propos + équipe + articles des centres.
- **Recherche globale** (admin) → fiche profil avec donut de présence.
- **PWA & mode hors ligne** : installation Android/desktop, vitrine publique
  consultable hors connexion, brouillons chiffrés et synchronisation
  idempotente des saisies autorisées (voir §8).

---

## 5. Sécurité

- Requêtes préparées PDO partout ; sorties échappées ; jetons CSRF sur tout POST.
- Mots de passe hachés (BCrypt) ; `install.php` à supprimer en production.
- `uploads/` accessible en écriture ; validation des types/images au téléversement.
- Jeton de vérification d'email généré par `random_bytes()`, stocké haché (SHA-256),
  usage unique, expiration 24h (voir §7.2).
- Rôle **toujours** forcé à `membre` côté serveur à l'inscription publique - jamais lu
  depuis la requête HTTP.
- Activation de compte et affectation aux bacentas protégées par un contrôle
  d'autorisation serveur (`AdminMiddleware`, RBAC) - jamais un simple bouton masqué.

---

## 6. Documentation

- [ARCHITECTURE.md](ARCHITECTURE.md) - décision d'architecture, principes SOLID/DRY/KISS.
- [PROJECT_STRUCTURE.md](PROJECT_STRUCTURE.md) - rôle de chaque dossier/fichier.
- [CONTRIBUTING.md](CONTRIBUTING.md) - conventions, PSR-12, workflow de contribution.
- [docs/plans/pwa-offline-sync-implementation-plan.md](docs/plans/pwa-offline-sync-implementation-plan.md) -
  spécification PWA / hors ligne ; état d'implémentation dans
  [docs/plans/pwa-offline-sync-implementation-status.md](docs/plans/pwa-offline-sync-implementation-status.md).

### 6.1 Analyses statistiques / graphiques

Le catalogue exhaustif est :

- [docs/graphs/catalogue_graphiques_statistiques_la_belle_eglise.md](docs/graphs/catalogue_graphiques_statistiques_la_belle_eglise.md)

Pages admin principales :

| `?page=` | Contenu |
|---|---|
| `accueil` | KPI actuels + M-01 à M-04/M-10/M-11/M-05/M-07/M-08/M-12 |
| `user_analytics` | Comptes, inscriptions, cumul, rôles, statuts, activation, sexe, âge, quartier, connexions |
| `user_structure` | Effectifs par Bacenta/Centre/Basonta |
| `member_extended_analytics` | M-14 à M-24 : profils, parrains, accueillants, anniversaires, Basontas, responsabilités |
| `assiduite` | PR-01/02/03/12 : statuts, taux, distribution, classement |
| `presence_extended_analytics` | PR-04 à PR-18 : types, cultes, bacentas, basontas, centres, événements, heatmap, veillées, félicitations |
| `rapport_jour_analytics` | RJ-01 à RJ-07 : présents, composition, nouveaux venus, comparaison Centre/Bacenta |
| `rapport_jour_extended_analytics` | RJ-05/RJ-08 à RJ-20 : nés de nouveau, scope, tailles, auteurs, livres, corrélations, délais |
| `nouveau_membre_analytics` | NM-01 à NM-13 : funnel, statuts, conversion, visites, intégrations, charge, réattributions, origine |
| `rapport_dashboard` | Tableau de bord reporting RP-01 à RP-06 |
| `rapport_extended_analytics` | RP-07 à RP-24 : retard, heatmap, responsables, relances, scoring, audit |
| `finances` | FI-01 à FI-05 : temporel, cumul, répartition, comparatifs |
| `finance_extended_analytics` | FI-06 à FI-21 : saisonnalité, dîmes, retraits, flux, sources, ratios |
| `structure_extended_analytics` | ST-01 à ST-15 : zones, jours, horaires, couverture, équipe, publication |
| `formation_extended_analytics` | FM-01 à FM-12 : classes, achèvement, notes, examens, formateurs, funnel |
| `spiritual_extended_analytics` | SH-01 à SH-11 : suivi hebdo, prière, méditation, thèmes, radar, observations |
| `pastoral_extended_analytics` | VS-01 à VS-06 : visites, visiteurs, bacentas, saisonnalité, documentation |
| `event_extended_analytics` | EV-01 à EV-07 : densité, durée, lieux, publication, albums, responsables |
| `media_extended_analytics` | MD-01 à MD-08 : albums, photos, téléversements, formats, FAQ |
| `system_extended_analytics` | SY-01 à SY-11 : notifications, lecture, PWA, retries, schéma, entités |
| `cross_extended_analytics` | CR-02 à CR-11 : croisements exécutifs, charge, formation, assiduité, funnel |
| `centre_health` | CR-01 : scorecard/radar/heatmap de santé Centre |

Architecture des graphiques :

- Les données SQL sont agrégées dans les repositories.
- Les contrôleurs transforment les lignes en payload Chart.js.
- `Views/layouts/layout.php` sérialise le payload dans
  `window.__LBEGF_CHARTS__`.
- `assets/js/app.js` initialise les graphiques historiques/originaux.
- `assets/js/analytics-extended.js` initialise les pages analytiques
  étendues. Chaque clé `charts.xxx` doit être indépendante.
- `analytics-extended.js` est versionné par `filemtime()` et chargé après
  `app.js`.
- Les URL CSS/JS principales utilisent aussi `filemtime()` pour le
  cache-busting.
- `.htaccess` impose `no-cache/no-store/must-revalidate` pour les pages
  PHP/HTML et les CSS/JS.
- `sw.js` utilise Network First pour les `.css`/`.js`, avec fallback Cache
  Storage uniquement si le réseau échoue. Les images restent Cache First.

Limites connues :

- `users.last_login_at` ne contient que la dernière connexion par compte.
  M-13 ne peut donc pas reconstruire toutes les connexions historiques sans
  ajouter une table `login_history`.
- Certaines visualisations du catalogue utilisent des types recommandés
  précis (heatmap, funnel, boxplot, matrice). Les pages étendues peuvent
  utiliser une approximation barres/donut tant qu’une conversion exacte
  n’a pas été ajoutée.
- Les données sensibles (dîmes, notifications, scoring nominatif) restent
  réservées aux administrateurs dans les pages analytiques actuelles.

---

## 7. Inscription publique, vérification email, validation admin, notifications, affectation

### 7.1 Vue d'ensemble du workflow

```
Visiteur → Formulaire d'inscription (?page=register)
        → Compte créé : role=membre, email_verified=0, account_status=pending
        → Email de vérification envoyé (lien ?page=verify_email&token=...)
        → Visiteur clique → email_verified=1 (account_status reste "pending")
        → Tous les comptes role=admin sont notifiés (email + notification in-app)
        → Un admin consulte la demande (Administration → Inscriptions)
        → Admin clique "Activer le compte" → account_status=active, compte_actif=1
        → Email de confirmation envoyé à l'utilisateur
        → L'utilisateur peut se connecter
        → Un responsable de bacenta voit ce membre dans "Ajouter des membres"
          (bacenta géré, section Membres) et l'affecte (transaction SQL)
```

### 7.2 Schéma de base de données

Colonnes ajoutées à `users` (ajoutées de façon idempotente - voir
`Database/Migrations/2024_01_01_000000_create_schema.php`, fonction `up()` ;
compatible ré-exécution sur une base déjà à jour) :

| Colonne                     | Type                                         | Rôle |
|------------------------------|-----------------------------------------------|------|
| `email_verified`             | `TINYINT(1) NOT NULL DEFAULT 0`               | Email confirmé via le lien reçu |
| `email_verified_at`          | `DATETIME NULL`                               | Horodatage de la confirmation |
| `verification_token`         | `VARCHAR(255) NULL`, indexé                   | **Hash SHA-256** du jeton (jamais la valeur en clair) |
| `verification_expires_at`    | `DATETIME NULL`                               | Expiration du jeton (24h après inscription) |
| `account_status`             | `ENUM('pending','active','disabled')`, défaut `pending` | Statut de validation administrative |

`compte_actif` (colonne préexistante, déjà utilisée par le login) reste
synchronisée automatiquement : `1` quand `account_status = active`, `0` sinon -
tout le code existant qui lit `compte_actif` continue de fonctionner sans
modification.

> Compatibilité ascendante : lors de la migration, tous les comptes déjà
> `compte_actif = 1` sont automatiquement marqués `email_verified = 1` et
> `account_status = 'active'`, pour ne jamais bloquer les connexions
> existantes. Le seeder de démonstration applique la même règle.

Nouvelle table `notifications` (centre de notifications in-app) :

| Colonne        | Type                                   |
|-----------------|-----------------------------------------|
| `id`            | `INT AUTO_INCREMENT PRIMARY KEY`        |
| `recipient_id`  | `INT NOT NULL` (FK `users.id`, cascade) |
| `type`          | `VARCHAR(60)` (ex. `new_registration`)  |
| `title`         | `VARCHAR(150)`                          |
| `message`       | `TEXT`                                  |
| `link`          | `VARCHAR(255)` (URL relative interne)   |
| `is_read`       | `TINYINT(1) NOT NULL DEFAULT 0`         |
| `created_at`    | `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`   |

**Étape manuelle requise après mise à jour du code** : exécuter à nouveau
`php install.php` (environnement de développement - réinitialise tout) **ou**,
en production, exécuter uniquement les nouvelles instructions idempotentes du
fichier de migration (ALTER TABLE + CREATE TABLE notifications) via un petit
script `php -r` appelant `\Database\Migrations\up()` sans passer par `down()`.
`up()` ne supprime jamais de données ; seul `down()` (appelé par `install.php`)
réinitialise la base.

### 7.3 Emails (PHPMailer)

`app/Services/MailService.php` centralise l'envoi (aucun HTML dans les
contrôleurs/services métier) via l'installation **vendorisée** de PHPMailer
(`app/Core/PHPMailer/`, mappée en PSR-4 sur le namespace `PHPMailer\PHPMailer`
dans `Bootstrap/autoload.php` - aucun Composer). Templates HTML séparés :

- `Views/emails/verify-email.php` - lien de vérification (durée 24h affichée).
- `Views/emails/registration-admin.php` - notification admin (identité,
  contact, date, statut, bouton "Voir la demande").
- `Views/emails/account-activated.php` - confirmation d'activation.

**Configuration SMTP** (`Config/mail.php`) - lue depuis des **variables
d'environnement** (jamais codées en dur) :

```
SMTP_HOST, SMTP_PORT, SMTP_USERNAME, SMTP_PASSWORD, SMTP_ENCRYPTION,
SMTP_AUTH, MAIL_FROM_ADDRESS, MAIL_FROM_NAME, APP_BASE_URL, SMTP_DEBUG
```

En local, ces variables (ainsi que `DB_HOST`/`DB_PORT`/`DB_NAME`/`DB_USER`/
`DB_PASS`/`DB_CHARSET` et `APP_NAME`/`APP_URL`/`APP_TIMEZONE`/`APP_DEBUG`/
`APP_SESSION_NAME`/`APP_UPLOAD_DIR`/`APP_MAX_UPLOAD_BYTES`) se définissent
dans un fichier `.env` à la racine (copié depuis `.env.example`, **jamais
versionné** - voir `.gitignore`), chargé automatiquement par
`Bootstrap/env.php` au tout début de `Bootstrap/init.php`. En production,
définissez plutôt les **vraies variables d'environnement du serveur**
(configuration Apache/PHP-FPM, panneau d'hébergement) : elles sont toujours
prioritaires sur `.env` si les deux existent. **Tant que `SMTP_HOST` n'est pas configuré, les
emails ne sont pas envoyés** : ils sont journalisés dans `Storage/logs/mail.log`
(et `Storage/logs/app-*.log`) sans jamais faire échouer l'inscription, la
vérification ou l'activation en cours - une erreur d'envoi est toujours
non bloquante.

### 7.4 Nouvelles routes

| Méthode | `?page=`             | Contrôleur · méthode                         | Accès |
|---------|----------------------|-----------------------------------------------|-------|
| GET     | `register`           | `RegistrationController::form`                 | Public |
| POST    | (`action=register`)  | `RegistrationController::submit`               | Public + CSRF |
| GET     | `verify_email`       | `RegistrationController::verify`               | Public (`?token=`) |
| GET     | `admin_inscriptions` | `AdminRegistrationController::index`           | Admin |
| GET     | `admin_inscription`  | `AdminRegistrationController::show`            | Admin (`?id=`) |
| POST    | (`action=admin_activate_account`) | `ActionsController::postAction`   | Admin + CSRF |
| POST    | (`action=admin_reject_account`)   | `ActionsController::postAction`   | Admin + CSRF |
| GET     | `notifications`      | `NotificationController::index`                | Connecté |
| GET     | (`action=notification_open`)         | `ActionsController::getAction` | Connecté |
| GET     | (`action=notification_mark_read`)    | `ActionsController::getAction` | Connecté |
| GET     | (`action=notification_mark_all_read`)| `ActionsController::getAction` | Connecté |
| POST    | (`action=bacenta_assign_members`)    | `ActionsController::postAction` | Responsable/Admin + CSRF |

`register` et `verify_email` sont les deux seules pages accessibles **sans
connexion** (voir `index.php`) ; toutes les autres pages ci-dessus exigent une
session active, et les pages `admin_*` exigent en plus le rôle `admin`
(`AdminMiddleware`, vérifié côté serveur).

### 7.5 Connexion

`AuthenticationService::authenticate()` distingue précisément la raison d'un
refus de connexion (email/mot de passe invalide, email non vérifié, compte
en attente de validation admin, compte désactivé) et `Views/pages/login.php`
affiche un message dédié pour chacun de ces cas.

### 7.6 Affectation des membres à un bacenta

Sur la fiche d'un bacenta (onglet **Membres**), en plus du formulaire
d'ajout existant (création d'un nouveau membre), une section **« Ajouter des
membres »** liste les comptes `role=membre`, `account_status=active`,
`email_verified=1`, sans bacenta, avec recherche (nom/prénom/email/téléphone)
et sélection multiple. Le bacenta cible n'est **jamais** accepté tel quel
depuis le formulaire : `BacentaMembershipService::authorizedBacentaId()`
revérifie qu'il fait bien partie des bacentas gérés par le responsable
courant (`RbacService::myBacentaIds()`) ou que l'utilisateur est admin.
Chaque identifiant de membre soumis est ensuite **revalidé individuellement**
(`UserRepository::findEligibleUnassignedMember()`) avant d'être affecté, le
tout dans une transaction SQL unique (`Query::transaction()`).

### 7.7 Permissions - résumé

| Action                              | Qui |
|--------------------------------------|-----|
| S'inscrire publiquement               | Tout le monde (non connecté) |
| Vérifier son email                    | Le porteur du lien reçu par email |
| Consulter la liste des inscriptions   | `role = admin` uniquement |
| Activer / refuser une inscription     | `role = admin` uniquement (contrôle serveur) |
| Voir/marquer ses notifications        | Le destinataire connecté (`recipient_id`) |
| Affecter des membres à un bacenta     | `role = admin`, ou `role = responsable` **uniquement pour les bacentas qu'il gère** |

---

## 8. PWA & mode hors ligne (vitrine + espace de gestion)

Spécification : [docs/plans/pwa-offline-sync-implementation-plan.md](docs/plans/pwa-offline-sync-implementation-plan.md).
État et recette : [docs/plans/pwa-offline-sync-implementation-status.md](docs/plans/pwa-offline-sync-implementation-status.md).

### 8.1 Ce que fait la PWA

- **Installation** de la vitrine publique et de l'espace de gestion
  (Android, desktop) : manifeste corrigé, Service Worker à la racine,
  icônes `any` + `maskable`, aucune orientation imposée.
- **Consultation hors ligne** de la vitrine publique déjà visitée et des
  ressources statiques ; page de secours avec date de dernière actualisation.
  Les pages de gestion, JSON privés, cookies, exports et `uploads/` ne sont
  **jamais** mis en cache.
- **Saisie hors ligne** des opérations explicitement autorisées
  (`Config/pwa.php`) : brouillons de rapport du jour, suivi hebdomadaire
  personnel, demande d'inscription publique (mot de passe redemandé à
  l'envoi). Brouillons chiffrés AES-GCM dans IndexedDB, cloisonnés par compte.
- **Synchronisation** au retour du réseau : jeton CSRF frais, ré-authentification,
  ré-autorisation (rôle, responsabilité, périmètre relus en base), revalidation,
  idempotence par UUID (`pwa_sync_operations`), accusés individuels, conflits
  résolus explicitement (jamais d'écrasement silencieux).
- **Écran « Données hors ligne »** (menu profil) : file d'attente, conflits,
  coffre PIN, conservation, purge par compte, journal serveur.

### 8.2 Règle fondamentale

Une saisie hors ligne n'est **ni validée ni enregistrée** tant que le serveur
ne l'a pas authentifiée, autorisée, validée et commitée. L'interface affiche
toujours « en attente de synchronisation », jamais « enregistré ».

### 8.3 Configuration et rollback

Variables `.env` (voir `.env.example`) : `PWA_ENABLED`, `PWA_OFFLINE_CAPTURE`,
`PWA_SERVICE_WORKER`, `PWA_VAULT_MODE` (`simple`|`pin`), `PWA_RETENTION_DAYS`,
`PWA_LOGOUT_POLICY`, `PWA_OP_RAPPORT_JOUR`, `PWA_OP_SUIVI_HEBDO`,
`PWA_OP_PUBLIC_REGISTER`. Chaque fonctionnalité est désactivable sans
toucher au code ; l'application classique continue de fonctionner.

### 8.4 Vérifications

```bash
php tests/pwa-smoke.php          # cohérence config/routes/manifest/SW/layouts
node --check sw.js               # syntaxe du Service Worker
for f in assets/js/pwa/*.js; do node --check "$f"; done
```
