<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

if (isLoggedIn()) {
    header("Location: ../index.php");
    exit();
}

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (!isDatabaseAvailable($conn)) {
        $message = "The database is currently unavailable. Please try again later.";
        $messageType = "error";
    } else {
        $firstname = trim($_POST['firstname'] ?? '');
        $lastname  = trim($_POST['lastname'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? '';
        $confirm   = $_POST['confirm_password'] ?? '';

        if (
            empty($firstname) ||
            empty($lastname) ||
            empty($email) ||
            empty($password) ||
            empty($confirm)
        ) {

            $message = "Please fill all fields.";
            $messageType = "error";

        } elseif ($password != $confirm) {

            $message = "Passwords do not match.";
            $messageType = "error";

        } else {

            $check = $conn->prepare("SELECT id FROM users WHERE email=?");
            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {

                $message = "Email already exists.";
                $messageType = "error";

            } else {

                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $role = "user";

                $stmt = $conn->prepare("
                INSERT INTO users
                (
                    firstname,
                    lastname,
                    email,
                    password,
                    role
                )
                VALUES
                (
                    ?,?,?,?,?
                )
                ");

                $stmt->bind_param(
                    "sssss",
                    $firstname,
                    $lastname,
                    $email,
                    $hashedPassword,
                    $role
                );

                if ($stmt->execute()) {

                    $message = "Registration Successful!";
                    $messageType = "success";

                } else {

                    $message = "Registration Failed.";
                    $messageType = "error";
                }

                $stmt->close();

            }

            $check->close();

        }
    }
}

include '../includes/header.php';
?>

<section class="auth-section">

<div class="container">

<div class="auth-card">

<h2>Create Account</h2>

<p>

Join EventSphere and start booking amazing events.

</p>

<?php if($message): ?>

<div class="<?= $messageType ?>">

<?= htmlspecialchars($message) ?>

</div>

<?php endif; ?>

<form method="POST">

<div class="form-group">

<div class="form-group">

<label>First Name</label>

<input
type="text"
name="firstname"
required>

</div>

<div class="form-group">

<label>Last Name</label>

<input
type="text"
name="lastname"
required>

</div>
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
placeholder="Create password"
required>

</div>

<div class="form-group">

<label>Confirm Password</label>

<input
type="password"
name="confirm_password"
placeholder="Confirm password"
required>

</div>

<button
type="submit"
class="btn btn-primary register-btn">

Create Account

</button>

</form>

<div class="auth-footer">

Already have an account?

<a href="login.php">

Login

</a>

</div>

</div>

</div>
<script src="../assets/js/validation.js"></script>

</section>

<?php include '../includes/footer.php'; ?>