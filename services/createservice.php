<?php
session_start();
require_once '../db.php.inc';

if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'Freelancer'){
    header("Location: login.php");
    exit;
}

$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;

$errors = [];

if($step == 1 && isset($_POST['continue_step1'])){
    $title = trim($_POST['title']);
    $category = $_POST['category'];
    $subcategory = $_POST['subcategory'];
    $description = trim($_POST['description']);
    $price = trim($_POST['price']);
    $delivery_time = trim($_POST['delivery_time']);
    $revisions = trim($_POST['revisions']);
    
    if(strlen($title) < 10 || strlen($title) > 100){
        $errors['title'] = 'Title must be 10-100 characters';
    }
    
    if(empty($category)){
        $errors['category'] = 'Category is required';
    }
    
    if(empty($subcategory)){
        $errors['subcategory'] = 'Subcategory is required';
    }
    
    if(strlen($description) < 100 || strlen($description) > 2000){
        $errors['description'] = 'Description must be 100-2000 characters';
    }
    
    if(!is_numeric($price) || $price < 5 || $price > 10000){
        $errors['price'] = 'Price must be between $5 and $10,000';
    }
    
    if(!is_numeric($delivery_time) || $delivery_time < 1 || $delivery_time > 90){
        $errors['delivery_time'] = 'Delivery time must be 1-90 days';
    }
    
    if(!is_numeric($revisions) || $revisions < 0 || $revisions > 999){
        $errors['revisions'] = 'Revisions must be 0-999';
    }
    
    if(empty($errors)){
        $_SESSION['service_data'] = [
            'title' => $title,
            'category' => $category,
            'subcategory' => $subcategory,
            'description' => $description,
            'price' => $price,
            'delivery_time' => $delivery_time,
            'revisions' => $revisions
        ];
        header("Location: createservice.php?step=2");
        exit;
    }
}

if($step == 2 && isset($_POST['continue_step2'])){
    if(!isset($_FILES['images']) || count($_FILES['images']['name']) == 0 || $_FILES['images']['error'][0] == 4){
        $errors['images'] = 'At least 1 image is required';
    } else {
        $uploaded = [];
        $upload_dir = "uploads/temp/" . $_SESSION['user_id'] . "/";
        if(!is_dir($upload_dir)){
            mkdir($upload_dir, 0777, true);
        }
        
        for($i = 0; $i < count($_FILES['images']['name']); $i++){
            if($_FILES['images']['error'][$i] == 0){
                $allowed = ['jpg', 'jpeg', 'png'];
                $ext = strtolower(pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION));
                
                if(!in_array($ext, $allowed)){
                    $errors['images'] = 'Only JPG, JPEG, PNG allowed';
                    break;
                }
                
                if($_FILES['images']['size'][$i] > 5242880){
                    $errors['images'] = 'Each file must be under 5MB';
                    break;
                }
                
                $filename = "temp_" . time() . "_" . $i . "." . $ext;
                move_uploaded_file($_FILES['images']['tmp_name'][$i], $upload_dir . $filename);
                $uploaded[] = $upload_dir . $filename;
            }
        }
        
        if(empty($errors)){
            if(count($uploaded) < 1 || count($uploaded) > 3){
                $errors['images'] = 'Upload 1-3 images';
            } else {
                $_SESSION['service_images'] = $uploaded;
                $_SESSION['main_image'] = isset($_POST['main_image']) ? (int)$_POST['main_image'] : 0;
                header("Location: createservice.php?step=3");
                exit;
            }
        }
    }
}

if($step == 3 && isset($_POST['publish'])){
    $service_id = str_pad(rand(0, 9999999999), 10, '0', STR_PAD_LEFT);
    
    $stmt = $pdo->prepare("SELECT service_id FROM services WHERE service_id = :id");
    $stmt->execute(['id' => $service_id]);
    while($stmt->fetch()){
        $service_id = str_pad(rand(0, 9999999999), 10, '0', STR_PAD_LEFT);
        $stmt->execute(['id' => $service_id]);
    }
    
    $final_dir = "uploads/services/$service_id/";
    if(!is_dir($final_dir)){
        mkdir($final_dir, 0777, true);
    }
    
    $images = [];
    foreach($_SESSION['service_images'] as $i => $temp_path){
        $ext = pathinfo($temp_path, PATHINFO_EXTENSION);
        $new_path = $final_dir . "image_" . ($i + 1) . "." . $ext;
        rename($temp_path, $new_path);
        $images[] = $new_path;
    }
    
    $main_idx = $_SESSION['main_image'];
    if($main_idx > 0 && $main_idx < count($images)){
        $temp = $images[0];
        $images[0] = $images[$main_idx];
        $images[$main_idx] = $temp;
    }
    
    $data = $_SESSION['service_data'];
    
    $stmt = $pdo->prepare("INSERT INTO services (service_id, freelancer_id, title, category, subcategory, description, price, delivery_time, revisions_included, image_1, image_2, image_3, status) VALUES (:id, :freelancer, :title, :category, :subcategory, :description, :price, :delivery, :revisions, :img1, :img2, :img3, 'Active')");
    
    $stmt->execute([
        'id' => $service_id,
        'freelancer' => $_SESSION['user_id'],
        'title' => $data['title'],
        'category' => $data['category'],
        'subcategory' => $data['subcategory'],
        'description' => $data['description'],
        'price' => $data['price'],
        'delivery' => $data['delivery_time'],
        'revisions' => $data['revisions'],
        'img1' => $images[0],
        'img2' => isset($images[1]) ? $images[1] : null,
        'img3' => isset($images[2]) ? $images[2] : null
    ]);
    
    unset($_SESSION['service_data']);
    unset($_SESSION['service_images']);
    unset($_SESSION['main_image']);
    
    $_SESSION['success'] = 'Service created successfully!';
    header("Location: myservices.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Create Service</title>
<link type="text/css" rel="stylesheet" href="../css/style.css"/>
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <?php include '../includes/navigation.php'; ?>
    
    <div class="main-content">
        <h2>Create New Service</h2>
        
        <div class="progress-breadcrumb">
            <div class="progress-step <?= $step >= 1 ? 'step-completed' : '' ?> <?= $step == 1 ? 'step-current' : '' ?>">
                <div class="step-circle">1</div>
                <div class="step-label">Basic Information</div>
            </div>
            <div class="progress-line <?= $step > 1 ? 'line-completed' : '' ?>"></div>
            <div class="progress-step <?= $step >= 2 ? ($step == 2 ? 'step-current' : 'step-completed') : 'step-pending' ?>">
                <div class="step-circle">2</div>
                <div class="step-label">Upload Images</div>
            </div>
            <div class="progress-line <?= $step > 2 ? 'line-completed' : '' ?>"></div>
            <div class="progress-step <?= $step == 3 ? 'step-current' : 'step-pending' ?>">
                <div class="step-circle">3</div>
                <div class="step-label">Review & Confirm</div>
            </div>
        </div>
        
        <?php if($step == 1): ?>
            <div class="form-container">
                <h3>Step 1: Basic Information</h3>
                
                <form action="createservice.php?step=1" method="POST">
                    <label class="required">Service Title</label>
                    <input type="text" name="title" value="<?= isset($_SESSION['service_data']) ? htmlspecialchars($_SESSION['service_data']['title']) : '' ?>" class="<?= isset($errors['title']) ? 'input-error' : '' ?>">
                    <?php if(isset($errors['title'])): ?>
                        <span class="form-error"><?= $errors['title'] ?></span>
                    <?php endif; ?>
                    
                    <label class="required">Category</label>
                    <select name="category">
                        <option value="">Select Category</option>
                        <option value="Web Development">Web Development</option>
                        <option value="Graphic Design">Graphic Design</option>
                        <option value="Writing & Translation">Writing & Translation</option>
                        <option value="Digital Marketing">Digital Marketing</option>
                        <option value="Video & Animation">Video & Animation</option>
                    </select>
                    <?php if(isset($errors['category'])): ?>
                        <span class="form-error"><?= $errors['category'] ?></span>
                    <?php endif; ?>
                    
                    <label class="required">Subcategory</label>
                    <select name="subcategory">
                        <option value="">Select Subcategory</option>
                        <optgroup label="Web Development">
                            <option value="Frontend Development">Frontend Development</option>
                            <option value="Backend Development">Backend Development</option>
                            <option value="WordPress Development">WordPress Development</option>
                            <option value="E-commerce Development">E-commerce Development</option>
                        </optgroup>
                        <optgroup label="Graphic Design">
                            <option value="Logo Design">Logo Design</option>
                            <option value="Brand Identity">Brand Identity</option>
                            <option value="Social Media Design">Social Media Design</option>
                        </optgroup>
                    </select>
                    <?php if(isset($errors['subcategory'])): ?>
                        <span class="form-error"><?= $errors['subcategory'] ?></span>
                    <?php endif; ?>
                    
                    <label class="required">Description</label>
                    <textarea name="description" rows="6"><?= isset($_SESSION['service_data']) ? htmlspecialchars($_SESSION['service_data']['description']) : '' ?></textarea>
                    <?php if(isset($errors['description'])): ?>
                        <span class="form-error"><?= $errors['description'] ?></span>
                    <?php endif; ?>
                    
                    <label class="required">Price ($)</label>
                    <input type="number" name="price" step="0.01" value="<?= isset($_SESSION['service_data']) ? $_SESSION['service_data']['price'] : '' ?>">
                    <?php if(isset($errors['price'])): ?>
                        <span class="form-error"><?= $errors['price'] ?></span>
                    <?php endif; ?>
                    
                    <label class="required">Delivery Time (days)</label>
                    <input type="number" name="delivery_time" value="<?= isset($_SESSION['service_data']) ? $_SESSION['service_data']['delivery_time'] : '' ?>">
                    <?php if(isset($errors['delivery_time'])): ?>
                        <span class="form-error"><?= $errors['delivery_time'] ?></span>
                    <?php endif; ?>
                    
                    <label class="required">Revisions Included</label>
                    <input type="number" name="revisions" value="<?= isset($_SESSION['service_data']) ? $_SESSION['service_data']['revisions'] : '' ?>">
                    <?php if(isset($errors['revisions'])): ?>
                        <span class="form-error"><?= $errors['revisions'] ?></span>
                    <?php endif; ?>
                    
                    <div class="form-actions">
                        <button type="submit" name="continue_step1" class="btn-primary">Continue to Images</button>
                        <a href="myservices.php" class="btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>
        
        <?php if($step == 2): ?>
            <div class="form-container">
                <h3>Step 2: Upload Images</h3>
                
                <form action="createservice.php?step=2" method="POST" enctype="multipart/form-data">
                    <label class="required">Service Images (1-3)</label>
                    <input type="file" name="images[]" multiple accept="image/jpeg,image/jpg,image/png">
                    <p style="font-size: 14px; color: #6c757d;">Upload 1-3 images (JPG, PNG). Max 5MB each. Min 800x600px.</p>
                    <?php if(isset($errors['images'])): ?>
                        <span class="form-error"><?= $errors['images'] ?></span>
                    <?php endif; ?>
                    
                    <div class="form-actions">
                        <button type="submit" name="continue_step2" class="btn-primary">Continue to Review</button>
                        <a href="createservice.php?step=1" class="btn-secondary">Back</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>
        
        <?php if($step == 3): ?>
            <div class="form-container">
                <h3>Step 3: Review & Confirm</h3>
                
                <?php $data = $_SESSION['service_data']; ?>
                
                <div class="review-section">
                    <h4>Service Details</h4>
                    <p><strong>Title:</strong> <?= htmlspecialchars($data['title']) ?></p>
                    <p><strong>Category:</strong> <?= htmlspecialchars($data['category']) ?> > <?= htmlspecialchars($data['subcategory']) ?></p>
                    <p><strong>Description:</strong> <?= nl2br(htmlspecialchars($data['description'])) ?></p>
                    <p><strong>Price:</strong> $<?= number_format($data['price'], 2) ?></p>
                    <p><strong>Delivery:</strong> <?= $data['delivery_time'] ?> days</p>
                    <p><strong>Revisions:</strong> <?= $data['revisions'] ?></p>
                </div>
                
                <div class="review-section">
                    <h4>Images</h4>
                    <div class="image-preview-grid">
                        <?php foreach($_SESSION['service_images'] as $img): ?>
                            <img src="<?= htmlspecialchars($img) ?>" alt="Service" style="width: 150px; height: 112px; object-fit: cover; border-radius: 4px;">
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <form action="createservice.php?step=3" method="POST">
                    <div class="form-actions">
                        <button type="submit" name="publish" class="btn-primary">Publish Service</button>
                        <a href="createservice.php?step=2" class="btn-secondary">Back</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>
        
    </div>
</div>

<?php include '../includes/footer.php'; ?>

</body>
</html>