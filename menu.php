<?php
require_once 'includes/Database.php';
require_once 'includes/Product.php';

$productObj = new Product();
$products = $productObj->getAllProducts();
?>
<!Doctype HTML>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logan's Best Tapsilogan - Menu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="styles/styles.css">
</head>
<body>
    <div class="container">
        <div class="menu-section">
            <p class="section-title text-5xl tropikal bg-transparent">Logan's Best Tapsilogan</p>
            <p class="section-title text-2xl bg-transparent">Menu</p>
            <div class="menu-grid bg-transparent">
                <?php if (!empty($products)): ?>
                    <?php foreach ($products as $prod): ?>
                    <div class="menu-item">
                        <?php if ($prod['image_path'] && file_exists(__DIR__ . '/' . $prod['image_path'])): ?>
                            <img src="<?php echo htmlspecialchars($prod['image_path']); ?>" alt="<?php echo htmlspecialchars($prod['name']); ?>" class="item-image">
                        <?php else: ?>
                            <img src="img/placeholder.png" alt="no image" class="item-image">
                        <?php endif; ?>
                        <div class="item-details">
                            <h3 class="item-name bg-transparent"><?php echo htmlspecialchars($prod['name']); ?></h3>
                            <p class="item-price bg-transparent">₱<?php echo number_format($prod['price'], 2); ?></p>
                            <input type="number" class="quantity-input" value="" min="1" placeholder="">
                            <button class="add-btn" data-id="<?php echo $prod['product_id']; ?>" data-name="<?php echo htmlspecialchars($prod['name']); ?>" data-price="<?php echo $prod['price']; ?>">Add to order</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="menu-item col-12 text-center">
                        <p>No products available</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="order-section">
            <h2 class="section-title text-4xl tropikal bg-transparent">Ordered Items</h2>
            <div class="order-items bg-transparent" id="orderedItems">
                <div class="empty-cart-message bg-transparent">No items in your order yet.</div>
            </div>
            <div class="bg-transparent">
                <h2 class="total-text bg-transparent">Total: ₱<span id="totalAmount" class="bg-transparent">0</span></h2>
                <div class="mb-2" >
                    <input type="text" class="form-control guest-input" id="guestName" placeholder="Nickname">
                </div>
                <div class="mb-2">
                    <input type="text" class="form-control guest-input" id="guestContact" placeholder="*Contact number">
                </div>
                <div class="mb-2">
                    <input type="text" class="form-control guest-input" id="guestAddress" placeholder="*Address">
                </div>
                <input type="number" class="payment-input" id="paymentInput" placeholder="Enter amount">
                <button class="pay-btn" id="payButton">Pay</button>
                <p class="order-note bg-transparent">*For takeout/delivery</p>
            </div>
            
        </div>
    </div>

    <div class="modal" id="changeModal">
        <div class="modal-content">
            <p class="bg-transparent text-xl">Thanks for ordering! Here's your ₱<span id="changeAmount" class="bg-transparent">0</span> pesos change</p>
            <button class="ok-btn" id="okButton">OK</button>
        </div>
    </div>

    <div id="orderMessage" class="order-message" aria-live="polite" style="display:none"></div>
    <script src="order.js"></script>
</body>
</html>