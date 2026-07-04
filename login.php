<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';

// If user is already logged in, redirect them to the home page
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$errors = [];
$login_message = "";

// Check if checkout.php or another page sent a restriction message
if (isset($_SESSION['login_error'])) {
    $login_message = $_SESSION['login_error'];
    unset($_SESSION['login_error']); // Clear it so it doesn't stay forever
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_user'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Simple Validation
    if (empty($email) || empty($password)) {
        $errors[] = "Both email and password fields are required.";
    } else {
        try {
            // Fetch user from database by email
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            // Verify user exists and check hashed password
            if ($user && password_verify($password, $user['password'])) {
                // Set session variables to authenticate user
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $user['role'];

                // If they have items in their basket, send them to checkout; otherwise, go to home
                if (!empty($_SESSION['cart'])) {
                    header("Location: checkout.php");
                } else {
                    header("Location: index.php");
                }
                exit;
            } else {
                $errors[] = "Invalid email or password configuration.";
            }
        } catch (\PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login | Forever Sweet</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>

<?php include 'includes/header.php'; ?>

<main class="container auth-page">
    <div class="auth-card">
        <h2>Welcome Back</h2>
        <p class="auth-subtitle">Log in to manage your wedding cake consultations</p>

        <?php if (!empty($login_message)): ?>
            <div class="info-box">
                <p><i class="fa-solid fa-circle-info"></i> <?php echo htmlspecialchars($login_message); ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <?php foreach($errors as $error) echo "<p><i class='fa-solid fa-triangle-exclamation'></i> $error</p>"; ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST" class="custom-form auth-form">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" placeholder="example@domain.com" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Enter your password" required>

            <button type="submit" name="login_user" class="btn btn-auth-submit">Log In</button>
        </form>

        <div class="auth-footer">
            <p>Don't have an account yet? <a href="register.php">Create an account</a></p>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>