<?php
// 1. ALWAYS start the session first at the absolute top
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Import your database connector configuration securely
require_once 'config/db.php';

// 3. SECURE GUARD GATE: If not logged in, take them to login.php (prevents index.php loop)
if (!isset($_SESSION['user_id'])) {
    $_SESSION['login_error'] = "Please log in to view your wedding cake reservations.";
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// 4. FETCH DATA: Retrieve all custom orders filed under this exact customer account
try {
    $query = "SELECT o.id AS order_id, o.event_date, o.total_price, o.status, o.order_date,
                     oi.tier_count, oi.flavor, oi.special_instructions,
                     c.title AS cake_title
              FROM orders o
              JOIN order_items oi ON o.id = oi.order_id
              LEFT JOIN cakes c ON oi.cake_id = c.id
              WHERE o.user_id = ?
              ORDER BY o.order_date DESC";
              
    $stmt = $pdo->prepare($query);
    $stmt->execute([$user_id]);
    $my_orders = $stmt->fetchAll();
} catch (\PDOException $e) {
    die("Database error loading your account profile: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders | Forever Sweet</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <style>
        body {
            background-color: #fbf9f9;
        }
        .account-container { 
            margin-top: 40px; 
            margin-bottom: 60px; 
        }
        .order-card {
            background: #ffffff; 
            border: 1px solid #efeae8; 
            border-radius: 10px;
            padding: 25px; 
            margin-bottom: 20px; 
            box-shadow: 0 4px 12px rgba(0,0,0,0.02);
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            flex-wrap: wrap; 
            gap: 20px;
        }
        .order-meta h3 { 
            color: #6d6875; 
            margin: 0 0 5px 0; 
        }
        .order-meta p { 
            color: #888; 
            font-size: 0.9rem; 
            margin: 4px 0; 
        }
        .order-details-block { 
            background: #faf8f8; 
            padding: 14px 18px; 
            border-radius: 8px; 
            min-width: 260px;
            border: 1px solid #f0e9e7;
        }
        .customer-status { 
            font-weight: 700; 
            font-size: 0.8rem; 
            text-transform: uppercase; 
            padding: 6px 14px; 
            border-radius: 20px; 
            display: inline-flex;
            align-items: center;
            gap: 6px;
            letter-spacing: 0.5px;
        }
        /* Color themes syncing seamlessly with admin views */
        .customer-status.pending { background-color: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
        .customer-status.confirmed { background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .customer-status.completed { background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .customer-status.cancelled { background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        
        .price-tag { 
            font-size: 1.25rem; 
            font-weight: 700; 
            color: #b5838d; 
            text-align: right; 
        }
    </style>
</head>
<body>

<?php include 'includes/header.php'; ?>

<main class="container account-container">
    <h2 class="section-title">Your Wedding Consultations</h2>
    <p style="text-align:center; color:#8a8194; margin-top:-15px; margin-bottom:40px;">Track the design approval status of your bespoke layout reservations in real time.</p>

    <?php if (!empty($my_orders)): ?>
        <?php foreach ($my_orders as $order): ?>
            <div class="order-card">
                <div class="order-meta">
                    <h3>Reservation #Ord-<?php echo $order['order_id']; ?></h3>
                    <p><i class="fa-regular fa-clock"></i> Filed on: <?php echo date('M d, Y', strtotime($order['order_date'])); ?></p>
                    <p style="font-weight:700; color:#6d6875;"><i class="fa-regular fa-calendar-days"></i> Wedding Date: <?php echo date('M d, Y', strtotime($order['event_date'])); ?></p>
                </div>

                <div class="order-details-block">
                    <strong style="color:#333;">Design:</strong> <?php echo htmlspecialchars($order['cake_title'] ?? 'Bespoke Custom Build'); ?><br>
                    <span style="font-size:0.9rem; color:#555;">
                        <strong>Layout:</strong> <?php echo $order['tier_count']; ?> Tier(s) | 
                        <strong>Flavor:</strong> <?php echo ucfirst($order['flavor']); ?>
                    </span>
                    <?php if(!empty($order['special_instructions'])): ?>
                        <br><small style="color:#888; font-style:italic; display:block; margin-top:5px;">"<?php echo htmlspecialchars($order['special_instructions']); ?>"</small>
                    <?php endif; ?>
                </div>

                <div style="text-align: right; min-width: 120px;">
                    <div class="price-tag" style="margin-bottom:8px;">ksh<?php echo number_format($order['total_price'], 2); ?></div>
                    <span class="customer-status <?php echo $order['status']; ?>">
                        <i class="fa-solid fa-circle-dot"></i> <?php echo ucfirst($order['status']); ?>
                    </span>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div style="text-align: center; padding: 60px 20px; background:#fff; border-radius:12px; border:1px solid #efeae8;">
            <i class="fa-solid fa-cake-candles" style="font-size:3.5rem; color:#ffb5a7; margin-bottom:15px;"></i>
            <h3 style="color:#6d6875; font-size:1.4rem;">No reservations discovered!</h3>
            <p style="color:#888; margin-bottom:25px; font-size:0.95rem;">You haven't structured or saved any wedding layout configuration sessions yet.</p>
            <a href="index.php" class="btn" style="background:#b5838d; color:white; padding:12px 24px; text-decoration:none; border-radius:25px; font-weight:bold; font-size:0.9rem;">Design Your Cake</a>
        </div>
    <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>