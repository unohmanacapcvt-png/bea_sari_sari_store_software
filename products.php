
<?php

require_once "../db.php";
require_once "../includes/functions.php";

requireRole("store_owner");

$message = "";

// DELETE PRODUCT
if (isset($_GET["delete"])) {

    $product_id = filter_input(
        INPUT_GET,
        "delete",
        FILTER_VALIDATE_INT
    );

    if ($product_id) {

        try {

            $stmt = $conn->prepare(
                "DELETE FROM products WHERE product_id = ?"
            );

            $stmt->execute([$product_id]);

            header("Location: products.php?message=deleted");
            exit();

        } catch (PDOException $e) {

            $message = "Cannot delete this product because it is already used in sales records.";

        }
    }
}

// DISPLAY MESSAGE
if (isset($_GET["message"]) && $_GET["message"] === "deleted") {
    $message = "Product deleted successfully!";
}

// ADD PRODUCT
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $product_name = trim($_POST["product_name"] ?? "");
    $category_id = filter_input(
        INPUT_POST,
        "category_id",
        FILTER_VALIDATE_INT
    );

    $price = $_POST["price"] ?? "";
    $quantity = $_POST["quantity"] ?? "";
    $min_stock = $_POST["min_stock"] ?? "5";

    if (
        $product_name === "" ||
        !$category_id ||
        !is_numeric($price) ||
        !is_numeric($quantity) ||
        !is_numeric($min_stock) ||
        (float)$price < 0 ||
        (float)$quantity < 0 ||
        (float)$min_stock < 0 ||
        (float)$quantity > 2147483647 ||
        (float)$min_stock > 2147483647
    ) {

        $message = "Please enter valid product information.";

    } else {

        // Check if category exists
        $check = $conn->prepare(
            "SELECT category_id FROM categories WHERE category_id = ?"
        );

        $check->execute([$category_id]);

        if (!$check->fetch()) {

            $message = "Selected category does not exist.";

        } else {

            $sql = "INSERT INTO products
                    (product_name, category_id, price, quantity, min_stock)
                    VALUES (?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $product_name,
                $category_id,
                $price,
                $quantity,
                $min_stock
            ]);

            header("Location: products.php?message=added");
            exit();
        }
    }
}

// SUCCESS MESSAGE
if (isset($_GET["message"]) && $_GET["message"] === "added") {
    $message = "Product added successfully!";
}

// GET CATEGORIES
$stmt = $conn->query(
    "SELECT * FROM categories ORDER BY category_name ASC"
);

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// GET PRODUCTS
$sql = "SELECT products.*, categories.category_name
        FROM products
        LEFT JOIN categories
        ON products.category_id = categories.category_id
        ORDER BY products.product_id DESC";

$stmt = $conn->query($sql);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Product Management - Bea's Sari-Sari Store</title>
</head>

<body>

    <h1>Bea's Sari-Sari Store</h1>

    <h2>Product Management</h2>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
    </p>

    <a href="dashboard.php">Back to Dashboard</a> |
    <a href="../logout.php">Logout</a>

    <hr>

    <h2>Add New Product</h2>

    <?php if ($message !== ""): ?>

        <p><?php echo htmlspecialchars($message); ?></p>

    <?php endif; ?>

    <?php if (count($categories) === 0): ?>

        <p>Please add a category first.</p>

        <a href="categories.php">Go to Category Management</a>

    <?php else: ?>

        <form method="POST">

            <label>Product Name:</label><br>
            <input type="text" name="product_name" required>
            <br><br>

            <label>Category:</label><br>

            <select name="category_id" required>

                <option value="">Select Category</option>

                <?php foreach ($categories as $category): ?>

                    <option value="<?php echo $category["category_id"]; ?>">
                        <?php echo htmlspecialchars($category["category_name"]); ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <br><br>

            <label>Price (₱):</label><br>
            <input type="number" name="price" step="0.01" min="0" required>
            <br><br>

            <label>Available Quantity:</label><br>
            <input type="number" name="quantity" min="0" required>
            <br><br>

            <label>Minimum Stock:</label><br>
            <input type="number" name="min_stock" min="0" value="5" required>
            <br><br>

            <button type="submit">Add Product</button>

        </form>

    <?php endif; ?>

    <hr>

    <h2>Product List</h2>

    <table border="1" cellpadding="10">

        <tr>
            <th>ID</th>
            <th>Product Name</th>
            <th>Category</th>
            <th>Price</th>
            <th>Quantity</th>
            <th>Minimum Stock</th>
            <th>Status</th>
            <th>Action</th>
        </tr>

        <?php foreach ($products as $product): ?>

            <tr>

                <td>
                    <?php echo $product["product_id"]; ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($product["product_name"]); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($product["category_name"] ?? "Uncategorized"); ?>
                </td>

                <td>
                    ₱<?php echo number_format($product["price"], 2); ?>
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

                <td>

                    <a href="edit_product.php?id=<?php echo $product["product_id"]; ?>">
                        Edit
                    </a>

                    |

                    <a
                        href="products.php?delete=<?php echo $product["product_id"]; ?>"
                        onclick="return confirm('Are you sure you want to delete this product?');"
                    >
                        Delete
                    </a>

                </td>

            </tr>

        <?php endforeach; ?>

    </table>

</body>
</html>
