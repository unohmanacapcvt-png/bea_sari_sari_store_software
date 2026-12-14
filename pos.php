
<?php

require_once "../db.php";
require_once "../includes/functions.php";

requireRole("cashier");

// Initialize cart
if (!isset($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}

$message = "";

// ADD TO CART
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["add_to_cart"])) {

    $product_id = (int) $_POST["product_id"];
    $quantity = (int) $_POST["quantity"];

    if ($product_id <= 0 || $quantity <= 0) {
        $message = "Invalid product or quantity.";
    } else {

        $stmt = $conn->prepare("
            SELECT * FROM products
            WHERE product_id = ?
        ");

        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            $message = "Product not found.";
        } elseif ($product["quantity"] < 1) {
            $message = "Product is out of stock.";
        } else {

            $current_quantity =
                $_SESSION["cart"][$product_id] ?? 0;

            if ($current_quantity + $quantity > $product["quantity"]) {
                $message = "Not enough stock available.";
            } else {

                $_SESSION["cart"][$product_id] =
                    $current_quantity + $quantity;

                $message = "Product added to cart!";
            }
        }
    }
}

// REMOVE FROM CART
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["remove_from_cart"])) {

    $product_id = (int) $_POST["product_id"];

    unset($_SESSION["cart"][$product_id]);

    $message = "Product removed from cart.";
}

// CHECKOUT
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["checkout"])) {

    $amount_paid = (float) $_POST["amount_paid"];

    if (empty($_SESSION["cart"])) {

        $message = "Your cart is empty.";

    } elseif ($amount_paid < 0) {

        $message = "Invalid payment amount.";

    } else {

        try {

            $conn->beginTransaction();

            $total_amount = 0;
            $cart_items = [];

            // Check products and stock again
            foreach ($_SESSION["cart"] as $product_id => $quantity) {

                $stmt = $conn->prepare("
                    SELECT * FROM products
                    WHERE product_id = ?
                    FOR UPDATE
                ");

                $stmt->execute([(int) $product_id]);

                $product = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$product) {
                    throw new Exception("A product no longer exists.");
                }

                if ($quantity <= 0 || $product["quantity"] < $quantity) {
                    throw new Exception(
                        "Insufficient stock for " .
                        $product["product_name"]
                    );
                }

                $subtotal = (float) $product["price"] * $quantity;

                $total_amount += $subtotal;

                $cart_items[] = [
                    "product_id" => $product_id,
                    "product_name" => $product["product_name"],
                    "quantity" => $quantity,
                    "price" => $product["price"],
                    "subtotal" => $subtotal
                ];
            }

            // Check payment
            if ($amount_paid < $total_amount) {
                throw new Exception("Insufficient payment.");
            }

            $change_amount = $amount_paid - $total_amount;

            // Save sale
            $stmt = $conn->prepare("
                INSERT INTO sales
                (user_id, total_amount, amount_paid, change_amount)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->execute([
                $_SESSION["user_id"],
                $total_amount,
                $amount_paid,
                $change_amount
            ]);

            $sale_id = $conn->lastInsertId();

            // Save sale items and deduct stock
            foreach ($cart_items as $item) {

                $stmt = $conn->prepare("
                    INSERT INTO sale_items
                    (sale_id, product_id, quantity, unit_price, subtotal)
                    VALUES (?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $sale_id,
                    $item["product_id"],
                    $item["quantity"],
                    $item["price"],
                    $item["subtotal"]
                ]);

                $stmt = $conn->prepare("
                    UPDATE products
                    SET quantity = quantity - ?
                    WHERE product_id = ?
                ");

                $stmt->execute([
                    $item["quantity"],
                    $item["product_id"]
                ]);

                // Record stock movement
                $stmt = $conn->prepare("
                    INSERT INTO stock_movements
                    (product_id, user_id, movement_type, quantity, remarks)
                    VALUES (?, ?, 'stock_out', ?, ?)
                ");

                $stmt->execute([
                    $item["product_id"],
                    $_SESSION["user_id"],
                    $item["quantity"],
                    "Sale transaction #" . $sale_id
                ]);
            }

            // Commit transaction
            $conn->commit();

            // Clear cart
            $_SESSION["cart"] = [];

            // Open receipt automatically
            header(
                "Location: receipt.php?sale_id=" . $sale_id
            );

            exit();

        } catch (Exception $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $message = "Checkout failed: " . $e->getMessage();
        }
    }
}

// GET AVAILABLE PRODUCTS
$stmt = $conn->query("
    SELECT * FROM products
    WHERE quantity > 0
    ORDER BY product_name ASC
");

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// GET CART DETAILS
$cart_items = [];
$total_amount = 0;

foreach ($_SESSION["cart"] as $product_id => $quantity) {

    $stmt = $conn->prepare("
        SELECT * FROM products
        WHERE product_id = ?
    ");

    $stmt->execute([(int) $product_id]);

    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product) {

        $subtotal = (float) $product["price"] * $quantity;

        $cart_items[] = [
            "product_id" => $product["product_id"],
            "product_name" => $product["product_name"],
            "price" => $product["price"],
            "quantity" => $quantity,
            "subtotal" => $subtotal
        ];

        $total_amount += $subtotal;
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Cashier POS</title>
</head>

<body>

<h1>Point of Sale</h1>

<p>
    Welcome,
    <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
</p>

<p>
    <a href="dashboard.php">Back to Dashboard</a> |
    <a href="../logout.php">Logout</a>
</p>

<hr>

<?php if (!empty($message)): ?>
    <p>
        <?php echo htmlspecialchars($message); ?>
    </p>
<?php endif; ?>

<h2>Available Products</h2>

<table border="1" cellpadding="8">

<tr>
    <th>Product</th>
    <th>Price</th>
    <th>Available Stock</th>
    <th>Quantity</th>
    <th>Action</th>
</tr>

<?php foreach ($products as $product): ?>

<tr>

    <td>
        <?php echo htmlspecialchars($product["product_name"]); ?>
    </td>

    <td>
        ₱<?php echo number_format($product["price"], 2); ?>
    </td>

    <td>
        <?php echo (int) $product["quantity"]; ?>
    </td>

    <td>
        <form method="POST">

            <input
                type="hidden"
                name="product_id"
                value="<?php echo (int) $product["product_id"]; ?>"
            >

            <input
                type="number"
                name="quantity"
                min="1"
                max="<?php echo (int) $product["quantity"]; ?>"
                value="1"
                required
            >

            <button type="submit" name="add_to_cart">
                Add to Cart
            </button>

        </form>
    </td>

    <td>Available</td>

</tr>

<?php endforeach; ?>

</table>

<hr>

<h2>Shopping Cart</h2>

<table border="1" cellpadding="8">

<tr>
    <th>Product</th>
    <th>Price</th>
    <th>Quantity</th>
    <th>Subtotal</th>
    <th>Action</th>
</tr>

<?php if (empty($cart_items)): ?>

<tr>
    <td colspan="5">Your cart is empty.</td>
</tr>

<?php else: ?>

<?php foreach ($cart_items as $item): ?>

<tr>

    <td>
        <?php echo htmlspecialchars($item["product_name"]); ?>
    </td>

    <td>
        ₱<?php echo number_format($item["price"], 2); ?>
    </td>

    <td>
        <?php echo (int) $item["quantity"]; ?>
    </td>

    <td>
        ₱<?php echo number_format($item["subtotal"], 2); ?>
    </td>

    <td>

        <form method="POST">

            <input
                type="hidden"
                name="product_id"
                value="<?php echo (int) $item["product_id"]; ?>"
            >

            <button type="submit" name="remove_from_cart">
                Remove
            </button>

        </form>

    </td>

</tr>

<?php endforeach; ?>

<?php endif; ?>

</table>

<h3>
    Total Amount:
    ₱<?php echo number_format($total_amount, 2); ?>
</h3>

<hr>

<h2>Checkout</h2>

<form method="POST">

    <label>Amount Paid:</label>

    <input
        type="number"
        name="amount_paid"
        min="0"
        step="0.01"
        required
    >

    <button
        type="submit"
        name="checkout"
        <?php echo empty($cart_items) ? "disabled" : ""; ?>
    >
        Checkout
    </button>

</form>

</body>
</html>