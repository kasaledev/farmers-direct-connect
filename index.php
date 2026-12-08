<?php
require_once 'config/database.php';
require_once 'config/constants.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Farm to Retail Direct</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">

    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Open+Sans:wght@400;600&display=swap"
        rel="stylesheet">
</head>

<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm fixed-top">
        <div class="container">
            <a class="navbar-brand fw-bold text-success" href="index.php">
                <i class="fas fa-seedling me-2"></i><?php echo SITE_NAME; ?>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link active" href="#home">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#how-it-works">How It Works</a></li>
                    <li class="nav-item"><a class="nav-link" href="#products">Products</a></li>
                    <li class="nav-item"><a class="nav-link" href="#farmers">Farmers</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>

                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                                data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle me-1"></i> <?php echo $_SESSION['full_name']; ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item"
                                        href="modules/dashboard/<?php echo $_SESSION['user_type']; ?>.php">Dashboard</a>
                                </li>
                                <li><a class="dropdown-item" href="modules/messaging/inbox.php">Messages</a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item" href="modules/auth/logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="modules/auth/login.php">Login</a></li>
                        <li class="nav-item"><a class="btn btn-success ms-2" href="modules/auth/register.php">Sign Up
                                Free</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero-section py-5 mt-5">
        <div class="container py-5">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold mb-4">Connecting Farmers Directly to Retailers</h1>
                    <p class="lead mb-4">Eliminate middlemen, get fair prices, and build sustainable relationships
                        between farmers and retailers with our modern platform.</p>
                    <div class="d-flex gap-3">
                        <a href="modules/auth/register.php?type=farmer" class="btn btn-success btn-lg px-4">
                            <i class="fas fa-tractor me-2"></i>I'm a Farmer
                        </a>
                        <a href="modules/auth/register.php?type=retailer" class="btn btn-outline-success btn-lg px-4">
                            <i class="fas fa-store me-2"></i>I'm a Retailer
                        </a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <img src="https://images.unsplash.com/photo-1500382017468-9049fed747ef?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1000&q=80"
                        alt="Farm to Table" class="img-fluid rounded shadow">
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section id="how-it-works" class="py-5 bg-light">
        <div class="container py-5">
            <h2 class="text-center fw-bold mb-5">How It Works</h2>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100 text-center p-4">
                        <div class="card-icon bg-success bg-opacity-10 rounded-circle d-inline-flex p-3 mb-3">
                            <i class="fas fa-user-plus fa-2x text-success"></i>
                        </div>
                        <h4>1. Create Account</h4>
                        <p>Sign up as a farmer or retailer. Get verified to build trust in our community.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100 text-center p-4">
                        <div class="card-icon bg-success bg-opacity-10 rounded-circle d-inline-flex p-3 mb-3">
                            <i class="fas fa-seedling fa-2x text-success"></i>
                        </div>
                        <h4>2. List/Browse Products</h4>
                        <p>Farmers list their fresh produce. Retailers browse and find quality products.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100 text-center p-4">
                        <div class="card-icon bg-success bg-opacity-10 rounded-circle d-inline-flex p-3 mb-3">
                            <i class="fas fa-handshake fa-2x text-success"></i>
                        </div>
                        <h4>3. Connect & Transact</h4>
                        <p>Communicate directly, negotiate prices, and complete transactions securely.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <section id="products" class="py-5">
        <div class="container py-5">
            <h2 class="text-center fw-bold mb-5">Fresh From Our Farms</h2>

            <?php
            // Fetch featured products
            $conn = getDatabaseConnection();
            $sql = "SELECT p.*, u.business_name, u.full_name 
                    FROM products p 
                    JOIN users u ON p.farmer_id = u.id 
                    WHERE p.status = 'available' 
                    ORDER BY p.created_at DESC 
                    LIMIT 6";

            $result = $conn->query($sql);

            if ($result->num_rows > 0):
                ?>
                <div class="row g-4">
                    <?php while ($product = $result->fetch_assoc()): ?>
                        <div class="col-md-4">
                            <div class="card product-card h-100 border-0 shadow-sm">
                                <div class="product-image position-relative">
                                    <img src="<?php echo $product['image_url'] ?: 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80'; ?>"
                                        class="card-img-top" alt="<?php echo $product['name']; ?>">
                                    <?php if ($product['organic']): ?>
                                        <span class="badge bg-success position-absolute top-0 end-0 m-3">Organic</span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo $product['name']; ?></h5>
                                    <p class="card-text text-muted small">
                                        <?php echo substr($product['description'], 0, 100); ?>...
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <span class="h5 text-success">$<?php echo $product['price']; ?></span>
                                            <span class="text-muted">/<?php echo $product['unit']; ?></span>
                                        </div>
                                        <span class="badge bg-light text-dark">
                                            <i class="fas fa-user me-1"></i> <?php echo $product['business_name']; ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="card-footer bg-white border-top-0">
                                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_type'] == 'retailer'): ?>
                                        <button class="btn btn-outline-success btn-sm w-100 add-to-cart"
                                            data-id="<?php echo $product['id']; ?>">
                                            <i class="fas fa-cart-plus me-1"></i> Add to Cart
                                        </button>
                                    <?php else: ?>
                                        <a href="modules/auth/login.php" class="btn btn-outline-success btn-sm w-100">
                                            <i class="fas fa-sign-in-alt me-1"></i> Login to Order
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>

                <div class="text-center mt-5">
                    <a href="modules/products/view.php" class="btn btn-success px-4">
                        <i class="fas fa-store me-2"></i>View All Products
                    </a>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <p class="text-muted">No products available yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="py-5 bg-success text-white">
        <div class="container py-4">
            <div class="row text-center">
                <div class="col-md-3">
                    <h2 class="display-4 fw-bold">50+</h2>
                    <p class="lead">Verified Farmers</p>
                </div>
                <div class="col-md-3">
                    <h2 class="display-4 fw-bold">200+</h2>
                    <p class="lead">Products Listed</p>
                </div>
                <div class="col-md-3">
                    <h2 class="display-4 fw-bold">100+</h2>
                    <p class="lead">Happy Retailers</p>
                </div>
                <div class="col-md-3">
                    <h2 class="display-4 fw-bold">$25K+</h2>
                    <p class="lead">Monthly Transactions</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4">
                    <h4 class="fw-bold mb-3">
                        <i class="fas fa-seedling me-2"></i><?php echo SITE_NAME; ?>
                    </h4>
                    <p>Connecting farmers directly to retailers for fair pricing and sustainable agriculture.</p>
                </div>
                <div class="col-lg-2">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="#home" class="text-white-50 text-decoration-none">Home</a></li>
                        <li><a href="#how-it-works" class="text-white-50 text-decoration-none">How It Works</a></li>
                        <li><a href="#products" class="text-white-50 text-decoration-none">Products</a></li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h5>Account</h5>
                    <ul class="list-unstyled">
                        <li><a href="modules/auth/login.php" class="text-white-50 text-decoration-none">Login</a></li>
                        <li><a href="modules/auth/register.php" class="text-white-50 text-decoration-none">Register as
                                Farmer</a></li>
                        <li><a href="modules/auth/register.php?type=retailer"
                                class="text-white-50 text-decoration-none">Register as Retailer</a></li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h5>Contact Us</h5>
                    <p class="mb-1"><i class="fas fa-phone me-2"></i> +1 (555) 123-4567</p>
                    <p class="mb-1"><i class="fas fa-envelope me-2"></i> support@farmersdirect.com</p>
                    <div class="mt-3">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-twitter fa-lg"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-instagram fa-lg"></i></a>
                    </div>
                </div>
            </div>
            <hr class="bg-white-50 my-4">
            <div class="text-center">
                <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
</body>

</html>