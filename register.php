<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';

// If user is already logged in, redirect them home
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_user'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // 1. Basic Validation
    if (empty($name) || empty($email) || empty($password)) {
        $errors[] = "All fields are required.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    }
    if ($password !== $confirm_password) {
        $errors[] = "The two passwords do not match.";
    }

    // 2. Check if email already exists in the database
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = "This email address is already registered.";
            }
        } catch (\PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }

    // 3. Insert user into database if there are no errors
    if (empty($errors)) {
        try {
            // Hash the password securely
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            
            // Default role is 'customer'
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'customer')");
            $stmt->execute([$name, $email, $hashed_password]);
            
            // Get the newly created user's ID
            $user_id = $pdo->lastInsertId();

            // Auto-login the user by setting session variables
            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_role'] = 'customer';

            // If they had items in their cart, send them straight to checkout; else, homepage
            if (!empty($_SESSION['cart'])) {
                header("Location: checkout.php");
            } else {
                header("Location: index.php");
            }
            exit;

        } catch (\PDOException $e) {
            $errors[] = "Registration failed: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create an Account | Forever Sweet</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>

<?php include 'includes/header.php'; ?>

<main class="container auth-page">
    <div class="auth-card">
        <h2>Create an Account</h2>
        <p class="auth-subtitle">Join us to start planning your perfect wedding cake</p>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <?php foreach($errors as $error) echo "<p><i class='fa-solid fa-triangle-exclamation'></i> $error</p>"; ?>
            </div>
        <?php endif; ?>

        <form action="register.php" method="POST" class="custom-form auth-form">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" placeholder="John or Jane Doe" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">

            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" placeholder="example@domain.com" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="At least 6 characters" required>

            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat your password" required>

            <button type="submit" name="register_user" class="btn btn-auth-submit">Register Account</button>
        </form>

        <div class="auth-footer">
            <p>Already have an account? <a href="login.php">Log in here</a></p>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>