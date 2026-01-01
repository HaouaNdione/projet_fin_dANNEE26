# Application de gestion de tâches en PHP avec MySQL

## Structure du projet

```
d:\Support Compatriotes\SAOUDIENNE\
├── config.php              # Connexion MySQL et session
├── setup.php               # Script d'initialisation (à exécuter une fois)
├── index.php               # Page d'accueil (redirection)
├── login.php               # Page de connexion
├── user.php                # Tableau de bord utilisateur
├── admin.php               # Tableau de bord administrateur
├── logout.php              # Déconnexion
├── topic.txt               # Spécifications du projet
└── assets/
    └── style.css           # Styles CSS
```

## Étapes d'installation

### 1. Prérequis
- PHP 7.4+ avec support PDO MySQL
- MySQL Server en cours d'exécution
- Accès à un serveur web (Apache, Nginx, ou PHP built-in)

### 2. Configuration MySQL

Modifiez les identifiants dans `config.php` si nécessaire:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'task_app');
```

### 3. Exécuter l'initialisation

1. Accédez à `http://localhost/path-to-project/setup.php` dans votre navigateur
2. Ou depuis le terminal:
```bash
php setup.php
```

Cela créera:
- La base de données `task_app`
- Les tables: `users`, `tasks`, `task_selections`
- Deux comptes de test:
  - **Admin:** admin / admin123
  - **User:** user / user123

### 4. Lancer l'application

Utilisez le serveur PHP intégré:
```bash
php -S localhost:8000
```

Puis accédez à: `http://localhost:8000/login.php`

## Fonctionnalités

### Page de connexion (`login.php`)
- Formulaire de connexion simple
- Identifiants de test intégrés
- Validation des identifiants avec hachage sécurisé des mots de passe

### Dashboard Utilisateur (`user.php`)
- Affiche toutes les tâches disponibles
- Permet de sélectionner une tâche
- Affiche les tâches déjà sélectionnées
- Protection: seuls les utilisateurs "user" peuvent accéder

### Dashboard Administrateur (`admin.php`)
- **Onglet 1 - Créer une tâche:**
  - Formulaire pour créer une nouvelle tâche
  - Champs: titre (obligatoire), description (optionnel)
  
- **Onglet 2 - Liste des tâches:**
  - Tableau de toutes les tâches créées
  - Affiche titre, description, créateur, date de création
  
- **Onglet 3 - Liste des utilisateurs:**
  - Tableau de tous les utilisateurs
  - Affiche le rôle (user/admin)
  - Liste les tâches sélectionnées par chaque utilisateur
  - Affiche la date d'inscription

### Protection et sécurité
- Vérification de session sur chaque page
- Vérification du rôle (user/admin)
- Hachage des mots de passe avec `password_hash()`
- Prepared statements pour éviter l'injection SQL
- Échappement HTML avec `htmlspecialchars()`

## Schéma de la base de données

### Table `users`
```
id          INT PRIMARY KEY AUTO_INCREMENT
username    VARCHAR(50) UNIQUE NOT NULL
password    VARCHAR(255) NOT NULL (hachée)
role        ENUM('user', 'admin') DEFAULT 'user'
created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### Table `tasks`
```
id          INT PRIMARY KEY AUTO_INCREMENT
title       VARCHAR(100) NOT NULL
description TEXT
created_by  INT NOT NULL (FK users.id)
created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
```

### Table `task_selections`
```
id          INT PRIMARY KEY AUTO_INCREMENT
user_id     INT NOT NULL (FK users.id)
task_id     INT NOT NULL (FK tasks.id)
selected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
UNIQUE (user_id, task_id)
```

## Points à adapter selon vos besoins

1. **Identifiants MySQL:** Modifier `config.php` avec vos paramètres réels
2. **Design:** Modifier `assets/style.css` pour personnaliser les couleurs et styles
3. **Validation:** Ajouter des validations côté client (HTML5) et serveur (PHP)
4. **Pagination:** Ajouter une pagination pour les listes longues
5. **Suppression:** Ajouter la capacité à supprimer des tâches/utilisateurs (admin seulement)
6. **Édition:** Ajouter la capacité à éditer les tâches existantes
7. **Permissions:** Raffiner les permissions (ex: seul le créateur peut éditer sa tâche)

## Compte de test par défaut

```
Admin:
  Username: admin
  Password: admin123

User:
  Username: user
  Password: user123
```

Ces comptes peuvent être supprimés ou modifiés directement dans la base de données après la première exécution.
