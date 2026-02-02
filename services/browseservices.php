<?php
session_start();
require_once '../db.php.inc';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

$sql = "SELECT s.*, u.first_name, u.last_name FROM services s 
        JOIN users u ON s.freelancer_id = u.user_id 
        WHERE s.status = 'Active'";

if($search != ''){
    $sql .= " AND (s.title LIKE :search OR s.description LIKE :search)";
}

if($category != ''){
    $sql .= " AND s.category = :category";
}

if($sort == 'newest'){
    $sql .= " ORDER BY s.created_date DESC";
} elseif($sort == 'oldest'){
    $sql .= " ORDER BY s.created_date ASC";
} elseif($sort == 'price_low'){
    $sql .= " ORDER BY s.price ASC";
} elseif($sort == 'price_high'){
    $sql .= " ORDER BY s.price DESC";
}

$stmt = $pdo->prepare($sql);

if($search != ''){
    $stmt->bindValue(':search', '%' . $search . '%');
}
if($category != ''){
    $stmt->bindValue(':category', $category);
}

$stmt->execute();
$services = $stmt->fetchAll();

$featured_stmt = $pdo->query("SELECT s.*, u.first_name, u.last_name FROM services s 
                               JOIN users u ON s.freelancer_id = u.user_id 
                               WHERE s.status = 'Active' AND s.featured_status = 'Yes'
                               ORDER BY s.created_date DESC LIMIT 6");
$featured = $featured_stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
<title>Browse Services</title>
<link type="text/css" rel="stylesheet" href="../css/style.css"/>
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <?php include '../includes/navigation.php'; ?>
    
    <div class="main-content">
        
        <div class="filter-bar">
            <form method="GET" action="browseservices.php" class="filter-form">
                <select name="category" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <option value="Web Development" <?= $category == 'Web Development' ? 'selected' : '' ?>>Web Development</option>
                    <option value="Graphic Design" <?= $category == 'Graphic Design' ? 'selected' : '' ?>>Graphic Design</option>
                    <option value="Writing & Translation" <?= $category == 'Writing & Translation' ? 'selected' : '' ?>>Writing & Translation</option>
                    <option value="Digital Marketing" <?= $category == 'Digital Marketing' ? 'selected' : '' ?>>Digital Marketing</option>
                    <option value="Video & Animation" <?= $category == 'Video & Animation' ? 'selected' : '' ?>>Video & Animation</option>
                </select>
                
                <select name="sort" onchange="this.form.submit()">
                    <option value="newest" <?= $sort == 'newest' ? 'selected' : '' ?>>Newest First</option>
                    <option value="oldest" <?= $sort == 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                    <option value="price_low" <?= $sort == 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                    <option value="price_high" <?= $sort == 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                </select>
                
                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
            </form>
            
            <?php if($search || $category): ?>
                <div class="active-filters">
                    <?php if($search): ?>
                        <span>Search: "<?= htmlspecialchars($search) ?>"</span>
                    <?php endif; ?>
                    <?php if($category): ?>
                        <span>Category: <?= htmlspecialchars($category) ?></span>
                    <?php endif; ?>
                    <a href="browseservices.php" class="clear-filters">Clear Filters</a>
                </div>
            <?php endif; ?>
        </div>
        
        <?php if(count($featured) > 0 && !$search && !$category): ?>
            <div class="featured-section">
                <h2>Featured Services</h2>
                <div class="services-grid">
                    <?php foreach($featured as $service): ?>
                        <a href="servicedetail.php?id=<?= $service['service_id'] ?>" class="service-card">
                            <img src="<?= htmlspecialchars($service['image_1']) ?>" alt="Service" class="service-image">
                            <span class="featured-badge">Featured</span>
                            <div class="service-card-content">
                                <h3 class="service-title"><?= htmlspecialchars($service['title']) ?></h3>
                                <div class="freelancer-info">
                                    <span><?= htmlspecialchars($service['first_name'] . ' ' . $service['last_name']) ?></span>
                                </div>
                                <div class="service-category"><?= htmlspecialchars($service['category']) ?></div>
                                <div class="service-price">Starting at $<?= number_format($service['price'], 2) ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <h2><?= $search || $category ? 'Search Results' : 'All Services' ?> (<?= count($services) ?>)</h2>
        
        <?php if(count($services) > 0): ?>
            <div class="services-grid">
                <?php foreach($services as $service): ?>
                    <a href="servicedetail.php?id=<?= $service['service_id'] ?>" class="service-card">
                        <img src="<?= htmlspecialchars($service['image_1']) ?>" alt="Service" class="service-image">
                        <?php if($service['featured_status'] == 'Yes'): ?>
                            <span class="featured-badge">Featured</span>
                        <?php endif; ?>
                        <div class="service-card-content">
                            <h3 class="service-title"><?= htmlspecialchars($service['title']) ?></h3>
                            <div class="freelancer-info">
                                <span><?= htmlspecialchars($service['first_name'] . ' ' . $service['last_name']) ?></span>
                            </div>
                            <div class="service-category"><?= htmlspecialchars($service['category']) ?></div>
                            <div class="service-price">Starting at $<?= number_format($service['price'], 2) ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-results">
                <p>No services found matching your criteria.</p>
                <a href="/project/services/browseservices.php" class="btn-primary">Show All Services</a>
            </div>
        <?php endif; ?>
        
    </div>
</div>

<?php include '../includes/footer.php'; ?>

</body>
</html>