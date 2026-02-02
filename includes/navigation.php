<nav class="navigation">
    <?php
    $current_page = basename($_SERVER['PHP_SELF']);
    
    if(!isset($_SESSION['user_id'])){
        echo '<a href="/project/index.php" class="nav-link ' . ($current_page == 'index.php' ? 'nav-link-active' : '') . '">Home</a>';
        echo '<a href="/project/services/browseservices.php" class="nav-link ' . ($current_page == 'browseservices.php' ? 'nav-link-active' : '') . '">Browse Services</a>';
        echo '<a href="/project/auth/login.php" class="nav-link ' . ($current_page == 'login.php' ? 'nav-link-active' : '') . '">Login</a>';
        echo '<a href="/project/auth/register.php" class="nav-link ' . ($current_page == 'register.php' ? 'nav-link-active' : '') . '">Sign Up</a>';
    }
    elseif($_SESSION['user_role'] == 'Client'){
        echo '<a href="/project/index.php" class="nav-link ' . ($current_page == 'index.php' ? 'nav-link-active' : '') . '">Home</a>';
        echo '<a href="/project/services/browseservices.php" class="nav-link ' . ($current_page == 'browseservices.php' ? 'nav-link-active' : '') . '">Browse Services</a>';
        echo '<a href="/project/orders/myorders.php" class="nav-link ' . ($current_page == 'myorders.php' ? 'nav-link-active' : '') . '">My Orders</a>';
        echo '<a href="/project/user/profile.php" class="nav-link ' . ($current_page == 'profile.php' ? 'nav-link-active' : '') . '">My Profile</a>';
        echo '<a href="/project/auth/logout.php" class="nav-link">Logout</a>';
    }
    elseif($_SESSION['user_role'] == 'Freelancer'){
        echo '<a href="/project/index.php" class="nav-link ' . ($current_page == 'index.php' ? 'nav-link-active' : '') . '">Home</a>';
        echo '<a href="/project/services/browseservices.php" class="nav-link ' . ($current_page == 'browseservices.php' ? 'nav-link-active' : '') . '">Browse Services</a>';
        echo '<a href="/project/services/myservices.php" class="nav-link ' . ($current_page == 'myservices.php' ? 'nav-link-active' : '') . '">My Services</a>';
        echo '<a href="/project/orders/myorders.php" class="nav-link ' . ($current_page == 'myorders.php' ? 'nav-link-active' : '') . '">My Orders</a>';
        echo '<a href="/project/user/profile.php" class="nav-link ' . ($current_page == 'profile.php' ? 'nav-link-active' : '') . '">My Profile</a>';
        echo '<a href="/project/auth/logout.php" class="nav-link">Logout</a>';
    }
    ?>
</nav>