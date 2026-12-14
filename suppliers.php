
<?php

require_once "../db.php";
require_once "../includes/functions.php";

requireRole("store_owner");

$message = "";

// ADD SUPPLIER
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_supplier"])) {

    $supplier_name = trim($_POST["supplier_name"] ?? "");
    $contact_number = trim($_POST["contact_number"] ?? "");
    $address = trim($_POST["address"] ?? "");

    if ($supplier_name === "") {

        $message = "Supplier name is required.";

    } else {

        $sql = "INSERT INTO suppliers
                (supplier_name, contact_number, address)
                VALUES (?, ?, ?)";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            $supplier_name,
            $contact_number,
            $address
        ]);

        header("Location: suppliers.php?message=added");
        exit();
    }
}

// DELETE SUPPLIER
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_supplier"])) {

    $supplier_id = filter_input(
        INPUT_POST,
        "supplier_id",
        FILTER_VALIDATE_INT
    );

    if ($supplier_id) {

        try {

            $stmt = $conn->prepare(
                "DELETE FROM suppliers WHERE supplier_id = ?"
            );

            $stmt->execute([$supplier_id]);

            header("Location: suppliers.php?message=deleted");
            exit();

        } catch (PDOException $e) {

            $message = "Cannot delete supplier because it is connected to existing products.";
        }
    }
}

// SUCCESS MESSAGES
if (isset($_GET["message"])) {

    if ($_GET["message"] === "added") {
        $message = "Supplier added successfully!";
    }

    if ($_GET["message"] === "deleted") {
        $message = "Supplier deleted successfully!";
    }
}

// GET ALL SUPPLIERS
$stmt = $conn->query(
    "SELECT * FROM suppliers ORDER BY supplier_id DESC"
);

$suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Supplier Management</title>
</head>

<body>

    <h1>Bea's Sari-Sari Store</h1>

    <h2>Supplier Management</h2>

    <p>
        <a href="dashboard.php">Back to Dashboard</a> |
        <a href="../logout.php">Logout</a>
    </p>

    <hr>

    <?php if ($message !== ""): ?>

        <p><?php echo htmlspecialchars($message); ?></p>

    <?php endif; ?>

    <h3>Add New Supplier</h3>

    <form method="POST">

        <label>Supplier Name:</label><br>
        <input type="text" name="supplier_name" required>
        <br><br>

        <label>Contact Number:</label><br>
        <input type="text" name="contact_number">
        <br><br>

        <label>Address:</label><br>
        <textarea name="address"></textarea>
        <br><br>

        <button type="submit" name="add_supplier">
            Add Supplier
        </button>

    </form>

    <hr>

    <h3>Supplier List</h3>

    <table border="1" cellpadding="10">

        <tr>
            <th>Supplier ID</th>
            <th>Supplier Name</th>
            <th>Contact Number</th>
            <th>Address</th>
            <th>Action</th>
        </tr>

        <?php foreach ($suppliers as $supplier): ?>

            <tr>

                <td>
                    <?php echo $supplier["supplier_id"]; ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($supplier["supplier_name"]); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($supplier["contact_number"] ?? ""); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($supplier["address"] ?? ""); ?>
                </td>

                <td>

                    <form method="POST"
                        onsubmit="return confirm('Delete this supplier?');">

                        <input type="hidden"
                            name="supplier_id"
                            value="<?php echo $supplier["supplier_id"]; ?>">

                        <button type="submit" name="delete_supplier">
                            Delete
                        </button>

                    </form>

                </td>

            </tr>

        <?php endforeach; ?>

    </table>

</body>
</html>
