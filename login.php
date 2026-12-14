
<?php

require_once "db.php";
require_once "includes/functions.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {

        $error = "Please enter your username and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT * FROM users
             WHERE username = ?
             AND is_active = 1
             LIMIT 1"
        );

        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user["password"])) {

            session_unset();
            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role"] = strtolower(trim($user["role"]));

            if ($_SESSION["role"] === "store_owner") {

                header("Location: owner/dashboard.php");
                exit();

            } elseif ($_SESSION["role"] === "cashier") {

                header("Location: cashier/dashboard.php");
                exit();

            } else {

                session_unset();
                session_destroy();
                $error = "Invalid account role.";

            }

        } else {

            $error = "Invalid username or password.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Bea's Sari-Sari Store</title>
</head>
<body>

    <h2>Bea's Sari-Sari Store</h2>
    <h3>Login to Your Account</h3>

    <?php if ($error !== ""): ?>
        <p style="color:red;">
            <?php echo htmlspecialchars($error); ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="">
        <label>Username:</label><br>
        <input type="text" name="username" required>
        <br><br>

        <label>Password:</label><br>
        <input type="password" name="password" required>
        <br><br>

        <button type="submit">Login</button>
    </form>

</body>
</html>