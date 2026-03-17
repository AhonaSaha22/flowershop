<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'connect.php';

$message = '';
$messageType = '';

if(isset($_POST['process_payment']))
{
    // Sanitize and validate inputs
    $order_id = trim($_POST['order_id']);
    $amount = trim($_POST['amount']);
    $payment_method = trim($_POST['payment_method']);
    $transaction_id = trim($_POST['transaction_id']);
    
    // Validation
    if(empty($order_id) || empty($amount) || empty($payment_method) || empty($transaction_id))
    {
        $message = "All fields are required";
        $messageType = "error";
    }
    elseif(!is_numeric($amount) || $amount <= 0)
    {
        $message = "Invalid amount";
        $messageType = "error";
    }
    else
    {
        // Check if order exists
        $checkOrder = "SELECT * FROM orders WHERE id = ?";
        $stmt = mysqli_prepare($conn, $checkOrder);
        mysqli_stmt_bind_param($stmt, "i", $order_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if(mysqli_num_rows($result) == 0)
        {
            $message = "Order not found";
            $messageType = "error";
        }
        else
        {
            // Use prepared statement to prevent SQL injection
            $sql = "INSERT INTO payments (order_id, amount, payment_method, transaction_id, payment_date) VALUES (?, ?, ?, ?, NOW())";
            $stmt = mysqli_prepare($conn, $sql);
            
            if($stmt)
            {
                mysqli_stmt_bind_param($stmt, "idss", $order_id, $amount, $payment_method, $transaction_id);
                
                if(mysqli_stmt_execute($stmt))
                {
                    // Update order status to paid
                    $updateOrder = "UPDATE orders SET status = 'paid' WHERE id = ?";
                    $updateStmt = mysqli_prepare($conn, $updateOrder);
                    mysqli_stmt_bind_param($updateStmt, "i", $order_id);
                    mysqli_stmt_execute($updateStmt);
                    mysqli_stmt_close($updateStmt);
                    
                    $message = "Payment Processed Successfully";
                    $messageType = "success";
                }
                else
                {
                    $message = "Error: " . mysqli_stmt_error($stmt);
                    $messageType = "error";
                }
                mysqli_stmt_close($stmt);
            }
            else
            {
                $message = "Error preparing statement: " . mysqli_error($conn);
                $messageType = "error";
            }
        }
    }
}

// Fetch all pending orders
$pendingOrders = "SELECT * FROM orders WHERE status = 'pending'";
$ordersResult = mysqli_query($conn, $pendingOrders);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Process Payment - Flower Shop</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
        }
        .form-container {
            border: 1px solid #ddd;
            padding: 20px;
            border-radius: 5px;
        }
        input[type="text"], input[type="number"], select, input[type="submit"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }
        input[type="submit"] {
            background-color: #4CAF50;
            color: white;
            cursor: pointer;
        }
        input[type="submit"]:hover {
            background-color: #45a049;
        }
        .success {
            color: green;
            padding: 10px;
            margin-bottom: 20px;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 4px;
        }
        .error {
            color: red;
            padding: 10px;
            margin-bottom: 20px;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 4px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        table, th, td {
            border: 1px solid #ddd;
        }
        th, td {
            padding: 10px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Process Payment</h2>
        
        <?php if($message != ''): ?>
            <div class="<?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <label for="order_id">Order ID:</label>
            <input type="number" id="order_id" name="order_id" required><br>
            
            <label for="amount">Amount:</label>
            <input type="number" id="amount" name="amount" step="0.01" required><br>
            
            <label for="payment_method">Payment Method:</label>
            <select id="payment_method" name="payment_method" required>
                <option value="">Select Payment Method</option>
                <option value="Credit Card">Credit Card</option>
                <option value="Debit Card">Debit Card</option>
                <option value="Bank Transfer">Bank Transfer</option>
                <option value="PayPal">PayPal</option>
            </select><br>
            
            <label for="transaction_id">Transaction ID:</label>
            <input type="text" id="transaction_id" name="transaction_id" required><br>
            
            <input type="submit" name="process_payment" value="Process Payment">
        </form>
        
        <h3>Pending Orders</h3>
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>User ID</th>
                    <th>Total Amount</th>
                    <th>Order Date</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if($ordersResult && mysqli_num_rows($ordersResult) > 0) {
                    while($row = mysqli_fetch_assoc($ordersResult)) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['user_id']) . "</td>";
                        echo "<td>$" . htmlspecialchars($row['total_amount']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['order_date']) . "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='4'>No pending orders</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</body>
</html>
