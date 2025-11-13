<?php
session_start();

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
    $query = "DELETE FROM membres WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    if ($stmt->execute()) {
        $_SESSION['message'] = "Candidature supprimée avec succès!";
    } else {
        $_SESSION['error'] = "Erreur lors de la suppression!";
    }
    header('Location: membres.php');
    exit;
}

if ($action === 'update_status' && $id > 0) {
    $new_status = $_GET['status'] ?? 'pending';
    $query = "UPDATE membres SET status = :status WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':status', $new_status);
    $stmt->bindParam(':id', $id);
    if ($stmt->execute()) {
        $_SESSION['message'] = "Statut mis à jour!";
    }
    header('Location: membres.php');
    exit;
}

// Récupération des membres avec filtres
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$type_filter = $_GET['type'] ?? '';

$query = "SELECT * FROM membres WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (first_name LIKE :search OR last_name LIKE :search OR email LIKE :search OR profession LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($status_filter)) {
    $query .= " AND status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($type_filter)) {
    $query .= " AND membership_type = :type";
    $params[':type'] = $type_filter;
}

$query .= " ORDER BY created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$membres = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin Membres - AJADD</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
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
            max-width: 700px;
            width: 95%;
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
        .badge-pending { background-color: #ffc107; color: #000; }
        .badge-approved { background-color: #198754; color: #fff; }
        .badge-rejected { background-color: #dc3545; color: #fff; }
        .badge-actif { background-color: #0dcaf0; color: #000; }
        .badge-bienfaiteur { background-color: #6f42c1; color: #fff; }
        .badge-honneur { background-color: #fd7e14; color: #000; }
    </style>
</head>
<body>
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>
                        <i class="fas fa-users me-2"></i>
                        Candidatures Membres
                        <span class="badge bg-primary"><?= count($membres) ?></span>
                    </h2>
                    <div>
                        <a href="membres.php" class="btn btn-outline-primary">
                            <i class="fas fa-sync-alt"></i> Actualiser
                        </a>
                        <a href="contacts.php" class="btn btn-outline-secondary">
                            <i class="fas fa-envelope"></i> Messages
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

                <!-- Barre de recherche et filtres -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" id="searchForm">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Recherche</label>
                                    <input type="text" name="search" class="form-control" 
                                           placeholder="Nom, email, profession..." 
                                           value="<?= htmlspecialchars($search) ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Statut</label>
                                    <select name="status" class="form-select">
                                        <option value="">Tous les statuts</option>
                                        <option value="pending" <?= $status_filter == 'pending' ? 'selected' : '' ?>>En attente</option>
                                        <option value="approved" <?= $status_filter == 'approved' ? 'selected' : '' ?>>Approuvé</option>
                                        <option value="rejected" <?= $status_filter == 'rejected' ? 'selected' : '' ?>>Rejeté</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Type</label>
                                    <select name="type" class="form-select">
                                        <option value="">Tous les types</option>
                                        <option value="actif" <?= $type_filter == 'actif' ? 'selected' : '' ?>>Actif</option>
                                        <option value="bienfaiteur" <?= $type_filter == 'bienfaiteur' ? 'selected' : '' ?>>Bienfaiteur</option>
                                        <option value="honneur_info" <?= $type_filter == 'honneur_info' ? 'selected' : '' ?>>Honneur Info</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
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

                <!-- Tableau des membres -->
                <div class="card">
                    <div class="card-body">
                        <?php if (count($membres) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-striped">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>ID</th>
                                            <th>Nom & Prénom</th>
                                            <th>Email</th>
                                            <th>Téléphone</th>
                                            <th>Profession</th>
                                            <th>Type</th>
                                            <th>Date</th>
                                            <th>Statut</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($membres as $membre): ?>
                                        <tr>
                                            <td><strong>#<?= $membre['id'] ?></strong></td>
                                            <td>
                                                <strong><?= htmlspecialchars($membre['first_name'] . ' ' . $membre['last_name']) ?></strong>
                                                <?php if ($membre['newsletter']): ?>
                                                    <br><small class="text-success"><i class="fas fa-newspaper"></i> Newsletter</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="mailto:<?= htmlspecialchars($membre['email']) ?>">
                                                    <?= htmlspecialchars($membre['email']) ?>
                                                </a>
                                            </td>
                                            <td>
                                                <a href="tel:<?= htmlspecialchars($membre['phone']) ?>">
                                                    <?= htmlspecialchars($membre['phone']) ?>
                                                </a>
                                            </td>
                                            <td><?= htmlspecialchars($membre['profession']) ?></td>
                                            <td>
                                                <span class="badge badge-<?= $membre['membership_type'] ?>">
                                                    <?= $membre['membership_type'] == 'actif' ? 'Actif' : 
                                                         ($membre['membership_type'] == 'bienfaiteur' ? 'Bienfaiteur' : 'Honneur Info') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small><?= date('d/m/Y', strtotime($membre['created_at'])) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge badge-<?= $membre['status'] ?>">
                                                    <?= $membre['status'] == 'pending' ? 'En attente' : 
                                                         ($membre['status'] == 'approved' ? 'Approuvé' : 'Rejeté') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-primary" onclick="viewMember(<?= $membre['id'] ?>)"
                                                            title="Voir la candidature">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-info dropdown-toggle" data-bs-toggle="dropdown"
                                                                title="Changer le statut">
                                                            <i class="fas fa-flag"></i>
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li><a class="dropdown-item" href="membres.php?action=update_status&id=<?= $membre['id'] ?>&status=pending">
                                                                <i class="fas fa-clock text-warning"></i> En attente
                                                            </a></li>
                                                            <li><a class="dropdown-item" href="membres.php?action=update_status&id=<?= $membre['id'] ?>&status=approved">
                                                                <i class="fas fa-check text-success"></i> Approuvé
                                                            </a></li>
                                                            <li><a class="dropdown-item" href="membres.php?action=update_status&id=<?= $membre['id'] ?>&status=rejected">
                                                                <i class="fas fa-times text-danger"></i> Rejeté
                                                            </a></li>
                                                        </ul>
                                                    </div>
                                                    
                                                    <button class="btn btn-danger" onclick="confirmDelete(<?= $membre['id'] ?>, '<?= htmlspecialchars($membre['first_name'] . ' ' . $membre['last_name']) ?>')"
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
                                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                <h4 class="text-muted">Aucune candidature</h4>
                                <p class="text-muted">Les candidatures apparaîtront ici.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Popup de visualisation -->
    <div class="overlay" id="memberOverlay" onclick="closeMember()"></div>
    <div class="message-popup" id="memberPopup">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4>Détails de la candidature</h4>
            <button type="button" class="btn-close" onclick="closeMember()"></button>
        </div>
        <div id="memberContent">
            <!-- Contenu chargé dynamiquement -->
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function viewMember(id) {
        fetch(`get-member.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const member = data.member;
                    const membershipTypes = {
                        'actif': 'Membre Actif',
                        'bienfaiteur': 'Membre Bienfaiteur',
                        'honneur_info': 'Demande info Membre d\'Honneur'
                    };
                    const statusTypes = {
                        'pending': 'En attente',
                        'approved': 'Approuvé', 
                        'rejected': 'Rejeté'
                    };
                    
                    const content = `
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <strong>Nom complet :</strong><br>
                                    ${member.first_name} ${member.last_name}
                                </div>
                                <div class="mb-3">
                                    <strong>Email :</strong><br>
                                    <a href="mailto:${member.email}">${member.email}</a>
                                </div>
                                <div class="mb-3">
                                    <strong>Téléphone :</strong><br>
                                    <a href="tel:${member.phone}">${member.phone}</a>
                                </div>
                                <div class="mb-3">
                                    <strong>Date de naissance :</strong><br>
                                    ${new Date(member.birth_date).toLocaleDateString('fr-FR')}
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <strong>Profession :</strong><br>
                                    ${member.profession}
                                </div>
                                <div class="mb-3">
                                    <strong>Type d'adhésion :</strong><br>
                                    <span class="badge badge-${member.membership_type}">
                                        ${membershipTypes[member.membership_type]}
                                    </span>
                                </div>
                                <div class="mb-3">
                                    <strong>Statut :</strong><br>
                                    <span class="badge badge-${member.status}">
                                        ${statusTypes[member.status]}
                                    </span>
                                </div>
                                <div class="mb-3">
                                    <strong>Newsletter :</strong><br>
                                    ${member.newsletter ? '✅ Oui' : '❌ Non'}
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <strong>Adresse :</strong><br>
                                    ${member.address.replace(/\n/g, '<br>')}
                                </div>
                                ${member.contribution ? `
                                <div class="mb-3">
                                    <strong>Contribution :</strong><br>
                                    ${member.contribution}
                                </div>
                                ` : ''}
                                ${member.skills ? `
                                <div class="mb-3">
                                    <strong>Compétences :</strong><br>
                                    ${member.skills.replace(/\n/g, '<br>')}
                                </div>
                                ` : ''}
                                <div class="mb-3">
                                    <strong>Motivation :</strong><br>
                                    <div class="mt-2 p-3 bg-light rounded">
                                        ${member.motivation.replace(/\n/g, '<br>')}
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-3 text-end">
                            <a href="mailto:${member.email}?subject=Votre candidature AJADD" class="btn btn-success">
                                <i class="fas fa-reply"></i> Contacter
                            </a>
                            <button class="btn btn-secondary" onclick="closeMember()">Fermer</button>
                        </div>
                    `;
                    document.getElementById('memberContent').innerHTML = content;
                    document.getElementById('memberPopup').style.display = 'block';
                    document.getElementById('memberOverlay').style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur lors du chargement de la candidature');
            });
    }

    function closeMember() {
        document.getElementById('memberPopup').style.display = 'none';
        document.getElementById('memberOverlay').style.display = 'none';
    }

    function confirmDelete(id, name) {
        if (confirm(`Supprimer la candidature de "${name}" ?`)) {
            window.location.href = `membres.php?action=delete&id=${id}`;
        }
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeMember();
    });
    </script>
</body>
</html>