<?php
// Point d'entrée commun, inclus en tête de chaque page de public/ :
// charge la configuration, pose les en-têtes de sécurité et ouvre la session.

declare(strict_types=1);

const RACINE = __DIR__ . '/..';           // racine du projet (hors web)
const RACINE_WEB = RACINE . '/public';    // seul dossier servi par le web

// ----- Configuration -----
$fichierConfig = RACINE . '/config.local.php';
if (!is_file($fichierConfig)) {
    http_response_code(500);
    exit('Configuration absente : copiez config.example.php en config.local.php.');
}
$CONFIG = require $fichierConfig;

// Les erreurs sont journalisées, jamais affichées aux visiteurs.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// ----- En-têtes de sécurité -----
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; "
    . "style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; "
    . "script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");

function mode_demo(): bool
{
    global $CONFIG;
    return !empty($CONFIG['demo']);
}

require __DIR__ . '/base.php';
require __DIR__ . '/format.php';
require __DIR__ . '/securite.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/annonces.php';
require __DIR__ . '/vues/silhouettes.php';
require __DIR__ . '/vues/formulaires.php';
require __DIR__ . '/vues/layout.php';

ouvrir_session_php();
