<?php
session_start();
require_once '../db.php.inc';

if(!isset($_SESSION['user_id'])){
    header("Location: /project/auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = :id");
$stmt->execute(['id' => $user_id]);
$user = $stmt->fetch();

$errors = [];
$success = '';

if(isset($_POST['submit'])){
    $f_name = trim($_POST['f_name']);
    $l_name = trim($_POST['l_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $country = $_POST['country'];
    $city = trim($_POST['city']);
    $current_pass = $_POST['current_password'];
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];
    
    if(strlen($f_name) < 2 || strlen($f_name) > 50 || !preg_match('/^[a-zA-Z\s]+$/', $f_name)){
        $errors['f_name'] = 'First name must be 2-50 characters, letters only';
    }
    
    if(strlen($l_name) < 2 || strlen($l_name) > 50 || !preg_match('/^[a-zA-Z\s]+$/', $l_name)){
        $errors['l_name'] = 'Last name must be 2-50 characters, letters only';
    }
    
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $errors['email'] = 'Invalid email format';
    } else if($email != $user['email']){
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        if($stmt->fetch()){
            $errors['email'] = 'Email already exists';
        }
    }
    
    if(strlen($phone) != 10 || !ctype_digit($phone)){
        $errors['phone'] = 'Phone must be exactly 10 digits';
    }
    
    if(empty($city) || strlen($city) < 2){
        $errors['city'] = 'City is required';
    }
    
    if(!empty($new_pass)){
        if(empty($current_pass)){
            $errors['current_password'] = 'Current password required to change password';
        } else if(!password_verify($current_pass, $user['password'])){
            $errors['current_password'] = 'Current password is incorrect';
        }
        
        if(strlen($new_pass) < 8 || !preg_match('/[A-Z]/', $new_pass) || !preg_match('/[a-z]/', $new_pass) || !preg_match('/[0-9]/', $new_pass) || !preg_match('/[^A-Za-z0-9]/', $new_pass)){
            $errors['new_password'] = 'Password must be min 8 chars with upper, lower, number, special char';
        }
        
        if($new_pass !== $confirm_pass){
            $errors['confirm_password'] = 'Passwords do not match';
        }
    }
    
    $photo_path = $user['profile_photo'];
    if(isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0){
        $allowed = ['jpg', 'jpeg', 'png'];
        $filename = $_FILES['profile_photo']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if(!in_array($ext, $allowed)){
            $errors['photo'] = 'Only JPG, JPEG, PNG allowed';
        } else if($_FILES['profile_photo']['size'] > 2097152){
            $errors['photo'] = 'File must be under 2MB';
        } else {
            $upload_dir = "uploads/profiles/$user_id/";
            if(!is_dir($upload_dir)){
                mkdir($upload_dir, 0777, true);
            }
            
            $photo_path = $upload_dir . "profile_photo." . $ext;
            move_uploaded_file($_FILES['profile_photo']['tmp_name'], $photo_path);
        }
    }
    
    if(empty($errors)){
        if(!empty($new_pass)){
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET first_name = :f_name, last_name = :l_name, email = :email, password = :password, phone = :phone, country = :country, city = :city, profile_photo = :photo WHERE user_id = :id");
            $stmt->execute([
                'f_name' => $f_name,
                'l_name' => $l_name,
                'email' => $email,
                'password' => $hashed,
                'phone' => $phone,
                'country' => $country,
                'city' => $city,
                'photo' => $photo_path,
                'id' => $user_id
            ]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET first_name = :f_name, last_name = :l_name, email = :email, phone = :phone, country = :country, city = :city, profile_photo = :photo WHERE user_id = :id");
            $stmt->execute([
                'f_name' => $f_name,
                'l_name' => $l_name,
                'email' => $email,
                'phone' => $phone,
                'country' => $country,
                'city' => $city,
                'photo' => $photo_path,
                'id' => $user_id
            ]);
        }
        
        $_SESSION['user_name'] = $f_name . ' ' . $l_name;
        $_SESSION['profile_photo'] = $photo_path;
        
        $stmt->execute(['id' => $user_id]);
        $user = $stmt->fetch();
        
        $success = 'Profile updated successfully!';
    }
}

if($user['role'] == 'Freelancer'){
    $stats_stmt = $pdo->prepare("SELECT 
        (SELECT COUNT(*) FROM services WHERE freelancer_id = :id) as total_services,
        (SELECT COUNT(*) FROM services WHERE freelancer_id = :id AND status = 'Active') as active_services,
        (SELECT COUNT(*) FROM services WHERE freelancer_id = :id AND featured_status = 'Yes') as featured_services,
        (SELECT COUNT(*) FROM orders WHERE freelancer_id = :id AND status = 'Completed') as completed_orders");
    $stats_stmt->execute(['id' => $user_id]);
    $stats = $stats_stmt->fetch();
}
?>
<!DOCTYPE html>
<html>
<head>
<title>My Profile</title>
<link type="text/css" rel="stylesheet" href="../css/style.css"/>
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <?php include '../includes/navigation.php'; ?>
    
    <div class="main-content">
        <h2>My Profile</h2>
        
        <div class="profile-layout">
            
            <div class="profile-left">
                <div class="profile-card-display">
                    <?php if($user['profile_photo']): ?>
                        <div class="profile-photo-container">
                            <img src="<?= htmlspecialchars($user['profile_photo']) ?>" alt="Profile" class="profile-photo-large">
                        </div>
                    <?php endif; ?>
                    <h3><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></h3>
                    <p><?= htmlspecialchars($user['email']) ?></p>
                    <div class="role-badge role-<?= strtolower($user['role']) ?>"><?= $user['role'] ?></div>
                    <p class="member-since">Member since <?= date('F Y', strtotime($user['registration_date'])) ?></p>
                </div>
                
                <?php if($user['role'] == 'Freelancer'): ?>
                    <div class="stats-card">
                        <h3>Statistics</h3>
                        <div class="stats-grid">
                            <div class="stat-item">
                                <div class="stat-number"><?= $stats['total_services'] ?></div>
                                <div class="stat-label">Total Services</div>
                            </div>
                            <div class="stat-item stat-active">
                                <div class="stat-number"><?= $stats['active_services'] ?></div>
                                <div class="stat-label">Active Services</div>
                            </div>
                            <div class="stat-item stat-featured">
                                <div class="stat-number"><?= $stats['featured_services'] ?>/3</div>
                                <div class="stat-label">Featured Services</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number"><?= $stats['completed_orders'] ?></div>
                                <div class="stat-label">Completed Orders</div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="profile-right">
                <?php if($success): ?>
                    <div class="message-success"><?= $success ?></div>
                <?php endif; ?>
                
                <form action="<?= $_SERVER['PHP_SELF'] ?>" method="POST" enctype="multipart/form-data">
                    
                    <h3>Personal Information</h3>
                    
                    <label class="required">First Name</label>
                    <input type="text" name="f_name" value="<?= htmlspecialchars($user['first_name']) ?>" class="<?= isset($errors['f_name']) ? 'input-error' : '' ?>">
                    <?php if(isset($errors['f_name'])): ?>
                        <span class="form-error"><?= $errors['f_name'] ?></span>
                    <?php endif; ?>
                    
                    <label class="required">Last Name</label>
                    <input type="text" name="l_name" value="<?= htmlspecialchars($user['last_name']) ?>" class="<?= isset($errors['l_name']) ? 'input-error' : '' ?>">
                    <?php if(isset($errors['l_name'])): ?>
                        <span class="form-error"><?= $errors['l_name'] ?></span>
                    <?php endif; ?>
                    
                    <label class="required">Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" class="<?= isset($errors['email']) ? 'input-error' : '' ?>">
                    <?php if(isset($errors['email'])): ?>
                        <span class="form-error"><?= $errors['email'] ?></span>
                    <?php endif; ?>
                    
                    <label class="required">Phone</label>
                    <input type="text" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" class="<?= isset($errors['phone']) ? 'input-error' : '' ?>">
                    <?php if(isset($errors['phone'])): ?>
                        <span class="form-error"><?= $errors['phone'] ?></span>
                    <?php endif; ?>
                    
                    <label>Country</label>
                    <select name="country">
                        <option value="Palestine" <?= $user['country'] == 'Palestine' ? 'selected' : '' ?>>Palestine</option>
                        <option value="Jordan" <?= $user['country'] == 'Jordan' ? 'selected' : '' ?>>Jordan</option>
                        <option value="Egypt" <?= $user['country'] == 'Egypt' ? 'selected' : '' ?>>Egypt</option>
                    </select>
                    
                    <label class="required">City</label>
                    <input type="text" name="city" value="<?= htmlspecialchars($user['city']) ?>" class="<?= isset($errors['city']) ? 'input-error' : '' ?>">
                    <?php if(isset($errors['city'])): ?>
                        <span class="form-error"><?= $errors['city'] ?></span>
                    <?php endif; ?>
                    
                    <label>Profile Photo</label>
                    <input type="file" name="profile_photo" accept="image/jpeg,image/jpg,image/png">
                    <?php if(isset($errors['photo'])): ?>
                        <span class="form-error"><?= $errors['photo'] ?></span>
                    <?php endif; ?>
                    
                    <h3>Change Password (Optional)</h3>
                    
                    <label>Current Password</label>
                    <input type="password" name="current_password" class="<?= isset($errors['current_password']) ? 'input-error' : '' ?>">
                    <?php if(isset($errors['current_password'])): ?>
                        <span class="form-error"><?= $errors['current_password'] ?></span>
                    <?php endif; ?>
                    
                    <label>New Password</label>
                    <input type="password" name="new_password" class="<?= isset($errors['new_password']) ? 'input-error' : '' ?>">
                    <?php if(isset($errors['new_password'])): ?>
                        <span class="form-error"><?= $errors['new_password'] ?></span>
                    <?php endif; ?>
                    
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" class="<?= isset($errors['confirm_password']) ? 'input-error' : '' ?>">
                    <?php if(isset($errors['confirm_password'])): ?>
                        <span class="form-error"><?= $errors['confirm_password'] ?></span>
                    <?php endif; ?>
                    
                    <div class="form-actions">
                        <button type="submit" name="submit" class="btn-primary">Save Changes</button>
                        <a href="index.php" class="btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
            
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

</body>
</html>