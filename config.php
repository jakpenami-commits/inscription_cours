<?php
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "inscription_cours";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Échec de connexion : " . $conn->connect_error);
}

// Pour éviter les problèmes d'encodage
$conn->set_charset("utf8mb4");
?>