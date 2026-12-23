<?php
// Lecture et affichage des annonces.

declare(strict_types=1);

const SELECT_ANNONCE = 'SELECT a.*, c.nom AS categorie, r.nom AS race, g.nom AS region,
        u.nom AS vendeur_nom, u.nom_entreprise, u.telephone AS vendeur_telephone, u.vendeur_verifie
    FROM annonces a
    JOIN categories c   ON c.id = a.categorie_id
    LEFT JOIN races r   ON r.id = a.race_id
    JOIN regions g      ON g.id = a.region_id
    JOIN utilisateurs u ON u.id = a.utilisateur_id';

const STATUTS_ANNONCE = [
    'disponible' => 'Disponible',
    'reservee'   => 'Réservée',
    'vendue'     => 'Vendue',
];

function annonce(int $id): ?array
{
    $stmt = db()->prepare(SELECT_ANNONCE . ' WHERE a.id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** Nom d'espèce au singulier, pour les visuels : « Moutons » → « Mouton ». */
function espece(string $categorie): string
{
    return ['Moutons' => 'Mouton', 'Chèvres' => 'Chèvre', 'Bovins' => 'Bovin'][$categorie] ?? $categorie;
}

function classe_espece(string $categorie): string
{
    return ['Moutons' => 'mouton', 'Chèvres' => 'chevre', 'Bovins' => 'bovin'][$categorie] ?? 'autre';
}

/** Photo de l'annonce, ou un panneau peint au nom de l'espèce quand il n'y en a pas. */
function visuel(array $a, string $classe = ''): string
{
    if (!empty($a['image']) && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $a['image'])) {
        return '<img class="visuel ' . e($classe) . '" src="' . e(lien('uploads/annonces/' . $a['image'])) . '" alt="'
            . e($a['titre']) . '" loading="lazy">';
    }
    return '<div class="visuel visuel--peint visuel--' . classe_espece($a['categorie']) . ' ' . e($classe) . '" role="img" aria-label="'
        . e($a['titre']) . ' (pas de photo)">' . silhouette(classe_espece($a['categorie']), 'visuel__silhouette')
        . '<span class="visuel__espece">' . e($a['race'] ?: espece($a['categorie'])) . '</span></div>';
}

function badge_statut(string $statut): string
{
    if ($statut === 'disponible') {
        return '';
    }
    return '<span class="etiquette etiquette--' . e($statut) . '">' . e(STATUTS_ANNONCE[$statut] ?? $statut) . '</span>';
}

function carte_annonce(array $a): string
{
    $details = array_filter([
        $a['race'],
        $a['age'] !== null ? age_fr((int) $a['age']) : null,
        $a['poids'] !== null ? $a['poids'] . ' kg' : null,
    ]);
    $url = lien('annonce.php?id=' . (int) $a['id']);
    ob_start(); ?>
<article class="carte">
  <a class="carte__lien" href="<?= e($url) ?>">
    <div class="carte__visuel">
      <?= visuel($a) ?>
      <?= badge_statut($a['statut']) ?>
      <p class="carte__prix"><?= e(prix($a['prix'])) ?></p>
    </div>
    <div class="carte__corps">
      <h3 class="carte__titre"><?= e($a['titre']) ?></h3>
      <p class="carte__details"><?= e(implode(', ', $details)) ?></p>
      <p class="carte__lieu"><svg class="icone" viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg><?= e($a['region']) ?><?= $a['vendeur_verifie'] ? ' <span class="carte__verifie">Vendeur vérifié</span>' : '' ?></p>
    </div>
  </a>
</article>
<?php
    return (string) ob_get_clean();
}

/** Nombre de vues, sans compter celles du vendeur lui-même. */
function noter_vue(array $a): void
{
    $u = utilisateur();
    if ($u && (int) $u['id'] === (int) $a['utilisateur_id']) {
        return;
    }
    // Une vue par annonce et par session suffit.
    if (!empty($_SESSION['vues'][$a['id']])) {
        return;
    }
    $_SESSION['vues'][$a['id']] = true;
    db()->prepare('INSERT INTO vues_annonces (annonce_id) VALUES (?)')->execute([$a['id']]);
}
