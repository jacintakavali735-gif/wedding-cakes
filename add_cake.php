<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'config/db.php';

// Guard Gate
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    die("<h2 style='color:red; text-align:center; margin-top:50px;'>Access Denied. Admins Only.</h2>");
}

$errors = [];
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_cake'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $base_price = floatval($_POST['base_price']);
    $tiers = intval($_POST['tiers']);
    
    // File upload management setup
    $image_file = $_FILES['cake_image'];
    $image_name = basename($image_file['name']);
    $target_dir = "assets/images/";
    
    // Validation
    if (empty($title) || empty($description) || $base_price <= 0) {
        $errors[] = "Please provide valid title, description, and pricing attributes.";
    }
    
    if (empty($image_name)) {
        $errors[] = "Please upload an example reference photo of the design layout.";
    } else {
        $image_ext = strtolower(pathinfo($image_name, PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png'];
        
        if (!in_array($image_ext, $allowed_extensions)) {
            $errors[] = "Invalid layout format. Only JPG, JPEG, and PNG images are allowed.";
        }
    }

    // Process if error-free
    if (empty($errors)) {
        // Sanitize the filename to prevent overwrites or path attacks
        $clean_image_name = time() . "_" . preg_replace("/[^A-Za-z0-9.\-_]/", "", $image_name);
        $target_file = $target_dir . $clean_image_name;

        if (move_uploaded_file($image_file['tmp_name'], $target_file)) {
            try {
                // Save clean parameters to the database table matching column headers precisely
                $stmt = $pdo->prepare("INSERT INTO cakes (title, description, base_price, img_url, tiers) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$title, $description, $base_price, $clean_image_name, $tiers]);
                
                $success = "New luxury cake portfolio entry loaded successfully!";
            } catch (\PDOException $e) {
                $errors[] = "Database failed saving portfolio entry: " . $e->getMessage();
            }
        } else {
            $errors[] = "Server failed parsing file allocation into images repository.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Portfolio Design | Forever Sweet</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>

<header class="navbar">
    <div class="logo">💍 Forever Sweet [Admin Panel]</div>
    <nav class="nav-links">
        <a href="index.php" class="nav-item">View Website</a>
        <a href="dashboard.php" class="nav-item">Manage Orders</a>
        <a href="add_cake.php" class="nav-item" style="color:#b5838d;">Add New Cake</a>
        <a href="logout.php" class="btn-auth logout">Logout</a>
    </nav>
</header>

<main class="container auth-page">
    <div class="auth-card" style="max-width: 600px;">
        <h2>Launch New Signature Layout</h2>
        <p class="auth-subtitle">Populate your display showcase with fresh bespoke concept configurations</p>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <?php foreach($errors as $error) echo "<p><i class='fa-solid fa-triangle-exclamation'></i> $error</p>"; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="success-box" style="padding:15px; font-size:0.9rem; margin-bottom:20px;">
                <p><i class="fa-solid fa-circle-check"></i> <?php echo $success; ?></p>
            </div>
        <?php endif; ?>

        <!-- Note the enctype attribute: absolutely critical for processing image uploads via PHP forms! -->
        <form action="add_cake.php" method="POST" enctype="multipart/form-data" class="custom-form auth-form">
            <label for="title">Design Concept Name</label>
            <input type="text" id="title" name="title" placeholder="e.g., Victorian Pearl Cascade" required>

            <label for="base_price">Starting Catalog Price (ksh)</label>
            <input type="number" step="0.01" id="base_price" name="base_price" placeholder="250.00" required>

            <label for="tiers">Default Base Tier Profile Setup</label>
            <select id="tiers" name="tiers">
                <option value="1">Single Stack (1 Tier)</option>
                <option value="2">Duet Tier Setup (2 Tiers)</option>
                <option value="3" selected>Grand Classic Setting (3 Tiers)</option>
                <option value="4">Palatial Tier Tower (4+ Tiers)</option>
            </select>

            <label for="cake_image">Upload Design Master Photograph</label>
            <input type="file" id="cake_image" name="cake_image" accept="image/*" required style="border:none; padding-left:0; background:none;">

            <label for="description">Styling Summary Description</label>
            <textarea id="description" name="description" placeholder="Describe layout embellishments, fondant textures, and inclusion defaults..." style="width:100%; height:120px; border:1px solid #ddd; padding:10px; border-radius:5px;" required></textarea>

            <button type="submit" name="submit_cake" class="btn btn-auth-submit">Publish Design to Catalog</button>
        </form>
    </div>
</main>

</body>
</html>