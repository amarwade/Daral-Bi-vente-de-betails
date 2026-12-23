<?php
// En-tête et pied de page communs.

declare(strict_types=1);

function nombre_panier(): int
{
    return count($_SESSION['panier'] ?? []);
}

function entete(string $titre, array $options = []): void
{
    $u = utilisateur();
    $actif = $options['actif'] ?? '';
    $classeCorps = $options['corps'] ?? '';
    $panier = nombre_panier();
    $classeLien = fn (string $nom) => $actif === $nom ? ' aria-current="page"' : '';
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre) ?> | Daral bi</title>
<meta name="description" content="Daral bi : achetez et vendez moutons, chèvres et bovins au Sénégal.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400..800&amp;display=swap">
<link rel="stylesheet" href="<?= e(lien('assets/css/app.css')) ?>">
<link rel="icon" href="<?= e(lien('assets/img/favicon.svg')) ?>" type="image/svg+xml">
<script src="<?= e(lien('assets/js/app.js')) ?>" defer></script>
</head>
<body class="<?= e($classeCorps) ?>">
<a class="evitement" href="#contenu">Aller au contenu</a>
<header class="entete">
  <div class="entete__barre conteneur">
    <a class="marque" href="<?= e(lien('index.php')) ?>">Daral bi</a>
    <button class="entete__menu" type="button" aria-expanded="false" aria-controls="navigation">Menu</button>
    <nav class="navigation" id="navigation" aria-label="Navigation principale">
      <a href="<?= e(lien('annonces.php')) ?>"<?= $classeLien('annonces') ?>>Annonces</a>
      <?php if ($u && $u['type_compte'] === 'vendeur'): ?>
        <a href="<?= e(lien('vendeur/index.php')) ?>"<?= $classeLien('vendeur') ?>>Espace vendeur</a>
      <?php else: ?>
        <a href="<?= e(lien('devenir-vendeur.php')) ?>"<?= $classeLien('vendre') ?>>Vendre</a>
      <?php endif; ?>
      <?php if ($u): ?>
        <a href="<?= e(lien('favoris.php')) ?>"<?= $classeLien('favoris') ?>>Favoris</a>
        <a href="<?= e(lien('mes-commandes.php')) ?>"<?= $classeLien('commandes') ?>>Mes commandes</a>
      <?php endif; ?>
      <a class="navigation__panier" href="<?= e(lien('panier.php')) ?>"<?= $classeLien('panier') ?>>Panier<?php if ($panier): ?> <span class="pastille"><?= $panier ?></span><?php endif; ?></a>
      <?php if ($u): ?>
        <form class="navigation__sortie" method="post" action="<?= e(lien('deconnexion.php')) ?>">
          <?= csrf_champ() ?>
          <button type="submit" class="lien-bouton">Déconnexion <span class="navigation__nom">(<?= e(prenom($u['nom'])) ?>)</span></button>
        </form>
      <?php else: ?>
        <a class="navigation__compte" href="<?= e(lien('connexion.php')) ?>"<?= $classeLien('connexion') ?>>Se connecter</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main id="contenu">
<?php foreach (flashs() as $f): ?>
  <div class="conteneur"><p class="message message--<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></p></div>
<?php endforeach;
}

function pied(): void
{
    ?>
</main>
<footer class="pied">
  <div class="conteneur pied__grille">
    <div>
      <p class="marque marque--pied">Daral bi</p>
      <p class="pied__texte">Le daral, c'est le marché au bétail. Ici, éleveurs et acheteurs du Sénégal se retrouvent en ligne.</p>
    </div>
    <nav aria-label="Liens utiles" class="pied__liens">
      <a href="<?= e(lien('annonces.php')) ?>">Toutes les annonces</a>
      <a href="<?= e(lien('devenir-vendeur.php')) ?>">Vendre sur Daral bi</a>
      <a href="<?= e(lien('faq.php')) ?>">Questions fréquentes</a>
      <a href="<?= e(lien('a-propos.php')) ?>">À propos</a>
      <a href="<?= e(lien('contact.php')) ?>">Contact</a>
      <a href="<?= e(lien('conditions.php')) ?>">Conditions d'utilisation</a>
    </nav>
  </div>
  <p class="conteneur pied__note">Site de démonstration : les annonces, les comptes et les paiements sont fictifs.</p>
</footer>
</body>
</html>
<?php
}
