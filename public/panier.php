<?php
require __DIR__ . '/../src/bootstrap.php';

$_SESSION['panier'] ??= [];

if (est_post()) {
    $id = filter_input(INPUT_POST, 'annonce', FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';
    if ($action === 'ajouter' && $id) {
        $a = annonce($id);
        $u = utilisateur();
        if (!$a || $a['statut'] !== 'disponible') {
            flash('erreur', "Cette bête n'est plus disponible.");
        } elseif ($u && (int) $u['id'] === (int) $a['utilisateur_id']) {
            flash('erreur', 'Vous ne pouvez pas acheter votre propre annonce.');
        } else {
            $_SESSION['panier'][$id] = true;
            flash('succes', '« ' . $a['titre'] . ' » a été ajouté au panier.');
        }
    } elseif ($action === 'retirer' && $id) {
        unset($_SESSION['panier'][$id]);
        flash('info', 'Annonce retirée du panier.');
    }
    rediriger('panier.php');
}

// On relit les annonces : une bête peut avoir été réservée par quelqu'un d'autre entre-temps.
$articles = [];
$retirees = [];
if ($_SESSION['panier']) {
    $ids = array_map('intval', array_keys($_SESSION['panier']));
    $marques = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(SELECT_ANNONCE . " WHERE a.id IN ($marques)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $a) {
        if ($a['statut'] === 'disponible') {
            $articles[] = $a;
        } else {
            $retirees[] = $a['titre'];
            unset($_SESSION['panier'][$a['id']]);
        }
    }
    // Annonces supprimées entre-temps
    foreach ($ids as $id) {
        if (!in_array($id, array_column($articles, 'id'), true) && isset($_SESSION['panier'][$id])) {
            unset($_SESSION['panier'][$id]);
        }
    }
}
$total = array_sum(array_column($articles, 'prix'));

entete('Mon panier', ['actif' => 'panier']);
?>
<div class="conteneur formulaire-page">
  <section aria-labelledby="titre-panier">
    <h1 id="titre-panier">Mon panier</h1>
    <?php foreach ($retirees as $titre): ?>
      <p class="message message--erreur">« <?= e($titre) ?> » vient d'être réservé par un autre acheteur et a été retiré de votre panier.</p>
    <?php endforeach; ?>

    <?php if ($articles): ?>
      <?php foreach ($articles as $a): ?>
        <div class="panier-ligne">
          <a class="panier-ligne__visuel" href="annonce.php?id=<?= (int) $a['id'] ?>" tabindex="-1" aria-hidden="true"><?= visuel($a) ?></a>
          <div>
            <h2><a href="annonce.php?id=<?= (int) $a['id'] ?>"><?= e($a['titre']) ?></a></h2>
            <p><?= e($a['nom_entreprise'] ?: $a['vendeur_nom']) ?>, <?= e($a['region']) ?></p>
            <p><strong><?= e(prix($a['prix'])) ?></strong></p>
          </div>
          <form method="post" action="panier.php">
            <?= csrf_champ() ?>
            <input type="hidden" name="action" value="retirer">
            <input type="hidden" name="annonce" value="<?= (int) $a['id'] ?>">
            <button class="bouton bouton--clair bouton--petit" type="submit">Retirer</button>
          </form>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="vide">
        <h2>Votre panier est vide</h2>
        <p>Ajoutez une bête depuis sa fiche pour la réserver.</p>
        <a class="bouton" href="annonces.php">Parcourir les annonces</a>
      </div>
    <?php endif; ?>
  </section>

  <?php if ($articles): ?>
    <aside class="panneau panneau--accent" aria-labelledby="titre-recap">
      <h2 id="titre-recap">Récapitulatif</h2>
      <p class="texte-discret">Chaque bête fait l'objet d'une commande auprès de son vendeur. Les frais de livraison se règlent avec lui.</p>
      <div class="total"><span><?= e(pluriel(count($articles), 'bête')) ?></span><strong><?= e(prix($total)) ?></strong></div>
      <a class="bouton bouton--jaune bouton--large" href="commande.php">Passer la commande</a>
    </aside>
  <?php endif; ?>
</div>
<?php pied();
