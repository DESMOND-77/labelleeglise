<?php /* Finances. Variables : $year, $monthKey, $monthLabel, $bacentasTotal, $centresTotal, $globalTotal, $bacentasRows, $centresRows. */ ?>
<form method="get" action="index.php" class="finance-filters">
  <input type="hidden" name="page" value="finances">
  <label>Période
    <select name="periode">
      <option value="today" <?= $periode === 'today' ? 'selected' : '' ?>>Aujourd'hui</option>
      <option value="7j" <?= $periode === '7j' ? 'selected' : '' ?>>7 jours</option>
      <option value="30j" <?= $periode === '30j' ? 'selected' : '' ?>>30 jours</option>
      <option value="mois" <?= $periode === 'mois' ? 'selected' : '' ?>>Mois en cours</option>
      <option value="trimestre" <?= $periode === 'trimestre' ? 'selected' : '' ?>>Trimestre en cours</option>
      <option value="annee" <?= $periode === 'annee' ? 'selected' : '' ?>>Année en cours</option>
      <option value="custom" <?= $periode === 'custom' ? 'selected' : '' ?>>Plage personnalisée</option>
    </select>
  </label>
  <label>Du<input type="date" name="from" value="<?= h($fromInput) ?>"></label>
  <label>Au<input type="date" name="to" value="<?= h($toInput) ?>"></label>
  <label>Granularité
    <select name="granularite">
      <option value="day" <?= $granularity === 'day' ? 'selected' : '' ?>>Jour</option>
      <option value="week" <?= $granularity === 'week' ? 'selected' : '' ?>>Semaine ISO</option>
      <option value="month" <?= $granularity === 'month' ? 'selected' : '' ?>>Mois</option>
    </select>
  </label>
  <label>Centre
    <select name="centre">
      <option value="">Tous les centres</option>
      <?php foreach ($centres as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $centreId === (int) $c['id'] ? 'selected' : '' ?>><?= h($c['nom']) ?></option><?php endforeach; ?>
    </select>
  </label>
  <label>Bacenta
    <select name="bacenta">
      <option value="">Tous les bacentas</option>
      <?php foreach ($bacentas as $b): ?><option value="<?= (int) $b['id'] ?>" <?= $bacentaId === (int) $b['id'] ? 'selected' : '' ?>><?= h($b['nom']) ?></option><?php endforeach; ?>
    </select>
  </label>
  <div class="filter-actions"><button type="submit" class="btn btn-outline"><i class="fa-solid fa-filter"></i> Appliquer</button></div>
</form>

<div class="stats-grid">
  <?= stat_card('Total Bacentas (' . $year . ')', format_fcfa($bacentasTotal), '#2B3A67') ?>
  <?= stat_card('Total Centres (' . $year . ')', format_fcfa($centresTotal), '#C9A84C') ?>
  <?= stat_card('Cumul global (' . $year . ')', format_fcfa($globalTotal), '#2F7F79') ?>
</div>

<div class="dash-section-title"><h2>Bacentas - Offrandes des vendredis</h2><span>Mois en cours : <?= h($monthLabel) ?></span></div>
<div class="table-wrap">
  <table class="data-table">
    <thead><tr><th>Bacenta</th><th>Total semaine (mois en cours)</th><th>Total du mois</th><th>Total annuel <?= $year ?></th></tr></thead>
    <tbody><?= $bacentasRows ?: '<tr><td colspan="4">' . empty_state('fa-inbox', 'Aucune donnée.') . '</td></tr>' ?></tbody>
  </table>
</div>

<div class="dash-section-title"><h2>Centres - Offrandes des mercredis</h2><span>Mois en cours : <?= h($monthLabel) ?></span></div>
<div class="table-wrap">
  <table class="data-table">
    <thead><tr><th>Centre</th><th>Total semaine (mois en cours)</th><th>Total du mois</th><th>Total annuel <?= $year ?></th></tr></thead>
    <tbody><?= $centresRows ?: '<tr><td colspan="4">' . empty_state('fa-inbox', 'Aucune donnée.') . '</td></tr>' ?></tbody>
  </table>
</div>

<div class="dash-section-title"><h2>Comparatif</h2><span>Bacentas vs Centres - cumul <?= $year ?></span></div>
<div class="chart-card"><canvas id="financeChart"></canvas></div>

<div class="dash-section-title"><h2>Analyse des offrandes</h2><span>Date réelle de collecte - <?= h($fromInput) ?> → <?= h($toInput) ?></span></div>
<div class="mini-charts-grid">
  <div class="chart-card"><canvas id="financeMonthlyChart" aria-label="Évolution mensuelle des offrandes"></canvas></div>
  <div class="chart-card"><canvas id="financeCumulativeChart" aria-label="Offrandes cumulées"></canvas></div>
</div>

<div class="chart-card"><canvas id="financeScopeChart" aria-label="Répartition des offrandes entre Centres et Bacentas"></canvas></div>

<div class="mini-charts-grid">
  <div class="chart-card"><canvas id="financeCentreChart" aria-label="Offrandes par Centre"></canvas></div>
  <div class="chart-card"><canvas id="financeBacentaChart" aria-label="Offrandes par Bacenta"></canvas></div>
</div>
