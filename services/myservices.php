<?php
session_start();
require_once '../db.php.inc';

if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'Freelancer'){
    header("Location: /project/auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

if(isset($_GET['action']) && isset($_GET['id'])){
    $service_id = $_GET['id'];
    $action = $_GET['action'];
    
    $stmt = $pdo->prepare("SELECT * FROM services WHERE service_id = :id AND freelancer_id = :user");
    $stmt->execute(['id' => $service_id, 'user' => $user_id]);
    $service = $stmt->fetch();
    
    if($service){
        if($action == 'activate'){
            $stmt = $pdo->prepare("UPDATE services SET status = 'Active' WHERE service_id = :id");
            $stmt->execute(['id' => $service_id]);
            $_SESSION['success'] = 'Service activated successfully';
        }
        elseif($action == 'deactivate'){
            $stmt = $pdo->prepare("UPDATE services SET status = 'Inactive', featured_status = 'No' WHERE service_id = :id");
            $stmt->execute(['id' => $service_id]);
            $_SESSION['success'] = 'Service deactivated successfully';
        }
        elseif($action == 'toggle_featured'){
            if($service['status'] == 'Inactive'){
                $_SESSION['error'] = 'Cannot feature inactive service';
            } else {
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM services WHERE freelancer_id = :user AND featured_status = 'Yes'");
                $stmt->execute(['user' => $user_id]);
                $count = $stmt->fetch()['count'];
                
                if($service['featured_status'] == 'No' && $count >= 3){
                    $_SESSION['error'] = 'Maximum 3 featured services allowed';
                } else {
                    $new_status = $service['featured_status'] == 'Yes' ? 'No' : 'Yes';
                    $stmt = $pdo->prepare("UPDATE services SET featured_status = :status WHERE service_id = :id");
                    $stmt->execute(['status' => $new_status, 'id' => $service_id]);
                    $_SESSION['success'] = $new_status == 'Yes' ? 'Service featured' : 'Removed from featured';
                }
            }
        }
    }
    
    header("Location: myservices.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM services WHERE freelancer_id = :id ORDER BY created_date DESC");
$stmt->execute(['id' => $user_id]);
$services = $stmt->fetchAll();

$stats_stmt = $pdo->prepare("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN featured_status = 'Yes' THEN 1 ELSE 0 END) as featured
    FROM services WHERE freelancer_id = :id");
$stats_stmt->execute(['id' => $user_id]);
$stats = $stats_stmt->fetch();
?>
<!DOCTYPE html>
<html>
<head>
<title>My Services</title>
<link type="text/css" rel="stylesheet" href="../css/style.css"/>
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <?php include '../includes/navigation.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h2>My Services</h2>
            <a href="createservice.php" class="btn-primary">Create New Service</a>
        </div>
        
        <?php if(isset($_SESSION['success'])): ?>
            <div class="message-success"><?= $_SESSION['success'] ?></div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="message-error"><?= $_SESSION['error'] ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <div class="stats-summary">
            <div class="stat-box">
                <div class="stat-number"><?= $stats['total'] ?></div>
                <div class="stat-label">Total Services</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?= $stats['active'] ?></div>
                <div class="stat-label">Active</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?= $stats['featured'] ?>/3</div>
                <div class="stat-label">Featured</div>
            </div>
        </div>
        
        <?php if(count($services) > 0): ?>
            <table class="services-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Service Title</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Featured</th>
                        <th>Created Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($services as $service): ?>
                        <tr>
                            <td><img src="<?= htmlspecialchars($service['image_1']) ?>" alt="Service" class="table-thumbnail"></td>
                            <td><a href="servicedetail.php?id=<?= $service['service_id'] ?>"><?= htmlspecialchars($service['title']) ?></a></td>
                            <td><?= htmlspecialchars($service['category']) ?></td>
                            <td>$<?= number_format($service['price'], 2) ?></td>
                            <td><span class="badge-status badge-<?= strtolower($service['status']) ?>"><?= $service['status'] ?></span></td>
                            <td class="<?= $service['featured_status'] == 'Yes' ? 'featured-indicator' : '' ?>">
                                <?= $service['featured_status'] == 'Yes' ? 'Featured' : 'No' ?>
                            </td>
                            <td><?= date('M d, Y', strtotime($service['created_date'])) ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="editservice.php?id=<?= $service['service_id'] ?>" class="btn-sm">Edit</a>
                                    <?php if($service['status'] == 'Active'): ?>
                                        <a href="myservices.php?action=deactivate&id=<?= $service['service_id'] ?>" class="btn-sm btn-warning" onclick="return confirm('Deactivate this service?')">Deactivate</a>
                                    <?php else: ?>
                                        <a href="myservices.php?action=activate&id=<?= $service['service_id'] ?>" class="btn-sm btn-success">Activate</a>
                                    <?php endif; ?>
                                    <a href="myservices.php?action=toggle_featured&id=<?= $service['service_id'] ?>" class="btn-sm btn-featured">
                                        <?= $service['featured_status'] == 'Yes' ? 'Unfeature' : 'Feature' ?>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-results">
                <p>You haven't created any services yet.</p>
                <a href="createservice.php" class="btn-primary">Create Your First Service</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

</body>
</html>