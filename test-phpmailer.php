<?php
// test-phpmailer.php
echo "<h1>Test PHPMailer</h1>";

require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

try {
    $mail = new PHPMailer(true);
    echo "<p>✅ PHPMailer chargé avec succès</p>";
    
    // Test configuration
    $mail->isSMTP();
    $mail->Host = 'localhost';
    $mail->SMTPAuth = false;
    $mail->Port = 25;
    
    echo "<p>✅ Configuration SMTP OK</p>";
    
} catch (Exception $e) {
    echo "<p>❌ Erreur PHPMailer: " . $e->getMessage() . "</p>";
}

echo "<p><a href='newsletter-smtp-simple.php'>Tester l'envoi</a></p>";
?>