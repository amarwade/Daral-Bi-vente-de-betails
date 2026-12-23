<?php
// Installation de la base, en ligne de commande uniquement.
//
//   php database/install.php                 crée la base et un compte administrateur
//   php database/install.php --demo          ajoute des comptes et annonces fictifs
//   php database/install.php --reset --demo  efface tout et recommence
//
// Le mot de passe administrateur est demandé au clavier,
// ou lu dans la variable d'environnement DARAL_ADMIN_PASSWORD.

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$options = getopt('', ['demo', 'reset', 'admin::']);
$demo = isset($options['demo']);
$reset = isset($options['reset']);
$identifiantAdmin = is_string($options['admin'] ?? null) ? $options['admin'] : 'admin';

$fichierConfig = dirname(__DIR__) . '/config.local.php';
if (!is_file($fichierConfig)) {
    fwrite(STDERR, "config.local.php introuvable : copiez config.example.php puis adaptez-le.\n");
    exit(1);
}
$c = (require $fichierConfig)['db'];

if (!preg_match('/^[A-Za-z0-9_]+$/', $c['name'])) {
    fwrite(STDERR, "Nom de base invalide dans config.local.php.\n");
    exit(1);
}

$pdo = new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4", $c['user'], $c['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$existe = (bool) $pdo->query("SHOW DATABASES LIKE " . $pdo->quote($c['name']))->fetchColumn();
if ($existe && !$reset) {
    $tables = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = " . $pdo->quote($c['name']))->fetchColumn();
    if ($tables > 0) {
        fwrite(STDERR, "La base « {$c['name']} » contient déjà des tables. Relancez avec --reset pour tout effacer.\n");
        exit(1);
    }
}
if ($reset) {
    $pdo->exec("DROP DATABASE IF EXISTS `{$c['name']}`");
}
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$c['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$c['name']}`");
$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
echo "Tables créées dans « {$c['name']} ».\n";

// ----- Administrateur -----
$motDePasse = getenv('DARAL_ADMIN_PASSWORD') ?: '';
if ($motDePasse === '') {
    echo "Mot de passe de l'administrateur « $identifiantAdmin » (12 caractères minimum) : ";
    $motDePasse = trim((string) fgets(STDIN));
}
if (mb_strlen($motDePasse) < 12) {
    fwrite(STDERR, "Mot de passe trop court : 12 caractères minimum.\n");
    exit(1);
}
$pdo->prepare('INSERT INTO administrateurs (identifiant, mot_de_passe) VALUES (?, ?)')
    ->execute([$identifiantAdmin, password_hash($motDePasse, PASSWORD_DEFAULT)]);
echo "Administrateur « $identifiantAdmin » créé.\n";

if ($demo) {
    require __DIR__ . '/demo.php';
    charger_demo($pdo);
    echo "Données de démonstration chargées. Mot de passe de tous les comptes fictifs : " . MOT_DE_PASSE_DEMO . "\n";
}
