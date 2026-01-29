<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'etudiant') {
    header("Location: login.php");
    exit;
}

$etudiant_id = $_SESSION['user_id'];

// Message de désinscription
$message = '';
$type = 'info';

// Désinscription
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'desinscrire') {
    $cours_id = (int)($_POST['cours_id'] ?? 0);

    if ($cours_id > 0) {
        $stmt = $conn->prepare("DELETE FROM inscriptions WHERE etudiant_id = ? AND cours_id = ?");
        $stmt->bind_param("ii", $etudiant_id, $cours_id);
        
        if ($stmt->execute()) {
            // Optionnel : supprimer aussi la note associée
            $note_del = $conn->prepare("
                DELETE r FROM resultats r
                JOIN inscriptions i ON r.inscription_id = i.id
                WHERE i.etudiant_id = ? AND i.cours_id = ?
            ");
            $note_del->bind_param("ii", $etudiant_id, $cours_id);
            $note_del->execute();
            $note_del->close();

            $message = "Désinscription effectuée avec succès.";
            $type = 'success';
        } else {
            $message = "Erreur lors de la désinscription.";
            $type = 'danger';
        }
        $stmt->close();
    }
}

// Récupérer les cours où l'étudiant est inscrit
$sql = "
    SELECT 
        c.id,
        c.nom,
        c.description,
        u.identifiant AS enseignant,
        i.inscrit_le
    FROM inscriptions i
    JOIN cours c ON i.cours_id = c.id
    JOIN utilisateurs u ON c.enseignant_id = u.id
    WHERE i.etudiant_id = ?
    ORDER BY i.inscrit_le DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $etudiant_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mes Cours Inscrits</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="etudiant.php">Gestion des cours</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <a class="nav-link" href="etudiant.php">Cours disponibles</a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="mes_cours.php">Mes cours inscrits</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="mes_resultats.php">Mes résultats</a>
        </li>
      </ul>
      <a href="logout.php" class="btn btn-outline-light">Déconnexion</a>
    </div>
  </div>
</nav>

<div class="container mt-4">
  <h2 class="mb-4">
    <i class="bi bi-journal-bookmark me-2"></i>
    Mes Cours Inscrits
  </h2>

  <?php if ($message): ?>
    <div class="alert alert-<?= $type ?> alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($message) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <?php if ($result->num_rows === 0): ?>
    <div class="alert alert-info">
      Vous n'êtes inscrit à aucun cours pour le moment.
      <br><br>
      <a href="etudiant.php" class="btn btn-primary">Voir les cours disponibles</a>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <?php while ($cours = $result->fetch_assoc()): ?>

        <!-- Récupérer la note pour ce cours -->
        <?php
        $note_stmt = $conn->prepare("
            SELECT r.note, r.commentaire 
            FROM resultats r
            JOIN inscriptions i ON r.inscription_id = i.id
            WHERE i.etudiant_id = ? AND i.cours_id = ?
        ");
        $note_stmt->bind_param("ii", $etudiant_id, $cours['id']);
        $note_stmt->execute();
        $note_result = $note_stmt->get_result();
        $note_data = $note_result->fetch_assoc();
        $note_stmt->close();
        ?>

        <div class="col-md-6 col-lg-4">
          <div class="card h-100 shadow-sm">
            <div class="card-body">
              <h5 class="card-title"><?= htmlspecialchars($cours['nom']) ?></h5>
              <h6 class="card-subtitle mb-2 text-muted">
                Enseignant : <?= htmlspecialchars($cours['enseignant']) ?>
              </h6>
              <p class="card-text">
                <?= nl2br(htmlspecialchars($cours['description'] ?: 'Aucune description disponible.')) ?>
              </p>
              <p class="text-muted small">
                Inscrit le : <?= date('d/m/Y à H:i', strtotime($cours['inscrit_le'])) ?>
              </p>

              <!-- Affichage de la note -->
              <div class="mt-3 pt-3 border-top">
                <h6 class="text-primary mb-2">Votre évaluation</h6>
                <?php if ($note_data && $note_data['note'] !== null): ?>
                  <div class="d-flex align-items-center mb-2">
                    <strong>Note :</strong>&nbsp;
                    <span class="badge rounded-pill bg-<?= $note_data['note'] >= 10 ? 'success' : 'danger' ?> fs-6 ms-2">
                      <?= number_format($note_data['note'], 1) ?> / 20
                    </span>
                  </div>
                  <?php if (!empty($note_data['commentaire'])): ?>
                    <div class="alert alert-light border small mb-0 p-2">
                      <strong>Commentaire :</strong><br>
                      <?= nl2br(htmlspecialchars($note_data['commentaire'])) ?>
                    </div>
                  <?php endif; ?>
                <?php else: ?>
                  <p class="text-muted fst-italic">
                    Pas encore évalué par l’enseignant.
                  </p>
                <?php endif; ?>
              </div>
            </div>

            <div class="card-footer bg-transparent border-0 text-end">
              <form method="post" class="d-inline"
                    onsubmit="return confirm('Voulez-vous vraiment vous désinscrire de « <?= htmlspecialchars(addslashes($cours['nom'])) ?> » ?');">
                <input type="hidden" name="action" value="desinscrire">
                <input type="hidden" name="cours_id" value="<?= $cours['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger">
                  <i class="bi bi-x-circle me-1"></i> Se désinscrire
                </button>
              </form>
            </div>
          </div>
        </div>

      <?php endwhile; ?>
    </div>
  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
$stmt->close();
$conn->close();
?>