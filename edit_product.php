
<?php

require_once "../db.php";
require_once "../includes/functions.php";

requireRole("store_owner");

// Get product ID from URL
$product_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$product_id) {
    die("Invalid product ID.");
}

// Get product information
$stmt = $conn->prepare(
    "SELECT * FROM products WHERE product_id = ?"
);

$stmt->execute([$product_id]);

$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    die("Product not found.");
}

$message = "";

// Update product
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $product_name = trim($_POST["product_name"] ?? "");
    $category_id = filter_input(INPUT_POST, "category_id", FILTER_VALIDATE_INT);
    $price = $_POST["price"] ?? "";
    $quantity = $_POST["quantity"] ?? "";
    $min_stock = $_POST["min_stock"] ?? "";

    if (
        $product_name === "" ||
        !$category_id ||
        !is_numeric($price) ||
        !is_numeric($quantity) ||
        !is_numeric($min_stock) ||
        $price < 0 ||
        $quantity < 0 ||
        $min_stock < 0
    ) {

        $message = "Please enter valid information.";

    } else {

        $sql = "UPDATE products
                SET product_name = ?,
                    category_id = ?,
                    price = ?,
                    quantity = ?,
                    min_stock = ?
                WHERE product_id = ?";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            $product_name,
            $category_id,
            $price,
            $quantity,
            $min_stock,
            $product_id
        ]);

        header("Location: products.php");
        exit();
    }
}

// Get categories
$stmt = $conn->query(
    "SELECT * FROM categories ORDER BY category_name"
);

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Edit Product</title>
</head>

<body>

    <h1>Edit Product</h1>

    <p><?php echo htmlspecialchars($message); ?></p>

    <form method="POST">

        <label>Product Name:</label><br>
        <input type="text" name="product_name"
            value="<?php echo htmlspecialchars($product["product_name"]); ?>"
            required>
        <br><br>

        <label>Category:</label><br>

        <select name="category_id" required>

            <?php foreach ($categories as $category): ?>

                <option value="<?php echo $category["category_id"]; ?>"
                    <?php echo ($category["category_id"] == $product["category_id"]) ? "selected" : ""; ?>>

                    <?php echo htmlspecialchars($category["category_name"]); ?>

                </option>

            <?php endforeach; ?>

        </select>

        <br><br>

        <label>Price:</label><br>
        <input type="number" name="price" step="0.01" min="0"
            value="<?php echo $product["price"]; ?>" required>
        <br><br>

        <label>Quantity:</label><br>
        <input type="number" name="quantity" min="0"
            value="<?php echo $product["quantity"]; ?>" required>
        <br><br>

        <label>Minimum Stock:</label><br>
        <input type="number" name="min_stock" min="0"
            value="<?php echo $product["min_stock"]; ?>" required>
        <br><br>

        <button type="submit">Update Product</button>

    </form>

    <br>

    <a href="products.php">Back to Product List</a>

</body>
</html>
