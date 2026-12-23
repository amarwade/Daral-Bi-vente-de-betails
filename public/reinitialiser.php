<?php
require __DIR__ . '/../src/bootstrap.php';

$jeton = (string) ($_GET['jeton'] ?? $_POST['jeton'] ?? '');
$compte = null;
if (preg_match('/^[a-f0-9]{64}$/', $jeton)) {
    $stmt = db()->prepare('SELECT id FROM utilisateurs WHERE reset_empreinte = ? AND reset_expiration > NOW()');
    $stmt->execute([hash('sha256', $jeton)]);
    $compte = $stmt->fetch() ?: null;
}

$erreurs = [];
if ($compte && est_post()) {
    $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');
    if (mb_strlen($motDePasse) < 8) {
        $erreurs['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($motDePasse !== (string) ($_POST['confirmation'] ?? '')) {
        $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
    }
    if (!$erreurs) {
        db()->prepare('UPDATE utilisateurs SET mot_de_passe = ?, reset_empreinte = NULL, reset_expiration = NULL WHERE id = ?')
            ->execute([password_hash($motDePasse, PASSWORD_DEFAULT), $compte['id']]);
        flash('succes', 'Mot de passe modifié. Vous pouvez vous connecter.');
        rediriger('connexion.php');
    }
}

entete('Nouveau mot de passe');
?>
<div class="conteneur formulaire-page formulaire-page--seul">
  <section class="panneau panneau--accent" aria-labelledby="titre-reinit">
    <h1 id="titre-reinit">Nouveau mot de passe</h1>
    <?php if (!$compte): ?>
      <p class="message message--erreur">Ce lien n'est plus valable : il a expiré ou a déjà servi.</p>
      <a class="bouton" href="mot-de-passe-oublie.php">Demander un nouveau lien</a>
    <?php else: ?>
      <form method="post" action="reinitialiser.php" novalidate>
        <?= csrf_champ() ?>
        <input type="hidden" name="jeton" value="<?= e($jeton) ?>">
        <?= champ('mot_de_passe', 'Nouveau mot de passe', [], $erreurs, ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'aide' => '8 caractères au minimum.']) ?>
        <?= champ('confirmation', 'Confirmez le mot de passe', [], $erreurs, ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
        <button class="bouton bouton--large" type="submit">Enregistrer</button>
      </form>
    <?php endif; ?>
  </section>
</div>
<?php pied();
