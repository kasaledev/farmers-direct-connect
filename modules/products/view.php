<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';

$conn = getDatabaseConnection();

// Initialize variables
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$items_per_page = 12;
$offset = ($page - 1) * $items_per_page;

// Check if user wants to see only their products
$my_products = isset($_GET['my']) && isset($_SESSION['user_id']) && $_SESSION['user_type'] == 'farmer';

// Build query with filters
$where_clauses = [];
$params = [];
$types = '';

if ($my_products) {
    $where_clauses[] = "p.farmer_id = ?";
    $params[] = $_SESSION['user_id'];
    $types .= 'i';
}

if (!empty($search)) {
    $where_clauses[] = "(p.name LIKE ? OR p.description LIKE ? OR u.business_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'sss';
}

if (!empty($category) && $category != 'all') {
    $where_clauses[] = "p.category = ?";
    $params[] = $category;
    $types .= 's';
}

// Only show available products for non-farmers
if (!$my_products) {
    $where_clauses[] = "p.status = 'available'";
}

$where_sql = '';
if (!empty($where_clauses)) {
    $where_sql = 'WHERE ' . implode(' AND ', $where_clauses);
}

// Build sort SQL
$sort_sql = '';
switch ($sort) {
    case 'price_low':
        $sort_sql = 'ORDER BY p.price ASC';
        break;
    case 'price_high':
        $sort_sql = 'ORDER BY p.price DESC';
        break;
    case 'newest':
        $sort_sql = 'ORDER BY p.created_at DESC';
        break;
    case 'oldest':
        $sort_sql = 'ORDER BY p.created_at ASC';
        break;
    case 'name':
        $sort_sql = 'ORDER BY p.name ASC';
        break;
    default:
        $sort_sql = 'ORDER BY p.created_at DESC';
}

// Get total count for pagination
$count_sql = "SELECT COUNT(*) as total FROM products p JOIN users u ON p.farmer_id = u.id $where_sql";
$stmt = $conn->prepare($count_sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$count_result = $stmt->get_result();
$total_items = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_items / $items_per_page);

// Get products with pagination
$sql = "SELECT p.*, u.business_name, u.full_name, u.profile_image 
        FROM products p 
        JOIN users u ON p.farmer_id = u.id 
        $where_sql 
        $sort_sql 
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);

// Add pagination parameters
$params[] = $items_per_page;
$params[] = $offset;
$types .= 'ii';

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

// Get categories for filter dropdown
$categories_sql = "SELECT DISTINCT category FROM products ORDER BY category";
$categories_result = $conn->query($categories_sql);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $my_products ? 'My Products' : 'Browse Products'; ?> - <?php echo SITE_NAME; ?></title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="../../assets/css/style.css">

    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Open+Sans:wght@400;600&display=swap"
        rel="stylesheet">

    <style>
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .product-card {
            border: 1px solid #e9ecef;
            border-radius: 10px;
            overflow: hidden;
            transition: all 0.3s ease;
            background: white;
            height: 100%;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .product-image {
            height: 200px;
            overflow: hidden;
            position: relative;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .product-card:hover .product-image img {
            transform: scale(1.05);
        }

        .product-badges {
            position: absolute;
            top: 10px;
            left: 10px;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .product-category {
            background: rgba(0, 0, 0, 0.6);
            color: white;
            padding: 2px 8px;
            border-radius: 3px;
            font-size: 0.75rem;
        }

        .product-actions {
            position: absolute;
            top: 10px;
            right: 10px;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .farmer-info {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #f0f0f0;
        }

        .farmer-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            overflow: hidden;
        }

        .farmer-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .pagination {
            justify-content: center;
            margin-top: 30px;
        }

        .page-link.active {
            background-color: #28a745;
            border-color: #28a745;
            color: white;
        }

        .filter-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .empty-state {
            text-align: center;
            padding: 50px 20px;
            background: #f8f9fa;
            border-radius: 10px;
            margin: 20px 0;
        }

        .empty-state-icon {
            font-size: 4rem;
            color: #6c757d;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>
    <!-- Navigation -->
    <?php if (!isset($_SESSION['user_id']) || !$my_products): ?>
        <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm fixed-top">
            <div class="container">
                <a class="navbar-brand fw-bold text-success" href="../../index.php">
                    <i class="fas fa-seedling me-2"></i><?php echo SITE_NAME; ?>
                </a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item"><a class="nav-link" href="../../index.php">Home</a></li>
                        <li class="nav-item"><a class="nav-link" href="#how-it-works">How It Works</a></li>
                        <li class="nav-item"><a class="nav-link active" href="view.php">Products</a></li>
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
                                            href="../dashboard/<?php echo $_SESSION['user_type']; ?>.php">Dashboard</a></li>
                                    <li><a class="dropdown-item" href="view.php?my=1">My Products</a></li>
                                    <li><a class="dropdown-item" href="../messaging/inbox.php">Messages</a></li>
                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>
                                    <li><a class="dropdown-item" href="../auth/logout.php">Logout</a></li>
                                </ul>
                            </li>
                        <?php else: ?>
                            <li class="nav-item"><a class="nav-link" href="../auth/login.php">Login</a></li>
                            <li class="nav-item"><a class="btn btn-success ms-2" href="../auth/register.php">Sign Up Free</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>
    <?php endif; ?>

    <div class="container py-5 <?php echo (!isset($_SESSION['user_id']) || !$my_products) ? 'mt-5' : ''; ?>">
        <!-- Header Section -->
        <div class="row mb-4">
            <div class="col-md-8">
                <h1 class="fw-bold">
                    <?php if ($my_products): ?>
                        <i class="fas fa-seedling text-success me-2"></i>My Products
                    <?php else: ?>
                        <i class="fas fa-store text-success me-2"></i>Browse Fresh Produce
                    <?php endif; ?>
                </h1>
                <p class="text-muted">
                    <?php if ($my_products): ?>
                        Manage your products, update availability, and track sales
                    <?php else: ?>
                        Fresh from local farms directly to you
                    <?php endif; ?>
                </p>
            </div>
            <div class="col-md-4 text-md-end">
                <?php if (isset($_SESSION['user_id']) && $_SESSION['user_type'] == 'farmer'): ?>
                    <a href="add.php" class="btn btn-success">
                        <i class="fas fa-plus me-2"></i>Add New Product
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- How It Works Section -->
        <?php if (!$my_products): ?>
            <div class="row mb-5" id="how-it-works">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <h3 class="text-center mb-4">How It Works</h3>
                            <div class="row">
                                <div class="col-md-4 text-center mb-4 mb-md-0">
                                    <div class="mb-3">
                                        <div class="rounded-circle bg-success bg-opacity-10 d-inline-flex align-items-center justify-content-center"
                                            style="width: 80px; height: 80px;">
                                            <i class="fas fa-user-plus fa-2x text-success"></i>
                                        </div>
                                    </div>
                                    <h5>1. Create Account</h5>
                                    <p class="text-muted mb-0">Sign up as a farmer or retailer. Get verified to build trust
                                        in our community.</p>
                                    <?php if (!isset($_SESSION['user_id'])): ?>
                                        <a href="../auth/register.php" class="btn btn-outline-success btn-sm mt-2">Sign Up
                                            Now</a>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-4 text-center mb-4 mb-md-0">
                                    <div class="mb-3">
                                        <div class="rounded-circle bg-success bg-opacity-10 d-inline-flex align-items-center justify-content-center"
                                            style="width: 80px; height: 80px;">
                                            <i class="fas fa-seedling fa-2x text-success"></i>
                                        </div>
                                    </div>
                                    <h5>2. List/Browse Products</h5>
                                    <p class="text-muted mb-0">Farmers list their fresh produce. Retailers browse and find
                                        quality products.</p>
                                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_type'] == 'farmer'): ?>
                                        <a href="add.php" class="btn btn-outline-success btn-sm mt-2">Add Product</a>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-4 text-center">
                                    <div class="mb-3">
                                        <div class="rounded-circle bg-success bg-opacity-10 d-inline-flex align-items-center justify-content-center"
                                            style="width: 80px; height: 80px;">
                                            <i class="fas fa-handshake fa-2x text-success"></i>
                                        </div>
                                    </div>
                                    <h5>3. Connect & Transact</h5>
                                    <p class="text-muted mb-0">Communicate directly, negotiate prices, and complete
                                        transactions securely.</p>
                                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_type'] == 'retailer'): ?>
                                        <a href="#products" class="btn btn-outline-success btn-sm mt-2">Shop Now</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Filter and Search Section -->
        <div class="filter-card mb-4">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="fas fa-search text-muted"></i>
                        </span>
                        <input type="text" class="form-control border-start-0" name="search"
                            placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>

                <div class="col-md-3">
                    <select class="form-select" name="category">
                        <option value="all">All Categories</option>
                        <?php while ($cat = $categories_result->fetch_assoc()): ?>
                            <option value="<?php echo $cat['category']; ?>" <?php echo $category == $cat['category'] ? 'selected' : ''; ?>>
                                <?php echo ucfirst($cat['category']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <select class="form-select" name="sort">
                        <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                        <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Price: Low to High
                        </option>
                        <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Price: High to
                            Low</option>
                        <option value="name" <?php echo $sort == 'name' ? 'selected' : ''; ?>>Name A-Z</option>
                        <option value="oldest" <?php echo $sort == 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-success w-100">
                        <i class="fas fa-filter me-1"></i> Apply
                    </button>
                </div>

                <?php if ($my_products): ?>
                    <input type="hidden" name="my" value="1">
                <?php endif; ?>
            </form>

            <?php if (!empty($search) || !empty($category) && $category != 'all'): ?>
                <div class="mt-3">
                    <span class="text-muted">Active filters:</span>
                    <?php if (!empty($search)): ?>
                        <span class="badge bg-light text-dark ms-2">
                            Search: "<?php echo htmlspecialchars($search); ?>"
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['search' => ''])); ?>"
                                class="text-danger ms-1">
                                <i class="fas fa-times"></i>
                            </a>
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($category) && $category != 'all'): ?>
                        <span class="badge bg-light text-dark ms-2">
                            Category: <?php echo ucfirst($category); ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['category' => 'all'])); ?>"
                                class="text-danger ms-1">
                                <i class="fas fa-times"></i>
                            </a>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Results Count -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <span class="text-muted">
                    <?php if ($total_items == 0): ?>
                        No products found
                    <?php else: ?>
                        Showing <?php echo ($offset + 1); ?> - <?php echo min($offset + $items_per_page, $total_items); ?>
                        of <?php echo number_format($total_items); ?> products
                    <?php endif; ?>
                </span>
            </div>
            <?php if (isset($_SESSION['user_id']) && $_SESSION['user_type'] == 'retailer' && !$my_products): ?>
                <a href="../../modules/dashboard/retailer.php" class="btn btn-outline-success btn-sm">
                    <i class="fas fa-shopping-cart me-1"></i> View Cart
                </a>
            <?php endif; ?>
        </div>

        <!-- Products Grid -->
        <div id="products">
            <?php if ($result->num_rows > 0): ?>
                <div class="product-grid">
                    <?php while ($product = $result->fetch_assoc()): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <img src="<?php echo $product['image_url'] ?: 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80'; ?>"
                                    alt="<?php echo htmlspecialchars($product['name']); ?>"
                                    onerror="this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80'">

                                <div class="product-badges">
                                    <span class="product-category">
                                        <i class="fas fa-tag me-1"></i><?php echo ucfirst($product['category']); ?>
                                    </span>
                                    <?php if ($product['organic']): ?>
                                        <span class="badge bg-success">Organic</span>
                                    <?php endif; ?>
                                    <?php if ($product['status'] != 'available'): ?>
                                        <span
                                            class="badge bg-danger"><?php echo ucfirst(str_replace('_', ' ', $product['status'])); ?></span>
                                    <?php endif; ?>
                                </div>

                                <div class="product-actions">
                                    <?php if ($my_products): ?>
                                        <a href="edit.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-light"
                                            title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="p-3">
                                <h5 class="mb-2"><?php echo htmlspecialchars($product['name']); ?></h5>
                                <p class="text-muted small mb-3" style="min-height: 60px;">
                                    <?php echo substr(htmlspecialchars($product['description']), 0, 100); ?>
                                    <?php if (strlen($product['description']) > 100): ?>...<?php endif; ?>
                                </p>

                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div>
                                        <span class="h4 text-success">$<?php echo number_format($product['price'], 2); ?></span>
                                        <span class="text-muted">/<?php echo $product['unit']; ?></span>
                                    </div>
                                    <div class="text-end">
                                        <div class="small text-muted">Available:</div>
                                        <div class="fw-bold"><?php echo number_format($product['quantity'], 2); ?>
                                            <?php echo $product['unit']; ?>
                                        </div>
                                    </div>
                                </div>

                                <?php if ($product['harvest_date']): ?>
                                    <div class="small text-muted mb-2">
                                        <i class="fas fa-calendar-alt me-1"></i>
                                        Harvested: <?php echo date('M d, Y', strtotime($product['harvest_date'])); ?>
                                    </div>
                                <?php endif; ?>

                                <div class="farmer-info">
                                    <div class="farmer-avatar">
                                        <?php if ($product['profile_image']): ?>
                                            <img src="<?php echo $product['profile_image']; ?>"
                                                alt="<?php echo htmlspecialchars($product['full_name']); ?>">
                                        <?php else: ?>
                                            <div
                                                class="bg-success text-white d-flex align-items-center justify-content-center h-100">
                                                <i class="fas fa-user"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="fw-bold"><?php echo htmlspecialchars($product['business_name']); ?></div>
                                        <div class="small text-muted"><?php echo htmlspecialchars($product['full_name']); ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-3">
                                    <?php if (isset($_SESSION['user_id'])): ?>
                                        <?php if ($_SESSION['user_type'] == 'retailer' && !$my_products && $product['status'] == 'available'): ?>
                                            <button class="btn btn-success w-100 add-to-cart" data-id="<?php echo $product['id']; ?>">
                                                <i class="fas fa-cart-plus me-1"></i> Add to Cart
                                            </button>
                                        <?php elseif ($_SESSION['user_type'] == 'farmer' && $product['farmer_id'] == $_SESSION['user_id']): ?>
                                            <div class="btn-group w-100">
                                                <a href="edit.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-primary">
                                                    <i class="fas fa-edit me-1"></i> Edit
                                                </a>
                                                <a href="javascript:void(0)" onclick="confirmDelete(<?php echo $product['id']; ?>)"
                                                    class="btn btn-outline-danger">
                                                    <i class="fas fa-trash me-1"></i> Delete
                                                </a>
                                            </div>
                                        <?php elseif ($_SESSION['user_type'] == 'farmer' && !$my_products): ?>
                                            <a href="javascript:void(0)" class="btn btn-outline-secondary w-100" data-bs-toggle="modal"
                                                data-bs-target="#messageModal"
                                                onclick="setReceiver(<?php echo $product['farmer_id']; ?>, '<?php echo htmlspecialchars($product['business_name']); ?>')">
                                                <i class="fas fa-envelope me-1"></i> Contact Farmer
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <a href="../auth/login.php" class="btn btn-outline-success w-100">
                                            <i class="fas fa-sign-in-alt me-1"></i> Login to Purchase
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Product pagination">
                        <ul class="pagination">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link"
                                        href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link"
                                        href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link"
                                        href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>

            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-seedling"></i>
                    </div>
                    <h4>No products found</h4>
                    <p class="text-muted mb-4">
                        <?php if ($my_products): ?>
                            You haven't listed any products yet.
                        <?php else: ?>
                            No products match your search criteria.
                        <?php endif; ?>
                    </p>
                    <?php if ($my_products): ?>
                        <a href="add.php" class="btn btn-success">
                            <i class="fas fa-plus me-2"></i>Add Your First Product
                        </a>
                    <?php else: ?>
                        <a href="view.php" class="btn btn-outline-success">Clear Filters</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Message Modal -->
        <div class="modal fade" id="messageModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Send Message</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form id="messageForm" action="../messaging/send.php" method="POST">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">To</label>
                                <input type="text" id="receiverName" class="form-control" readonly>
                                <input type="hidden" id="receiverId" name="receiver_id">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Subject</label>
                                <input type="text" class="form-control" name="subject"
                                    placeholder="Regarding your product...">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Message</label>
                                <textarea class="form-control" name="message" rows="4"
                                    placeholder="Type your message here..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success">Send Message</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php if (!$my_products): ?>
        <footer class="bg-dark text-white py-5 mt-5">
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
                            <li><a href="../../index.php" class="text-white-50 text-decoration-none">Home</a></li>
                            <li><a href="view.php" class="text-white-50 text-decoration-none">Products</a></li>
                            <li><a href="#how-it-works" class="text-white-50 text-decoration-none">How It Works</a></li>
                        </ul>
                    </div>
                    <div class="col-lg-3">
                        <h5>Account</h5>
                        <ul class="list-unstyled">
                            <li><a href="../auth/login.php" class="text-white-50 text-decoration-none">Login</a></li>
                            <li><a href="../auth/register.php" class="text-white-50 text-decoration-none">Register as
                                    Farmer</a></li>
                            <li><a href="../auth/register.php?type=retailer"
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
                    <p>&copy; <?php echo date('Y'); ?>     <?php echo SITE_NAME; ?>. All rights reserved.</p>
                </div>
            </div>
        </footer>
    <?php endif; ?>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Custom JS -->
    <script>
        // Add to cart functionality
        document.querySelectorAll('.add-to-cart').forEach(button => {
            button.addEventListener('click', function () {
                const productId = this.getAttribute('data-id');
                addToCart(productId);
            });
        });

        function addToCart(productId) {
            fetch('../../modules/cart/add.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ product_id: productId, quantity: 1 })
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert('Product added to cart!', 'success');
                    } else {
                        showAlert(data.message || 'Failed to add to cart', 'danger');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('Network error. Please try again.', 'danger');
                });
        }

        function showAlert(message, type = 'info') {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
            alertDiv.style.cssText = 'top: 80px; right: 20px; z-index: 1050; min-width: 300px;';
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;

            document.body.appendChild(alertDiv);

            setTimeout(() => {
                alertDiv.classList.remove('show');
                setTimeout(() => alertDiv.remove(), 150);
            }, 3000);
        }

        function setReceiver(receiverId, receiverName) {
            document.getElementById('receiverId').value = receiverId;
            document.getElementById('receiverName').value = receiverName;
        }

        function confirmDelete(productId) {
            if (confirm('Are you sure you want to delete this product? This action cannot be undone.')) {
                window.location.href = `delete.php?id=${productId}`;
            }
        }

        // Message form submission
        document.getElementById('messageForm').addEventListener('submit', function (e) {
            e.preventDefault();

            const formData = new FormData(this);

            fetch(this.action, {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert('Message sent successfully!', 'success');
                        const modal = bootstrap.Modal.getInstance(document.getElementById('messageModal'));
                        modal.hide();
                        this.reset();
                    } else {
                        showAlert(data.message || 'Failed to send message', 'danger');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('Network error. Please try again.', 'danger');
                });
        });
    </script>
</body>

</html>

<?php
// Close database connection
if (isset($conn)) {
    $conn->close();
}
?>