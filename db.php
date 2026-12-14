
<?php

// Database connection settings
$host = "localhost";
$dbname = "bea_sarisari_db";
$username = "root";
$password = "";

// Connect PHP to MySQL using PDO
try {

    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    // Set PDO error mode
    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

} catch (PDOException $e) {

    die("Database connection failed: " . $e->getMessage());

}

?>