<?php /* Analyse Akwaba : entonnoir, statuts, conversion responsable. */ ?>
<form method="get" action="index.php" class="finance-filters">
  <input type="hidden" name="page" value="nouveau_membre_analytics">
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
  <label>Responsable<select name="responsable"><option value="">Tous</option><?php foreach ($responsables as $r): ?><option value="<?= (int) $r['id'] ?>" <?= $responsableId === (int) $r['id'] ? 'selected' : '' ?>><?= h(trim((string) $r['prenom'] . ' ' . (string) $r['nom'])) ?></option><?php endforeach; ?></select></label>
  <label>Centre<select name="centre"><option value="">Tous</option><?php foreach ($centres as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $centreId === (int) $c['id'] ? 'selected' : '' ?>><?= h($c['nom']) ?></option><?php endforeach; ?></select></label>
  <label>Bacenta<select name="bacenta"><option value="">Tous</option><?php foreach ($bacentas as $b): ?><option value="<?= (int) $b['id'] ?>" <?= $bacentaId === (int) $b['id'] ? 'selected' : '' ?>><?= h($b['nom']) ?></option><?php endforeach; ?></select></label>
  <div class="filter-actions"><button type="submit" class="btn btn-outline"><i class="fa-solid fa-filter"></i> Appliquer</button></div>
</form>

<div class="stats-grid">
  <?= stat_card('Entrées', (string) $funnel['nouveau'], '#2B3A67') ?>
  <?= stat_card('En suivi', (string) $funnel['en_suivi'], '#2F7F79') ?>
  <?= stat_card('Prêts', (string) $funnel['pret_integration'], '#C9A84C') ?>
  <?= stat_card('Intégrés', (string) $funnel['integre'], '#5E8C4A') ?>
</div>

<div class="mini-charts-grid">
  <div class="chart-card">
    <h3>Entonnoir d'intégration</h3>
    <div id="nouveauMembreFunnelChart" class="nouveau-funnel" aria-label="Entonnoir d'intégration">
      <?php
      $funnelSteps = [
          ['label' => 'Nouveau', 'value' => (int) $funnel['nouveau']],
          ['label' => 'En suivi', 'value' => (int) $funnel['en_suivi']],
          ['label' => 'Prêt à intégrer', 'value' => (int) $funnel['pret_integration']],
          ['label' => 'Intégré', 'value' => (int) $funnel['integre']],
      ];
      $entry = (int) $funnel['nouveau'];
      ?>
      <?php foreach ($funnelSteps as $step): ?>
        <?php $pct = $entry > 0 ? round((int) $step['value'] / $entry * 100, 1) : 0.0; ?>
        <div class="nouveau-funnel-step" data-percent="<?= h((string) $pct) ?>">
          <strong class="nouveau-funnel-label"><?= h($step['label']) ?></strong>
          <div class="nouveau-funnel-track">
            <div class="nouveau-funnel-bar"></div>
          </div>
          <span class="nouveau-funnel-value"><?= (int) $step['value'] ?> · <?= number_format($pct, 1, ',', ' ') ?> %</span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="chart-card"><canvas id="nouveauMembreStatusChart" aria-label="Répartition actuelle par statut"></canvas></div>
</div>
<div class="chart-card"><canvas id="nouveauMembreConversionChart" aria-label="Taux de conversion par responsable"></canvas></div>
<div class="mini-charts-grid">
  <div class="chart-card"><canvas id="nouveauMembreFirstVisitsChart"></canvas></div>
  <div class="chart-card"><canvas id="nouveauMembreIntegrationsChart"></canvas></div>
  <div class="chart-card"><canvas id="nouveauMembreFlowChart"></canvas></div>
  <div class="chart-card"><canvas id="nouveauMembreDelayChart"></canvas></div>
  <div class="chart-card"><canvas id="nouveauMembreWorkloadChart"></canvas></div>
  <div class="chart-card"><canvas id="nouveauMembreAssignedChart"></canvas></div>
  <div class="chart-card"><canvas id="nouveauMembreIntegratorsChart"></canvas></div>
  <div class="chart-card"><canvas id="nouveauMembreAttributionsChart"></canvas></div>
  <div class="chart-card"><canvas id="nouveauMembreReattributionChart"></canvas></div>
  <div class="chart-card"><canvas id="nouveauMembreOriginsChart"></canvas></div>
</div>

<div class="chart-card">
  <h3>Conversion par responsable</h3>
  <div class="table-wrap"><table class="data-table"><thead><tr><th>Responsable</th><th>Total</th><th>Intégrés</th><th>Taux</th></tr></thead><tbody>
    <?php foreach ($conversion as $r): ?>
      <tr><td><?= h((string) $r['responsable_nom']) ?></td><td><?= (int) $r['total'] ?></td><td><?= (int) $r['integrated'] ?></td><td><?= number_format((int) $r['total'] > 0 ? (int) $r['integrated'] / (int) $r['total'] * 100 : 0, 1, ',', ' ') ?> %</td></tr>
    <?php endforeach; ?>
  </tbody></table></div>
</div>
