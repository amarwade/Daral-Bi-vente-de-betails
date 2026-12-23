<?php
require __DIR__ . '/../src/bootstrap.php';

$dernieres = db()->query(SELECT_ANNONCE . " WHERE a.statut = 'disponible' ORDER BY a.date_creation DESC LIMIT 8")->fetchAll();

$parEspece = db()->query("SELECT c.id, c.nom, COUNT(a.id) AS nombre
    FROM categories c LEFT JOIN annonces a ON a.categorie_id = c.id AND a.statut = 'disponible'
    GROUP BY c.id, c.nom ORDER BY c.id")->fetchAll();

$races = db()->query("SELECT r.id, r.nom, COUNT(*) AS nombre FROM annonces a JOIN races r ON r.id = a.race_id
    WHERE a.statut = 'disponible' GROUP BY r.id, r.nom ORDER BY nombre DESC, r.nom LIMIT 6")->fetchAll();

$chiffres = db()->query("SELECT
    (SELECT COUNT(*) FROM annonces WHERE statut = 'disponible') AS annonces,
    (SELECT COUNT(*) FROM utilisateurs WHERE type_compte = 'vendeur') AS vendeurs,
    (SELECT COUNT(DISTINCT region_id) FROM annonces WHERE statut = 'disponible') AS regions")->fetch();

entete('Achetez et vendez du bétail au Sénégal', ['corps' => 'page-accueil']);
?>
<section class="accueil-haut">
  <div class="accueil-haut__troupeau" aria-hidden="true">
    <?= silhouette('bovin', 'troupeau__bete troupeau__bete--1') ?>
    <?= silhouette('mouton', 'troupeau__bete troupeau__bete--2') ?>
    <?= silhouette('chevre', 'troupeau__bete troupeau__bete--3') ?>
  </div>
  <div class="conteneur accueil-haut__grille">
    <div>
      <h1>Le daral, sans faire le déplacement.</h1>
      <p class="accueil-haut__intro">Moutons, chèvres et bovins mis en vente par des éleveurs de tout le Sénégal. Comparez les bêtes, contactez le vendeur, réservez en ligne.</p>
      <ul class="chiffres-cles">
        <li><strong><?= (int) $chiffres['annonces'] ?></strong>bêtes en vente</li>
        <li><strong><?= (int) $chiffres['vendeurs'] ?></strong><?= $chiffres['vendeurs'] > 1 ? 'éleveurs' : 'éleveur' ?></li>
        <li><strong><?= (int) $chiffres['regions'] ?></strong><?= $chiffres['regions'] > 1 ? 'régions' : 'région' ?></li>
      </ul>
    </div>
    <form class="recherche" action="annonces.php" method="get" role="search">
      <h2>Trouver une bête</h2>
      <div class="champ">
        <label for="q">Race, titre ou mot-clé</label>
        <input id="q" type="search" name="q" placeholder="Ladoum, Tabaski, chèvre laitière…">
      </div>
      <div class="recherche__ligne">
        <?= liste_choix('categorie', 'Espèce', references('categories'), '', [], 'Toutes') ?>
        <?= liste_choix('region', 'Région', references('regions'), '', [], 'Tout le Sénégal') ?>
      </div>
      <button class="bouton bouton--jaune bouton--large" type="submit">Voir les annonces</button>
    </form>
  </div>
</section>

<section class="section">
  <div class="conteneur">
    <div class="especes">
      <?php foreach ($parEspece as $esp): ?>
        <a class="espece espece--<?= classe_espece($esp['nom']) ?>" href="annonces.php?categorie=<?= (int) $esp['id'] ?>">
          <span class="espece__texte">
            <span class="espece__nom"><?= e($esp['nom']) ?></span>
            <span class="espece__nombre"><?= e(pluriel((int) $esp['nombre'], 'annonce')) ?></span>
          </span>
          <?= silhouette(classe_espece($esp['nom']), 'espece__silhouette') ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section--blanche">
  <div class="conteneur">
    <?php if ($races): ?>
      <div class="races">
        <h2 class="races__titre">Races les plus proposées</h2>
        <ul class="races__liste">
          <?php foreach ($races as $r): ?>
            <li><a href="annonces.php?race=<?= (int) $r['id'] ?>"><?= e($r['nom']) ?> <span><?= (int) $r['nombre'] ?></span></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
    <div class="section__tete">
      <h2>Dernières annonces</h2>
      <a href="annonces.php">Voir toutes les annonces</a>
    </div>
    <?php if ($dernieres): ?>
      <div class="grille-annonces">
        <?php foreach ($dernieres as $a) { echo carte_annonce($a); } ?>
      </div>
    <?php else: ?>
      <div class="vide">
        <h3>Aucune bête en vente pour le moment</h3>
        <p>Les premières annonces arrivent bientôt. Vous êtes éleveur ? Publiez la vôtre.</p>
        <a class="bouton" href="devenir-vendeur.php">Vendre sur Daral bi</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="conteneur">
    <h2>Acheter en trois étapes</h2>
    <ol class="etapes">
      <li>
        <h3>Choisissez</h3>
        <p>Filtrez par espèce, race, région et budget. Chaque annonce indique l'âge, le poids et le vendeur.</p>
      </li>
      <li>
        <h3>Réservez</h3>
        <p>Ajoutez la bête au panier et choisissez Wave, Orange Money ou le paiement à la livraison. Elle est réservée pour vous.</p>
      </li>
      <li>
        <h3>Recevez</h3>
        <p>Le vendeur confirme et organise la livraison. Vous suivez chaque étape depuis « Mes commandes ».</p>
      </li>
    </ol>
  </div>
</section>

<section class="appel-vendeur">
  <div class="conteneur appel-vendeur__grille">
    <div>
      <h2>Vous élevez des bêtes ?</h2>
      <p>Publiez vos annonces gratuitement, suivez le nombre de visites et gérez vos commandes depuis votre téléphone.</p>
    </div>
    <a class="bouton" href="devenir-vendeur.php">Devenir vendeur</a>
  </div>
</section>
<?php pied();
