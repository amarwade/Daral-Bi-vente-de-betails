<?php
// Base de données et données de référence.

declare(strict_types=1);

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

/** Listes fixes (espèces, races, régions) : id => nom. */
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
