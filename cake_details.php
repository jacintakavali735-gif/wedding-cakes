<?php
session_start();
require 'config/db.php';

// Get cake ID from URL
$cake_id = $_GET['id'] ?? 1; 
$stmt = $pdo->prepare("SELECT * FROM cakes WHERE id = ?");
$stmt->execute([$cake_id]);
$cake = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="assets/css/style.css">
    <title><?php echo $cake['title']; ?> - Customize</title>
</head>
<body>

<main class="container">
  
        <?php include 'includes/header.php'; ?>

    <div class="cake-view">
      <img src="assets/images/<?php echo $cake['img_url']; ?>" alt="<?php echo $cake['title']; ?>">
        
        <form action="cart.php" method="POST" class="custom-form">
            <h2>Customize Your <?php echo $cake['title']; ?></h2>
            <p>Base Price: ksh<?php echo $cake['base_price']; ?></p>
            <input type="hidden" name="cake_id" value="<?php echo $cake['id']; ?>">

            <label for="tiers">Number of Tiers:</label>
            <select name="tiers" id="tiers">
                <option value="1">1 Tier</option>
                <option value="2">2 Tiers (ksh50)</option>
                <option value="3">3 Tiers (ksh120)</option>
            </select>

            <label for="flavor">Cake Flavor:</label>
            <select name="flavor" id="flavor">
                <option value="vanilla">Classic Vanilla Bean</option>
                <option value="chocolate">Decadent Chocolate Fudge</option>
                <option value="red_velvet">Red Velvet</option>
                <option value="lemon">Lemon Elderflower</option>
                <option value="orange">Orange White Vanilla</option>
                

            </select>

            <label for="notes">Dietary/Design Instructions:</label>
            <textarea name="notes" id="notes" placeholder="e.g., Eggless, Gluten-free, specific ribbon color..."></textarea>

            <button type="submit" name="add_to_cart" class="btn">Add to Wedding Cart</button>
        </form>
    </div>
</main>

</body>
</html>