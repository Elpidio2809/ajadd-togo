<?php
// newsletter-phpmailer.php - VERSION AVEC GMAIL RÉEL
session_start();
header('Content-Type: application/json');

// Inclure PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['email'])) {
    
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $prenom = isset($_POST['prenom']) ? filter_var(trim($_POST['prenom']), FILTER_SANITIZE_STRING) : '';
    
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        
        $mail = new PHPMailer(true);
        
        try {
            // Configuration SMTP Gmail
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'follytempel2@gmail.com'; // VOTRE GMAIL
            $mail->Password = 'sqql knen ozgq tgcj'; // Le mot de passe de 16 caractères
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            
            // Expéditeur et destinataire
            $mail->setFrom('follytempel2@gmail.com', 'AJADD Togo');
            $mail->addAddress($email, $prenom);
            $mail->addReplyTo('follytempel2@gmail.com', 'AJADD Togo');
            
            // Contenu de l'email
            $mail->isHTML(true);
            $mail->Subject = '🎉 Bienvenue à la newsletter AJADD !';
            
            $salutation = $prenom ? "Cher(e) $prenom" : "Cher(e) abonné(e)";
            
            $mail->Body = "
            <!DOCTYPE html>
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f4f4f4; }
                    .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; }
                    .header { background: linear-gradient(45deg, #3498db, #27ae60); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                    .content { padding: 20px; line-height: 1.6; color: #333; }
                    .footer { background: #2c3e50; color: white; padding: 20px; text-align: center; border-radius: 0 0 10px 10px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h1>Association AJADD</h1>
                        <p>Jeunesse en Action pour le Développement Durable</p>
                    </div>
                    
                    <div class='content'>
                        <h2>Bienvenue parmi nous !</h2>
                        
                        <p><strong>$salutation,</strong></p>
                        
                        <p>Nous sommes ravis de vous accueillir dans notre communauté engagée pour le développement durable au Togo.</p>
                        
                        <p>🎯 <strong>Vous recevrez désormais :</strong></p>
                        <ul>
                            <li>Nos dernières actualités et événements</li>
                            <li>Les projets en cours et résultats</li>
                            <li>Les opportunités de bénévolat</li>
                            <li>Les rapports d'impact de nos actions</li>
                        </ul>
                        
                        <p>Merci de soutenir notre mission pour un avenir meilleur !</p>
                        
                        <div style='margin-top: 30px; padding-top: 20px; border-top: 2px solid #3498db;'>
                            <p>Avec toute notre reconnaissance,</p>
                            <p><strong>L'équipe AJADD</strong></p>
                            <p>Association de la Jeunesse en Action pour le Développement Durable</p>
                        </div>
                    </div>
                    
                    <div class='footer'>
                        <p>📧 contact@ajadd.tg | 📞 +228 XX XX XX XX</p>
                        <p>📍 Lomé, Togo</p>
                        <p>© " . date('Y') . " AJADD - Tous droits réservés</p>
                    </div>
                </div>
            </body>
            </html>
            ";
            
            $mail->AltBody = "Bonjour $prenom! Bienvenue à la newsletter AJADD. Vous recevrez nos actualités et événements.";
            
            // Envoyer l'email
            $mail->send();
            
            // Sauvegarder dans le fichier
            $data = [
                'prenom' => $prenom, 
                'email' => $email, 
                'date' => date('Y-m-d H:i:s')
            ];
            file_put_contents('abonnes.txt', json_encode($data) . "\n", FILE_APPEND);
            
            echo json_encode([
                'success' => true,
                'message' => '✅ Félicitations ! Email de bienvenue envoyé à ' . $email
            ]);
            
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => "❌ Erreur d'envoi: " . $mail->ErrorInfo
            ]);
        }
        
    } else {
        echo json_encode(['success' => false, 'message' => '❌ Email invalide']);
    }
} else {
    echo json_encode(['success' => false, 'message' => '❌ Requête invalide']);
}
?>