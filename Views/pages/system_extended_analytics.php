<?php /* SY-01 à SY-11. */ ?>
<form method="get" action="index.php" class="finance-filters">
  <input type="hidden" name="page" value="system_extended_analytics">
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
  <div class="chart-card"><canvas id="systemNotificationTimeChart"></canvas></div>
  <div class="chart-card"><canvas id="systemNotificationTypeChart"></canvas></div>
  <div class="chart-card"><canvas id="systemNotificationReadChart"></canvas></div>
  <div class="chart-card"><canvas id="systemNotificationRecipientChart"></canvas></div>
  <div class="chart-card"><canvas id="systemPwaTimeChart"></canvas></div>
  <div class="chart-card"><canvas id="systemPwaActionChart"></canvas></div>
  <div class="chart-card"><canvas id="systemPwaStatusChart"></canvas></div>
  <div class="chart-card"><canvas id="systemPwaAttemptsChart"></canvas></div>
  <div class="chart-card"><canvas id="systemPwaSchemaChart"></canvas></div>
  <div class="chart-card"><canvas id="systemPwaEntityChart"></canvas></div>
  <div class="chart-card"><canvas id="systemPwaUserChart"></canvas></div>
</div>
