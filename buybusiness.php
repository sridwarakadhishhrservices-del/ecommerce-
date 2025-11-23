<?php 
    // START OF SECURITY & ROUTING LOGIC
    session_start();

    // Check 1: Is the user logged in at all? If not, send them to login.
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== TRUE) {
        header("Location: login.php");
        exit();
    }

    // Check 2: Is the user a Business type? If not, send them to the individual page.
    if ($_SESSION['user_type'] !== 'Business') {
        header("Location: buyindividual.php");
        exit();
    }
    // END OF SECURITY & ROUTING LOGIC

    // STEP 1: Include the database connection file
    include 'db_connect.php'; 

    // --- FUNCTION TO GET CART COUNT (NOW USES WHOLESALE_CART) ---
    function get_cart_total_quantity() {
        // *** CRITICAL CHANGE: USE WHOLESALE_CART ***
        $cart = $_SESSION['wholesale_cart'] ?? []; 
        $total_qty = 0;
        foreach ($cart as $item) {
            // Note: In a wholesale cart, we usually only care about the count of items (not units)
            // But since the structure is item['quantity'], we stick to summing quantities.
            $total_qty += $item['quantity'] ?? 0;
        }
        return $total_qty;
    }
    
    // Calculate the cart count for display
    $cart_count = get_cart_total_quantity();

    // Placeholder image function
    function get_placeholder_url($text) {
        $text = urlencode($text);
        return "https://placehold.co/400x300/e0e0e0/5c5c5c?text={$text}";
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wholesale Business Catalog - BulkBuy24</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        /* Define a custom font and brand variables */
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        :root {
            --primary-brand-color: #4f46e5; /* Tailwind Indigo-600 */
            --light-bg: #eef2ff; /* Indigo-50 for background emphasis */
        }
        body {
            font-family: 'Inter', sans-serif;
            background-color: white; 
            color: #1f2937;
        }
        
        .text-gradient-retail {
            background-image: linear-gradient(to right, var(--primary-brand-color), #1d4ed8); 
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .primary-btn {
            background-color: var(--primary-brand-color);
            color: white;
            box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.3), 0 4px 6px -2px rgba(79, 70, 229, 0.05);
            transition: all 0.2s ease-in-out;
        }
        .primary-btn:hover {
            background-color: #4338ca; /* Indigo-700 */
            transform: translateY(-2px);
            box-shadow: 0 15px 25px -5px rgba(79, 70, 229, 0.4);
        }

        /* Card Hover Effect */
        .card {
            transition: transform 0.2s, box-shadow 0.2s;
            border: 1px solid #e5e7eb; 
            cursor: pointer; /* Indicate it's clickable */
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 25px -5px rgba(79, 70, 229, 0.15); 
        }

        /* Modal specific styles */
        .modal-carousel-thumb {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border: 2px solid transparent;
            cursor: pointer;
            transition: border-color 0.2s;
        }
        .modal-carousel-thumb.active {
            border-color: var(--primary-brand-color);
        }
        .carousel-container {
            position: relative;
            overflow: hidden;
        }
        .carousel-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            display: none;
            transition: opacity 0.3s;
        }
        .carousel-image.active {
            display: block;
            opacity: 1;
        }
    </style>
</head>
<body class="antialiased">

    <nav class="bg-white sticky top-0 z-10 border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <a href="index.php" class="flex-shrink-0 flex items-center">
                    <span class="text-3xl font-extrabold text-gray-800">BulkBuy<span class="text-indigo-600">24</span></span>
                </a>
                
                <div class="flex space-x-6 items-center text-lg font-medium">
                    
                    <span class="text-2xl font-bold text-gray-700 hidden sm:block text-gradient-retail">Wholesale Catalog</span>

                    <a href="cart.php" class="text-gray-600 hover:text-indigo-600 transition duration-300 relative">
                        <i data-lucide="shopping-cart" class="w-7 h-7"></i>
                        <?php if ($cart_count > 0): ?>
                            <span class="absolute -top-2 -right-2 bg-red-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center">
                                <?php echo $cart_count; ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <a href="profile.php" class="text-gray-600 hover:text-indigo-600 transition duration-300">
                        <i data-lucide="user-circle" class="w-7 h-7"></i>
                    </a>
                    
                    <a href="logout.php" class="bg-indigo-600 text-white font-semibold py-2.5 px-6 rounded-lg text-base shadow-md hover:bg-indigo-700 transition duration-300">
                        Log Out
                    </a>
                </div>
                </div>
        </div>
    </nav>

    <main class="py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h1 class="text-4xl sm:text-5xl font-extrabold text-gray-800 mb-4">
                <span class="text-gradient-retail">Wholesale Catalog</span> & Price Sheet
            </h1>
            <p class="text-xl text-gray-600 mb-8">
                Your direct access to bulk pricing and commercial stock.
            </p>

            <div class="bg-indigo-50 p-6 sm:p-8 rounded-xl flex flex-col sm:flex-row justify-between items-center mb-12 border-l-4 border-indigo-600 shadow-md">
                <div>
                    <p class="text-lg font-semibold text-indigo-800">Need help with customization or large volumes?</p>
                    <p class="text-indigo-600 mt-1">Contact your dedicated account manager now.</p>
                </div>
                <button class="mt-4 sm:mt-0 primary-btn font-semibold py-2.5 px-6 rounded-lg text-base shadow-md transition duration-300">
                    Get Personal Quote
                </button>
            </div>
            
            <p class="text-lg text-gray-700 mb-10">
                <i data-lucide="alert-triangle" class="w-5 h-5 text-red-500 inline-block mr-2"></i> 
                All listed prices require a **Minimum Order Quantity (MOQ)** as noted below. Prices are exclusive of GST.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
                
                <?php
                    // STEP 2: Fetch the Wholesale Products and their Main Image
                    // Use LEFT JOIN to ensure products with no images are still listed
                    $sql = "SELECT
                                p.product_id, p.name, p.description, p.wholesale_price, p.minimum_order_qty, p.stock_qty,
                                pi.image_path AS main_image_path
                            FROM
                                products p
                            LEFT JOIN
                                product_images pi ON p.product_id = pi.product_id AND pi.is_main = 1
                            WHERE
                                p.is_active = TRUE AND p.minimum_order_qty > 0
                            ORDER BY
                                p.name";
                             
                    $result = $conn->query($sql);

                    // STEP 3: Check if products were found and loop through results
                    if ($result->num_rows > 0) :
                        while($row = $result->fetch_assoc()) :
                            // Prepare data attributes for the modal launch
                            $product_data_json = htmlspecialchars(json_encode([
                                'id' => $row['product_id'],
                                'name' => $row['name'],
                                'desc' => $row['description'],
                                'price' => $row['wholesale_price'],
                                'moq' => $row['minimum_order_qty'],
                                'stock' => $row['stock_qty'],
                                'image' => $row['main_image_path'] ?? get_placeholder_url('No Image'),
                                'is_wholesale' => true // Flag for JS logic
                            ]), ENT_QUOTES, 'UTF-8');
                            
                            $image_src = $row['main_image_path'] ?? get_placeholder_url('Bulk Product');
                ?>
                            <!-- PRODUCT CARD -->
                            <div class="card bg-white rounded-xl shadow-lg overflow-hidden border border-gray-100" 
                                onclick='showProductModal(<?php echo $product_data_json; ?>)'>
                                
                                <!-- Product Image -->
                                <div class="h-48 overflow-hidden">
                                    <img src="<?php echo $image_src; ?>" 
                                         alt="<?php echo htmlspecialchars($row['name']); ?> bulk supply" 
                                         onerror="this.onerror=null; this.src='<?php echo get_placeholder_url('Product Image Failed'); ?>'"
                                         class="w-full h-full object-cover transition duration-300 ease-in-out hover:scale-105" />
                                </div>
                                
                                <div class="p-5">
                                    <h2 class="text-xl font-bold text-gray-800 truncate"><?php echo htmlspecialchars($row['name']); ?></h2>
                                    <p class="text-gray-500 text-sm mt-1 h-10 overflow-hidden line-clamp-2"><?php echo htmlspecialchars($row['description']); ?></p>
                                    
                                    <div class="flex items-center justify-between mt-4">
                                        <span class="text-2xl font-extrabold text-indigo-600">
                                            ₹<?php echo number_format($row['wholesale_price'], 2); ?>
                                        </span>
                                        <span class="text-sm text-gray-400">
                                            / unit
                                        </span>
                                    </div>
                                    <div class="text-sm font-semibold text-red-500 mt-1">
                                        MOQ: <?php echo number_format($row['minimum_order_qty']); ?> units
                                    </div>
                                    
                                    <button type="button" class="w-full mt-4 primary-btn font-semibold py-2 rounded-lg transition duration-150">
                                        View Details & Order
                                    </button>
                                </div>
                            </div>
                <?php
                        endwhile; 
                    else : 
                ?>
                        <p class="text-lg text-gray-500 sm:col-span-2 lg:col-span-3 xl:col-span-4 text-center py-10">
                            No wholesale products are currently listed in the catalog.
                        </p>
                <?php
                    endif; 
                ?>

            </div>
        </div>
    </main>
    
    <!-- PRODUCT DETAIL MODAL -->
    <div id="product-modal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-75 flex items-center justify-center z-50 p-4" onclick="if(event.target.id === 'product-modal') closeProductModal()">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-5xl max-h-[90vh] overflow-y-auto transform transition-all duration-300">
            <div class="flex justify-between items-start p-6 border-b border-gray-100 sticky top-0 bg-white z-10">
                <h3 id="modal-product-name" class="text-3xl font-extrabold text-gradient-retail"></h3>
                <button onclick="closeProductModal()" class="text-gray-400 hover:text-gray-600 transition">
                    <i data-lucide="x" class="w-8 h-8"></i>
                </button>
            </div>

            <div class="p-6 grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Image Gallery Column -->
                <div class="space-y-4">
                    <!-- Main Carousel Image -->
                    <div id="carousel-container" class="carousel-container rounded-lg bg-gray-100 overflow-hidden shadow-inner">
                        <img id="main-product-image" class="carousel-image active w-full" style="height: 400px; object-fit: cover;" alt="Main product image" 
                             onerror="this.onerror=null; this.src='<?php echo get_placeholder_url('Product Image Failed'); ?>'">
                    </div>
                    
                    <!-- Thumbnail Selector -->
                    <div id="thumbnail-gallery" class="flex flex-wrap gap-2 justify-center">
                        <!-- Thumbnails will be injected here by JS -->
                    </div>
                </div>

                <!-- Details and Order Column -->
                <div class="space-y-6">
                    <div class="border-b pb-4">
                        <p class="text-4xl font-extrabold text-indigo-700">
                            ₹<span id="modal-wholesale-price"></span>
                        </p>
                        <p class="text-xl font-semibold text-gray-600 mt-1">
                            Wholesale Price / unit
                        </p>
                    </div>

                    <div>
                        <h4 class="text-lg font-semibold text-gray-800 mb-2">Product Description</h4>
                        <p id="modal-product-description" class="text-gray-600 max-h-40 overflow-y-auto"></p>
                    </div>

                    <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                        <p class="text-sm font-semibold text-yellow-800">
                            <i data-lucide="info" class="w-4 h-4 inline-block mr-1 align-text-top"></i>
                            Minimum Order Quantity (MOQ): <span id="modal-moq" class="font-bold"></span> units
                        </p>
                    </div>
                    
                    <form id="add-to-cart-form" method="POST" action="add_to_cart_handler.php">
                        <input type="hidden" name="product_id" id="modal-product-id">
                        
                        <div class="flex items-center space-x-4 mb-6">
                            <label for="modal-quantity" class="text-lg font-semibold text-gray-700">Order Quantity:</label>
                            <input type="number" 
                                name="quantity" 
                                id="modal-quantity" 
                                value=""
                                min="1" 
                                required 
                                class="w-32 p-3 text-lg border-2 border-indigo-300 rounded-lg text-center focus:ring-indigo-500 focus:border-indigo-500"
                                oninput="validateQuantity()"
                            >
                        </div>
                        
                        <div class="text-red-500 text-sm mb-4" id="quantity-error-message"></div>
                        
                        <div class="text-gray-500 text-sm mb-6">
                            Available Stock: <span id="modal-stock-qty" class="font-bold"></span> units
                        </div>

                        <button type="submit" id="modal-add-btn" class="w-full primary-btn font-extrabold py-4 rounded-lg text-xl uppercase tracking-wider disabled:bg-gray-400 disabled:shadow-none transition duration-150">
                            Add to Bulk Order
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="p-6 border-t mt-4">
                <p class="text-sm text-gray-500">
                    Need a custom volume or price? Use the "Get Personal Quote" button on the catalog page.
                </p>
            </div>
        </div>
    </div>
    
    <footer class="bg-gray-800 text-white py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
                <div>
                    <h4 class="text-2xl font-bold mb-4 text-indigo-400">BulkBuy24</h4>
                    <p class="text-sm text-gray-400">The Hybrid Fashion Market.<br>A Tagnest Solution Project.</p>
                </div>
                <div>
                    <h5 class="text-lg font-semibold mb-4">Quick Links</h5>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="index.html" class="hover:text-indigo-400">Back to Homepage</a></li>
                        <li><a href="#" class="hover:text-indigo-400">My Orders</a></li>
                        <li><a href="#" class="hover:text-indigo-400">Support</a></li>
                    </ul>
                </div>
                <div>
                    <h5 class="text-lg font-semibold mb-4">Get in Touch</h5>
                    <p class="text-sm text-gray-400">info@bulkbuy24.com</p>
                    <p class="text-sm text-gray-400 mt-2">+91 98765 43210</p>
                </div>
                <div>
                    <h5 class="text-lg font-semibold mb-4">Legal</h5>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="#" class="hover:text-indigo-400">Terms of Service</a></li>
                        <li><a href="#" class="hover:text-indigo-400">Privacy Policy</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="mt-12 border-t border-gray-700 pt-8 text-center">
                <p class="text-sm text-gray-400">&copy; 2024 BulkBuy24. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Initialize Lucide Icons
        lucide.createIcons();

        // --- GLOBAL STATE FOR MODAL ---
        let currentProduct = {};
        const DYNAMIC_PLACEHOLDER_URL = "<?php echo get_placeholder_url('No Image'); ?>";

        // --- API CALL TO FETCH ALL IMAGES FOR A PRODUCT ---
        async function fetchProductImages(productId) {
            const url = `get_images.php?product_id=${productId}`;
            
            try {
                const response = await fetch(url);
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                const data = await response.json();

                if (data.success && data.images.length > 0) {
                    return data.images;
                }
                // Return a single placeholder image if no images are found
                return [{ image_path: DYNAMIC_PLACEHOLDER_URL, is_main: true }];
            } catch (error) {
                console.error("Error fetching product images:", error);
                return [{ image_path: DYNAMIC_PLACEHOLDER_URL, is_main: true }];
            }
        }
        
        // --- HANDLERS FOR IMAGE CAROUSEL ---
        function updateCarousel(images) {
            const mainImageEl = document.getElementById('main-product-image');
            const galleryEl = document.getElementById('thumbnail-gallery');
            galleryEl.innerHTML = ''; // Clear previous thumbnails

            if (images.length === 0) {
                images = [{ image_path: DYNAMIC_PLACEHOLDER_URL, is_main: true }];
            }

            // Set the main image based on the first image (usually the main one)
            mainImageEl.src = images[0].image_path;
            
            images.forEach((image, index) => {
                const thumb = document.createElement('img');
                thumb.src = image.image_path;
                thumb.className = 'modal-carousel-thumb rounded-lg shadow-md';
                thumb.alt = `Thumbnail ${index + 1}`;
                
                // Set the first thumbnail as active
                if (index === 0) {
                    thumb.classList.add('active');
                }

                thumb.onclick = () => {
                    mainImageEl.src = image.image_path;
                    // Remove active class from all, add to clicked one
                    galleryEl.querySelectorAll('.modal-carousel-thumb').forEach(t => t.classList.remove('active'));
                    thumb.classList.add('active');
                };
                
                galleryEl.appendChild(thumb);
            });
        }
        
        // --- QUANTITY VALIDATION ---
        function validateQuantity() {
            const qtyInput = document.getElementById('modal-quantity');
            const errorMsg = document.getElementById('quantity-error-message');
            const addBtn = document.getElementById('modal-add-btn');
            const quantity = parseInt(qtyInput.value);
            const moq = parseInt(currentProduct.moq);
            const stock = parseInt(currentProduct.stock);
            
            errorMsg.textContent = '';
            addBtn.disabled = false;
            
            if (isNaN(quantity) || quantity <= 0) {
                errorMsg.textContent = 'Quantity must be a positive number.';
                addBtn.disabled = true;
                return;
            }

            if (quantity < moq) {
                errorMsg.textContent = `Minimum Order Quantity (MOQ) is ${moq}.`;
                addBtn.disabled = true;
                return;
            }

            if (quantity > stock) {
                errorMsg.textContent = `You can only order a maximum of ${stock} units (current stock).`;
                addBtn.disabled = true;
                return;
            }

            // Ensure quantity is a multiple of MOQ (Common in wholesale, but optional check)
            /* if (quantity % moq !== 0) {
                errorMsg.textContent = `Quantity must be a multiple of the MOQ (${moq}).`;
                addBtn.disabled = true;
                return;
            }
            */

            qtyInput.max = stock; // Set max for browser UI
        }

        // --- SHOW MODAL ---
        async function showProductModal(productData) {
            currentProduct = productData; // Store product data globally
            
            const modal = document.getElementById('product-modal');
            
            // 1. Populate Text Data
            document.getElementById('modal-product-name').textContent = productData.name;
            document.getElementById('modal-wholesale-price').textContent = parseFloat(productData.price).toLocaleString('en-IN', { minimumFractionDigits: 2 });
            document.getElementById('modal-product-description').textContent = productData.desc;
            document.getElementById('modal-moq').textContent = productData.moq;
            document.getElementById('modal-stock-qty').textContent = productData.stock;

            // 2. Populate Form Data and Validate
            const qtyInput = document.getElementById('modal-quantity');
            document.getElementById('modal-product-id').value = productData.id;
            
            // Default quantity to MOQ
            qtyInput.value = productData.moq; 
            qtyInput.min = productData.moq; // Set min for browser UI

            validateQuantity(); // Run initial validation

            // 3. Fetch and Update Images
            const images = await fetchProductImages(productData.id);
            updateCarousel(images);
            
            // 4. Show Modal
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden'; // Prevent body scrolling
        }

        // --- CLOSE MODAL ---
        function closeProductModal() {
            document.getElementById('product-modal').classList.add('hidden');
            document.body.style.overflow = ''; // Restore body scrolling
            currentProduct = {};
        }

    </script>
    
    <?php 
        // STEP 4: Close the database connection at the end of the file
        if (isset($conn)) { $conn->close(); }
    ?>
</body>
</html>