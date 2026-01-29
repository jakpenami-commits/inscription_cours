<?php
session_start();
include 'config.php';

$message = '';
$type = 'info';

// Si déjà connecté → redirection
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') header("Location: admin.php");
    elseif ($_SESSION['role'] === 'enseignant') header("Location: enseignant.php");
    elseif ($_SESSION['role'] === 'etudiant') header("Location: etudiant.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiant = trim($_POST['identifiant'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';
    $confirm_mdp = $_POST['confirm_mdp'] ?? '';
    $email = trim($_POST['email'] ?? '');

    // Validations
    if (strlen($identifiant) < 3) {
        $message = "L'identifiant doit contenir au moins 3 caractères.";
        $type = 'danger';
    } elseif (strlen($mot_de_passe) < 6) {
        $message = "Le mot de passe doit contenir au moins 6 caractères.";
        $type = 'danger';
    } elseif ($mot_de_passe !== $confirm_mdp) {
        $message = "Les mots de passe ne correspondent pas.";
        $type = 'danger';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) && !empty($email)) {
        $message = "Email invalide.";
        $type = 'danger';
    } else {
        // Vérifier si l'identifiant existe déjà
        $check = $conn->prepare("SELECT id FROM utilisateurs WHERE identifiant = ?");
        $check->bind_param("s", $identifiant);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $message = "Cet identifiant est déjà utilisé.";
            $type = 'warning';
        } else {
            $hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
            
            // RÔLE FIXE pour l'inscription publique
            $role = 'etudiant'; // ← TU PEUX CHANGER ICI : 'etudiant', 'enseignant', etc.

            $stmt = $conn->prepare("INSERT INTO utilisateurs (identifiant, mot_de_passe, role, email) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $identifiant, $hash, $role, $email);

            if ($stmt->execute()) {
                $message = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
                $type = 'success';
            } else {
                $message = "Erreur lors de l'inscription.";
                $type = 'danger';
            }
            $stmt->close();
        }
        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Inscription - Étudiants</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container">
  <div class="row justify-content-center mt-5">
    <div class="col-md-6 col-lg-5">
      <div class="card shadow">
        <div class="card-header bg-success text-white text-center">
          <h4>Inscription (Étudiants uniquement)</h4>
        </div>
        <div class="card-body">
          <?php if ($message): ?>
            <div class="alert alert-<?= $type ?>"><?= htmlspecialchars($message) ?></div>
          <?php endif; ?>

          <form method="post">
            <div class="mb-3">
              <label class="form-label">Identifiant *</label>
              <input type="text" name="identifiant" class="form-control" required minlength="3" autofocus>
            </div>

            <div class="mb-3">
              <label class="form-label">Email (facultatif)</label>
              <input type="email" name="email" class="form-control">
            </div>

            <div class="mb-3">
              <label class="form-label">Mot de passe *</label>
              <input type="password" name="mot_de_passe" class="form-control" required minlength="6">
            </div>

            <div class="mb-3">
              <label class="form-label">Confirmer le mot de passe *</label>
              <input type="password" name="confirm_mdp" class="form-control" required minlength="6">
            </div>

            <div class="d-grid">
              <button type="submit" class="btn btn-success">S'inscrire</button>
            </div>
          </form>

          <div class="text-center mt-3">
            <p>Déjà inscrit ? <a href="login.php" class="text-primary">Se connecter</a></p>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>