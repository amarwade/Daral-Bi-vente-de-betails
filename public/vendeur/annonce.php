<?php
// Création et modification d'une annonce par son vendeur.
require __DIR__ . '/../../src/bootstrap.php';
require __DIR__ . '/../../src/upload.php';

$u = exiger_vendeur();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: null;
$existante = null;
if ($id) {
    $existante = annonce($id);
    // Un vendeur ne peut modifier que ses propres annonces.
    if (!$existante || (int) $existante['utilisateur_id'] !== (int) $u['id']) {
        http_response_code(404);
        flash('erreur', 'Annonce introuvable dans votre espace.');
        rediriger('index.php');
    }
}

$champs = ['titre', 'description', 'prix', 'poids', 'age', 'categorie_id', 'race_id', 'region_id'];
$valeurs = $existante ? array_intersect_key($existante, array_flip($champs)) : array_fill_keys($champs, '');
$erreurs = [];

if (est_post()) {
    foreach ($champs as $cle) {
        $valeurs[$cle] = trim((string) ($_POST[$cle] ?? ''));
    }
    $nombre = fn (string $cle, int $min, int $max) => filter_var($valeurs[$cle], FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);

    if (mb_strlen($valeurs['titre']) < 5 || mb_strlen($valeurs['titre']) > 120) {
        $erreurs['titre'] = 'Le titre doit faire entre 5 et 120 caractères.';
    }
    if (mb_strlen($valeurs['description']) < 20 || mb_strlen($valeurs['description']) > 4000) {
        $erreurs['description'] = 'Décrivez la bête en 20 caractères au moins : santé, alimentation, caractère…';
    }
    if ($nombre('prix', 1000, 100000000) === false) {
        $erreurs['prix'] = 'Indiquez un prix en FCFA, sans espace, par exemple 250000.';
    }
    if ($valeurs['poids'] !== '' && $nombre('poids', 1, 2000) === false) {
        $erreurs['poids'] = 'Indiquez le poids en kilos, entre 1 et 2000.';
    }
    if ($valeurs['age'] !== '' && $nombre('age', 0, 360) === false) {
        $erreurs['age'] = "Indiquez l'âge en mois, entre 0 et 360.";
    }
    if (!isset(references('categories')[(int) $valeurs['categorie_id']])) {
        $erreurs['categorie_id'] = "Choisissez l'espèce.";
    }
    if ($valeurs['race_id'] !== '' && !isset(references('races')[(int) $valeurs['race_id']])) {
        $erreurs['race_id'] = 'Race inconnue.';
    }
    if (!isset(references('regions')[(int) $valeurs['region_id']])) {
        $erreurs['region_id'] = 'Choisissez la région.';
    }

    $image = $existante['image'] ?? null;
    if (!$erreurs) {
        [$nouvelle, $erreurPhoto] = recevoir_image('photo');
        if ($erreurPhoto) {
            $erreurs['photo'] = $erreurPhoto;
        } elseif ($nouvelle) {
            supprimer_image($image);
            $image = $nouvelle;
        } elseif (isset($_POST['retirer_photo'])) {
            supprimer_image($image);
            $image = null;
        }
    }

    if (!$erreurs) {
        $donnees = [
            $valeurs['titre'],
            $valeurs['description'],
            (int) $valeurs['prix'],
            $valeurs['poids'] === '' ? null : (int) $valeurs['poids'],
            $valeurs['age'] === '' ? null : (int) $valeurs['age'],
            (int) $valeurs['categorie_id'],
            $valeurs['race_id'] === '' ? null : (int) $valeurs['race_id'],
            (int) $valeurs['region_id'],
            $image,
        ];
        if ($existante) {
            $donnees[] = $existante['id'];
            $donnees[] = $u['id'];
            db()->prepare('UPDATE annonces SET titre = ?, description = ?, prix = ?, poids = ?, age = ?, categorie_id = ?,
                race_id = ?, region_id = ?, image = ? WHERE id = ? AND utilisateur_id = ?')->execute($donnees);
            flash('succes', 'Annonce mise à jour.');
            rediriger('../annonce.php?id=' . (int) $existante['id']);
        }
        $donnees[] = $u['id'];
        db()->prepare('INSERT INTO annonces (titre, description, prix, poids, age, categorie_id, race_id, region_id, image, utilisateur_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute($donnees);
        flash('succes', 'Annonce publiée. Elle est visible par tous les acheteurs.');
        rediriger('../annonce.php?id=' . (int) db()->lastInsertId());
    }
}

$titrePage = $existante ? "Modifier l'annonce" : 'Publier une annonce';
entete($titrePage, ['actif' => 'vendeur']);
?>
<div class="conteneur formulaire-page">
  <section aria-labelledby="titre-annonce">
    <p class="fil"><a href="index.php">Espace vendeur</a></p>
    <h1 id="titre-annonce"><?= e($titrePage) ?></h1>
    <?php if ($erreurs): ?>
      <p class="message message--erreur" role="alert">L'annonce n'est pas enregistrée : corrigez les champs signalés.</p>
    <?php endif; ?>
    <form method="post" action="annonce.php<?= $existante ? '?id=' . (int) $existante['id'] : '' ?>" enctype="multipart/form-data" novalidate>
      <?= csrf_champ() ?>
      <?php if ($existante): ?><input type="hidden" name="id" value="<?= (int) $existante['id'] ?>"><?php endif; ?>
      <?= champ('titre', 'Titre', $valeurs, $erreurs, ['required' => true, 'maxlength' => 120, 'aide' => 'Par exemple : « Bélier Ladoum de 2 ans, belle encornure ».']) ?>
      <div class="grille-2">
        <?= liste_choix('categorie_id', 'Espèce', references('categories'), $valeurs['categorie_id'], $erreurs, 'Choisir', true) ?>
        <?= liste_choix('race_id', 'Race', references('races'), $valeurs['race_id'], $erreurs, 'Non précisée') ?>
      </div>
      <div class="grille-2">
        <?= champ('prix', 'Prix (FCFA)', $valeurs, $erreurs, ['type' => 'number', 'required' => true, 'min' => 1000, 'step' => 500, 'inputmode' => 'numeric']) ?>
        <?= liste_choix('region_id', 'Région', references('regions'), $valeurs['region_id'], $erreurs, 'Choisir', true) ?>
      </div>
      <div class="grille-2">
        <?= champ('age', 'Âge (mois)', $valeurs, $erreurs, ['type' => 'number', 'min' => 0, 'max' => 360, 'inputmode' => 'numeric']) ?>
        <?= champ('poids', 'Poids (kg)', $valeurs, $erreurs, ['type' => 'number', 'min' => 1, 'max' => 2000, 'inputmode' => 'numeric']) ?>
      </div>
      <?= champ('description', 'Description', $valeurs, $erreurs, ['type' => 'textarea', 'required' => true, 'maxlength' => 4000]) ?>

      <div class="champ<?= isset($erreurs['photo']) ? ' champ--erreur' : '' ?>">
        <label for="photo">Photo</label>
        <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-apercu="apercu-photo" aria-describedby="photo-aide">
        <p class="champ__aide" id="photo-aide">JPEG, PNG ou WebP, 5 Mo au maximum. Photographiez la bête de profil, en pleine lumière.</p>
        <?php if (isset($erreurs['photo'])): ?><p class="champ__erreur"><?= e($erreurs['photo']) ?></p><?php endif; ?>
        <img id="apercu-photo" class="apercu-photo" alt="Aperçu de la photo choisie" hidden>
        <?php if (!empty($existante['image'])): ?>
          <p>Photo actuelle :</p>
          <img class="apercu-photo" src="../uploads/annonces/<?= e($existante['image']) ?>" alt="Photo actuelle de l'annonce">
          <label class="case"><input type="checkbox" name="retirer_photo" value="1"> <span>Retirer la photo actuelle</span></label>
        <?php endif; ?>
      </div>

      <button class="bouton bouton--jaune" type="submit"><?= $existante ? 'Enregistrer les modifications' : "Publier l'annonce" ?></button>
      <a class="bouton bouton--clair" href="index.php">Annuler</a>
    </form>
  </section>

  <aside class="panneau" aria-labelledby="titre-conseils">
    <h2 id="titre-conseils">Une annonce qui se vend</h2>
    <ul>
      <li>Un titre précis : espèce, race, âge.</li>
      <li>Une photo nette, la bête entière, de profil.</li>
      <li>Le poids, même approximatif : c'est la première question des acheteurs.</li>
      <li>L'alimentation, les vaccins, le caractère.</li>
    </ul>
    <p class="texte-discret">Une bête réservée par un acheteur ne peut plus être supprimée tant que la commande est en cours.</p>
  </aside>
</div>
<?php pied();
