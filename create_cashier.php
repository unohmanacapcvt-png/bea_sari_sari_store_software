
<?php

require_once "db.php";

// Cashier account details
$full_name = "Store Cashier";
$username = "cashier";
$password = "Cashier@12345";
$role = "cashier";

// Check if username already exists
$check = $conn->prepare(
    "SELECT user_id FROM users WHERE username = ?"
);

$check->execute([$username]);

if ($check->fetch()) {

    echo "Cashier account already exists.";

} else {

    // Hash the password
    $hashed_password = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // Save cashier account
    $sql = "INSERT INTO users
            (full_name, username, password, role)
            VALUES (?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        $full_name,
        $username,
        $hashed_password,
        $role
    ]);

    echo "Cashier account created successfully!";
    echo "<br>Username: cashier";
    echo "<br>Password: Cashier@12345";
}

?>
