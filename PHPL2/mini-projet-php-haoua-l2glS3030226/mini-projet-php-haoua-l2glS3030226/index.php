<?php
$page_title = "Tableau de bord";
require_once 'config/db.php';

// Vérifier l'authentification (accessible à tous les rôles)
requireLogin();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';

// Récupérer les statistiques
try {
    // Nombre total d'utilisateurs
    $sql = "SELECT COUNT(*) as total FROM utilisateurs";
    $stmt = executeQuery($sql);
    $totalUsers = $stmt->fetchColumn();
    
    // Nombre d'administrateurs
    $sql = "SELECT COUNT(*) as total FROM utilisateurs WHERE role = 'admin'";
    $stmt = executeQuery($sql);
    $totalAdmins = $stmt->fetchColumn();
    
    // Nombre d'utilisateurs simples
    $sql = "SELECT COUNT(*) as total FROM utilisateurs WHERE role = 'simple_user'";
    $stmt = executeQuery($sql);
    $totalSimpleUsers = $stmt->fetchColumn();
    
    // Derniers utilisateurs ajoutés
    $sql = "SELECT prenom, nom, login, role, date_creation FROM utilisateurs ORDER BY date_creation DESC LIMIT 5";
    $stmt = executeQuery($sql);
    $recentUsers = $stmt->fetchAll();
    
} catch (Exception $e) {
    $totalUsers = 0;
    $totalAdmins = 0;
    $totalSimpleUsers = 0;
    $recentUsers = [];
}
?>

<div class="container-fluid px-4">
    <h1 class="mt-4"><i class="fas fa-tachometer-alt"></i> Tableau de bord</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item active">Tableau de bord</li>
    </ol>
    
    <!-- Cartes de statistiques -->
    <div class="row">
        <div class="col-xl-4 col-md-6">
            <div class="card bg-primary text-white mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 small">Total Utilisateurs</div>
                            <div class="h2"><?= $totalUsers ?></div>
                        </div>
                        <div>
                            <i class="fas fa-users fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="indexUser.php">Voir les détails</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="card bg-danger text-white mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 small">Administrateurs</div>
                            <div class="h2"><?= $totalAdmins ?></div>
                        </div>
                        <div>
                            <i class="fas fa-user-shield fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="indexUser.php">Gérer les admins</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="card bg-info text-white mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 small">Utilisateurs Simples</div>
                            <div class="h2"><?= $totalSimpleUsers ?></div>
                        </div>
                        <div>
                            <i class="fas fa-user fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="indexUser.php">Voir tous</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Graphique et activités récentes -->
    <div class="row">
        <div class="col-xl-6">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-chart-pie me-1"></i>
                    Répartition des utilisateurs
                </div>
                <div class="card-body">
                    <canvas id="userPieChart" width="100%" height="40"></canvas>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-user-clock me-1"></i>
                    Utilisateurs récemment ajoutés
                </div>
                <div class="card-body">
                    <?php if (empty($recentUsers)): ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-inbox fa-3x mb-3"></i>
                            <p>Aucun utilisateur récent</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recentUsers as $user): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1">
                                            <i class="fas fa-user-circle"></i>
                                            <?= htmlspecialchars($user['prenom']) ?> <?= htmlspecialchars($user['nom']) ?>
                                        </h6>
                                        <small class="text-muted">
                                            <?= date('d/m/Y H:i', strtotime($user['date_creation'])) ?>
                                        </small>
                                    </div>
                                    <p class="mb-1">
                                        <span class="badge bg-secondary">
                                            <i class="fas fa-at"></i> <?= htmlspecialchars($user['login']) ?>
                                        </span>
                                        <?php if ($user['role'] === 'admin'): ?>
                                            <span class="badge bg-danger">
                                                <i class="fas fa-user-shield"></i> Admin
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-info">
                                                <i class="fas fa-user"></i> Simple User
                                            </span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Informations système -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-info-circle me-1"></i>
            Informations système
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <strong><i class="fas fa-server"></i> Serveur:</strong><br>
                    <?= $_SERVER['SERVER_SOFTWARE'] ?? 'N/A' ?>
                </div>
                <div class="col-md-3">
                    <strong><i class="fab fa-php"></i> Version PHP:</strong><br>
                    <?= phpversion() ?>
                </div>
                <div class="col-md-3">
                    <strong><i class="fas fa-database"></i> Base de données:</strong><br>
                    MySQL <?= $pdo->getAttribute(PDO::ATTR_SERVER_VERSION) ?>
                </div>
                <div class="col-md-3">
                    <strong><i class="fas fa-calendar"></i> Date:</strong><br>
                    <?= date('d/m/Y H:i:s') ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.3.0/dist/chart.umd.js"></script>
<script>
// Graphique circulaire de répartition des utilisateurs
const ctx = document.getElementById('userPieChart');
new Chart(ctx, {
    type: 'pie',
    data: {
        labels: ['Administrateurs', 'Utilisateurs Simples'],
        datasets: [{
            label: 'Nombre',
            data: [<?= $totalAdmins ?>, <?= $totalSimpleUsers ?>],
            backgroundColor: [
                'rgba(220, 53, 69, 0.8)',
                'rgba(13, 202, 240, 0.8)'
            ],
            borderColor: [
                'rgba(220, 53, 69, 1)',
                'rgba(13, 202, 240, 1)'
            ],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom',
            },
            title: {
                display: true,
                text: 'Répartition par rôle'
            }
        }
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
