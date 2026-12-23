<?php
// Champs de formulaire : libellé, aide et message d'erreur reliés au champ (accessibilité).

declare(strict_types=1);

/** Champ de formulaire avec son libellé et son éventuelle erreur. */
function champ(string $nom, string $libelle, array $valeurs, array $erreurs, array $attributs = []): string
{
    $type = $attributs['type'] ?? 'text';
    unset($attributs['type']);
    $aide = $attributs['aide'] ?? null;
    unset($attributs['aide']);
    $id = 'champ-' . $nom;
    $html = '<div class="champ' . (isset($erreurs[$nom]) ? ' champ--erreur' : '') . '">';
    $html .= '<label for="' . e($id) . '">' . e($libelle) . '</label>';
    $decrit = [];
    if ($aide) {
        $decrit[] = $id . '-aide';
    }
    if (isset($erreurs[$nom])) {
        $decrit[] = $id . '-erreur';
    }
    $attr = '';
    foreach ($attributs as $cle => $valeur) {
        $attr .= $valeur === true ? ' ' . e($cle) : ' ' . e($cle) . '="' . e($valeur) . '"';
    }
    if ($decrit) {
        $attr .= ' aria-describedby="' . e(implode(' ', $decrit)) . '"';
    }
    if (isset($erreurs[$nom])) {
        $attr .= ' aria-invalid="true"';
    }
    if ($type === 'textarea') {
        $html .= '<textarea id="' . e($id) . '" name="' . e($nom) . '"' . $attr . '>' . e($valeurs[$nom] ?? '') . '</textarea>';
    } else {
        $valeur = $type === 'password' ? '' : ($valeurs[$nom] ?? '');
        $html .= '<input id="' . e($id) . '" type="' . e($type) . '" name="' . e($nom) . '" value="' . e($valeur) . '"' . $attr . '>';
    }
    if ($aide) {
        $html .= '<p class="champ__aide" id="' . e($id) . '-aide">' . e($aide) . '</p>';
    }
    if (isset($erreurs[$nom])) {
        $html .= '<p class="champ__erreur" id="' . e($id) . '-erreur">' . e($erreurs[$nom]) . '</p>';
    }
    return $html . '</div>';
}

function liste_choix(string $nom, string $libelle, array $options, mixed $choisi, array $erreurs = [], string $vide = '', bool $requis = false): string
{
    $id = 'champ-' . $nom;
    $html = '<div class="champ' . (isset($erreurs[$nom]) ? ' champ--erreur' : '') . '">';
    $html .= '<label for="' . e($id) . '">' . e($libelle) . '</label>';
    $html .= '<select id="' . e($id) . '" name="' . e($nom) . '"' . ($requis ? ' required' : '') . '>';
    if ($vide !== '') {
        $html .= '<option value="">' . e($vide) . '</option>';
    }
    foreach ($options as $valeur => $texte) {
        $sel = (string) $valeur === (string) $choisi ? ' selected' : '';
        $html .= '<option value="' . e($valeur) . '"' . $sel . '>' . e($texte) . '</option>';
    }
    $html .= '</select>';
    if (isset($erreurs[$nom])) {
        $html .= '<p class="champ__erreur">' . e($erreurs[$nom]) . '</p>';
    }
    return $html . '</div>';
}
