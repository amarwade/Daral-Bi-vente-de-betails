<?php
require __DIR__ . '/../src/bootstrap.php';

$u = exiger_connexion();

// L'acheteur peut annuler tant que le vendeur n'a pas confirmé.
if (est_post()) {
    $id = filter_input(INPUT_POST, 'commande', FILTER_VALIDATE_INT);
    $pdo = db();
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT id, annonce_id FROM commandes WHERE id = ? AND acheteur_id = ? AND statut = 'en_attente' FOR UPDATE");
    $stmt->execute([$id, $u['id']]);
    $c = $stmt->fetch();
    if ($c) {
        $pdo->prepare("UPDATE commandes SET statut = 'annulee' WHERE id = ?")->execute([$c['id']]);
        $pdo->prepare("UPDATE annonces SET statut = 'disponible' WHERE id = ? AND statut = 'reservee'")->execute([$c['annonce_id']]);
        $pdo->commit();
        flash('succes', 'Commande annulée. La bête est de nouveau en vente.');
    } else {
        $pdo->rollBack();
        flash('erreur', 'Cette commande ne peut plus être annulée : contactez le vendeur.');
    }
    rediriger('mes-commandes.php');
}

$stmt = db()->prepare('SELECT co.*, a.titre, a.image, a.utilisateur_id, c.nom AS categorie, r.nom AS race,
        u.nom AS vendeur_nom, u.nom_entreprise, u.telephone AS vendeur_telephone
    FROM commandes co
    JOIN annonces a ON a.id = co.annonce_id
    JOIN categories c ON c.id = a.categorie_id
    LEFT JOIN races r ON r.id = a.race_id
    JOIN utilisateurs u ON u.id = a.utilisateur_id
    WHERE co.acheteur_id = ?
    ORDER BY co.date_commande DESC');
$stmt->execute([$u['id']]);
$commandes = $stmt->fetchAll();

$etapes = ['en_attente', 'confirmee', 'en_livraison', 'livree'];

entete('Mes commandes', ['actif' => 'commandes']);
?>
<div class="conteneur">
  <div class="page-tete">
    <h1>Mes commandes</h1>
    <p>Suivez vos achats. Vous pouvez annuler une commande tant que le vendeur ne l'a pas confirmée.</p>
  </div>

  <?php if (!$commandes): ?>
    <div class="vide">
      <h2>Aucune commande pour l'instant</h2>
      <p>Quand vous réservez une bête, elle apparaît ici avec son suivi.</p>
      <a class="bouton" href="annonces.php">Parcourir les annonces</a>
    </div>
  <?php endif; ?>

  <?php foreach ($commandes as $co):
      $rang = array_search($co['statut'], $etapes, true); ?>
    <article class="commande<?= $co['statut'] === 'annulee' ? ' commande--annulee' : '' ?>">
      <div class="commande__tete">
        <h2><a href="annonce.php?id=<?= (int) $co['annonce_id'] ?>"><?= e($co['titre']) ?></a></h2>
        <span class="statut statut--<?= e($co['statut']) ?>"><?= e(STATUTS_COMMANDE[$co['statut']]) ?></span>
      </div>
      <p class="commande__infos">
        Commande n<sup>o</sup> <?= (int) $co['id'] ?> du <?= e(date_fr($co['date_commande'], true)) ?>,
        <?= e(prix($co['montant'])) ?>, <?= e(MODES_PAIEMENT[$co['mode_paiement']]) ?>.
        Vendeur : <?= e($co['nom_entreprise'] ?: $co['vendeur_nom']) ?>, <a href="tel:<?= e(preg_replace('/\s+/', '', $co['vendeur_telephone'])) ?>"><?= e($co['vendeur_telephone']) ?></a>.
      </p>
      <?php if ($co['statut'] !== 'annulee'): ?>
        <ol class="suivi" aria-label="Suivi de la commande">
          <?php foreach ($etapes as $i => $etape): ?>
            <li class="<?= $i < $rang ? 'est-faite' : ($i === $rang ? 'est-actuelle' : '') ?>"<?= $i === $rang ? ' aria-current="step"' : '' ?>>
              <?= e(STATUTS_COMMANDE[$etape]) ?>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
      <?php if ($co['statut'] === 'en_attente'): ?>
        <form method="post" action="mes-commandes.php" data-confirmer="Annuler cette commande ? La bête sera remise en vente.">
          <?= csrf_champ() ?>
          <input type="hidden" name="commande" value="<?= (int) $co['id'] ?>">
          <button class="bouton bouton--danger bouton--petit" type="submit">Annuler la commande</button>
        </form>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</div>
<?php pied();
