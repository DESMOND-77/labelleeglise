<?php

/**
 * Migration 001 - Schéma complet de la base « la_belle_eglise_db ».
 * -------------------------------------------------------------
 * Tables : centres, users, bacentas, basontas, users_basontas, cultes,
 * presences, offrandes, dimes, visites, suivi_hebdo, examens, veillees,
 * presentation, equipe, centres_presentation.
 * Bloc 20 : rapport_occurrences, rapport_occurrence_responsables,
 * rapport_reminder_logs, rapport_scoring_rules, rapport_scoring_results,
 * rapport_settings, rapport_audit_logs (+ calendrier/heure_limite centres).
 *
 * NB : ces instructions sont volontairement idempotentes-friendly
 * (voir Database\Seeders pour la réinitialisation complète).
 */

declare(strict_types=1);

namespace Database\Migrations;

use App\Core\Database;

/**
 * Crée ou met à jour le schéma.
 */
function up(): void
{
    $pdo = Database::connection();

    /** @var array<int,string> $schema */
    $schema = [
        // ---- 1. STRUCTURE PRINCIPALE ----
        "CREATE TABLE IF NOT EXISTS centres (
            id INT NOT NULL AUTO_INCREMENT,
            nom VARCHAR(100) NOT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS users (
            id INT NOT NULL AUTO_INCREMENT,
            email VARCHAR(100) NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin','leader','assistant','pasteur','reverant','membre','responsable') DEFAULT 'membre',
            nom VARCHAR(50) NOT NULL,
            prenom VARCHAR(50) NOT NULL,
            date_naissance DATE NULL,
            telephone VARCHAR(20) NULL,
            quartier VARCHAR(100) NULL,
            bacenta_id INT NULL,
            photo_de_profil VARCHAR(255) NULL,
            compte_actif TINYINT(1) DEFAULT '0',
            invite_par INT NULL,
            recu_par INT NULL,
            date_recu DATE NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_email (email),
            KEY idx_bacenta (bacenta_id),
            CONSTRAINT fk_user_invite_par FOREIGN KEY (invite_par) REFERENCES users(id) ON DELETE SET NULL,
            CONSTRAINT fk_user_recu_par   FOREIGN KEY (recu_par)   REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS bacentas (
            id INT NOT NULL AUTO_INCREMENT,
            nom VARCHAR(100) NOT NULL,
            responsable_id INT NULL,
            centre_id INT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            CONSTRAINT fk_bacenta_responsable FOREIGN KEY (responsable_id) REFERENCES users(id) ON DELETE SET NULL,
            CONSTRAINT fk_bacenta_centre      FOREIGN KEY (centre_id)      REFERENCES centres(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS basontas (
            id INT NOT NULL AUTO_INCREMENT,
            nom VARCHAR(100) NOT NULL,
            responsable_id INT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            CONSTRAINT fk_basonta_responsable FOREIGN KEY (responsable_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS users_basontas (
            user_id INT NOT NULL,
            basonta_id INT NOT NULL,
            PRIMARY KEY (user_id, basonta_id),
            CONSTRAINT fk_ub_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
            CONSTRAINT fk_ub_basonta FOREIGN KEY (basonta_id) REFERENCES basontas(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // ---- 2. ACTIVITÉS & FINANCES ----
        "CREATE TABLE IF NOT EXISTS cultes (
            id INT NOT NULL AUTO_INCREMENT,
            nom VARCHAR(100) NOT NULL,
            date_culte DATE NULL,
            heure_debut TIME NULL,
            heure_fin TIME NULL,
            responsable_id INT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            CONSTRAINT fk_culte_responsable FOREIGN KEY (responsable_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS culte_bacentas (
            culte_id INT NOT NULL,
            bacenta_id INT NOT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (culte_id, bacenta_id),
            KEY idx_culte_bacentas_bacenta (bacenta_id),
            CONSTRAINT fk_cb_culte FOREIGN KEY (culte_id) REFERENCES cultes(id) ON DELETE CASCADE,
            CONSTRAINT fk_cb_bacenta FOREIGN KEY (bacenta_id) REFERENCES bacentas(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS presences (
            id INT NOT NULL AUTO_INCREMENT,
            user_id INT NOT NULL,
            date_presence DATE NOT NULL,
            culte_id INT NULL,
            bacenta_id INT NULL,
            basonta_id INT NULL,
            centre_id INT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            CONSTRAINT fk_pres_user    FOREIGN KEY (user_id)    REFERENCES users(id)      ON DELETE CASCADE,
            CONSTRAINT fk_pres_culte   FOREIGN KEY (culte_id)   REFERENCES cultes(id)     ON DELETE CASCADE,
            CONSTRAINT fk_pres_bacenta FOREIGN KEY (bacenta_id) REFERENCES bacentas(id)   ON DELETE CASCADE,
            CONSTRAINT fk_pres_basonta FOREIGN KEY (basonta_id) REFERENCES basontas(id)   ON DELETE CASCADE,
            CONSTRAINT fk_pres_centre  FOREIGN KEY (centre_id)  REFERENCES centres(id)    ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS offrandes (
            id INT NOT NULL AUTO_INCREMENT,
            centre_id INT NULL,
            bacenta_id INT NULL,
            montant DECIMAL(12,2) NOT NULL DEFAULT 0,
            date_offrande DATE NULL,
            mois CHAR(7) NULL,
            jour_index TINYINT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            CONSTRAINT fk_off_centre  FOREIGN KEY (centre_id)  REFERENCES centres(id)  ON DELETE CASCADE,
            CONSTRAINT fk_off_bacenta FOREIGN KEY (bacenta_id) REFERENCES bacentas(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS dimes (
            id INT NOT NULL AUTO_INCREMENT,
            user_id INT NOT NULL,
            annee SMALLINT NOT NULL,
            mois TINYINT NOT NULL,
            montant DECIMAL(12,2) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_dime (user_id, annee, mois),
            CONSTRAINT fk_dime_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // ---- 3. SUIVI PASTORAL ----
        "CREATE TABLE IF NOT EXISTS visites (
            id INT NOT NULL AUTO_INCREMENT,
            visiteur_id INT NOT NULL,
            bacenta_id INT NULL,
            visite_user_id INT NULL,
            nom_visite VARCHAR(150) NULL,
            date_visite DATE NOT NULL,
            mois CHAR(7) NULL,
            semaine TINYINT NULL,
            observations TEXT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            CONSTRAINT fk_vis_visiteur   FOREIGN KEY (visiteur_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_vis_bacenta    FOREIGN KEY (bacenta_id)  REFERENCES bacentas(id) ON DELETE CASCADE,
            CONSTRAINT fk_vis_user       FOREIGN KEY (visite_user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS suivi_hebdo (
            id INT NOT NULL AUTO_INCREMENT,
            user_id INT NOT NULL,
            semaine CHAR(8) NOT NULL,
            jour VARCHAR(10) NOT NULL,
            champ VARCHAR(40) NOT NULL,
            valeur VARCHAR(255) NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_suivi (user_id, semaine, jour, champ),
            CONSTRAINT fk_suivi_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS examens (
            id INT NOT NULL AUTO_INCREMENT,
            user_id INT NOT NULL,
            nom VARCHAR(150) NOT NULL,
            date_exam DATE NULL,
            PRIMARY KEY (id),
            CONSTRAINT fk_examen_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS veillees (
            id INT NOT NULL AUTO_INCREMENT,
            user_id INT NOT NULL,
            date_veillee DATE NOT NULL,
            present TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id),
            CONSTRAINT fk_veillee_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // ---- 4. PRÉSENTATION CMS ----
        "CREATE TABLE IF NOT EXISTS presentation (
            id INT NOT NULL AUTO_INCREMENT,
            accroche TEXT NULL,
            histoire TEXT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS equipe (
            id INT NOT NULL AUTO_INCREMENT,
            user_id INT NULL,
            nom_affichage VARCHAR(150) NOT NULL,
            role_affichage VARCHAR(80) NOT NULL,
            bio TEXT NULL,
            emoji VARCHAR(8) NULL,
            photo TEXT NULL,
            categorie VARCHAR(40) NOT NULL DEFAULT 'Autre',
            PRIMARY KEY (id),
            CONSTRAINT fk_equipe_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS centres_presentation (
            id INT NOT NULL AUTO_INCREMENT,
            centre_id INT NOT NULL,
            photo TEXT NULL,
            intro TEXT NULL,
            vision TEXT NULL,
            direction TEXT NULL,
            origine TEXT NULL,
            situation_annees INT NOT NULL DEFAULT 0,
            situation_pasteurs INT NOT NULL DEFAULT 0,
            situation_bergers INT NOT NULL DEFAULT 0,
            situation_leaders INT NOT NULL DEFAULT 0,
            situation_bacentas INT NOT NULL DEFAULT 0,
            objectifs TEXT NULL,
            PRIMARY KEY (id),
            CONSTRAINT fk_cp_centre FOREIGN KEY (centre_id) REFERENCES centres(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // ---- 5. NOTIFICATIONS (centre de notifications plateforme) ----
        "CREATE TABLE IF NOT EXISTS notifications (
            id INT NOT NULL AUTO_INCREMENT,
            recipient_id INT NOT NULL,
            type VARCHAR(60) NOT NULL,
            title VARCHAR(150) NOT NULL,
            message TEXT NULL,
            link VARCHAR(255) NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_notif_recipient (recipient_id, is_read),
            CONSTRAINT fk_notif_recipient FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // ---- 6. RESPONSABILITÉS (ROLE ≠ RESPONSABILITÉ ≠ PÉRIMÈTRE) ----
        // Table polymorphe unique : user × responsibility_type × target_type
        // × target_id. `target_type` est un VARCHAR (pas un ENUM) pour que
        // de futurs types de cibles (département, province, activité,
        // événement, groupe - voir spec §49) n'exigent jamais de migration
        // de schéma. Pas de FK sur target_id (polymorphe) : l'existence de
        // la cible est validée au niveau service (ResponsibilityService).
        "CREATE TABLE IF NOT EXISTS responsibilities (
            id INT NOT NULL AUTO_INCREMENT,
            user_id INT NOT NULL,
            responsibility_type VARCHAR(30) NOT NULL DEFAULT 'manager',
            target_type VARCHAR(30) NOT NULL,
            target_id INT NOT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_responsibility (user_id, responsibility_type, target_type, target_id),
            KEY idx_resp_target (target_type, target_id),
            CONSTRAINT fk_resp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($schema as $sql) {
        $pdo->exec($sql);
    }

    /* ---- 6. Inscription publique / vérification email / statut de compte ----
     * Colonnes ajoutées à `users` de façon idempotente (ALTER TABLE ne supporte
     * pas IF NOT EXISTS de façon fiable en MySQL/MariaDB < 8/10.x) : on vérifie
     * leur existence via information_schema avant chaque ALTER.
     */
    $userColumns = [
        'email_verified'          => "ALTER TABLE users ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER role",
        'email_verified_at'       => "ALTER TABLE users ADD COLUMN email_verified_at DATETIME NULL AFTER email_verified",
        'verification_token'      => "ALTER TABLE users ADD COLUMN verification_token VARCHAR(255) NULL AFTER email_verified_at",
        'verification_expires_at' => "ALTER TABLE users ADD COLUMN verification_expires_at DATETIME NULL AFTER verification_token",
        'account_status'          => "ALTER TABLE users ADD COLUMN account_status ENUM('pending','active','disabled') NOT NULL DEFAULT 'pending' AFTER verification_expires_at",
    ];
    foreach ($userColumns as $column => $alterSql) {
        if (!column_exists($pdo, 'users', $column)) {
            $pdo->exec($alterSql);
        }
    }
    // Index utile pour retrouver un token de vérification rapidement.
    if (!index_exists($pdo, 'users', 'idx_verification_token')) {
        $pdo->exec('CREATE INDEX idx_verification_token ON users (verification_token)');
    }

    /*
     * Compatibilité ascendante : les comptes déjà actifs avant l'introduction
     * de `account_status` / `email_verified` (compte_actif = 1) sont
     * automatiquement considérés comme vérifiés + actifs, pour ne jamais
     * bloquer les connexions existantes (comptes de démonstration compris).
     * Requête idempotente : ne touche que les lignes encore à 'pending'.
     */
    $pdo->exec(
        "UPDATE users
            SET account_status = 'active',
                email_verified = 1,
                email_verified_at = COALESCE(email_verified_at, created_at, NOW())
          WHERE compte_actif = 1
            AND account_status = 'pending'"
    );

    /* Rattrapage des membres créés manuellement avec l'ancien flux.
     * L'inscription publique crée toujours un verification_token ; un compte
     * resté pending sans jeton provient donc de l'ancien CRUD manuel.
     */
    $pdo->exec("UPDATE users
                   SET account_status = 'active',
                       email_verified = 1,
                       email_verified_at = COALESCE(email_verified_at, created_at, NOW()),
                       verification_token = NULL,
                       verification_expires_at = NULL,
                       compte_actif = 1
                 WHERE account_status = 'pending'
                   AND verification_token IS NULL");

    /* ---- 7. Remaniement rôles / responsabilités ----
     * ROLE ≠ RESPONSABILITÉ ≠ PÉRIMÈTRE (voir prompts/REMANIEMENT…md).
     * 1) Étendre l'ENUM users.role avec 'berger' et 'ms' (idempotent :
     *    on ne réémet le MODIFY que si 'berger' est absent du type actuel).
     *    'responsable' est CONSERVÉ dans l'ENUM pour rollback/sécurité
     *    (une suppression de valeur ENUM est destructrice si une ligne y
     *    fait encore référence) mais n'est plus un rôle actif.
     * 2) Migrer les données : role='responsable' → role='berger' (ancien
     *    rôle = "éligible à être désigné responsable", ce que berger +
     *    responsibilities représente désormais) ; responsable_id existants
     *    (bacentas/basontas/cultes) → lignes `responsibilities`.
     */
    $roleColumnType = (string) $pdo->query(
        "SELECT COLUMN_TYPE FROM information_schema.columns
          WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'role'"
    )->fetchColumn();
    if (strpos($roleColumnType, "'berger'") === false) {
        $pdo->exec(
            "ALTER TABLE users MODIFY COLUMN role
                ENUM('admin','leader','assistant','pasteur','reverant','membre','responsable','berger','ms')
                DEFAULT 'membre'"
        );
    }

    // Migration des comptes role='responsable' → role='berger'.
    $migratedRoleCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'responsable'")->fetchColumn();
    if ($migratedRoleCount > 0) {
        $pdo->exec("UPDATE users SET role = 'berger' WHERE role = 'responsable'");
    }

    // Migration des anciennes colonnes responsable_id → table `responsibilities`
    // (une ligne par affectation non nulle existante, idempotente via la
    // contrainte UNIQUE ci-dessus : INSERT IGNORE ne duplique jamais).
    $legacyResponsibleTargets = [
        'bacenta' => 'bacentas',
        'basonta' => 'basontas',
        'cult'    => 'cultes',
    ];
    $migratedResponsibilityCounts = [];
    foreach ($legacyResponsibleTargets as $targetType => $table) {
        $rows = $pdo->query("SELECT id, responsable_id FROM `$table` WHERE responsable_id IS NOT NULL")->fetchAll(\PDO::FETCH_ASSOC);
        $count = 0;
        $ins = $pdo->prepare(
            "INSERT IGNORE INTO responsibilities (user_id, responsibility_type, target_type, target_id)
             VALUES (?, 'manager', ?, ?)"
        );
        foreach ($rows as $row) {
            // L'utilisateur référencé doit exister (FK) ; ON DELETE SET NULL
            // sur responsable_id garantit qu'un id orphelin n'est jamais présent.
            $ins->execute([(int) $row['responsable_id'], $targetType, (int) $row['id']]);
            $count += $ins->rowCount();
        }
        $migratedResponsibilityCounts[$targetType] = $count;
    }

    if (class_exists('\\App\\Core\\Logger')) {
        \App\Core\Logger::info('Migration rôles/responsabilités', [
            'users_responsable_to_berger' => $migratedRoleCount,
            'responsibilities_migrated'   => $migratedResponsibilityCounts,
        ]);
    }

    /* ---- 8. Profil utilisateur / changement d'email sécurisé / dernière connexion ----
     * Colonnes ajoutées de façon idempotente (voir bloc 6 ci-dessus pour la
     * même convention). `pending_email`/`email_change_token`/
     * `email_change_expires_at` sont DÉDIÉES au flux de changement d'email
     * (jamais partagées avec verification_token/verification_expires_at,
     * réservées à l'inscription publique). `email_change_token` stocke un
     * hash sha256 (jamais le jeton en clair), même principe que
     * verification_token.
     */
    $profileColumns = [
        'pending_email'           => "ALTER TABLE users ADD COLUMN pending_email VARCHAR(100) NULL AFTER email",
        'email_change_token'      => "ALTER TABLE users ADD COLUMN email_change_token VARCHAR(255) NULL AFTER pending_email",
        'email_change_expires_at' => "ALTER TABLE users ADD COLUMN email_change_expires_at DATETIME NULL AFTER email_change_token",
        'last_login_at'           => "ALTER TABLE users ADD COLUMN last_login_at DATETIME NULL AFTER account_status",
    ];
    foreach ($profileColumns as $column => $alterSql) {
        if (!column_exists($pdo, 'users', $column)) {
            $pdo->exec($alterSql);
        }
    }
    if (!index_exists($pdo, 'users', 'idx_email_change_token')) {
        $pdo->exec('CREATE INDEX idx_email_change_token ON users (email_change_token)');
    }

    /* ---- 9. Correction orthographe basonta « Ashers » → « Ushers » ----
     * Le ministère des placiers s'écrit « ushers ». BASONTAS_DEFAULT corrige
     * les nouvelles installations (via le seeder) ; cette requête répare les
     * bases déjà en place. Idempotente : aucun effet si la ligne n'existe
     * pas ou a déjà été renommée. `basontas.nom` n'est pas UNIQUE - aucune
     * collision de clé possible.
     */
    $pdo->exec("UPDATE basontas SET nom = 'Ushers' WHERE nom = 'Ashers'");
    /* ---- 10. M1 - Présences par occurrence -------------------------------
     * a) Récurrence hebdomadaire des unités : jour(s) de la semaine (CSV de
     *    libellés WEEK_DAYS, ex. "Vendredi" ou "Lundi,Mercredi") + plage
     *    horaire facultative. `cultes` a déjà heure_debut/heure_fin.
     * b) `presences.statut` : Présent / Absent / Excusé. Défaut 'present' -
     *    une ligne de présence existante signifiait déjà "présent".
     * c) Index d'unicité : une ligne de présence par (personne, date, unité).
     *    centre_id est inclus (des lignes "centre" existent dans la table).
     *    Déduplication préalable (idempotente) pour que la création de
     *    l'index unique ne bute pas sur d'anciens doublons.
     */
    $m1Columns = [
        ['cultes',   'jours_semaine', "ALTER TABLE cultes ADD COLUMN jours_semaine VARCHAR(60) NULL AFTER date_culte"],
        ['bacentas', 'jours_semaine', "ALTER TABLE bacentas ADD COLUMN jours_semaine VARCHAR(60) NULL"],
        ['bacentas', 'heure_debut',   "ALTER TABLE bacentas ADD COLUMN heure_debut TIME NULL"],
        ['bacentas', 'heure_fin',     "ALTER TABLE bacentas ADD COLUMN heure_fin TIME NULL"],
        ['basontas', 'jours_semaine', "ALTER TABLE basontas ADD COLUMN jours_semaine VARCHAR(60) NULL"],
        ['basontas', 'heure_debut',   "ALTER TABLE basontas ADD COLUMN heure_debut TIME NULL"],
        ['basontas', 'heure_fin',     "ALTER TABLE basontas ADD COLUMN heure_fin TIME NULL"],
    ];
    foreach ($m1Columns as [$table, $column, $alterSql]) {
        if (!column_exists($pdo, $table, $column)) {
            $pdo->exec($alterSql);
        }
    }

    if (!column_exists($pdo, 'presences', 'statut')) {
        $pdo->exec(
            "ALTER TABLE presences
                ADD COLUMN statut ENUM('present','absent','excuse') NOT NULL DEFAULT 'present' AFTER date_presence"
        );
    }

    if (!index_exists($pdo, 'presences', 'uniq_presence')) {
        // Déduplication : garder la ligne d'id minimal par clé logique.
        $pdo->exec(
            "DELETE p FROM presences p
               JOIN (
                    SELECT MIN(id) AS keep_id,
                           user_id, date_presence,
                           COALESCE(culte_id,0)   AS c,
                           COALESCE(bacenta_id,0) AS b,
                           COALESCE(basonta_id,0) AS s,
                           COALESCE(centre_id,0)  AS ce
                      FROM presences
                     GROUP BY user_id, date_presence, c, b, s, ce
                    HAVING COUNT(*) > 1
               ) d
                 ON p.user_id = d.user_id
                AND p.date_presence = d.date_presence
                AND COALESCE(p.culte_id,0)   = d.c
                AND COALESCE(p.bacenta_id,0) = d.b
                AND COALESCE(p.basonta_id,0) = d.s
                AND COALESCE(p.centre_id,0)  = d.ce
                AND p.id <> d.keep_id"
        );
        $pdo->exec(
            "CREATE UNIQUE INDEX uniq_presence
                ON presences (user_id, date_presence, culte_id, bacenta_id, basonta_id, centre_id)"
        );
    }

    /* ---- 11. M4 - Calendriers (événements + anniversaires) --------------
     * a) evenements : nom, plage date/heure, lieu, responsable, créateur.
     * b) anniversaires : saisies manuelles (personnes sans compte). Les
     *    anniversaires des membres sont dérivés de users.date_naissance.
     * c) Addendum M1 : une occurrence d'événement devient pointable -
     *    presences.evenement_id + reconstruction de l'index uniq_presence.
     */
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS evenements (
            id INT NOT NULL AUTO_INCREMENT,
            nom VARCHAR(150) NOT NULL,
            date_debut DATETIME NOT NULL,
            date_fin DATETIME NULL,
            lieu VARCHAR(150) NULL,
            responsable_id INT NULL,
            created_by INT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_evt_debut (date_debut),
            CONSTRAINT fk_evt_resp    FOREIGN KEY (responsable_id) REFERENCES users(id) ON DELETE SET NULL,
            CONSTRAINT fk_evt_creator FOREIGN KEY (created_by)     REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS anniversaires (
            id INT NOT NULL AUTO_INCREMENT,
            nom VARCHAR(150) NOT NULL,
            jour TINYINT NOT NULL,
            mois TINYINT NOT NULL,
            annee SMALLINT NULL,
            created_by INT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_anniv_mois (mois, jour),
            CONSTRAINT fk_anniv_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    if (!column_exists($pdo, 'presences', 'evenement_id')) {
        $pdo->exec("ALTER TABLE presences ADD COLUMN evenement_id INT NULL AFTER basonta_id");
        $pdo->exec("ALTER TABLE presences ADD CONSTRAINT fk_pres_evt FOREIGN KEY (evenement_id) REFERENCES evenements(id) ON DELETE CASCADE");
    }
    // Reconstruire l'index d'unicité pour inclure evenement_id (idempotent :
    // on ne le refait que si la définition actuelle ne contient pas déjà
    // 7 colonnes).
    $uniqCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.statistics
          WHERE table_schema = DATABASE() AND table_name = 'presences' AND index_name = 'uniq_presence'"
    )->fetchColumn();
    if ($uniqCount === 6) {
        $pdo->exec(
            "ALTER TABLE presences DROP INDEX uniq_presence,
             ADD UNIQUE INDEX uniq_presence (user_id, date_presence, culte_id, bacenta_id, basonta_id, centre_id, evenement_id)"
        );
    }

    /* ---- 12. M5 - Rapport du Jour des responsables de bacenta -----------
     * Un rapport par (centre, date). resp_centre_nom / resp_bacenta_nom sont
     * un INSTANTANÉ rempli côté service depuis `responsibilities` - jamais
     * saisis par le client. bacenta_id facultatif (rapport au niveau centre).
     */
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS rapports_jour (
            id INT NOT NULL AUTO_INCREMENT,
            centre_id INT NOT NULL,
            date_rapport DATE NOT NULL,
            auteur_id INT NOT NULL,
            scope_type ENUM('centre','bacenta') NOT NULL DEFAULT 'bacenta',
            scope_id INT NOT NULL,
            bacenta_id INT NULL,
            resp_centre_nom  VARCHAR(150) NULL,
            resp_bacenta_nom VARCHAR(150) NULL,
            assistants TEXT NULL,
            nb_presents       INT NOT NULL DEFAULT 0,
            nb_adultes        INT NOT NULL DEFAULT 0,
            nb_enfants        INT NOT NULL DEFAULT 0,
            nb_anciens        INT NOT NULL DEFAULT 0,
            nb_nouveaux       INT NOT NULL DEFAULT 0,
            nb_nes_de_nouveau INT NOT NULL DEFAULT 0,
            offrande DECIMAL(12,2) NOT NULL DEFAULT 0,
            livre_enseigne VARCHAR(150) NULL,
            chapitre_enseigne VARCHAR(80) NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_rapport_scope (scope_type, scope_id, date_rapport),
            KEY idx_rapport_centre_date (centre_id, date_rapport),
            KEY idx_rapport_scope (scope_type, scope_id, date_rapport),
            CONSTRAINT fk_rap_centre  FOREIGN KEY (centre_id)  REFERENCES centres(id)  ON DELETE CASCADE,
            CONSTRAINT fk_rap_auteur  FOREIGN KEY (auteur_id)  REFERENCES users(id)    ON DELETE CASCADE,
            CONSTRAINT fk_rap_bacenta FOREIGN KEY (bacenta_id) REFERENCES bacentas(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    if (!column_exists($pdo, 'offrandes', 'rapport_id')) {
        $pdo->exec('ALTER TABLE offrandes ADD COLUMN rapport_id INT NULL AFTER bacenta_id');
        $pdo->exec('ALTER TABLE offrandes ADD CONSTRAINT fk_off_rapport FOREIGN KEY (rapport_id) REFERENCES rapports_jour(id) ON DELETE CASCADE');
    }
    if (!index_exists($pdo, 'offrandes', 'uniq_off_rapport')) {
        $pdo->exec('CREATE UNIQUE INDEX uniq_off_rapport ON offrandes (rapport_id)');
    }

    /* ---- M7 - Affectation des cultes aux bacentas + portée des rapports -
     * Un culte référence explicitement les bacentas dont les membres doivent
     * être inclus dans le pointage. Les rapports du jour sont, eux, identifiés
     * par leur portée : un rapport de centre ou un rapport de bacenta.
     */
    $pdo->exec("CREATE TABLE IF NOT EXISTS culte_bacentas (
        culte_id INT NOT NULL,
        bacenta_id INT NOT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (culte_id, bacenta_id),
        KEY idx_culte_bacentas_bacenta (bacenta_id),
        CONSTRAINT fk_cb_culte FOREIGN KEY (culte_id) REFERENCES cultes(id) ON DELETE CASCADE,
        CONSTRAINT fk_cb_bacenta FOREIGN KEY (bacenta_id) REFERENCES bacentas(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    if (!column_exists($pdo, 'rapports_jour', 'scope_type')) {
        $pdo->exec("ALTER TABLE rapports_jour ADD COLUMN scope_type ENUM('centre','bacenta') NOT NULL DEFAULT 'bacenta' AFTER auteur_id");
    }
    if (!column_exists($pdo, 'rapports_jour', 'scope_id')) {
        $pdo->exec("ALTER TABLE rapports_jour ADD COLUMN scope_id INT NULL AFTER scope_type");
        $pdo->exec("UPDATE rapports_jour SET scope_type = CASE WHEN bacenta_id IS NULL THEN 'centre' ELSE 'bacenta' END, scope_id = COALESCE(bacenta_id, centre_id)");
        $pdo->exec("ALTER TABLE rapports_jour MODIFY COLUMN scope_id INT NOT NULL");
    } else {
        $pdo->exec("UPDATE rapports_jour SET scope_type = CASE WHEN bacenta_id IS NULL THEN 'centre' ELSE 'bacenta' END, scope_id = COALESCE(bacenta_id, centre_id) WHERE scope_id IS NULL OR scope_id <= 0");
    }
    if (index_exists($pdo, 'rapports_jour', 'uniq_rapport')) {
        $pdo->exec('DROP INDEX uniq_rapport ON rapports_jour');
    }
    if (!index_exists($pdo, 'rapports_jour', 'uniq_rapport_scope')) {
        $pdo->exec('CREATE UNIQUE INDEX uniq_rapport_scope ON rapports_jour (scope_type, scope_id, date_rapport)');
    }
    if (!index_exists($pdo, 'rapports_jour', 'idx_rapport_scope')) {
        $pdo->exec('CREATE INDEX idx_rapport_scope ON rapports_jour (scope_type, scope_id, date_rapport)');
    }

    /* ---- 13. M6 - Classes / Écoles post-culte (discipleship) -----------
     * classes : cursus (nom, formateur, ordre de progression, nb de modules,
     * prochaine session, actif). classe_inscrits : un inscrit par (classe,
     * user) - modules validés + statut des examens oral/écrit. Progression
     * automatique gérée côté service (ClasseService). Les 7 cursus par
     * défaut sont semés ici si la table est vide (le DatabaseSeeder fait un
     * TRUNCATE d'une liste figée et ne rejoue pas - inadapté).
     */
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS classes (
            id INT NOT NULL AUTO_INCREMENT,
            nom VARCHAR(150) NOT NULL,
            formateur_id INT NULL,
            ordre INT NOT NULL DEFAULT 0,
            nb_modules INT NOT NULL DEFAULT 1,
            prochaine_session DATE NULL,
            actif TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_classe_ordre (ordre),
            CONSTRAINT fk_classe_formateur FOREIGN KEY (formateur_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS classe_inscrits (
            id INT NOT NULL AUTO_INCREMENT,
            classe_id INT NOT NULL,
            user_id INT NOT NULL,
            modules_valides INT NOT NULL DEFAULT 0,
            exam_oral  ENUM('non_passe','reussi','echoue') NOT NULL DEFAULT 'non_passe',
            exam_ecrit ENUM('non_passe','reussi','echoue') NOT NULL DEFAULT 'non_passe',
            exam_note DECIMAL(5,2) NULL,
            exam_date DATE NULL,
            statut ENUM('inscrit','termine') NOT NULL DEFAULT 'inscrit',
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_inscrit (classe_id, user_id),
            CONSTRAINT fk_ci_classe FOREIGN KEY (classe_id) REFERENCES classes(id) ON DELETE CASCADE,
            CONSTRAINT fk_ci_user   FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    // Les notes et dates sont propres à chaque type d'examen. Les anciennes
    // colonnes restent lues pour compatibilité avec les données existantes.
    $classeEvaluationColumns = [
        'exam_oral_note'  => "ALTER TABLE classe_inscrits ADD COLUMN exam_oral_note DECIMAL(5,2) NULL AFTER exam_oral",
        'exam_oral_date'  => "ALTER TABLE classe_inscrits ADD COLUMN exam_oral_date DATE NULL AFTER exam_oral_note",
        'exam_ecrit_note' => "ALTER TABLE classe_inscrits ADD COLUMN exam_ecrit_note DECIMAL(5,2) NULL AFTER exam_ecrit",
        'exam_ecrit_date' => "ALTER TABLE classe_inscrits ADD COLUMN exam_ecrit_date DATE NULL AFTER exam_ecrit_note",
    ];
    foreach ($classeEvaluationColumns as $column => $alterSql) {
        if (!column_exists($pdo, 'classe_inscrits', $column)) {
            $pdo->exec($alterSql);
        }
    }

    // Seed idempotent des 7 cursus : uniquement si aucune classe n'existe.
    if ((int) $pdo->query('SELECT COUNT(*) FROM classes')->fetchColumn() === 0) {
        $cursus = [
            'Manuel du nouveau croyant',
            'Sept grands principes',
            'Ce que signifie être un chrétien fort',
            'École de la fondation solide',
            'École de la vie victorieuse',
            'École de la parole',
            "École de l'apologétique",
        ];
        $ins = $pdo->prepare('INSERT INTO classes (nom, ordre, nb_modules, actif) VALUES (?, ?, 1, 1)');
        foreach ($cursus as $i => $nom) {
            $ins->execute([$nom, $i + 1]);
        }
    }

    /* ---- 14. M2 - Budget Bus du dimanche par centre -------------------
     * Sommes retirées / collectées par centre pour le bus du dimanche.
     * Une ligne = un mouvement (centre, date, montant, observations).
     * Les sous-totaux (par centre, par mois) et le total année sont
     * calculés à la volée côté service - aucune donnée dérivée stockée.
     */
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS bus_budget (
            id INT NOT NULL AUTO_INCREMENT,
            centre_id INT NOT NULL,
            date_retrait DATE NOT NULL,
            montant DECIMAL(12,2) NOT NULL DEFAULT 0,
            observations TEXT NULL,
            created_by INT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_bus_centre_date (centre_id, date_retrait),
            CONSTRAINT fk_bus_centre  FOREIGN KEY (centre_id)  REFERENCES centres(id) ON DELETE CASCADE,
            CONSTRAINT fk_bus_creator FOREIGN KEY (created_by) REFERENCES users(id)   ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    /* ---- 15. Site public (landing page) -------------------------------
     * Contenus publics administrables : champs publics des centres (adresse,
     * contact, itinéraire, drapeau `publie` - 0 par défaut : un centre n'est
     * jamais exposé tant qu'un admin ne l'a pas validé), horaires de culte
     * par centre, et paramètres clé/valeur du site (identité, contacts,
     * réseaux sociaux, lien de direct). Aucune donnée n'est semée : une
     * valeur inconnue reste vide et n'est pas affichée.
     */
    $centreColumns = [
        'adresse'        => "ALTER TABLE centres ADD COLUMN adresse VARCHAR(255) NULL",
        'quartier'       => "ALTER TABLE centres ADD COLUMN quartier VARCHAR(100) NULL",
        'ville'          => "ALTER TABLE centres ADD COLUMN ville VARCHAR(100) NULL",
        'itineraire_url' => "ALTER TABLE centres ADD COLUMN itineraire_url VARCHAR(500) NULL",
        'telephone'      => "ALTER TABLE centres ADD COLUMN telephone VARCHAR(30) NULL",
        'whatsapp'       => "ALTER TABLE centres ADD COLUMN whatsapp VARCHAR(30) NULL",
        'email'          => "ALTER TABLE centres ADD COLUMN email VARCHAR(150) NULL",
        'publie'         => "ALTER TABLE centres ADD COLUMN publie TINYINT(1) NOT NULL DEFAULT 0",
    ];
    foreach ($centreColumns as $column => $alterSql) {
        if (!column_exists($pdo, 'centres', $column)) {
            $pdo->exec($alterSql);
        }
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS centre_horaires (
            id INT NOT NULL AUTO_INCREMENT,
            centre_id INT NOT NULL,
            libelle VARCHAR(100) NOT NULL,
            jours VARCHAR(100) NOT NULL,
            heure_debut TIME NOT NULL,
            heure_fin TIME NULL,
            ordre INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            KEY idx_horaire_centre (centre_id, ordre),
            CONSTRAINT fk_horaire_centre FOREIGN KEY (centre_id) REFERENCES centres(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    // Équipe et événements : exposés publiquement uniquement si `publie` = 1
    // (0 par défaut - les lignes existantes ne deviennent jamais publiques seules).
    if (!column_exists($pdo, 'equipe', 'publie')) {
        $pdo->exec("ALTER TABLE equipe ADD COLUMN publie TINYINT(1) NOT NULL DEFAULT 0");
    }
    if (!column_exists($pdo, 'evenements', 'publie')) {
        $pdo->exec("ALTER TABLE evenements ADD COLUMN publie TINYINT(1) NOT NULL DEFAULT 0");
    }
    if (!column_exists($pdo, 'evenements', 'description')) {
        $pdo->exec("ALTER TABLE evenements ADD COLUMN description TEXT NULL");
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS site_settings (
            cle VARCHAR(60) NOT NULL,
            valeur TEXT NULL,
            PRIMARY KEY (cle)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    /* ---- 16. Landing publique v2 (spec unifiée 1.0) -------------
     * Ajouts purement additifs pour les sections conditionnelles :
     * FAQ publique, descriptions publiques des bacentas (prière) et
     * basontas (groupes/services), responsable public d'un centre
     * (texte libre - jamais un id `users`), affiche et lien
     * d'inscription d'un événement public. Tout reste masqué tant
     * qu'aucune donnée n'est publiée (`publie` = 0 par défaut).
     */
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS faq_publique (
            id INT NOT NULL AUTO_INCREMENT,
            question VARCHAR(255) NOT NULL,
            reponse TEXT NOT NULL,
            ordre INT NOT NULL DEFAULT 0,
            publie TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $ministryColumns = [
        ['bacentas', 'description_publique', 'ALTER TABLE bacentas ADD COLUMN description_publique TEXT NULL'],
        ['bacentas', 'publie', 'ALTER TABLE bacentas ADD COLUMN publie TINYINT(1) NOT NULL DEFAULT 0'],
        ['basontas', 'description_publique', 'ALTER TABLE basontas ADD COLUMN description_publique TEXT NULL'],
        ['basontas', 'publie', 'ALTER TABLE basontas ADD COLUMN publie TINYINT(1) NOT NULL DEFAULT 0'],
    ];
    foreach ($ministryColumns as [$table, $column, $alterSql]) {
        if (!column_exists($pdo, $table, $column)) {
            $pdo->exec($alterSql);
        }
    }

    if (!column_exists($pdo, 'centres', 'responsable_public')) {
        $pdo->exec('ALTER TABLE centres ADD COLUMN responsable_public VARCHAR(150) NULL');
    }

    $eventPublicColumns = [
        'affiche'          => 'ALTER TABLE evenements ADD COLUMN affiche TEXT NULL',
        'lien_inscription' => 'ALTER TABLE evenements ADD COLUMN lien_inscription VARCHAR(500) NULL',
    ];
    foreach ($eventPublicColumns as $column => $alterSql) {
        if (!column_exists($pdo, 'evenements', $column)) {
            $pdo->exec($alterSql);
        }
    }

    /* ---- 17. Nouveaux membres (suivi pré-intégration) -------------------
     * Une nouvelle personne enregistrée via ce flux reste dans `users`
     * (même id, mêmes colonnes nom/prenom/telephone/quartier/date_naissance/
     * bacenta_id réutilisées) mais sans accès de connexion tant qu'elle n'est
     * pas intégrée : `nouveaux_membres` est une table annexe 1:1 (user_id
     * UNIQUE) qui porte le workflow (statut, responsable de suivi, date de
     * première visite, observations, intégration). La liste générale des
     * membres exclut toute ligne `users` ayant un `nouveaux_membres.statut`
     * différent de 'integre' (voir MemberRepository::generale()) - les
     * membres déjà existants (aucune ligne `nouveaux_membres`) ne sont
     * jamais reclassés. `is_culte_dimanche` marque, parmi les cultes
     * existants, celui/ceux comptant pour les 3 présences exigées avant
     * intégration (présences stockées dans `presences`, table déjà
     * existante, sans nouvelle colonne).
     */
    if (!column_exists($pdo, 'users', 'sexe')) {
        $pdo->exec("ALTER TABLE users ADD COLUMN sexe ENUM('M','F') NULL AFTER date_naissance");
    }
    if (!column_exists($pdo, 'cultes', 'is_culte_dimanche')) {
        $pdo->exec("ALTER TABLE cultes ADD COLUMN is_culte_dimanche TINYINT(1) NOT NULL DEFAULT 0 AFTER jours_semaine");
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS nouveaux_membres (
            id INT NOT NULL AUTO_INCREMENT,
            user_id INT NOT NULL,
            statut ENUM('nouveau','en_suivi','pret_integration','integre') NOT NULL DEFAULT 'nouveau',
            responsable_id INT NULL,
            date_premiere_visite DATE NULL,
            observations TEXT NULL,
            date_integration DATETIME NULL,
            integre_par INT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_nm_user (user_id),
            KEY idx_nm_responsable (responsable_id),
            KEY idx_nm_statut (statut),
            CONSTRAINT fk_nm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_nm_responsable FOREIGN KEY (responsable_id) REFERENCES users(id) ON DELETE SET NULL,
            CONSTRAINT fk_nm_integre_par FOREIGN KEY (integre_par) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS nouveaux_membres_attributions (
            id INT NOT NULL AUTO_INCREMENT,
            nouveau_membre_id INT NOT NULL,
            responsable_id INT NULL,
            attribue_par INT NOT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_nma_nm (nouveau_membre_id),
            CONSTRAINT fk_nma_nm FOREIGN KEY (nouveau_membre_id) REFERENCES nouveaux_membres(id) ON DELETE CASCADE,
            CONSTRAINT fk_nma_responsable FOREIGN KEY (responsable_id) REFERENCES users(id) ON DELETE SET NULL,
            CONSTRAINT fk_nma_attribue_par FOREIGN KEY (attribue_par) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    /* ---- 18. Observation de l'administration sur le Suivi Hebdo. des Bergers ----
     * Additif pur : ne touche à aucune colonne/table existante. `suivi_hebdo`
     * reste une matrice (user_id, semaine, jour, champ) inchangée ; cette
     * nouvelle table porte UNE observation par fiche (user_id + semaine),
     * donc la même clé logique que la fiche elle-même - jamais rattachée au
     * seul compte de l'utilisateur qui l'a écrite. Une seule valeur courante
     * (pas d'historique multi-versions : non demandé, rien d'existant à
     * réutiliser) mais updated_by/updated_at tracent qui/quand.
     */
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS suivi_hebdo_observations (
            id INT NOT NULL AUTO_INCREMENT,
            user_id INT NOT NULL,
            semaine CHAR(8) NOT NULL,
            observation TEXT NULL,
            updated_by INT NULL,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_suivi_obs (user_id, semaine),
            CONSTRAINT fk_suivi_obs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_suivi_obs_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    /* ---- 19. Albums / Galerie multimédia ----------------
    * Albums publiés sur le site public, liés optionnellement à un événement.
    * Chaque album contient plusieurs photos avec légendes et ordre de tri.
    */
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS albums (
            id INT NOT NULL AUTO_INCREMENT,
            titre VARCHAR(150) NOT NULL,
            description TEXT NULL,
            couverture TEXT NULL,
            categorie VARCHAR(60) NULL,
            annee SMALLINT NULL,
            publie TINYINT(1) NOT NULL DEFAULT 0,
            archive TINYINT(1) NOT NULL DEFAULT 0,
            evenement_id INT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_album_annee (annee),
            KEY idx_album_categorie (categorie),
            KEY idx_album_publie (publie),
            CONSTRAINT fk_album_evenement FOREIGN KEY (evenement_id) REFERENCES evenements(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS album_photos (
            id INT NOT NULL AUTO_INCREMENT,
            album_id INT NOT NULL,
            fichier TEXT NOT NULL,
            legende VARCHAR(255) NULL,
            position INT NOT NULL DEFAULT 0,
            publie TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_photo_album (album_id),
            KEY idx_photo_position (album_id, position),
            CONSTRAINT fk_photo_album FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    /* ---- 20. Suivi des Rapports du Jour (occurrences, rappels, barème) --
     * Additif pur. Calendrier explicite des centres (calqué sur celui des
     * bacentas/cultes : jours CSV WEEK_DAYS + plage horaire facultative) et
     * heure limite FIXE par calendrier (jamais « fin de réunion + X », voir
     * §16.3 du plan) : l'heure limite est capturée dans `due_at` à la
     * génération de l'occurrence. Aucune heure limite configurable ⇒
     * `due_at` reste NULL et l'administration voit une erreur de
     * configuration (jamais d'heure inventée).
     *
     * Tables nouvelles :
     * - rapport_occurrences : échéances attendues (1 par réunion planifiée,
     *   centre OU bacenta - §16.1). `centre_id` dénormalisé (bacenta ⇒
     *   centre parent à la génération) pour les filtres de périmètre.
     *   `credited_user_id` / `submitted_by_user_id` renseignés de façon
     *   ATOMIQUE dans la transaction de sauvegarde du rapport : le premier
     *   dépôt valide gagne (UPDATE … WHERE credited_user_id IS NULL).
     *   Un rapport soumis par un tiers (non responsable) satisfait
     *   l'occurrence sans attribuer de crédit (§16.2, règle « pour le
     *   compte de »).
     * - rapport_occurrence_responsables : tous les responsables de
     *   l'occurrence allaient être notifiés ; statut individuel distinct
     *   (credited / filled_by_other / missing) - le crédit n'est JAMAIS
     *   double-compté.
     * - rapport_reminder_logs : journal + idempotence (clé unique) des
     *   rappels (préventif / échéance / relance / manuel) par canal.
     * - rapport_scoring_rules / _results : barème configurable + résultats
     *   historisés (rules_version + message_snapshot ⇒ l'historique n'est
     *   jamais réécrit par un changement de configuration).
     * - rapport_settings : paramètres globaux du module (clé/valeur).
     * - rapport_audit_logs : journal des modifications de barème,
     *   calendriers, annulations et relances manuelles.
     */

    // 20a. Calendrier explicite des centres (mêmes conventions que bacentas).
    $centreCalendarColumns = [
        'jours_semaine' => "ALTER TABLE centres ADD COLUMN jours_semaine VARCHAR(60) NULL AFTER nom",
        'heure_debut'   => "ALTER TABLE centres ADD COLUMN heure_debut TIME NULL AFTER jours_semaine",
        'heure_fin'     => "ALTER TABLE centres ADD COLUMN heure_fin TIME NULL AFTER heure_debut",
        'heure_limite'  => "ALTER TABLE centres ADD COLUMN heure_limite TIME NULL AFTER heure_fin",
    ];
    foreach ($centreCalendarColumns as $column => $alterSql) {
        if (!column_exists($pdo, 'centres', $column)) {
            $pdo->exec($alterSql);
        }
    }
    if (!column_exists($pdo, 'bacentas', 'heure_limite')) {
        $pdo->exec("ALTER TABLE bacentas ADD COLUMN heure_limite TIME NULL AFTER heure_fin");
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS rapport_occurrences (
            id INT NOT NULL AUTO_INCREMENT,
            scope_type ENUM('centre','bacenta') NOT NULL,
            scope_id INT NOT NULL,
            centre_id INT NOT NULL,
            report_date DATE NOT NULL,
            due_at DATETIME NULL,
            status ENUM('pending','due','overdue','filled_on_time','filled_late','cancelled') NOT NULL DEFAULT 'pending',
            submitted_report_id INT NULL,
            submitted_by_user_id INT NULL,
            credited_user_id INT NULL,
            submitted_at DATETIME NULL,
            cancelled_at DATETIME NULL,
            cancelled_by INT NULL,
            cancellation_reason VARCHAR(255) NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_rapport_occurrence (scope_type, scope_id, report_date),
            KEY idx_rapport_occ_date (report_date, status),
            KEY idx_rapport_occ_due (due_at),
            KEY idx_rapport_occ_centre (centre_id, report_date),
            KEY idx_rapport_occ_credited (credited_user_id),
            CONSTRAINT fk_rapport_occ_report       FOREIGN KEY (submitted_report_id)  REFERENCES rapports_jour(id) ON DELETE SET NULL,
            CONSTRAINT fk_rapport_occ_submitted_by FOREIGN KEY (submitted_by_user_id) REFERENCES users(id)         ON DELETE SET NULL,
            CONSTRAINT fk_rapport_occ_credited     FOREIGN KEY (credited_user_id)     REFERENCES users(id)         ON DELETE SET NULL,
            CONSTRAINT fk_rapport_occ_cancelled_by FOREIGN KEY (cancelled_by)         REFERENCES users(id)         ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS rapport_occurrence_responsables (
            id INT NOT NULL AUTO_INCREMENT,
            occurrence_id INT NOT NULL,
            user_id INT NOT NULL,
            individual_status ENUM('missing','credited','filled_by_other','cancelled') NOT NULL DEFAULT 'missing',
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_rapport_occ_resp (occurrence_id, user_id),
            KEY idx_rapport_occ_resp_user (user_id, individual_status),
            CONSTRAINT fk_rapport_occ_resp_occurrence FOREIGN KEY (occurrence_id) REFERENCES rapport_occurrences(id) ON DELETE CASCADE,
            CONSTRAINT fk_rapport_occ_resp_user       FOREIGN KEY (user_id)       REFERENCES users(id)               ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS rapport_reminder_logs (
            id INT NOT NULL AUTO_INCREMENT,
            occurrence_id INT NOT NULL,
            recipient_user_id INT NOT NULL,
            reminder_type ENUM('preventif','echeance','relance','manuel') NOT NULL,
            channel ENUM('inapp','email') NOT NULL,
            status ENUM('pending','sent','failed','skipped','cancelled') NOT NULL DEFAULT 'pending',
            idempotency_key VARCHAR(190) NOT NULL,
            attempt_count INT NOT NULL DEFAULT 0,
            last_error VARCHAR(255) NULL,
            sent_at DATETIME NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_rapport_reminder_idem (idempotency_key),
            UNIQUE KEY uniq_rapport_reminder (occurrence_id, recipient_user_id, reminder_type, channel),
            KEY idx_rapport_reminder_recipient (recipient_user_id, status),
            CONSTRAINT fk_rapport_reminder_occurrence FOREIGN KEY (occurrence_id)     REFERENCES rapport_occurrences(id) ON DELETE CASCADE,
            CONSTRAINT fk_rapport_reminder_user       FOREIGN KEY (recipient_user_id) REFERENCES users(id)               ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS rapport_scoring_rules (
            id INT NOT NULL AUTO_INCREMENT,
            name VARCHAR(80) NOT NULL,
            period_type VARCHAR(20) NOT NULL DEFAULT 'all',
            min_rate DECIMAL(5,2) NOT NULL,
            max_rate DECIMAL(5,2) NOT NULL,
            level_key VARCHAR(30) NOT NULL,
            label VARCHAR(80) NOT NULL,
            message_template TEXT NOT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            created_by INT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_rapport_scoring_active (is_active, sort_order),
            CONSTRAINT fk_rapport_scoring_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS rapport_scoring_results (
            id INT NOT NULL AUTO_INCREMENT,
            user_id INT NOT NULL,
            period_type ENUM('week','month','cumul') NOT NULL,
            period_start DATE NOT NULL,
            period_end DATE NOT NULL,
            expected_count INT NOT NULL DEFAULT 0,
            submitted_count INT NOT NULL DEFAULT 0,
            on_time_count INT NOT NULL DEFAULT 0,
            late_count INT NOT NULL DEFAULT 0,
            completion_rate DECIMAL(5,2) NULL,
            punctuality_rate DECIMAL(5,2) NULL,
            level_key VARCHAR(30) NULL,
            message_snapshot TEXT NULL,
            rules_version VARCHAR(64) NULL,
            notified_at DATETIME NULL,
            notified_level_key VARCHAR(30) NULL,
            calculated_at DATETIME NOT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_rapport_scoring_result (user_id, period_type, period_start, period_end),
            KEY idx_rapport_scoring_user (user_id, period_type),
            CONSTRAINT fk_rapport_scoring_result_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS rapport_settings (
            cle VARCHAR(80) NOT NULL,
            valeur TEXT NULL,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (cle)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS rapport_audit_logs (
            id INT NOT NULL AUTO_INCREMENT,
            actor_user_id INT NULL,
            action VARCHAR(60) NOT NULL,
            entity_type VARCHAR(40) NULL,
            entity_id INT NULL,
            details TEXT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_rapport_audit_action (action, created_at),
            CONSTRAINT fk_rapport_audit_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    // 20b. Paramètres par défaut (insérés seulement s'ils sont absents -
    // jamais écrasés par une re-migration).
    $defaultSettings = [
        'heure_limite_defaut'     => '',   // ⚠ vide = erreur de configuration signalée, JAMAIS d'heure inventée (§16.3)
        'grace_minutes'           => '720',
        'rappel_preventif_enabled'=> '1',
        'rappel_preventif_heure'  => '18:00',
        'rappel_echeance_enabled' => '1',
        'rappel_relance_enabled'  => '1',
        'rappel_relance_heure'    => '09:00',
        'channel_inapp_enabled'   => '1',
        'channel_email_enabled'   => '1',
        'reminder_max_attempts'   => '3',
        'bilan_hebdo_enabled'     => '1',
        'bilan_hebdo_heure'       => '08:00',
        'bilan_mensuel_enabled'   => '1',
        'bilan_mensuel_heure'     => '08:00',
        'felicitations_enabled'   => '1',
        'cumul_start_default'     => '',   // vide = « Non évalué » si aucune affectation trouvée (§16.7)
    ];
    // Jeton de déclenchement web du cron : généré une seule fois, jamais réinitialisé par une re-migration.
    $cronTokenExists = (int) $pdo->query("SELECT COUNT(*) FROM rapport_settings WHERE cle = 'cron_token'")->fetchColumn();
    if ($cronTokenExists === 0) {
        $token = bin2hex(random_bytes(16));
        $pdo->prepare('INSERT INTO rapport_settings (cle, valeur) VALUES (?, ?)')->execute(['cron_token', $token]);
    }
    $settingStmt = $pdo->prepare('INSERT IGNORE INTO rapport_settings (cle, valeur) VALUES (?, ?)');
    foreach ($defaultSettings as $cle => $valeur) {
        $settingStmt->execute([$cle, $valeur]);
    }

    // 20c. Barème par défaut (§3.3/§16.5) - inséré seulement si vide.
    $rulesCount = (int) $pdo->query('SELECT COUNT(*) FROM rapport_scoring_rules')->fetchColumn();
    if ($rulesCount === 0) {
        $defaultRules = [
            ['Barème Rapports du Jour', 'all', 100.00, 100.00, 'exemplaire', 'Exemplaire', "Félicitations ! Toutes vos échéances ont été respectées.", 10],
            ['Barème Rapports du Jour', 'all', 90.00,  100.00, 'excellent',  'Excellent',  "Excellent engagement, continuez ainsi !", 20],
            ['Barème Rapports du Jour', 'all', 75.00,   90.00, 'tres_bien',  'Très bien',  "Bravo pour votre régularité et vos efforts.", 30],
            ['Barème Rapports du Jour', 'all', 50.00,   75.00, 'a_encourager', 'À encourager', "Votre progression est encourageante, poursuivez vos efforts.", 40],
            ['Barème Rapports du Jour', 'all',  0.00,   50.00, 'a_accompagner', 'À accompagner', "Nous vous encourageons à reprendre un rythme régulier.", 50],
        ];
        $ruleStmt = $pdo->prepare(
            'INSERT INTO rapport_scoring_rules (name, period_type, min_rate, max_rate, level_key, label, message_template, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($defaultRules as $rule) {
            $ruleStmt->execute($rule);
        }
    }

    /* ---- 21. PWA - Journal d'idempotence de la synchronisation hors ligne ----
     * Plan `docs/plans/pwa-offline-sync-implementation-plan.md` §7.3.
     *
     * Une ligne = une opération métier envoyée par le client hors ligne,
     * identifiée par un UUID généré côté client. La contrainte UNIQUE sur
     * `operation_id` est ce qui garantit qu'une opération rejouée (réponse
     * réseau perdue, lot partiellement traité, double clic) n'est jamais
     * appliquée deux fois.
     *
     * Aucune donnée de formulaire n'est stockée ici : uniquement l'empreinte
     * SHA-256 du payload (détection de l'anomalie « même UUID, contenu
     * différent »), l'état final, l'entité produite et l'accusé de réception
     * amputé de l'état serveur (rechargé à la demande en cas de conflit).
     */
    $pdo->exec("CREATE TABLE IF NOT EXISTS pwa_sync_operations (
        id INT NOT NULL AUTO_INCREMENT,
        operation_id CHAR(36) NOT NULL,
        user_id INT NULL,
        account_scope VARCHAR(32) NULL,
        op_type VARCHAR(40) NOT NULL,
        op_action VARCHAR(40) NOT NULL,
        schema_version SMALLINT NOT NULL DEFAULT 1,
        payload_hash CHAR(64) NOT NULL,
        entity_type VARCHAR(40) NULL,
        entity_id INT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'processing',
        result_code VARCHAR(40) NULL,
        result_message VARCHAR(255) NULL,
        ack_json MEDIUMTEXT NULL,
        attempts INT NOT NULL DEFAULT 1,
        correlation_id CHAR(36) NOT NULL,
        ip_hash CHAR(64) NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_pwa_operation (operation_id),
        KEY idx_pwa_user_status (user_id, status),
        KEY idx_pwa_entity (entity_type, entity_id),
        KEY idx_pwa_public_rate (ip_hash, created_at),
        CONSTRAINT fk_pwa_sync_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");


    // ---- 22. Félicitations liées au pointage des présences ----
    $pdo->exec("CREATE TABLE IF NOT EXISTS presence_felicitation_rules (
        id INT NOT NULL AUTO_INCREMENT,
        min_present INT NOT NULL,
        max_present INT NULL,
        label VARCHAR(80) NOT NULL,
        message_template VARCHAR(500) NOT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_by INT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_presence_felicitation_range (is_active, min_present, max_present),
        CONSTRAINT fk_presence_felicitation_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS presence_felicitation_logs (
        id INT NOT NULL AUTO_INCREMENT,
        unit_type VARCHAR(20) NOT NULL,
        unit_id INT NOT NULL,
        attendance_date DATE NOT NULL,
        present_count INT NOT NULL,
        rule_id INT NULL,
        message_snapshot VARCHAR(500) NOT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_presence_felicitation (unit_type, unit_id, attendance_date),
        CONSTRAINT fk_presence_felicitation_rule FOREIGN KEY (rule_id) REFERENCES presence_felicitation_rules(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $presenceRuleCount = (int) $pdo->query('SELECT COUNT(*) FROM presence_felicitation_rules')->fetchColumn();
    if ($presenceRuleCount === 0) {
        $defaults = [
            [1, 9, 'Encourageant', 'Merci pour votre engagement ! Vous étiez {presents} présent(s) le {date}.'],
            [10, 19, 'Belle mobilisation', 'Bravo ! Votre réunion a rassemblé {presents} personnes le {date}.'],
            [20, 39, 'Grande mobilisation', 'Félicitations pour cette belle mobilisation de {presents} personnes le {date} !'],
            [40, null, 'Mobilisation exceptionnelle', 'Quelle belle mobilisation ! {presents} personnes présentes le {date}. Félicitations !'],
        ];
        $stmt = $pdo->prepare('INSERT INTO presence_felicitation_rules (min_present, max_present, label, message_template) VALUES (?, ?, ?, ?)');
        foreach ($defaults as $row) {
            $stmt->execute($row);
        }
    }

    $pdo->prepare('INSERT IGNORE INTO rapport_settings (cle, valeur) VALUES (?, ?)')->execute(['presence_felicitations_enabled', '1']);

}

/** Vérifie si une colonne existe déjà (idempotence des ALTER TABLE). */
function column_exists(\PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.columns
          WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

/** Vérifie si un index existe déjà (idempotence des CREATE INDEX). */
function index_exists(\PDO $pdo, string $table, string $index): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.statistics
          WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?'
    );
    $stmt->execute([$table, $index]);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Supprime toutes les tables (dans l'ordre FK-safe).
 */
function down(): void
{
    $pdo = Database::connection();
    $tables = ['pwa_sync_operations', 'presence_felicitation_logs', 'presence_felicitation_rules', 'rapport_audit_logs', 'rapport_scoring_results', 'rapport_scoring_rules', 'rapport_reminder_logs', 'rapport_occurrence_responsables', 'rapport_occurrences', 'rapport_settings', 'suivi_hebdo_observations', 'nouveaux_membres_attributions', 'nouveaux_membres', 'faq_publique', 'site_settings', 'centre_horaires', 'responsibilities', 'notifications', 'users_basontas', 'presences', 'evenements', 'anniversaires', 'rapports_jour', 'bus_budget', 'classe_inscrits', 'classes', 'offrandes', 'visites', 'suivi_hebdo', 'dimes',
               'examens', 'veillees', 'cultes', 'basontas', 'bacentas', 'users',
               'centres_presentation', 'equipe', 'presentation', 'centres',
               'album_photos', 'albums'];
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($tables as $t) {
        $pdo->exec("DROP TABLE IF EXISTS `$t`");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
}
