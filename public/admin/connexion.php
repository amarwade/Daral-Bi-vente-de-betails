<?php
require __DIR__ . '/../../src/bootstrap.php';

if (admin()) {
    rediriger('index.php');
}

$valeurs = ['identifiant' => ''];
$erreur = null;

if (est_post()) {
    $valeurs['identifiant'] = trim((string) ($_POST['identifiant'] ?? ''));
    $cle = cle_tentative('admin', $valeurs['identifiant']);
    if (trop_de_tentatives($cle)) {
        $erreur = 'Trop de tentatives. Patientez quinze minutes.';
    } else {
        $stmt = db()->prepare('SELECT id, mot_de_passe FROM administrateurs WHERE identifiant = ?');
        $stmt->execute([$valeurs['identifiant']]);
        $compte = $stmt->fetch();
        if ($compte && password_verify((string) ($_POST['mot_de_passe'] ?? ''), $compte['mot_de_passe'])) {
            effacer_tentatives($cle);
            ouvrir_session(['admin_id' => (int) $compte['id']]);
            rediriger('index.php');
        }
        noter_tentative($cle);
        $erreur = 'Identifiant ou mot de passe incorrect.';
    }
}

entete('Administration');
?>
<div class="conteneur formulaire-page formulaire-page--seul">
  <section class="panneau panneau--accent" aria-labelledby="titre-admin">
    <h1 id="titre-admin">Administration</h1>
    <p class="texte-discret">Accès réservé à l'équipe Daral bi.</p>
    <?php if ($erreur): ?><p class="message message--erreur" role="alert"><?= e($erreur) ?></p><?php endif; ?>
    <form method="post" action="connexion.php">
      <?= csrf_champ() ?>
      <?= champ('identifiant', 'Identifiant', $valeurs, [], ['required' => true, 'autocomplete' => 'username']) ?>
      <?= champ('mot_de_passe', 'Mot de passe', [], [], ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
      <button class="bouton bouton--large" type="submit">Se connecter</button>
    </form>
  </section>
</div>
<?php pied();
