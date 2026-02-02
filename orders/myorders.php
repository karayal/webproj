<?php
session_start();
require_once '../db.php.inc';

if(!isset($_SESSION['user_id'])){
    header("Location: /project/auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['user_role'];

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'All';

$sql = "SELECT o.*, 
        CASE 
            WHEN :role = 'Client' THEN CONCAT(u2.first_name, ' ', u2.last_name)
            ELSE CONCAT(u1.first_name, ' ', u1.last_name)
        END as other_party
        FROM orders o
        JOIN users u1 ON o.client_id = u1.user_id
        JOIN users u2 ON o.freelancer_id = u2.user_id
        WHERE ";

if($role == 'Client'){
    $sql .= "o.client_id = :user_id";
} else {
    $sql .= "o.freelancer_id = :user_id";
}

if($filter != 'All'){
    $sql .= " AND o.status = :filter";
}

$sql .= " ORDER BY o.order_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':user_id', $user_id);
$stmt->bindValue(':role', $role);
if($filter != 'All'){
    $stmt->bindValue(':filter', $filter);
}
$stmt->execute();
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
<title>My Orders</title>
<link type="text/css" rel="stylesheet" href="../css/style.css"/>
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <?php include '../includes/navigation.php'; ?>
    
    <div class="main-content">
        <h2>My Orders</h2>
        
        <div class="filter-bar">
            <form method="GET" action="myorders.php" class="filter-form">
                <select name="filter" onchange="this.form.submit()">
                    <option value="All" <?= $filter == 'All' ? 'selected' : '' ?>>All Orders</option>
                    <option value="Pending" <?= $filter == 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="In Progress" <?= $filter == 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="Delivered" <?= $filter == 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                    <option value="Completed" <?= $filter == 'Completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="Cancelled" <?= $filter == 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </form>
        </div>
        
        <?php if(count($orders) > 0): ?>
            <table class="services-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Service</th>
                        <th><?= $role == 'Client' ? 'Freelancer' : 'Client' ?></th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Order Date</th>
                        <th>Expected Delivery</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($orders as $order): ?>
                        <tr>
                            <td><a href="orderdetails.php?id=<?= $order['order_id'] ?>">#<?= $order['order_id'] ?></a></td>
                            <td><?= htmlspecialchars($order['service_title']) ?></td>
                            <td><?= htmlspecialchars($order['other_party']) ?></td>
                            <td>$<?= number_format($order['price'] * 1.05, 2) ?></td>
                            <td>
                                <?php
                                $status_class = strtolower(str_replace(' ', '-', $order['status']));
                                echo '<span class="badge-status badge-' . $status_class . '">' . $order['status'] . '</span>';
                                ?>
                            </td>
                            <td><?= date('M d, Y', strtotime($order['order_date'])) ?></td>
                            <td><?= date('M d, Y', strtotime($order['expected_delivery'])) ?></td>
                            <td>
                                <a href="orderdetails.php?id=<?= $order['order_id'] ?>" class="btn-sm">View Details</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-results">
                <p>No orders found</p>
                <?php if($role == 'Client'): ?>
                    <a href="../services/browseservices.php" class="btn-primary">Browse Services</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

</body>
</html>