<?php
session_start();
require_once '../db.php.inc';

if(!isset($_GET['id'])){
    header("Location: browseservices.php");
    exit;
}

$service_id = $_GET['id'];

$stmt = $pdo->prepare("SELECT s.*, u.user_id as owner_id, u.first_name, u.last_name, u.registration_date 
                       FROM services s 
                       JOIN users u ON s.freelancer_id = u.user_id 
                       WHERE s.service_id = :id");
$stmt->execute(['id' => $service_id]);
$service = $stmt->fetch();

if(!$service){
    header("Location: browseservices.php");
    exit;
}

if($service['status'] == 'Inactive'){
    if(!isset($_SESSION['user_id']) || $_SESSION['user_id'] != $service['owner_id']){
        header("Location: browseservices.php");
        exit;
    }
}

if(isset($_COOKIE['recently_viewed'])){
    $viewed = explode(',', $_COOKIE['recently_viewed']);
    $viewed = array_diff($viewed, [$service_id]);
    $viewed[] = $service_id;
    if(count($viewed) > 4){
        $viewed = array_slice($viewed, -4);
    }
    setcookie('recently_viewed', implode(',', $viewed), time() + (30 * 24 * 60 * 60), '/');
} else {
    setcookie('recently_viewed', $service_id, time() + (30 * 24 * 60 * 60), '/');
}
?>
<!DOCTYPE html>
<html>
<head>
<title><?= htmlspecialchars($service['title']) ?></title>
<link type="text/css" rel="stylesheet" href="../css/style.css"/>
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <?php include '../includes/navigation.php'; ?>
    
    <div class="main-content">
        <div class="service-detail-layout">
            
            <div class="service-detail-left">
                
                <div class="image-gallery">
                    <img src="<?= htmlspecialchars($service['image_1']) ?>" alt="Service" class="main-image" id="mainImage">
                    
                    <div class="thumbnails">
                        <img src="<?= htmlspecialchars($service['image_1']) ?>" alt="Image 1" class="thumbnail active" onclick="changeImage('<?= htmlspecialchars($service['image_1']) ?>', this)">
                        <?php if($service['image_2']): ?>
                            <img src="<?= htmlspecialchars($service['image_2']) ?>" alt="Image 2" class="thumbnail" onclick="changeImage('<?= htmlspecialchars($service['image_2']) ?>', this)">
                        <?php endif; ?>
                        <?php if($service['image_3']): ?>
                            <img src="<?= htmlspecialchars($service['image_3']) ?>" alt="Image 3" class="thumbnail" onclick="changeImage('<?= htmlspecialchars($service['image_3']) ?>', this)">
                        <?php endif; ?>
                    </div>
                </div>
                
                <h1><?= htmlspecialchars($service['title']) ?></h1>
                
                <div class="category-breadcrumb">
                    <?= htmlspecialchars($service['category']) ?> &gt; <?= htmlspecialchars($service['subcategory']) ?>
                </div>
                
                <div class="freelancer-card">
                    <div class="freelancer-info-detail">
                        <h3><?= htmlspecialchars($service['first_name'] . ' ' . $service['last_name']) ?></h3>
                        <p>Member since <?= date('F Y', strtotime($service['registration_date'])) ?></p>
                        <a href="profile.php?id=<?= $service['owner_id'] ?>">View Profile</a>
                    </div>
                </div>
                
                <h3>About This Service</h3>
                <div class="service-description">
                    <?= nl2br(htmlspecialchars($service['description'])) ?>
                </div>
                
            </div>
            
            <div class="service-detail-right">
                <div class="booking-card">
                    <div class="price-display">
                        <span class="price-label">Starting at</span>
                        <span class="price-amount">$<?= number_format($service['price'], 2) ?></span>
                    </div>
                    
                    <div class="service-info-item">
                        ⏱ <?= $service['delivery_time'] ?> days delivery
                    </div>
                    
                    <div class="service-info-item">
                        🔄 <?= $service['revisions_included'] == 999 ? 'Unlimited' : $service['revisions_included'] ?> revisions
                    </div>
                    
                    <?php if(!isset($_SESSION['user_id'])): ?>
                        <a href="login.php" class="btn-primary booking-btn">Login to Order</a>
                    <?php elseif(isset($_SESSION['user_id']) && $_SESSION['user_id'] == $service['owner_id']): ?>
                        <a href="editservice.php?id=<?= $service_id ?>" class="btn-primary booking-btn">Edit Service</a>
                    <?php else: ?>
                        <form action="../cart/addtocart.php" method="POST">
                            <input type="hidden" name="service_id" value="<?= $service_id ?>">
                            <button type="submit" name="add_to_cart" class="btn-primary booking-btn">Add to Cart</button>
                            <button type="submit" name="order_now" class="btn-success booking-btn">Order Now</button>
                        </form>
                    <?php endif; ?>
                    
                </div>
            </div>
            
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
function changeImage(src, thumb){
    document.getElementById('mainImage').src = src;
    var thumbs = document.querySelectorAll('.thumbnail');
    thumbs.forEach(function(t){ t.classList.remove('active'); });
    thumb.classList.add('active');
}
</script>

</body>
</html>