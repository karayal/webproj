<header class="header">
    <div class="header-left">
        <a href="/project/index.php" class="logo">Freelance Marketplace</a>
    </div>
    
    <div class="header-center">
        <form action="/project/services/browseservices.php" method="GET" class="search-form">
            <input type="text" name="search" placeholder="Search services..." class="search-input">
            <button type="submit" class="search-button">Search</button>
        </form>
    </div>
    
    <div class="header-right">
        <?php
        if(!isset($_SESSION['user_id'])){
            echo '<a href="/project/auth/login.php" class="btn-secondary">Login</a>';
            echo '<a href="/project/auth/register.php" class="btn-primary">Sign Up</a>';
        } else {
            echo '<div class="user-card-simple">';
            echo '<span class="user-name">' . htmlspecialchars($_SESSION['user_name']) . '</span>';
            echo '</div>';
            
            $cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
            echo '<a href="/project/cart/cart.php" class="cart-icon">';
            echo '🛒';
            if($cart_count > 0){
                echo '<span class="cart-badge">' . $cart_count . '</span>';
            }
            echo '</a>';
            
            echo '<a href="/project/auth/logout.php" class="btn-secondary">Logout</a>';
        }
        ?>
    </div>
</header>