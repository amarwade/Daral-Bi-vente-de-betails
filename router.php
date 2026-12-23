<?php
// Routeur pour le serveur intégré de PHP (développement uniquement) :
//   php -S 127.0.0.1:8080 router.php
// Il applique les mêmes interdictions que les fichiers .htaccess sous Apache.

$chemin = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

$interdit = preg_match('#^/(inc|database|\.git)(/|$)#', $chemin)
    || preg_match('#^/(config\.local|config\.example|install|router)\.php$#', $chemin)
    // Dans uploads/, seules les images sont servies, et jamais exécutées.
    || (str_starts_with($chemin, '/uploads/') && !preg_match('#^/uploads/annonces/[a-f0-9]{32}\.(jpg|png|webp)$#', $chemin));

if ($interdit) {
    http_response_code(404);
    echo 'Page introuvable.';
    return true;
}

return false;
