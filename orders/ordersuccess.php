<?php
session_start();
require_once '../db.php.inc';

if(!isset($_SESSION['user_id']) || !isset($_SESSION['order_success'])){
    header("Location: /project/index.php");
    exit;
}

$order_ids = $_SESSION['order_success'];

$placeholders = implode(',', array_fill(0, count($order_ids), '?'));
$stmt = $pdo->prepare("SELECT o.*, u.first_name, u.last_name FROM orders o JOIN users u ON o.freelancer_id = u.user_id WHERE o.order_id IN ($placeholders)");
$stmt->execute($order_ids);
$orders = $stmt->fetchAll();

$total_amount = 0;
foreach($orders as $order){
    $total_amount += $order['price'] * 1.05;
}

unset($_SESSION['order_success']);
?>
<!DOCTYPE html>
<html>
<head>
<title>Order Success</title>
<link type="text/css" rel="stylesheet" href="../css/style.css"/>
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <?php include '../includes/navigation.php'; ?>
    
    <div class="main-content">
        
        <div class="success-banner">
            <div class="success-icon">✓</div>
            <h1>Orders Placed Successfully!</h1>
            <p>You have placed <?= count($orders) ?> order(s)</p>
            <p class="total-amount">Total: $<?= number_format($total_amount, 2) ?></p>
        </div>
        
        <div class="order-cards-container">
            <?php foreach($orders as $order): ?>
                <div class="order-success-card">
                    <h3>Order #<?= $order['order_id'] ?></h3>
                    <p><strong>Service:</strong> <?= htmlspecialchars($order['service_title']) ?></p>
                    <p><strong>Freelancer:</strong> <?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name']) ?></p>
                    <p><strong>Status:</strong> <span class="badge-status badge-pending">Pending</span></p>
                    <p><strong>Total:</strong> $<?= number_format($order['price'] * 1.05, 2) ?></p>
                    <p><strong>Expected Delivery:</strong> <?= date('M d, Y', strtotime($order['expected_delivery'])) ?></p>
                    <a href="orderdetails.php?id=<?= $order['order_id'] ?>" class="btn-primary">View Order Details</a>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="success-actions">
            <a href="/project/orders/myorders.php" class="btn-primary">View All Orders</a>
            <a href="/project/services/browseservices.php" class="btn-secondary">Browse More Services</a>
        </div>
        
    </div>
</div>

<?php include '../includes/footer.php'; ?>

</body>
</html>