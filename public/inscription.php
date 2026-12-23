<?php
require __DIR__ . '/../src/bootstrap.php';

if (utilisateur()) {
    rediriger('index.php');
}

$valeurs = ['nom' => '', 'email' => '', 'telephone' => '', 'vendre' => ''];
$erreurs = [];

if (est_post()) {
    foreach (['nom', 'email', 'telephone'] as $cle) {
        $valeurs[$cle] = trim((string) ($_POST[$cle] ?? ''));
    }
    $valeurs['vendre'] = isset($_POST['vendre']) ? '1' : '';
    $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');

    if (mb_strlen($valeurs['nom']) < 2 || mb_strlen($valeurs['nom']) > 100) {
        $erreurs['nom'] = 'Indiquez votre prénom et votre nom.';
    }
    if (!filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($valeurs['email']) > 190) {
        $erreurs['email'] = 'Indiquez une adresse e-mail valide.';
    }
    if (!preg_match('/^\+?[0-9 ]{9,17}$/', $valeurs['telephone'])) {
        $erreurs['telephone'] = 'Indiquez un numéro valide, par exemple 77 123 45 67.';
    }
    if (mb_strlen($motDePasse) < 8) {
        $erreurs['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($motDePasse !== (string) ($_POST['confirmation'] ?? '')) {
        $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
    }
    if (!isset($_POST['conditions'])) {
        $erreurs['conditions'] = "Acceptez les conditions d'utilisation pour créer un compte.";
    }

    if (!$erreurs) {
        $existe = db()->prepare('SELECT 1 FROM utilisateurs WHERE email = ?');
        $existe->execute([$valeurs['email']]);
        if ($existe->fetchColumn()) {
            $erreurs['email'] = 'Un compte existe déjà avec cette adresse. Connectez-vous ou réinitialisez votre mot de passe.';
        }
    }

    if (!$erreurs) {
        db()->prepare('INSERT INTO utilisateurs (nom, email, telephone, mot_de_passe) VALUES (?, ?, ?, ?)')
            ->execute([$valeurs['nom'], $valeurs['email'], $valeurs['telephone'], password_hash($motDePasse, PASSWORD_DEFAULT)]);
        ouvrir_session(['utilisateur_id' => (int) db()->lastInsertId(), 'panier' => $_SESSION['panier'] ?? []]);
        flash('succes', 'Bienvenue sur Daral bi, ' . prenom($valeurs['nom']) . ' ! Votre compte est créé.');
        rediriger($valeurs['vendre'] ? 'devenir-vendeur.php' : 'annonces.php');
    }
}

entete('Créer un compte');
?>
<div class="conteneur formulaire-page formulaire-page--seul">
  <section class="panneau panneau--accent" aria-labelledby="titre-inscription">
    <h1 id="titre-inscription">Créer un compte</h1>
    <p class="texte-discret">Un seul compte pour acheter, et pour vendre si vous le souhaitez.</p>
    <form method="post" action="inscription.php" novalidate>
      <?= csrf_champ() ?>
      <?= champ('nom', 'Prénom et nom', $valeurs, $erreurs, ['required' => true, 'autocomplete' => 'name']) ?>
      <?= champ('email', 'Adresse e-mail', $valeurs, $erreurs, ['type' => 'email', 'required' => true, 'autocomplete' => 'email']) ?>
      <?= champ('telephone', 'Téléphone', $valeurs, $erreurs, ['type' => 'tel', 'required' => true, 'autocomplete' => 'tel', 'aide' => 'Les vendeurs vous appellent sur ce numéro.']) ?>
      <?= champ('mot_de_passe', 'Mot de passe', [], $erreurs, ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'aide' => '8 caractères au minimum.']) ?>
      <?= champ('confirmation', 'Confirmez le mot de passe', [], $erreurs, ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
      <label class="case">
        <input type="checkbox" name="vendre" value="1"<?= $valeurs['vendre'] ? ' checked' : '' ?>>
        <span>Je veux aussi vendre des bêtes</span>
      </label>
      <label class="case">
        <input type="checkbox" name="conditions" value="1"<?= isset($erreurs['conditions']) ? ' aria-invalid="true"' : '' ?>>
        <span>J'accepte les <a href="conditions.php">conditions d'utilisation</a></span>
      </label>
      <?php if (isset($erreurs['conditions'])): ?><p class="champ__erreur"><?= e($erreurs['conditions']) ?></p><?php endif; ?>
      <button class="bouton bouton--large" type="submit">Créer mon compte</button>
    </form>
    <p class="texte-discret">Déjà inscrit ? <a href="connexion.php">Se connecter</a></p>
  </section>
</div>
<?php pied();
