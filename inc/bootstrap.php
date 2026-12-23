<?php
// Socle commun, inclus en tête de chaque page :
// configuration, base de données, session, sécurité et petites fonctions utiles.

declare(strict_types=1);

const RACINE = __DIR__ . '/..';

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

// ----- Base de données -----
function db(): PDO
{
    static $pdo = null;
    global $CONFIG;
    if ($pdo === null) {
        $c = $CONFIG['db'];
        try {
            $pdo = new PDO(
                "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4",
                $c['user'],
                $c['password'],
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            error_log('[daral-bi] Connexion à la base impossible : ' . $e->getMessage());
            http_response_code(503);
            exit('Le site est momentanément indisponible. Réessayez dans quelques minutes.');
        }
    }
    return $pdo;
}

// ----- Session -----
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
ini_set('session.use_strict_mode', '1');
session_name('daralbi');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

/** À appeler après chaque connexion : nouvel identifiant de session, nouveau jeton CSRF. */
function ouvrir_session(array $donnees): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    foreach ($donnees as $cle => $valeur) {
        $_SESSION[$cle] = $valeur;
    }
}

function fermer_session(): void
{
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    session_destroy();
}

// ----- Affichage -----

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

// ----- CSRF -----
function csrf_jeton(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_champ(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_jeton()) . '">';
}

/** Toute requête POST doit porter le jeton de la session : sinon, elle est refusée. */
function exiger_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Méthode non autorisée.');
    }
    $jeton = $_POST['csrf'] ?? '';
    if (!is_string($jeton) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $jeton)) {
        http_response_code(400);
        exit('Formulaire expiré. Revenez en arrière et rechargez la page.');
    }
}

function est_post(): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    exiger_post();
    return true;
}

// ----- Utilisateur connecté -----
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

/** Chemin relatif vers la racine du site, que la page soit à la racine ou dans un sous-dossier. */
function lien(string $chemin): string
{
    static $prefixe = null;
    if ($prefixe === null) {
        $racine = str_replace('\\', '/', realpath(RACINE));
        $dossier = str_replace('\\', '/', realpath(dirname($_SERVER['SCRIPT_FILENAME'])));
        $relatif = trim(substr($dossier, strlen($racine)), '/');
        $prefixe = $relatif === '' ? '' : str_repeat('../', substr_count($relatif, '/') + 1);
    }
    return $prefixe . $chemin;
}

// ----- Limitation des tentatives de connexion -----
const TENTATIVES_MAX = 5;
const TENTATIVES_FENETRE = 15 * 60;

function trop_de_tentatives(string $cle): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM tentatives_connexion
                           WHERE cle = ? AND date_tentative > (NOW() - INTERVAL ? SECOND)');
    $stmt->execute([$cle, TENTATIVES_FENETRE]);
    return (int) $stmt->fetchColumn() >= TENTATIVES_MAX;
}

function noter_tentative(string $cle): void
{
    db()->prepare('INSERT INTO tentatives_connexion (cle) VALUES (?)')->execute([$cle]);
}

function effacer_tentatives(string $cle): void
{
    db()->prepare('DELETE FROM tentatives_connexion WHERE cle = ?')->execute([$cle]);
}

function cle_tentative(string $prefixe, string $identifiant): string
{
    return hash('sha256', $prefixe . '|' . mb_strtolower(trim($identifiant)) . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
}

// ----- Données de référence -----
function references(string $table): array
{
    static $cache = [];
    if (!in_array($table, ['categories', 'races', 'regions'], true)) {
        throw new InvalidArgumentException('Table de référence inconnue');
    }
    return $cache[$table] ??= db()->query("SELECT id, nom FROM $table ORDER BY nom")->fetchAll(PDO::FETCH_KEY_PAIR);
}

const STATUTS_COMMANDE = [
    'en_attente'   => 'En attente',
    'confirmee'    => 'Confirmée',
    'en_livraison' => 'En livraison',
    'livree'       => 'Livrée',
    'annulee'      => 'Annulée',
];

const MODES_PAIEMENT = [
    'wave'         => 'Wave',
    'orange_money' => 'Orange Money',
    'livraison'    => 'Paiement à la livraison',
];

function mode_demo(): bool
{
    global $CONFIG;
    return !empty($CONFIG['demo']);
}

require __DIR__ . '/silhouettes.php';
require __DIR__ . '/layout.php';
require __DIR__ . '/annonces.php';
