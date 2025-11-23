<?php
// seller_products.php
// Allows 'Active' sellers to manage (Add, View, Edit, Delete) their products.
session_start();
require_once 'db_connect.php';

// --- Security Check & Redirection (Copied from Dashboard for consistency) ---
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Seller') {
    header("Location: seller_login.php");
    exit();
}

$seller_id = $_SESSION['user_id'];
$message = '';

// Check if the seller is 'Active'
try {
    $stmt = $pdo->prepare("SELECT status, company_name FROM users WHERE user_id = ? AND user_type = 'Seller'");
    $stmt->execute([$seller_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || $user['status'] !== 'Active') {
        session_destroy();
        $msg = "Access denied. Your account is not active.";
        header("Location: seller_login.php?message=" . urlencode($msg));
        exit();
    }
    $company_name = htmlspecialchars($user['company_name']);

} catch (PDOException $e) {
    error_log("Product management access error: " . $e->getMessage());
    $message = "Database error. Please try again.";
}

// --- CRUD Operations ---

// 1. Handle Product Addition (C - Create)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_product') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $unit_price = filter_var($_POST['unit_price'] ?? 0.0, FILTER_VALIDATE_FLOAT);
    $min_order_quantity = filter_var($_POST['min_order_quantity'] ?? 1, FILTER_VALIDATE_INT);
    $stock_quantity = filter_var($_POST['stock_quantity'] ?? 0, FILTER_VALIDATE_INT);

    if (empty($name) || $unit_price === false || $unit_price <= 0 || $min_order_quantity === false || $min_order_quantity <= 0) {
        $message = "Error: Please fill in all required fields correctly (Name, Price, Minimum Quantity).";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO products (seller_id, name, description, unit_price, min_order_quantity, stock_quantity, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $seller_id,
                $name,
                $description,
                $unit_price,
                $min_order_quantity,
                $stock_quantity
            ]);
            $message = "✅ Product '{$name}' added successfully!";
        } catch (PDOException $e) {
            error_log("Product add error: " . $e->getMessage());
            $message = "Error adding product: Database failure.";
        }
    }
}

// 2. Handle Product Deletion (D - Delete)
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['product_id'])) {
    $product_id = filter_var($_GET['product_id'], FILTER_VALIDATE_INT);

    if ($product_id) {
        try {
            // Ensure the product belongs to the logged-in seller before deleting
            $stmt = $pdo->prepare("DELETE FROM products WHERE product_id = ? AND seller_id = ?");
            $stmt->execute([$product_id, $seller_id]);

            if ($stmt->rowCount() > 0) {
                $message = "🗑️ Product ID #{$product_id} deleted successfully.";
            } else {
                $message = "Error: Product not found or you do not have permission to delete it.";
            }
        } catch (PDOException $e) {
            error_log("Product delete error: " . $e->getMessage());
            $message = "Error deleting product: Database failure.";
        }
    }
}

// 3. Fetch Products (R - Read)
$products = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE seller_id = ? ORDER BY created_at DESC");
    $stmt->execute([$seller_id]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Product fetch error: " . $e->getMessage());
    $message .= " Could not load product list.";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - BulkBuy24</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .sidebar { min-width: 280px; }
        .table-scroll { overflow-x: auto; }
        @media (max-width: 768px) {
            .sidebar { width: 100%; min-width: unset; }
            .flex-col-md { flex-direction: column; }
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col md:flex-row">

    <!-- Sidebar (Same as Dashboard) -->
    <aside class="sidebar bg-indigo-800 text-white flex flex-col p-6 shadow-xl w-full md:w-auto">
        <div class="text-3xl font-extrabold mb-10 text-center text-indigo-200 hidden md:block">
            BB24 Seller
        </div>
        <div class="text-2xl font-extrabold mb-4 text-center text-indigo-200 block md:hidden">
            Menu
        </div>

        <div class="space-y-4 flex-grow md:space-y-2">
            <!-- Navigation Links -->
            <a href="seller_dashboard.php" class="flex items-center p-3 rounded-lg hover:bg-indigo-700 transition duration-150">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11v10a1 1 0 001 1h3m-6 4h-2m2 0h-2"></path></svg>
                Dashboard
            </a>
            <a href="seller_products.php" class="flex items-center p-3 rounded-lg bg-indigo-700 font-semibold transition duration-150">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0h2m4 0h2m-6 0h6"></path></svg>
                Manage Products
            </a>
            <a href="seller_orders.php" class="flex items-center p-3 rounded-lg hover:bg-indigo-700 transition duration-150">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                View Orders
            </a>
            <a href="seller_reports.php" class="flex items-center p-3 rounded-lg hover:bg-indigo-700 transition duration-150">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 4h4c0 1.657-1.343 3-3 3s-3-1.343-3-3z"></path></svg>
                Sales Reports
            </a>
        </div>
        
        <!-- Logout -->
        <a href="logout.php" class="mt-8 flex items-center p-3 rounded-lg text-red-300 hover:bg-indigo-900 transition duration-150 border border-red-300">
            <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            Logout
        </a>
    </aside>

    <!-- Main Content Area -->
    <main class="flex-1 p-4 md:p-8 overflow-y-auto">
        
        <!-- Header -->
        <header class="mb-6">
            <h1 class="text-3xl md:text-4xl font-extrabold text-gray-900">
                Product Management
            </h1>
            <p class="mt-1 text-lg text-indigo-600">
                Manage your inventory for **<?= $company_name ?>**.
            </p>
        </header>

        <?php if ($message): ?>
            <?php 
                $is_error = strpos($message, 'Error:') !== false || strpos($message, 'Database failure') !== false;
                $alert_class = $is_error ? 'bg-red-100 border-red-400 text-red-700' : 'bg-green-100 border-green-400 text-green-700';
            ?>
            <div class="<?= $alert_class ?> border px-4 py-3 rounded-lg mt-6 text-sm font-medium flex items-center shadow-md mb-6" role="alert">
                <p><?= htmlspecialchars($message) ?></p>
            </div>
        <?php endif; ?>

        <!-- Add New Product Section -->
        <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-200 mb-8">
            <h2 class="text-xl font-semibold text-gray-800 mb-4 border-b pb-2 flex justify-between items-center">
                Add New Product
                <button id="toggleForm" class="text-indigo-600 hover:text-indigo-800 text-sm font-medium">Show Form</button>
            </h2>
            
            <form id="addProductForm" method="POST" action="seller_products.php" class="hidden space-y-4 mt-4">
                <input type="hidden" name="action" value="add_product">

                <!-- Product Name -->
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700">Product Name <span class="text-red-500">*</span></label>
                    <input type="text" id="name" name="name" required 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <!-- Description -->
                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                    <textarea id="description" name="description" rows="3" 
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500"></textarea>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Unit Price -->
                    <div>
                        <label for="unit_price" class="block text-sm font-medium text-gray-700">Unit Price (₹) <span class="text-red-500">*</span></label>
                        <input type="number" id="unit_price" name="unit_price" step="0.01" min="0.01" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                    </div>

                    <!-- Min Order Quantity -->
                    <div>
                        <label for="min_order_quantity" class="block text-sm font-medium text-gray-700">Min Order Qty <span class="text-red-500">*</span></label>
                        <input type="number" id="min_order_quantity" name="min_order_quantity" min="1" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                    </div>

                    <!-- Stock Quantity -->
                    <div>
                        <label for="stock_quantity" class="block text-sm font-medium text-gray-700">Current Stock</label>
                        <input type="number" id="stock_quantity" name="stock_quantity" min="0" value="0"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" 
                        class="w-full py-2 px-4 border border-transparent rounded-lg shadow-md text-sm font-medium text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition duration-150">
                    Save Product
                </button>
            </form>
        </div>

        <!-- Product List Table -->
        <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-200">
            <h2 class="text-2xl font-semibold text-gray-800 mb-4 border-b pb-2">Your Product Listings (<?= count($products) ?>)</h2>
            
            <?php if (empty($products)): ?>
                <div class="text-center py-10 text-gray-500">
                    <svg class="w-12 h-12 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <p class="text-lg font-medium">No products listed yet.</p>
                    <p class="text-sm">Use the 'Add New Product' form above to begin selling.</p>
                </div>
            <?php else: ?>
                <div class="table-scroll">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price/Unit</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Min Qty</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($products as $product): ?>
                            <tr>
                                <td class="px-4 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    #<?= htmlspecialchars($product['product_id']) ?>
                                </td>
                                <td class="px-4 py-4 text-sm text-gray-700">
                                    <?= htmlspecialchars($product['name']) ?>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">
                                    ₹<?= number_format($product['unit_price'], 2) ?>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">
                                    <?= htmlspecialchars($product['min_order_quantity']) ?>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm <?= $product['stock_quantity'] < 10 ? 'text-red-500 font-semibold' : 'text-green-600' ?>">
                                    <?= htmlspecialchars($product['stock_quantity']) ?>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                    <!-- In a real app, 'edit' would lead to a new form/page -->
                                    <a href="#" class="text-indigo-600 hover:text-indigo-900 transition duration-150" onclick="alert('Editing functionality would be implemented on a dedicated page or modal.')">Edit</a>
                                    <a href="seller_products.php?action=delete&product_id=<?= $product['product_id'] ?>" 
                                       onclick="return confirm('Are you sure you want to delete product #<?= $product['product_id'] ?>? This action cannot be undone.');"
                                       class="text-red-600 hover:text-red-900 transition duration-150">Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        
    </main>

    <script>
        document.getElementById('toggleForm').addEventListener('click', function() {
            const form = document.getElementById('addProductForm');
            const button = this;
            if (form.classList.contains('hidden')) {
                form.classList.remove('hidden');
                button.textContent = 'Hide Form';
            } else {
                form.classList.add('hidden');
                button.textContent = 'Show Form';
            }
        });
    </script>
</body>
</html>