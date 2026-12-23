<?php
// Suppression d'une annonce par son vendeur (POST uniquement).
require __DIR__ . '/../../src/bootstrap.php';
require __DIR__ . '/../../src/upload.php';

exiger_post();
$u = exiger_vendeur();
$id = filter_input(INPUT_POST, 'annonce', FILTER_VALIDATE_INT);

$stmt = db()->prepare('SELECT id, titre, image, statut FROM annonces WHERE id = ? AND utilisateur_id = ?');
$stmt->execute([$id, $u['id']]);
$a = $stmt->fetch();

$historique = db()->prepare("SELECT COUNT(*) FROM commandes WHERE annonce_id = ? AND statut <> 'annulee'");
$historique->execute([$id]);

if (!$a) {
    flash('erreur', 'Annonce introuvable dans votre espace.');
} elseif ($a['statut'] !== 'disponible' || $historique->fetchColumn() > 0) {
    // On garde la trace des bêtes réservées ou vendues : l'acheteur doit pouvoir suivre sa commande.
    flash('erreur', 'Cette annonce a une commande en cours ou terminée : elle ne peut pas être supprimée.');
} else {
    db()->prepare('DELETE FROM annonces WHERE id = ? AND utilisateur_id = ?')->execute([$a['id'], $u['id']]);
    supprimer_image($a['image']);
    flash('succes', '« ' . $a['titre'] . ' » a été supprimée.');
}
rediriger('index.php');
