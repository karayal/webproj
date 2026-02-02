<?php
session_start();
require_once '../db.php.inc';

if(isset($_SESSION['user_id'])){
    header("Location: /project/index.php");
    exit;
}

$errors = [];
$email = '';

if(isset($_POST['submit'])){
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if(empty($email) || empty($password)){
        $errors['general'] = 'Email and password are required';
    } else {
        if(!isset($_SESSION['login_attempts'])){
            $_SESSION['login_attempts'] = 0;
            $_SESSION['last_attempt_time'] = time();
        }
        
        if($_SESSION['login_attempts'] >= 5){
            $time_diff = time() - $_SESSION['last_attempt_time'];
            if($time_diff < 1800){
                $minutes_left = ceil((1800 - $time_diff) / 60);
                $errors['general'] = "Account temporarily locked. Please try again in $minutes_left minutes.";
            } else {
                $_SESSION['login_attempts'] = 0;
            }
        }
        
        if(empty($errors)){
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();
            
            if($user && password_verify($password, $user['password'])){
                if($user['status'] == 'Inactive'){
                    $errors['general'] = 'Your account is inactive. Please contact support.';
                } else {
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['profile_photo'] = $user['profile_photo'];
                    
                    if($user['role'] == 'Client'){
                        if(!isset($_SESSION['cart'])){
                            $_SESSION['cart'] = [];
                        }
                    }
                    
                    $_SESSION['login_attempts'] = 0;
                    
                    if($user['role'] == 'Client'){
                        header("Location: ../services/browseservices.php");
                    } else {
                        header("Location: ../services/myservices.php");
                    }
                    exit;
                }
            } else {
                $_SESSION['login_attempts']++;
                $_SESSION['last_attempt_time'] = time();
                
                $remaining = 5 - $_SESSION['login_attempts'];
                if($remaining > 0 && $_SESSION['login_attempts'] >= 3){
                    $errors['general'] = "Invalid email or password. $remaining attempts remaining.";
                } else if($remaining <= 0){
                    $errors['general'] = 'Account temporarily locked. Please try again in 30 minutes.';
                } else {
                    $errors['general'] = 'Invalid email or password';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Login - Freelance Marketplace</title>
<link type="text/css" rel="stylesheet" href="../css/style.css"/>
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <?php include '../includes/navigation.php'; ?>
    
    <div class="main-content">
        <div class="form-container" style="max-width: 400px;">
            <h2>Login to Your Account</h2>
            
            <?php if(!empty($errors['general'])): ?>
                <div class="message-error"><?= $errors['general'] ?></div>
            <?php endif; ?>
            
            <form action="<?= $_SERVER['PHP_SELF'] ?>" method="POST">
                
                <label>Email Address:</label>
                <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
                
                <label>Password:</label>
                <input type="password" name="password" required>
                
                <div class="checkbox-group">
                    <label>
                        <input type="checkbox" name="remember">
                        Remember Me
                    </label>
                </div>
                
                <button type="submit" name="submit" class="btn-primary" style="width: 100%;">Login</button>
                
                <p class="form-footer">
                    <a href="#">Forgot password?</a>
                </p>
                
                <p class="form-footer">
                    Don't have an account? <a href="/project/auth/register.php">Sign up</a>
                </p>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

</body>
</html>