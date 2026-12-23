<?php
// Ajoute ou retire une annonce des favoris (formulaire POST uniquement).
require __DIR__ . '/../src/bootstrap.php';

exiger_post();
$u = exiger_connexion();
$id = filter_input(INPUT_POST, 'annonce', FILTER_VALIDATE_INT);
$retour = retour_sur($_POST['retour'] ?? null, lien('favoris.php'));

if ($id && annonce($id)) {
    $suppression = db()->prepare('DELETE FROM favoris WHERE utilisateur_id = ? AND annonce_id = ?');
    $suppression->execute([$u['id'], $id]);
    if ($suppression->rowCount() === 0 && ($_POST['action'] ?? '') !== 'retirer') {
        db()->prepare('INSERT INTO favoris (utilisateur_id, annonce_id) VALUES (?, ?)')->execute([$u['id'], $id]);
        flash('succes', 'Annonce ajoutée à vos favoris.');
    } else {
        flash('info', 'Annonce retirée de vos favoris.');
    }
}
rediriger($retour);
