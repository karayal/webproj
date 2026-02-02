<?php
session_start();
require_once '../db.php.inc';

if(!isset($_SESSION['user_id'])){
    header("Location: /project/auth/login.php");
    exit;
}

if(!isset($_POST['service_id'])){
    header("Location: /project/services/browseservices.php");
    exit;
}

try {
    $service_id = $_POST['service_id'];

    $stmt = $pdo->prepare("SELECT s.*, u.first_name, u.last_name 
                           FROM services s 
                           JOIN users u ON s.freelancer_id = u.user_id 
                           WHERE s.service_id = :id AND s.status = 'Active'");
    $stmt->execute(['id' => $service_id]);
    $service_data = $stmt->fetch();

    if(!$service_data){
        $_SESSION['error'] = 'Service not found or inactive';
        header("Location: /project/services/browseservices.php");
        exit;
    }

    if($service_data['freelancer_id'] == $_SESSION['user_id']){
        $_SESSION['error'] = 'Cannot add your own service to cart';
        header("Location: /project/services/servicedetail.php?id=$service_id");
        exit;
    }

    if(!isset($_SESSION['cart'])){
        $_SESSION['cart'] = [];
    }

    foreach($_SESSION['cart'] as $item){
        if($item['service_id'] == $service_id){
            $_SESSION['error'] = 'Service already in cart';
            header("Location: /project/services/servicedetail.php?id=$service_id");
            exit;
        }
    }

    $_SESSION['cart'][] = [
        'service_id' => $service_data['service_id'],
        'title' => $service_data['title'],
        'freelancer_id' => $service_data['freelancer_id'],
        'freelancer_name' => $service_data['first_name'] . ' ' . $service_data['last_name'],
        'category' => $service_data['category'],
        'subcategory' => $service_data['subcategory'],
        'description' => $service_data['description'],
        'price' => $service_data['price'],
        'delivery_time' => $service_data['delivery_time'],
        'revisions_included' => $service_data['revisions_included'],
        'image_1' => $service_data['image_1']
    ];

    if(isset($_POST['order_now'])){
        header("Location: /project/cart/checkout.php");
    } else {
        $_SESSION['success'] = 'Service added to cart successfully!';
        header("Location: /project/services/servicedetail.php?id=$service_id");
    }
} catch(Exception $e) {
    $_SESSION['error'] = 'Error adding to cart: ' . $e->getMessage();
    header("Location: /project/services/browseservices.php");
}
exit;
?>