
<?php

require_once "../db.php";
require_once "../includes/functions.php";

requireRole("store_owner");

// Selected report date
$selected_date = $_GET["date"] ?? date("Y-m-d");

// Validate date format
$date_object = DateTime::createFromFormat("Y-m-d", $selected_date);

if (!$date_object || $date_object->format("Y-m-d") !== $selected_date) {
    $selected_date = date("Y-m-d");
}

// Get total sales and transaction count
$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_transactions,
        COALESCE(SUM(total_amount), 0) AS total_sales
    FROM sales
    WHERE DATE(sale_date) = ?
");

$stmt->execute([$selected_date]);
$summary = $stmt->fetch(PDO::FETCH_ASSOC);

// Get sales transactions for selected date
$stmt = $conn->prepare("
    SELECT
        sales.sale_id,
        sales.sale_date,
        sales.total_amount,
        sales.amount_paid,
        sales.change_amount,
        users.full_name
    FROM sales
    INNER JOIN users
        ON sales.user_id = users.user_id
    WHERE DATE(sales.sale_date) = ?
    ORDER BY sales.sale_date DESC
");

$stmt->execute([$selected_date]);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all-time sales summary
$stmt = $conn->query("
    SELECT
        COUNT(*) AS total_transactions,
        COALESCE(SUM(total_amount), 0) AS total_sales
    FROM sales
");

$overall = $stmt->fetch(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>

    <title>Sales Reports</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            margin: 30px;
        }

        .summary {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .card {
            border: 1px solid #ccc;
            padding: 20px;
            width: 220px;
            border-radius: 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            border: 1px solid #ccc;
            padding: 10px;
            text-align: left;
        }

        th {
            background-color: #eeeeee;
        }

        button {
            padding: 8px 15px;
            cursor: pointer;
        }

        @media print {
            button, .back-link, form {
                display: none;
            }
        }

    </style>

</head>

<body>

<h1>Sales Reports</h1>

<p>
    Welcome,
    <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
</p>

<p class="back-link">
    <a href="dashboard.php">Back to Dashboard</a> |
    <a href="../logout.php">Logout</a>
</p>

<hr>

<h2>Overall Sales Summary</h2>

<div class="summary">

    <div class="card">

        <h3>Total Revenue</h3>

        <h2>
            ₱<?php echo number_format($overall["total_sales"], 2); ?>
        </h2>

    </div>

    <div class="card">

        <h3>Total Transactions</h3>

        <h2>
            <?php echo (int) $overall["total_transactions"]; ?>
        </h2>

    </div>

</div>

<hr>

<h2>Daily Sales Report</h2>

<form method="GET">

    <label>Select Date:</label>

    <input
        type="date"
        name="date"
        value="<?php echo htmlspecialchars($selected_date); ?>"
        required
    >

    <button type="submit">Generate Report</button>

</form>

<div class="summary">

    <div class="card">

        <h3>Sales for Selected Date</h3>

        <h2>
            ₱<?php echo number_format($summary["total_sales"], 2); ?>
        </h2>

    </div>

    <div class="card">

        <h3>Transactions</h3>

        <h2>
            <?php echo (int) $summary["total_transactions"]; ?>
        </h2>

    </div>

</div>

<hr>

<h2>Transaction History</h2>

<p>
    Report Date:
    <?php echo htmlspecialchars($selected_date); ?>
</p>

<table>

    <tr>
        <th>Sale ID</th>
        <th>Date and Time</th>
        <th>Cashier</th>
        <th>Total Amount</th>
        <th>Amount Paid</th>
        <th>Change</th>
    </tr>

    <?php if (empty($sales)): ?>

    <tr>
        <td colspan="6">
            No sales transactions found for this date.
        </td>
    </tr>

    <?php else: ?>

        <?php foreach ($sales as $sale): ?>

        <tr>

            <td>
                <?php echo (int) $sale["sale_id"]; ?>
            </td>

            <td>
                <?php echo htmlspecialchars($sale["sale_date"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($sale["full_name"]); ?>
            </td>

            <td>
                ₱<?php echo number_format($sale["total_amount"], 2); ?>
            </td>

            <td>
                ₱<?php echo number_format($sale["amount_paid"], 2); ?>
            </td>

            <td>
                ₱<?php echo number_format($sale["change_amount"], 2); ?>
            </td>

        </tr>

        <?php endforeach; ?>

    <?php endif; ?>

</table>

<br>

<button onclick="window.print()">Print Sales Report</button>

</body>
</html>