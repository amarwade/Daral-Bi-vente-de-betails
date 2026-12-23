<?php
// Copiez ce fichier en config.local.php et adaptez-le.
// config.local.php n'est jamais versionné : il contient vos identifiants.
return [
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'name'     => 'daral_bi',
        'user'     => 'root',
        'password' => '',
    ],

    // Mode démonstration : le lien de réinitialisation du mot de passe
    // s'affiche à l'écran au lieu d'être envoyé par e-mail.
    // À désactiver si le site est un jour mis en service.
    'demo' => true,
];
