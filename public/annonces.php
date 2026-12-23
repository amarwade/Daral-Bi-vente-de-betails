<?php
require __DIR__ . '/../src/bootstrap.php';

const PAR_PAGE = 12;
const TRIS = [
    'recent'     => 'Plus récentes',
    'prix_asc'   => 'Prix croissant',
    'prix_desc'  => 'Prix décroissant',
];

$entier = fn (string $cle) => filter_input(INPUT_GET, $cle, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) ?: null;
$filtres = [
    'q'         => trim((string) ($_GET['q'] ?? '')),
    'categorie' => $entier('categorie'),
    'race'      => $entier('race'),
    'region'    => $entier('region'),
    'prix_min'  => $entier('prix_min'),
    'prix_max'  => $entier('prix_max'),
];
$tri = array_key_exists($_GET['tri'] ?? '', TRIS) ? $_GET['tri'] : 'recent';
$page = max(1, (int) ($entier('page') ?? 1));

$conditions = ["a.statut IN ('disponible', 'reservee')"];
$parametres = [];
if ($filtres['q'] !== '') {
    $conditions[] = '(a.titre LIKE ? OR a.description LIKE ? OR r.nom LIKE ?)';
    $motif = '%' . addcslashes(mb_substr($filtres['q'], 0, 80), '%_\\') . '%';
    array_push($parametres, $motif, $motif, $motif);
}
foreach (['categorie' => 'a.categorie_id', 'race' => 'a.race_id', 'region' => 'a.region_id'] as $cle => $colonne) {
    if ($filtres[$cle]) {
        $conditions[] = "$colonne = ?";
        $parametres[] = $filtres[$cle];
    }
}
if ($filtres['prix_min']) {
    $conditions[] = 'a.prix >= ?';
    $parametres[] = $filtres['prix_min'];
}
if ($filtres['prix_max']) {
    $conditions[] = 'a.prix <= ?';
    $parametres[] = $filtres['prix_max'];
}
$where = ' WHERE ' . implode(' AND ', $conditions);
$ordre = match ($tri) {
    'prix_asc'  => 'a.prix ASC',
    'prix_desc' => 'a.prix DESC',
    default     => 'a.date_creation DESC',
};

$compte = db()->prepare('SELECT COUNT(*) FROM annonces a LEFT JOIN races r ON r.id = a.race_id' . $where);
$compte->execute($parametres);
$total = (int) $compte->fetchColumn();
$pages = max(1, (int) ceil($total / PAR_PAGE));
$page = min($page, $pages);

$stmt = db()->prepare(SELECT_ANNONCE . $where . " ORDER BY a.statut = 'reservee', $ordre LIMIT " . PAR_PAGE . ' OFFSET ' . (($page - 1) * PAR_PAGE));
$stmt->execute($parametres);
$annonces = $stmt->fetchAll();

$actifs = array_filter($filtres, fn ($v) => $v !== null && $v !== '');
$urlPage = fn (int $p) => 'annonces.php?' . http_build_query($actifs + ['tri' => $tri, 'page' => $p]);

entete('Annonces de bétail', ['actif' => 'annonces']);
?>
<div class="conteneur">
  <div class="page-tete">
    <h1>Annonces</h1>
    <p>Bêtes mises en vente par les éleveurs. Une bête « réservée » fait l'objet d'une commande en cours.</p>
  </div>

  <div class="mise-en-page-liste">
    <details class="filtres" open data-replier-mobile>
    <summary><h2 id="titre-filtres">Filtrer<?= $actifs ? ' (' . count($actifs) . ')' : '' ?></h2></summary>
    <form method="get" action="annonces.php" aria-labelledby="titre-filtres">
      <div class="champ">
        <label for="filtre-q">Mot-clé</label>
        <input id="filtre-q" type="search" name="q" value="<?= e($filtres['q']) ?>">
      </div>
      <?= liste_choix('categorie', 'Espèce', references('categories'), $filtres['categorie'], [], 'Toutes') ?>
      <?= liste_choix('race', 'Race', references('races'), $filtres['race'], [], 'Toutes') ?>
      <?= liste_choix('region', 'Région', references('regions'), $filtres['region'], [], 'Tout le Sénégal') ?>
      <fieldset class="champ paiements">
        <legend>Prix en FCFA</legend>
        <div class="filtres__prix">
          <div>
            <label class="visuellement-cache" for="prix-min">Prix minimum</label>
            <input id="prix-min" type="number" name="prix_min" min="0" step="5000" placeholder="Min." value="<?= e($filtres['prix_min']) ?>">
          </div>
          <div>
            <label class="visuellement-cache" for="prix-max">Prix maximum</label>
            <input id="prix-max" type="number" name="prix_max" min="0" step="5000" placeholder="Max." value="<?= e($filtres['prix_max']) ?>">
          </div>
        </div>
      </fieldset>
      <input type="hidden" name="tri" value="<?= e($tri) ?>">
      <div class="filtres__actions">
        <button class="bouton" type="submit">Appliquer</button>
        <?php if ($actifs): ?><a href="annonces.php">Tout effacer</a><?php endif; ?>
      </div>
    </form>
    </details>

    <section aria-labelledby="titre-resultats">
      <div class="resultats__tete">
        <p id="titre-resultats" role="status"><?= e(pluriel($total, 'annonce')) ?></p>
        <form method="get" action="annonces.php" class="champ">
          <?php foreach ($actifs as $cle => $valeur): ?>
            <input type="hidden" name="<?= e($cle) ?>" value="<?= e($valeur) ?>">
          <?php endforeach; ?>
          <label for="tri">Trier par</label>
          <select id="tri" name="tri" data-envoi-auto>
            <?php foreach (TRIS as $cle => $texte): ?>
              <option value="<?= e($cle) ?>"<?= $cle === $tri ? ' selected' : '' ?>><?= e($texte) ?></option>
            <?php endforeach; ?>
          </select>
          <noscript><button class="bouton bouton--petit" type="submit">Trier</button></noscript>
        </form>
      </div>

      <?php if ($annonces): ?>
        <div class="grille-annonces">
          <?php foreach ($annonces as $a) { echo carte_annonce($a); } ?>
        </div>
        <?php if ($pages > 1): ?>
          <nav class="pagination" aria-label="Pages de résultats">
            <?php for ($p = 1; $p <= $pages; $p++): ?>
              <?php if ($p === $page): ?>
                <span aria-current="page"><?= $p ?></span>
              <?php else: ?>
                <a href="<?= e($urlPage($p)) ?>"><?= $p ?></a>
              <?php endif; ?>
            <?php endfor; ?>
          </nav>
        <?php endif; ?>
      <?php else: ?>
        <div class="vide">
          <h2>Aucune annonce ne correspond</h2>
          <p>Élargissez la région ou le budget, ou retirez un filtre.</p>
          <a class="bouton bouton--clair" href="annonces.php">Voir toutes les annonces</a>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>
<?php pied();
