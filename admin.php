<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// ======================
// VARIABLES GLOBALES
// ======================
$message = '';
$type = 'info';

// ======================
// ACTIONS CRUD COURS
// ======================

// CREATE cours
if (isset($_POST['action']) && $_POST['action'] === 'create') {
    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $enseignant_id = (int)($_POST['enseignant_id'] ?? 0);

    if ($nom !== '' && $enseignant_id > 0) {
        $stmt = $conn->prepare("INSERT INTO cours (nom, description, enseignant_id) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $nom, $description, $enseignant_id);
        if ($stmt->execute()) {
            $message = "Cours ajouté avec succès.";
            $type = 'success';
        } else {
            $message = "Erreur : " . $conn->error;
            $type = 'danger';
        }
        $stmt->close();
    } else {
        $message = "Nom et enseignant obligatoires.";
        $type = 'warning';
    }
}

// UPDATE cours
if (isset($_POST['action']) && $_POST['action'] === 'update') {
    $id = (int)($_POST['id'] ?? 0);
    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $enseignant_id = (int)($_POST['enseignant_id'] ?? 0);

    if ($id > 0 && $nom !== '' && $enseignant_id > 0) {
        $stmt = $conn->prepare("UPDATE cours SET nom = ?, description = ?, enseignant_id = ? WHERE id = ?");
        $stmt->bind_param("ssii", $nom, $description, $enseignant_id, $id);
        if ($stmt->execute()) {
            $message = "Cours modifié.";
            $type = 'success';
        } else {
            $message = "Erreur modification.";
            $type = 'danger';
        }
        $stmt->close();
    }
}

// DELETE cours
if (isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $check = $conn->prepare("SELECT COUNT(*) FROM inscriptions WHERE cours_id = ?");
        $check->bind_param("i", $id);
        $check->execute();
        $check->bind_result($count);
        $check->fetch();
        $check->close();

        if ($count > 0) {
            $message = "Impossible : cours avec inscriptions ($count).";
            $type = 'warning';
        } else {
            $stmt = $conn->prepare("DELETE FROM cours WHERE id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $message = "Cours supprimé.";
                $type = 'success';
            } else {
                $message = "Erreur suppression.";
                $type = 'danger';
            }
            $stmt->close();
        }
    }
}

// ======================
// ACTIONS CRUD UTILISATEURS
// ======================

// CREATE utilisateur
if (isset($_POST['action']) && $_POST['action'] === 'create_user') {
    $identifiant = trim($_POST['identifiant'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';
    $role = $_POST['role'] ?? '';
    $email = trim($_POST['email'] ?? '');

    if (strlen($identifiant) < 3 || strlen($mot_de_passe) < 6 || !in_array($role, ['etudiant','enseignant','admin'])) {
        $message = "Données invalides.";
        $type = 'danger';
    } else {
        $hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO utilisateurs (identifiant, mot_de_passe, role, email) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $identifiant, $hash, $role, $email);
        try {
            $stmt->execute();
            $message = "Utilisateur créé.";
            $type = 'success';
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $message = "Identifiant déjà utilisé.";
                $type = 'warning';
            } else {
                $message = "Erreur : " . $e->getMessage();
                $type = 'danger';
            }
        }
        $stmt->close();
    }
}

// UPDATE utilisateur
if (isset($_POST['action']) && $_POST['action'] === 'update_user') {
    $id = (int)($_POST['id'] ?? 0);
    $identifiant = trim($_POST['identifiant'] ?? '');
    $role = $_POST['role'] ?? '';
    $email = trim($_POST['email'] ?? '');
    $nouveau_mdp = trim($_POST['nouveau_mdp'] ?? '');

    if ($id <= 0 || strlen($identifiant) < 3 || !in_array($role, ['etudiant','enseignant','admin'])) {
        $message = "Données invalides.";
        $type = 'danger';
    } else {
        $sql = "UPDATE utilisateurs SET identifiant = ?, role = ?, email = ?";
        $params = [$identifiant, $role, $email];
        $types = "sss";

        if ($nouveau_mdp !== '') {
            $hash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);
            $sql .= ", mot_de_passe = ?";
            $params[] = $hash;
            $types .= "s";
        }

        $sql .= " WHERE id = ?";
        $params[] = $id;
        $types .= "i";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);

        if ($stmt->execute()) {
            $message = "Utilisateur modifié.";
            $type = 'success';
        } else {
            $message = "Erreur modification.";
            $type = 'danger';
        }
        $stmt->close();
    }
}

// DELETE utilisateur
if (isset($_POST['action']) && $_POST['action'] === 'delete_user') {
    $id = (int)($_POST['id'] ?? 0);

    if ($id <= 0) {
        $message = "ID invalide.";
        $type = 'danger';
    } elseif ($id == $_SESSION['user_id']) {
        $message = "Impossible de supprimer votre propre compte.";
        $type = 'warning';
    } else {
        $check = $conn->prepare("SELECT COUNT(*) FROM cours WHERE enseignant_id = ?");
        $check->bind_param("i", $id);
        $check->execute();
        $check->bind_result($count_cours);
        $check->fetch();
        $check->close();

        if ($count_cours > 0) {
            $message = "Impossible : enseignant avec cours associés.";
            $type = 'warning';
        } else {
            $check_insc = $conn->prepare("SELECT COUNT(*) FROM inscriptions WHERE etudiant_id = ?");
            $check_insc->bind_param("i", $id);
            $check_insc->execute();
            $check_insc->bind_result($count_insc);
            $check_insc->fetch();
            $check_insc->close();

            if ($count_insc > 0) {
                $message = "Impossible : étudiant avec inscriptions.";
                $type = 'warning';
            } else {
                $stmt = $conn->prepare("DELETE FROM utilisateurs WHERE id = ?");
                $stmt->bind_param("i", $id);
                if ($stmt->execute()) {
                    $message = "Utilisateur supprimé.";
                    $type = 'success';
                } else {
                    $message = "Erreur suppression.";
                    $type = 'danger';
                }
                $stmt->close();
            }
        }
    }
}

// ======================
// REQUÊTES SELECT
// ======================

$cours = $conn->query("
    SELECT c.id, c.nom, c.description, c.enseignant_id, u.identifiant AS enseignant_nom
    FROM cours c LEFT JOIN utilisateurs u ON c.enseignant_id = u.id
    ORDER BY c.nom
");

$enseignants = $conn->query("
    SELECT id, identifiant, email FROM utilisateurs WHERE role = 'enseignant' ORDER BY identifiant
");

$users = $conn->query("
    SELECT id, identifiant, role, email, cree_le FROM utilisateurs ORDER BY role, identifiant
");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Administration</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="admin.php">Administration</a>
    <div class="ms-auto">
      <a href="logout.php" class="btn btn-outline-light">Déconnexion</a>
    </div>
  </div>
</nav>

<div class="container mt-4">

  <?php if ($message): ?>
    <div class="alert alert-<?= $type ?> alert-dismissible fade show">
      <?= htmlspecialchars($message) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <!-- ====================== -->
  <!-- GESTION DES COURS      -->
  <!-- ====================== -->
  <h2>Gestion des cours</h2>

  <!-- Formulaire ajout cours -->
  <div class="card mb-4">
    <div class="card-header bg-primary text-white">
      <h5>Ajouter un cours</h5>
    </div>
    <div class="card-body">
      <form method="post">
        <input type="hidden" name="action" value="create">
        <div class="row g-3">
          <div class="col-md-6">
            <label>Nom du cours *</label>
            <input type="text" name="nom" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label>Enseignant *</label>
            <select name="enseignant_id" class="form-select" required>
              <option value="">Choisir...</option>
              <?php while ($ens = $enseignants->fetch_assoc()): ?>
                <option value="<?= $ens['id'] ?>"><?= htmlspecialchars($ens['identifiant']) ?></option>
              <?php endwhile; $enseignants->data_seek(0); ?>
            </select>
          </div>
          <div class="col-12">
            <label>Description</label>
            <textarea name="description" class="form-control" rows="3"></textarea>
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-primary">Ajouter</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Liste cours -->
  <div class="card mb-5">
    <div class="card-header bg-secondary text-white">
      <h5>Cours existants (<?= $cours->num_rows ?>)</h5>
    </div>
    <div class="card-body p-0">
      <?php if ($cours->num_rows > 0): ?>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead class="table-dark">
              <tr>
                <th>ID</th>
                <th>Nom</th>
                <th>Enseignant</th>
                <th>Description</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = $cours->fetch_assoc()): ?>
                <tr>
                  <td><?= $row['id'] ?></td>
                  <td><?= htmlspecialchars($row['nom']) ?></td>
                  <td><?= $row['enseignant_nom'] ? htmlspecialchars($row['enseignant_nom']) : '<span class="text-danger">Non assigné</span>' ?></td>
                  <td><?= htmlspecialchars(substr($row['description'] ?? '', 0, 60)) . (strlen($row['description'] ?? '') > 60 ? '...' : '') ?></td>
                  <td>
                    <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editCours<?= $row['id'] ?>">
                      <i class="bi bi-pencil"></i>
                    </button>
                    <form method="post" class="d-inline" onsubmit="return confirm('Supprimer ce cours ?');">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= $row['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-danger">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  </td>
                </tr>

                <!-- Modal modifier cours -->
                <div class="modal fade" id="editCours<?= $row['id'] ?>">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5>Modifier <?= htmlspecialchars($row['nom']) ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                      </div>
                      <form method="post">
                        <div class="modal-body">
                          <input type="hidden" name="action" value="update">
                          <input type="hidden" name="id" value="<?= $row['id'] ?>">
                          <div class="mb-3">
                            <label>Nom</label>
                            <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($row['nom']) ?>" required>
                          </div>
                          <div class="mb-3">
                            <label>Enseignant</label>
                            <select name="enseignant_id" class="form-select" required>
                              <option value="">Choisir...</option>
                              <?php $enseignants->data_seek(0); while ($ens = $enseignants->fetch_assoc()): ?>
                                <option value="<?= $ens['id'] ?>" <?= $ens['id'] == $row['enseignant_id'] ? 'selected' : '' ?>>
                                  <?= htmlspecialchars($ens['identifiant']) ?>
                                </option>
                              <?php endwhile; ?>
                            </select>
                          </div>
                          <div class="mb-3">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($row['description'] ?? '') ?></textarea>
                          </div>
                        </div>
                        <div class="modal-footer">
                          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                          <button type="submit" class="btn btn-primary">Enregistrer</button>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="text-center text-muted p-4">Aucun cours pour le moment.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- ====================== -->
  <!-- GESTION UTILISATEURS   -->
  <!-- ====================== -->

  <h2 class="mt-5">Gestion des utilisateurs</h2>

  <!-- Formulaire ajout -->
  <div class="card mb-4">
    <div class="card-header bg-primary text-white">
      <h5>Ajouter un utilisateur</h5>
    </div>
    <div class="card-body">
      <form method="post">
        <input type="hidden" name="action" value="create_user">
        <div class="row g-3">
          <div class="col-md-3">
            <label>Identifiant *</label>
            <input type="text" name="identifiant" class="form-control" required>
          </div>
          <div class="col-md-3">
            <label>Mot de passe *</label>
            <input type="password" name="mot_de_passe" class="form-control" required>
          </div>
          <div class="col-md-3">
            <label>Rôle *</label>
            <select name="role" class="form-select" required>
              <option value="etudiant">Étudiant</option>
              <option value="enseignant">Enseignant</option>
              <option value="admin">Admin</option>
            </select>
          </div>
          <div class="col-md-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control">
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-primary">Créer</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Liste utilisateurs -->
  <div class="card">
    <div class="card-header bg-secondary text-white">
      <h5>Utilisateurs (<?= $users->num_rows ?>)</h5>
    </div>
    <div class="card-body">
      <?php if ($users->num_rows > 0): ?>
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr>
                <th>ID</th>
                <th>Identifiant</th>
                <th>Rôle</th>
                <th>Email</th>
                <th>Créé le</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($u = $users->fetch_assoc()): ?>
                <tr>
                  <td><?= $u['id'] ?></td>
                  <td><?= htmlspecialchars($u['identifiant']) ?></td>
                  <td><?= ucfirst($u['role']) ?></td>
                  <td><?= htmlspecialchars($u['email'] ?: '—') ?></td>
                  <td><?= date('d/m/Y H:i', strtotime($u['cree_le'])) ?></td>
                  <td>
                    <button class="btn btn-sm btn-warning me-1" data-bs-toggle="modal" data-bs-target="#editUser<?= $u['id'] ?>">
                      <i class="bi bi-pencil-square"></i>
                    </button>

                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                      <form method="post" class="d-inline" onsubmit="return confirm('Supprimer <?= htmlspecialchars(addslashes($u['identifiant'])) ?> ?');">
                        <input type="hidden" name="action" value="delete_user">
                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger">
                          <i class="bi bi-trash"></i>
                        </button>
                      </form>
                    <?php else: ?>
                      <span class="text-muted small">Votre compte</span>
                    <?php endif; ?>
                  </td>
                </tr>

                <!-- Modal Modifier utilisateur -->
                <div class="modal fade" id="editUser<?= $u['id'] ?>">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5>Modifier <?= htmlspecialchars($u['identifiant']) ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                      </div>
                      <form method="post">
                        <div class="modal-body">
                          <input type="hidden" name="action" value="update_user">
                          <input type="hidden" name="id" value="<?= $u['id'] ?>">
                          <div class="mb-3">
                            <label>Identifiant</label>
                            <input type="text" name="identifiant" class="form-control" value="<?= htmlspecialchars($u['identifiant']) ?>" required>
                          </div>
                          <div class="mb-3">
                            <label>Nouveau mot de passe (laisser vide pour ne pas changer)</label>
                            <input type="password" name="nouveau_mdp" class="form-control">
                          </div>
                          <div class="mb-3">
                            <label>Rôle</label>
                            <select name="role" class="form-select" required>
                              <option value="etudiant"   <?= $u['role'] === 'etudiant'   ? 'selected' : '' ?>>Étudiant</option>
                              <option value="enseignant" <?= $u['role'] === 'enseignant' ? 'selected' : '' ?>>Enseignant</option>
                              <option value="admin"      <?= $u['role'] === 'admin'      ? 'selected' : '' ?>>Admin</option>
                            </select>
                          </div>
                          <div class="mb-3">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($u['email'] ?? '') ?>">
                          </div>
                        </div>
                        <div class="modal-footer">
                          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                          <button type="submit" class="btn btn-primary">Enregistrer</button>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="alert alert-info">Aucun utilisateur.</div>
      <?php endif; ?>
    </div>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>