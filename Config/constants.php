<?php

/**
 * Constantes métier de l'application.
 * (anciennement config.php : rôles, sections, champs, libellés…)
 */

declare(strict_types=1);

// Rôles (enum de la table users). ROLE ≠ RESPONSABILITÉ ≠ PÉRIMÈTRE - voir
// docs/roles-and-permissions.md. `responsable` reste dans l'ENUM SQL pour
// compatibilité/rollback (voir migration) mais n'est plus un rôle actif :
// il a été remplacé par `berger` + le modèle de responsabilités.
define('ROLE_LABELS', [
    'admin'     => 'Administrateur',
    'pasteur'   => 'Pasteur',
    'reverant'  => 'Révérend',
    'berger'    => 'Berger',
    'ms'        => 'MS',
    'leader'    => 'Leader',
    'membre'    => 'Membre',
    'assistant' => 'Assistant',
]);

/*
 * Trois regroupements de rôles, DISTINCTS et NE DEVANT JAMAIS être
 * conflatés (voir prompts/REMANIEMENT…md §11) :
 *
 * - BERGER_ROLES : rôles ayant une fiche berger + un suivi hebdomadaire
 *   PERSONNELS, et un périmètre "bacenta d'appartenance" verrouillé
 *   (users.bacenta_id). Comportement historique préservé pour
 *   leader/pasteur/reverant ; berger/ms nouvellement inclus.
 * - CENTER_BACENTA_RESPONSIBILITY_ROLES : rôles pouvant RECEVOIR une
 *   responsabilité de centre ou de bacenta (table `responsibilities`).
 * - CULT_RESPONSIBILITY_ROLES : rôles pouvant RECEVOIR une responsabilité
 *   de culte.
 * - WEEKLY_FOLLOWUP_ROLES : rôles disposant de la permission
 *   `weekly_followup.manage_own` (admin inclus : accès global en lecture).
 */
define('BERGER_ROLES', ['pasteur', 'reverant', 'berger', 'ms']);
define('CENTER_BACENTA_RESPONSIBILITY_ROLES', ['berger', 'ms', 'pasteur']);
define('CULT_RESPONSIBILITY_ROLES', ['pasteur', 'reverant']);
define('WEEKLY_FOLLOWUP_ROLES', ['admin', 'pasteur', 'reverant', 'berger', 'ms', 'leader']);

/* ---------- Constantes métier ---------- */

define('BACENTAS_DEFAULT', ['Sion', 'Bethel']);
define('BASONTAS_DEFAULT', ['Chorale', 'Ushers', 'Film Start', 'Perfect Sound', 'Akwaba', 'Singing Start']);
define('CULTES_DEFAULT', ["Culte d'Impact", 'Culte Aman', 'Cultes Tschalac', 'Culte des Leaders']);

define('SECTION_LABELS', [
    'apropos'            => 'Présentation de l\'église',
    'centresPresentation' => 'Présentation des centres',
    'accueil'            => 'Accueil',
    'assiduite'          => 'Assiduité & présences',
    'bacentas'           => 'Bacentas',
    'centres'            => 'Centres',
    'cultes'             => 'Cultes',
    'basontas'           => 'Basontas',
    'structure_extended_analytics' => 'Structure - analyses avancées',
    'nouveaux_membres'   => 'Nouveaux membres',
    'nouveau_membre_analytics' => 'Entonnoir nouveaux membres',
    'centre_health' => 'Santé des centres',
    'cross_extended_analytics' => 'Croisés exécutifs',
    'generale'           => 'Liste générale des membres',
    'user_analytics'     => 'Démographie & comptes',
    'user_structure'     => 'Effectifs par structure',
    'member_extended_analytics' => 'Membres - analyses avancées',
    'presence_extended_analytics' => 'Présences - analyses avancées',
    'bergers'            => 'Liste des bergers',
    'suiviBergers'       => 'Suivi Hebdo. des Bergers',
    'spiritual_extended_analytics' => 'Suivi spirituel - analyses avancées',
    'pastoral_extended_analytics' => 'Visites pastorales - analyses avancées',
    'agenda'             => 'Agenda',
    'calendrier'         => 'Calendrier',
    'event_extended_analytics' => 'Événements - analyses avancées',
    'anniversaires'      => 'Anniversaires',
    'rapports'           => 'Rapports',
    'rapport_suivi'      => 'Suivi des rapports',
    'rapport_dashboard'  => 'Tableau de bord - Rapports',
    'rapport_classement' => 'Classement & félicitations',
    'rapport_responsable'=> 'Suivi d\'un responsable',
    'rapport_parametres' => 'Suivi rapports - Paramètres',
    'rapport_jour_analytics' => 'Fréquentation des rapports',
    'rapport_jour_extended_analytics' => 'Rapports du jour - analyses avancées',
    'rapport_extended_analytics' => 'Reporting - analyses avancées',
    'classes'            => 'Classes & Écoles',
    'formation_extended_analytics' => 'Formation - analyses avancées',
    'budgetBus'          => 'Budget Bus',
    'finances'           => 'Finances & Offrandes',
    'finance_extended_analytics' => 'Finances - analyses avancées',
    'parametres'         => 'Paramètres',
    'bergerFiche'        => 'Fiche Berger',
    'personProfile'      => 'Fiche membre',
    'admin_inscriptions' => 'Inscriptions en attente',
    'site_public'        => 'Site public',
    'admin_inscription'  => 'Demande d\'inscription',
    'notifications'      => 'Notifications',
    'albums'             => 'Album',
    'media_extended_analytics' => 'Médias - analyses avancées',
    'pwa_offline'        => 'Données hors ligne',
    'system_extended_analytics' => 'Système - analyses avancées',
]);

define('SECTION_ICONS', [
    'apropos'            => '<i class="fa-solid fa-circle-info"></i>',
    'centresPresentation' => '<i class="fa-solid fa-school"></i>',
    'accueil'            => '<i class="fa-solid fa-house"></i>',
    'assiduite'          => '<i class="fa-solid fa-chart-column"></i>',
    'bacentas'           => '<i class="fa-solid fa-church"></i>',
    'centres'            => '<i class="fa-solid fa-landmark"></i>',
    'cultes'             => '<i class="fa-solid fa-hands-praying"></i>',
    'basontas'           => '<i class="fa-solid fa-microphone"></i>',
    'structure_extended_analytics' => '<i class="fa-solid fa-network-wired"></i>',
    'nouveaux_membres'   => '<i class="fa-solid fa-user-plus"></i>',
    'nouveau_membre_analytics' => '<i class="fa-solid fa-filter-circle-dollar"></i>',
    'centre_health' => '<i class="fa-solid fa-heart-pulse"></i>',
    'cross_extended_analytics' => '<i class="fa-solid fa-diagram-project"></i>',
    'generale'           => '<i class="fa-solid fa-clipboard-list"></i>',
    'user_analytics'     => '<i class="fa-solid fa-user-chart"></i>',
    'user_structure'     => '<i class="fa-solid fa-sitemap"></i>',
    'member_extended_analytics' => '<i class="fa-solid fa-user-gear"></i>',
    'presence_extended_analytics' => '<i class="fa-solid fa-clipboard-check"></i>',
    'bergers'            => '<i class="fa-solid fa-people-roof"></i>',
    'suiviBergers'       => '<i class="fa-solid fa-calendar-days"></i>',
    'spiritual_extended_analytics' => '<i class="fa-solid fa-praying-hands"></i>',
    'pastoral_extended_analytics' => '<i class="fa-solid fa-person-circle-check"></i>',
    'bergerFiche'        => '<i class="fa-solid fa-clipboard-list"></i>',
    'agenda'             => '<i class="fa-solid fa-calendar-days"></i>',
    'calendrier'         => '<i class="fa-solid fa-calendar-day"></i>',
    'event_extended_analytics' => '<i class="fa-solid fa-calendar-week"></i>',
    'anniversaires'      => '<i class="fa-solid fa-cake-candles"></i>',
    'rapports'           => '<i class="fa-solid fa-file-lines"></i>',
    'rapport_suivi'      => '<i class="fa-solid fa-clipboard-check"></i>',
    'rapport_dashboard'  => '<i class="fa-solid fa-chart-line"></i>',
    'rapport_classement' => '<i class="fa-solid fa-trophy"></i>',
    'rapport_responsable'=> '<i class="fa-solid fa-user-check"></i>',
    'rapport_parametres' => '<i class="fa-solid fa-sliders"></i>',
    'rapport_jour_analytics' => '<i class="fa-solid fa-chart-line"></i>',
    'rapport_jour_extended_analytics' => '<i class="fa-solid fa-chart-area"></i>',
    'rapport_extended_analytics' => '<i class="fa-solid fa-chart-pie"></i>',
    'classes'            => '<i class="fa-solid fa-graduation-cap"></i>',
    'formation_extended_analytics' => '<i class="fa-solid fa-graduation-cap"></i>',
    'budgetBus'          => '<i class="fa-solid fa-bus"></i>',
    'finances'           => '<i class="fa-solid fa-sack-dollar"></i>',
    'finance_extended_analytics' => '<i class="fa-solid fa-coins"></i>',
    'parametres'         => '<i class="fa-solid fa-gear"></i>',
    'admin_inscriptions' => '<i class="fa-solid fa-user-plus"></i>',
    'site_public'        => '<i class="fa-solid fa-globe"></i>',
    'albums'             => '<i class="fa-solid fa-images"></i>',
    'media_extended_analytics' => '<i class="fa-solid fa-photo-film"></i>',
    'pwa_offline'        => '<i class="fa-solid fa-cloud-arrow-down"></i>',
    'system_extended_analytics' => '<i class="fa-solid fa-server"></i>',
]);

/* ---------- Inscription publique / statut de compte ---------- */

define('ACCOUNT_STATUS_LABELS', [
    'pending'  => 'En attente de validation',
    'active'   => 'Actif',
    'disabled' => 'Désactivé',
]);

define('NOTIFICATION_TYPE_ICONS', [
    'new_registration' => '<i class="fa-solid fa-user-plus"></i>',
    'account_activated' => '<i class="fa-solid fa-circle-check"></i>',
    'rapport_jour' => '<i class="fa-solid fa-file-lines"></i>',
    'rapport_rappel' => '<i class="fa-solid fa-bell"></i>',
    'rapport_bilan' => '<i class="fa-solid fa-ranking-star"></i>',
]);

/* ---------- Nouveaux membres (suivi pré-intégration) ---------- */

define('NOUVEAU_MEMBRE_STATUT_LABELS', [
    'nouveau'          => 'Nouveau',
    'en_suivi'         => 'En suivi',
    'pret_integration' => 'Prêt pour intégration',
    'integre'          => 'Intégré',
]);

// Navigation latérale par domaines fonctionnels (plan §13).
// "apropos" et "centresPresentation" restent en première position (exigence produit) :
// ils sont fournis par le bloc public de la coquille, hors groupes repliables.
// Les groupes sont des conteneurs visuels repliables : PAS de nouvelles permissions.
// Chaque lien conserve son contrôle d'accès actuel ; un utilisateur ne voit que
// les éléments qu'il est autorisé à ouvrir ; un groupe vide n'est pas rendu.
define('NAV_GROUPS', [
    'perso' => [
        'label' => 'Mon espace',
        'icon'  => 'fa-solid fa-user',
        'items' => ['bergerFiche', 'suiviBergers', 'spiritual_extended_analytics'],
    ],
    'structures' => [
        'label' => 'Structures',
        'icon'  => 'fa-solid fa-sitemap',
        'items' => ['bacentas', 'centres', 'cultes', 'basontas', 'structure_extended_analytics'],
    ],
    'membres' => [
        'label' => 'Membres & équipes',
        'icon'  => 'fa-solid fa-users',
        'items' => ['nouveaux_membres', 'nouveau_membre_analytics', 'generale', 'user_analytics', 'user_structure', 'member_extended_analytics', 'bergers'],
    ],
    'activites' => [
        'label' => 'Activités',
        'icon'  => 'fa-solid fa-calendar-check',
        'items' => ['agenda', 'assiduite', 'presence_extended_analytics', 'pastoral_extended_analytics', 'event_extended_analytics', 'classes', 'formation_extended_analytics'],
    ],
    'gestion' => [
        'label' => 'Gestion & finances',
        'icon'  => 'fa-solid fa-briefcase',
        'items' => ['rapports', 'rapport_jour_analytics', 'rapport_jour_extended_analytics', 'rapport_extended_analytics', 'centre_health', 'cross_extended_analytics', 'budgetBus', 'finances', 'finance_extended_analytics'],
    ],
    'administration' => [
        'label' => 'Administration',
        'icon'  => 'fa-solid fa-shield-halved',
        'items' => ['parametres', 'admin_inscriptions', 'site_public', 'albums', 'media_extended_analytics', 'system_extended_analytics'],
    ],
]);

// Pages conservées mais servies par les onglets internes de l'espace « Rapports » :
// elles mettent en évidence l'entrée « Rapports » dans le menu latéral.
define('NAV_RAPPORTS_ALIAS_PAGES', [
    'rapport',
    'rapports',
    'rapport_suivi',
    'rapport_suivi_export',
    'rapport_dashboard',
    'rapport_classement',
    'rapport_responsable',
    'rapport_parametres',
]);

/* ---------- Champs d'un membre (table users) ---------- */

define('BASE_USER_FIELDS', ['nom', 'prenom', 'telephone', 'email', 'quartier', 'date_naissance', 'role', 'bacenta_id', 'compte_actif']);

define('FIELD_LABELS', [
    'nom'            => 'Nom',
    'prenom'         => 'Prénom',
    'telephone'      => 'Téléphone',
    'email'          => 'Email (identifiant de connexion)',
    'quartier'       => 'Quartier (résidence)',
    'date_naissance' => 'Date de naissance',
    'role'           => 'Rôle',
    'bacenta_id'     => 'Bacenta d\'appartenance',
    'compte_actif'   => 'Compte actif',
    'invite_par'     => 'Invité par',
    'recu_par'       => 'Reçu par (Akwaba)',
    'date_recu'      => 'Date d\'arrivée',
    'photo_de_profil' => 'Photo de profil',
    'presenceCulte'   => 'Présence Culte',
    'presenceBasonta' => 'Présence Basonta',
    'presenceCentre'  => 'Présence Centre',
    'presenceBacenta' => 'Présence Bacenta',
]);

define('PRESENCE_FIELDS', ['presenceCulte', 'presenceBasonta', 'presenceCentre', 'presenceBacenta']);

define('PRESENCE_STATUTS', ['present' => 'Présent', 'absent' => 'Absent', 'excuse' => 'Excusé']);

define('RAPPORT_JOUR_FIELDS', [
    ['key' => 'nb_presents',       'label' => 'Nombre de présents',               'type' => 'int',      'group' => 'Assistance'],
    ['key' => 'nb_adultes',        'label' => 'Nombre d\'adultes',                'type' => 'int',      'group' => 'Assistance'],
    ['key' => 'nb_enfants',        'label' => 'Nombre d\'enfants',                'type' => 'int',      'group' => 'Assistance'],
    ['key' => 'nb_anciens',        'label' => 'Nombre d\'anciens',                'type' => 'int',      'group' => 'Assistance'],
    ['key' => 'nb_nouveaux',       'label' => 'Nombre de nouveaux',               'type' => 'int',      'group' => 'Assistance'],
    ['key' => 'nb_nes_de_nouveau', 'label' => 'Nombre de nés de nouveau',         'type' => 'int',      'group' => 'Assistance'],
    ['key' => 'offrande',          'label' => 'Montant de l\'offrande',           'type' => 'decimal',  'group' => 'Finances'],
    ['key' => 'assistants',        'label' => 'Noms des assistants',               'type' => 'textarea', 'group' => 'Équipe'],
    ['key' => 'livre_enseigne',    'label' => 'Livre enseigné',                  'type' => 'text',     'group' => 'Enseignement', 'max' => 150],
    ['key' => 'chapitre_enseigne', 'label' => 'Chapitre enseigné',               'type' => 'text',     'group' => 'Enseignement', 'max' => 80],
]);

define('CLASSES_CURSUS', [
    'Manuel du nouveau croyant',
    'Sept grands principes',
    'Ce que signifie être un chrétien fort',
    'École de la fondation solide',
    'École de la vie victorieuse',
    'École de la parole',
    "École de l'apologétique",
]);

define('EXAM_STATUTS', ['non_passe' => 'Non passé', 'reussi' => 'Réussi', 'echoue' => 'Échoué']);

define('SECTION_EXTRA_FIELDS', [
    'generale' => ['invite_par', 'recu_par', 'date_recu'],
]);

define('CHART_POLES', [
    ['key' => 'bacentas', 'label' => 'Bacentas',               'color' => '#C9A84C'],
    ['key' => 'centres',  'label' => 'Centres',                'color' => '#2B3A67'],
    ['key' => 'cultes',   'label' => 'Cultes',                 'color' => '#2F7F79'],
    ['key' => 'basontas', 'label' => 'Basontas',               'color' => '#5E8C4A'],
    ['key' => 'generale', 'label' => 'Liste générale des membres', 'color' => '#B4533C'],
    ['key' => 'bergers',  'label' => 'Liste des bergers',      'color' => '#7A4B7A'],
]);

define('SLIDES', [
    ['gradient' => 'linear-gradient(135deg,#0B1020,#1E2438)', 'image' => 'assets/carousel/1.webp', 'overlay' => 'linear-gradient(135deg,rgba(11,16,32,.82),rgba(30,36,56,.58))', 'title' => 'Bienvenue à La Belle Église Internationale Franceville', 'subtitle' => 'Ensemble, grandissons dans la foi et la communion fraternelle.'],
    ['gradient' => 'linear-gradient(135deg,#1E2438,#7C5F1F)', 'image' => 'assets/carousel/2.webp', 'overlay' => 'linear-gradient(135deg,rgba(30,36,56,.78),rgba(124,95,31,.48))', 'title' => 'Une famille unie', 'subtitle' => 'Chaque bacenta, chaque centre, chaque basonta compte.'],
    ['gradient' => 'linear-gradient(135deg,#141A2E,#2B3A67)', 'title' => 'Accueillons les nouveaux membres', 'subtitle' => 'Chaque visage est important à nos yeux.'],
]);

define('OFFERING_DAY_LABEL', ['bacentas' => 'Vendredi', 'centres' => 'Mercredi']);

define('DIMANCHES_LABELS', ['Dimanche 1', 'Dimanche 2', 'Dimanche 3', 'Dimanche 4']);

define('MONTHS_FR', ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre']);
define('MONTHS_FR_SHORT', ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc']);

define('TEAM_CATEGORIES', ['Révérend', 'Pasteur', 'Berger', 'Leader', 'Autre']);

define('WEEK_DAYS', ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche']);

define('SUIVI_FIELDS', [
    ['key' => 'priere',         'label' => 'Temps de prière quotidien', 'type' => 'text'],
    ['key' => 'meditation',     'label' => 'Temps de méditation', 'type' => 'text'],
    ['key' => 'jourFlow',       'label' => 'Jour de prière du flow', 'type' => 'select'],
    ['key' => 'livre',          'label' => 'Livre lu', 'type' => 'text'],
    ['key' => 'themeEveque',    'label' => 'Thème - Prédication de l\'Évêque écoutée', 'type' => 'text'],
    ['key' => 'themeReverend',  'label' => 'Thème - Prédication du Révérend écoutée', 'type' => 'text'],
    ['key' => 'visites',        'label' => 'Personne(s) visitée(s) en semaine', 'type' => 'textarea', 'semicolonList' => true],
    ['key' => 'invitesDimanche', 'label' => 'Personne(s) invitée(s) pour dimanche', 'type' => 'textarea', 'semicolonList' => true],
    ['key' => 'invitesApres',   'label' => 'Invité(s) après le culte / deep sea fishing', 'type' => 'textarea', 'sundayOnly' => false],
    ['key' => 'mixlr',        'label' => 'Diffusion Mixlr (lien ou statut)', 'type' => 'text', 'sundayOnly' => false],
    ['key' => 'joursjeune', 'label' => 'Jour(s) de jeûne', 'type' => 'select', 'optional' => true], // themeSemaine remplacé par joursjeune (plus précis) dans le suivi hebdo. des bergers
]);
