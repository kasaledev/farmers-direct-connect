<?php
require_once '../../config/database.php';

// Check if user is logged in and is a farmer
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'farmer') {
    header("Location: ../auth/login.php");
    exit();
}

$conn = getDatabaseConnection();
$farmer_id = $_SESSION['user_id'];

// Get farmer stats
$stats = [];
$result = $conn->query("SELECT COUNT(*) as total_products FROM products WHERE farmer_id = $farmer_id");
$stats['products'] = $result->fetch_assoc()['total_products'];

$result = $conn->query("SELECT COUNT(*) as total_orders FROM orders WHERE farmer_id = $farmer_id");
$stats['orders'] = $result->fetch_assoc()['total_orders'];

$result = $conn->query("SELECT COUNT(*) as pending_orders FROM orders WHERE farmer_id = $farmer_id AND status = 'pending'");
$stats['pending_orders'] = $result->fetch_assoc()['pending_orders'];

$result = $conn->query("SELECT SUM(total_amount) as revenue FROM orders WHERE farmer_id = $farmer_id AND status = 'delivered'");
$stats['revenue'] = $result->fetch_assoc()['revenue'] ?: 0;

// Get recent orders
$orders = $conn->query("SELECT o.*, u.business_name FROM orders o 
                       JOIN users u ON o.retailer_id = u.id 
                       WHERE o.farmer_id = $farmer_id 
                       ORDER BY o.created_at DESC 
                       LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmer Dashboard - Farmers Direct Connect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <?php include '../../includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-2 col-md-3 sidebar">
                <div class="d-flex flex-column p-3">
                    <div class="text-center mb-4">
                        <div class="bg-success rounded-circle p-3 d-inline-block">
                            <i class="fas fa-tractor fa-2x text-white"></i>
                        </div>
                        <h5 class="text-white mt-2 mb-0"><?php echo $_SESSION['business_name']; ?></h5>
                        <p class="text-white-50 small">Farmer Account</p>
                    </div>
                    
                    <ul class="nav nav-pills flex-column">
                        <li class="nav-item">
                            <a href="farmer.php" class="nav-link active">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../products/add.php" class="nav-link">
                                <i class="fas fa-plus-circle me-2"></i>Add Product
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../products/view.php?my=1" class="nav-link">
                                <i class="fas fa-seedling me-2"></i>My Products
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="orders.php" class="nav-link">
                                <i class="fas fa-shopping-cart me-2"></i>Orders
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../messaging/inbox.php" class="nav-link">
                                <i class="fas fa-envelope me-2"></i>Messages
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="profile.php" class="nav-link">
                                <i class="fas fa-user me-2"></i>Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="../auth/logout.php" class="nav-link text-danger">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-lg-10 col-md-9 ml-sm-auto px-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="fw-bold">Farmer Dashboard</h2>
                    <a href="../products/add.php" class="btn btn-success">
                        <i class="fas fa-plus me-2"></i>Add New Product
                    </a>
                </div>
                
                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="dashboard-card bg-success bg-opacity-10">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="text-success"><?php echo $stats['products']; ?></h5>
                                    <p class="text-muted mb-0">Total Products</p>
                                </div>
                                <i class="fas fa-seedling card-icon-large text-success"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card bg-primary bg-opacity-10">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="text-primary"><?php echo $stats['orders']; ?></h5>
                                    <p class="text-muted mb-0">Total Orders</p>
                                </div>
                                <i class="fas fa-shopping-cart card-icon-large text-primary"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card bg-warning bg-opacity-10">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="text-warning"><?php echo $stats['pending_orders']; ?></h5>
                                    <p class="text-muted mb-0">Pending Orders</p>
                                </div>
                                <i class="fas fa-clock card-icon-large text-warning"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card bg-info bg-opacity-10">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="text-info">$<?php echo number_format($stats['revenue'], 2); ?></h5>
                                    <p class="text-muted mb-0">Total Revenue</p>
                                </div>
                                <i class="fas fa-dollar-sign card-icon-large text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Orders -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Recent Orders</h5>
                    </div>
                    <div class="card-body">
                        <?php if($orders->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Retailer</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($order = $orders->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                        <td><?php echo $order['business_name']; ?></td>
                                        <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $order['status'] == 'pending' ? 'warning' : 
                                                     ($order['status'] == 'confirmed' ? 'info' : 
                                                     ($order['status'] == 'shipped' ? 'primary' : 
                                                     ($order['status'] == 'delivered' ? 'success' : 'danger'))); 
                                            ?>">
                                                <?php echo ucfirst($order['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                        <td>
                                            <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-success">
                                                View
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-muted text-center py-3">No orders yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-6">
                                        <a href="../products/add.php" class="btn btn-outline-success w-100 py-3">
                                            <i class="fas fa-plus fa-2x mb-2"></i><br>
                                            Add Product
                                        </a>
                                    </div>
                                    <div class="col-6">
                                        <a href="inventory.php" class="btn btn-outline-primary w-100 py-3">
                                            <i class="fas fa-boxes fa-2x mb-2"></i><br>
                                            Inventory
                                        </a>
                                    </div>
                                    <div class="col-6">
                                        <a href="../messaging/send.php" class="btn btn-outline-info w-100 py-3">
                                            <i class="fas fa-envelope fa-2x mb-2"></i><br>
                                            Send Message
                                        </a>
                                    </div>
                                    <div class="col-6">
                                        <a href="reports.php" class="btn btn-outline-warning w-100 py-3">
                                            <i class="fas fa-chart-line fa-2x mb-2"></i><br>
                                            Reports
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Recent Messages</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $messages = $conn->query("SELECT m.*, u.business_name FROM messages m 
                                                         JOIN users u ON m.sender_id = u.id 
                                                         WHERE m.receiver_id = $farmer_id 
                                                         ORDER BY m.created_at DESC 
                                                         LIMIT 3");
                                
                                if($messages->num_rows > 0):
                                ?>
                                <div class="list-group list-group-flush">
                                    <?php while($message = $messages->fetch_assoc()): ?>
                                    <a href="../messaging/read.php?id=<?php echo $message['id']; ?>" 
                                       class="list-group-item list-group-item-action border-0 py-3 <?php echo !$message['is_read'] ? 'bg-light' : ''; ?>">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1"><?php echo $message['business_name']; ?></h6>
                                            <small class="text-muted"><?php echo time_ago($message['created_at']); ?></small>
                                        </div>
                                        <p class="mb-1 text-truncate"><?php echo substr($message['message'], 0, 60); ?>...</p>
                                    </a>
                                    <?php endwhile; ?>
                                </div>
                                <?php else: ?>
                                <p class="text-muted text-center py-3">No messages yet.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
</body>
</html>

<?php
// Helper function for time ago
function time_ago($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'just now';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M d, Y', $time);
    }
}
?>