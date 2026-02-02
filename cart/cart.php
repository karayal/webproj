<?php
session_start();
require_once '../db.php.inc';

if(!isset($_SESSION['user_id'])){
    header("Location: /project/auth/login.php");
    exit;
}

if(isset($_GET['remove'])){
    $remove_id = $_GET['remove'];
    foreach($_SESSION['cart'] as $key => $item){
        if($item['service_id'] == $remove_id){
            unset($_SESSION['cart'][$key]);
            $_SESSION['cart'] = array_values($_SESSION['cart']);
            $_SESSION['success'] = 'Service removed from cart';
            break;
        }
    }
    header("Location: /project/cart/cart.php");
    exit;
}

$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];

$subtotal = 0;
foreach($cart as $item){
    $subtotal += $item['price'];
}
$service_fee = $subtotal * 0.05;
$total = $subtotal + $service_fee;

$recently_viewed = [];
if(isset($_COOKIE['recently_viewed'])){
    $ids = explode(',', $_COOKIE['recently_viewed']);
    $ids = array_slice($ids, -4);
    if(count($ids) > 0){
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT s.*, u.first_name, u.last_name 
                               FROM services s 
                               JOIN users u ON s.freelancer_id = u.user_id 
                               WHERE s.service_id IN ($placeholders) AND s.status = 'Active'");
        $stmt->execute($ids);
        $recently_viewed = $stmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Shopping Cart</title>
<link type="text/css" rel="stylesheet" href="../css/style.css"/>
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <?php include '../includes/navigation.php'; ?>
    
    <div class="main-content">
        <h2>Shopping Cart</h2>
        
        <?php if(isset($_SESSION['success'])): ?>
            <div class="message-success"><?= $_SESSION['success'] ?></div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="message-error"><?= $_SESSION['error'] ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <?php if(count($cart) > 0): ?>
            
            <div class="cart-layout">
                <div class="cart-main">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Service</th>
                                <th>Freelancer</th>
                                <th>Category</th>
                                <th>Delivery</th>
                                <th>Revisions</th>
                                <th>Price</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($cart as $item): ?>
                                <tr>
                                    <td>
                                        <div class="cart-service-info">
                                            <img src="<?= htmlspecialchars($item['image_1']) ?>" alt="Service" class="cart-thumbnail">
                                            <a href="../services/servicedetail.php?id=<?= $item['service_id'] ?>"><?= htmlspecialchars($item['title']) ?></a>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($item['freelancer_name']) ?></td>
                                    <td><?= htmlspecialchars($item['category']) ?></td>
                                    <td><?= $item['delivery_time'] ?> days</td>
                                    <td><?= $item['revisions_included'] == 999 ? 'Unlimited' : $item['revisions_included'] ?></td>
                                    <td class="cart-price">$<?= number_format($item['price'], 2) ?></td>
                                    <td>
                                        <a href="cart.php?remove=<?= $item['service_id'] ?>" class="btn-danger-sm" onclick="return confirm('Remove this service?')">Remove</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="cart-sidebar">
                    <div class="cart-summary">
                        <h3>Order Summary</h3>
                        
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span>$<?= number_format($subtotal, 2) ?></span>
                        </div>
                        
                        <div class="summary-row">
                            <span>Service Fee (5%)</span>
                            <span>$<?= number_format($service_fee, 2) ?></span>
                        </div>
                        
                        <div class="summary-row summary-total">
                            <span>Total</span>
                            <span>$<?= number_format($total, 2) ?></span>
                        </div>
                        
                        <a href="checkout.php" class="btn-primary checkout-btn">Proceed to Checkout</a>
                    </div>
                </div>
            </div>
            
        <?php else: ?>
            
            <div class="empty-cart">
                <div class="empty-cart-icon">🛒</div>
                <h3>Your cart is empty</h3>
                <p>Browse our services and add items to get started</p>
                <a href="../services/browseservices.php" class="btn-primary">Browse Services</a>
            </div>
            
            <?php if(count($recently_viewed) > 0): ?>
                <div class="recently-viewed-section">
                    <h3>Recently Viewed Services</h3>
                    <div class="services-grid">
                        <?php foreach($recently_viewed as $service): ?>
                            <a href="../services/servicedetail.php?id=<?= $service['service_id'] ?>" class="service-card">
                                <img src="<?= htmlspecialchars($service['image_1']) ?>" alt="Service" class="service-image">
                                <div class="service-card-content">
                                    <h3 class="service-title"><?= htmlspecialchars($service['title']) ?></h3>
                                    <div class="freelancer-info">
                                        <span><?= htmlspecialchars($service['first_name'] . ' ' . $service['last_name']) ?></span>
                                    </div>
                                    <div class="service-price">Starting at $<?= number_format($service['price'], 2) ?></div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

</body>
</html>