<?php
// Start the session to track logged-in users and cart items
session_start();

// Include the database connection
include'config/db.php';

try {
    // Fetch all available cakes from the database
    $stmt = $pdo->query("SELECT * FROM cakes ORDER BY id DESC");
    $cakes = $stmt->fetchAll();
} catch (\PDOException $e) {
    die("Error fetching cakes: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="description" content="Order beautiful, custom-designed wedding cakes. Explore tiered layouts, premium flavors, and custom cake design options for your special day.">
    <meta name="keywords" content="wedding cake, custom cakes, birthday cake, tiered cake designs, local bakery">
    <title>Forever Sweet | Premium Wedding Cakes</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
   <header class="navbar">
        <div class="logo">💍 Forever Sweet Bakery</div>
        <nav>
            <a href="index.php">Home</a>
            <a href="cart.php">Cart (<?php echo isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0; ?>)</a>
            <?php if (isset($_SESSION['user_name'])): ?>
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                <a href="logout.php" class="btn-logout">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
            <?php endif; ?>
            
        </nav>
    </header>

    <section class="hero">
        <h1>Baked for Your Happily Ever After</h1>
        <p>Explore our bespoke luxury wedding cake designs. Fully customizable to match your perfect day.</p>
    </section>

    <main class="container">
        <h2 class="section-title">Our Signature Designs</h2>
        
        <div class="cake-grid">
            <?php if (!empty($cakes)): ?>
                <?php foreach ($cakes as $cake): ?>
                    <div class="cake-card">
                        <div class="cake-img-container">
                            <img src="assets/images/<?php echo htmlspecialchars($cake['img_url']); ?>" alt="cake">
                        </div>
                        <div class="cake-info">
                            <h3><?php echo htmlspecialchars($cake['title']); ?></h3>
                            <p class="description"><?php echo htmlspecialchars(substr($cake['description'], 0, 90)) . '...'; ?></p>
                            <div class="card-footer">
                                <span class="price">From ksh<?php echo number_format($cake['base_price'], 2); ?></span>
                                <a href="cake_details.php?id=<?php echo $cake['id']; ?>" class="btn-view">Customize</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="no-cakes">No signature cakes available at the moment. Please check back later!</p>
            <?php endif; ?>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>


</body>
</html>