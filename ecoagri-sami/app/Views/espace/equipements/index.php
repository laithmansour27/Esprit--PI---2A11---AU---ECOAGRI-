<div class="eyebrow">VOTRE EXPLOITATION</div>
<?php if (!empty($error)): ?><p class="flash flash-error" role="alert"><?= e($error) ?></p><?php endif; ?>
<h1>Équipements & maintenances</h1>
<p class="intro">Enregistrez votre matériel agricole et gardez un historique de ses opérations de maintenance.</p>
<section class="panel equipment-section">
  <h2 class="equipment-section-title">Ajouter un équipement</h2>
  <form method="post" action="<?= e(url('/equipements/creer')) ?>" class="crud-form">
    <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
    <label>Nom *<input name="nom" maxlength="100" required placeholder="Ex. Tracteur John Deere"></label>
    <label>Type<input name="type" maxlength="60" placeholder="Tracteur, pompe, matériel d’irrigation…"></label>
    <label>Date d’achat<input type="date" name="date_achat"></label>
    <label>État<input name="etat" maxlength="40" placeholder="Bon état, en panne, en réparation…"></label>
    <button class="button" type="submit">Ajouter l’équipement</button>
  </form>
</section>
<section class="panel equipment-section">
  <h2 class="equipment-section-title">Mes équipements (<?= count($equipements) ?>)</h2>
  <?php if (!$equipements): ?><p class="muted">Aucun équipement enregistré. Ajoutez votre premier équipement ci-dessus.</p><?php else: ?>
  <div class="table-scroll"><table><thead><tr><th>Nom</th><th>Type</th><th>Date d’achat</th><th>État</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($equipements as $eq): ?><tr><td colspan="5">
    <form method="post" action="<?= e(url('/equipements/modifier')) ?>" class="crud-form inline-form">
      <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>"><input type="hidden" name="id_equipement" value="<?= (int)$eq['id_equipement'] ?>">
      <label class="sr-only">Nom<input name="nom" maxlength="100" required value="<?= e($eq['nom']) ?>"></label>
      <label class="sr-only">Type<input name="type" maxlength="60" value="<?= e($eq['type']) ?>"></label>
      <label class="sr-only">Date d’achat<input type="date" name="date_achat" value="<?= e($eq['date_achat']) ?>"></label>
      <label class="sr-only">État<input name="etat" maxlength="40" value="<?= e($eq['etat']) ?>"></label>
      <button class="button small" type="submit">Enregistrer</button>
    </form>
    <form method="post" action="<?= e(url('/equipements/supprimer')) ?>" data-confirm="Supprimer cet équipement et tout son historique de maintenance ?" class="equipment-delete-form">
      <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>"><input type="hidden" name="id_equipement" value="<?= (int)$eq['id_equipement'] ?>"><button class="button small" type="submit">Supprimer</button>
    </form>
  </td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<section class="panel equipment-section">
  <h2 class="equipment-section-title">Enregistrer une maintenance</h2>
  <?php if (!$equipements): ?><p class="muted">Ajoutez d’abord un équipement.</p><?php else: ?>
  <form method="post" action="<?= e(url('/maintenances/creer')) ?>" class="crud-form">
    <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
    <label>Équipement *<select name="id_equipement" required><?php foreach ($equipements as $eq): ?><option value="<?= (int)$eq['id_equipement'] ?>"><?= e($eq['nom']) ?></option><?php endforeach; ?></select></label>
    <label>Date *<input type="date" name="date_maintenance" required value="<?= e($today) ?>"></label>
    <label>Description<textarea name="description" maxlength="5000" rows="3" placeholder="Nature de l’intervention…"></textarea></label>
    <label>Coût (DT)<input type="number" name="cout" min="0" max="99999999" step="0.01"></label>
    <label>Technicien<input name="nom_technicien" maxlength="100"></label>
    <button class="button" type="submit">Enregistrer la maintenance</button>
  </form><?php endif; ?>
</section>
<section class="panel"><h2 class="equipment-section-title">Historique des maintenances (<?= count($maintenances) ?>)</h2>
  <?php if (!$maintenances): ?><p class="muted">Aucune maintenance enregistrée.</p><?php else: ?><div class="table-scroll"><table><thead><tr><th>Équipement</th><th>Date</th><th>Description</th><th>Coût (DT)</th><th>Technicien</th><th>Action</th></tr></thead><tbody>
  <?php foreach ($maintenances as $m): ?><tr><td><?= e($m['equipement_nom']) ?></td><td><?= e($m['date_maintenance']) ?></td><td><?= e($m['description'] ?: '—') ?></td><td><?= e($m['cout'] ?? '—') ?></td><td><?= e($m['nom_technicien'] ?: '—') ?></td><td><form method="post" action="<?= e(url('/maintenances/supprimer')) ?>" data-confirm="Supprimer cette maintenance ?"><input type="hidden" name="csrf" value="<?= e($csrfToken) ?>"><input type="hidden" name="id_maintenance" value="<?= (int)$m['id_maintenance'] ?>"><button class="button small" type="submit">Supprimer</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
