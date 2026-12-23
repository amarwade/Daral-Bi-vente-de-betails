<?php
// Silhouettes dessinées des trois espèces, en SVG (couleur = currentColor).
// Utilisées quand une annonce n'a pas de photo, et comme illustrations.

declare(strict_types=1);

function silhouette(string $espece, string $classe = 'silhouette'): string
{
    $formes = [
        // Bélier : laine bouclée, cornes enroulées
        'mouton' => '
            <ellipse cx="38" cy="64" rx="8" ry="13"/>
            <ellipse cx="94" cy="70" rx="58" ry="31"/>
            <circle cx="52" cy="48" r="15"/><circle cx="71" cy="41" r="16"/><circle cx="92" cy="39" r="16"/>
            <circle cx="113" cy="41" r="16"/><circle cx="131" cy="48" r="14"/>
            <circle cx="48" cy="86" r="13"/><circle cx="140" cy="84" r="12"/>
            <rect x="56" y="88" width="10" height="34" rx="4"/><rect x="73" y="90" width="10" height="32" rx="4"/>
            <rect x="117" y="88" width="10" height="34" rx="4"/><rect x="133" y="86" width="10" height="36" rx="4"/>
            <path d="M132 60 L156 40 L172 46 L156 78 Z"/>
            <ellipse cx="174" cy="60" rx="12" ry="20" transform="rotate(32 174 60)"/>
            <ellipse cx="157" cy="52" rx="12" ry="5" transform="rotate(-30 157 52)"/>
            <path class="silhouette__corne" d="M165 42 a12 12 0 1 1 -3 18" fill="none" stroke-width="7" stroke-linecap="round"/>',
        // Chèvre : silhouette fine, cornes arquées, barbiche
        'chevre' => '
            <path d="M46 58 l-14 -14 l6 18 z"/>
            <ellipse cx="92" cy="66" rx="50" ry="24"/>
            <path d="M126 56 L146 28 L162 36 L148 72 Z"/>
            <ellipse cx="160" cy="36" rx="18" ry="11" transform="rotate(32 160 36)"/>
            <path d="M164 44 l5 18 l-11 -11 z"/>
            <ellipse cx="145" cy="33" rx="10" ry="4" transform="rotate(25 145 33)"/>
            <path class="silhouette__corne" d="M150 26 q-4 -18 -22 -22" fill="none" stroke-width="5" stroke-linecap="round"/>
            <rect x="54" y="80" width="7" height="42" rx="3"/><rect x="68" y="82" width="7" height="40" rx="3"/>
            <rect x="111" y="80" width="7" height="42" rx="3"/><rect x="125" y="78" width="7" height="44" rx="3"/>',
        // Zébu : bosse, fanon, cornes relevées
        'bovin' => '
            <path d="M40 56 q-14 12 -9 40" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
            <rect x="36" y="42" width="116" height="52" rx="25"/>
            <ellipse cx="124" cy="42" rx="15" ry="12"/>
            <path d="M140 50 L170 58 L180 82 L164 92 L142 80 Z"/>
            <ellipse cx="178" cy="80" rx="10" ry="17" transform="rotate(-18 178 80)"/>
            <ellipse cx="164" cy="64" rx="9" ry="4" transform="rotate(-15 164 64)"/>
            <path d="M138 82 q8 26 26 12 z"/>
            <path class="silhouette__corne" d="M168 60 q-6 -16 4 -26 M182 62 q7 -14 -1 -26" fill="none" stroke-width="5" stroke-linecap="round"/>
            <rect x="48" y="84" width="11" height="38" rx="4"/><rect x="66" y="86" width="11" height="36" rx="4"/>
            <rect x="116" y="86" width="11" height="36" rx="4"/><rect x="134" y="84" width="11" height="38" rx="4"/>',
    ];
    $forme = $formes[$espece] ?? $formes['mouton'];
    return '<svg class="' . e($classe) . '" viewBox="0 0 200 130" aria-hidden="true" focusable="false" fill="currentColor" stroke="currentColor" stroke-width="0">'
        . $forme . '</svg>';
}
