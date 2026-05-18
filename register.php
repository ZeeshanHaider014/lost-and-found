<?php
$pageTitle = 'Register';
require_once 'config/db.php';
require_once 'includes/header.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];

    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';

    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';

    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';

    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->rowCount() > 0) {
            $error = 'This email is already registered. Please login.';
        } else {
            // Save new user
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt   = $pdo->prepare("INSERT INTO users (name, email, password, phone) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hashed, $phone]);

            $success = 'Account created successfully! You can now login.';
        }
    }
}
?>

<div class="container">
    <div style="max-width:500px; margin:0 auto;">
        <div class="card">
            <h2 style="margin-bottom:20px; text-align:center; color:#1a73e8;">Create an Account</h2>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?= $success ?> <a href="login.php">Login here</a></div>
            <?php endif; ?>

            <form method="POST" action="">

                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" placeholder="Enter your full name"
                           value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" placeholder="Enter your email"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" placeholder="e.g. 03001234567"
                           value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" placeholder="Minimum 6 characters" required>
                </div>

                <div class="form-group">
                    <label>Confirm Password *</label>
                    <input type="password" name="confirm_password" placeholder="Repeat your password" required>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%; padding:12px;">
                    Create Account
                </button>

                <p style="text-align:center; margin-top:15px; font-size:14px;">
                    Already have an account? <a href="login.php">Login here</a>
                </p>

            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>