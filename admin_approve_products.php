<?php
// admin_approve_products.php
// This file is used by the Admin to review and manage products uploaded by Sellers.
session_start();
require_once 'db_connect.php';

// --- SECURITY CHECK ---
// Ensure the user is logged in AND is an Admin (uses the session variable set during admin_login.php)
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Admin') {
    header("Location: admin_login.php");
    exit();
}

$message = '';

// --- Handle Approval/Rejection Actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'], $_POST['action_type'])) {
    $product_id = $_POST['product_id'];
    $action_type = $_POST['action_type']; // 'Approve' or 'Reject'

    // Determine the status to set in the products.approval_status column
    $new_status = ($action_type === 'Approve') ? 'Approved' : 'Rejected';

    try {
        // Prepare and execute the update statement to change the status
        $stmt = $pdo->prepare("UPDATE products SET approval_status = ? WHERE product_id = ?");
        $stmt->execute([$new_status, $product_id]);
        $message = "Product ID $product_id has been successfully **$new_status**!";
    } catch (PDOException $e) {
        $message = "Error updating database: " . $e->getMessage();
    }
}

// --- Fetch Products Pending Approval ---
$pending_products = [];
try {
    // Select products where the status is 'Pending'
    // Join with users table to display the seller's name and email
    $stmt = $pdo->query("
        SELECT 
            p.product_id, 
            p.name, 
            p.description, 
            p.created_at,
            u.first_name, 
            u.last_name, 
            u.email
        FROM products p
        JOIN users u ON p.seller_id = u.user_id
        WHERE p.approval_status = 'Pending'
        ORDER BY p.created_at DESC
    ");
    $pending_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Product fetch error: " . $e->getMessage());
    $message = "Could not fetch pending products.";
}

// Helper function to shorten long descriptions for the table view
function shortenText($text, $maxLength = 100) {
    if (strlen($text) > $maxLength) {
        return substr($text, 0, $maxLength) . '...';
    }
    return $text;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Approval - Admin BulkBuy24</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-100">

    <header class="bg-indigo-800 shadow-lg">
        <div class="max-w-7xl mx-auto py-4 px-4 sm:px-6 lg:px-8 flex justify-between items-center">
            <h1 class="text-3xl font-bold text-white">Product Approval</h1>
            <nav class="space-x-4">
                <a href="admin_dashboard.php" class="px-4 py-2 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition duration-150">Dashboard</a>
                <!-- Link to admin_logout.php to end the session -->
                <a href="admin_logout.php" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg shadow-md transition duration-150">Logout</a>
            </nav>
        </div>
    </header>

    <main class="max-w-7xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
        <h2 class="text-4xl font-extrabold text-gray-900 mb-8">Pending Product Review</h2>

        <?php if ($message): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6 text-sm font-medium" role="alert">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($pending_products)): ?>
            <div class="bg-white rounded-xl shadow-lg p-12 text-center border-4 border-dashed border-gray-300">
                <p class="text-2xl font-semibold text-gray-600">🎉 All clear!</p>
                <p class="mt-2 text-gray-500">There are no products currently pending approval.</p>
                <a href="admin_dashboard.php" class="mt-4 inline-flex items-center text-indigo-600 hover:text-indigo-800 font-medium">
                    Go to Dashboard &rarr;
                </a>
            </div>
        <?php else: ?>
            <div class="space-y-6">
                <?php foreach ($pending_products as $product): ?>
                    <div class="bg-white rounded-xl shadow-lg p-6 flex justify-between items-start border-l-4 border-yellow-500">
                        <div class="flex-grow">
                            <h3 class="text-xl font-bold text-gray-900"><?= htmlspecialchars($product['name']) ?> 
                                <span class="text-sm font-normal text-gray-400">(ID: <?= $product['product_id'] ?>)</span>
                            </h3>
                            <p class="text-gray-600 mt-1 mb-3 text-sm italic">
                                Listed by: <?= htmlspecialchars($product['first_name'] . ' ' . $product['last_name']) ?> (<?= htmlspecialchars($product['email']) ?>)
                            </p>
                            <p class="text-gray-700 text-sm"><?= htmlspecialchars(shortenText($product['description'])) ?></p>
                            <p class="text-xs text-gray-400 mt-2">Submitted on: <?= date('M d, Y H:i', strtotime($product['created_at'])) ?></p>
                        </div>
                        
                        <div class="flex space-x-3 ml-6 flex-shrink-0">
                            <!-- Approve Form -->
                            <form action="admin_approve_products.php" method="POST" onsubmit="return confirm('Are you sure you want to approve this product?');">
                                <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                                <input type="hidden" name="action_type" value="Approve">
                                <button type="submit" 
                                        class="px-5 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-lg shadow-md transition duration-150">
                                    Approve
                                </button>
                            </form>

                            <!-- Reject Form -->
                            <form action="admin_approve_products.php" method="POST" onsubmit="return confirm('Are you sure you want to reject this product?');">
                                <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                                <input type="hidden" name="action_type" value="Reject">
                                <button type="submit" 
                                        class="px-5 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg shadow-md transition duration-150">
                                    Reject
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>