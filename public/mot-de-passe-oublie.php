<?php
require __DIR__ . '/../src/bootstrap.php';

$valeurs = ['email' => ''];
$envoye = false;
$lienDemo = null;
$erreur = null;

if (est_post()) {
    $valeurs['email'] = trim((string) ($_POST['email'] ?? ''));
    $cle = cle_tentative('oubli', $valeurs['email']);
    if (trop_de_tentatives($cle)) {
        $erreur = 'Trop de demandes. Patientez quinze minutes avant de réessayer.';
    } else {
        noter_tentative($cle);
        $stmt = db()->prepare('SELECT id FROM utilisateurs WHERE email = ?');
        $stmt->execute([$valeurs['email']]);
        $id = $stmt->fetchColumn();
        if ($id) {
            // Seule l'empreinte du jeton est stockée : une fuite de la base ne permet pas de s'en servir.
            $jeton = bin2hex(random_bytes(32));
            db()->prepare('UPDATE utilisateurs SET reset_empreinte = ?, reset_expiration = NOW() + INTERVAL 1 HOUR WHERE id = ?')
                ->execute([hash('sha256', $jeton), $id]);
            if (mode_demo()) {
                $lienDemo = 'reinitialiser.php?jeton=' . $jeton;
            }
            // Hors démonstration, c'est ici qu'il faudrait envoyer le lien par e-mail.
        }
        $envoye = true;
    }
}

entete('Mot de passe oublié');
?>
<div class="conteneur formulaire-page formulaire-page--seul">
  <section class="panneau panneau--accent" aria-labelledby="titre-oubli">
    <h1 id="titre-oubli">Mot de passe oublié</h1>
    <?php if ($envoye): ?>
      <p class="message message--succes" role="status">Si un compte existe avec cette adresse, un lien de réinitialisation valable une heure vient d'être créé.</p>
      <?php if ($lienDemo): ?>
        <div class="avertissement-demo" role="note">
          <strong>Démonstration</strong>
          <span>Le site n'envoie pas d'e-mail. Voici le lien qui aurait été envoyé : <a href="<?= e($lienDemo) ?>">choisir un nouveau mot de passe</a>.</span>
        </div>
      <?php endif; ?>
      <p><a href="connexion.php">Retour à la connexion</a></p>
    <?php else: ?>
      <p class="texte-discret">Indiquez l'adresse de votre compte : nous vous donnons un lien pour choisir un nouveau mot de passe.</p>
      <?php if ($erreur): ?><p class="message message--erreur" role="alert"><?= e($erreur) ?></p><?php endif; ?>
      <form method="post" action="mot-de-passe-oublie.php">
        <?= csrf_champ() ?>
        <?= champ('email', 'Adresse e-mail', $valeurs, [], ['type' => 'email', 'required' => true, 'autocomplete' => 'email']) ?>
        <button class="bouton bouton--large" type="submit">Obtenir un lien</button>
      </form>
    <?php endif; ?>
  </section>
</div>
<?php pied();
