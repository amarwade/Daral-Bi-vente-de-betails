<?php
require __DIR__ . '/../src/bootstrap.php';

$questions = [
    'Acheter' => [
        'Comment réserver une bête ?' => "Ouvrez l'annonce, choisissez « Ajouter au panier », puis « Passer la commande ». Indiquez votre adresse et votre mode de paiement : la bête est aussitôt réservée pour vous et retirée de la vente.",
        'Puis-je voir la bête avant de payer ?' => "Oui. Une fois connecté, le numéro du vendeur s'affiche sur l'annonce : appelez-le pour convenir d'une visite. Choisissez le paiement à la livraison si vous voulez payer en recevant la bête.",
        'Comment annuler une commande ?' => "Depuis « Mes commandes », tant que le vendeur ne l'a pas confirmée. Ensuite, appelez directement le vendeur.",
        'Que signifie « Vendeur vérifié » ?' => "L'équipe Daral bi a contrôlé l'identité de l'éleveur et l'existence de son élevage.",
    ],
    'Payer' => [
        'Quels moyens de paiement sont proposés ?' => "Wave, Orange Money, ou le paiement en espèces à la livraison. Sur ce site de démonstration, Wave et Orange Money sont simulés : aucune somme n'est débitée.",
        'Qui paie la livraison ?' => "Les frais de transport se règlent directement avec le vendeur, selon la distance.",
    ],
    'Vendre' => [
        'Combien coûte une annonce ?' => "La publication est gratuite.",
        'Comment devenir vendeur ?' => "Créez un compte, puis remplissez le profil vendeur : nom de l'élevage, localisation, et NINEA si vous en avez un. Vous pouvez publier aussitôt.",
        'Que se passe-t-il quand je reçois une commande ?' => "Elle apparaît dans votre espace vendeur avec le nom et le téléphone de l'acheteur. Confirmez-la, passez-la « En livraison », puis « Livrée » : l'acheteur suit chaque étape.",
    ],
];

entete('Questions fréquentes');
?>
<div class="conteneur texte faq">
  <h1>Questions fréquentes</h1>
  <?php foreach ($questions as $theme => $liste): ?>
    <h2><?= e($theme) ?></h2>
    <?php foreach ($liste as $question => $reponse): ?>
      <details>
        <summary><?= e($question) ?></summary>
        <p><?= e($reponse) ?></p>
      </details>
    <?php endforeach; ?>
  <?php endforeach; ?>
  <p>Vous ne trouvez pas votre réponse ? <a href="contact.php">Écrivez-nous</a>.</p>
</div>
<?php pied();
