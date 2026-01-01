<?php 
include 'config.php';
 // Rediriger vers login si pas connecté 
 if (!isset($_SESSION['user_id'])) { 
    header('Location: login.php');
     exit();
 }
 // Rediriger automatiquement selon le rôle
if ($_SESSION['role'] === 'admin') {
         header('Location: admin.php'); exit();
} else { 
    header('Location: user.php'); 
    exit(); 
} ?>