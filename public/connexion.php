<?php
require __DIR__ . '/../src/bootstrap.php';

$retour = retour_sur($_GET['retour'] ?? $_POST['retour'] ?? null, lien('index.php'));
if (utilisateur()) {
    rediriger($retour);
}

$valeurs = ['email' => ''];
$erreur = null;

if (est_post()) {
    $valeurs['email'] = trim((string) ($_POST['email'] ?? ''));
    $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');
    $cle = cle_tentative('client', $valeurs['email']);

    if (trop_de_tentatives($cle)) {
        $erreur = 'Trop de tentatives. Patientez quinze minutes ou réinitialisez votre mot de passe.';
    } else {
        $stmt = db()->prepare('SELECT id, mot_de_passe FROM utilisateurs WHERE email = ?');
        $stmt->execute([$valeurs['email']]);
        $compte = $stmt->fetch();
        if ($compte && password_verify($motDePasse, $compte['mot_de_passe'])) {
            effacer_tentatives($cle);
            if (password_needs_rehash($compte['mot_de_passe'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?')
                    ->execute([password_hash($motDePasse, PASSWORD_DEFAULT), $compte['id']]);
            }
            $panier = $_SESSION['panier'] ?? [];
            ouvrir_session(['utilisateur_id' => (int) $compte['id'], 'panier' => $panier]);
            rediriger($retour);
        }
        noter_tentative($cle);
        $erreur = 'Adresse e-mail ou mot de passe incorrect.';
    }
}

entete('Se connecter', ['actif' => 'connexion']);
?>
<div class="conteneur formulaire-page formulaire-page--seul">
  <section class="panneau panneau--accent" aria-labelledby="titre-connexion">
    <h1 id="titre-connexion">Se connecter</h1>
    <?php if ($erreur): ?><p class="message message--erreur" role="alert"><?= e($erreur) ?></p><?php endif; ?>
    <form method="post" action="connexion.php">
      <?= csrf_champ() ?>
      <input type="hidden" name="retour" value="<?= e($retour) ?>">
      <?= champ('email', 'Adresse e-mail', $valeurs, [], ['type' => 'email', 'required' => true, 'autocomplete' => 'email']) ?>
      <?= champ('mot_de_passe', 'Mot de passe', [], [], ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
      <button class="bouton bouton--large" type="submit">Se connecter</button>
    </form>
    <p><a href="mot-de-passe-oublie.php">Mot de passe oublié ?</a></p>
    <p class="texte-discret">Pas encore de compte ? <a href="inscription.php">Créer un compte</a></p>
  </section>
</div>
<?php pied();
