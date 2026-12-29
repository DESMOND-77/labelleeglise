<?php /* Effectifs actuels par Bacenta, Centre et Basonta. */ ?>
<form method="get" action="index.php" class="finance-filters">
  <input type="hidden" name="page" value="user_structure">
  <label>Rôle<select name="role"><option value="">Tous</option><?php foreach (ROLE_LABELS as $key => $label): ?><option value="<?= h($key) ?>" <?= $role === $key ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select></label>
  <label>Sexe<select name="sexe"><option value="">Tous</option><option value="M" <?= $sexe === 'M' ? 'selected' : '' ?>>Masculin</option><option value="F" <?= $sexe === 'F' ? 'selected' : '' ?>>Féminin</option></select></label>
  <label>Centre<select name="centre"><option value="">Tous</option><?php foreach ($centres as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $centreId === (int) $c['id'] ? 'selected' : '' ?>><?= h($c['nom']) ?></option><?php endforeach; ?></select></label>
  <label>Bacenta<select name="bacenta"><option value="">Tous</option><?php foreach ($bacentas as $b): ?><option value="<?= (int) $b['id'] ?>" <?= $bacentaId === (int) $b['id'] ? 'selected' : '' ?>><?= h($b['nom']) ?></option><?php endforeach; ?></select></label>
  <div class="filter-actions"><button type="submit" class="btn btn-outline"><i class="fa-solid fa-filter"></i> Appliquer</button></div>
</form>

<div class="mini-charts-grid">
  <div class="chart-card"><canvas id="userBacentaStructureChart" aria-label="Effectifs par Bacenta"></canvas></div>
  <div class="chart-card"><canvas id="userCentreStructureChart" aria-label="Effectifs par Centre"></canvas></div>
</div>
<div class="chart-card"><canvas id="userBasontaStructureChart" aria-label="Effectifs par Basonta"></canvas></div>
