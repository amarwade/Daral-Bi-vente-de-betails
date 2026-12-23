<?php
require __DIR__ . '/../src/bootstrap.php';

$u = exiger_connexion();
$stmt = db()->prepare(SELECT_ANNONCE . ' JOIN favoris f ON f.annonce_id = a.id WHERE f.utilisateur_id = ? ORDER BY f.date_ajout DESC');
$stmt->execute([$u['id']]);
$favoris = $stmt->fetchAll();

entete('Mes favoris', ['actif' => 'favoris']);
?>
<div class="conteneur">
  <div class="page-tete">
    <h1>Mes favoris</h1>
    <p>Les bêtes que vous avez mises de côté pour les comparer.</p>
  </div>
  <?php if ($favoris): ?>
    <div class="grille-annonces">
      <?php foreach ($favoris as $a) { echo carte_annonce($a); } ?>
    </div>
  <?php else: ?>
    <div class="vide">
      <h2>Aucun favori pour l'instant</h2>
      <p>Sur une annonce, choisissez « Ajouter aux favoris » pour la retrouver ici.</p>
      <a class="bouton" href="annonces.php">Parcourir les annonces</a>
    </div>
  <?php endif; ?>
</div>
<?php pied();
