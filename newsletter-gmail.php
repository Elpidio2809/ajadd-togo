<?php
// newsletter-gmail.php - PHPMailer avec debug
session_start();
header('Content-Type: application/json');

// Chemin correct pour PHPMailer
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['email'])) {
    
    $email = trim($_POST['email']);
    $prenom = isset($_POST['prenom']) ? trim($_POST['prenom']) : '';
    
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        
        $mail = new PHPMailer(true);
        
        try {
            // Configuration SMTP
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'follytempel2@gmail.com';
            $mail->Password = 'sqql knen ozgq tgcj'; // À remplacer!
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            $mail->SMTPDebug = 2; // Mode debug
            $mail->Debugoutput = 'html';
            
            // Expéditeur et destinataire
            $mail->setFrom('follytempel2@gmail.com', 'AJADD Newsletter');
            $mail->addAddress($email, $prenom);
            $mail->addReplyTo('follytempel2@gmail.com', 'AJADD');
            
            // Contenu
            $mail->isHTML(true);
            $mail->Subject = '🎉 Bienvenue a la newsletter AJADD';
            
            $salutation = $prenom ? "Cher(e) $prenom" : "Cher(e) abonne(e)";
            
            $mail->Body = "
            <h2>Bienvenue chez AJADD !</h2>
            <p><strong>$salutation,</strong></p>
            <p>Merci de vous etre abonne a notre newsletter.</p>
            <p>Vous recevrez nos actualites et evenements.</p>
            <p><strong>L'equipe AJADD</strong></p>
            ";
            
            $mail->AltBody = "Bonjour $prenom! Bienvenue a la newsletter AJADD.";
            
            // Envoyer
            if($mail->send()) {
                // Sauvegarder
                $data = ['prenom' => $prenom, 'email' => $email, 'date' => date('Y-m-d H:i:s')];
                file_put_contents('abonnes.txt', json_encode($data) . "\n", FILE_APPEND);
                
                echo json_encode([
                    'success' => true,
                    'message' => '✅ Email envoye avec succes!'
                ]);
            }
            
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => "❌ Erreur PHPMailer: " . $e->getMessage()
            ]);
        }
        
    } else {
        echo json_encode(['success' => false, 'message' => '❌ Email invalide']);
    }
} else {
    echo json_encode(['success' => false, 'message' => '❌ Requete invalide']);
}
?>