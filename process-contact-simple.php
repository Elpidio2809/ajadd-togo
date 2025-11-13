<?php
// Remplacer la requête simple par :
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$subject_filter = $_GET['subject'] ?? '';

$query = "SELECT * FROM contacts WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (first_name LIKE :search OR last_name LIKE :search OR email LIKE :search OR message LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($status_filter)) {
    $query .= " AND status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($subject_filter)) {
    $query .= " AND subject = :subject";
    $params[':subject'] = $subject_filter;
}

$query .= " ORDER BY created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Inclure la configuration email
include 'email-config.php';

function sendNewContactNotification($contactData) {
    $to = ADMIN_EMAIL;
    $subject = "📧 Nouveau message de contact - " . $contactData['subject'];
    
    $body = "
    🎯 NOUVEAU MESSAGE DE CONTACT
    
    👤 **Informations personnelles:**
    - Nom: {$contactData['first_name']} {$contactData['last_name']}
    - Email: {$contactData['email']}
    - Téléphone: " . ($contactData['phone'] ?: 'Non renseigné') . "
    
    📋 **Sujet:** {$contactData['subject']}
    
    💬 **Message:**
    {$contactData['message']}
    
    📊 **Autres informations:**
    - Newsletter: " . ($contactData['newsletter'] ? 'OUI' : 'NON') . "
    - Date: " . date('d/m/Y H:i') . "
    - IP: {$_SERVER['REMOTE_ADDR']}
    
    🔗 **Actions rapides:**
    - Répondre: mailto:{$contactData['email']}?subject=RE: {$contactData['subject']}
    - Voir dans l'admin: http://localhost/tg/admin/contacts.php
    
    ---
    Notification automatique - AJADD
    ";
    
    $headers = "From: " . SMTP_FROM . "\r\n";
    $headers .= "Reply-To: {$contactData['email']}\r\n";
    $headers .= "Content-Type: text/plain; charset=utf-8\r\n";
    
    return @mail($to, $subject, $body, $headers);
}

// Dans la partie succès de l'insertion, ajoutez :
if ($stmt->execute()) {
    // Envoyer la notification email
    $contactData = [
        'first_name' => $firstName,
        'last_name' => $lastName,
        'email' => $email,
        'phone' => $phone,
        'subject' => $subject,
        'message' => $message,
        'newsletter' => $newsletter
    ];
    
    sendNewContactNotification($contactData);
    
    $response['success'] = true;
    $response['message'] = "Votre message a été envoyé avec succès !";
    // ... reste du code
}
?>
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

session_start();

$response = ['success' => false, 'message' => ''];

// Protection honeypot simple
if (!empty($_POST['honeypot'])) {
    $response['message'] = "Message rejeté.";
    echo json_encode($response);
    exit;
}

// Limitation simple du taux
if (isset($_SESSION['last_contact_time']) && (time() - $_SESSION['last_contact_time']) < 30) {
    $response['message'] = "Veuillez patienter 30 secondes entre chaque message.";
    echo json_encode($response);
    exit;
}

try {
    include 'config/database.php';
    
    // Nettoyage des données
    $firstName = htmlspecialchars($_POST['firstName'] ?? '');
    $lastName = htmlspecialchars($_POST['lastName'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $phone = htmlspecialchars($_POST['phone'] ?? '');
    $subject = htmlspecialchars($_POST['subject'] ?? '');
    $message = htmlspecialchars($_POST['message'] ?? '');
    $newsletter = isset($_POST['newsletter']) ? 1 : 0;

    // Validation
    if (empty($firstName) || empty($lastName) || empty($email) || empty($subject) || empty($message)) {
        throw new Exception("Tous les champs obligatoires doivent être remplis.");
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception("Adresse email invalide.");
    }

    // Connexion et insertion
    $database = new Database();
    $db = $database->getConnection();

    $query = "INSERT INTO contacts (first_name, last_name, email, phone, subject, message, newsletter) 
              VALUES (:first_name, :last_name, :email, :phone, :subject, :message, :newsletter)";

    $stmt = $db->prepare($query);
    $stmt->bindParam(':first_name', $firstName);
    $stmt->bindParam(':last_name', $lastName);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':phone', $phone);
    $stmt->bindParam(':subject', $subject);
    $stmt->bindParam(':message', $message);
    $stmt->bindParam(':newsletter', $newsletter);

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = "Votre message a été envoyé avec succès !";
        $_SESSION['last_contact_time'] = time();
    } else {
        throw new Exception("Erreur lors de l'enregistrement.");
    }

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>