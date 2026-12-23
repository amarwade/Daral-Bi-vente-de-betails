<?php
// Validation du panier. Le paiement est simulé : aucune somme n'est débitée.
require __DIR__ . '/../src/bootstrap.php';

$u = exiger_connexion();
$ids = array_map('intval', array_keys($_SESSION['panier'] ?? []));
if (!$ids) {
    flash('info', 'Votre panier est vide.');
    rediriger('panier.php');
}

$marques = implode(',', array_fill(0, count($ids), '?'));
$stmt = db()->prepare(SELECT_ANNONCE . " WHERE a.id IN ($marques) AND a.statut = 'disponible'");
$stmt->execute($ids);
$articles = $stmt->fetchAll();
$total = array_sum(array_column($articles, 'prix'));

$valeurs = ['telephone' => $u['telephone'], 'adresse' => '', 'mode_paiement' => 'wave'];
$erreurs = [];

if (est_post()) {
    $valeurs = [
        'telephone'     => trim((string) ($_POST['telephone'] ?? '')),
        'adresse'       => trim((string) ($_POST['adresse'] ?? '')),
        'mode_paiement' => (string) ($_POST['mode_paiement'] ?? ''),
    ];
    if (!preg_match('/^\+?[0-9 ]{9,17}$/', $valeurs['telephone'])) {
        $erreurs['telephone'] = 'Indiquez un numéro de téléphone valide, par exemple 77 123 45 67.';
    }
    if (mb_strlen($valeurs['adresse']) < 5 || mb_strlen($valeurs['adresse']) > 255) {
        $erreurs['adresse'] = 'Indiquez le quartier et la ville de livraison.';
    }
    if (!isset(MODES_PAIEMENT[$valeurs['mode_paiement']])) {
        $erreurs['mode_paiement'] = 'Choisissez un mode de paiement.';
    }

    if (!$erreurs) {
        $pdo = db();
        $passees = 0;
        $pdo->beginTransaction();
        try {
            $verrou = $pdo->prepare('SELECT id, prix, utilisateur_id, statut FROM annonces WHERE id = ? FOR UPDATE');
            $insertion = $pdo->prepare('INSERT INTO commandes (annonce_id, acheteur_id, montant, mode_paiement, adresse, telephone)
                                        VALUES (?, ?, ?, ?, ?, ?)');
            $reservation = $pdo->prepare("UPDATE annonces SET statut = 'reservee' WHERE id = ?");
            foreach ($ids as $id) {
                $verrou->execute([$id]);
                $a = $verrou->fetch();
                // Bête déjà réservée par quelqu'un d'autre, ou annonce de l'acheteur lui-même : on l'écarte.
                if (!$a || $a['statut'] !== 'disponible' || (int) $a['utilisateur_id'] === (int) $u['id']) {
                    continue;
                }
                $insertion->execute([$id, $u['id'], $a['prix'], $valeurs['mode_paiement'], $valeurs['adresse'], $valeurs['telephone']]);
                $reservation->execute([$id]);
                $passees++;
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            error_log('[daral-bi] Commande impossible : ' . $ex->getMessage());
            flash('erreur', "La commande n'a pas pu être enregistrée. Réessayez dans un instant.");
            rediriger('panier.php');
        }

        $_SESSION['panier'] = [];
        if ($passees === 0) {
            flash('erreur', "Les bêtes de votre panier ne sont plus disponibles. Aucune commande n'a été passée.");
            rediriger('annonces.php');
        }
        $message = $passees > 1 ? "Vos $passees commandes sont enregistrées." : 'Votre commande est enregistrée.';
        $message .= $valeurs['mode_paiement'] === 'livraison'
            ? ' Vous paierez le vendeur à la livraison.'
            : ' Paiement ' . MODES_PAIEMENT[$valeurs['mode_paiement']] . ' simulé : aucune somme n\'a été débitée.';
        flash('succes', $message . ' Le vendeur va vous contacter pour confirmer.');
        rediriger('mes-commandes.php');
    }
}

if (!$articles) {
    $_SESSION['panier'] = [];
    flash('erreur', "Les bêtes de votre panier ne sont plus disponibles.");
    rediriger('panier.php');
}

$descriptions = [
    'wave'         => 'Simulation : vous recevriez une demande de paiement sur votre téléphone.',
    'orange_money' => 'Simulation : vous recevriez une demande de paiement sur votre téléphone.',
    'livraison'    => 'Vous payez le vendeur en espèces à la réception de la bête.',
];

entete('Passer la commande', ['actif' => 'panier']);
?>
<div class="conteneur formulaire-page">
  <section aria-labelledby="titre-commande">
    <h1 id="titre-commande">Passer la commande</h1>
    <div class="avertissement-demo" role="note">
      <strong>Démonstration</strong>
      <span>Aucun paiement réel n'est effectué sur ce site. Wave et Orange Money sont simulés.</span>
    </div>
    <form method="post" action="commande.php" novalidate>
      <?= csrf_champ() ?>
      <?= champ('telephone', 'Téléphone pour la livraison', $valeurs, $erreurs, ['type' => 'tel', 'required' => true, 'autocomplete' => 'tel']) ?>
      <?= champ('adresse', 'Adresse de livraison', $valeurs, $erreurs, ['required' => true, 'autocomplete' => 'street-address', 'aide' => 'Quartier et ville, par exemple : Parcelles Assainies, Dakar.']) ?>

      <fieldset class="paiements">
        <legend>Mode de paiement</legend>
        <?php foreach (MODES_PAIEMENT as $cle => $nom): ?>
          <label class="paiement">
            <input type="radio" name="mode_paiement" value="<?= e($cle) ?>"<?= $valeurs['mode_paiement'] === $cle ? ' checked' : '' ?>>
            <span>
              <span class="paiement__nom"><?= e($nom) ?></span>
              <span class="paiement__detail"><?= e($descriptions[$cle]) ?></span>
            </span>
          </label>
        <?php endforeach; ?>
        <?php if (isset($erreurs['mode_paiement'])): ?><p class="champ__erreur"><?= e($erreurs['mode_paiement']) ?></p><?php endif; ?>
      </fieldset>

      <button class="bouton bouton--jaune" type="submit">Confirmer la commande (<?= e(prix($total)) ?>)</button>
    </form>
  </section>

  <aside class="panneau" aria-labelledby="titre-recap">
    <h2 id="titre-recap">Votre panier</h2>
    <?php foreach ($articles as $a): ?>
      <div class="mini-annonce">
        <div class="mini-annonce__visuel"><?= visuel($a) ?></div>
        <div>
          <strong><?= e($a['titre']) ?></strong><br>
          <span class="texte-discret"><?= e(prix($a['prix'])) ?></span>
        </div>
      </div>
    <?php endforeach; ?>
    <div class="total"><span>Total</span><strong><?= e(prix($total)) ?></strong></div>
    <a href="panier.php">Modifier le panier</a>
  </aside>
</div>
<?php pied();
