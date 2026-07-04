<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';

// Guard Gate: Only allow logged-in Admins
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    die("<h2 style='color:red; text-align:center; margin-top:50px;'>Access Denied. Admins Only.</h2>");
}

// --- HANDLE STATUS UPDATE POST REQUEST ---
$update_success = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $new_status = $_POST['status_value'];
    
    // Allowed statuses to prevent tampering
    $allowed_statuses = ['pending', 'confirmed', 'completed', 'cancelled'];
    
    if (in_array($new_status, $allowed_statuses)) {
        try {
            $update_stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $update_stmt->execute([$new_status, $order_id]);
            $update_success = "Order #Ord-$order_id successfully updated to " . ucfirst($new_status) . "!";
        } catch (\PDOException $e) {
            die("Error updating status: " . $e->getMessage());
        }
    }
}

// --- FETCH ORDERS FROM DATABASE ---
try {
    $query = "SELECT o.id AS order_id, o.event_date, o.total_price, o.status, o.order_date,
                     u.name AS customer_name, u.email AS customer_email,
                     oi.tier_count, oi.flavor, oi.special_instructions,
                     c.title AS cake_title
              FROM orders o
              JOIN users u ON o.user_id = u.id
              JOIN order_items oi ON o.id = oi.order_id
              LEFT JOIN cakes c ON oi.cake_id = c.id
              ORDER BY o.event_date ASC"; 
              
    $stmt = $pdo->query($query);
    $orders = $stmt->fetchAll();
} catch (\PDOException $e) {
    die("Database error loading dashboard: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Forever Sweet</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>

<header class="navbar">
    <div class="logo">💍 Forever Sweet [Admin Panel]</div>
    <nav class="nav-links">
        <a href="index.php" class="nav-item">View Website</a>
        <a href="dashboard.php" class="nav-item">Manage Orders</a>
        <a href="add_cake.php" class="nav-item"><i class="fa-solid fa-plus"></i> Add New Cake</a>
        <a href="logout.php" class="btn-auth logout">Logout</a>
    </nav>
    <style>
        /* Admin Status Badges UI styling */
.status-badge {
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: bold;
    display: inline-block;
}
.status-badge.pending {
    background-color: #fef3c7;
    color: #d97706;
}
.status-badge.confirmed {
    background-color: #d1fae5;
    color: #059669;
}
.admin-table-wrapper {
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.04);
    border: 1px solid #efeae8;
    overflow: hidden;
    margin-top: 25px;
}
.admin-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
}
.admin-table th {
    background-color: #6d6875;
    color: #ffffff;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.8rem;
    letter-spacing: 0.8px;
    padding: 18px 20px;
}
.admin-table td {
    padding: 18px 20px;
    border-bottom: 1px solid #f5f0ee;
    color: #4a4a4a;
    font-size: 0.95rem;
    vertical-align: middle;
}
.admin-table tbody tr:nth-child(even) {
     background-color: #fdfdfd;
}
.admin-table tbody tr:hover {
    background-color: #fff8f7;
    transition: background-color 0.2s ease;
}
.order-id-tag {
    font-family: monospace;
    background-color: #f4f1de;
    color: #6d6875;
    padding: 4px 8px;
    border-radius: 5px;
    font-weight: 700;
    border: 1px solid #e3dec7;
}
.admin-customer-info h4 {
    color: #333;
    margin: 0 0 3px 0;
    font-size: 1rem;
}
.admin-customer-info small {
    color: #8a8194;
    font-size: 0.85rem;
}
.date-highlight {
    color: #6d6875;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background-color: #faf6f6;
    padding: 5px 12px;
    border-radius: 6px;
    border: 1px solid #ebdcdc;
}
.date-highlight i {
    color: #b5838d;
}
.admin-price {
    font-size: 1.05rem;
    font-weight: 700;
    color: #b5838d;
}
.status-select {
    display: inline-block;
    padding: 5px 12px;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-radius: 20px;
}
.status-select.pending { background-color: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
.status-select.confirmed { background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
.status-select.completed { background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
.status-select.cancelled { background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        
.navbar [href="add_cake.php"] {
    background-color: #ffb5a7;
    color: #6d6875 !important;
    padding: 6px 14px;
    border-radius: 20px;
    font-weight: 700 !important;
}
    </style>
</header>

<main class="container" style="margin-top: 40px; margin-bottom:60px;">
    <h2 class="section-title">Wedding Order Management Dashboard</h2>
    
    <div class="admin-table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order Info</th>
                    <th>Bride/Groom Contact</th>
                    <th>Cake Details</th>
                    <th>Wedding Date</th>
                    <th>Quote Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>
                                <span class="order-id-tag">#Ord-<?php echo $order['order_id']; ?></span><br>
                                <small style="color:#888; display:block; margin-top:5px;">Placed: <?php echo date('M d, Y', strtotime($order['order_date'])); ?></small>
                            </td>
                            <td class="admin-customer-info">
                                <h4><?php echo htmlspecialchars($order['customer_name']); ?></h4>
                                <small><i class="fa-regular fa-envelope"></i> <?php echo htmlspecialchars($order['customer_email']); ?></small>
                            </td>
                            <td>
                                <strong>Design:</strong> <?php echo htmlspecialchars($order['cake_title'] ?? 'Custom Build'); ?><br>
                                <span style="font-size:0.85rem; color:#555;">
                                    <strong>Layout:</strong> <?php echo $order['tier_count']; ?> Tier(s) | 
                                    <strong>Flavor:</strong> <?php echo ucfirst($order['flavor']); ?>
                                </span>
                                <?php if(!empty($order['special_instructions'])): ?>
                                    <br><small style="color:#888; font-style:italic;">"<?php echo htmlspecialchars($order['special_instructions']); ?>"</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="date-highlight">
                                    <i class="fa-regular fa-calendar-days"></i> <?php echo date('M d, Y', strtotime($order['event_date'])); ?>
                                </span>
                            </td>
                            <td class="admin-price">ksh<?php echo number_format($order['total_price'], 2); ?></td>
                            
                            <td>
                                <form action="dashboard.php" method="POST" class="status-form">
                                    <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                    
                                    <select name="status_value" class="status-select <?php echo $order['status']; ?>" onchange="this.className='status-select ' + this.value">
                                        <option value="pending" <?php echo ($order['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                        <option value="confirmed" <?php echo ($order['status'] == 'confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                                        <option value="completed" <?php echo ($order['status'] == 'completed') ? 'selected' : ''; ?>>Completed</option>
                                        <option value="cancelled" <?php echo ($order['status'] == 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                    
                                    <button type="submit" name="update_status" class="status-btn">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 40px; color:#888;">No wedding reservations filed yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

</body>
</html>