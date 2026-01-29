<?php
include 'config.php';

$identifiant = 'admin';
$mot_de_passe_clair = '123456';

$hash = password_hash($mot_de_passe_clair, PASSWORD_DEFAULT);

$sql = "UPDATE utilisateurs SET mot_de_passe = ? WHERE identifiant = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $hash, $identifiant);
$stmt->execute();

echo "Mot de passe mis à jour pour $identifiant !<br>";
echo "Hash utilisé : " . htmlspecialchars($hash) . "<br>";
echo "Connecte-toi maintenant avec : $mot_de_passe_clair";
?>