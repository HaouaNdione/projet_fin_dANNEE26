<?php
// Script de création de la base de données et tables
// À exécuter une seule fois pour initialiser la base de données

include 'config.php';

try {
    // Créer la table users
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('user', 'admin') DEFAULT 'user',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Créer la table tasks
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tasks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(100) NOT NULL,
            description TEXT,
            created_by INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
        )
    ");

    // Créer la table task_selections
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS task_selections (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            task_id INT NOT NULL,
            selected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
            UNIQUE KEY unique_selection (user_id, task_id)
        )
    ");

    // Ajouter un utilisateur admin par défaut
    $admin_username = 'admin';
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);

    $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $check->execute([$admin_username]);

    if (!$check->fetch()) {
        $insert = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $insert->execute([$admin_username, $admin_password, 'admin']);
        echo "Admin créé: username=admin, password=admin123<br>";
    }

    // Ajouter un utilisateur test
    $user_username = 'user';
    $user_password = password_hash('user123', PASSWORD_DEFAULT);

    $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $check->execute([$user_username]);

    if (!$check->fetch()) {
        $insert = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $insert->execute([$user_username, $user_password, 'user']);
        echo "User créé: username=user, password=user123<br>";
    }

    echo "Base de données et tables créées avec succès!";

} catch (Exception $e) {
    die('Erreur: ' . $e->getMessage());
}
