
<?php

require_once "../db.php";
require_once "../includes/functions.php";

requireRole("store_owner");

$message = "";

// ADD CASHIER
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["add_user"])) {

    $full_name = trim($_POST["full_name"]);
    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    if ($full_name === "" || $username === "" || $password === "") {
        $message = "Please complete all fields.";
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";
    } else {

        try {
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare("
                INSERT INTO users
                (full_name, username, password, role)
                VALUES (?, ?, ?, 'cashier')
            ");

            $stmt->execute([
                $full_name,
                $username,
                $hashed_password
            ]);

            $message = "Cashier account created successfully!";

        } catch (PDOException $e) {
            if ($e->getCode() == "23000") {
                $message = "Username already exists.";
            } else {
                $message = "Unable to create account.";
            }
        }
    }
}

// UPDATE CASHIER INFORMATION
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["update_user"])) {

    $user_id = (int) $_POST["user_id"];
    $full_name = trim($_POST["full_name"]);
    $username = trim($_POST["username"]);

    $stmt = $conn->prepare("
        UPDATE users
        SET full_name = ?, username = ?
        WHERE user_id = ? AND role = 'cashier'
    ");

    try {
        $stmt->execute([
            $full_name,
            $username,
            $user_id
        ]);

        $message = "Cashier information updated.";

    } catch (PDOException $e) {
        $message = "Update failed. Username may already exist.";
    }
}

// ACTIVATE OR DEACTIVATE CASHIER
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["toggle_user"])) {

    $user_id = (int) $_POST["user_id"];

    $stmt = $conn->prepare("
        UPDATE users
        SET is_active = IF(is_active = 1, 0, 1)
        WHERE user_id = ? AND role = 'cashier'
    ");

    $stmt->execute([$user_id]);

    $message = "Cashier account status updated.";
}

// GET ALL USERS
$stmt = $conn->query("
    SELECT user_id, full_name, username, role,
           is_active, created_at
    FROM users
    ORDER BY user_id ASC
");

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>

    <title>User Management</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 30px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            border: 1px solid #ccc;
            padding: 10px;
        }

        th {
            background: #eeeeee;
        }

        .form-box {
            border: 1px solid #ccc;
            padding: 20px;
            width: 350px;
            margin-bottom: 25px;
        }

        input {
            padding: 8px;
            margin: 5px 0 12px;
            width: 95%;
        }

        button {
            padding: 7px 12px;
            cursor: pointer;
        }
    </style>

</head>

<body>

<h1>User Management</h1>

<p>
    <a href="dashboard.php">Back to Dashboard</a> |
    <a href="../logout.php">Logout</a>
</p>

<hr>

<?php if ($message !== ""): ?>
    <p>
        <?php echo htmlspecialchars($message); ?>
    </p>
<?php endif; ?>

<h2>Create Cashier Account</h2>

<div class="form-box">

    <form method="POST">

        <label>Full Name:</label>
        <input type="text" name="full_name" required>

        <label>Username:</label>
        <input type="text" name="username" required>

        <label>Password:</label>
        <input type="password" name="password"
               minlength="8" required>

        <button type="submit" name="add_user">
            Create Cashier
        </button>

    </form>

</div>

<hr>

<h2>Registered Users</h2>

<table>

    <tr>
        <th>ID</th>
        <th>Full Name</th>
        <th>Username</th>
        <th>Role</th>
        <th>Status</th>
        <th>Created</th>
        <th>Actions</th>
    </tr>

    <?php foreach ($users as $user): ?>

    <tr>

        <td><?php echo (int) $user["user_id"]; ?></td>

        <td><?php echo htmlspecialchars($user["full_name"]); ?></td>

        <td><?php echo htmlspecialchars($user["username"]); ?></td>

        <td><?php echo htmlspecialchars($user["role"]); ?></td>

        <td>
            <?php echo $user["is_active"] ? "Active" : "Inactive"; ?>
        </td>

        <td><?php echo htmlspecialchars($user["created_at"]); ?></td>

        <td>

            <?php if ($user["role"] === "cashier"): ?>

                <form method="POST">

                    <input type="hidden" name="user_id"
                           value="<?php echo (int) $user["user_id"]; ?>">

                    <input type="text" name="full_name"
                           value="<?php echo htmlspecialchars($user["full_name"]); ?>"
                           required>

                    <input type="text" name="username"
                           value="<?php echo htmlspecialchars($user["username"]); ?>"
                           required>

                    <button type="submit" name="update_user">
                        Update
                    </button>

                </form>

                <form method="POST"
                      onsubmit="return confirm('Change this cashier account status?');">

                    <input type="hidden" name="user_id"
                           value="<?php echo (int) $user["user_id"]; ?>">

                    <button type="submit" name="toggle_user">
                        <?php echo $user["is_active"] ? "Deactivate" : "Activate"; ?>
                    </button>

                </form>

            <?php else: ?>

                <strong>Protected Owner Account</strong>

            <?php endif; ?>

        </td>

    </tr>

    <?php endforeach; ?>

</table>

</body>
</html>
