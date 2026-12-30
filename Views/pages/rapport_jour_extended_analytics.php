<?php /* RJ-05, RJ-08 à RJ-20. */ ?>
<form method="get" action="index.php" class="finance-filters">
  <input type="hidden" name="page" value="rapport_jour_extended_analytics">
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
  <div class="chart-card"><canvas id="rapportBornAgainChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportScopeChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportSizeChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportAuthorsChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportResponsiblesChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportAssistantsChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportBooksChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportChaptersChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportVolumeChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportCoherenceChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportScatterPresentOfferingChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportScatterNewBornChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportOfferingPerPresentChart"></canvas></div>
  <div class="chart-card"><canvas id="rapportDelayChart"></canvas></div>
</div>
