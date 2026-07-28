<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address.";
    } else {

        $stmt = $conn->prepare("
            INSERT INTO contact_messages
            (full_name, email, subject, message)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->bind_param("ssss", $name, $email, $subject, $message);

        if ($stmt->execute()) {
            $success = "Your message has been sent successfully!";
        } else {
            $error = "Something went wrong. Please try again.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Contact Us</title>

<link rel="stylesheet" href="../assets/css/style.css">

<style>

.container{
    width:90%;
    max-width:700px;
    margin:40px auto;
}

.contact-box{
    background:#fff;
    padding:30px;
    border-radius:10px;
    box-shadow:0 5px 15px rgba(0,0,0,.1);
}

.contact-box h2{
    margin-bottom:20px;
    text-align:center;
}

.form-group{
    margin-bottom:15px;
}

.form-group label{
    display:block;
    margin-bottom:6px;
}

.form-group input,
.form-group textarea{
    width:100%;
    padding:10px;
    border:1px solid #ccc;
    border-radius:5px;
}

textarea{
    resize:vertical;
}

.btn{
    background:#007bff;
    color:#fff;
    border:none;
    padding:12px 20px;
    border-radius:5px;
    cursor:pointer;
}

.btn:hover{
    background:#0056b3;
}

.success{
    color:green;
    margin-bottom:15px;
}

.error{
    color:red;
    margin-bottom:15px;
}

</style>

</head>
<body>

<div class="container">

<div class="contact-box">

<h2>Contact Us</h2>

<?php if($success): ?>
<p class="success"><?= htmlspecialchars($success) ?></p>
<?php endif; ?>

<?php if($error): ?>
<p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form method="POST">

<div class="form-group">
<label>Full Name</label>
<input
type="text"
name="full_name"
required>
</div>

<div class="form-group">
<label>Email</label>
<input
type="email"
name="email"
required>
</div>

<div class="form-group">
<label>Subject</label>
<input
type="text"
name="subject"
required>
</div>

<div class="form-group">
<label>Message</label>
<textarea
name="message"
rows="6"
required></textarea>
</div>

<button class="btn" type="submit">
Send Message
</button>

</form>

</div>

</div>

<script src="../assets/js/validation.js"></script>

</body>
</html>