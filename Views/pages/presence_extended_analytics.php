<?php /* PR-04 à PR-18. */ ?>
<form method="get" action="index.php" class="finance-filters">
  <input type="hidden" name="page" value="presence_extended_analytics">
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
  <div class="filter-actions"><button type="submit" class="btn btn-outline"><i class="fa-solid fa-filter"></i> Appliquer</button></div>
</form>
<div class="mini-charts-grid">
  <div class="chart-card"><canvas id="presenceByTypeChart"></canvas></div>
  <div class="chart-card"><canvas id="presenceCulteChart"></canvas></div>
  <div class="chart-card"><canvas id="presenceBacentaChart"></canvas></div>
  <div class="chart-card"><canvas id="presenceBasontaChart"></canvas></div>
  <div class="chart-card"><canvas id="presenceCentreChart"></canvas></div>
  <div class="chart-card"><canvas id="presenceEventChart"></canvas></div>
  <div class="chart-card"><canvas id="presenceHeatmapChart"></canvas></div>
  <div class="chart-card"><canvas id="presenceWeekdayChart"></canvas></div>
  <div class="chart-card"><canvas id="presenceFrequencyChart"></canvas></div>
  <div class="chart-card"><canvas id="presenceVeilleesChart"></canvas></div>
  <div class="chart-card"><canvas id="presenceVeilleesMembersChart"></canvas></div>
  <div class="chart-card"><canvas id="presenceFelicitationRulesChart"></canvas></div>
  <div class="chart-card"><canvas id="presenceFelicitationEvolutionChart"></canvas></div>
  <div class="chart-card"><canvas id="presenceFelicitationUnitsChart"></canvas></div>
</div>
