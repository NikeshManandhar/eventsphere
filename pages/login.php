<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

// Redirect if already logged in
if (isLoggedIn()) {

    if (isAdmin()) {
        header("Location: ../dashboard/admin/index.php");
    } else {
        header("Location: ../dashboard/user/index.php");
    }

    exit();
}

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (!isDatabaseAvailable($conn)) {
        $message = "The database is currently unavailable. Please try again later.";
        $messageType = "error";
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {

            $message = "Please enter your email and password.";
            $messageType = "error";

        } else {

            $stmt = $conn->prepare("
                SELECT
                    id,
                    firstname,
                    lastname,
                    email,
                    password,
                    role
                FROM users
                WHERE email = ?
                LIMIT 1
            ");

            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows == 1) {

                $user = $result->fetch_assoc();

                if (password_verify($password, $user['password'])) {

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['firstname'] . " " . $user['lastname'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];

                    $update = $conn->prepare("
                        UPDATE users
                        SET last_login = NOW()
                        WHERE id = ?
                    ");

                    $update->bind_param("i", $user['id']);
                    $update->execute();
                    $update->close();

                    if ($user['role'] == "admin") {

                        header("Location: ../dashboard/admin/index.php");

                    } else {

                        header("Location: ../dashboard/user/index.php");

                    }

                    exit();

                } else {

                    $message = "Incorrect password.";
                    $messageType = "error";

                }

            } else {

                $message = "Email not found.";
                $messageType = "error";

            }

            $stmt->close();
        }
    }
}

include '../includes/header.php';
?>

<section class="auth-section">

<div class="container">

<div class="auth-card">

<h2>Login</h2>

<p>

Welcome back! Login to continue.

</p>

<?php if($message!=""): ?>

<div class="<?= $messageType ?>">

<?= htmlspecialchars($message) ?>

</div>

<?php endif; ?>

<form method="POST">

<div class="form-group">

<label>Email</label>

<input
type="email"
name="email"
placeholder="Enter your email"
required>

</div>

<div class="form-group">

<label>Password</label>

<input
type="password"
name="password"
placeholder="Enter your password"
required>

</div>

<button
type="submit"
class="btn btn-primary register-btn">

Login

</button>

</form>

<div class="auth-footer">

Don't have an account?

<a href="register.php">

Register

</a>

</div>

</div>

</div>

</section>

<?php include '../includes/footer.php'; ?>