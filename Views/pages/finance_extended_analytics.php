<?php /* FI-06 à FI-21. */ ?>
<form method="get" action="index.php" class="finance-filters">
  <input type="hidden" name="page" value="finance_extended_analytics">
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
  <div class="chart-card"><canvas id="financeSeasonalityChart"></canvas></div>
  <div class="chart-card"><canvas id="financeRapportDirectChart"></canvas></div>
  <div class="chart-card"><canvas id="financeReconciliationChart"></canvas></div>
  <div class="chart-card"><canvas id="financeOffrandeDistributionChart"></canvas></div>
  <div class="chart-card"><canvas id="financeDimesMonthlyChart"></canvas></div>
  <div class="chart-card"><canvas id="financeDimeursChart"></canvas></div>
  <div class="chart-card"><canvas id="financeDimesYoYChart"></canvas></div>
  <div class="chart-card"><canvas id="financeDimeDistributionChart"></canvas></div>
  <div class="chart-card"><canvas id="financeDimeRegularityChart"></canvas></div>
  <div class="chart-card"><canvas id="financeTopDimeursChart"></canvas></div>
  <div class="chart-card"><canvas id="financeWithdrawalsChart"></canvas></div>
  <div class="chart-card"><canvas id="financeWithdrawalsCentreChart"></canvas></div>
  <div class="chart-card"><canvas id="financeWithdrawalsOperatorChart"></canvas></div>
  <div class="chart-card"><canvas id="financeFluxChart"></canvas></div>
  <div class="chart-card"><canvas id="financeSourceChart"></canvas></div>
  <div class="chart-card"><canvas id="financeRatioChart"></canvas></div>
</div>
