<?php
// Utilisateur connecté, administrateur et contrôles d'accès.

declare(strict_types=1);

function utilisateur(): ?array
{
    static $cache = false;
    if ($cache === false) {
        $cache = null;
        if (!empty($_SESSION['utilisateur_id'])) {
            $stmt = db()->prepare('SELECT id, nom, email, telephone, type_compte, nom_entreprise, vendeur_verifie
                                   FROM utilisateurs WHERE id = ?');
            $stmt->execute([$_SESSION['utilisateur_id']]);
            $cache = $stmt->fetch() ?: null;
            if ($cache === null) {
                unset($_SESSION['utilisateur_id']);
            }
        }
    }
    return $cache;
}

function exiger_connexion(): array
{
    $u = utilisateur();
    if ($u === null) {
        flash('info', 'Connectez-vous pour continuer.');
        rediriger(lien('connexion.php') . '?retour=' . urlencode($_SERVER['REQUEST_URI'] ?? 'index.php'));
    }
    return $u;
}

function exiger_vendeur(): array
{
    $u = exiger_connexion();
    if ($u['type_compte'] !== 'vendeur') {
        flash('info', 'Cette page est réservée aux vendeurs. Complétez votre profil vendeur pour publier des annonces.');
        rediriger(lien('devenir-vendeur.php'));
    }
    return $u;
}

function admin(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, identifiant FROM administrateurs WHERE id = ?');
    $stmt->execute([$_SESSION['admin_id']]);
    return $stmt->fetch() ?: null;
}

function exiger_admin(): array
{
    $a = admin();
    if ($a === null) {
        rediriger(lien('admin/connexion.php'));
    }
    return $a;
}
