<?php /* Analytique comptes / membres : inscriptions, cumul, rôles, statuts. */ ?>
<form method="get" action="index.php" class="finance-filters">
  <input type="hidden" name="page" value="user_analytics">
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
  <label>Rôle<select name="role"><option value="">Tous</option><?php foreach (ROLE_LABELS as $key => $label): ?><option value="<?= h($key) ?>" <?= $role === $key ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select></label>
  <label>Statut compte<select name="statut"><option value="">Tous</option><option value="pending" <?= $accountStatus === 'pending' ? 'selected' : '' ?>>En attente</option><option value="active" <?= $accountStatus === 'active' ? 'selected' : '' ?>>Actif</option><option value="disabled" <?= $accountStatus === 'disabled' ? 'selected' : '' ?>>Désactivé</option></select></label>
  <label>Bacenta<select name="bacenta"><option value="">Tous</option><?php foreach ($bacentas as $b): ?><option value="<?= (int) $b['id'] ?>" <?= $bacentaId === (int) $b['id'] ? 'selected' : '' ?>><?= h($b['nom']) ?></option><?php endforeach; ?></select></label>
  <label>Centre<select name="centre"><option value="">Tous</option><?php foreach ($centres as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $centreId === (int) $c['id'] ? 'selected' : '' ?>><?= h($c['nom']) ?></option><?php endforeach; ?></select></label>
  <div class="filter-actions"><button type="submit" class="btn btn-outline"><i class="fa-solid fa-filter"></i> Appliquer</button></div>
</form>

<div class="mini-charts-grid">
  <div class="chart-card"><canvas id="userInscriptionChart" aria-label="Évolution des inscriptions"></canvas></div>
  <div class="chart-card"><canvas id="userCumulativeChart" aria-label="Croissance cumulée"></canvas></div>
</div>

<div class="mini-charts-grid">
  <div class="chart-card"><canvas id="userActivationChart" aria-label="Activation et vérification email"></canvas></div>
  <div class="chart-card"><canvas id="userVerificationDelayChart" aria-label="Délai de vérification email"></canvas></div>
</div>
<div class="mini-charts-grid">
  <div class="chart-card"><canvas id="userSexChart" aria-label="Répartition par sexe"></canvas></div>
  <div class="chart-card"><canvas id="userAgeChart" aria-label="Pyramide des âges"></canvas></div>
</div>
<div class="chart-card"><canvas id="userQuartierChart" aria-label="Répartition géographique par quartier"></canvas></div>
<div class="chart-card"><canvas id="userLoginHistoryChart" aria-label="Historique des dernières connexions"></canvas></div>
<div class="mini-charts-grid">
  <div class="chart-card"><canvas id="userRoleChart" aria-label="Répartition par rôle"></canvas></div>
  <div class="chart-card"><canvas id="userStatusChart" aria-label="Répartition par statut de compte"></canvas></div>
</div>
