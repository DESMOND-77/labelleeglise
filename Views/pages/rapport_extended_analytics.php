<?php /* RP-07 à RP-24. */ ?>
<form method="get" action="index.php" class="finance-filters">
  <input type="hidden" name="page" value="rapport_extended_analytics">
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
  <div class="chart-card"><canvas id="rapportDelayChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportHeatmapChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportIndividualChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportCreditedChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportSubmissionChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportCancellationChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportReminderTypeChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportReminderChannelChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportEmailFailureChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportAttemptsChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportRecipientsChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportErrorsChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportScoringEvolutionChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportLevelChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportScoringScatterChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportLeaderboardChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportAuditChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportCalendarErrorChart"></canvas></div>
</div>
