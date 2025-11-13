<?php
// newsletter-subscribe.php
session_start();
header('Content-Type: application/json');

// Inclure le fichier de configuration
include 'config.php';

// Fonction pour envoyer l'email de confirmation
function envoyerEmailConfirmation($email) {
    $sujet = "🎉 Bienvenue à la newsletter AJADD !";
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { background: linear-gradient(45deg, #3498db, #27ae60); color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; background: #f9f9f9; }
            .footer { background: #333; color: white; padding: 10px; text-align: center; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h2>Association de la Jeunesse en Action pour le Développement Durable</h2>
        </div>
        <div class='content'>
            <h3>Cher(e) abonné(e),</h3>
            <p>Vous venez de vous abonner à notre newsletter avec l'adresse : <strong>$email</strong></p>
            <p>🎯 <strong>Vous recevrez désormais :</strong></p>
            <ul>
                <li>Nos dernières actualités et événements</li>
                <li>Les projets en cours et résultats</li>
                <li>Les opportunités de bénévolat</li>
                <li>Les rapports d'impact de nos actions</li>
            </ul>
            <p>Merci de soutenir notre mission pour le développement durable au Togo !</p>
        </div>
        <div class='footer'>
            <p>AJADD - Ensemble pour un avenir meilleur</p>
            <p>Contact: contact@ajadd.tg | +228 XX XX XX XX</p>
        </div>
    </body>
    </html>
    ";
    
    // Headers pour l'email HTML
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: AJADD Newsletter <newsletter@ajadd.tg>" . "\r\n";
    $headers .= "Reply-To: contact@ajadd.tg" . "\r\n";
    
    return mail($email, $sujet, $message, $headers);
}

// Vérifier si le formulaire a été soumis
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['email'])) {
    
    // Récupérer et nettoyer l'email
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    
    // Valider l'email
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        
        // Vérifier si l'email existe déjà
        $checkQuery = "SELECT id FROM newsletter_subscribers WHERE email = ?";
        $stmt = $conn->prepare($checkQuery);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            echo json_encode([
                'success' => false,
                'message' => '❌ Cet email est déjà inscrit à notre newsletter.'
            ]);
        } else {
            // Insérer le nouvel email
            $insertQuery = "INSERT INTO newsletter_subscribers (email, subscribed_at) VALUES (?, NOW())";
            $stmt = $conn->prepare($insertQuery);
            $stmt->bind_param("s", $email);
            
            if ($stmt->execute()) {
                // Envoyer l'email de confirmation
                $emailEnvoye = envoyerEmailConfirmation($email);
                
                $message = $emailEnvoye 
                    ? '✅ Merci ! Vous êtes inscrit. Un email de confirmation vous a été envoyé.'
                    : '✅ Merci ! Vous êtes inscrit à notre newsletter.';
                
                echo json_encode([
                    'success' => true,
                    'message' => $message
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => '❌ Une erreur s\'est produite. Veuillez réessayer.'
                ]);
            }
        }
        
        $stmt->close();
    } else {
        echo json_encode([
            'success' => false,
            'message' => '❌ Veuillez entrer une adresse email valide.'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => '❌ Requête invalide.'
    ]);
}

$conn->close();
?>