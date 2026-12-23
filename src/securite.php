<?php
// Session, protection CSRF et limitation des tentatives.

declare(strict_types=1);

// ----- Session -----
function ouvrir_session_php(): void
{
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
}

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

// ----- Limitation des tentatives (connexion, mot de passe oublié, contact) -----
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
