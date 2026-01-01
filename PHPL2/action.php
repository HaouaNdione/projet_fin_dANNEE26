<?php
session_start();
require_once 'dbh.php';

$db = Database::getInstance();
$pdo = $db->getConnection();

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'add':
        $description = trim($_POST['description'] ?? '');
        if (!empty($description)) {
            $stmt = $pdo->prepare("INSERT INTO tasks (description) VALUES (?)");
            $stmt->execute([$description]);
            $_SESSION['message'] = "Tâche ajoutée avec succès";
        }
        break;
        
    case 'update':
        $id = $_POST['id'] ?? 0;
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'pending';
        
        if ($id && !empty($description)) {
            $stmt = $pdo->prepare("UPDATE tasks SET description = ?, status = ? WHERE id = ?");
            $stmt->execute([$description, $status, $id]);
            $_SESSION['message'] = "Tâche modifiée avec succès";
        }
        break;
        
    case 'delete':
        $id = $_POST['id'] ?? 0;
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['message'] = "Tâche supprimée avec succès";
        }
        break;
        
    case 'toggle':
        $id = $_POST['id'] ?? 0;
        if ($id) {
            $stmt = $pdo->prepare("UPDATE tasks SET status = CASE WHEN status = 'pending' THEN 'completed' ELSE 'pending' END WHERE id = ?");
            $stmt->execute([$id]);
        }
        break;
}

header("Location: index.php");
exit();
?>