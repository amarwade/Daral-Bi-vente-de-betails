<?php
// Réception des photos d'annonces.
//
// Le type est lu dans le contenu du fichier (jamais dans ce qu'annonce le navigateur),
// le nom est tiré au hasard et l'extension imposée d'après le type détecté.
// Le dossier uploads/ n'exécute aucun script (voir public/uploads/.htaccess et router.php).

declare(strict_types=1);

const IMAGE_TAILLE_MAX = 5 * 1024 * 1024;
const IMAGE_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];
const DOSSIER_IMAGES = RACINE_WEB . '/uploads/annonces';

/**
 * Enregistre la photo envoyée dans le champ $nom.
 * Renvoie [nom du fichier enregistré, null], [null, message d'erreur], ou [null, null] si aucun fichier.
 */
function recevoir_image(string $nom): array
{
    $f = $_FILES[$nom] ?? null;
    if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if (!is_int($f['error']) || $f['error'] !== UPLOAD_ERR_OK) {
        return [null, in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            ? 'La photo dépasse 5 Mo.'
            : "La photo n'a pas pu être reçue. Réessayez."];
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        return [null, "La photo n'a pas pu être reçue. Réessayez."];
    }
    if ($f['size'] > IMAGE_TAILLE_MAX) {
        return [null, 'La photo dépasse 5 Mo.'];
    }

    // Lecture impossible (fichier bloqué par un antivirus, par exemple) : on refuse.
    $debut = @file_get_contents($f['tmp_name'], false, null, 0, 8192);
    if ($debut === false || $debut === '') {
        return [null, 'Envoyez une photo au format JPEG, PNG ou WebP.'];
    }
    $type = (new finfo(FILEINFO_MIME_TYPE))->buffer($debut);
    $dimensions = @getimagesize($f['tmp_name']);
    if (!isset(IMAGE_TYPES[$type]) || $dimensions === false || $dimensions['mime'] !== $type) {
        return [null, 'Envoyez une photo au format JPEG, PNG ou WebP.'];
    }
    if ($dimensions[0] < 200 || $dimensions[1] < 150) {
        return [null, 'La photo est trop petite : 200 × 150 pixels au minimum.'];
    }

    if (!is_dir(DOSSIER_IMAGES) && !mkdir(DOSSIER_IMAGES, 0755, true)) {
        error_log('[daral-bi] Dossier des photos impossible à créer');
        return [null, "La photo n'a pas pu être enregistrée."];
    }
    $fichier = bin2hex(random_bytes(16)) . '.' . IMAGE_TYPES[$type];
    if (!move_uploaded_file($f['tmp_name'], DOSSIER_IMAGES . '/' . $fichier)) {
        error_log('[daral-bi] Échec de move_uploaded_file');
        return [null, "La photo n'a pas pu être enregistrée."];
    }
    return [$fichier, null];
}

function supprimer_image(?string $fichier): void
{
    if ($fichier && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $fichier)) {
        @unlink(DOSSIER_IMAGES . '/' . $fichier);
    }
}
