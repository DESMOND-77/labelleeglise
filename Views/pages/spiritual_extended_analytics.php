<?php /* SH-01 à SH-11. */ ?>
<form method="get" action="index.php" class="finance-filters">
  <input type="hidden" name="page" value="spiritual_extended_analytics">
  <label>Du<input type="date" name="from" value="<?= h($fromInput) ?>"></label>
  <label>Au<input type="date" name="to" value="<?= h($toInput) ?>"></label>
  <div class="filter-actions"><button type="submit" class="btn btn-outline"><i class="fa-solid fa-filter"></i> Appliquer</button></div>
</form>
<div class="mini-charts-grid">
  <div class="chart-card"><canvas id="spiritualCompletionChart"></canvas></div>
  <div class="chart-card"><canvas id="spiritualDayChart"></canvas></div>
  <div class="chart-card"><canvas id="spiritualPrayerChart"></canvas></div>
  <div class="chart-card"><canvas id="spiritualMeditationChart"></canvas></div>
  <div class="chart-card"><canvas id="spiritualJourFlowChart"></canvas></div>
  <div class="chart-card"><canvas id="spiritualJeuneChart"></canvas></div>
  <div class="chart-card"><canvas id="spiritualBooksChart"></canvas></div>
  <div class="chart-card"><canvas id="spiritualThemesChart"></canvas></div>
  <div class="chart-card"><canvas id="spiritualActivitiesChart"></canvas></div>
  <div class="chart-card"><canvas id="spiritualRadarChart"></canvas></div>
  <div class="chart-card"><canvas id="spiritualObservationsChart"></canvas></div>
</div>
