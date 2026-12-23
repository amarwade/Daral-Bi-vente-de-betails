<?php
require __DIR__ . '/../src/bootstrap.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$a = $id ? annonce($id) : null;
if (!$a) {
    http_response_code(404);
    entete('Annonce introuvable');
    echo '<div class="conteneur texte"><h1>Annonce introuvable</h1><p>Cette annonce a été retirée ou n\'a jamais existé.</p>'
        . '<a class="bouton" href="annonces.php">Voir les annonces</a></div>';
    pied();
    exit;
}

noter_vue($a);
$u = utilisateur();
$estProprietaire = $u && (int) $u['id'] === (int) $a['utilisateur_id'];
$dansPanier = isset($_SESSION['panier'][$a['id']]);

$favori = false;
if ($u) {
    $stmt = db()->prepare('SELECT 1 FROM favoris WHERE utilisateur_id = ? AND annonce_id = ?');
    $stmt->execute([$u['id'], $a['id']]);
    $favori = (bool) $stmt->fetchColumn();
}

$vues = db()->prepare('SELECT COUNT(*) FROM vues_annonces WHERE annonce_id = ?');
$vues->execute([$a['id']]);
$nombreVues = (int) $vues->fetchColumn();

$similaires = db()->prepare(SELECT_ANNONCE . " WHERE a.categorie_id = ? AND a.id <> ? AND a.statut = 'disponible'
    ORDER BY (a.race_id <=> ?) DESC, a.date_creation DESC LIMIT 4");
$similaires->execute([$a['categorie_id'], $a['id'], $a['race_id']]);
$similaires = $similaires->fetchAll();

$retour = $_SERVER['REQUEST_URI'] ?? '/annonce.php?id=' . (int) $a['id'];
entete($a['titre'], ['actif' => 'annonces']);
?>
<div class="conteneur">
  <nav class="fil" aria-label="Fil d'Ariane">
    <ol>
      <li><a href="annonces.php">Annonces</a></li>
      <li><a href="annonces.php?categorie=<?= (int) $a['categorie_id'] ?>"><?= e($a['categorie']) ?></a></li>
      <li aria-current="page"><?= e($a['titre']) ?></li>
    </ol>
  </nav>

  <div class="fiche">
    <div class="fiche__visuel"><?= visuel($a) ?></div>

    <div class="fiche__infos">
      <h1><?= e($a['titre']) ?> <?= badge_statut($a['statut']) ?></h1>
      <p class="prix prix--grand"><?= e(prix($a['prix'])) ?></p>

      <dl class="caracteristiques">
        <div><dt>Race</dt><dd><?= e($a['race'] ?? 'Non précisée') ?></dd></div>
        <div><dt>Âge</dt><dd><?= $a['age'] !== null ? e(age_fr((int) $a['age'])) : 'Non précisé' ?></dd></div>
        <div><dt>Poids</dt><dd><?= $a['poids'] !== null ? e($a['poids'] . ' kg') : 'Non précisé' ?></dd></div>
        <div><dt>Région</dt><dd><?= e($a['region']) ?></dd></div>
      </dl>

      <?php if ($estProprietaire): ?>
        <p class="message message--info">C'est votre annonce. Elle a été vue <?= e(pluriel($nombreVues, 'fois', 'fois')) ?>.</p>
        <div class="fiche__achat">
          <a class="bouton" href="vendeur/annonce.php?id=<?= (int) $a['id'] ?>">Modifier l'annonce</a>
          <a class="bouton bouton--clair" href="vendeur/index.php">Mon espace vendeur</a>
        </div>
      <?php elseif ($a['statut'] === 'disponible'): ?>
        <div class="fiche__achat">
          <?php if ($dansPanier): ?>
            <a class="bouton bouton--jaune" href="panier.php">Voir le panier</a>
          <?php else: ?>
            <form method="post" action="panier.php">
              <?= csrf_champ() ?>
              <input type="hidden" name="action" value="ajouter">
              <input type="hidden" name="annonce" value="<?= (int) $a['id'] ?>">
              <button class="bouton bouton--jaune" type="submit">Ajouter au panier</button>
            </form>
          <?php endif; ?>
          <?php if ($u): ?>
            <form method="post" action="favori.php">
              <?= csrf_champ() ?>
              <input type="hidden" name="annonce" value="<?= (int) $a['id'] ?>">
              <input type="hidden" name="retour" value="<?= e($retour) ?>">
              <button class="bouton bouton--clair" type="submit" aria-pressed="<?= $favori ? 'true' : 'false' ?>">
                <?= $favori ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>
              </button>
            </form>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <p class="message message--info">
          <?= $a['statut'] === 'vendue'
              ? 'Cette bête a été vendue.'
              : 'Cette bête est réservée : une commande est en cours. Elle sera de nouveau en vente si la commande est annulée.' ?>
        </p>
      <?php endif; ?>

      <h2>Description</h2>
      <p class="description"><?= e($a['description']) ?></p>

      <section class="vendeur-carte" aria-labelledby="titre-vendeur">
        <h2 id="titre-vendeur"><?= e($a['nom_entreprise'] ?: $a['vendeur_nom']) ?></h2>
        <?php if ($a['vendeur_verifie']): ?>
          <p><span class="etiquette etiquette--verifie">Vendeur vérifié</span></p>
        <?php endif; ?>
        <?php if ($u): ?>
          <p>Téléphone : <a href="tel:<?= e(preg_replace('/\s+/', '', $a['vendeur_telephone'])) ?>"><?= e($a['vendeur_telephone']) ?></a></p>
        <?php else: ?>
          <p class="texte-discret"><a href="connexion.php?retour=<?= e(urlencode($retour)) ?>">Connectez-vous</a> pour voir le numéro du vendeur.</p>
        <?php endif; ?>
        <p class="texte-discret">Annonce publiée le <?= e(date_fr($a['date_creation'])) ?>.</p>
      </section>
    </div>
  </div>

  <?php if ($similaires): ?>
    <section class="section" aria-labelledby="titre-similaires">
      <h2 id="titre-similaires">D'autres <?= e(mb_strtolower($a['categorie'])) ?> en vente</h2>
      <div class="grille-annonces">
        <?php foreach ($similaires as $s) { echo carte_annonce($s); } ?>
      </div>
    </section>
  <?php endif; ?>
</div>
<?php pied();
