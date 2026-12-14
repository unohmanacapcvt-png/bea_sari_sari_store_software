
<?php

require_once "../db.php";
require_once "../includes/functions.php";

requireRole("store_owner");

$message = "";

// PROCESS STOCK MOVEMENT
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $product_id = filter_input(
        INPUT_POST,
        "product_id",
        FILTER_VALIDATE_INT
    );

    $movement_type = $_POST["movement_type"] ?? "";
    $quantity = filter_input(
        INPUT_POST,
        "quantity",
        FILTER_VALIDATE_INT
    );

    $remarks = trim($_POST["remarks"] ?? "");

    if (
        !$product_id ||
        !$quantity ||
        $quantity < 1 ||
        !in_array($movement_type, ["stock_in", "stock_out"], true)
    ) {

        $message = "Please enter valid stock information.";

    } else {

        try {

            $conn->beginTransaction();

            // Get product and lock its row
            $stmt = $conn->prepare(
                "SELECT quantity FROM products
                 WHERE product_id = ? FOR UPDATE"
            );

            $stmt->execute([$product_id]);

            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$product) {

                throw new Exception("Product not found.");

            }

            $current_stock = (int)$product["quantity"];

            if (
                $movement_type === "stock_out" &&
                $quantity > $current_stock
            ) {

                throw new Exception("Not enough stock available.");

            }

            // Calculate new stock
            if ($movement_type === "stock_in") {

                $new_stock = $current_stock + $quantity;

            } else {

                $new_stock = $current_stock - $quantity;

            }

            // Update product quantity
            $update = $conn->prepare(
                "UPDATE products
                 SET quantity = ?
                 WHERE product_id = ?"
            );

            $update->execute([
                $new_stock,
                $product_id
            ]);

            // Save stock movement history
            $insert = $conn->prepare(
                "INSERT INTO stock_movements
                (product_id, user_id, movement_type, quantity, remarks)
                VALUES (?, ?, ?, ?, ?)"
            );

            $insert->execute([
                $product_id,
                $_SESSION["user_id"],
                $movement_type,
                $quantity,
                $remarks
            ]);

            $conn->commit();

            $message = "Inventory updated successfully!";

        } catch (Exception $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $message = $e->getMessage();

        }
    }
}

// GET PRODUCTS
$stmt = $conn->query(
    "SELECT * FROM products ORDER BY product_name ASC"
);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// GET STOCK HISTORY
$sql = "SELECT stock_movements.*,
               products.product_name,
               users.full_name
        FROM stock_movements
        INNER JOIN products
        ON stock_movements.product_id = products.product_id
        INNER JOIN users
        ON stock_movements.user_id = users.user_id
        ORDER BY movement_id DESC";

$stmt = $conn->query($sql);

$movements = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Inventory Management</title>

</head>

<body>

    <h1>Bea's Sari-Sari Store</h1>

    <h2>Inventory Management</h2>

    <p>
        <a href="dashboard.php">Back to Dashboard</a> |
        <a href="../logout.php">Logout</a>
    </p>

    <hr>

    <?php if ($message !== ""): ?>

        <p><?php echo htmlspecialchars($message); ?></p>

    <?php endif; ?>

    <h3>Stock In / Stock Out</h3>

    <form method="POST">

        <label>Select Product:</label><br>

        <select name="product_id" required>

            <option value="">Select Product</option>

            <?php foreach ($products as $product): ?>

                <option value="<?php echo $product["product_id"]; ?>">

                    <?php echo htmlspecialchars($product["product_name"]); ?>

                    (Current Stock: <?php echo $product["quantity"]; ?>)

                </option>

            <?php endforeach; ?>

        </select>

        <br><br>

        <label>Movement Type:</label><br>

        <select name="movement_type" required>

            <option value="">Select Movement</option>

            <option value="stock_in">Stock In</option>

            <option value="stock_out">Stock Out</option>

        </select>

        <br><br>

        <label>Quantity:</label><br>

        <input type="number" name="quantity" min="1" required>

        <br><br>

        <label>Remarks:</label><br>

        <textarea name="remarks"></textarea>

        <br><br>

        <button type="submit">Update Inventory</button>

    </form>

    <hr>

    <h3>Current Inventory</h3>

    <table border="1" cellpadding="10">

        <tr>
            <th>Product</th>
            <th>Current Stock</th>
            <th>Minimum Stock</th>
            <th>Status</th>
        </tr>

        <?php foreach ($products as $product): ?>

            <tr>

                <td>
                    <?php echo htmlspecialchars($product["product_name"]); ?>
                </td>

                <td>
                    <?php echo $product["quantity"]; ?>
                </td>

                <td>
                    <?php echo $product["min_stock"]; ?>
                </td>

                <td>

                    <?php if ($product["quantity"] <= $product["min_stock"]): ?>

                        <span style="color:red;">Low Stock</span>

                    <?php else: ?>

                        <span style="color:green;">Available</span>

                    <?php endif; ?>

                </td>

            </tr>

        <?php endforeach; ?>

    </table>

    <hr>

    <h3>Stock Movement History</h3>

    <table border="1" cellpadding="10">

        <tr>
            <th>Date</th>
            <th>Product</th>
            <th>Movement</th>
            <th>Quantity</th>
            <th>Processed By</th>
            <th>Remarks</th>
        </tr>

        <?php foreach ($movements as $movement): ?>

            <tr>

                <td>
                    <?php echo htmlspecialchars($movement["movement_date"]); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($movement["product_name"]); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($movement["movement_type"]); ?>
                </td>

                <td>
                    <?php echo $movement["quantity"]; ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($movement["full_name"]); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($movement["remarks"] ?? ""); ?>
                </td>

            </tr>

        <?php endforeach; ?>

    </table>

</body>
</html>
