<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'etudiant') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Inscription
if (isset($_POST['inscrire']) && !empty($_POST['cours_id'])) {
    $cours_id = (int)$_POST['cours_id'];
    $stmt = $conn->prepare("INSERT IGNORE INTO inscriptions (etudiant_id, cours_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $cours_id);
    $stmt->execute();
    $stmt->close();
}

// Liste des cours disponibles
$result_cours = $conn->query("SELECT id, nom, description FROM cours ORDER BY nom");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Espace Étudiant</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="mb-3">
  <a href="mes_cours.php" class="btn btn-outline-primary">
    <i class="bi bi-journal-bookmark"></i> Voir mes cours inscrits
  </a>
</div>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">

  <div class="container">
    
    <a class="navbar-brand" href="#">Gestion des cours</a>
    <li class="nav-item">
  <a class="nav-link" href="mes_resultats.php">Mes résultats</a>
</li>
    <div class="ms-auto">
      <a href="logout.php" class="btn btn-outline-light">Déconnexion</a>
    </div>
  </div>
</nav>

<div class="container mt-4">
  <h2 class="mb-4">Bienvenue – Espace Étudiant</h2>

  <div class="card mb-4">
    <div class="card-header bg-info text-white">Cours disponibles</div>
    <div class="card-body">
      <?php if ($result_cours->num_rows == 0): ?>
        <p class="text-muted">Aucun cours disponible pour le moment.</p>
      <?php else: ?>
        <div class="row">
          <?php while ($cours = $result_cours->fetch_assoc()): ?>
            <div class="col-md-6 mb-3">
              <div class="card h-100">
                <div class="card-body">
                  <h5 class="card-title"><?php echo htmlspecialchars($cours['nom']); ?></h5>
                  <p class="card-text"><?php echo nl2br(htmlspecialchars($cours['description'] ?: 'Aucune description')); ?></p>
                  <form method="post">
                    <input type="hidden" name="cours_id" value="<?php echo $cours['id']; ?>">
                    <button type="submit" name="inscrire" class="btn btn-primary">S'inscrire</button>
                  </form>
                </div>
              </div>
            </div>
          <?php endwhile; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>