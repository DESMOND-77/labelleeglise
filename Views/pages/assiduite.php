<?php /* Analyse globale des présences. */ ?>
<form method="get" action="index.php" class="finance-filters">
  <input type="hidden" name="page" value="assiduite">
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
  <label>Centre<select name="centre"><option value="">Tous</option><?php foreach ($centres as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $centreId === (int) $c['id'] ? 'selected' : '' ?>><?= h($c['nom']) ?></option><?php endforeach; ?></select></label>
  <label>Bacenta<select name="bacenta"><option value="">Tous</option><?php foreach ($bacentas as $b): ?><option value="<?= (int) $b['id'] ?>" <?= $bacentaId === (int) $b['id'] ? 'selected' : '' ?>><?= h($b['nom']) ?></option><?php endforeach; ?></select></label>
  <label>Culte<select name="culte"><option value="">Tous</option><?php foreach ($cultes as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $culteId === (int) $c['id'] ? 'selected' : '' ?>><?= h($c['nom']) ?></option><?php endforeach; ?></select></label>
  <label>Basonta<select name="basonta"><option value="">Tous</option><?php foreach ($basontas as $b): ?><option value="<?= (int) $b['id'] ?>" <?= $basontaId === (int) $b['id'] ? 'selected' : '' ?>><?= h($b['nom']) ?></option><?php endforeach; ?></select></label>
  <label>Événement<select name="evenement"><option value="">Tous</option><?php foreach ($evenements as $e): ?><option value="<?= (int) $e['id'] ?>" <?= $evenementId === (int) $e['id'] ? 'selected' : '' ?>><?= h($e['nom']) ?></option><?php endforeach; ?></select></label>
  <label>Rôle
    <select name="role">
      <option value="">Tous</option>
      <?php foreach (ROLE_LABELS as $key => $label): ?><option value="<?= h($key) ?>" <?= $role === $key ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
    </select>
  </label>
  <div class="filter-actions"><button type="submit" class="btn btn-outline"><i class="fa-solid fa-filter"></i> Appliquer</button></div>
</form>

<div class="stats-grid">
  <?= stat_card('Présents', (string) $counts['present'], '#5E8C4A') ?>
  <?= stat_card('Absents', (string) $counts['absent'], '#B4533C') ?>
  <?= stat_card('Excusés', (string) $counts['excuse'], '#C9A84C') ?>
</div>

<div class="mini-charts-grid">
  <div class="chart-card"><canvas id="assiduiteStatusChart" aria-label="Évolution des statuts de présence"></canvas></div>
  <div class="chart-card"><canvas id="assiduiteRateChart" aria-label="Taux de présence"></canvas></div>
</div>
<div class="chart-card"><canvas id="assiduiteDistributionChart" aria-label="Répartition présente absent excusé"></canvas></div>
<div class="chart-card"><canvas id="assiduiteRankingChart" aria-label="Classement d'assiduité individuelle"></canvas></div>

<div class="chart-card">
  <h3>Classement d'assiduité individuelle</h3>
  <div class="table-wrap"><table class="data-table"><thead><tr><th>Membre</th><th>Présents</th><th>Absents</th><th>Excusés</th><th>Total</th><th>Taux</th></tr></thead><tbody>
    <?php foreach ($ranking as $r): ?>
      <tr><td><?= h($r['name']) ?></td><td><?= (int) $r['present'] ?></td><td><?= (int) $r['absent'] ?></td><td><?= (int) $r['excuse'] ?></td><td><?= (int) $r['total'] ?></td><td><?= number_format((float) $r['rate'], 1, ',', ' ') ?> %</td></tr>
    <?php endforeach; ?>
  </tbody></table></div>
</div>
