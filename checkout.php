<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';

// 1. Guard Gate: Force login before checking out
if (!isset($_SESSION['user_id'])) {
    // Save a message to show on the login page so they know why they were redirected
    $_SESSION['login_error'] = "Please log in or create an account to secure your wedding cake order.";
    header("Location: login.php");
    exit;
}

// 2. Guard Gate: Don't allow access if the cart is empty
if (empty($_SESSION['cart'])) {
    header("Location: index.php");
    exit;
}

// Calculate the grand total
$grand_total = 0;
foreach ($_SESSION['cart'] as $item) {
    $grand_total += ($item['price'] * $item['qty']);
}

$errors = [];
$success_message = "";

// 3. Handle Order Processing Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $user_id = $_SESSION['user_id'];
    $event_date = $_POST['event_date'];
    $delivery_address = trim($_POST['delivery_address']);
    
    // Simple Validation
    if (empty($event_date)) {
        $errors[] = "Please select your wedding date.";
    } elseif (strtotime($event_date) < strtotime(date('Y-m-d'))) {
        $errors[] = "Your wedding date cannot be in the past!";
    }
    
    if (empty($delivery_address)) {
        $errors[] = "Please provide a delivery venue address.";
    }

    // If no validation errors, proceed to Database transaction
    if (empty($errors)) {
        try {
            // Start transaction to make sure both tables insert successfully together
            $pdo->beginTransaction();

            // Insert into 'orders' table
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, event_date, total_price, status) VALUES (?, ?, ?, 'pending')");
            $stmt->execute([$user_id, $event_date, $grand_total]);
            $order_id = $pdo->lastInsertId();

            // Insert each cart item into 'order_items' table
            foreach ($_SESSION['cart'] as $item) {
                $stmt = $pdo->prepare("INSERT INTO order_items (order_id, cake_id, tier_count, flavor, special_instructions, price) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $order_id,
                    $item['cake_id'],
                    $item['tiers'],
                    $item['flavor'],
                    $item['notes'],
                    $item['price']
                ]);
            }

            // Everything worked! Commit changes to database
            $pdo->commit();

            // Wipe out the cart since it's now an official order
            unset($_SESSION['cart']);
            
            $success_message = "Your order has been placed successfully! We have locked in your date.";
            
        } catch (\Exception $e) {
            // Rollback database if anything crashes
            $pdo->rollBack();
            $errors[] = "Something went wrong saving your order: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Checkout | Forever Sweet</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>

<?php include 'includes/header.php'; ?>

<main class="container checkout-page">
    <h2 class="section-title">Complete Your Reservation</h2>

    <?php if (!empty($success_message)): ?>
        <div class="success-box">
            <i class="fa-solid fa-circle-check"></i>
            <h3>🎉 <?php echo $success_message; ?></h3>
            <p>Our lead designer will contact you shortly to confirm consultation details.</p>
            <a href="index.php" class="btn-view" style="display:inline-block; margin-top:15px;">Back to Home</a>
        </div>
    <?php else: ?>

        <div class="checkout-layout">
            <!-- Left Side: Order Details Form -->
            <div class="checkout-form-container">
                <h3>Event & Delivery Details</h3>
                
                <?php if (!empty($errors)): ?>
                    <div class="error-box">
                        <?php foreach($errors as $error) echo "<p><i class='fa-solid fa-triangle-exclamation'></i> $error</p>"; ?>
                    </div>
                <?php endif; ?>

                <form action="checkout.php" method="POST" class="custom-form checkout-form">
                    <label for="event_date">Wedding / Event Date</label>
                    <input type="date" id="event_date" name="event_date" min="<?php echo date('Y-m-d'); ?>" required>
                    <small style="color: #888;">Note: We recommend booking at least 2-4 weeks in advance.</small>

                    <label for="delivery_address">Venue / Delivery Address</label>
                    <textarea id="delivery_address" name="delivery_address" placeholder="e.g., Grand Ballroom, Sunset Hotels, 456 Avenue St." required></textarea>

                    <div class="payment-notice">
                        <h4><i class="fa-solid fa-credit-card"></i> Pay on Consultation Notice</h4>
                        <p>Because wedding cakes require design confirmation, no payment is required right now. Placing an order locks in your date reservation. Balance details will be finalized via invoice.</p>
                    </div>

                    <button type="submit" name="place_order" class="btn btn-checkout-submit">Confirm Reservation & Order</button>
                </form>
            </div>

            <!-- Right Side: Order Summary Sticky Box -->
            <div class="checkout-summary-sidebar">
                <h3>Order Summary</h3>
                <div class="summary-items">
                    <?php foreach ($_SESSION['cart'] as $item): ?>
                        <div class="summary-item-row">
                            <span>
                                <strong><?php echo htmlspecialchars($item['title']); ?></strong> (x<?php echo $item['qty']; ?>)<br>
                                <small><?php echo $item['tiers']; ?> Tier | <?php echo ucfirst($item['flavor']); ?></small>
                            </span>
                            <span class="row-price">ksh<?php echo number_format($item['price'] * $item['qty'], 2); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <hr class="summary-divider">
                <div class="summary-total-row">
                    <span>Grand Total:</span>
                    <span class="final-price">ksh<?php echo number_format($grand_total, 2); ?></span>
                </div>
            </div>
        </div>

    <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>