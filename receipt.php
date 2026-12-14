
<?php

require_once "../db.php";
require_once "../includes/functions.php";

requireRole("cashier");

// Get receipt ID
$sale_id = isset($_GET["sale_id"])
    ? (int) $_GET["sale_id"]
    : 0;

if ($sale_id <= 0) {
    die("Invalid receipt number.");
}

// Get sale information
$stmt = $conn->prepare("
    SELECT sales.*, users.full_name
    FROM sales
    INNER JOIN users
        ON sales.user_id = users.user_id
    WHERE sales.sale_id = ?
    AND sales.user_id = ?
");

$stmt->execute([
    $sale_id,
    $_SESSION["user_id"]
]);

$sale = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sale) {
    die("Receipt not found or you are not authorized to view it.");
}

// Get purchased products
$stmt = $conn->prepare("
    SELECT sale_items.*, products.product_name
    FROM sale_items
    INNER JOIN products
        ON sale_items.product_id = products.product_id
    WHERE sale_items.sale_id = ?
");

$stmt->execute([$sale_id]);

$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Sales Receipt</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 30px;
        }

        .receipt {
            width: 400px;
            margin: auto;
            border: 1px solid #ccc;
            padding: 20px;
        }

        h2, h3, p {
            text-align: center;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 8px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        .total {
            text-align: right;
            font-weight: bold;
        }

        @media print {
            button, .back-link {
                display: none;
            }
        }
    </style>
</head>

<body>

<div class="receipt">

    <h2>Bea's Sari-Sari Store</h2>
    <h3>SALES RECEIPT</h3>

    <hr>

    <p>Receipt No: <?php echo (int) $sale["sale_id"]; ?></p>

    <p>
        Date:
        <?php echo htmlspecialchars($sale["sale_date"]); ?>
    </p>

    <p>
        Cashier:
        <?php echo htmlspecialchars($sale["full_name"]); ?>
    </p>

    <hr>

    <table>

        <tr>
            <th>Product</th>
            <th>Qty</th>
            <th>Price</th>
            <th>Subtotal</th>
        </tr>

        <?php foreach ($items as $item): ?>

        <tr>
            <td>
                <?php echo htmlspecialchars($item["product_name"]); ?>
            </td>

            <td>
                <?php echo (int) $item["quantity"]; ?>
            </td>

            <td>
                ₱<?php echo number_format($item["unit_price"], 2); ?>
            </td>

            <td>
                ₱<?php echo number_format($item["subtotal"], 2); ?>
            </td>
        </tr>

        <?php endforeach; ?>

    </table>

    <hr>

    <p class="total">
        Total: ₱<?php echo number_format($sale["total_amount"], 2); ?>
    </p>

    <p>
        Amount Paid:
        ₱<?php echo number_format($sale["amount_paid"], 2); ?>
    </p>

    <p>
        Change:
        ₱<?php echo number_format($sale["change_amount"], 2); ?>
    </p>

    <hr>

    <h3>Thank you for shopping!</h3>

    <button onclick="window.print()">
        Print Receipt
    </button>

    <p class="back-link">
        <a href="pos.php">Back to POS</a>
    </p>

</div>

</body>
</html>
