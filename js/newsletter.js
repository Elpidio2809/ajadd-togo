// newsletter.js - Gestion de la newsletter
document.addEventListener('DOMContentLoaded', function() {
    const newsletterForm = document.getElementById('newsletterForm');
    const newsletterMessage = document.getElementById('newsletterMessage');
    
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const email = document.getElementById('newsletterEmail').value;
            const submitBtn = document.getElementById('submitBtn');
            
            // Désactiver le bouton pendant le traitement
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            // Vérifier si nous sommes en local sans serveur
            if (!window.location.protocol.includes('http')) {
                newsletterMessage.innerHTML = `
                    <div class="alert alert-warning">
                        ⚠️ Fonction newsletter disponible uniquement avec un serveur web.<br>
                        <small>Utilisez XAMPP/WAMP ou hébergez le site pour activer cette fonctionnalité.</small>
                    </div>
                `;
                newsletterMessage.style.display = 'block';
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i>';
                return;
            }
            
            // Envoyer la requête AJAX
            const formData = new FormData();
            formData.append('email', email);
            
            fetch('newsletter-subscribe.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                // Afficher le message
                newsletterMessage.innerHTML = `
                    <div class="alert ${data.success ? 'alert-success' : 'alert-danger'}">
                        ${data.message}
                    </div>
                `;
                newsletterMessage.style.display = 'block';
                
                // Réinitialiser le formulaire si succès
                if (data.success) {
                    newsletterForm.reset();
                }
            })
            .catch(error => {
                newsletterMessage.innerHTML = `
                    <div class="alert alert-danger">
                        ❌ Erreur de connexion. Vérifiez votre connexion internet.
                    </div>
                `;
                newsletterMessage.style.display = 'block';
            })
            .finally(() => {
                // Réactiver le bouton
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i>';
                
                // Masquer le message après 5 secondes
                setTimeout(() => {
                    newsletterMessage.style.display = 'none';
                }, 5000);
            });
        });
    }
});