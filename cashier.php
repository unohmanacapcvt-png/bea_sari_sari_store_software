
<?php

require_once "../db.php";
require_once "../includes/functions.php";

requireRole("cashier");

// Get the sale ID
$sale_id = isset($_GET["sale_id"])
    ? (int) $_GET["sale_id"]
    : 0;

if ($sale_id <= 0) {
    die("Invalid receipt number.");
}

// Get sale details
$stmt = $conn->prepare("
    SELECT sales.*, users.full_name
    FROM sales
    JOIN users ON sales.user_id = users.user_id
    WHERE sales.sale_id = ?
");

$stmt->execute([$sale_id]);
$sale = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sale) {
    die("Receipt not found.");
}

// Get purchased products
$stmt = $conn->prepare("
    SELECT sale_items.*, products.product_name
    FROM sale_items
    JOIN products ON sale_items.product_id = products.product_id
    WHERE sale_items.sale_id = ?
");

$stmt->execute([$sale_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Sales Receipt</title>
</head>
<body>

<h2>Bea's Sari-Sari Store</h2>
<h3>Official Sales Receipt</h3>

<p>Receipt No: <?php echo $sale["sale_id"]; ?></p>
<p>Date: <?php echo $sale["sale_date"]; ?></p>
<p>Cashier: <?php echo htmlspecialchars($sale["full_name"]); ?></p>

<hr>

<table border="1" cellpadding="8">
<tr>
    <th>Product</th>
    <th>Quantity</th>
    <th>Price</th>
    <th>Subtotal</th>
</tr>

<?php foreach ($items as $item): ?>
<tr>
    <td><?php echo htmlspecialchars($item["product_name"]); ?></td>
    <td><?php echo $item["quantity"]; ?></td>
    <td>₱<?php echo number_format($item["unit_price"], 2); ?></td>
    <td>₱<?php echo number_format($item["subtotal"], 2); ?></td>
</tr>
<?php endforeach; ?>

</table>

<hr>

<p>Total: ₱<?php echo number_format($sale["total_amount"], 2); ?></p>

<p>Amount Paid: ₱<?php echo number_format($sale["amount_paid"], 2); ?></p>

<p>Change: ₱<?php echo number_format($sale["change_amount"], 2); ?></p>

<button onclick="window.print()">Print Receipt</button>

<br><br>

<a href="pos.php">Back to POS</a>

</body>
</html>
