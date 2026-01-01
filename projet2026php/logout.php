<?php 
include 'config.php';
 // Détruire la session et rediriger vers login 
 session_destroy();
  header('Location: login.php');
  exit();