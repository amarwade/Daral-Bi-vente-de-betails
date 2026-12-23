<?php
require __DIR__ . '/../src/bootstrap.php';

$u = utilisateur();
if ($u && $u['type_compte'] === 'vendeur' && !est_post()) {
    rediriger('vendeur/index.php');
}

$valeurs = ['nom_entreprise' => '', 'adresse_entreprise' => '', 'numero_ninea' => ''];
$erreurs = [];

if ($u && est_post()) {
    foreach ($valeurs as $cle => $_) {
        $valeurs[$cle] = trim((string) ($_POST[$cle] ?? ''));
    }
    if (mb_strlen($valeurs['nom_entreprise']) < 2 || mb_strlen($valeurs['nom_entreprise']) > 120) {
        $erreurs['nom_entreprise'] = "Indiquez le nom de votre élevage ou de votre bergerie.";
    }
    if (mb_strlen($valeurs['adresse_entreprise']) < 3 || mb_strlen($valeurs['adresse_entreprise']) > 255) {
        $erreurs['adresse_entreprise'] = 'Indiquez où se trouvent vos bêtes.';
    }
    if ($valeurs['numero_ninea'] !== '' && !preg_match('/^[0-9A-Za-z ]{7,30}$/', $valeurs['numero_ninea'])) {
        $erreurs['numero_ninea'] = 'Le NINEA ne contient que des chiffres et des lettres.';
    }
    if (!isset($_POST['conditions'])) {
        $erreurs['conditions'] = 'Acceptez les conditions de vente pour continuer.';
    }
    if (!$erreurs) {
        db()->prepare("UPDATE utilisateurs SET type_compte = 'vendeur', nom_entreprise = ?, adresse_entreprise = ?, numero_ninea = ? WHERE id = ?")
            ->execute([$valeurs['nom_entreprise'], $valeurs['adresse_entreprise'], $valeurs['numero_ninea'] ?: null, $u['id']]);
        flash('succes', 'Votre espace vendeur est prêt. Publiez votre première annonce.');
        rediriger('vendeur/annonce.php');
    }
}

entete('Vendre sur Daral bi', ['actif' => 'vendre']);
?>
<div class="conteneur formulaire-page">
  <section class="argumentaire" aria-labelledby="titre-vendre">
    <h1 id="titre-vendre">Vendez vos bêtes sur Daral bi</h1>
    <p>Que vous ayez trois moutons ou une bergerie entière, publiez vos annonces et recevez les commandes d'acheteurs de tout le pays.</p>
    <ul>
      <li>Publication gratuite, avec photo, race, âge et poids.</li>
      <li>Nombre de visites de chaque annonce.</li>
      <li>Commandes regroupées dans votre espace, avec le numéro de l'acheteur.</li>
      <li>Badge « Vendeur vérifié » une fois votre élevage contrôlé par l'équipe.</li>
    </ul>
  </section>

  <section class="panneau panneau--accent" aria-labelledby="titre-profil">
    <?php if (!$u): ?>
      <h2 id="titre-profil">Commencez par un compte</h2>
      <p class="texte-discret">Le même compte sert à acheter et à vendre.</p>
      <a class="bouton bouton--large" href="inscription.php">Créer un compte</a>
      <p class="texte-discret">Déjà inscrit ? <a href="connexion.php?retour=<?= e(urlencode($_SERVER['REQUEST_URI'] ?? '/devenir-vendeur.php')) ?>">Se connecter</a></p>
    <?php else: ?>
      <h2 id="titre-profil">Votre profil vendeur</h2>
      <form method="post" action="devenir-vendeur.php" novalidate>
        <?= csrf_champ() ?>
        <?= champ('nom_entreprise', "Nom de l'élevage", $valeurs, $erreurs, ['required' => true, 'aide' => 'Affiché sur vos annonces, par exemple « Bergerie de Keur Massar ».']) ?>
        <?= champ('adresse_entreprise', 'Localisation des bêtes', $valeurs, $erreurs, ['required' => true]) ?>
        <?= champ('numero_ninea', 'NINEA (facultatif)', $valeurs, $erreurs, ['aide' => "Numéro d'identification de votre entreprise, si vous en avez un."]) ?>
        <label class="case">
          <input type="checkbox" name="conditions" value="1">
          <span>Je m'engage à décrire honnêtement mes bêtes et à respecter les <a href="conditions.php">conditions d'utilisation</a>.</span>
        </label>
        <?php if (isset($erreurs['conditions'])): ?><p class="champ__erreur"><?= e($erreurs['conditions']) ?></p><?php endif; ?>
        <button class="bouton bouton--large" type="submit">Activer mon espace vendeur</button>
      </form>
    <?php endif; ?>
  </section>
</div>
<?php pied();
