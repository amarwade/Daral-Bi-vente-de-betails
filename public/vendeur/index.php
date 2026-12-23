<?php
require __DIR__ . '/../../src/bootstrap.php';

$u = exiger_vendeur();

// Étapes que le vendeur peut faire suivre à une commande reçue.
const SUITES = [
    'en_attente'   => ['confirmee', 'annulee'],
    'confirmee'    => ['en_livraison', 'annulee'],
    'en_livraison' => ['livree'],
];

if (est_post()) {
    $id = filter_input(INPUT_POST, 'commande', FILTER_VALIDATE_INT);
    $nouveau = (string) ($_POST['statut'] ?? '');
    $pdo = db();
    $pdo->beginTransaction();
    // La commande doit porter sur une annonce de ce vendeur.
    $stmt = $pdo->prepare('SELECT co.id, co.statut, co.annonce_id FROM commandes co
        JOIN annonces a ON a.id = co.annonce_id WHERE co.id = ? AND a.utilisateur_id = ? FOR UPDATE');
    $stmt->execute([$id, $u['id']]);
    $c = $stmt->fetch();
    if ($c && in_array($nouveau, SUITES[$c['statut']] ?? [], true)) {
        $pdo->prepare('UPDATE commandes SET statut = ? WHERE id = ?')->execute([$nouveau, $c['id']]);
        $etatAnnonce = ['annulee' => 'disponible', 'livree' => 'vendue'][$nouveau] ?? 'reservee';
        $pdo->prepare('UPDATE annonces SET statut = ? WHERE id = ?')->execute([$etatAnnonce, $c['annonce_id']]);
        $pdo->commit();
        flash('succes', 'Commande n° ' . $c['id'] . ' : ' . mb_strtolower(STATUTS_COMMANDE[$nouveau]) . '.');
    } else {
        $pdo->rollBack();
        flash('erreur', "Ce changement n'est pas possible pour cette commande.");
    }
    rediriger('index.php?vue=commandes');
}

$vue = ($_GET['vue'] ?? '') === 'commandes' ? 'commandes' : 'annonces';

$stmt = db()->prepare('SELECT a.*, c.nom AS categorie, r.nom AS race, g.nom AS region,
        (SELECT COUNT(*) FROM vues_annonces v WHERE v.annonce_id = a.id) AS vues,
        (SELECT COUNT(*) FROM favoris f WHERE f.annonce_id = a.id) AS favoris
    FROM annonces a
    JOIN categories c ON c.id = a.categorie_id
    LEFT JOIN races r ON r.id = a.race_id
    JOIN regions g ON g.id = a.region_id
    WHERE a.utilisateur_id = ?
    ORDER BY FIELD(a.statut, "disponible", "reservee", "vendue"), a.date_creation DESC');
$stmt->execute([$u['id']]);
$annonces = $stmt->fetchAll();

$stmt = db()->prepare('SELECT co.*, a.titre, ach.nom AS acheteur
    FROM commandes co
    JOIN annonces a ON a.id = co.annonce_id
    JOIN utilisateurs ach ON ach.id = co.acheteur_id
    WHERE a.utilisateur_id = ?
    ORDER BY FIELD(co.statut, "en_attente", "confirmee", "en_livraison", "livree", "annulee"), co.date_commande DESC');
$stmt->execute([$u['id']]);
$commandes = $stmt->fetchAll();

$aTraiter = count(array_filter($commandes, fn ($c) => isset(SUITES[$c['statut']])));
$enVente = count(array_filter($annonces, fn ($a) => $a['statut'] === 'disponible'));
$vues = array_sum(array_column($annonces, 'vues'));
$ventes = array_sum(array_map(fn ($c) => $c['statut'] === 'livree' ? (int) $c['montant'] : 0, $commandes));

entete('Espace vendeur', ['actif' => 'vendeur']);
?>
<section class="tableau-bord-tete">
  <div class="conteneur">
    <div class="tableau-bord-tete__ligne">
      <div>
        <h1><?= e($u['nom_entreprise'] ?: $u['nom']) ?></h1>
        <p>
          <?php if ($u['vendeur_verifie']): ?>
            <span class="etiquette etiquette--verifie">Vendeur vérifié</span>
          <?php else: ?>
            Votre élevage n'est pas encore vérifié par l'équipe Daral bi.
          <?php endif; ?>
        </p>
      </div>
      <a class="bouton bouton--jaune" href="annonce.php">Publier une annonce</a>
    </div>
    <ul class="indicateurs">
      <li><strong><?= $enVente ?></strong><span><?= $enVente > 1 ? 'annonces en vente' : 'annonce en vente' ?></span></li>
      <li><strong><?= $aTraiter ?></strong><span><?= $aTraiter > 1 ? 'commandes à traiter' : 'commande à traiter' ?></span></li>
      <li><strong><?= $vues ?></strong><span>visites des annonces</span></li>
      <li><strong><?= e(prix($ventes)) ?></strong><span>de ventes livrées</span></li>
    </ul>
  </div>
</section>

<div class="conteneur">
  <nav class="onglets" aria-label="Sections de l'espace vendeur">
    <a href="index.php"<?= $vue === 'annonces' ? ' aria-current="page"' : '' ?>>Mes annonces (<?= count($annonces) ?>)</a>
    <a href="index.php?vue=commandes"<?= $vue === 'commandes' ? ' aria-current="page"' : '' ?>>Commandes reçues (<?= count($commandes) ?>)</a>
  </nav>

  <?php if ($vue === 'annonces'): ?>
    <?php if (!$annonces): ?>
      <div class="vide">
        <h2>Vous n'avez encore rien publié</h2>
        <p>Une annonce avec une photo nette, l'âge et le poids attire bien plus d'acheteurs.</p>
        <a class="bouton" href="annonce.php">Publier ma première annonce</a>
      </div>
    <?php else: ?>
      <div class="tableau-conteneur">
        <table>
          <caption class="visuellement-cache">Mes annonces</caption>
          <thead>
            <tr><th>Annonce</th><th class="nombre">Prix</th><th>État</th><th class="nombre">Visites</th><th class="nombre">Favoris</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach ($annonces as $a): ?>
              <tr>
                <td>
                  <div class="mini-annonce">
                    <div class="mini-annonce__visuel"><?= visuel($a) ?></div>
                    <div>
                      <a href="../annonce.php?id=<?= (int) $a['id'] ?>"><?= e($a['titre']) ?></a><br>
                      <span class="texte-discret"><?= e($a['region']) ?>, publiée le <?= e(date_fr($a['date_creation'])) ?></span>
                    </div>
                  </div>
                </td>
                <td class="nombre"><?= e(prix($a['prix'])) ?></td>
                <td><span class="etiquette etiquette--<?= e($a['statut']) ?>"><?= e(STATUTS_ANNONCE[$a['statut']]) ?></span></td>
                <td class="nombre"><?= (int) $a['vues'] ?></td>
                <td class="nombre"><?= (int) $a['favoris'] ?></td>
                <td>
                  <div class="actions-ligne">
                    <a class="bouton bouton--clair bouton--petit" href="annonce.php?id=<?= (int) $a['id'] ?>">Modifier</a>
                    <?php if ($a['statut'] === 'disponible'): ?>
                      <form method="post" action="supprimer.php" data-confirmer="Supprimer définitivement « <?= e($a['titre']) ?> » ?">
                        <?= csrf_champ() ?>
                        <input type="hidden" name="annonce" value="<?= (int) $a['id'] ?>">
                        <button class="bouton bouton--danger bouton--petit" type="submit">Supprimer</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

  <?php else: ?>
    <?php if (!$commandes): ?>
      <div class="vide">
        <h2>Aucune commande reçue</h2>
        <p>Quand un acheteur réserve une de vos bêtes, la commande s'affiche ici avec son numéro de téléphone.</p>
      </div>
    <?php else: ?>
      <div class="tableau-conteneur">
        <table>
          <caption class="visuellement-cache">Commandes reçues</caption>
          <thead>
            <tr><th>N<sup>o</sup></th><th>Bête</th><th>Acheteur</th><th>Livraison</th><th>Paiement</th><th>État</th><th>Suite</th></tr>
          </thead>
          <tbody>
            <?php foreach ($commandes as $c): ?>
              <tr>
                <td><?= (int) $c['id'] ?></td>
                <td><?= e($c['titre']) ?><br><span class="texte-discret"><?= e(prix($c['montant'])) ?>, le <?= e(date_fr($c['date_commande'])) ?></span></td>
                <td><?= e($c['acheteur']) ?><br><a href="tel:<?= e(preg_replace('/\s+/', '', $c['telephone'])) ?>"><?= e($c['telephone']) ?></a></td>
                <td><?= e($c['adresse']) ?></td>
                <td><?= e(MODES_PAIEMENT[$c['mode_paiement']]) ?></td>
                <td><span class="statut statut--<?= e($c['statut']) ?>"><?= e(STATUTS_COMMANDE[$c['statut']]) ?></span></td>
                <td>
                  <?php if (isset(SUITES[$c['statut']])): ?>
                    <form method="post" action="index.php" class="actions-ligne">
                      <?= csrf_champ() ?>
                      <input type="hidden" name="commande" value="<?= (int) $c['id'] ?>">
                      <label class="visuellement-cache" for="statut-<?= (int) $c['id'] ?>">Nouvel état de la commande <?= (int) $c['id'] ?></label>
                      <select id="statut-<?= (int) $c['id'] ?>" name="statut">
                        <?php foreach (SUITES[$c['statut']] as $s): ?>
                          <option value="<?= e($s) ?>"><?= e(STATUTS_COMMANDE[$s]) ?></option>
                        <?php endforeach; ?>
                      </select>
                      <button class="bouton bouton--petit" type="submit">Valider</button>
                    </form>
                  <?php else: ?>
                    <span class="texte-discret">Terminée</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php pied();
