<?php
// Start session and include database config
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';

// Initialize the cart array if it doesn't exist yet
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// --- HANDLE POST ACTIONS (Add, Remove, Clear) ---

// 1. Add item to cart from cake-details.php
if (isset($_POST['add_to_cart'])) {
    $cake_id = intval($_POST['cake_id']);
    $tiers = intval($_POST['tiers']);
    $flavor = $_POST['flavor'];
    $notes = $_POST['notes'] ?? '';
    
    // Fetch base cake data from database
    $stmt = $pdo->prepare("SELECT title, base_price, img_url FROM cakes WHERE id = ?");
    $stmt->execute([$cake_id]);
    $cake = $stmt->fetch();
    
    if ($cake) {
        // Calculate additional cost based on tiers chosen
        $tier_surcharge = 0;
        if ($tiers == 2) $tier_surcharge = 50.00;
        if ($tiers == 3) $tier_surcharge = 120.00;
        
        $final_unit_price = $cake['base_price'] + $tier_surcharge;
        
        // Unique key for this specific configuration
        $cart_item_id = md5($cake_id . '_' . $tiers . '_' . $flavor . '_' . $notes);
        
        // If exact same design config exists, increase quantity, else add new
        if (isset($_SESSION['cart'][$cart_item_id])) {
            $_SESSION['cart'][$cart_item_id]['qty'] += 1;
        } else {
            $_SESSION['cart'][$cart_item_id] = [
                'cake_id' => $cake_id,
                'title' => $cake['title'],
                'img_url' => $cake['img_url'],
                'tiers' => $tiers,
                'flavor' => $flavor,
                'notes' => $notes,
                'price' => $final_unit_price,
                'qty' => 1
            ];
        }
    }
    // Redirect to prevent form re-submission on refresh
    header("Location: cart.php");
    exit;
}

// 2. Remove single item from cart
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id_to_remove = $_GET['id'];
    if (isset($_SESSION['cart'][$id_to_remove])) {
        unset($_SESSION['cart'][$id_to_remove]);
    }
    header("Location: cart.php");
    exit;
}

// 3. Clear entire cart
if (isset($_GET['action']) && $_GET['action'] === 'clear') {
    $_SESSION['cart'] = [];
    header("Location: cart.php");
    exit;
}

// Calculate Cart Grand Total
$grand_total = 0;
foreach ($_SESSION['cart'] as $item) {
    $grand_total += ($item['price'] * $item['qty']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Wedding Cart | Forever Sweet</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>

<?php include 'includes/header.php'; ?>

<main class="container cart-page">
    <h2 class="section-title">Your Wedding Consultation Basket</h2>

    <?php if (!empty($_SESSION['cart'])): ?>
        <div class="cart-table-wrapper">
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Design</th>
                        <th>Customizations</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($_SESSION['cart'] as $item_id => $item): ?>
                        <tr>
                            <td class="cart-product">
                                <img src="assets/images/<?php echo htmlspecialchars($item['img_url']); ?>" alt="Cake Thumbnail">
                                <div>
                                    <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                                </div>
                            </td>
                            <td class="cart-customs">
                                <span><strong>Tiers:</strong> <?php echo $item['tiers']; ?> Tier(s)</span><br>
                                <span><strong>Flavor:</strong> <?php echo ucfirst(str_replace('_', ' ', $item['flavor'])); ?></span>
                                <?php if(!empty($item['notes'])): ?>
                                    <br><small class="notes-text"><strong>Note:</strong> "<?php echo htmlspecialchars($item['notes']); ?>"</small>
                                <?php endif; ?>
                            </td>
                            <td>$<?php echo number_format($item['price'], 2); ?></td>
                            <td><?php echo $item['qty']; ?></td>
                            <td class="subtotal-price">ksh<?php echo number_format($item['price'] * $item['qty'], 2); ?></td>
                            <td>
                                <a href="cart.php?action=delete&id=<?php echo $item_id; ?>" class="remove-btn" title="Remove Item">
                                    <i class="fa-solid fa-trash-can"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="cart-summary-box">
            <div class="summary-actions">
                <a href="cart.php?action=clear" class="btn-secondary">Clear Basket</a>
                <a href="index.php" class="btn-secondary">Keep Customizing</a>
            </div>
            <div class="summary-total">
                <h3>Estimated Total: <span class="total-amount">ksh<?php echo number_format($grand_total, 2); ?></span></h3>
                <p>Prices include bespoke tiered styling options.</p>
                <a href="checkout.php" class="btn-checkout">Proceed to Checkout <i class="fa-solid fa-arrow-right"></i></a>
            </div>
        </div>

    <?php else: ?>
        <div class="empty-cart-message">
            <i class="fa-solid fa-basket-shopping empty-icon"></i>
            <h3>Your custom design basket is empty!</h3>
            <p>Head back to our catalog to select and build your dream cake layout.</p>
            <a href="index.php" class="btn-view" style="display:inline-block; margin-top:15px;">Browse Designs</a>
        </div>
    <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>