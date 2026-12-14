
<?php
require_once "../includes/functions.php";
requireRole("cashier");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier Dashboard</title>
</head>

<body>

    <h1>Bea's Sari-Sari Store</h1>

    <h2>Cashier Dashboard</h2>

    <p>
        Welcome,
        <strong><?php echo htmlspecialchars($_SESSION["full_name"]); ?></strong>!
    </p>

    <hr>

    <h3>Cashier Menu</h3>

    <ul>
        <li>
            <a href="pos.php">Search Products and Process Sales</a>
        </li>

        <li>
            <a href="receipt.php">View Receipts</a>
        </li>
    </ul>

    <hr>

    <p>Bea's Sari-Sari Store Inventory and Sales Management System</p>

    <a href="../logout.php">Logout</a>

</body>
</html>