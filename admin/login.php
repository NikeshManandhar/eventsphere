<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        header("Location: dashboard.php");
    } else {
        header("Location: ../index.php");
    }
    exit();
}

$message = "";
$messageType = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $message = "Your session has expired. Please refresh the page and try again.";
        $messageType = "error";
    } else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if ($email === '') {
            $message = "Email address is required.";
        } elseif (strlen($email) > 191) {
            $message = "Email address is too long.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Please enter a valid email address.";
        } elseif ($password === '') {
            $message = "Password is required.";
        } elseif (strlen($password) < 8) {
            $message = "Password must be at least 8 characters.";
        } elseif (strlen($password) > 72) {
            $message = "Password must not exceed 72 characters.";
        } else {
            $stmt = $conn->prepare("SELECT id, firstname, lastname, email, password, role, is_active FROM users WHERE email = ? LIMIT 1");

            if (!$stmt) {
                $message = "Something went wrong. Please try again.";
            } else {
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result && $result->num_rows === 1) {
                    $user = $result->fetch_assoc();

                    if (!(int)$user['is_active']) {
                        $message = "This account is inactive. Please contact the administrator.";
                    } elseif (strtolower((string)$user['role']) !== 'admin') {
                        $message = "This login is for administrators only.";
                    } elseif (password_verify($password, $user['password'])) {
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = (int)$user['id'];
                        $_SESSION['user_name'] = trim($user['firstname'] . ' ' . $user['lastname']);
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['role'] = 'admin';

                        $update = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                        if ($update) {
                            $update->bind_param("i", $user['id']);
                            $update->execute();
                            $update->close();
                        }

                        header("Location: dashboard.php");
                        exit();
                    } else {
                        $message = "Invalid admin email or password.";
                    }
                } else {
                    $message = "Invalid admin email or password.";
                }
                $stmt->close();
            }
        }
        $messageType = 'error';
    }
}

include '../includes/header.php';
?>

<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <div class="auth-content">
                <h2>Admin Login</h2>
                <p class="auth-description">Sign in to the EventSphere administration dashboard.</p>

                <?php if ($message !== ""): ?>
                    <div class="form-message <?= e($messageType) ?>" role="alert"><?= e($message) ?></div>
                <?php endif; ?>

                <form method="POST" action="" id="adminLoginForm" data-form="login" novalidate autocomplete="on">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                    <div class="form-group">
                        <label for="email">Admin Email <span class="required">*</span></label>
                        <input type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="Enter admin email" autocomplete="username" maxlength="191" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Password <span class="required">*</span></label>
                        <input type="password" id="password" name="password" placeholder="Enter admin password" autocomplete="current-password" minlength="8" maxlength="72" required>
                    </div>

                    <button type="submit" class="btn btn-primary register-btn">Admin Login</button>
                </form>

                <div class="auth-footer">
                    Regular user? <a href="../login.php">User Login</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
