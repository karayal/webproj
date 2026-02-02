<?php
session_start();
require_once '../db.php.inc';

$errors = [];
$success = '';

$full_name = $email = $phone = $city = $bio = '';
$role = 'Client';

if(isset($_POST['submit'])){
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_pass = $_POST['confirm_password'];
    $phone = trim($_POST['phone']);
    $city = trim($_POST['city']);
    $role = $_POST['role'];
    $bio = trim($_POST['bio']);
    $age_check = isset($_POST['age_check']);
    
    $name_parts = explode(' ', $full_name, 2);
    $f_name = $name_parts[0];
    $l_name = isset($name_parts[1]) ? $name_parts[1] : '';
    
    if(strlen($full_name) < 2 || strlen($full_name) > 50 || !preg_match('/^[a-zA-Z\s]+$/', $full_name)){
        $errors['full_name'] = 'Full name must be 2-50 characters, letters and spaces only';
    }
    
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $errors['email'] = 'Valid email format required';
    } else {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        if($stmt->fetch()){
            $errors['email'] = 'Email already exists';
        }
    }
    
    if(strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)){
        $errors['password'] = 'Password must be min 8 chars: 1 upper, 1 lower, 1 number, 1 special char';
    }
    
    if($password !== $confirm_pass){
        $errors['confirm_password'] = 'Passwords do not match';
    }
    
    if(strlen($phone) != 10 || !ctype_digit($phone)){
        $errors['phone'] = 'Phone must be exactly 10 digits';
    }
    
    if(empty($city) || strlen($city) < 2 || strlen($city) > 50){
        $errors['city'] = 'City is required (2-50 characters)';
    }
    
    if($role == 'Freelancer' && empty($bio)){
        $errors['bio'] = 'Bio is required for Freelancers';
    }
    
    if($role == 'Freelancer' && strlen($bio) > 500){
        $errors['bio'] = 'Bio must be max 500 characters';
    }
    
    if(!$age_check){
        $errors['age_check'] = 'You must be 18+ years old';
    }
    
    if(empty($errors)){
        $user_id = str_pad(rand(0, 9999999999), 10, '0', STR_PAD_LEFT);
        
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_id = :id");
        $stmt->execute(['id' => $user_id]);
        while($stmt->fetch()){
            $user_id = str_pad(rand(0, 9999999999), 10, '0', STR_PAD_LEFT);
            $stmt->execute(['id' => $user_id]);
        }
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO users (user_id, first_name, last_name, email, password, phone, country, city, role, status) VALUES (:user_id, :f_name, :l_name, :email, :password, :phone, 'Palestine', :city, :role, 'Active')");
        
        $stmt->execute([
            'user_id' => $user_id,
            'f_name' => $f_name,
            'l_name' => $l_name,
            'email' => $email,
            'password' => $hashed_password,
            'phone' => $phone,
            'city' => $city,
            'role' => $role
        ]);
        
        $success = 'Account created successfully! Please login.';
        echo '<script>setTimeout(function(){ window.location.href="/project/auth/login.php"; }, 2000);</script>';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Register</title>
<link type="text/css" rel="stylesheet" href="../css/style.css"/>
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <?php include '../includes/navigation.php'; ?>
    
    <div class="main-content">
        <div class="form-container">
            <h2>Create Your Account</h2>
            
            <?php if($success): ?>
                <div class="message-success"><?= $success ?></div>
            <?php endif; ?>
            
            <form action="<?= $_SERVER['PHP_SELF'] ?>" method="POST">
                
                <label class="required">Full Name</label>
                <input type="text" name="full_name" value="<?= htmlspecialchars($full_name) ?>" class="<?= isset($errors['full_name']) ? 'input-error' : '' ?>">
                <?php if(isset($errors['full_name'])): ?>
                    <span class="form-error"><?= $errors['full_name'] ?></span>
                <?php endif; ?>
                
                <label class="required">Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" class="<?= isset($errors['email']) ? 'input-error' : '' ?>">
                <?php if(isset($errors['email'])): ?>
                    <span class="form-error"><?= $errors['email'] ?></span>
                <?php endif; ?>
                
                <label class="required">Password</label>
                <input type="password" name="password" class="<?= isset($errors['password']) ? 'input-error' : '' ?>">
                <?php if(isset($errors['password'])): ?>
                    <span class="form-error"><?= $errors['password'] ?></span>
                <?php endif; ?>
                
                <label class="required">Confirm Password</label>
                <input type="password" name="confirm_password" class="<?= isset($errors['confirm_password']) ? 'input-error' : '' ?>">
                <?php if(isset($errors['confirm_password'])): ?>
                    <span class="form-error"><?= $errors['confirm_password'] ?></span>
                <?php endif; ?>
                
                <label class="required">Phone Number</label>
                <input type="text" name="phone" value="<?= htmlspecialchars($phone) ?>" placeholder="0599123456" class="<?= isset($errors['phone']) ? 'input-error' : '' ?>">
                <?php if(isset($errors['phone'])): ?>
                    <span class="form-error"><?= $errors['phone'] ?></span>
                <?php endif; ?>
                
                <label class="required">City</label>
                <input type="text" name="city" value="<?= htmlspecialchars($city) ?>" class="<?= isset($errors['city']) ? 'input-error' : '' ?>">
                <?php if(isset($errors['city'])): ?>
                    <span class="form-error"><?= $errors['city'] ?></span>
                <?php endif; ?>
                
                <label class="required">Account Type</label>
                <div class="radio-group">
                    <label><input type="radio" name="role" value="Client" <?= $role == 'Client' ? 'checked' : '' ?>> Client</label>
                    <label><input type="radio" name="role" value="Freelancer" <?= $role == 'Freelancer' ? 'checked' : '' ?>> Freelancer</label>
                </div>
                
                <label class="<?= $role == 'Freelancer' ? 'required' : '' ?>">Bio/About</label>
                <textarea name="bio" rows="4" placeholder="Tell us about yourself..." class="<?= isset($errors['bio']) ? 'input-error' : '' ?>"><?= htmlspecialchars($bio) ?></textarea>
                <?php if(isset($errors['bio'])): ?>
                    <span class="form-error"><?= $errors['bio'] ?></span>
                <?php endif; ?>
                
                <div class="checkbox-group">
                    <label>
                        <input type="checkbox" name="age_check">
                        I am 18+ years old
                    </label>
                </div>
                <?php if(isset($errors['age_check'])): ?>
                    <span class="form-error"><?= $errors['age_check'] ?></span>
                <?php endif; ?>
                
                <div class="form-actions">
                    <button type="submit" name="submit" class="btn-primary">Create Account</button>
                    <a href="/project/index.php" class="btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

</body>
</html>