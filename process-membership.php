<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Fichier de log
file_put_contents('simple_log.txt', date('Y-m-d H:i:s') . " - Début\n", FILE_APPEND);

$response = ['success' => false, 'message' => ''];

try {
    // Vérifier méthode
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Méthode non autorisée");
    }

    file_put_contents('simple_log.txt', "Méthode POST OK\n", FILE_APPEND);

    // Inclure config
    include 'config/database.php';
    file_put_contents('simple_log.txt', "Config incluse\n", FILE_APPEND);

    // Connexion
    $database = new Database();
    $db = $database->getConnection();
    file_put_contents('simple_log.txt', "Connexion DB OK\n", FILE_APPEND);

    // Données simples
    $firstName = $_POST['firstName'] ?? 'Test';
    $lastName = $_POST['lastName'] ?? 'User';
    $email = $_POST['email'] ?? 'test@test.com';

    file_put_contents('simple_log.txt', "Données: $firstName, $lastName, $email\n", FILE_APPEND);

    // Insertion SIMPLE
    $sql = "INSERT INTO membres (first_name, last_name, email, phone, birth_date, profession, address, membership_type, motivation) 
            VALUES (?, ?, ?, '0000000000', '2000-01-01', 'Test', 'Test', 'actif', 'Test')";
    
    $stmt = $db->prepare($sql);
    file_put_contents('simple_log.txt', "Requête préparée\n", FILE_APPEND);

    if ($stmt->execute([$firstName, $lastName, $email])) {
        $id = $db->lastInsertId();
        file_put_contents('simple_log.txt', "✅ INSERTION RÉUSSIE - ID: $id\n", FILE_APPEND);
        
        $response['success'] = true;
        $response['message'] = "Candidature enregistrée! ID: $id";
    } else {
        $error = $stmt->errorInfo();
        file_put_contents('simple_log.txt', "❌ ERREUR: " . $error[2] . "\n", FILE_APPEND);
        throw new Exception("Erreur DB");
    }

} catch (Exception $e) {
    file_put_contents('simple_log.txt', "❌ EXCEPTION: " . $e->getMessage() . "\n", FILE_APPEND);
    $response['message'] = "Erreur: " . $e->getMessage();
}

file_put_contents('simple_log.txt', "Réponse: " . json_encode($response) . "\n\n", FILE_APPEND);
echo json_encode($response);
?>