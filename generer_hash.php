<?php

$mot_de_passe = '123456';               // ← change ici si tu veux un autre mot de passe
$hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);

echo "<h2>Hash généré pour '$mot_de_passe' :</h2>";
echo "<pre>" . htmlspecialchars($hash) . "</pre>";

echo "<p>Copie ce hash et mets-le dans la base avec :</p>";
echo "<pre>UPDATE utilisateurs SET mot_de_passe = '" . addslashes($hash) . "' WHERE identifiant = 'admin';</pre>";

?>