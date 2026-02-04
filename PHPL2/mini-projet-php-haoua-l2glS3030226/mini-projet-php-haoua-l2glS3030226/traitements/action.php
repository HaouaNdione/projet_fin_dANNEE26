<?php
session_start();
require_once '../config/db.php';

// Vérifier l'authentification et les rôles
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    $_SESSION['error_message'] = "Accès refusé. Seuls les administrateurs peuvent effectuer cette action.";
    http_response_code(403);
    header('Location: ../error.php?code=403');
    exit();
}

// Récupérer l'action
$action = $_GET['action'] ?? $_POST['action'] ?? null;

try {
    switch ($action) {
        case 'ajouter':
            // Validation des données
            $prenom = trim($_POST['prenom'] ?? '');
            $nom = trim($_POST['nom'] ?? '');
            $login = trim($_POST['login'] ?? '');
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? '';
            
            if (empty($prenom) || empty($nom) || empty($login) || empty($password) || empty($role)) {
                throw new Exception("Tous les champs sont obligatoires.");
            }
            
            // Validation du rôle
            if (!in_array($role, ['admin', 'simple_user'])) {
                throw new Exception("Rôle invalide.");
            }
            
            // Validation du login (doit être unique)
            $sql = "SELECT COUNT(*) FROM utilisateurs WHERE login = :login";
            $stmt = executeQuery($sql, ['login' => $login]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("Ce login existe déjà. Veuillez en choisir un autre.");
            }
            
            // Validation du mot de passe (minimum 6 caractères)
            if (strlen($password) < 6) {
                throw new Exception("Le mot de passe doit contenir au moins 6 caractères.");
            }
            
            // Hachage du mot de passe
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // Insertion dans la base de données
            $sql = "INSERT INTO utilisateurs (prenom, nom, login, password_hash, role) 
                    VALUES (:prenom, :nom, :login, :password_hash, :role)";
            executeQuery($sql, [
                'prenom' => $prenom,
                'nom' => $nom,
                'login' => $login,
                'password_hash' => $password_hash,
                'role' => $role
            ]);
            
            $_SESSION['success_message'] = "L'utilisateur a été ajouté avec succès.";
            break;
            
        case 'modifier':
            // Validation des données
            $id = (int)($_POST['id'] ?? 0);
            $prenom = trim($_POST['prenom'] ?? '');
            $nom = trim($_POST['nom'] ?? '');
            $login = trim($_POST['login'] ?? '');
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? '';
            
            if ($id <= 0 || empty($prenom) || empty($nom) || empty($login) || empty($role)) {
                throw new Exception("Tous les champs obligatoires doivent être remplis.");
            }
            
            // Validation du rôle
            if (!in_array($role, ['admin', 'simple_user'])) {
                throw new Exception("Rôle invalide.");
            }
            
            // Vérifier que l'utilisateur existe
            $sql = "SELECT id FROM utilisateurs WHERE id = :id";
            $stmt = executeQuery($sql, ['id' => $id]);
            if (!$stmt->fetch()) {
                throw new Exception("Utilisateur introuvable.");
            }
            
            // Validation du login (doit être unique sauf pour cet utilisateur)
            $sql = "SELECT COUNT(*) FROM utilisateurs WHERE login = :login AND id != :id";
            $stmt = executeQuery($sql, ['login' => $login, 'id' => $id]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("Ce login existe déjà. Veuillez en choisir un autre.");
            }
            
            // Mise à jour de l'utilisateur
            if (!empty($password)) {
                // Si un nouveau mot de passe est fourni
                if (strlen($password) < 6) {
                    throw new Exception("Le mot de passe doit contenir au moins 6 caractères.");
                }
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $sql = "UPDATE utilisateurs 
                        SET prenom = :prenom, nom = :nom, login = :login, 
                            password_hash = :password_hash, role = :role 
                        WHERE id = :id";
                executeQuery($sql, [
                    'prenom' => $prenom,
                    'nom' => $nom,
                    'login' => $login,
                    'password_hash' => $password_hash,
                    'role' => $role,
                    'id' => $id
                ]);
            } else {
                // Sans changement de mot de passe
                $sql = "UPDATE utilisateurs 
                        SET prenom = :prenom, nom = :nom, login = :login, role = :role 
                        WHERE id = :id";
                executeQuery($sql, [
                    'prenom' => $prenom,
                    'nom' => $nom,
                    'login' => $login,
                    'role' => $role,
                    'id' => $id
                ]);
            }
            
            // Mettre à jour la session si l'utilisateur modifie son propre compte
            if ($id == $_SESSION['user_id']) {
                $_SESSION['user_prenom'] = $prenom;
                $_SESSION['user_nom'] = $nom;
                $_SESSION['user_login'] = $login;
                $_SESSION['user_role'] = $role;
            }
            
            $_SESSION['success_message'] = "L'utilisateur a été modifié avec succès.";
            break;
            
        case 'supprimer':
            $id = (int)($_GET['id'] ?? 0);
            
            if ($id <= 0) {
                throw new Exception("ID utilisateur invalide.");
            }
            
            // Empêcher la suppression de son propre compte
            if ($id == $_SESSION['user_id']) {
                throw new Exception("Vous ne pouvez pas supprimer votre propre compte.");
            }
            
            // Vérifier que l'utilisateur existe
            $sql = "SELECT id FROM utilisateurs WHERE id = :id";
            $stmt = executeQuery($sql, ['id' => $id]);
            if (!$stmt->fetch()) {
                throw new Exception("Utilisateur introuvable.");
            }
            
            // Supprimer l'utilisateur
            $sql = "DELETE FROM utilisateurs WHERE id = :id";
            executeQuery($sql, ['id' => $id]);
            
            $_SESSION['success_message'] = "L'utilisateur a été supprimé avec succès.";
            break;
            
        default:
            throw new Exception("Action invalide.");
    }
    
} catch (Exception $e) {
    $_SESSION['error_message'] = $e->getMessage();
}

// Redirection vers la page de gestion des utilisateurs
header('Location: ../indexUser.php');
exit();
?>
