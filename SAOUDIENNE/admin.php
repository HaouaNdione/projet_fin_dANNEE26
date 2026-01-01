<?php
include 'config.php';

// Vérifier si connecté et que c'est un admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$message = '';
$tab = $_GET['tab'] ?? 'tasks';

// Créer une nouvelle tâche
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_task') {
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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_task') {
    $task_id = (int)$_POST['task_id'];
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';

    if ($title) {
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
    header('Location: admin.php?tab=tasks');
    exit();
}

// Créer un nouvel utilisateur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_user') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'user';

    if ($username && $password) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt->execute([$username, $hashed_password, $role]);
            $message = 'Utilisateur créé avec succès!';
        } catch (PDOException $e) {
            $message = 'Erreur: Le nom d\'utilisateur existe déjà!';
        }
    } else {
        $message = 'Tous les champs sont obligatoires!';
    }
}

// Modifier un utilisateur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_user') {
    $user_id = (int)$_POST['user_id'];
    $username = $_POST['username'] ?? '';
    $role = $_POST['role'] ?? 'user';
    $password = $_POST['password'] ?? '';

    if ($username) {
        try {
            if ($password) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET username = ?, password = ?, role = ? WHERE id = ?");
                $stmt->execute([$username, $hashed_password, $role, $user_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET username = ?, role = ? WHERE id = ?");
                $stmt->execute([$username, $role, $user_id]);
            }
            $message = 'Utilisateur modifié avec succès!';
        } catch (PDOException $e) {
            $message = 'Erreur: Le nom d\'utilisateur existe déjà!';
        }
    } else {
        $message = 'Le nom d\'utilisateur est obligatoire!';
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
        $message = 'Vous ne pouvez pas supprimer votre propre compte!';
    }
    header('Location: admin.php?tab=users');
    exit();
}

// Récupérer toutes les tâches
$tasks = $pdo->query("SELECT t.id, t.title, t.description, t.created_at, u.username FROM tasks t JOIN users u ON t.created_by = u.id ORDER BY t.created_at DESC")->fetchAll();

// Récupérer tous les utilisateurs
$users = $pdo->query("SELECT id, username, role, created_at FROM users ORDER BY created_at DESC")->fetchAll();

// Récupérer une tâche pour modification
$edit_task = null;
if (isset($_GET['edit_task'])) {
    $task_id = (int)$_GET['edit_task'];
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ?");
    $stmt->execute([$task_id]);
    $edit_task = $stmt->fetch();
}

// Récupérer un utilisateur pour modification
$edit_user = null;
if (isset($_GET['edit_user'])) {
    $user_id = (int)$_GET['edit_user'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $edit_user = $stmt->fetch();
}

// Récupérer les sélections de tâches par utilisateur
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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; }
        .container { max-width: 1200px; margin: 50px auto; padding: 20px; }
        header { background: #333; color: white; padding: 20px; text-align: center; margin-bottom: 20px; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .btn { padding: 10px 15px; background: #007bff; color: white; text-decoration: none; border: none; cursor: pointer; border-radius: 5px; }
        .btn:hover { background: #0056b3; }
        .btn-danger { background: #dc3545; }
        .btn-secondary {
            background: #6c757d;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        .message { padding: 15px; background: #d4edda; color: #155724; border-radius: 5px; margin-bottom: 20px; }
        .tabs { margin-bottom: 20px; border-bottom: 2px solid #ddd; }
        .tabs a { padding: 10px 20px; text-decoration: none; color: #333; display: inline-block; }
        .tabs a.active { background: #007bff; color: white; border-radius: 5px 5px 0 0; }
        .tab-content { background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; color: #333; font-weight: bold; }
        input, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        textarea { resize: vertical; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        .table th { background: #f4f4f4; font-weight: bold; }
        .badge { padding: 5px 10px; border-radius: 20px; font-size: 12px; }
        .badge-admin { background: #ffc107; color: #333; }
        .badge-user { background: #17a2b8; color: white; }
        .task-list { list-style: none; padding-left: 0; }
        .task-list li { padding: 5px 0; }
        .task-list li:before { content: "✓ "; color: #28a745; }
    </style>
</head>
<body>
    <header>
        <h1>Tableau de bord Admin</h1>
    </header>
    <div class="container">
        <div class="top-bar">
            <strong>Connecté: <?php echo htmlspecialchars($_SESSION['username']); ?></strong>
            <a href="logout.php" class="btn btn-danger">Déconnexion</a>
        </div>

        <?php if ($message): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="tabs">
            <a href="?tab=create" class="<?php echo $tab === 'create' ? 'active' : ''; ?> btn">Créer une tâche</a>
            <a href="?tab=tasks" class="<?php echo $tab === 'tasks' ? 'active' : ''; ?> btn">Liste des tâches</a>
            <a href="?tab=users" class="<?php echo $tab === 'users' ? 'active' : ''; ?> btn">Liste des utilisateurs</a>
            <a href="?tab=create_user" class="<?php echo $tab === 'create_user' ? 'active' : ''; ?> btn">Créer un utilisateur</a>
        </div>

        <div class="tab-content">
            <!-- Créer une tâche -->
            <?php if ($tab === 'create'): ?>
                <h2><?php echo $edit_task ? 'Modifier la tâche' : 'Créer une nouvelle tâche'; ?></h2>
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_task ? 'update_task' : 'create_task'; ?>">
                    <?php if ($edit_task): ?>
                        <input type="hidden" name="task_id" value="<?php echo $edit_task['id']; ?>">
                    <?php endif; ?>
                    <div class="form-group">
                        <label for="title">Titre de la tâche:</label>
                        <input type="text" id="title" name="title" value="<?php echo $edit_task ? htmlspecialchars($edit_task['title']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="description">Description:</label>
                        <textarea id="description" name="description" rows="5"><?php echo $edit_task ? htmlspecialchars($edit_task['description']) : ''; ?></textarea>
                    </div>
                    <button type="submit" class="btn"><?php echo $edit_task ? 'Modifier' : 'Créer'; ?> la tâche</button>
                    <?php if ($edit_task): ?>
                        <a href="?tab=create" class="btn btn-secondary">Annuler</a>
                    <?php endif; ?>
                </form>

            <!-- Liste des tâches -->
            <?php elseif ($tab === 'tasks'): ?>
                <h2>Liste de toutes les tâches</h2>
                <?php if (empty($tasks)): ?>
                    <p>Aucune tâche créée pour le moment.</p>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Titre</th>
                                <th>Description</th>
                                <th>Créée par</th>
                                <th>Date de création</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tasks as $task): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($task['title']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($task['description'], 0, 50)); ?><?php echo strlen($task['description']) > 50 ? '...' : ''; ?></td>
                                    <td><?php echo htmlspecialchars($task['username']); ?></td>
                                    <td><?php echo htmlspecialchars($task['created_at']); ?></td>
                                    <td>
                                        <a href="?tab=create&edit_task=<?php echo $task['id']; ?>" class="btn btn-secondary" style="font-size: 12px; padding: 5px 10px;">Modifier</a>
                                        <a href="?delete_task=<?php echo $task['id']; ?>" class="btn btn-danger" style="font-size: 12px; padding: 5px 10px;" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette tâche?');">Supprimer</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

            <!-- Créer un utilisateur -->
            <?php elseif ($tab === 'create_user'): ?>
                <h2><?php echo $edit_user ? 'Modifier l\'utilisateur' : 'Créer un nouvel utilisateur'; ?></h2>
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_user ? 'update_user' : 'create_user'; ?>">
                    <?php if ($edit_user): ?>
                        <input type="hidden" name="user_id" value="<?php echo $edit_user['id']; ?>">
                    <?php endif; ?>
                    <div class="form-group">
                        <label for="username">Nom d'utilisateur:</label>
                        <input type="text" id="username" name="username" value="<?php echo $edit_user ? htmlspecialchars($edit_user['username']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Mot de passe <?php echo $edit_user ? '(laisser vide pour ne pas modifier)' : ''; ?>:</label>
                        <input type="password" id="password" name="password" <?php echo $edit_user ? '' : 'required'; ?>>
                    </div>
                    <div class="form-group">
                        <label for="role">Rôle:</label>
                        <select id="role" name="role" required>
                            <option value="user" <?php echo ($edit_user && $edit_user['role'] === 'user') ? 'selected' : ''; ?>>Utilisateur</option>
                            <option value="admin" <?php echo ($edit_user && $edit_user['role'] === 'admin') ? 'selected' : ''; ?>>Administrateur</option>
                        </select>
                    </div>
                    <button type="submit" class="btn"><?php echo $edit_user ? 'Modifier' : 'Créer'; ?> l'utilisateur</button>
                    <?php if ($edit_user): ?>
                        <a href="?tab=create_user" class="btn btn-secondary">Annuler</a>
                    <?php endif; ?>
                </form>

            <!-- Liste des utilisateurs -->
            <?php else: ?>
                <h2>Liste de tous les utilisateurs</h2>
                <?php if (empty($users)): ?>
                    <p>Aucun utilisateur trouvé.</p>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nom d'utilisateur</th>
                                <th>Rôle</th>
                                <th>Date d'inscription</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $user['role'] === 'admin' ? 'badge-admin' : 'badge-user'; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>

                                    <td><?php echo htmlspecialchars($user['created_at']); ?></td>
                                    <td>
                                        <a href="?tab=create_user&edit_user=<?php echo $user['id']; ?>" class="btn btn-secondary" style="font-size: 12px; padding: 5px 10px;">Modifier</a>
                                        <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                            <a href="?delete_user=<?php echo $user['id']; ?>" class="btn btn-danger" style="font-size: 12px; padding: 5px 10px;" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur?');">Supprimer</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
