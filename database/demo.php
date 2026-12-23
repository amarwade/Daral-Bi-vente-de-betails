<?php
// Données de démonstration : personnes, élevages et annonces inventés.
// Toutes les adresses e-mail sont en @demo.example, un domaine réservé qui n'existe pas.

declare(strict_types=1);

const MOT_DE_PASSE_DEMO = 'demo-daral-2026';

function charger_demo(PDO $pdo): void
{
    $hash = password_hash(MOT_DE_PASSE_DEMO, PASSWORD_DEFAULT);
    $ids = [];

    $comptes = [
        // clé => [nom, email, téléphone, type, entreprise, adresse, NINEA, vérifié]
        'bergerie' => ['Ibrahima Ndiaye', 'bergerie@demo.example', '77 000 00 01', 'vendeur', 'Bergerie de Keur Massar', 'Keur Massar, Dakar', '000000001', 1],
        'ferme'    => ['Awa Sarr', 'ferme@demo.example', '77 000 00 02', 'vendeur', 'Ferme Sarr et fils', 'Route de Mbour, Thiès', '000000002', 1],
        'eleveur'  => ['Moussa Ba', 'eleveur@demo.example', '77 000 00 03', 'vendeur', 'Élevage Ba', 'Kolda', null, 0],
        'client'   => ['Khady Diop', 'client@demo.example', '77 000 00 04', 'client', null, null, null, 0],
        'client2'  => ['Ousseynou Gueye', 'client2@demo.example', '77 000 00 05', 'client', null, null, null, 0],
    ];
    $stmt = $pdo->prepare('INSERT INTO utilisateurs
        (nom, email, telephone, mot_de_passe, type_compte, nom_entreprise, adresse_entreprise, numero_ninea, vendeur_verifie, date_inscription)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW() - INTERVAL ? DAY)');
    $anciennete = 120;
    foreach ($comptes as $cle => $c) {
        $stmt->execute([$c[0], $c[1], $c[2], $hash, $c[3], $c[4], $c[5], $c[6], $c[7], $anciennete]);
        $ids[$cle] = (int) $pdo->lastInsertId();
        $anciennete -= 20;
    }

    $references = fn (string $table) => array_flip($pdo->query("SELECT id, nom FROM $table")->fetchAll(PDO::FETCH_KEY_PAIR));
    $cat = $references('categories');
    $race = $references('races');
    $reg = $references('regions');

    $annonces = [
        // [vendeur, titre, description, prix, poids, âge (mois), catégorie, race, région, jours]
        ['bergerie', 'Bélier Ladoum de concours', "Bélier Ladoum pie noir, belle encornure, très bon aplomb. Vacciné, déparasité, habitué au transport. Visite possible à la bergerie sur rendez-vous.", 1800000, 110, 30, 'Moutons', 'Ladoum', 'Dakar', 2],
        ['bergerie', 'Mouton de Tabaski, bien conformé', "Mouton Touabir nourri à l'aliment et au foin d'arachide. Idéal pour la Tabaski. Livraison possible dans Dakar et sa banlieue.", 275000, 62, 18, 'Moutons', 'Touabir', 'Dakar', 4],
        ['bergerie', 'Jeune bélier Bali-Bali', "Bali-Bali de 14 mois, grand gabarit, en pleine croissance. Bon reproducteur à terme.", 450000, 58, 14, 'Moutons', 'Bali-Bali', 'Dakar', 9],
        ['ferme', 'Brebis Ladoum gestante', "Brebis Ladoum de 3 ans, gestante de deux mois. Mère de deux portées, toutes les deux vendues comme reproducteurs.", 900000, 75, 36, 'Moutons', 'Ladoum', 'Thiès', 3],
        ['ferme', 'Lot de deux moutons Peul-peul', "Deux moutons Peul-peul de 12 mois, vendus ensemble ou séparément. Le prix indiqué est celui d'un mouton.", 140000, 40, 12, 'Moutons', 'Peul-peul', 'Thiès', 6],
        ['ferme', 'Chèvre laitière du Sahel', "Chèvre du Sahel en lactation, environ 1,5 litre de lait par jour. Docile, habituée à la traite à la main.", 85000, 35, 30, 'Chèvres', 'Chèvre du Sahel', 'Thiès', 5],
        ['ferme', 'Bouc reproducteur', "Bouc du Sahel de 2 ans, robuste, déjà utilisé pour la reproduction dans notre troupeau.", 95000, 45, 24, 'Chèvres', 'Chèvre du Sahel', 'Thiès', 12],
        ['eleveur', 'Taurillon Zébu Gobra', "Taurillon Gobra de 2 ans, élevé au pâturage. Bonne conformation, prêt pour l'embouche.", 650000, 280, 24, 'Bovins', 'Zébu Gobra', 'Kolda', 7],
        ['eleveur', 'Vache Gobra et son veau', "Vache Gobra de 5 ans vendue avec son veau de 3 mois. Bonne laitière.", 900000, 330, 60, 'Bovins', 'Zébu Gobra', 'Kolda', 15],
        ['eleveur', 'Chevreaux Djallonké', "Chevreaux Djallonké de 6 mois, rustiques et résistants. Plusieurs disponibles, prix à l'unité.", 35000, 14, 6, 'Chèvres', 'Djallonké', 'Kolda', 10],
        ['eleveur', 'Bélier Djallonké', "Petit bélier Djallonké, très rustique, adapté au climat de la Casamance.", 90000, 32, 20, 'Moutons', 'Djallonké', 'Kolda', 20],
        ['bergerie', 'Agneau Ladoum sevré', "Agneau Ladoum de 5 mois, sevré, issu de parents primés. Papiers de filiation disponibles.", 600000, 28, 5, 'Moutons', 'Ladoum', 'Dakar', 1],
    ];
    $stmt = $pdo->prepare('INSERT INTO annonces
        (utilisateur_id, titre, description, prix, poids, age, categorie_id, race_id, region_id, date_creation)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW() - INTERVAL ? DAY)');
    $annonceIds = [];
    foreach ($annonces as $a) {
        $stmt->execute([$ids[$a[0]], $a[1], $a[2], $a[3], $a[4], $a[5], $cat[$a[6]], $race[$a[7]], $reg[$a[8]], $a[9]]);
        $annonceIds[] = (int) $pdo->lastInsertId();
    }

    // Vues : quelques dizaines par annonce, réparties sur les derniers jours.
    $vue = $pdo->prepare('INSERT INTO vues_annonces (annonce_id, date_vue) VALUES (?, NOW() - INTERVAL ? HOUR)');
    foreach ($annonceIds as $i => $id) {
        $nombre = 6 + (($i * 7) % 23);
        for ($n = 0; $n < $nombre; $n++) {
            $vue->execute([$id, ($n * 13 + $i) % 200]);
        }
    }

    // Commandes : une livrée, une en cours, une en attente.
    $commande = $pdo->prepare('INSERT INTO commandes
        (annonce_id, acheteur_id, montant, mode_paiement, adresse, telephone, statut, date_commande)
        SELECT id, ?, prix, ?, ?, ?, ?, NOW() - INTERVAL ? DAY FROM annonces WHERE id = ?');
    $statutAnnonce = $pdo->prepare('UPDATE annonces SET statut = ? WHERE id = ?');
    $commandes = [
        [$annonceIds[4], 'client', 'wave', 'Parcelles Assainies, Dakar', 'livree', 3, 'vendue'],
        [$annonceIds[1], 'client', 'livraison', 'Parcelles Assainies, Dakar', 'en_livraison', 1, 'reservee'],
        [$annonceIds[5], 'client2', 'orange_money', 'Médina, Dakar', 'en_attente', 0, 'reservee'],
    ];
    foreach ($commandes as [$annonce, $acheteur, $mode, $adresse, $statut, $jours, $etat]) {
        $commande->execute([$ids[$acheteur], $mode, $adresse, $comptes[$acheteur][2], $statut, $jours, $annonce]);
        $statutAnnonce->execute([$etat, $annonce]);
    }

    $favori = $pdo->prepare('INSERT INTO favoris (utilisateur_id, annonce_id) VALUES (?, ?)');
    foreach ([0, 3, 7] as $i) {
        $favori->execute([$ids['client'], $annonceIds[$i]]);
    }

    $pdo->prepare('INSERT INTO contacts (nom, email, sujet, message, date_envoi) VALUES (?, ?, ?, ?, NOW() - INTERVAL 1 DAY)')
        ->execute(['Ousseynou Gueye', 'client2@demo.example', 'Livraison à Touba', "Bonjour, est-ce que les vendeurs livrent jusqu'à Touba ?"]);
}
