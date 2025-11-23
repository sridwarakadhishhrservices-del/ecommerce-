<?php
session_start();
include 'db_connect.php';

// 1. SECURITY CHECK: Ensure user is logged in as an Admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== TRUE) {
    header("Location: admin_login.php");
    exit();
}

$error = '';
$success = '';
$orders = [];
$filter_status = $_GET['status'] ?? 'All'; // Get status from URL, default to 'All'

// --- A. Define Base Query ---
$query = "
    SELECT 
        o.order_id, 
        o.user_id, 
        o.order_date, 
        o.total_amount, 
        o.status,
        u.first_name, 
        u.last_name, 
        u.email
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
";

// --- B. Add Filtering Logic ---
$query_params = [];
$param_types = '';

if ($filter_status !== 'All') {
    // Only allow valid enum values to prevent SQL injection or errors
    $valid_statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled']; 
    
    if (in_array($filter_status, $valid_statuses)) {
        $query .= " WHERE o.status = ?";
        $query_params[] = $filter_status;
        $param_types .= 's';
    } else {
        // Reset to 'All' if an invalid status is requested
        $filter_status = 'All';
    }
}

// --- C. Finalize Query and Execute ---
$query .= " ORDER BY o.order_date DESC";

if ($filter_status !== 'All') {
    // Use prepared statement for filtered query
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param($param_types, ...$query_params);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
    } else {
        $error = "Failed to prepare query: " . $conn->error;
    }
} else {
    // Use simple query for 'All' status
    $result = $conn->query($query);
}


if (empty($error) && $result) {
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
} elseif (empty($error)) {
     $error = "Could not fetch orders: " . $conn->error;
}

if (isset($_GET['success'])) {
    $success = htmlspecialchars($_GET['success']);
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management - BulkBuy24 Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f9fafb; }
        .admin-sidebar { background-color: #1f2937; } 
        .admin-link:hover { background-color: #374151; }
        .amber-btn { background-color: #f59e0b; color: white; transition: background-color 0.15s; }
        .amber-btn:hover { background-color: #d97706; }
    </style>
</head>
<body class="flex min-h-screen">

    <div class="admin-sidebar w-64 p-6 flex flex-col justify-between shadow-xl">
        <div>
            <div class="text-white text-3xl font-extrabold mb-8 border-b border-gray-700 pb-4">
                BB<span class="text-amber-400">24</span> Admin
            </div>
            <nav class="space-y-2">
                <a href="admin_dashboard.php" class="admin-link flex items-center p-3 rounded-lg text-gray-300 hover:text-white">
                    <i data-lucide="layout-dashboard" class="w-5 h-5 mr-3"></i> Dashboard
                </a>
                <a href="admin_products.php" class="admin-link flex items-center p-3 rounded-lg text-gray-300 hover:text-white">
                    <i data-lucide="package" class="w-5 h-5 mr-3"></i> Products
                </a>
                <a href="admin_users.php" class="admin-link flex items-center p-3 rounded-lg text-gray-300 hover:text-white">
                    <i data-lucide="users" class="w-5 h-5 mr-3"></i> Users
                </a>
                <a href="admin_orders.php" class="admin-link flex items-center p-3 rounded-lg text-white font-semibold bg-gray-700/50">
                    <i data-lucide="shopping-cart" class="w-5 h-5 mr-3"></i> Orders
                </a>
            </nav>
        </div>
        
        <a href="admin_logout.php" class="flex items-center p-3 rounded-lg text-red-400 hover:bg-gray-700">
            <i data-lucide="log-out" class="w-5 h-5 mr-3"></i> Logout
        </a>
    </div>

    <div class="flex-1 p-10">
        <h1 class="text-4xl font-bold text-gray-800 mb-2">Order Management</h1>
        <p class="text-gray-500 mb-6">Track customer purchases and manage fulfillment status.</p>

        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4 text-sm" role="alert">
                <span class="block sm:inline"><?php echo $success; ?></span>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4 text-sm" role="alert">
                <span class="block sm:inline"><?php echo $error; ?></span>
            </div>
        <?php endif; ?>
        
        <!-- === NEW FILTER BUTTONS === -->
        <div class="mb-6 flex flex-wrap gap-3">
            <span class="text-gray-600 font-semibold text-sm self-center mr-2">Filter By Status:</span>
            <?php
            // The list of all available statuses (matches the database ENUM)
            $all_statuses = ['All', 'Pending', 'Processing', 'Shipped', 'Delivered'];
            foreach ($all_statuses as $status):
                $isActive = ($filter_status === $status);
                $buttonClass = $isActive 
                    ? 'bg-indigo-600 text-white shadow-md' 
                    : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50';
                $link = ($status === 'All') ? 'admin_orders.php' : 'admin_orders.php?status=' . urlencode($status);
            ?>
            <a href="<?php echo $link; ?>" class="px-4 py-2 text-sm font-semibold rounded-lg transition duration-150 <?php echo $buttonClass; ?> flex items-center">
                <?php echo htmlspecialchars($status); ?> 
                <?php if ($isActive): ?>
                    <i data-lucide="check-circle" class="w-4 h-4 ml-1.5"></i>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
        <!-- === END FILTER BUTTONS === -->

        <div class="bg-white p-6 rounded-lg shadow-xl border border-gray-200 overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead>
                    <tr>
                        <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order ID</th>
                        <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                        <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                        <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="6" class="px-6 py-4 text-center text-gray-500">No orders found matching the status: **<?php echo htmlspecialchars($filter_status); ?>**.</td></tr>
                    <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($order['order_id']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                **<?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?>**<br>
                                <span class="text-xs text-gray-500"><?php echo htmlspecialchars($order['email']); ?></span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-green-600 font-semibold">₹<?php echo number_format($order['total_amount'], 2); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php 
                                    $status = htmlspecialchars($order['status']);
                                    $status_color = match ($status) {
                                        'Delivered' => 'bg-green-100 text-green-800',
                                        'Shipped' => 'bg-indigo-100 text-indigo-800',
                                        'Processing' => 'bg-yellow-100 text-yellow-800',
                                        default => 'bg-red-100 text-red-800', // Pending/Canceled/etc.
                                    };
                                ?>
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status_color; ?>">
                                    <?php echo $status; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                <a href="admin_orders_details.php?id=<?php echo $order['order_id']; ?>" class="text-indigo-600 hover:text-indigo-900 transition">View/Edit Status</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
    <script>
        // Initialize Lucide Icons
        lucide.createIcons();
    </script>
</body>
</html>