<?php
include 'config.php';

// Liste des utilisateurs à réinitialiser (ajoute/modifie selon tes besoins)
$users = [
    ['identifiant' => 'admin',     'nouveau_mdp' => 'admin123'],
    ['identifiant' => 'ens1',      'nouveau_mdp' => 'ens123'],
    ['identifiant' => 'etud1',     'nouveau_mdp' => 'etud123'],
    // Ajoute d'autres si besoin : ['identifiant' => 'nouveluser', 'nouveau_mdp' => 'xxx']
];

foreach ($users as $user) {
    $identifiant = $user['identifiant'];
    $mdp_clair   = $user['nouveau_mdp'];
    $hash        = password_hash($mdp_clair, PASSWORD_DEFAULT);

    $sql = "UPDATE utilisateurs SET mot_de_passe = ? WHERE identifiant = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $hash, $identifiant);
    
    if ($stmt->execute()) {
        echo "<p style='color:green'>OK → $identifiant : mot de passe mis à jour → <strong>$mdp_clair</strong></p>";
    } else {
        echo "<p style='color:red'>Erreur pour $identifiant</p>";
    }
    $stmt->close();
}

echo "<hr><p>Tu peux maintenant te connecter avec ces identifiants/mots de passe.</p>";
echo "<p>Supprime ce fichier après utilisation !</p>";
?>