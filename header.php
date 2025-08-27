<header class="header">
    <?php 
    // Check if we're in the admin directory
    $is_admin_page = strpos($_SERVER['PHP_SELF'], '/admin/') !== false;
    ?>
    <div class="container">
        <div class="header-content">
            <div class="logo">
                <a href="<?php echo $is_admin_page ? '../index.php' : 'index.php'; ?>">
                    <i class="fas fa-home"></i>
                    <span>RealEstate</span>
                </a>
            </div>
            
            <nav class="nav-menu">
                <ul class="nav-list">
                    <li><a href="<?php echo $is_admin_page ? '../index.php' : 'index.php'; ?>">Home</a></li>
                    <li><a href="<?php echo $is_admin_page ? '../properties.php' : 'properties.php'; ?>">Buy</a></li>
                    <li><a href="<?php echo $is_admin_page ? '../properties.php?type=rent' : 'properties.php?type=rent'; ?>">Rent</a></li>
                    <li><a href="<?php echo $is_admin_page ? '../sell.php' : 'sell.php'; ?>">Sell</a></li>
                    <li><a href="<?php echo $is_admin_page ? '../contact.php' : 'contact.php'; ?>">Contact</a></li>
                </ul>
            </nav>
            
            <div class="header-actions">
                <?php if (isLoggedIn()): ?>
                    <div class="user-menu">
                        <button class="user-menu-btn">
                            <i class="fas fa-user"></i>
                            <span><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="user-dropdown">
                            <?php if (hasRole('admin')): ?>
                                <?php $admin_prefix = $is_admin_page ? '' : 'admin/'; ?>
                                <a href="<?php echo $admin_prefix; ?>profile.php">Admin Profile</a>
                            <?php else: ?>
                                <a href="<?php echo $is_admin_page ? '../dashboard.php' : 'dashboard.php'; ?>">Dashboard</a>
                                <a href="<?php echo $is_admin_page ? '../favorites.php' : 'favorites.php'; ?>">Favorites</a>
                                <a href="<?php echo $is_admin_page ? '../profile.php' : 'profile.php'; ?>">Profile</a>
                            <?php endif; ?>
                            <a href="<?php echo $is_admin_page ? '../logout.php' : 'logout.php'; ?>">Logout</a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline">Login</a>
                    <a href="register.php" class="btn btn-primary">Register</a>
                <?php endif; ?>
            </div>
            
            <button class="mobile-menu-btn">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
</header>
