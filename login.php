<?php
session_start();
include 'config.php';

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $identifiant = trim($_POST['identifiant']);
    $motdepasse  = $_POST['motdepasse'];

    $stmt = $conn->prepare("SELECT id, mot_de_passe, role FROM utilisateurs WHERE identifiant = ?");
    $stmt->bind_param("s", $identifiant);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if (password_verify($motdepasse, $row['mot_de_passe'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['role']    = $row['role'];

            if ($row['role'] == 'etudiant')    header("Location: etudiant.php");
            elseif ($row['role'] == 'enseignant') header("Location: enseignant.php");
            elseif ($row['role'] == 'admin')    header("Location: admin.php");
            exit;
        } else {
            $message = "Mot de passe incorrect.";
        }
    } else {
        $message = "Identifiant non trouvé.";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion - Gestion des cours</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container">
  <div class="row justify-content-center mt-5">
    <div class="col-md-5">
      <div class="card shadow">
        <div class="card-header bg-primary text-white text-center">
          <h4>Connexion</h4>
        </div>
        <div class="card-body">

        <div class="text-center mt-3">
  <p>Pas encore de compte ? <a href="register.php" class="text-primary">S'inscrire</a></p>
</div>
          <?php if ($message): ?>
            <div class="alert alert-danger"><?php echo $message; ?></div>
          <?php endif; ?>
          <form method="post">
            <div class="mb-3">
              <label class="form-label">Identifiant</label>
              <input type="text" name="identifiant" class="form-control" required autofocus>
            </div>
            <div class="mb-3">
              <label class="form-label">Mot de passe</label>
              <input type="password" name="motdepasse" class="form-control" required>
            </div>
            <div class="d-grid">
              <button type="submit" class="btn btn-primary">Se connecter</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>