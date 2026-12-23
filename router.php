<?php
// Routeur pour le serveur intégré de PHP (développement uniquement), à lancer depuis la racine du projet :
//   php -S 127.0.0.1:8080 -t public router.php
// Seul public/ est servi. Ce routeur applique en plus la règle de public/uploads/.htaccess :
// dans uploads/, seules les photos d'annonces sont servies, et jamais exécutées.

$chemin = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

if (str_starts_with($chemin, '/uploads/') && !preg_match('#^/uploads/annonces/[a-f0-9]{32}\.(jpg|png|webp)$#', $chemin)) {
    http_response_code(404);
    echo 'Page introuvable.';
    return true;
}

return false;
