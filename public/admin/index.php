<?php
require __DIR__ . '/../../src/bootstrap.php';

$admin = exiger_admin();

const VUES = [
    'apercu'       => 'Aperçu',
    'utilisateurs' => 'Utilisateurs',
    'annonces'     => 'Annonces',
    'commandes'    => 'Commandes',
    'messages'     => 'Messages',
];
$vue = array_key_exists($_GET['vue'] ?? '', VUES) ? $_GET['vue'] : 'apercu';

if (est_post()) {
    $action = (string) ($_POST['action'] ?? '');
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    switch ($action) {
        case 'verifier':
            $stmt = db()->prepare("UPDATE utilisateurs SET vendeur_verifie = 1 - vendeur_verifie WHERE id = ? AND type_compte = 'vendeur'");
            $stmt->execute([$id]);
            flash($stmt->rowCount() ? 'succes' : 'erreur', $stmt->rowCount() ? 'Statut de vérification mis à jour.' : 'Vendeur introuvable.');
            break;
        case 'supprimer_annonce':
            require __DIR__ . '/../../src/upload.php';
            $stmt = db()->prepare("SELECT a.image, (SELECT COUNT(*) FROM commandes c WHERE c.annonce_id = a.id AND c.statut <> 'annulee') AS actives
                                   FROM annonces a WHERE a.id = ?");
            $stmt->execute([$id]);
            $a = $stmt->fetch();
            if (!$a) {
                flash('erreur', 'Annonce introuvable.');
            } elseif ($a['actives'] > 0) {
                flash('erreur', "Cette annonce a une commande en cours ou terminée : elle est conservée pour le suivi de l'acheteur.");
            } else {
                db()->prepare('DELETE FROM annonces WHERE id = ?')->execute([$id]);
                supprimer_image($a['image']);
                flash('succes', 'Annonce supprimée.');
            }
            break;
        case 'message_lu':
            db()->prepare('UPDATE contacts SET lu = 1 WHERE id = ?')->execute([$id]);
            flash('succes', 'Message marqué comme traité.');
            break;
    }
    rediriger('index.php?vue=' . urlencode($vue));
}

$pdo = db();
$chiffres = $pdo->query("SELECT
    (SELECT COUNT(*) FROM utilisateurs) AS utilisateurs,
    (SELECT COUNT(*) FROM utilisateurs WHERE type_compte = 'vendeur') AS vendeurs,
    (SELECT COUNT(*) FROM utilisateurs WHERE type_compte = 'vendeur' AND vendeur_verifie = 0) AS a_verifier,
    (SELECT COUNT(*) FROM annonces WHERE statut = 'disponible') AS en_vente,
    (SELECT COUNT(*) FROM commandes WHERE statut IN ('en_attente', 'confirmee', 'en_livraison')) AS en_cours,
    (SELECT COALESCE(SUM(montant), 0) FROM commandes WHERE statut = 'livree') AS ventes,
    (SELECT COUNT(*) FROM vues_annonces WHERE date_vue > NOW() - INTERVAL 30 DAY) AS visites,
    (SELECT COUNT(*) FROM contacts WHERE lu = 0) AS messages")->fetch();

entete('Administration');
?>
<section class="tableau-bord-tete">
  <div class="conteneur">
    <div class="tableau-bord-tete__ligne">
      <div>
        <h1>Administration</h1>
        <p>Connecté en tant que <?= e($admin['identifiant']) ?>.</p>
      </div>
      <form method="post" action="deconnexion.php">
        <?= csrf_champ() ?>
        <button class="bouton bouton--jaune" type="submit">Se déconnecter</button>
      </form>
    </div>
    <ul class="indicateurs">
      <li><strong><?= (int) $chiffres['en_vente'] ?></strong><span>annonces en vente</span></li>
      <li><strong><?= (int) $chiffres['en_cours'] ?></strong><span>commandes en cours</span></li>
      <li><strong><?= e(prix($chiffres['ventes'])) ?></strong><span>de ventes livrées</span></li>
      <li><strong><?= (int) $chiffres['visites'] ?></strong><span>visites d'annonces sur 30 jours</span></li>
    </ul>
  </div>
</section>

<div class="conteneur">
  <nav class="onglets" aria-label="Sections de l'administration">
    <?php foreach (VUES as $cle => $nom):
        $compteur = ['messages' => (int) $chiffres['messages'], 'utilisateurs' => (int) $chiffres['a_verifier']][$cle] ?? 0; ?>
      <a href="index.php?vue=<?= e($cle) ?>"<?= $vue === $cle ? ' aria-current="page"' : '' ?>><?= e($nom) ?><?php if ($compteur): ?> <span class="pastille"><?= $compteur ?></span><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>

<?php if ($vue === 'apercu'):
    $especes = $pdo->query("SELECT c.nom, COUNT(a.id) AS n FROM categories c
        LEFT JOIN annonces a ON a.categorie_id = c.id AND a.statut = 'disponible' GROUP BY c.id, c.nom ORDER BY n DESC")->fetchAll();
    $regions = $pdo->query("SELECT g.nom, COUNT(a.id) AS n FROM regions g
        JOIN annonces a ON a.region_id = g.id AND a.statut = 'disponible' GROUP BY g.id, g.nom ORDER BY n DESC LIMIT 6")->fetchAll();
    $statuts = $pdo->query('SELECT statut, COUNT(*) AS n FROM commandes GROUP BY statut')->fetchAll(PDO::FETCH_KEY_PAIR);
    $plusVues = $pdo->query('SELECT a.id, a.titre, COUNT(v.id) AS n FROM annonces a
        JOIN vues_annonces v ON v.annonce_id = a.id GROUP BY a.id, a.titre ORDER BY n DESC LIMIT 5')->fetchAll();

    // Barres horizontales en SVG : la politique de sécurité interdit les styles en ligne.
    $barres = function (array $lignes): string {
        $max = max(1, ...array_map(fn ($l) => (int) $l['n'], $lignes));
        $html = '<ul class="barres">';
        foreach ($lignes as $l) {
            $largeur = round(100 * (int) $l['n'] / $max, 1);
            $html .= '<li><span>' . e($l['nom']) . '</span>'
                . '<svg class="barres__piste" viewBox="0 0 100 14" preserveAspectRatio="none" width="100%" height="14" aria-hidden="true">'
                . '<rect class="barres__valeur" width="' . $largeur . '" height="14" rx="2" fill="#1f3a6b"/></svg>'
                . '<span>' . (int) $l['n'] . '</span></li>';
        }
        return $html . '</ul>';
    };
?>
  <div class="grille-admin">
    <section class="panneau" aria-labelledby="t-especes">
      <h2 id="t-especes">Annonces en vente par espèce</h2>
      <?= $barres($especes) ?>
    </section>
    <section class="panneau" aria-labelledby="t-regions">
      <h2 id="t-regions">Régions les plus actives</h2>
      <?= $regions ? $barres($regions) : '<p class="texte-discret">Aucune annonce en vente.</p>' ?>
    </section>
    <section class="panneau" aria-labelledby="t-commandes">
      <h2 id="t-commandes">Commandes par état</h2>
      <?= $barres(array_map(fn ($cle, $nom) => ['nom' => $nom, 'n' => $statuts[$cle] ?? 0], array_keys(STATUTS_COMMANDE), STATUTS_COMMANDE)) ?>
    </section>
    <section class="panneau" aria-labelledby="t-vues">
      <h2 id="t-vues">Annonces les plus consultées</h2>
      <ol>
        <?php foreach ($plusVues as $p): ?>
          <li><a href="../annonce.php?id=<?= (int) $p['id'] ?>"><?= e($p['titre']) ?></a>, <?= e(pluriel((int) $p['n'], 'visite')) ?></li>
        <?php endforeach; ?>
      </ol>
    </section>
  </div>
  <p class="texte-discret"><?= e(pluriel((int) $chiffres['utilisateurs'], 'compte')) ?>, dont <?= e(pluriel((int) $chiffres['vendeurs'], 'vendeur')) ?>.
    <?php if ($chiffres['a_verifier']): ?><a href="index.php?vue=utilisateurs"><?= e(pluriel((int) $chiffres['a_verifier'], 'vendeur')) ?> à vérifier.</a><?php endif; ?></p>

<?php elseif ($vue === 'utilisateurs'):
    $q = trim((string) ($_GET['q'] ?? ''));
    $sql = 'SELECT u.*, (SELECT COUNT(*) FROM annonces a WHERE a.utilisateur_id = u.id) AS annonces FROM utilisateurs u';
    $params = [];
    if ($q !== '') {
        $sql .= ' WHERE u.nom LIKE ? OR u.email LIKE ? OR u.nom_entreprise LIKE ?';
        $motif = '%' . addcslashes($q, '%_\\') . '%';
        $params = [$motif, $motif, $motif];
    }
    $stmt = $pdo->prepare($sql . " ORDER BY u.type_compte = 'vendeur' AND u.vendeur_verifie = 0 DESC, u.date_inscription DESC");
    $stmt->execute($params);
    $utilisateurs = $stmt->fetchAll();
?>
  <form class="resultats__tete" method="get" action="index.php" role="search">
    <input type="hidden" name="vue" value="utilisateurs">
    <div class="champ">
      <label for="recherche-utilisateur">Rechercher</label>
      <input id="recherche-utilisateur" type="search" name="q" value="<?= e($q) ?>" placeholder="Nom, e-mail ou élevage">
      <button class="bouton bouton--petit" type="submit">Chercher</button>
    </div>
  </form>
  <div class="tableau-conteneur">
    <table>
      <caption class="visuellement-cache">Utilisateurs</caption>
      <thead><tr><th>Nom</th><th>Contact</th><th>Compte</th><th class="nombre">Annonces</th><th>Inscription</th><th>Vérification</th></tr></thead>
      <tbody>
      <?php foreach ($utilisateurs as $x): ?>
        <tr>
          <td><?= e($x['nom']) ?><?php if ($x['nom_entreprise']): ?><br><span class="texte-discret"><?= e($x['nom_entreprise']) ?></span><?php endif; ?></td>
          <td><?= e($x['email']) ?><br><span class="texte-discret"><?= e($x['telephone']) ?></span></td>
          <td><?= $x['type_compte'] === 'vendeur' ? 'Vendeur' : 'Acheteur' ?><?php if ($x['numero_ninea']): ?><br><span class="texte-discret">NINEA <?= e($x['numero_ninea']) ?></span><?php endif; ?></td>
          <td class="nombre"><?= (int) $x['annonces'] ?></td>
          <td><?= e(date_fr($x['date_inscription'])) ?></td>
          <td>
            <?php if ($x['type_compte'] === 'vendeur'): ?>
              <form method="post" action="index.php?vue=utilisateurs" class="actions-ligne">
                <?= csrf_champ() ?>
                <input type="hidden" name="action" value="verifier">
                <input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
                <?php if ($x['vendeur_verifie']): ?>
                  <span class="etiquette etiquette--verifie">Vérifié</span>
                  <button class="lien-bouton" type="submit">Retirer</button>
                <?php else: ?>
                  <button class="bouton bouton--petit" type="submit">Marquer vérifié</button>
                <?php endif; ?>
              </form>
            <?php else: ?>
              <span class="texte-discret">Sans objet</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if (!$utilisateurs): ?><p class="vide">Aucun compte ne correspond à « <?= e($q) ?> ».</p><?php endif; ?>

<?php elseif ($vue === 'annonces'):
    $annonces = $pdo->query('SELECT a.*, c.nom AS categorie, r.nom AS race, g.nom AS region, u.nom AS vendeur_nom, u.nom_entreprise,
        (SELECT COUNT(*) FROM vues_annonces v WHERE v.annonce_id = a.id) AS vues
        FROM annonces a JOIN categories c ON c.id = a.categorie_id LEFT JOIN races r ON r.id = a.race_id
        JOIN regions g ON g.id = a.region_id JOIN utilisateurs u ON u.id = a.utilisateur_id
        ORDER BY a.date_creation DESC')->fetchAll();
?>
  <div class="tableau-conteneur">
    <table>
      <caption class="visuellement-cache">Toutes les annonces</caption>
      <thead><tr><th>Annonce</th><th>Vendeur</th><th class="nombre">Prix</th><th>État</th><th class="nombre">Visites</th><th>Modération</th></tr></thead>
      <tbody>
      <?php foreach ($annonces as $a): ?>
        <tr>
          <td>
            <div class="mini-annonce">
              <div class="mini-annonce__visuel"><?= visuel($a) ?></div>
              <div><a href="../annonce.php?id=<?= (int) $a['id'] ?>"><?= e($a['titre']) ?></a><br><span class="texte-discret"><?= e($a['region']) ?>, <?= e(date_fr($a['date_creation'])) ?></span></div>
            </div>
          </td>
          <td><?= e($a['nom_entreprise'] ?: $a['vendeur_nom']) ?></td>
          <td class="nombre"><?= e(prix($a['prix'])) ?></td>
          <td><span class="etiquette etiquette--<?= e($a['statut']) ?>"><?= e(STATUTS_ANNONCE[$a['statut']]) ?></span></td>
          <td class="nombre"><?= (int) $a['vues'] ?></td>
          <td>
            <form method="post" action="index.php?vue=annonces" data-confirmer="Supprimer l'annonce « <?= e($a['titre']) ?> » ?">
              <?= csrf_champ() ?>
              <input type="hidden" name="action" value="supprimer_annonce">
              <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
              <button class="bouton bouton--danger bouton--petit" type="submit">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

<?php elseif ($vue === 'commandes'):
    $commandes = $pdo->query('SELECT co.*, a.titre, ach.nom AS acheteur, v.nom AS vendeur_nom, v.nom_entreprise
        FROM commandes co JOIN annonces a ON a.id = co.annonce_id
        JOIN utilisateurs ach ON ach.id = co.acheteur_id JOIN utilisateurs v ON v.id = a.utilisateur_id
        ORDER BY co.date_commande DESC')->fetchAll();
?>
  <div class="tableau-conteneur">
    <table>
      <caption class="visuellement-cache">Toutes les commandes</caption>
      <thead><tr><th>N<sup>o</sup></th><th>Date</th><th>Bête</th><th>Acheteur</th><th>Vendeur</th><th class="nombre">Montant</th><th>Paiement</th><th>État</th></tr></thead>
      <tbody>
      <?php foreach ($commandes as $c): ?>
        <tr>
          <td><?= (int) $c['id'] ?></td>
          <td><?= e(date_fr($c['date_commande'], true)) ?></td>
          <td><a href="../annonce.php?id=<?= (int) $c['annonce_id'] ?>"><?= e($c['titre']) ?></a></td>
          <td><?= e($c['acheteur']) ?></td>
          <td><?= e($c['nom_entreprise'] ?: $c['vendeur_nom']) ?></td>
          <td class="nombre"><?= e(prix($c['montant'])) ?></td>
          <td><?= e(MODES_PAIEMENT[$c['mode_paiement']]) ?></td>
          <td><span class="statut statut--<?= e($c['statut']) ?>"><?= e(STATUTS_COMMANDE[$c['statut']]) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if (!$commandes): ?><p class="vide">Aucune commande pour l'instant.</p><?php endif; ?>

<?php else:
    $messages = $pdo->query('SELECT * FROM contacts ORDER BY lu, date_envoi DESC')->fetchAll();
?>
  <?php if (!$messages): ?><p class="vide">Aucun message reçu.</p><?php endif; ?>
  <?php foreach ($messages as $m): ?>
    <article class="commande">
      <div class="commande__tete">
        <h2><?= e($m['sujet']) ?></h2>
        <?php if ($m['lu']): ?>
          <span class="statut statut--livree">Traité</span>
        <?php else: ?>
          <form method="post" action="index.php?vue=messages">
            <?= csrf_champ() ?>
            <input type="hidden" name="action" value="message_lu">
            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
            <button class="bouton bouton--petit" type="submit">Marquer comme traité</button>
          </form>
        <?php endif; ?>
      </div>
      <p class="commande__infos"><?= e($m['nom']) ?>, <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>, le <?= e(date_fr($m['date_envoi'], true)) ?></p>
      <p class="description"><?= e($m['message']) ?></p>
    </article>
  <?php endforeach; ?>
<?php endif; ?>
</div>
<?php pied();
