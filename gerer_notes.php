<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'enseignant') {
    header("Location: login.php");
    exit;
}

$enseignant_id = $_SESSION['user_id'];

// Récupérer les cours de l'enseignant
$cours_list = $conn->query("SELECT id, nom FROM cours WHERE enseignant_id = $enseignant_id");

// Traitement ajout note
if (isset($_POST['ajouter_note'])) {
    $inscription_id = (int)$_POST['inscription_id'];
    $note = floatval($_POST['note']);
    $commentaire = trim($_POST['commentaire'] ?? '');

    if ($note >= 0 && $note <= 20) {
        $stmt = $conn->prepare("INSERT INTO resultats (inscription_id, note, commentaire) VALUES (?, ?, ?)");
        $stmt->bind_param("ids", $inscription_id, $note, $commentaire);
        $stmt->execute();
        $stmt->close();
    }
}
?>

<!-- Interface HTML -->
<div class="container mt-4">
  <h2>Gestion des notes</h2>

  <?php while($cours = $cours_list->fetch_assoc()): ?>
    <div class="card mb-4">
      <div class="card-header"><?= htmlspecialchars($cours['nom']) ?></div>
      <div class="card-body">
        <?php
        $insc = $conn->query("
          SELECT i.id AS inscription_id, u.identifiant, r.note, r.commentaire
          FROM inscriptions i
          JOIN utilisateurs u ON i.etudiant_id = u.id
          LEFT JOIN resultats r ON r.inscription_id = i.id
          WHERE i.cours_id = {$cours['id']}
        ");
        if ($insc->num_rows > 0): ?>
          <table class="table">
            <tr><th>Étudiant</th><th>Note</th><th>Commentaire</th><th>Action</th></tr>
            <?php while($row = $insc->fetch_assoc()): ?>
            <tr>
              <td><?= htmlspecialchars($row['identifiant']) ?></td>
              <td><?= $row['note'] !== null ? number_format($row['note'],1) : '—' ?></td>
              <td><?= htmlspecialchars($row['commentaire'] ?: '—') ?></td>
              <td>
                <?php if ($row['note'] === null): ?>
                <form method="post">
                  <input type="hidden" name="inscription_id" value="<?= $row['inscription_id'] ?>">
                  <input type="number" name="note" step="0.5" min="0" max="20" style="width:80px">
                  <input type="text" name="commentaire" placeholder="Commentaire">
                  <button type="submit" name="ajouter_note" class="btn btn-sm btn-success">Enregistrer</button>
                </form>
                <?php endif; ?>
              </td>
            </tr>
            <?php endwhile; ?>
          </table>
        <?php else: ?>
          <p>Aucun inscrit</p>
        <?php endif; ?>
      </div>
    </div>
  <?php endwhile; ?>
</div>