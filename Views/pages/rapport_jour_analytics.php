<?php /* Analytique des fréquentations déclarées. */ ?>
<form method="get" action="index.php" class="finance-filters">
  <input type="hidden" name="page" value="rapport_jour_analytics">
  <label>Période<select name="periode">
    <option value="today" <?= $periode === 'today' ? 'selected' : '' ?>>Aujourd'hui</option>
    <option value="7j" <?= $periode === '7j' ? 'selected' : '' ?>>7 jours</option>
    <option value="30j" <?= $periode === '30j' ? 'selected' : '' ?>>30 jours</option>
    <option value="mois" <?= $periode === 'mois' ? 'selected' : '' ?>>Mois en cours</option>
    <option value="trimestre" <?= $periode === 'trimestre' ? 'selected' : '' ?>>Trimestre en cours</option>
    <option value="annee" <?= $periode === 'annee' ? 'selected' : '' ?>>Année en cours</option>
    <option value="custom" <?= $periode === 'custom' ? 'selected' : '' ?>>Plage personnalisée</option>
  </select></label>
  <label>Du<input type="date" name="from" value="<?= h($fromInput) ?>"></label>
  <label>Au<input type="date" name="to" value="<?= h($toInput) ?>"></label>
  <label>Granularité<select name="granularite">
    <option value="day" <?= $granularity === 'day' ? 'selected' : '' ?>>Jour</option>
    <option value="week" <?= $granularity === 'week' ? 'selected' : '' ?>>Semaine ISO</option>
    <option value="month" <?= $granularity === 'month' ? 'selected' : '' ?>>Mois</option>
  </select></label>
  <label>Centre<select name="centre"><option value="">Tous</option><?php foreach ($centres as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $centreId === (int) $c['id'] ? 'selected' : '' ?>><?= h($c['nom']) ?></option><?php endforeach; ?></select></label>
  <label>Bacenta<select name="bacenta"><option value="">Tous</option><?php foreach ($bacentas as $b): ?><option value="<?= (int) $b['id'] ?>" <?= $bacentaId === (int) $b['id'] ? 'selected' : '' ?>><?= h($b['nom']) ?></option><?php endforeach; ?></select></label>
  <label>Scope<select name="scope"><option value="">Centre + Bacenta</option><option value="centre" <?= $scopeType === 'centre' ? 'selected' : '' ?>>Centre</option><option value="bacenta" <?= $scopeType === 'bacenta' ? 'selected' : '' ?>>Bacenta</option></select></label>
  <div class="filter-actions"><button type="submit" class="btn btn-outline"><i class="fa-solid fa-filter"></i> Appliquer</button></div>
</form>

<div class="mini-charts-grid">
  <div class="chart-card"><canvas id="rapportJourPresentsChart" aria-label="Évolution des présents"></canvas></div>
  <div class="chart-card"><canvas id="rapportJourCompositionChart" aria-label="Adultes et enfants"></canvas></div>
</div>
<div class="mini-charts-grid">
  <div class="chart-card"><canvas id="rapportJourAnciensChart" aria-label="Anciens et nouveaux"></canvas></div>
  <div class="chart-card"><canvas id="rapportJourNouveauxChart" aria-label="Évolution des nouveaux venus"></canvas></div>
  <div class="chart-card"><canvas id="rapportJourCentreChart" aria-label="Fréquentation par Centre"></canvas></div>
</div>
<div class="chart-card"><canvas id="rapportJourBacentaChart" aria-label="Fréquentation par Bacenta"></canvas></div>

<?php if ($showCentreRanking): ?>
<div class="chart-card">
  <h3>Classement primes - Centres</h3>
  <div class="table-wrap"><table class="data-table"><thead><tr><th>Rang somme</th><th>Rang moyenne</th><th>Centre</th><th>Présents cumulés</th><th>Moyenne / rapport</th><th>Rapports</th></tr></thead><tbody>
    <?php foreach ($centreRanking as $r): ?>
      <tr><td><?= (int) $r['rank_sum'] ?></td><td><?= (int) $r['rank_avg'] ?></td><td><?= h($r['nom']) ?></td><td><?= (int) $r['sum_total'] ?></td><td><?= number_format((float) $r['avg_total'], 1, ',', ' ') ?></td><td><?= (int) $r['reports'] ?></td></tr>
    <?php endforeach; ?>
  </tbody></table></div>
</div>
<?php endif; ?>

<?php if ($showBacentaRanking): ?>
<div class="chart-card">
  <h3>Classement primes - Bacentas</h3>
  <div class="table-wrap"><table class="data-table"><thead><tr><th>Rang somme</th><th>Rang moyenne</th><th>Bacenta</th><th>Présents cumulés</th><th>Moyenne / rapport</th><th>Rapports</th></tr></thead><tbody>
    <?php foreach ($bacentaRanking as $r): ?>
      <tr><td><?= (int) $r['rank_sum'] ?></td><td><?= (int) $r['rank_avg'] ?></td><td><?= h($r['nom']) ?></td><td><?= (int) $r['sum_total'] ?></td><td><?= number_format((float) $r['avg_total'], 1, ',', ' ') ?></td><td><?= (int) $r['reports'] ?></td></tr>
    <?php endforeach; ?>
  </tbody></table></div>
</div>
<?php endif; ?>
