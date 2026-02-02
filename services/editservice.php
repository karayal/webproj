<?php
session_start();
require_once '../db.php.inc';

if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'Freelancer'){
    header("Location: login.php");
    exit;
}

if(!isset($_GET['id'])){
    header("Location: myservices.php");
    exit;
}

$service_id = $_GET['id'];

$stmt = $pdo->prepare("SELECT * FROM services WHERE service_id = :id AND freelancer_id = :user");
$stmt->execute(['id' => $service_id, 'user' => $_SESSION['user_id']]);
$service = $stmt->fetch();

if(!$service){
    header("Location: myservices.php");
    exit;
}

$errors = [];

if(isset($_POST['submit'])){
    $title = trim($_POST['title']);
    $category = $_POST['category'];
    $subcategory = $_POST['subcategory'];
    $description = trim($_POST['description']);
    $price = trim($_POST['price']);
    $delivery_time = trim($_POST['delivery_time']);
    $revisions = trim($_POST['revisions']);
    $status = $_POST['status'];
    
    if(strlen($title) < 10 || strlen($title) > 100){
        $errors['title'] = 'Title must be 10-100 characters';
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
    
    $image_paths = [
        $service['image_1'],
        $service['image_2'],
        $service['image_3']
    ];
    
    if(isset($_FILES['new_images'])){
        for($i = 0; $i < count($_FILES['new_images']['name']); $i++){
            if($_FILES['new_images']['error'][$i] == 0){
                $allowed = ['jpg', 'jpeg', 'png'];
                $ext = strtolower(pathinfo($_FILES['new_images']['name'][$i], PATHINFO_EXTENSION));
                
                if(!in_array($ext, $allowed)){
                    $errors['images'] = 'Only JPG, JPEG, PNG allowed';
                    break;
                }
                
                if($_FILES['new_images']['size'][$i] > 5242880){
                    $errors['images'] = 'Each file must be under 5MB';
                    break;
                }
                
                $upload_dir = "uploads/services/$service_id/";
                $filename = "image_" . ($i + 1) . "." . $ext;
                
                if($image_paths[$i] && file_exists($image_paths[$i])){
                    unlink($image_paths[$i]);
                }
                
                move_uploaded_file($_FILES['new_images']['tmp_name'][$i], $upload_dir . $filename);
                $image_paths[$i] = $upload_dir . $filename;
            }
        }
    }
    
    if(empty($errors)){
        if($status == 'Inactive'){
            $featured = 'No';
        } else {
            $featured = $service['featured_status'];
        }
        
        $stmt = $pdo->prepare("UPDATE services SET title = :title, category = :category, subcategory = :subcategory, description = :description, price = :price, delivery_time = :delivery, revisions_included = :revisions, status = :status, featured_status = :featured, image_1 = :img1, image_2 = :img2, image_3 = :img3 WHERE service_id = :id");
        
        $stmt->execute([
            'title' => $title,
            'category' => $category,
            'subcategory' => $subcategory,
            'description' => $description,
            'price' => $price,
            'delivery' => $delivery_time,
            'revisions' => $revisions,
            'status' => $status,
            'featured' => $featured,
            'img1' => $image_paths[0],
            'img2' => $image_paths[1],
            'img3' => $image_paths[2],
            'id' => $service_id
        ]);
        
        $_SESSION['success'] = 'Service updated successfully!';
        header("Location: myservices.php");
        exit;
    }
    
    $service = array_merge($service, [
        'title' => $title,
        'category' => $category,
        'subcategory' => $subcategory,
        'description' => $description,
        'price' => $price,
        'delivery_time' => $delivery_time,
        'revisions_included' => $revisions,
        'status' => $status
    ]);
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Edit Service</title>
<link type="text/css" rel="stylesheet" href="../css/style.css"/>
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <?php include '../includes/navigation.php'; ?>
    
    <div class="main-content">
        <h2>Edit Service</h2>
        
        <div class="form-container">
            <form action="editservice?id=<?= $service_id ?>" method="POST" enctype="multipart/form-data">
                
                <h3>Basic Information</h3>
                
                <label class="required">Service Title</label>
                <input type="text" name="title" value="<?= htmlspecialchars($service['title']) ?>" class="<?= isset($errors['title']) ? 'input-error' : '' ?>">
                <?php if(isset($errors['title'])): ?>
                    <span class="form-error"><?= $errors['title'] ?></span>
                <?php endif; ?>
                
                <label class="required">Category</label>
                <select name="category">
                    <option value="Web Development" <?= $service['category'] == 'Web Development' ? 'selected' : '' ?>>Web Development</option>
                    <option value="Graphic Design" <?= $service['category'] == 'Graphic Design' ? 'selected' : '' ?>>Graphic Design</option>
                    <option value="Writing & Translation" <?= $service['category'] == 'Writing & Translation' ? 'selected' : '' ?>>Writing & Translation</option>
                    <option value="Digital Marketing" <?= $service['category'] == 'Digital Marketing' ? 'selected' : '' ?>>Digital Marketing</option>
                    <option value="Video & Animation" <?= $service['category'] == 'Video & Animation' ? 'selected' : '' ?>>Video & Animation</option>
                </select>
                
                <label class="required">Subcategory</label>
                <select name="subcategory">
                    <optgroup label="Web Development">
                        <option value="Frontend Development" <?= $service['subcategory'] == 'Frontend Development' ? 'selected' : '' ?>>Frontend Development</option>
                        <option value="WordPress Development" <?= $service['subcategory'] == 'WordPress Development' ? 'selected' : '' ?>>WordPress Development</option>
                        <option value="E-commerce Development" <?= $service['subcategory'] == 'E-commerce Development' ? 'selected' : '' ?>>E-commerce Development</option>
                    </optgroup>
                    <optgroup label="Graphic Design">
                        <option value="Logo Design" <?= $service['subcategory'] == 'Logo Design' ? 'selected' : '' ?>>Logo Design</option>
                        <option value="Brand Identity" <?= $service['subcategory'] == 'Brand Identity' ? 'selected' : '' ?>>Brand Identity</option>
                    </optgroup>
                </select>
                
                <label class="required">Description</label>
                <textarea name="description" rows="6" class="<?= isset($errors['description']) ? 'input-error' : '' ?>"><?= htmlspecialchars($service['description']) ?></textarea>
                <?php if(isset($errors['description'])): ?>
                    <span class="form-error"><?= $errors['description'] ?></span>
                <?php endif; ?>
                
                <h3>Pricing & Delivery</h3>
                
                <label class="required">Price ($)</label>
                <input type="number" name="price" step="0.01" value="<?= $service['price'] ?>" class="<?= isset($errors['price']) ? 'input-error' : '' ?>">
                <?php if(isset($errors['price'])): ?>
                    <span class="form-error"><?= $errors['price'] ?></span>
                <?php endif; ?>
                
                <label class="required">Delivery Time (days)</label>
                <input type="number" name="delivery_time" value="<?= $service['delivery_time'] ?>" class="<?= isset($errors['delivery_time']) ? 'input-error' : '' ?>">
                <?php if(isset($errors['delivery_time'])): ?>
                    <span class="form-error"><?= $errors['delivery_time'] ?></span>
                <?php endif; ?>
                
                <label class="required">Revisions Included</label>
                <input type="number" name="revisions" value="<?= $service['revisions_included'] ?>" class="<?= isset($errors['revisions']) ? 'input-error' : '' ?>">
                <?php if(isset($errors['revisions'])): ?>
                    <span class="form-error"><?= $errors['revisions'] ?></span>
                <?php endif; ?>
                
                <h3>Images</h3>
                
                <div class="current-images">
                    <p>Current Images:</p>
                    <div class="image-preview-grid">
                        <?php if($service['image_1']): ?>
                            <img src="<?= htmlspecialchars($service['image_1']) ?>" alt="Image 1" style="width: 150px; height: 112px; object-fit: cover;">
                        <?php endif; ?>
                        <?php if($service['image_2']): ?>
                            <img src="<?= htmlspecialchars($service['image_2']) ?>" alt="Image 2" style="width: 150px; height: 112px; object-fit: cover;">
                        <?php endif; ?>
                        <?php if($service['image_3']): ?>
                            <img src="<?= htmlspecialchars($service['image_3']) ?>" alt="Image 3" style="width: 150px; height: 112px; object-fit: cover;">
                        <?php endif; ?>
                    </div>
                </div>
                
                <label>Replace Images (Optional)</label>
                <input type="file" name="new_images[]" multiple accept="image/jpeg,image/jpg,image/png">
                <p style="font-size: 14px; color: #6c757d;">Upload new images to replace existing ones</p>
                <?php if(isset($errors['images'])): ?>
                    <span class="form-error"><?= $errors['images'] ?></span>
                <?php endif; ?>
                
                <h3>Status</h3>
                
                <label>Service Status</label>
                <div class="radio-group">
                    <label><input type="radio" name="status" value="Active" <?= $service['status'] == 'Active' ? 'checked' : '' ?>> Active</label>
                    <label><input type="radio" name="status" value="Inactive" <?= $service['status'] == 'Inactive' ? 'checked' : '' ?>> Inactive</label>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="submit" class="btn-primary">Update Service</button>
                    <a href="myservices.php" class="btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

</body>
</html>