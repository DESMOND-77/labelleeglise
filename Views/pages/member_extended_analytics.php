<?php /* M-14 à M-24. */ ?>
<form method="get" action="index.php" class="finance-filters">
  <input type="hidden" name="page" value="member_extended_analytics">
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
  <div class="chart-card"><canvas id="memberCompletenessChart"></canvas></div>
  <div class="chart-card"><canvas id="memberParrainsChart"></canvas></div>
  <div class="chart-card"><canvas id="memberAccueillantsChart"></canvas></div>
  <div class="chart-card"><canvas id="memberReceptionsChart"></canvas></div>
  <div class="chart-card"><canvas id="memberBirthdaysUsersChart"></canvas></div>
  <div class="chart-card"><canvas id="memberBirthdaysDedicatedChart"></canvas></div>
  <div class="chart-card"><canvas id="memberAnniversaryAgeChart"></canvas></div>
  <div class="chart-card"><canvas id="memberPendingEmailChart"></canvas></div>
  <div class="chart-card"><canvas id="memberBasontaDistributionChart"></canvas></div>
  <div class="chart-card"><canvas id="memberBasontasChart"></canvas></div>
  <div class="chart-card"><canvas id="memberResponsibilitiesChart"></canvas></div>
</div>
