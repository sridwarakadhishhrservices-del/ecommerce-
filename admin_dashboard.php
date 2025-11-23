<?php
session_start();

// 1. SECURITY CHECK: Ensure user is logged in as an Admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== TRUE) {
    // If not logged in, redirect them to the admin login page
    header("Location: admin_login.php");
    exit();
}

// Include your database connection and run any data queries for the dashboard here
include 'db_connect.php'; 

// --- Example: Fetching basic metrics for the dashboard ---
$total_users = 0;
$total_products = 0;

$result_users = $pdo->query("SELECT COUNT(user_id) AS total FROM users");
if ($result_users) {
    $total_users = $result_users->fetch(PDO::FETCH_ASSOC)['total'];
}

$result_products = $pdo->query("SELECT COUNT(product_id) AS total FROM products");
if ($result_products) {
    $total_products = $result_products->fetch(PDO::FETCH_ASSOC)['total'];
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - BulkBuy24 Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f9fafb; }
        .admin-sidebar { background-color: #1f2937; } /* Dark Gray */
        .admin-link:hover { background-color: #374151; }
        .stat-card { background-color: white; border-left: 4px solid #f59e0b; } /* Amber border */
    </style>
</head>
<body class="flex min-h-screen">

    <div class="admin-sidebar w-64 p-6 flex flex-col justify-between shadow-xl">
        <div>
            <div class="text-white text-3xl font-extrabold mb-8 border-b border-gray-700 pb-4">
                BB<span class="text-amber-400">24</span> Admin
            </div>
            <nav class="space-y-2">
                <a href="admin_dashboard.php" class="admin-link flex items-center p-3 rounded-lg text-white font-semibold bg-gray-700/50">
                    <i data-lucide="layout-dashboard" class="w-5 h-5 mr-3"></i> Dashboard
                </a>
                <a href="admin_products.php" class="admin-link flex items-center p-3 rounded-lg text-gray-300 hover:text-white">
                    <i data-lucide="package" class="w-5 h-5 mr-3"></i> Products
                </a>
                <a href="admin_users.php" class="admin-link flex items-center p-3 rounded-lg text-gray-300 hover:text-white">
                    <i data-lucide="users" class="w-5 h-5 mr-3"></i> Users
                </a>
                <a href="#" class="admin-link flex items-center p-3 rounded-lg text-gray-300 hover:text-white">
                    <i data-lucide="shopping-cart" class="w-5 h-5 mr-3"></i> Orders
                </a>
            </nav>
        </div>
        
        <a href="admin_logout.php" class="flex items-center p-3 rounded-lg text-red-400 hover:bg-gray-700">
            <i data-lucide="log-out" class="w-5 h-5 mr-3"></i> Logout
        </a>
    </div>

    <div class="flex-1 p-10">
        <h1 class="text-4xl font-bold text-gray-800 mb-8">Admin Dashboard</h1>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
            <div class="stat-card p-6 rounded-lg shadow-md flex justify-between items-center">
                <div>
                    <p class="text-sm font-medium text-gray-500">Total Users</p>
                    <p class="text-3xl font-extrabold text-gray-900 mt-1"><?php echo number_format($total_users); ?></p>
                </div>
                <i data-lucide="users" class="w-10 h-10 text-amber-500 opacity-50"></i>
            </div>

            <div class="stat-card p-6 rounded-lg shadow-md flex justify-between items-center">
                <div>
                    <p class="text-sm font-medium text-gray-500">Active Products</p>
                    <p class="text-3xl font-extrabold text-gray-900 mt-1"><?php echo number_format($total_products); ?></p>
                </div>
                <i data-lucide="package" class="w-10 h-10 text-amber-500 opacity-50"></i>
            </div>

            <div class="stat-card p-6 rounded-lg shadow-md flex justify-between items-center border-l-4 border-gray-400">
                <div>
                    <p class="text-sm font-medium text-gray-500">Revenue (Monthly Est.)</p>
                    <p class="text-3xl font-extrabold text-gray-900 mt-1">₹5.6M</p>
                </div>
                <i data-lucide="trending-up" class="w-10 h-10 text-gray-400 opacity-50"></i>
            </div>
        </div>

        <h2 class="text-2xl font-semibold text-gray-800 mb-4">Quick Actions</h2>
        <div class="flex space-x-4">
            <a href="admin_products.php" class="flex items-center bg-indigo-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-indigo-700 transition shadow-lg">
                <i data-lucide="plus" class="w-5 h-5 mr-2"></i> Add New Product
            </a>
            <a href="admin_users.php" class="flex items-center bg-gray-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-gray-700 transition shadow-lg">
                <i data-lucide="user-plus" class="w-5 h-5 mr-2"></i> Manage Users
            </a>
        </div>
    </div>

    <script>
        // Initialize Lucide Icons
        lucide.createIcons();
    </script>
</body>
</html>