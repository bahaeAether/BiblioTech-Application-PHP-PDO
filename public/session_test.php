<?php

session_start();

$_SESSION['utilisateur_nom'] = 'Administrateur';

echo 'Session créée !';

echo '<pre>';
print_r($_SESSION);
echo '</pre>';
