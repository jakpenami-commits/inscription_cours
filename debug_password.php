<?php
include 'config.php';

$identifiant = 'admin';  // ← CHANGE ICI par l'identifiant que tu utilises

$stmt = $conn->prepare("SELECT mot_de_passe FROM utilisateurs WHERE identifiant = ?");
$stmt->bind_param("s", $identifiant);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo "<pre>";
    echo "Identifiant trouvé : " . htmlspecialchars($identifiant) . "\n";
    echo "Hash stocké       : " . $row['mot_de_passe'] . "\n";
    echo "Longueur du hash  : " . strlen($row['mot_de_passe']) . "\n";
    echo "</pre>";
    
    // Test avec 123456
    if (password_verify('123456', $row['mot_de_passe'])) {
        echo "<h3 style='color:green'>Le mot de passe 123456 est CORRECT pour cet utilisateur !</h3>";
    } else {
        echo "<h3 style='color:red'>Le mot de passe 123456 NE correspond PAS</h3>";
    }
} else {
    echo "Utilisateur non trouvé.";
}

$stmt->close();
?>