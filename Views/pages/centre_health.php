<?php /* Scorecard de santé des centres. */ ?>
<form method="get" action="index.php" class="finance-filters">
  <input type="hidden" name="page" value="centre_health">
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
  <label>Centre<select name="centre"><option value="">Tous</option><?php foreach ($centres as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $centreId === (int) $c['id'] ? 'selected' : '' ?>><?= h($c['nom']) ?></option><?php endforeach; ?></select></label>
  <div class="filter-actions"><button type="submit" class="btn btn-outline"><i class="fa-solid fa-filter"></i> Appliquer</button></div>
</form>

<div class="chart-card"><canvas id="centreHealthRadarChart" aria-label="Radar de santé du centre"></canvas></div>

<div class="chart-card">
  <h3>Heatmap de santé par Centre</h3>
  <div class="table-wrap"><table class="data-table"><thead><tr><th>Centre</th><th>Effectifs</th><th>Reporting</th><th>Finances</th><th>Visites</th><th>Budget net</th><th>Score moyen</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
      <?php $average = array_sum($r['scores']) / count($r['scores']); ?>
      <tr>
        <td><?= h($r['nom']) ?></td>
        <?php foreach (['effectifs','reporting','finances','visites','budget'] as $key): ?>
          <?php $score = (float) $r['scores'][$key]; ?>
          <?php $heatClass = $score >= 80 ? 'heat-4' : ($score >= 55 ? 'heat-3' : ($score >= 30 ? 'heat-2' : 'heat-1')); ?>
          <td class="health-heat <?= h($heatClass) ?>"><?= number_format($score, 1, ',', ' ') ?> %</td>
        <?php endforeach; ?>
        <td><?= number_format($average, 1, ',', ' ') ?> %</td>
      </tr>
    <?php endforeach; ?>
  </tbody></table></div>
</div>
