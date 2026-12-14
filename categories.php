
<?php

require_once "../db.php";
require_once "../includes/functions.php";

// Require login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

// Verify the current account from database
$stmt = $conn->prepare(
    "SELECT user_id, full_name, username, role, is_active
     FROM users
     WHERE user_id = :id
     LIMIT 1"
);

$stmt->execute([
    "id" => $_SESSION["user_id"]
]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Check account status
if (!$user || (int)$user["is_active"] !== 1) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit();
}

// Verify Store Owner role
$role = strtolower(trim((string)$user["role"]));

if ($role !== "store_owner") {
    http_response_code(403);
    exit("Access denied. Please log in using the Store Owner account.");
}

// Refresh session
$_SESSION["user_id"] = $user["user_id"];
$_SESSION["full_name"] = $user["full_name"];
$_SESSION["username"] = $user["username"];
$_SESSION["role"] = $role;

$message = "";

// Add category
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category_name = trim($_POST["category_name"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($category_name === "") {
        $message = "Please enter a category name.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO categories (category_name, description)
             VALUES (?, ?)"
        );

        $stmt->execute([
            $category_name,
            $description
        ]);

        $message = "Category added successfully!";
    }
}

// Get categories
$stmt = $conn->query(
    "SELECT * FROM categories ORDER BY category_id DESC"
);

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Management</title>
</head>

<body>

    <h1>Category Management</h1>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
    </p>

    <p><a href="dashboard.php">Back to Dashboard</a></p>

    <hr>

    <h2>Add New Category</h2>

    <?php if ($message !== ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Category Name:</label><br>
        <input type="text" name="category_name" required>
        <br><br>

        <label>Description:</label><br>
        <textarea name="description"></textarea>
        <br><br>

        <button type="submit">Add Category</button>
    </form>

    <hr>

    <h2>Category List</h2>

    <table border="1" cellpadding="10">
        <tr>
            <th>ID</th>
            <th>Category Name</th>
            <th>Description</th>
        </tr>

        <?php foreach ($categories as $category): ?>
            <tr>
                <td><?php echo htmlspecialchars($category["category_id"]); ?></td>
                <td><?php echo htmlspecialchars($category["category_name"]); ?></td>
                <td><?php echo htmlspecialchars($category["description"] ?? ""); ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

</body>
</html>