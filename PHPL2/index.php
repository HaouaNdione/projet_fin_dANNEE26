<?php
session_start();
require_once 'dbh.php';

$db = Database::getInstance();
$pdo = $db->getConnection();

// Récupérer les tâches
$query = $pdo->query("SELECT * FROM tasks ORDER BY created_at DESC");
$tasks = $query->fetchAll();

// Message de notification
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Tâches</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-4">
        <!-- En-tête -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h4 class="mb-0 text-center">GESTION DES TÂCHES</h4>
            </div>
            <div class="card-body">
                <!-- Notification -->
                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show mb-4">
                        <?= $message ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Formulaire d'ajout -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="POST" action="action.php">
                            <input type="hidden" name="action" value="add">
                            <div class="row g-2">
                                <div class="col-md-10">
                                    <input type="text" 
                                           name="description" 
                                           class="form-control" 
                                           placeholder="Saisissez une nouvelle tâche..."
                                           required>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary w-100">Ajouter</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Titre liste des tâches -->
                <h5 class="mb-3">Liste des tâches</h5>
                
                <!-- Cartes des tâches -->
                <div class="row">
                    <?php if (empty($tasks)): ?>
                        <div class="col-12">
                            <div class="card text-center">
                                <div class="card-body">
                                    <p class="text-muted mb-0">Aucune tâche pour le moment</p>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($tasks as $task): ?>
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-body">
                                        <!-- En-tête de la carte avec statut et actions -->
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <!-- Cercle de statut -->
                                            <form method="POST" action="action.php" class="d-inline">
                                                <input type="hidden" name="action" value="toggle">
                                                <input type="hidden" name="id" value="<?= $task['id'] ?>">
                                                <button type="submit" class="btn btn-link p-0 border-0 text-decoration-none">
                                                    <?php if ($task['status'] == 'completed'): ?>
                                                        <span class="badge bg-success rounded-circle p-2">
                                                            <span class="visually-hidden">Terminé</span>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary rounded-circle p-2">
                                                            <span class="visually-hidden">En attente</span>
                                                        </span>
                                                    <?php endif; ?>
                                                </button>
                                            </form>
                                            
                                            <!-- Boutons d'actions -->
                                            <div class="btn-group">
                                                <!-- Modifier -->
                                                <button type="button" 
                                                        class="btn btn-sm btn-outline-warning" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editModal"
                                                        onclick="loadEditForm(<?= $task['id'] ?>, '<?= htmlspecialchars(addslashes($task['description'])) ?>', '<?= $task['status'] ?>')">
                                                    Modifier
                                                </button>
                                                
                                                <!-- Supprimer -->
                                                <button type="button" 
                                                        class="btn btn-sm btn-outline-danger" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#deleteModal"
                                                        onclick="setDeleteId(<?= $task['id'] ?>)">
                                                    Supprimer
                                                </button>
                                            </div>
                                        </div>
                                        
                                        <!-- Description de la tâche -->
                                        <p class="card-text <?= $task['status'] == 'completed' ? 'text-decoration-line-through text-muted' : '' ?>">
                                            <?= htmlspecialchars($task['description']) ?>
                                        </p>
                                        
                                        <!-- Date de création -->
                                        <small class="text-muted">
                                            Créé le: <?= date('d/m/Y', strtotime($task['created_at'])) ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Cartes inférieures -->
        <div class="row mt-4">
            <div class="col-md-6 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <h6 class="card-title">Table 1</h6>
                        <p class="card-text text-muted mb-0">carte de table 2</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <h6 class="card-title">guest une table</h6>
                        <p class="card-text text-muted mb-0">sur le compte table</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Modification -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="action.php">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" id="editTaskId">
                    
                    <div class="modal-header">
                        <h5 class="modal-title">Modifier la tâche</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="editDescription" class="form-control" rows="3" required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Statut</label>
                            <select name="status" id="editStatus" class="form-select">
                                <option value="pending">En attente</option>
                                <option value="completed">Terminé</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Suppression -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="action.php">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="deleteTaskId">
                    
                    <div class="modal-header">
                        <h5 class="modal-title">Confirmation de suppression</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    
                    <div class="modal-body">
                        <p>Êtes-vous sûr de vouloir supprimer cette tâche ?</p>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-danger">Supprimer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function loadEditForm(id, description, status) {
            document.getElementById('editTaskId').value = id;
            document.getElementById('editDescription').value = description;
            document.getElementById('editStatus').value = status;
        }
        
        function setDeleteId(id) {
            document.getElementById('deleteTaskId').value = id;
        }
    </script>
</body>
</html>