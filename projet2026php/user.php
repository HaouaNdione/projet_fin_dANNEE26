<?php
include 'config.php';

// Vérifier si connecté et que c'est un user
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: login.php');
    exit();
}

$message = '';

// Traiter l'ajout de tâche
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['task_id'])) {
    $task_id = (int)$_POST['task_id'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO task_selections (user_id, task_id) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], $task_id]);
        $message = 'Tâche sélectionnée avec succès!';
    } catch (PDOException $e) {
        $message = 'Vous avez déjà sélectionné cette tâche!';
    }
}

// Récupérer les tâches disponibles
$tasks = $pdo->query("SELECT id, title, description, created_at FROM tasks ORDER BY created_at DESC")->fetchAll();

// Récupérer les tâches sélectionnées par l'utilisateur
$selected_stmt = $pdo->prepare("SELECT task_id FROM task_selections WHERE user_id = ?");
$selected_stmt->execute([$_SESSION['user_id']]);
$selected_tasks = $selected_stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Tâches</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; }
        .container { max-width: 900px; margin: 50px auto; padding: 20px; }
        header { background: #333; color: white; padding: 20px; text-align: center; margin-bottom: 20px; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .btn { padding: 10px 15px; background: #007bff; color: white; text-decoration: none; border: none; cursor: pointer; border-radius: 5px; }
        .btn:hover { background: #0056b3; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        .message { padding: 15px; background: #d4edda; color: #155724; border-radius: 5px; margin-bottom: 20px; }
        .tasks-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        .task-card { background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .task-card h3 { margin-bottom: 10px; color: #333; }
        .task-card p { color: #666; margin-bottom: 15px; }
        .task-card small { color: #999; }
        .selected { border: 2px solid #28a745; background: #f0f9ff; }
        .selected .status { color: #28a745; font-weight: bold; }
    </style>
</head>
<body>
    <header>
        <h1>Mes Tâches</h1>
    </header>
    <div class="container">
        <div class="top-bar">
            <strong>Connecté: <?php echo htmlspecialchars($_SESSION['username']); ?></strong>
            <a href="logout.php" class="btn btn-danger">Déconnexion</a>
        </div>

        <?php if ($message): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <h2>Tâches disponibles</h2>
        <?php if (empty($tasks)): ?>
            <p>Aucune tâche disponible pour le moment.</p>
        <?php else: ?>
            <div class="tasks-grid">
                <?php foreach ($tasks as $task): ?>
                    <div class="task-card <?php echo in_array($task['id'], $selected_tasks) ? 'selected' : ''; ?>">
                        <h3><?php echo htmlspecialchars($task['title']); ?></h3>
                        <p><?php echo htmlspecialchars($task['description']); ?></p>
                        <small>Créée le: <?php echo htmlspecialchars($task['created_at']); ?></small>
                        
                        <?php if (in_array($task['id'], $selected_tasks)): ?>
                            <p class="status">✓ Sélectionnée</p>
                        <?php else: ?>
                            <form method="POST" style="margin-top: 15px;">
                                <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                <button type="submit" class="btn btn-success">Sélectionner</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
///
<?php 
include 'config.php'; 
// Vérifier si connecté et que c'est un user
 if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
     header('Location: login.php'); 
    exit(); }
     $message = ''; 
     // Traiter l'ajout de tâche
      if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['task_id']))
         {
         $task_id = (int)$_POST['task_id'];
try { $stmt = $pdo->prepare("INSERT INTO task_selections (user_id, task_id) VALUES (?, ?)");
          $stmt->execute([$_SESSION['user_id'], $task_id]); 
          $message = 'Tâche sélectionnée avec succès!';
     
    }
     catch (PDOException $e)
      {
         $message = 'Vous avez déjà sélectionné cette tâche!'; 
      }
          } 
// Récupérer les tâches disponibles
$tasks = $pdo->query("SELECT id, title, description, created_at FROM tasks ORDER BY created_at DESC")->fetchAll(); 
           // Récupérer les tâches sélectionnées par l'utilisateur
 $selected_stmt = $pdo->prepare("SELECT task_id FROM task_selections WHERE user_id = ?"); $selected_stmt->execute([$_SESSION['user_id']]); $selected_tasks = $selected_stmt->fetchAll(PDO::FETCH_COLUMN); 
 ?>
  <!DOCTYPE html> 
  <html lang="fr">
<head> 
<meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0"> 
 <title>Mes Tâches</title> 
   <style> 
    * { margin: 0; padding: 0; box-sizing: border-box; 
    } body { font-family: Arial, sans-serif; background: #f4f4f4;
    } .container { max-width: 900px; margin: 50px auto; padding: 20px;
    } header { background: #333; color: white; padding: 20px; text-align: center; margin-bottom: 20px;
    } .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;
    } .btn { padding: 10px 15px; background: #007bff; color: white; text-decoration: none; border: none; cursor: pointer; border-radius: 5px; 
    } .btn:hover { background: #0056b3;
    } .btn-danger { background: #dc3545; } .btn-danger:hover { background: #c82333; } .btn-success { background: #28a745; 
    } .btn-success:hover { background: #218838; } .message { padding: 15px; background: #d4edda; color: #155724; border-radius: 5px; margin-bottom: 20px;
    } .tasks-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; } .task-card { background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); 
    } .task-card h3 { margin-bottom: 10px; color: #333; } .task-card p { color: #666; margin-bottom: 15px; } .task-card small { color: #999; 
    } .selected { border: 2px solid #28a745; background: #f0f9ff;
    }.selected .status { color: #28a745; font-weight: bold;
    }
   </style>
</head> 
<body> 
<header>
         <h1>Mes Tâches</h1> 
</header> <div class="container"> <div class="top-bar"> <strong>Connecté: 
    <?php 
    echo htmlspecialchars($_SESSION['username']); 
    ?>
    </strong> <a href="logout.php" class="btn btn-danger">Déconnexion</a> </div> <?php if ($message): ?> <div class="message"><?php echo htmlspecialchars($message); ?></div> <?php endif; ?> <h2>Tâches disponibles</h2> <?php if (empty($tasks)): ?> <p>Aucune tâche disponible pour le moment.</p> <?php else: ?> <div class="tasks-grid"> <?php foreach ($tasks as $task): ?> <div class="task-card <?php echo in_array($task['id'], $selected_tasks) ? 'selected' : ''; ?>"> <h3><?php echo htmlspecialchars($task['title']); ?></h3> <p><?php echo htmlspecialchars($task['description']); ?></p> <small>Créée le: <?php echo htmlspecialchars($task['created_at']); ?></small> <?php if (in_array($task['id'], $selected_tasks)): ?> <p class="status">✓ Sélectionnée</p> <?php else: ?> <form method="POST" style="margin-top: 15px;"> <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>"> <button type="submit" class="btn btn-success">Sélectionner</button> </form> <?php endif; ?> </div> <?php endforeach; ?> </div> <?php endif; ?> </div> </body> </html>