<?php /* Accueil : carrousel + stats + graphiques + synthèse.
           Variables : $slides, $poles, $counts, $year, $offrandes, $stats, $narrative. */
$trendMeta = [
    'up'   => ['icon' => '<i class="fa-solid fa-arrow-trend-up"></i> Hausse', 'cls' => 'up'],
    'down' => ['icon' => '<i class="fa-solid fa-arrow-trend-down"></i> Baisse', 'cls' => 'down'],
    'flat' => ['icon' => '<i class="fa-solid fa-arrow-right"></i> Stable', 'cls' => 'flat'],
];
$fmt = fn($n) => ($n >= 0 ? '+' : '') . $n;
?>
<form method="get" action="index.php" class="finance-filters">
  <input type="hidden" name="page" value="accueil">
  <label>Période<select name="periode">
    <option value="6m" <?= $periode === '6m' ? 'selected' : '' ?>>6 derniers mois</option>
    <option value="12m" <?= $periode === '12m' ? 'selected' : '' ?>>12 derniers mois</option>
    <option value="30j" <?= $periode === '30j' ? 'selected' : '' ?>>30 jours</option>
    <option value="custom" <?= $periode === 'custom' ? 'selected' : '' ?>>Plage personnalisée</option>
  </select></label>
  <label>Du<input type="date" name="from" value="<?= h($fromInput) ?>"></label>
  <label>Au<input type="date" name="to" value="<?= h($toInput) ?>"></label>
  <label>Granularité<select name="granularite">
    <option value="day" <?= $granularity === 'day' ? 'selected' : '' ?>>Jour</option>
    <option value="week" <?= $granularity === 'week' ? 'selected' : '' ?>>Semaine ISO</option>
    <option value="month" <?= $granularity === 'month' ? 'selected' : '' ?>>Mois</option>
  </select></label>
  <label>Rôle<select name="role"><option value="">Tous</option><?php foreach (ROLE_LABELS as $key => $label): ?><option value="<?= h($key) ?>" <?= $role === $key ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select></label>
  <label>Statut compte<select name="statut"><option value="">Tous</option><option value="pending" <?= $accountStatus === 'pending' ? 'selected' : '' ?>>En attente</option><option value="active" <?= $accountStatus === 'active' ? 'selected' : '' ?>>Actif</option><option value="disabled" <?= $accountStatus === 'disabled' ? 'selected' : '' ?>>Désactivé</option></select></label>
  <label>Bacenta<select name="bacenta"><option value="">Tous</option><?php foreach ($bacentas as $b): ?><option value="<?= (int) $b['id'] ?>" <?= $bacentaId === (int) $b['id'] ? 'selected' : '' ?>><?= h($b['nom']) ?></option><?php endforeach; ?></select></label>
  <label>Centre<select name="centre"><option value="">Tous</option><?php foreach ($centres as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $centreId === (int) $c['id'] ? 'selected' : '' ?>><?= h($c['nom']) ?></option><?php endforeach; ?></select></label>
  <label>Sexe<select name="sexe"><option value="">Tous</option><option value="M" <?= $sexe === 'M' ? 'selected' : '' ?>>Masculin</option><option value="F" <?= $sexe === 'F' ? 'selected' : '' ?>>Féminin</option></select></label>
  <div class="filter-actions"><button type="submit" class="btn btn-outline"><i class="fa-solid fa-filter"></i> Appliquer</button></div>
</form>

<div class="welcome-banner">
  <div>
    <h2>Bonjour <?= h(trim($user['prenom'] ?? 'Administrateur')) ?></h2>
    <p>Voici un aperçu de l'activité de l'église pour l'année <?= h($year) ?>.</p>
  </div>
  <div class="welcome-badge">
    <i class="fa-solid fa-sack-dollar"></i>
    <div>
      <span>Offrandes cumulées</span>
      <strong><?= format_fcfa($offrandes) ?></strong>
    </div>
  </div>
</div>

<div class="carousel">
  <div class="carousel-track" id="carouselTrack">
    <?php foreach ($slides as $s): ?>
      <?php if (!empty($s['image'])): ?>
        <div class="slide" style="background-image:<?= h($s['overlay']) ?>,url('<?= h(asset($s['image'])) ?>');background-size:cover;background-position:center;">
      <?php else: ?>
        <div class="slide" style="background:<?= h($s['gradient']) ?>">
      <?php endif; ?>
        <h2><?= h($s['title']) ?></h2>
        <p><?= h($s['subtitle']) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
  <button class="carousel-arrow prev" id="carouselPrev"><i class="fa-solid fa-chevron-left"></i></button>
  <button class="carousel-arrow next" id="carouselNext"><i class="fa-solid fa-chevron-right"></i></button>
  <div class="carousel-dots" id="carouselDots">
    <?php foreach ($slides as $i => $s): ?>
      <span data-dot="<?= $i ?>" class="<?= $i === 0 ? 'active' : '' ?>"></span>
    <?php endforeach; ?>
  </div>
</div>

<div class="section-toolbar">
  <div>
    <h2>Indicateurs clés</h2>
    <div class="sub">Répartition des membres par pôle</div>
  </div>
</div>
<div class="stats-grid">
  <?php foreach ($poles as $i => $p): ?>
    <?= stat_card($p['label'], (string) $counts[$i], $p['color'], 'membres enregistrés') ?>
  <?php endforeach; ?>
</div>

<div class="dash-section-title"><h2>Analytique des comptes & membres</h2><span>Catalogue + recommandations</span></div>
<div class="mini-charts-grid">
  <div class="chart-card"><canvas id="accueilInscriptionChart" aria-label="Évolution des inscriptions"></canvas></div>
  <div class="chart-card"><canvas id="accueilCumulativeChart" aria-label="Croissance cumulée"></canvas></div>
  <div class="chart-card"><canvas id="accueilRoleChart" aria-label="Répartition par rôle"></canvas></div>
  <div class="chart-card"><canvas id="accueilStatusChart" aria-label="Répartition par statut"></canvas></div>
  <div class="chart-card"><canvas id="accueilBacentaChart" aria-label="Effectifs par Bacenta"></canvas></div>
  <div class="chart-card"><canvas id="accueilCentreChart" aria-label="Effectifs par Centre"></canvas></div>
  <div class="chart-card"><canvas id="accueilActivationChart" aria-label="Activation et vérification"></canvas></div>
  <div class="chart-card"><canvas id="accueilSexChart" aria-label="Répartition par sexe"></canvas></div>
  <div class="chart-card"><canvas id="accueilAgeChart" aria-label="Tranches d'âge"></canvas></div>
  <div class="chart-card"><canvas id="accueilActivityChart" aria-label="Activité de connexion"></canvas></div>
</div>

<div class="dash-section-title"><h2>Résumé statistique</h2><span>Variation, moyenne mensuelle et tendance par pôle</span></div>
<div class="summary-grid">
  <?php foreach ($stats as $s): ?>
    <?php $tm = $trendMeta[$s['trend']]; ?>
    <div class="summary-card" style="border-left-color:<?= h($s['color']) ?>">
      <h4><?= h($s['label']) ?></h4>
      <div class="summary-row"><span>Total actuel</span><b><?= (int) $s['current'] ?></b></div>
      <div class="summary-row"><span>Variation (dernier mois)</span><b><?= $fmt($s['variation']) ?></b></div>
      <div class="summary-row"><span>Moyenne mensuelle</span><b><?= $fmt(round($s['average'], 1)) ?></b></div>
      <div class="summary-row"><span>Tendance</span><span class="trend-pill <?= $tm['cls'] ?>"><?= $tm['icon'] ?></span></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="narrative-card">
  <h3>Synthèse des tendances</h3>
  <ul>
    <?php foreach ($narrative as $line): ?>
      <li><?= $line ?></li>
    <?php endforeach; ?>
  </ul>
</div>
