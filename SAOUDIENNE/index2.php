<?php
// Page unique : login + dashboard admin/user dans un seul fichier.
// On réutilise la même logique que les pages séparées mais sans changer le style global.

include 'config.php';

// Déconnexion
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit();
}

$error = '';
$message = '';
$tab = $_GET['tab'] ?? 'tasks';

// Traitement du login
if (!isset($_SESSION['user_id']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    if ($username && $password) {
        $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            header('Location: index.php');
            exit();
        } else {
            $error = 'Identifiants incorrects!';
        }
    } else {
        $error = 'Veuillez remplir tous les champs!';
    }
}

// Si connecté et admin : gérer CRUD
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'admin') {
    // Créer une tâche
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_task') {
        $title = $_POST['title'] ?? '';
        $description = $_POST['description'] ?? '';
        if ($title) {
            $stmt = $pdo->prepare("INSERT INTO tasks (title, description, created_by) VALUES (?, ?, ?)");
            $stmt->execute([$title, $description, $_SESSION['user_id']]);
            $message = 'Tâche créée avec succès!';
        } else {
            $message = 'Le titre est obligatoire!';
        }
    }

    // Modifier une tâche
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_task') {
        $task_id = (int)($_POST['task_id'] ?? 0);
        $title = $_POST['title'] ?? '';
        $description = $_POST['description'] ?? '';
        if ($title && $task_id) {
            $stmt = $pdo->prepare("UPDATE tasks SET title = ?, description = ? WHERE id = ?");
            $stmt->execute([$title, $description, $task_id]);
            $message = 'Tâche modifiée avec succès!';
        } else {
            $message = 'Le titre est obligatoire!';
        }
    }

    // Supprimer une tâche
    if (isset($_GET['delete_task'])) {
        $task_id = (int)$_GET['delete_task'];
        $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
        $stmt->execute([$task_id]);
        $message = 'Tâche supprimée avec succès!';
        header('Location: index.php?tab=tasks');
        exit();
    }

    // Créer un utilisateur
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_user') {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'user';
        if ($username && $password) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            try {
                $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
                $stmt->execute([$username, $hashed, $role]);
                $message = 'Utilisateur créé avec succès!';
            } catch (PDOException $e) {
                $message = 'Erreur: le nom existe déjà!';
            }
        } else {
            $message = 'Tous les champs sont obligatoires!';
        }
    }

    // Modifier un utilisateur
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_user') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $username = $_POST['username'] ?? '';
        $role = $_POST['role'] ?? 'user';
        $password = $_POST['password'] ?? '';
        if ($username && $user_id) {
            try {
                if ($password) {
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET username = ?, password = ?, role = ? WHERE id = ?");
                    $stmt->execute([$username, $hashed, $role, $user_id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET username = ?, role = ? WHERE id = ?");
                    $stmt->execute([$username, $role, $user_id]);
                }
                $message = 'Utilisateur modifié avec succès!';
            } catch (PDOException $e) {
                $message = 'Erreur: le nom existe déjà!';
            }
        } else {
            $message = 'Le nom est obligatoire!';
        }
    }

    // Supprimer un utilisateur
    if (isset($_GET['delete_user'])) {
        $user_id = (int)$_GET['delete_user'];
        if ($user_id !== $_SESSION['user_id']) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $message = 'Utilisateur supprimé avec succès!';
        } else {
            $message = 'Impossible de supprimer votre propre compte!';
        }
        header('Location: index.php?tab=users');
        exit();
    }

    // Récupérer données pour affichage admin
    $tasks = $pdo->query("SELECT t.id, t.title, t.description, t.created_at, u.username FROM tasks t JOIN users u ON t.created_by = u.id ORDER BY t.created_at DESC")->fetchAll();
    $users = $pdo->query("SELECT id, username, role, created_at FROM users ORDER BY created_at DESC")->fetchAll();

    // Tâche à éditer
    $edit_task = null;
    if (isset($_GET['edit_task'])) {
        $task_id = (int)$_GET['edit_task'];
        $stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ?");
        $stmt->execute([$task_id]);
        $edit_task = $stmt->fetch();
    }

    // Utilisateur à éditer
    $edit_user = null;
    if (isset($_GET['edit_user'])) {
        $user_id = (int)$_GET['edit_user'];
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $edit_user = $stmt->fetch();
    }

    // Sélections par utilisateur
    $selections = [];
    foreach ($users as $user) {
        $stmt = $pdo->prepare("
            SELECT t.id, t.title FROM task_selections ts
            JOIN tasks t ON ts.task_id = t.id
            WHERE ts.user_id = ?
            ORDER BY ts.selected_at DESC
        ");
        $stmt->execute([$user['id']]);
        $selections[$user['id']] = $stmt->fetchAll();
    }
}

// Si connecté et user : récupérer les tâches
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'user') {
    // Sélection d'une tâche
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'select_task') {
        $task_id = (int)($_POST['task_id'] ?? 0);
        if ($task_id) {
            try {
                $stmt = $pdo->prepare("INSERT INTO task_selections (user_id, task_id) VALUES (?, ?)");
                $stmt->execute([$_SESSION['user_id'], $task_id]);
                $message = 'Tâche sélectionnée avec succès!';
            } catch (PDOException $e) {
                $message = 'Vous avez déjà sélectionné cette tâche!';
            }
        }
    }

    $tasks_user = $pdo->query("SELECT id, title, description, created_at FROM tasks ORDER BY created_at DESC")->fetchAll();
    $selected_stmt = $pdo->prepare("SELECT task_id FROM task_selections WHERE user_id = ?");
    $selected_stmt->execute([$_SESSION['user_id']]);
    $selected_tasks = $selected_stmt->fetchAll(PDO::FETCH_COLUMN);
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion de Tâches</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 20px;
        }

        header {
            background: #333;
            color: white;
            padding: 20px;
            text-align: center;
            margin-bottom: 20px;
        }

        nav {
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: center;
        }

        a.btn,
        button.btn {
            padding: 10px 15px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border: none;
            cursor: pointer;
            border-radius: 5px;
        }

        a.btn:hover,
        button.btn:hover {
            background: #0056b3;
        }

        .btn-danger {
            background: #dc3545;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .btn-secondary {
            background: #6c757d;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .message {
            padding: 12px;
            background: #d4edda;
            color: #155724;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .error {
            padding: 12px;
            background: #f8d7da;
            color: #721c24;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .tabs {
            margin-bottom: 15px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
        }

        .tabs a {
            margin-right: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            background: white;
        }

        th,
        td {
            padding: 10px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #f4f4f4;
        }

        .task-card {
            background: white;
            padding: 15px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 15px;
        }

        form {
            margin-top: 10px;
        }

        input,
        textarea,
        select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-top: 5px;
        }

        label {
            font-weight: bold;
            margin-top: 10px;
            display: block;
        }
    </style>
</head>

<body>
    <header>
        <h1>Gestion de Tâches</h1>
    </header>
    <div class="container">
        <?php if (!isset($_SESSION['user_id'])): ?>
            <h2>Connexion</h2>
            <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <form method="POST">
                <input type="hidden" name="action" value="login">
                <label for="username">Nom d'utilisateur</label>
                <input type="text" id="username" name="username" required>
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required>
                <button type="submit" class="btn" style="margin-top:10px; width:100%;">Se connecter</button>
            </form>
            <p style="margin-top:10px; color:#555;">Comptes de test: admin/admin123, user/user123</p>
        <?php elseif ($_SESSION['role'] === 'admin'): ?>
            <nav>
                <strong>Connecté: <?php echo htmlspecialchars($_SESSION['username']); ?> (admin)</strong>
                <a class="btn" href="?tab=create">Créer tâche</a>
                <a class="btn" href="?tab=tasks">Tâches</a>
                <a class="btn" href="?tab=create_user">Créer utilisateur</a>
                <a class="btn" href="?tab=users">Utilisateurs</a>
                <a class="btn btn-danger" href="?logout=1">Déconnexion</a>
            </nav>

            <?php if ($message): ?><div class="message"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>

            <?php if ($tab === 'create'): ?>
                <h2><?php echo $edit_task ? 'Modifier la tâche' : 'Créer une tâche'; ?></h2>
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_task ? 'update_task' : 'create_task'; ?>">
                    <?php if ($edit_task): ?><input type="hidden" name="task_id" value="<?php echo $edit_task['id']; ?>"><?php endif; ?>
                    <label for="title">Titre</label>
                    <input type="text" id="title" name="title" value="<?php echo $edit_task ? htmlspecialchars($edit_task['title']) : ''; ?>" required>
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4"><?php echo $edit_task ? htmlspecialchars($edit_task['description']) : ''; ?></textarea>
                    <button type="submit" class="btn" style="margin-top:10px;"><?php echo $edit_task ? 'Modifier' : 'Créer'; ?></button>
                    <?php if ($edit_task): ?><a class="btn btn-secondary" href="?tab=create" style="margin-left:10px;">Annuler</a><?php endif; ?>
                </form>
            <?php elseif ($tab === 'tasks'): ?>
                <h2>Liste des tâches</h2>
                <?php if (empty($tasks)): ?>
                    <p>Aucune tâche.</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Titre</th>
                                <th>Description</th>
                                <th>Créée par</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tasks as $task): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($task['title']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($task['description'], 0, 80)); ?><?php echo strlen($task['description']) > 80 ? '...' : ''; ?></td>
                                    <td><?php echo htmlspecialchars($task['username']); ?></td>
                                    <td><?php echo htmlspecialchars($task['created_at']); ?></td>
                                    <td>
                                        <a class="btn btn-secondary" style="padding:6px 10px;" href="?tab=create&edit_task=<?php echo $task['id']; ?>">Modifier</a>
                                        <a class="btn btn-danger" style="padding:6px 10px;" href="?delete_task=<?php echo $task['id']; ?>" onclick="return confirm('Supprimer cette tâche ?');">Supprimer</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            <?php elseif ($tab === 'create_user'): ?>
                <h2><?php echo $edit_user ? 'Modifier l\'utilisateur' : 'Créer un utilisateur'; ?></h2>
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_user ? 'update_user' : 'create_user'; ?>">
                    <?php if ($edit_user): ?><input type="hidden" name="user_id" value="<?php echo $edit_user['id']; ?>"><?php endif; ?>
                    <label for="username">Nom d'utilisateur</label>
                    <input type="text" id="username" name="username" value="<?php echo $edit_user ? htmlspecialchars($edit_user['username']) : ''; ?>" required>
                    <label for="password">Mot de passe <?php echo $edit_user ? '(laisser vide pour ne pas changer)' : ''; ?></label>
                    <input type="password" id="password" name="password" <?php echo $edit_user ? '' : 'required'; ?>>
                    <label for="role">Rôle</label>
                    <select id="role" name="role">
                        <option value="user" <?php echo ($edit_user && $edit_user['role'] === 'user') ? 'selected' : ''; ?>>Utilisateur</option>
                        <option value="admin" <?php echo ($edit_user && $edit_user['role'] === 'admin') ? 'selected' : ''; ?>>Administrateur</option>
                    </select>
                    <button type="submit" class="btn" style="margin-top:10px;"><?php echo $edit_user ? 'Modifier' : 'Créer'; ?></button>
                    <?php if ($edit_user): ?><a class="btn btn-secondary" href="?tab=create_user" style="margin-left:10px;">Annuler</a><?php endif; ?>
                </form>
            <?php else: ?>
                <h2>Utilisateurs</h2>
                <?php if (empty($users)): ?>
                    <p>Aucun utilisateur.</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Rôle</th>
                                <th>Tâches sélectionnées</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                                    <td><?php echo htmlspecialchars($u['role']); ?></td>
                                    <td>
                                        <?php if (empty($selections[$u['id']])): ?>
                                            <em>—</em>
                                        <?php else: ?>
                                            <?php foreach ($selections[$u['id']] as $sel) {
                                                echo htmlspecialchars($sel['title']) . '<br>';
                                            } ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($u['created_at']); ?></td>
                                    <td>
                                        <a class="btn btn-secondary" style="padding:6px 10px;" href="?tab=create_user&edit_user=<?php echo $u['id']; ?>">Modifier</a>
                                        <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                            <a class="btn btn-danger" style="padding:6px 10px;" href="?delete_user=<?php echo $u['id']; ?>" onclick="return confirm('Supprimer cet utilisateur ?');">Supprimer</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            <?php endif; ?>

        <?php else: ?>
            <nav>
                <strong>Connecté: <?php echo htmlspecialchars($_SESSION['username']); ?> (user)</strong>
                <a class="btn btn-danger" href="?logout=1">Déconnexion</a>
            </nav>
            <?php if ($message): ?><div class="message"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
            <h2>Tâches disponibles</h2>
            <?php if (empty($tasks_user)): ?>
                <p>Aucune tâche disponible.</p>
            <?php else: ?>
                <div class="grid">
                    <?php foreach ($tasks_user as $task): ?>
                        <div class="task-card" style="border: <?php echo in_array($task['id'], $selected_tasks) ? '2px solid #28a745' : '1px solid #eee'; ?>;">
                            <h3><?php echo htmlspecialchars($task['title']); ?></h3>
                            <p><?php echo htmlspecialchars($task['description']); ?></p>
                            <small><?php echo htmlspecialchars($task['created_at']); ?></small>
                            <?php if (in_array($task['id'], $selected_tasks)): ?>
                                <p style="color:#28a745; font-weight:bold;">✓ Sélectionnée</p>
                            <?php else: ?>
                                <form method="POST">
                                    <input type="hidden" name="action" value="select_task">
                                    <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                    <button type="submit" class="btn" style="margin-top:10px;">Sélectionner</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>

</html>