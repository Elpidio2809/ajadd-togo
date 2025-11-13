<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('HTTP/1.1 403 Forbidden');
    exit;
}

include '../config/database.php';

$id = $_GET['id'] ?? 0;

if ($id > 0) {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT * FROM contacts WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    
    $message = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($message) {
        echo json_encode(['success' => true, 'message' => $message]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Message non trouvé']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'ID invalide']);
}
?>