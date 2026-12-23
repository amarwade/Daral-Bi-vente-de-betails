<?php
require __DIR__ . '/../src/bootstrap.php';

$u = utilisateur();
$valeurs = ['nom' => $u['nom'] ?? '', 'email' => $u['email'] ?? '', 'sujet' => '', 'message' => ''];
$erreurs = [];
$envoye = false;

if (est_post()) {
    foreach ($valeurs as $cle => $_) {
        $valeurs[$cle] = trim((string) ($_POST[$cle] ?? ''));
    }
    if (mb_strlen($valeurs['nom']) < 2 || mb_strlen($valeurs['nom']) > 100) {
        $erreurs['nom'] = 'Indiquez votre nom.';
    }
    if (!filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = 'Indiquez une adresse e-mail valide pour recevoir la réponse.';
    }
    if (mb_strlen($valeurs['sujet']) < 3 || mb_strlen($valeurs['sujet']) > 150) {
        $erreurs['sujet'] = 'Indiquez le sujet en quelques mots.';
    }
    if (mb_strlen($valeurs['message']) < 10 || mb_strlen($valeurs['message']) > 4000) {
        $erreurs['message'] = 'Le message doit faire entre 10 et 4000 caractères.';
    }
    $cle = cle_tentative('contact', '');
    if (!$erreurs && trop_de_tentatives($cle)) {
        $erreurs['message'] = 'Vous avez déjà envoyé plusieurs messages. Réessayez dans quinze minutes.';
    }
    if (!$erreurs) {
        noter_tentative($cle);
        db()->prepare('INSERT INTO contacts (nom, email, sujet, message) VALUES (?, ?, ?, ?)')
            ->execute([$valeurs['nom'], $valeurs['email'], $valeurs['sujet'], $valeurs['message']]);
        $envoye = true;
    }
}

entete('Contact');
?>
<div class="conteneur formulaire-page">
  <section class="argumentaire" aria-labelledby="titre-contact">
    <h1 id="titre-contact">Nous écrire</h1>
    <p>Une question sur une commande, un vendeur ou le fonctionnement du site ? L'équipe vous répond par e-mail.</p>
    <p class="texte-discret">Pour une question sur une bête précise, le plus rapide est d'appeler le vendeur : son numéro figure sur l'annonce une fois connecté.</p>
    <p><a href="faq.php">Consulter les questions fréquentes</a></p>
  </section>
  <section class="panneau panneau--accent" aria-label="Formulaire de contact">
    <?php if ($envoye): ?>
      <h2>Message envoyé</h2>
      <p>Merci <?= e(prenom($valeurs['nom'])) ?>. Nous répondrons à <?= e($valeurs['email']) ?>.</p>
      <a class="bouton bouton--clair" href="annonces.php">Retour aux annonces</a>
    <?php else: ?>
      <form method="post" action="contact.php" novalidate>
        <?= csrf_champ() ?>
        <?= champ('nom', 'Nom', $valeurs, $erreurs, ['required' => true, 'autocomplete' => 'name']) ?>
        <?= champ('email', 'Adresse e-mail', $valeurs, $erreurs, ['type' => 'email', 'required' => true, 'autocomplete' => 'email']) ?>
        <?= champ('sujet', 'Sujet', $valeurs, $erreurs, ['required' => true, 'maxlength' => 150]) ?>
        <?= champ('message', 'Message', $valeurs, $erreurs, ['type' => 'textarea', 'required' => true, 'maxlength' => 4000]) ?>
        <button class="bouton" type="submit">Envoyer le message</button>
      </form>
    <?php endif; ?>
  </section>
</div>
<?php pied();
