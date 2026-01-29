<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'enseignant') {
    header("Location: login.php");
    exit;
}

$enseignant_id = $_SESSION['user_id'];

$cours = $conn->query("
    SELECT c.id, c.nom 
    FROM cours c 
    WHERE c.enseignant_id = $enseignant_id
    ORDER BY c.nom
");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Espace Enseignant</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <li class="nav-item">
  <a class="nav-link" href="gerer_notes.php">Gérer les notes</a>
</li>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="#">Gestion des cours</a>
    <div class="ms-auto">
      <a href="logout.php" class="btn btn-outline-light">Déconnexion</a>
    </div>
  </div>
</nav>

<div class="container mt-4">
  <h2>Espace Enseignant</h2>

  <?php while ($c = $cours->fetch_assoc()): ?>
    <div class="card mb-4">
      <div class="card-header bg-secondary text-white">
        <?php echo htmlspecialchars($c['nom']); ?>
      </div>
      <div class="card-body">
        <?php
        $inscrits = $conn->query("
            SELECT u.identifiant, u.email 
            FROM inscriptions i
            JOIN utilisateurs u ON i.etudiant_id = u.id
            WHERE i.cours_id = {$c['id']}
        ");
        if ($inscrits->num_rows == 0): ?>
          <p class="text-muted">Aucun inscrit pour ce cours.</p>
        <?php else: ?>
          <table class="table table-hover">
            <thead>
              <tr><th>Identifiant</th><th>Email</th></tr>
            </thead>
            <tbody>
              <?php while ($row = $inscrits->fetch_assoc()): ?>
                <tr>
                  <td><?php echo htmlspecialchars($row['identifiant']); ?></td>
                  <td><?php echo htmlspecialchars($row['email']); ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
  <?php endwhile; ?>

  <?php if ($cours->num_rows == 0): ?>
    <div class="alert alert-info">Vous n'enseignez aucun cours pour le moment.</div>
  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>