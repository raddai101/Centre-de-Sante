<?php
require_once 'config/session.php';

Session::init();
Session::destroy();

// Rediriger vers la page de connexion
header('Location: login.php');
exit();
?>