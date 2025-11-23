<?php
// admin_approve_sellers.php
// This file allows the Admin to view, activate, or suspend registered Seller accounts.
session_start();
require_once 'db_connect.php';

// --- SECURITY CHECK ---
// Ensure the user is logged in AND is an Admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Admin') {
    header("Location: admin_login.php");
    exit();
}

$message = '';

// --- Handle Activation/Suspension Actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'], $_POST['action_type'])) {
    $user_id = $_POST['user_id'];
    $action_type = $_POST['action_type']; // 'Activate' or 'Suspend'

    // Determine the status to set in the users.status column
    $new_status = ($action_type === 'Activate') ? 'Active' : 'Suspended';

    try {
        // Update the status for the specific Seller. Explicitly check user_type = 'Seller' for safety.
        $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE user_id = ? AND user_type = 'Seller'");
        $stmt->execute([$new_status, $user_id]);
        $message = "Seller ID $user_id has been successfully **$new_status**!";
    } catch (PDOException $e) {
        $message = "Error updating database: " . $e->getMessage();
    }
}

// --- Fetch Sellers Pending Review ---
$seller_list = [];
try {
    // Select all user details for 'Seller' accounts to show for management
    $stmt = $pdo->query("
        SELECT 
            user_id, 
            first_name, 
            last_name, 
            email, 
            company_name, 
            gst_number, 
            status,
            created_at
        FROM users
        WHERE user_type = 'Seller'
        ORDER BY created_at DESC
    ");
    $seller_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Seller fetch error: " . $e->getMessage());
    $message = "Could not fetch seller list.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Approval - Admin BulkBuy24</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-100">

    <header class="bg-indigo-800 shadow-lg">
        <div class="max-w-7xl mx-auto py-4 px-4 sm:px-6 lg:px-8 flex justify-between items-center">
            <h1 class="text-3xl font-bold text-white">Seller Management</h1>
            <nav class="space-x-4">
                <a href="admin_dashboard.php" class="px-4 py-2 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition duration-150">Dashboard</a>
                <a href="admin_logout.php" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg shadow-md transition duration-150">Logout</a>
            </nav>
        </div>
    </header>

    <main class="max-w-7xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
        <h2 class="text-4xl font-extrabold text-gray-900 mb-8">Registered Sellers (Review & Status)</h2>

        <?php if ($message): ?>
            <!-- Check if the update was an activation (green) or suspension/error (red/yellow) -->
            <?php 
                $alert_class = strpos($message, 'successfully') !== false && strpos($message, 'Active') !== false ? 'bg-green-100 border-green-400 text-green-700' : 
                               (strpos($message, 'Error') !== false || strpos($message, 'Suspended') !== false ? 'bg-red-100 border-red-400 text-red-700' : 'bg-blue-100 border-blue-400 text-blue-700');
            ?>
            <div class="<?= $alert_class ?> border px-4 py-3 rounded-lg mb-6 text-sm font-medium" role="alert">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($seller_list)): ?>
            <div class="bg-white rounded-xl shadow-lg p-12 text-center border-4 border-dashed border-gray-300">
                <p class="text-2xl font-semibold text-gray-600">No Seller Accounts Found</p>
                <p class="mt-2 text-gray-500">Wait for new sellers to register through `seller_register.php`.</p>
                <a href="admin_dashboard.php" class="mt-4 inline-flex items-center text-indigo-600 hover:text-indigo-800 font-medium">
                    Go to Dashboard &rarr;
                </a>
            </div>
        <?php else: ?>
            <div class="bg-white shadow-xl rounded-xl overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID / Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Company / GST</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($seller_list as $seller): ?>
                        <tr class="<?= $seller['status'] === 'Suspended' ? 'bg-red-50' : ($seller['status'] === 'Pending' ? 'bg-yellow-50' : 'hover:bg-gray-50') ?>">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">#<?= $seller['user_id'] ?>: <?= htmlspecialchars($seller['first_name'] . ' ' . $seller['last_name']) ?></div>
                                <div class="text-xs text-gray-500">Joined: <?= date('Y-m-d', strtotime($seller['created_at'])) ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900"><?= htmlspecialchars($seller['company_name'] ?: 'N/A') ?></div>
                                <div class="text-xs text-gray-500"><?= htmlspecialchars($seller['gst_number'] ?: 'N/A') ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-indigo-600">
                                <?= htmlspecialchars($seller['email']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php 
                                    $color = match($seller['status']) {
                                        'Active' => 'bg-green-100 text-green-800',
                                        'Suspended' => 'bg-red-100 text-red-800',
                                        default => 'bg-yellow-100 text-yellow-800', // Default is 'Pending'
                                    };
                                ?>
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $color ?>">
                                    <?= htmlspecialchars($seller['status']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex justify-end space-x-2">
                                    <?php if ($seller['status'] !== 'Active'): ?>
                                    <!-- Activate Button -->
                                    <form action="admin_approve_sellers.php" method="POST" onsubmit="return confirm('Activate this seller? This will grant them full platform access.');">
                                        <input type="hidden" name="user_id" value="<?= $seller['user_id'] ?>">
                                        <input type="hidden" name="action_type" value="Activate">
                                        <button type="submit" class="text-indigo-600 hover:text-indigo-900 font-medium py-1 px-3 rounded-lg border border-indigo-200 hover:bg-indigo-50 transition duration-150">
                                            Activate
                                        </button>
                                    </form>
                                    <?php endif; ?>

                                    <?php if ($seller['status'] !== 'Suspended'): ?>
                                    <!-- Suspend Button -->
                                    <form action="admin_approve_sellers.php" method="POST" onsubmit="return confirm('Are you sure you want to SUSPEND this seller? They will lose access.');">
                                        <input type="hidden" name="user_id" value="<?= $seller['user_id'] ?>">
                                        <input type="hidden" name="action_type" value="Suspend">
                                        <button type="submit" class="text-red-600 hover:text-red-900 font-medium py-1 px-3 rounded-lg border border-red-200 hover:bg-red-50 transition duration-150">
                                            Suspend
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>