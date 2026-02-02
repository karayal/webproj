<?php
session_start();
require_once '../db.php.inc';

if(!isset($_SESSION['user_id'])){
    header("Location: /project/auth/login.php");
    exit;
}

if(!isset($_GET['id'])){
    header("Location: /project/orders/myorders.php");
    exit;
}

$order_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT o.*, 
                       c.first_name as client_fname, c.last_name as client_lname,
                       f.first_name as freelancer_fname, f.last_name as freelancer_lname
                       FROM orders o
                       JOIN users c ON o.client_id = c.user_id
                       JOIN users f ON o.freelancer_id = f.user_id
                       WHERE o.order_id = :id AND (o.client_id = :user OR o.freelancer_id = :user)");
$stmt->execute(['id' => $order_id, 'user' => $user_id]);
$order = $stmt->fetch();

if(!$order){
    header("Location: /project/orders/myorders.php");
    exit;
}

$is_client = ($order['client_id'] == $user_id);

$errors = [];
$success = '';

if(isset($_POST['cancel_order'])){
    if($is_client && $order['status'] == 'Pending'){
        if(!isset($_POST['confirm_cancel'])){
            $errors['cancel'] = 'Please confirm cancellation';
        } else {
            $stmt = $pdo->prepare("UPDATE orders SET status = 'Cancelled', completion_date = NOW() WHERE order_id = :id");
            $stmt->execute(['id' => $order_id]);
            $success = 'Order cancelled successfully';
            $order['status'] = 'Cancelled';
        }
    }
}

if(isset($_POST['start_working'])){
    if(!$is_client && $order['status'] == 'Pending'){
        $stmt = $pdo->prepare("UPDATE orders SET status = 'In Progress' WHERE order_id = :id");
        $stmt->execute(['id' => $order_id]);
        $success = 'Order status updated to In Progress';
        $order['status'] = 'In Progress';
    }
}

if(isset($_POST['upload_delivery'])){
    if(!$is_client && ($order['status'] == 'In Progress' || $order['status'] == 'Revision Requested')){
        $delivery_notes = trim($_POST['delivery_notes']);
        
        if(strlen($delivery_notes) < 50 || strlen($delivery_notes) > 500){
            $errors['delivery'] = 'Delivery message must be 50-500 characters';
        }
        
        if(!isset($_FILES['delivery_files']) || $_FILES['delivery_files']['error'][0] == 4){
            $errors['delivery'] = 'At least 1 file is required';
        }
        
        if(empty($errors)){
            $upload_dir = "uploads/orders/$order_id/deliverables/";
            if(!is_dir($upload_dir)){
                mkdir($upload_dir, 0777, true);
            }
            
            $uploaded = 0;
            for($i = 0; $i < count($_FILES['delivery_files']['name']); $i++){
                if($_FILES['delivery_files']['error'][$i] == 0 && $uploaded < 5){
                    $filename = time() . "_" . $i . "_" . $_FILES['delivery_files']['name'][$i];
                    move_uploaded_file($_FILES['delivery_files']['tmp_name'][$i], $upload_dir . $filename);
                    
                    $file_stmt = $pdo->prepare("INSERT INTO file_attachments (order_id, file_path, original_filename, file_size, file_type) VALUES (:order, :path, :original, :size, 'deliverable')");
                    $file_stmt->execute([
                        'order' => $order_id,
                        'path' => $upload_dir . $filename,
                        'original' => $_FILES['delivery_files']['name'][$i],
                        'size' => $_FILES['delivery_files']['size'][$i]
                    ]);
                    $uploaded++;
                }
            }
            
            $stmt = $pdo->prepare("UPDATE orders SET status = 'Delivered', deliverable_notes = :notes, completion_date = NOW() WHERE order_id = :id");
            $stmt->execute(['notes' => $delivery_notes, 'id' => $order_id]);
            $success = 'Delivery uploaded successfully';
            $order['status'] = 'Delivered';
            $order['deliverable_notes'] = $delivery_notes;
        }
    }
}

if(isset($_POST['mark_complete'])){
    if($is_client && $order['status'] == 'Delivered'){
        $stmt = $pdo->prepare("UPDATE orders SET status = 'Completed' WHERE order_id = :id");
        $stmt->execute(['id' => $order_id]);
        $success = 'Order marked as completed';
        $order['status'] = 'Completed';
    }
}

if(isset($_POST['request_revision'])){
    if($is_client && $order['status'] == 'Delivered'){
        $revision_notes = trim($_POST['revision_notes']);
        
        $count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM revision_requests WHERE order_id = :id AND request_status IN ('Accepted', 'Rejected')");
        $count_stmt->execute(['id' => $order_id]);
        $used_revisions = $count_stmt->fetch()['count'];
        
        if($order['revisions_included'] != 999 && $used_revisions >= $order['revisions_included']){
            $errors['revision'] = 'No revisions remaining';
        }
        
        if(strlen($revision_notes) < 50 || strlen($revision_notes) > 500){
            $errors['revision'] = 'Revision notes must be 50-500 characters';
        }
        
        if(!isset($_POST['confirm_revision'])){
            $errors['revision'] = 'Please confirm revision request';
        }
        
        if(empty($errors)){
            $stmt = $pdo->prepare("INSERT INTO revision_requests (order_id, revision_notes, request_status) VALUES (:order, :notes, 'Pending')");
            $stmt->execute(['order' => $order_id, 'notes' => $revision_notes]);
            
            $stmt = $pdo->prepare("UPDATE orders SET status = 'Revision Requested' WHERE order_id = :id");
            $stmt->execute(['id' => $order_id]);
            
            $success = 'Revision request submitted';
            $order['status'] = 'Revision Requested';
        }
    }
}

if(isset($_POST['accept_revision'])){
    if(!$is_client && $order['status'] == 'Revision Requested'){
        $revision_id = $_POST['revision_id'];
        $stmt = $pdo->prepare("UPDATE revision_requests SET request_status = 'Accepted', response_date = NOW() WHERE revision_id = :id");
        $stmt->execute(['id' => $revision_id]);
        $success = 'Revision accepted. Please upload revised work.';
    }
}

if(isset($_POST['reject_revision'])){
    if(!$is_client && $order['status'] == 'Revision Requested'){
        $revision_id = $_POST['revision_id'];
        $rejection_reason = trim($_POST['rejection_reason']);
        
        if(strlen($rejection_reason) < 50 || strlen($rejection_reason) > 500){
            $errors['reject'] = 'Rejection reason must be 50-500 characters';
        } else {
            $stmt = $pdo->prepare("UPDATE revision_requests SET request_status = 'Rejected', response_date = NOW(), freelancer_response = :reason WHERE revision_id = :id");
            $stmt->execute(['reason' => $rejection_reason, 'id' => $revision_id]);
            
            $stmt = $pdo->prepare("UPDATE orders SET status = 'Delivered' WHERE order_id = :id");
            $stmt->execute(['id' => $order_id]);
            
            $success = 'Revision rejected';
            $order['status'] = 'Delivered';
        }
    }
}

$req_files_stmt = $pdo->prepare("SELECT * FROM file_attachments WHERE order_id = :id AND file_type = 'requirement'");
$req_files_stmt->execute(['id' => $order_id]);
$req_files = $req_files_stmt->fetchAll();

$del_files_stmt = $pdo->prepare("SELECT * FROM file_attachments WHERE order_id = :id AND file_type = 'deliverable'");
$del_files_stmt->execute(['id' => $order_id]);
$del_files = $del_files_stmt->fetchAll();

$revisions_stmt = $pdo->prepare("SELECT * FROM revision_requests WHERE order_id = :id ORDER BY request_date DESC");
$revisions_stmt->execute(['id' => $order_id]);
$revisions = $revisions_stmt->fetchAll();

$count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM revision_requests WHERE order_id = :id AND request_status IN ('Accepted', 'Rejected')");
$count_stmt->execute(['id' => $order_id]);
$used_revisions = $count_stmt->fetch()['count'];
?>
<!DOCTYPE html>
<html>
<head>
<title>Order Details</title>
<link type="text/css" rel="stylesheet" href="../css/style.css"/>
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <?php include '../includes/navigation.php'; ?>
    
    <div class="main-content">
        <h2>Order Details - #<?= $order['order_id'] ?></h2>
        
        <?php if($success): ?>
            <div class="message-success"><?= $success ?></div>
        <?php endif; ?>
        
        <?php if(!empty($errors)): ?>
            <div class="message-error"><?= implode('<br>', $errors) ?></div>
        <?php endif; ?>
        
        <div class="order-detail-layout">
            <div class="order-detail-main">
                
                <div class="order-info-card">
                    <h3>Order Information</h3>
                    <p><strong>Order ID:</strong> <?= $order['order_id'] ?></p>
                    <p><strong>Service:</strong> <?= htmlspecialchars($order['service_title']) ?></p>
                    <p><strong>Status:</strong> <span class="badge-status badge-<?= strtolower(str_replace(' ', '-', $order['status'])) ?>"><?= $order['status'] ?></span></p>
                    <p><strong>Order Date:</strong> <?= date('M d, Y', strtotime($order['order_date'])) ?></p>
                    <p><strong>Expected Delivery:</strong> <?= date('M d, Y', strtotime($order['expected_delivery'])) ?></p>
                    <?php if($order['completion_date']): ?>
                        <p><strong>Completed:</strong> <?= date('M d, Y', strtotime($order['completion_date'])) ?></p>
                    <?php endif; ?>
                    <p><strong>Price:</strong> $<?= number_format($order['price'], 2) ?></p>
                    <p><strong>Service Fee (5%):</strong> $<?= number_format($order['price'] * 0.05, 2) ?></p>
                    <p><strong>Total:</strong> $<?= number_format($order['price'] * 1.05, 2) ?></p>
                </div>
                
                <div class="order-info-card">
                    <h3><?= $is_client ? 'Freelancer' : 'Client' ?> Information</h3>
                    <?php if($is_client): ?>
                        <p><strong>Name:</strong> <?= htmlspecialchars($order['freelancer_fname'] . ' ' . $order['freelancer_lname']) ?></p>
                    <?php else: ?>
                        <p><strong>Name:</strong> <?= htmlspecialchars($order['client_fname'] . ' ' . $order['client_lname']) ?></p>
                    <?php endif; ?>
                </div>
                
                <div class="order-info-card">
                    <h3>Service Requirements</h3>
                    <p><?= nl2br(htmlspecialchars($order['requirements'])) ?></p>
                    
                    <?php if(count($req_files) > 0): ?>
                        <h4>Requirement Files</h4>
                        <?php foreach($req_files as $file): ?>
                            <div class="file-item">
                                <a href="<?= htmlspecialchars($file['file_path']) ?>" download><?= htmlspecialchars($file['original_filename']) ?></a>
                                (<?= number_format($file['file_size'] / 1024, 1) ?> KB)
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <?php if($order['deliverable_notes']): ?>
                    <div class="order-info-card">
                        <h3>Delivery Notes</h3>
                        <p><?= nl2br(htmlspecialchars($order['deliverable_notes'])) ?></p>
                        
                        <?php if(count($del_files) > 0): ?>
                            <h4>Delivery Files</h4>
                            <?php foreach($del_files as $file): ?>
                                <div class="file-item">
                                    <a href="<?= htmlspecialchars($file['file_path']) ?>" download><?= htmlspecialchars($file['original_filename']) ?></a>
                                    (<?= number_format($file['file_size'] / 1024, 1) ?> KB)
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <?php if(count($revisions) > 0): ?>
                    <div class="order-info-card">
                        <h3>Revision History</h3>
                        <p>Used: <?= $used_revisions ?> / <?= $order['revisions_included'] == 999 ? 'Unlimited' : $order['revisions_included'] ?></p>
                        
                        <?php foreach($revisions as $rev): ?>
                            <div class="revision-item">
                                <p><strong>Request #<?= $rev['revision_id'] ?></strong> - <?= date('M d, Y', strtotime($rev['request_date'])) ?></p>
                                <p><strong>Status:</strong> <span class="badge-status badge-<?= strtolower($rev['request_status']) ?>"><?= $rev['request_status'] ?></span></p>
                                <p><strong>Notes:</strong> <?= nl2br(htmlspecialchars($rev['revision_notes'])) ?></p>
                                <?php if($rev['freelancer_response']): ?>
                                    <p><strong>Response:</strong> <?= nl2br(htmlspecialchars($rev['freelancer_response'])) ?></p>
                                <?php endif; ?>
                                
                                <?php if(!$is_client && $rev['request_status'] == 'Pending'): ?>
                                    <form action="orderdetails.php?id=<?= $order_id ?>" method="POST" style="display: inline;">
                                        <input type="hidden" name="revision_id" value="<?= $rev['revision_id'] ?>">
                                        <button type="submit" name="accept_revision" class="btn-sm btn-success">Accept & Upload Revision</button>
                                    </form>
                                    
                                    <button onclick="document.getElementById('reject-form-<?= $rev['revision_id'] ?>').style.display='block'" class="btn-sm btn-danger-sm">Reject</button>
                                    
                                    <div id="reject-form-<?= $rev['revision_id'] ?>" style="display:none; margin-top: 15px;">
                                        <form action="orderdetails.php?id=<?= $order_id ?>" method="POST">
                                            <input type="hidden" name="revision_id" value="<?= $rev['revision_id'] ?>">
                                            <label>Rejection Reason:</label>
                                            <textarea name="rejection_reason" rows="3" required></textarea>
                                            <button type="submit" name="reject_revision" class="btn-danger-sm">Submit Rejection</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
            </div>
            
            <div class="order-detail-sidebar">
                <div class="order-actions-card">
                    <h3>Actions</h3>
                    
                    <?php if($is_client && $order['status'] == 'Pending'): ?>
                            <form action="orderdetails.php?id=<?= $order_id ?>" method="POST">
                            <div class="checkbox-group">
                                <label><input type="checkbox" name="confirm_cancel" required> Confirm cancellation</label>
                            </div>
                            <button type="submit" name="cancel_order" class="btn-danger-sm" style="width: 100%; margin-top: 10px;">Cancel Order</button>
                        </form>
                    <?php endif; ?>
                    
                    <?php if(!$is_client && $order['status'] == 'Pending'): ?>
                        <form action="orderdetails.php?id=<?= $order_id ?>" method="POST">
                            <button type="submit" name="start_working" class="btn-primary" style="width: 100%;">Start Working</button>
                        </form>
                    <?php endif; ?>
                    
                    <?php if(!$is_client && ($order['status'] == 'In Progress' || $order['status'] == 'Revision Requested')): ?>
                        <form action="orderdetails.php?id=<?= $order_id ?>" method="POST" enctype="multipart/form-data">
                            <h4>Upload Delivery</h4>
                            <label class="required">Delivery Message</label>
                            <textarea name="delivery_notes" rows="3" required></textarea>
                            <label class="required">Delivery Files (1-5)</label>
                            <input type="file" name="delivery_files[]" multiple required>
                            <button type="submit" name="upload_delivery" class="btn-primary" style="width: 100%; margin-top: 10px;">Upload Delivery</button>
                        </form>
                    <?php endif; ?>
                    
                    <?php if($is_client && $order['status'] == 'Delivered'): ?>
                        <form action="orderdetails.php?id=<?= $order_id ?>" method="POST">
                            <button type="submit" name="mark_complete" class="btn-success" style="width: 100%; margin-bottom: 10px;">Mark as Completed</button>
                        </form>
                        
                        <?php if($order['revisions_included'] == 999 || $used_revisions < $order['revisions_included']): ?>
                            <button onclick="document.getElementById('revision-form').style.display='block'" class="btn-primary" style="width: 100%;">Request Revision</button>
                            
                            <div id="revision-form" style="display:none; margin-top: 15px;">
                                <form action="orderdetails.php?id=<?= $order_id ?>" method="POST">
                                    <label class="required">Revision Notes</label>
                                    <textarea name="revision_notes" rows="3" required></textarea>
                                    <div class="checkbox-group">
                                        <label><input type="checkbox" name="confirm_revision" required> I understand this counts toward my revision limit</label>
                                    </div>
                                    <button type="submit" name="request_revision" class="btn-primary" style="width: 100%; margin-top: 10px;">Submit Request</button>
                                </form>
                            </div>
                        <?php else: ?>
                            <p style="color: #dc3545; font-size: 14px;">No revisions remaining</p>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <?php if($order['status'] == 'Completed' || $order['status'] == 'Cancelled'): ?>
                        <p style="color: #6c757d; text-align: center;">No actions available</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

</body>
</html>