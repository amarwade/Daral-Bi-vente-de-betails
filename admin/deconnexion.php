<?php
require __DIR__ . '/../inc/bootstrap.php';

exiger_post();
fermer_session();
rediriger('connexion.php');
