<?php


require_once __DIR__ . '/../session_bootstrap.php';
require_once "../connection.php"; 

/* ===============================
    SECURITY: LOGIN + ROLE CHECK
   =============================== */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'delivery') {
    header("Location: ../login.php");
    exit();
}

if (!$connect || !isset($_GET['id'])) {
    header("Location: current_delivery.php");
    exit();
}

$orderId    = (int) $_GET['id'];
$deliveryId = (int) $_SESSION['user_id'];

/* ===============================
    DATABASE TRANSACTION
   =============================== */
mysqli_begin_transaction($connect);

try {
    // Fetch the verified order and its payment method.
    $fetchSql = "SELECT o.cust_id, o.final_price, o.del_id, o.order_date, o.status,
                        pm.method AS payment_method
                 FROM `Order` o
                 LEFT JOIN Payment_Method pm ON pm.order_id = o.order_id
                 WHERE o.order_id = ? AND o.del_id = ? LIMIT 1";
    $stmtFetch = mysqli_prepare($connect, $fetchSql);
    mysqli_stmt_bind_param($stmtFetch, "ii", $orderId, $deliveryId);
    mysqli_stmt_execute($stmtFetch);
    $res = mysqli_stmt_get_result($stmtFetch);
    $orderData = mysqli_fetch_assoc($res);

    if ($orderData) {
        if ($orderData['status'] === 'delivered') {
            throw new Exception('This order has already been marked delivered.');
        }

        $custId = (int)$orderData['cust_id'];
        $deliveryPersonId = (int)$orderData['del_id'];
        $amount = (float)$orderData['final_price'];
        $saleDate = date('Y-m-d', strtotime($orderData['order_date']));
        $saleTime = date('H:i:s', strtotime($orderData['order_date']));
        $paymentMethod = $orderData['payment_method'] ?? '';

        $stmtItems = mysqli_prepare($connect, 'SELECT COALESCE(SUM(quantity), 0) FROM Order_item WHERE order_id = ?');
        mysqli_stmt_bind_param($stmtItems, 'i', $orderId);
        mysqli_stmt_execute($stmtItems);
        mysqli_stmt_bind_result($stmtItems, $itemsCount);
        mysqli_stmt_fetch($stmtItems);
        mysqli_stmt_close($stmtItems);

        // Update the order; sales are recorded in PHP because this host does
        // not grant TRIGGER privilege to its shared MySQL accounts.
        $sqlOrder = "UPDATE `Order` SET status = 'delivered' WHERE order_id = ? AND del_id = ? AND status <> 'delivered'";
        $stmtOrder = mysqli_prepare($connect, $sqlOrder);
        mysqli_stmt_bind_param($stmtOrder, 'ii', $orderId, $deliveryId);
        if (!mysqli_stmt_execute($stmtOrder) || mysqli_stmt_affected_rows($stmtOrder) !== 1) {
            throw new Exception('Could not update this order status.');
        }

        $sqlSales = 'INSERT INTO Sales (order_id, sale_date, sale_time, total_amount, payment_method, customer_id, delivery_person_id, items_count)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE sale_date=VALUES(sale_date), sale_time=VALUES(sale_time), total_amount=VALUES(total_amount), payment_method=VALUES(payment_method), customer_id=VALUES(customer_id), delivery_person_id=VALUES(delivery_person_id), items_count=VALUES(items_count)';
        $stmtSales = mysqli_prepare($connect, $sqlSales);
        mysqli_stmt_bind_param($stmtSales, 'issdsiii', $orderId, $saleDate, $saleTime, $amount, $paymentMethod, $custId, $deliveryPersonId, $itemsCount);
        if (!mysqli_stmt_execute($stmtSales)) {
            throw new Exception('Could not write the sales record.');
        }

        // 4. Update Delivery Person Status to 'available'
        $sqlDelivery = "UPDATE Delivery_person SET status = 'available' WHERE del_id = ?";
        $stmtDel = mysqli_prepare($connect, $sqlDelivery);
        mysqli_stmt_bind_param($stmtDel, "i", $deliveryId);
        if (!mysqli_stmt_execute($stmtDel)) {
            throw new Exception('Could not update delivery person availability.');
        }

        // Commit all changes to the database
        mysqli_commit($connect);
        
    } else {
        throw new Exception("Order not found or not assigned to you.");
    }

} catch (Exception $e) {
    // Rollback if any query fails
    mysqli_rollback($connect);
    error_log('Delivery completion failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to complete this delivery. Please contact the manager.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Complete</title>
    <style>
        body { 
            font-family: 'Segoe UI', Arial; 
            background: #2c3e50; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh; 
            margin: 0; 
        }
        .msg-box { 
            background: white; 
            padding: 40px; 
            border-radius: 10px; 
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3); 
            width: 350px; 
        }
        h1 { color: #27ae60; margin: 0; }
        p { color: #333; font-size: 1.1rem; }
    </style>
</head>
<body>
    <div class="msg-box">
        <h1>✔ Success!</h1>
        <p>Order marked as delivered and sales recorded.</p>
        <p><small>Redirecting...</small></p>
    </div>
    <script>
        setTimeout(function() {
            window.location.href = 'assigned_order.php';
        }, 2000);
    </script>
</body>
</html>
