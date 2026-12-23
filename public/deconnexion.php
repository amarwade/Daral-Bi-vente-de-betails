<?php
require __DIR__ . '/../src/bootstrap.php';

exiger_post();
fermer_session();
session_start();
flash('info', 'Vous êtes déconnecté.');
rediriger('index.php');
