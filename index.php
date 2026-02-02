<?php
session_start();
require_once 'db.php.inc';

if(!isset($_SESSION['user_role'])){
    $_SESSION['user_role'] = 'Guest';
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Freelance Marketplace</title>
<link type="text/css" rel="stylesheet" href="css/style.css"/>
</head>
<body>

<?php include 'includes/header.php'; ?>

<div class="page-container">
    <?php include 'includes/navigation.php'; ?>
    
    <div class="main-content">
        <h2>All Services</h2>
        
        <?php
        try {
            $stmt = $pdo->query("SELECT s.*, u.first_name, u.last_name 
                                FROM services s 
                                JOIN users u ON s.freelancer_id = u.user_id 
                                ORDER BY s.created_date DESC");
            $services = $stmt->fetchAll();
            
            if(count($services) > 0){
                echo '<table class="services-table">';
                echo '<thead>';
                echo '<tr>';
                echo '<th>Image</th>';
                echo '<th>Service Title</th>';
                echo '<th>Freelancer</th>';
                echo '<th>Category</th>';
                echo '<th>Price</th>';
                echo '<th>Status</th>';
                echo '<th>Featured</th>';
                echo '<th>Created Date</th>';
                echo '<th>Actions</th>';
                echo '</tr>';
                echo '</thead>';
                echo '<tbody>';
                
                foreach($services as $service){
                    echo '<tr>';
                    if($service['image_1']){
                        echo '<td><img src="' . $service['image_1'] . '" alt="Service Image" class="table-thumbnail"></td>';
                    } else {
                        echo '<td><div class="no-image-placeholder">No Image</div></td>';
                    }
                    echo '<td>' . htmlspecialchars($service['title']) . '</td>';
                    echo '<td>' . htmlspecialchars($service['first_name'] . ' ' . $service['last_name']) . '</td>';
                    echo '<td>' . htmlspecialchars($service['category']) . '</td>';
                    echo '<td>$' . number_format($service['price'], 2) . '</td>';
                    echo '<td><span class="badge-status badge-' . strtolower($service['status']) . '">' . $service['status'] . '</span></td>';
                    
                    if($service['featured_status'] == 'Yes'){
                        echo '<td class="featured-indicator">Featured</td>';
                    } else {
                        echo '<td>No</td>';
                    }
                    
                    echo '<td>' . date('M d, Y', strtotime($service['created_date'])) . '</td>';
                    echo '<td><a href="services/servicedetail.php?id=' . $service['service_id'] . '" class="btn-sm">View</a></td>';
                    echo '</tr>';
                }
                
                echo '</tbody>';
                echo '</table>';
            } else {
                echo '<p>No services available at this time.</p>';
            }
        } catch(PDOException $e) {
            echo '<p>Error loading services: ' . $e->getMessage() . '</p>';
        }
        ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

</body>
</html>