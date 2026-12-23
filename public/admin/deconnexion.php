<?php
require __DIR__ . '/../../src/bootstrap.php';

exiger_post();
fermer_session();
rediriger('connexion.php');
