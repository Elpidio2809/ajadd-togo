<?php
session_start();

// Sécurité basique - À AMÉLIORER en production
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

include '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Traitement des actions
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;

if ($action === 'delete' && $id > 0) {
    $query = "DELETE FROM contacts WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    if ($stmt->execute()) {
        $_SESSION['message'] = "Message supprimé avec succès!";
    } else {
        $_SESSION['error'] = "Erreur lors de la suppression!";
    }
    header('Location: contacts.php');
    exit;
}

if ($action === 'update_status' && $id > 0) {
    $new_status = $_GET['status'] ?? 'read';
    $query = "UPDATE contacts SET status = :status WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':status', $new_status);
    $stmt->bindParam(':id', $id);
    if ($stmt->execute()) {
        $_SESSION['message'] = "Statut mis à jour!";
    }
    header('Location: contacts.php');
    exit;
}

// Récupération des messages
$query = "SELECT * FROM contacts ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin Contacts - AJADD</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Améliorations Mobile */
@media (max-width: 768px) {
    .container-fluid {
        padding: 0 10px;
    }
    
    .card-body {
        padding: 15px;
    }
    
    /* Statistiques en grille 2x2 */
    .row.mb-4 .col-md-3 {
        margin-bottom: 15px;
    }
    
    /* Table responsive */
    .table-responsive {
        font-size: 0.85rem;
    }
    
    .table-responsive th,
    .table-responsive td {
        padding: 8px 4px;
    }
    
    /* Boutons adaptés */
    .btn-group-sm .btn {
        padding: 4px 8px;
        font-size: 0.8rem;
    }
    
    /* Popup mobile */
    .message-popup {
        width: 95%;
        padding: 15px;
        max-height: 90vh;
    }
    
    /* Barre de recherche empilée */
    #searchForm .row.g-3 .col-md-4,
    #searchForm .row.g-3 .col-md-3,
    #searchForm .row.g-3 .col-md-2 {
        margin-bottom: 10px;
    }
}

/* Améliorations générales */
.btn-group-sm {
    flex-wrap: wrap;
    gap: 2px;
}

/* Badges responsives */
.badge {
    font-size: 0.75em;
    white-space: nowrap;
}

/* Table hover amélioré */
.table-hover tbody tr {
    transition: all 0.2s ease;
}

/* Loading states */
.btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* Animations */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.table tbody tr {
    animation: fadeIn 0.3s ease;
}
        .message-popup {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.3);
            z-index: 1000;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 999;
        }
        .table-hover tbody tr:hover {
            background-color: rgba(0,0,0,0.075);
        }
    </style>
    <script>
        // Améliorations Mobile
document.addEventListener('DOMContentLoaded', function() {
    // Détection mobile
    const isMobile = window.innerWidth <= 768;
    
    if (isMobile) {
        // Optimisations pour mobile
        document.body.classList.add('mobile-device');
        
        // Empêcher le zoom sur les inputs
        document.addEventListener('touchstart', function() {}, {passive: true});
    }
    
    // Loading states pour les boutons
    document.querySelectorAll('a.btn, button').forEach(btn => {
        btn.addEventListener('click', function() {
            if (this.getAttribute('href') && !this.classList.contains('dropdown-toggle')) {
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                this.disabled = true;
            }
        });
    });
    
    // Auto-focus sur la recherche
    const searchInput = document.querySelector('input[name="search"]');
    if (searchInput && !searchInput.value) {
        setTimeout(() => searchInput.focus(), 300);
    }
});

// Confirmation améliorée pour mobile
function confirmDelete(id, name) {
    const message = `Supprimer le message de "${name}" ?`;
    
    if (window.innerWidth <= 768) {
        // Interface mobile-friendly
        if (confirm(message + '\n\n✅ OUI\n❌ ANNULER')) {
            window.location.href = `contacts.php?action=delete&id=${id}`;
        }
    } else {
        if (confirm(message)) {
            window.location.href = `contacts.php?action=delete&id=${id}`;
        }
    }
}
    </script>
</head>
<body>
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>
                        <i class="fas fa-envelope me-2"></i>
                        Messages de Contact
                        <span class="badge bg-primary"><?= count($contacts) ?></span>
                    </h2>
                    <div>
                        <a href="contacts.php" class="btn btn-outline-primary">
                            <i class="fas fa-sync-alt"></i> Actualiser
                        </a>
                        <a href="logout.php" class="btn btn-outline-danger">
                            <i class="fas fa-sign-out-alt"></i> Déconnexion
                        </a>
                    </div>
                </div>

                <!-- Messages d'alerte -->
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= $_SESSION['message'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['message']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= $_SESSION['error'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <!-- Tableau des messages -->
                <div class="card">
                    <div class="card-body">
                        <?php if (count($contacts) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-striped">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>ID</th>
                                            <th>Nom & Prénom</th>
                                            <th>Email</th>
                                            <th>Téléphone</th>
                                            <th>Sujet</th>
                                            <th>Date</th>
                                            <th>Statut</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($contacts as $contact): ?>
                                        <tr>
                                            <td><strong>#<?= $contact['id'] ?></strong></td>
                                            <td>
                                                <strong><?= htmlspecialchars($contact['first_name'] . ' ' . $contact['last_name']) ?></strong>
                                                <?php if ($contact['newsletter']): ?>
                                                    <br><small class="text-success"><i class="fas fa-newspaper"></i> Newsletter</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="mailto:<?= htmlspecialchars($contact['email']) ?>">
                                                    <?= htmlspecialchars($contact['email']) ?>
                                                </a>
                                            </td>
                                            <td>
                                                <?php if (!empty($contact['phone'])): ?>
                                                    <a href="tel:<?= htmlspecialchars($contact['phone']) ?>">
                                                        <?= htmlspecialchars($contact['phone']) ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?= htmlspecialchars($contact['subject']) ?></span>
                                            </td>
                                            <td>
                                                <small><?= date('d/m/Y H:i', strtotime($contact['created_at'])) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= 
                                                    $contact['status'] == 'new' ? 'warning' : 
                                                    ($contact['status'] == 'read' ? 'info' : 'success')
                                                ?>">
                                                    <?= $contact['status'] == 'new' ? 'Nouveau' : 
                                                         ($contact['status'] == 'read' ? 'Lu' : 'Répondu') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-primary" onclick="viewMessage(<?= $contact['id'] ?>)"
                                                            title="Voir le message">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-info dropdown-toggle" data-bs-toggle="dropdown"
                                                                title="Changer le statut">
                                                            <i class="fas fa-flag"></i>
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li><a class="dropdown-item" href="contacts.php?action=update_status&id=<?= $contact['id'] ?>&status=new">
                                                                <i class="fas fa-circle text-warning"></i> Nouveau
                                                            </a></li>
                                                            <li><a class="dropdown-item" href="contacts.php?action=update_status&id=<?= $contact['id'] ?>&status=read">
                                                                <i class="fas fa-circle text-info"></i> Lu
                                                            </a></li>
                                                            <li><a class="dropdown-item" href="contacts.php?action=update_status&id=<?= $contact['id'] ?>&status=replied">
                                                                <i class="fas fa-circle text-success"></i> Répondu
                                                            </a></li>
                                                        </ul>
                                                    </div>
                                                    
                                                    <button class="btn btn-danger" onclick="confirmDelete(<?= $contact['id'] ?>, '<?= htmlspecialchars($contact['first_name'] . ' ' . $contact['last_name']) ?>')"
                                                            title="Supprimer">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <h4 class="text-muted">Aucun message</h4>
                                <p class="text-muted">Les messages apparaîtront ici.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Popup de visualisation -->
    <div class="overlay" id="messageOverlay" onclick="closeMessage()"></div>
    <div class="message-popup" id="messagePopup">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4>Détails du message</h4>
            <button type="button" class="btn-close" onclick="closeMessage()"></button>
        </div>
        <div id="messageContent">
            <!-- Contenu chargé dynamiquement -->
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function viewMessage(id) {
        fetch(`get-message.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const message = data.message;
                    const content = `
                        <div class="mb-3">
                            <strong>De :</strong> ${message.first_name} ${message.last_name}<br>
                            <strong>Email :</strong> <a href="mailto:${message.email}">${message.email}</a><br>
                            <strong>Téléphone :</strong> ${message.phone || 'Non renseigné'}<br>
                            <strong>Sujet :</strong> <span class="badge bg-primary">${message.subject}</span><br>
                            <strong>Date :</strong> ${new Date(message.created_at).toLocaleString('fr-FR')}<br>
                            <strong>Newsletter :</strong> ${message.newsletter ? '✅ Oui' : '❌ Non'}
                        </div>
                        <div class="border-top pt-3">
                            <strong>Message :</strong>
                            <div class="mt-2 p-3 bg-light rounded">
                                ${message.message.replace(/\n/g, '<br>')}
                            </div>
                        </div>
                        <div class="mt-3 text-end">
                            <a href="mailto:${message.email}?subject=RE: ${message.subject}" class="btn btn-success">
                                <i class="fas fa-reply"></i> Répondre
                            </a>
                            <button class="btn btn-secondary" onclick="closeMessage()">Fermer</button>
                        </div>
                    `;
                    document.getElementById('messageContent').innerHTML = content;
                    document.getElementById('messagePopup').style.display = 'block';
                    document.getElementById('messageOverlay').style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur lors du chargement du message');
            });
    }

    function closeMessage() {
        document.getElementById('messagePopup').style.display = 'none';
        document.getElementById('messageOverlay').style.display = 'none';
    }

    function confirmDelete(id, name) {
        if (confirm(`Supprimer le message de "${name}" ?`)) {
            window.location.href = `contacts.php?action=delete&id=${id}`;
        }
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeMessage();
    });
    </script>
    <!-- Section Statistiques -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?= count($contacts) ?></h4>
                        <small>Total Messages</small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-inbox fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-warning text-dark">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?= array_reduce($contacts, function($carry, $item) { 
                            return $carry + ($item['status'] == 'new' ? 1 : 0); 
                        }, 0) ?></h4>
                        <small>Nouveaux</small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-circle fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?= array_reduce($contacts, function($carry, $item) { 
                            return $carry + ($item['status'] == 'replied' ? 1 : 0); 
                        }, 0) ?></h4>
                        <small>Répondu</small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-check fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?= array_reduce($contacts, function($carry, $item) { 
                            return $carry + ($item['newsletter'] ? 1 : 0); 
                        }, 0) ?></h4>
                        <small>Newsletter</small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-newspaper fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Barre de recherche et filtres -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" id="searchForm">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Recherche</label>
                    <input type="text" name="search" class="form-control" 
                           placeholder="Nom, email, message..." 
                           value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Statut</label>
                    <select name="status" class="form-select">
                        <option value="">Tous les statuts</option>
                        <option value="new" <?= ($_GET['status'] ?? '') == 'new' ? 'selected' : '' ?>>Nouveaux</option>
                        <option value="read" <?= ($_GET['status'] ?? '') == 'read' ? 'selected' : '' ?>>Lus</option>
                        <option value="replied" <?= ($_GET['status'] ?? '') == 'replied' ? 'selected' : '' ?>>Répondu</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sujet</label>
                    <select name="subject" class="form-select">
                        <option value="">Tous les sujets</option>
                        <option value="adhesion" <?= ($_GET['subject'] ?? '') == 'adhesion' ? 'selected' : '' ?>>Adhésion</option>
                        <option value="partenariat" <?= ($_GET['subject'] ?? '') == 'partenariat' ? 'selected' : '' ?>>Partenariat</option>
                        <option value="don" <?= ($_GET['subject'] ?? '') == 'don' ? 'selected' : '' ?>>Don</option>
                        <option value="volontariat" <?= ($_GET['subject'] ?? '') == 'volontariat' ? 'selected' : '' ?>>Volontariat</option>
                        <option value="information" <?= ($_GET['subject'] ?? '') == 'information' ? 'selected' : '' ?>>Information</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">&nbsp;</label>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filtrer
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
</body>
</html>