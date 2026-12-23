<?php
// Affichage : échappement, prix, dates, liens, messages et redirections.

declare(strict_types=1);

/** Échappe un texte pour l'insérer dans du HTML. */
function e(mixed $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function prix(float|int|string $montant): string
{
    return number_format((float) $montant, 0, ',', "\u{202F}") . "\u{202F}FCFA";
}

function date_fr(string $date, bool $heure = false): string
{
    $mois = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $t = strtotime($date);
    $texte = date('j', $t) . ' ' . $mois[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
    return $heure ? $texte . ' à ' . date('H\hi', $t) : $texte;
}

function age_fr(int $mois): string
{
    if ($mois < 24) {
        return $mois . ' mois';
    }
    $ans = intdiv($mois, 12);
    return $ans . ' ans' . ($mois % 12 ? ' et ' . ($mois % 12) . ' mois' : '');
}

/** Pluriel simple : pluriel(3, 'annonce') → « 3 annonces ». */
function pluriel(int $n, string $mot, ?string $motPluriel = null): string
{
    return $n . ' ' . ($n > 1 ? ($motPluriel ?? $mot . 's') : $mot);
}

function prenom(string $nom): string
{
    return explode(' ', trim($nom))[0];
}

/** Chemin relatif vers la racine web, que la page soit dans public/ ou dans un sous-dossier. */
function lien(string $chemin): string
{
    static $prefixe = null;
    if ($prefixe === null) {
        $racine = str_replace('\\', '/', (string) realpath(RACINE_WEB));
        $dossier = str_replace('\\', '/', (string) realpath(dirname($_SERVER['SCRIPT_FILENAME'])));
        $relatif = trim(substr($dossier, strlen($racine)), '/');
        $prefixe = $relatif === '' ? '' : str_repeat('../', substr_count($relatif, '/') + 1);
    }
    return $prefixe . $chemin;
}

// ----- Messages flash (affichés une fois, après une redirection) -----
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flashs(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function rediriger(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** Adresse de retour sûre : un chemin local, jamais un autre site. */
function retour_sur(mixed $url, string $defaut): string
{
    if (is_string($url) && preg_match('#^/(?![/\\\\])[^\s\\\\]*$#', $url)) {
        return $url;
    }
    return $defaut;
}
