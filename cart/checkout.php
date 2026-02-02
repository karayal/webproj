<?php
session_start();
require_once '../db.php.inc';

if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'Client'){
    header("Location: /project/auth/login.php");
    exit;
}

if(!isset($_SESSION['cart']) || count($_SESSION['cart']) == 0){
    header("Location: /project/cart/cart.php");
    exit;
}

$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$errors = [];

$cart = $_SESSION['cart'];
if(count($cart) == 0) {
    $_SESSION['error'] = 'Your cart is empty';
    header("Location: /project/cart/cart.php");
    exit;
}

if($step == 1 && isset($_POST['continue_requirements'])){
    $all_requirements = [];
    
    foreach($_SESSION['cart'] as $index => $service){
        $req_key = 'requirements_' . $index;
        $instructions_key = 'instructions_' . $index;
        $deadline_key = 'deadline_' . $index;
        
        $requirements = trim($_POST[$req_key]);
        $instructions = trim($_POST[$instructions_key]);
        $deadline = $_POST[$deadline_key];
        
        if(strlen($requirements) < 50 || strlen($requirements) > 1000){
            $errors[$req_key] = 'Requirements must be 50-1000 characters';
        }
        
        if(strlen($instructions) > 500){
            $errors[$instructions_key] = 'Instructions max 500 characters';
        }
        
        $uploaded_files = [];
        if(isset($_FILES['files_' . $index]) && $_FILES['files_' . $index]['error'][0] != 4){
            for($i = 0; $i < count($_FILES['files_' . $index]['name']); $i++){
                if($_FILES['files_' . $index]['error'][$i] == 0){
                    $allowed = ['pdf', 'doc', 'docx', 'txt', 'zip', 'jpg', 'png'];
                    $ext = strtolower(pathinfo($_FILES['files_' . $index]['name'][$i], PATHINFO_EXTENSION));
                    
                    if(!in_array($ext, $allowed)){
                        $errors['files_' . $index] = 'Invalid file type';
                        break;
                    }
                    
                    if($_FILES['files_' . $index]['size'][$i] > 10485760){
                        $errors['files_' . $index] = 'Each file must be under 10MB';
                        break;
                    }
                    
                    $temp_dir = "uploads/temp/" . $_SESSION['user_id'] . "/";
                    if(!is_dir($temp_dir)){
                        mkdir($temp_dir, 0777, true);
                    }
                    
                    $filename = time() . "_" . $i . "_" . $_FILES['files_' . $index]['name'][$i];
                    move_uploaded_file($_FILES['files_' . $index]['tmp_name'][$i], $temp_dir . $filename);
                    $uploaded_files[] = [
                        'path' => $temp_dir . $filename,
                        'original' => $_FILES['files_' . $index]['name'][$i],
                        'size' => $_FILES['files_' . $index]['size'][$i]
                    ];
                }
            }
        }
        
        $all_requirements[$index] = [
            'requirements' => $requirements,
            'instructions' => $instructions,
            'deadline' => $deadline,
            'files' => $uploaded_files
        ];
    }
    
    if(empty($errors)){
        $_SESSION['checkout_requirements'] = $all_requirements;
        header("Location: checkout.php?step=2");
        exit;
    }
}

if($step == 2 && isset($_POST['continue_payment'])){
    $payment_method = $_POST['payment_method'];
    $card_number = trim($_POST['card_number']);
    $card_name = trim($_POST['card_name']);
    $card_expiry = trim($_POST['card_expiry']);
    $card_cvv = trim($_POST['card_cvv']);
    $address1 = trim($_POST['address1']);
    $city = trim($_POST['city']);
    $state = trim($_POST['state']);
    $postal = trim($_POST['postal']);
    $country = $_POST['country'];
    
    if(strlen($card_number) != 16 || !ctype_digit($card_number)){
        $errors['card_number'] = 'Card number must be 16 digits';
    }
    
    if(strlen($card_name) < 2 || strlen($card_name) > 100){
        $errors['card_name'] = 'Cardholder name required';
    }
    
    if(strlen($card_cvv) != 3 || !ctype_digit($card_cvv)){
        $errors['card_cvv'] = 'CVV must be 3 digits';
    }
    
    if(empty($address1)){
        $errors['address1'] = 'Address is required';
    }
    
    if(empty($errors)){
        $_SESSION['checkout_payment'] = [
            'method' => $payment_method,
            'address1' => $address1,
            'city' => $city,
            'state' => $state,
            'postal' => $postal,
            'country' => $country
        ];
        header("Location: checkout.php?step=3");
        exit;
    }
}

if($step == 3 && isset($_POST['place_order'])){
    $transaction_id = 'TXN' . time() . rand(1000, 9999);
    $order_ids = [];
    
    foreach($_SESSION['cart'] as $index => $service){
        $order_id = str_pad(rand(0, 9999999999), 10, '0', STR_PAD_LEFT);
        
        $stmt = $pdo->prepare("SELECT order_id FROM orders WHERE order_id = :id");
        $stmt->execute(['id' => $order_id]);
        while($stmt->fetch()){
            $order_id = str_pad(rand(0, 9999999999), 10, '0', STR_PAD_LEFT);
            $stmt->execute(['id' => $order_id]);
        }
        
        $req_data = $_SESSION['checkout_requirements'][$index];
        $payment_data = $_SESSION['checkout_payment'];
        
        $expected_delivery = date('Y-m-d', strtotime('+' . $service['delivery_time'] . ' days'));
        
        $stmt = $pdo->prepare("INSERT INTO orders (order_id, client_id, freelancer_id, service_id, service_title, price, delivery_time, revisions_included, requirements, status, payment_method, expected_delivery) VALUES (:order_id, :client, :freelancer, :service, :title, :price, :delivery, :revisions, :requirements, 'Pending', :payment, :expected)");
        
        try {
            $stmt->execute([
                'order_id' => $order_id,
                'client' => $_SESSION['user_id'],
                'freelancer' => $service['freelancer_id'],
                'service' => $service['service_id'],
                'title' => $service['title'],
                'price' => $service['price'],
                'delivery' => $service['delivery_time'],
                'revisions' => $service['revisions_included'],
                'requirements' => $req_data['requirements'],
                'payment' => $payment_data['method'],
                'expected' => $expected_delivery
            ]);
        } catch(Exception $e) {
            $_SESSION['error'] = 'Error creating order: ' . $e->getMessage();
            header("Location: checkout.php?step=3");
            exit;
        }
        
        if(count($req_data['files']) > 0){
            $order_dir = "uploads/orders/$order_id/requirements/";
            if(!is_dir($order_dir)){
                mkdir($order_dir, 0777, true);
            }
            
            foreach($req_data['files'] as $file){
                $final_path = $order_dir . basename($file['path']);
                rename($file['path'], $final_path);
                
                $file_stmt = $pdo->prepare("INSERT INTO file_attachments (order_id, file_path, original_filename, file_size, file_type) VALUES (:order, :path, :original, :size, 'requirement')");
                $file_stmt->execute([
                    'order' => $order_id,
                    'path' => $final_path,
                    'original' => $file['original'],
                    'size' => $file['size']
                ]);
            }
        }
        
        $order_ids[] = $order_id;
    }
    
    $_SESSION['order_success'] = $order_ids;
    unset($_SESSION['cart']);
    unset($_SESSION['checkout_requirements']);
    unset($_SESSION['checkout_payment']);
    
    header("Location: ../orders/ordersuccess.php");
    exit;
}

$cart = $_SESSION['cart'];
$subtotal = 0;
foreach($cart as $item){
    $subtotal += $item->price;
}
$service_fee = $subtotal * 0.05;
$total = $subtotal + $service_fee;
?>
<!DOCTYPE html>
<html>
<head>
<title>Checkout</title>
<link type="text/css" rel="stylesheet" href="../css/style.css"/>
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <?php include '../includes/navigation.php'; ?>
    
    <div class="main-content">
        <h2>Checkout</h2>
        
        <div class="progress-breadcrumb">
            <div class="progress-step <?= $step >= 1 ? 'step-completed' : '' ?> <?= $step == 1 ? 'step-current' : '' ?>">
                <div class="step-circle">1</div>
                <div class="step-label">Service Requirements</div>
            </div>
            <div class="progress-line <?= $step > 1 ? 'line-completed' : '' ?>"></div>
            <div class="progress-step <?= $step >= 2 ? ($step == 2 ? 'step-current' : 'step-completed') : 'step-pending' ?>">
                <div class="step-circle">2</div>
                <div class="step-label">Payment Information</div>
            </div>
            <div class="progress-line <?= $step > 2 ? 'line-completed' : '' ?>"></div>
            <div class="progress-step <?= $step == 3 ? 'step-current' : 'step-pending' ?>">
                <div class="step-circle">3</div>
                <div class="step-label">Review & Confirmation</div>
            </div>
        </div>
        
        <?php if($step == 1): ?>
            <form action="checkout.php?step=1" method="POST" enctype="multipart/form-data">
                <h3>Step 1: Service Requirements</h3>
                
                <?php 
                if(count($cart) == 0) {
                    echo '<div class="message-error">Cart is empty or corrupted. Please add items again.</div>';
                } else {
                    foreach($cart as $index => $service):
                ?>
                    <div class="service-requirement-card">
                        <h4><?= htmlspecialchars($service['title']) ?></h4>
                        <p>Freelancer: <?= htmlspecialchars($service['freelancer_name']) ?> | Price: $<?= number_format($service['price'], 2) ?> | Delivery: <?= $service['delivery_time'] ?> days</p>
                        
                        <label class="required">Service Requirements</label>
                        <textarea name="requirements_<?= $index ?>" rows="4" placeholder="Describe what you need..." class="<?= isset($errors['requirements_' . $index]) ? 'input-error' : '' ?>"><?= isset($_SESSION['checkout_requirements'][$index]) ? htmlspecialchars($_SESSION['checkout_requirements'][$index]['requirements']) : '' ?></textarea>
                        <?php if(isset($errors['requirements_' . $index])): ?>
                            <span class="form-error"><?= $errors['requirements_' . $index] ?></span>
                        <?php endif; ?>
                        
                        <label>Special Instructions (Optional)</label>
                        <textarea name="instructions_<?= $index ?>" rows="2" placeholder="Any additional instructions..."></textarea>
                        
                        <label>Preferred Deadline (Optional)</label>
                        <input type="date" name="deadline_<?= $index ?>" min="<?= date('Y-m-d', strtotime('+' . $service['delivery_time'] . ' days')) ?>">
                        
                        <label>Requirement Files (Optional, Max 3)</label>
                        <input type="file" name="files_<?= $index ?>[]" multiple>
                        <p style="font-size: 13px; color: #6c757d;">PDF, DOC, DOCX, TXT, ZIP, JPG, PNG - Max 10MB each</p>
                        <?php if(isset($errors['files_' . $index])): ?>
                            <span class="form-error"><?= $errors['files_' . $index] ?></span>
                        <?php endif; ?>
                    </div>
                <?php endforeach;
                }
                ?>
                
                <div class="form-actions">
                    <button type="submit" name="continue_requirements" class="btn-primary">Continue to Payment</button>
                    <a href="cart.php" class="btn-secondary">Edit Cart</a>
                </div>
            </form>
        <?php endif; ?>
        
        <?php if($step == 2): ?>
            <form action="checkout.php?step=2" method="POST">
                <h3>Step 2: Payment Information</h3>
                
                <label class="required">Payment Method</label>
                <select name="payment_method">
                    <option value="Credit Card">Credit Card</option>
                    <option value="PayPal">PayPal</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                </select>
                
                <h4>Card Information</h4>
                
                <label class="required">Card Number</label>
                <input type="text" name="card_number" placeholder="1234567812345678" maxlength="16" class="<?= isset($errors['card_number']) ? 'input-error' : '' ?>">
                <?php if(isset($errors['card_number'])): ?>
                    <span class="form-error"><?= $errors['card_number'] ?></span>
                <?php endif; ?>
                
                <label class="required">Cardholder Name</label>
                <input type="text" name="card_name" class="<?= isset($errors['card_name']) ? 'input-error' : '' ?>">
                <?php if(isset($errors['card_name'])): ?>
                    <span class="form-error"><?= $errors['card_name'] ?></span>
                <?php endif; ?>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div>
                        <label class="required">Expiration Date (MM/YY)</label>
                        <input type="text" name="card_expiry" placeholder="12/25">
                    </div>
                    <div>
                        <label class="required">CVV</label>
                        <input type="text" name="card_cvv" maxlength="3" class="<?= isset($errors['card_cvv']) ? 'input-error' : '' ?>">
                        <?php if(isset($errors['card_cvv'])): ?>
                            <span class="form-error"><?= $errors['card_cvv'] ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <h4>Billing Address</h4>
                
                <label class="required">Address Line 1</label>
                <input type="text" name="address1" class="<?= isset($errors['address1']) ? 'input-error' : '' ?>">
                <?php if(isset($errors['address1'])): ?>
                    <span class="form-error"><?= $errors['address1'] ?></span>
                <?php endif; ?>
                
                <label>Address Line 2 (Optional)</label>
                <input type="text" name="address2">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div>
                        <label class="required">City</label>
                        <input type="text" name="city">
                    </div>
                    <div>
                        <label class="required">State/Province</label>
                        <input type="text" name="state">
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div>
                        <label class="required">Postal Code</label>
                        <input type="text" name="postal">
                    </div>
                    <div>
                        <label class="required">Country</label>
                        <select name="country">
                            <option value="Palestine">Palestine</option>
                            <option value="Jordan">Jordan</option>
                            <option value="Egypt">Egypt</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="continue_payment" class="btn-primary">Continue to Review</button>
                    <a href="checkout.php?step=1" class="btn-secondary">Back</a>
                </div>
            </form>
        <?php endif; ?>
        
        <?php if($step == 3): ?>
            <div class="checkout-review-layout">
                <div class="review-main">
                    <h3>Review Your Order</h3>
                    
                    <?php foreach($cart as $index => $service): ?>
                        <?php $req = $_SESSION['checkout_requirements'][$index]; ?>
                        <div class="order-review-card">
                            <h4><?= htmlspecialchars($service['title']) ?></h4>
                            <p><strong>Freelancer:</strong> <?= htmlspecialchars($service['freelancer_name']) ?></p>
                            <p><strong>Price:</strong> $<?= number_format($service['price'], 2) ?></p>
                            <p><strong>Delivery:</strong> <?= $service['delivery_time'] ?> days</p>
                            <p><strong>Requirements:</strong> <?= htmlspecialchars($req['requirements']) ?></p>
                            <?php if($req['instructions']): ?>
                                <p><strong>Instructions:</strong> <?= htmlspecialchars($req['instructions']) ?></p>
                            <?php endif; ?>
                            <?php if(count($req['files']) > 0): ?>
                                <p><strong>Files:</strong> <?= count($req['files']) ?> file(s) uploaded</p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    
                    <?php $payment = $_SESSION['checkout_payment']; ?>
                    <div class="payment-review">
                        <h4>Payment Information</h4>
                        <p><strong>Method:</strong> <?= htmlspecialchars($payment['method']) ?></p>
                        <p><strong>Billing Address:</strong> <?= htmlspecialchars($payment['address1']) ?>, <?= htmlspecialchars($payment['city']) ?>, <?= htmlspecialchars($payment['country']) ?></p>
                    </div>
                    
                    <form action="checkout.php?step=3" method="POST">
                        <div class="checkbox-group">
                            <label>
                                <input type="checkbox" name="terms" required>
                                I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
                            </label>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="place_order" class="btn-success" style="width: 100%; font-size: 18px;">Place Order</button>
                            <a href="checkout.php?step=2" class="btn-secondary">Edit Payment</a>
                            <a href="checkout.php?step=1" class="btn-secondary">Edit Requirements</a>
                        </div>
                    </form>
                </div>
                
                <div class="review-sidebar">
                    <div class="order-summary-checkout">
                        <h3>Order Summary</h3>
                        <p>You will place <?= count($cart) ?> order(s)</p>
                        
                        <?php foreach($cart as $service): ?>
                            <div class="summary-service-card">
                                <h5><?= htmlspecialchars($service['title']) ?></h5>
                                <p><?= htmlspecialchars($service['freelancer_name']) ?></p>
                                <p class="service-total">$<?= number_format($service['price'], 2) ?></p>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="summary-totals">
                            <div class="summary-row">
                                <span>Subtotal</span>
                                <span>$<?= number_format($subtotal, 2) ?></span>
                            </div>
                            <div class="summary-row">
                                <span>Service Fee (5%)</span>
                                <span>$<?= number_format($service_fee, 2) ?></span>
                            </div>
                            <div class="summary-row summary-total">
                                <span>Total</span>
                                <span>$<?= number_format($total, 2) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
    </div>
</div>

<?php include '../includes/footer.php'; ?>

</body>
</html>