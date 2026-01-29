<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'etudiant') {
    header("Location: login.php");
    exit;
}

$etudiant_id = $_SESSION['user_id'];

// Récupérer toutes les notes de l'étudiant
$notes = $conn->prepare("
    SELECT 
        c.nom AS cours_nom,
        u.identifiant AS enseignant,
        r.note,
        r.commentaire,
        i.inscrit_le
    FROM resultats r
    JOIN inscriptions i ON r.inscription_id = i.id
    JOIN cours c ON i.cours_id = c.id
    JOIN utilisateurs u ON c.enseignant_id = u.id
    WHERE i.etudiant_id = ?
    ORDER BY c.nom
");
$notes->bind_param("i", $etudiant_id);
$notes->execute();
$notes_result = $notes->get_result();

// Calculer la moyenne globale
$moyenne = 0;
$count = $notes_result->num_rows;
if ($count > 0) {
    $notes_result->data_seek(0); // reset pour calcul
    while ($row = $notes_result->fetch_assoc()) {
        if ($row['note'] !== null) $moyenne += $row['note'];
    }
    $moyenne = $count > 0 ? $moyenne / $count : 0;
    $notes_result->data_seek(0); // reset pour affichage
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mes Résultats</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="etudiant.php">Espace Étudiant</a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="etudiant.php">Cours disponibles</a></li>
        <li class="nav-item"><a class="nav-link" href="mes_cours.php">Mes cours inscrits</a></li>
        <li class="nav-item"><a class="nav-link active" href="mes_resultats.php">Mes résultats</a></li>
      </ul>
      <a href="logout.php" class="btn btn-outline-light">Déconnexion</a>
    </div>
  </div>
</nav>

<div class="container mt-4">
  <h2 class="mb-4"><i class="bi bi-trophy me-2"></i>Mes Résultats</h2>

  <?php if ($notes_result->num_rows === 0): ?>
    <div class="alert alert-info">
      Vous n'avez pas encore de notes enregistrées. Inscrivez-vous à des cours et attendez l'évaluation de vos enseignants.
    </div>
  <?php else: ?>
    <div class="card mb-4">
      <div class="card-body text-center">
        <h4>Moyenne globale</h4>
        <h1 class="display-4 <?= $moyenne >= 10 ? 'text-success' : 'text-danger' ?>">
          <?= number_format($moyenne, 1) ?> / 20
        </h1>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table table-hover table-striped">
        <thead class="table-dark">
          <tr>
            <th>Cours</th>
            <th>Enseignant</th>
            <th>Note</th>
            <th>Commentaire</th>
            <th>Inscrit le</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $notes_result->fetch_assoc()): ?>
            <tr>
              <td><?= htmlspecialchars($row['cours_nom']) ?></td>
              <td><?= htmlspecialchars($row['enseignant']) ?></td>
              <td>
                <?php if ($row['note'] !== null): ?>
                  <span class="badge bg-<?= $row['note'] >= 10 ? 'success' : 'danger' ?>">
                    <?= number_format($row['note'], 1) ?> / 20
                  </span>
                <?php else: ?>
                  —
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($row['commentaire'] ?: 'Aucun commentaire') ?></td>
              <td><?= date('d/m/Y', strtotime($row['inscrit_le'])) ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
$notes->close();
$conn->close();
?>