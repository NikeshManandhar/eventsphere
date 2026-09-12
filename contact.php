<?php

/* =========================================
   EVENTSPHERE - CONTACT PAGE
========================================= */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db_connect.php';

$success = "";
$error = "";

$name = "";
$email = "";
$subject = "";
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = "Invalid form token. Please refresh the page and try again.";
    } else {
        $name = trim($_POST['full_name'] ?? "");
        $email = trim($_POST['email'] ?? "");
        $subject = trim($_POST['subject'] ?? "");
        $message = trim($_POST['message'] ?? "");

        if ($name === "" || $email === "" || $subject === "" || $message === "") {
            $error = "Please fill in all fields.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } elseif (strlen($name) > 100) {
            $error = "Full name must not exceed 100 characters.";
        } elseif (strlen($subject) > 255) {
            $error = "Subject must not exceed 255 characters.";
        } elseif (strlen($message) > 5000) {
            $error = "Message must not exceed 5000 characters.";
        } else {
            $stmt = $conn->prepare("
                INSERT INTO contact_messages
                (full_name, email, subject, message)
                VALUES (?, ?, ?, ?)
            ");

            if (!$stmt) {
                $error = "Unable to process your request. Please try again.";
            } else {
                $stmt->bind_param("ssss", $name, $email, $subject, $message);
                if ($stmt->execute()) {
                    $success = "Your message has been sent successfully! Our team will get back to you soon.";
                    $name = "";
                    $email = "";
                    $subject = "";
                    $message = "";
                } else {
                    $error = "Something went wrong while sending your message.";
                }
                $stmt->close();
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Contact Us | EventSphere</title>


    <!-- EventSphere CSS -->

    <link
        rel="stylesheet"
        href="assets/css/style.css"
    >


    <!-- Contact Page CSS -->

    <style>

        .contact-page {
            min-height: calc(100vh - 70px);
            padding: 60px 20px;
            background: #f5f7fb;
        }


        .contact-container {
            width: 100%;
            max-width: 1100px;
            margin: auto;

            display: grid;
            grid-template-columns: 1fr 1.3fr;
            gap: 35px;
            align-items: stretch;
        }


        /* =================================
           CONTACT INFORMATION
        ================================= */

        .contact-info {
            background: linear-gradient(
                135deg,
                #007bff,
                #0056b3
            );

            color: #ffffff;

            padding: 40px;

            border-radius: 15px;

            box-shadow:
                0 10px 30px rgba(0, 0, 0, 0.12);
        }


        .contact-info h1 {
            margin-top: 0;
            margin-bottom: 15px;

            font-size: 34px;
        }


        .contact-info p {
            line-height: 1.7;
            opacity: 0.95;
        }


        .contact-details {
            margin-top: 35px;
        }


        .contact-detail {
            display: flex;
            align-items: flex-start;

            gap: 15px;

            margin-bottom: 25px;
        }


        .contact-icon {
            width: 42px;
            height: 42px;

            flex-shrink: 0;

            display: flex;
            align-items: center;
            justify-content: center;

            background: rgba(255,255,255,0.15);

            border-radius: 50%;

            font-size: 18px;
        }


        .contact-detail h3 {
            margin: 0 0 5px;
            font-size: 16px;
        }


        .contact-detail p {
            margin: 0;
            font-size: 14px;
        }


        /* =================================
           CONTACT FORM
        ================================= */

        .contact-form-box {
            background: #ffffff;

            padding: 40px;

            border-radius: 15px;

            box-shadow:
                0 10px 30px rgba(0, 0, 0, 0.08);
        }


        .contact-form-box h2 {
            margin-top: 0;
            margin-bottom: 25px;

            font-size: 28px;

            color: #222;
        }


        .form-group {
            margin-bottom: 20px;
        }


        .form-group label {
            display: block;

            margin-bottom: 8px;

            color: #333;

            font-weight: 600;
        }


        .form-group input,
        .form-group textarea {

            width: 100%;

            box-sizing: border-box;

            padding: 13px 15px;

            border: 1px solid #d8dce2;

            border-radius: 8px;

            background: #ffffff;

            color: #333;

            font-family: inherit;

            font-size: 15px;

            transition:
                border-color 0.2s ease,
                box-shadow 0.2s ease;
        }


        .form-group input:focus,
        .form-group textarea:focus {

            outline: none;

            border-color: #007bff;

            box-shadow:
                0 0 0 3px rgba(0, 123, 255, 0.12);
        }


        .form-group textarea {

            min-height: 160px;

            resize: vertical;
        }


        /* =================================
           BUTTON
        ================================= */

        .contact-submit {

            width: 100%;

            padding: 14px 20px;

            border: none;

            border-radius: 8px;

            background: #007bff;

            color: #ffffff;

            font-size: 16px;

            font-weight: 600;

            cursor: pointer;

            transition:
                background 0.2s ease,
                transform 0.2s ease;
        }


        .contact-submit:hover {

            background: #0056b3;

            transform: translateY(-1px);
        }


        /* =================================
           ALERTS
        ================================= */

        .contact-success {

            padding: 13px 15px;

            margin-bottom: 20px;

            border-radius: 8px;

            background: #e8f7ee;

            border: 1px solid #b7e4c7;

            color: #198754;

            font-size: 14px;
        }


        .contact-error {

            padding: 13px 15px;

            margin-bottom: 20px;

            border-radius: 8px;

            background: #fdecec;

            border: 1px solid #f5c2c7;

            color: #dc3545;

            font-size: 14px;
        }


        /* =================================
           RESPONSIVE
        ================================= */

        @media (max-width: 800px) {

            .contact-container {

                grid-template-columns: 1fr;

            }

            .contact-info,
            .contact-form-box {

                padding: 30px;

            }

        }


        @media (max-width: 500px) {

            .contact-page {

                padding: 30px 15px;

            }

            .contact-info h1 {

                font-size: 28px;

            }

            .contact-form-box h2 {

                font-size: 24px;

            }

        }

    </style>

</head>


<body>


<!-- =========================================
     NAVBAR
========================================= -->

<?php require_once __DIR__ . '/includes/navigation.php'; ?>


<!-- =========================================
     CONTACT PAGE
========================================= -->

<section class="contact-page">

    <div class="contact-container">


        <!-- =================================
             CONTACT INFORMATION
        ================================== -->

        <div class="contact-info">

            <h1>Get In Touch</h1>

            <p>
                Have a question, suggestion, or need help
                with EventSphere? Send us a message and our
                team will get back to you.
            </p>


            <div class="contact-details">


                <div class="contact-detail">

                    <div class="contact-icon">
                        📍
                    </div>

                    <div>

                        <h3>Location</h3>

                        <p>
                            Banepa, Kavrepalanchok, Nepal
                        </p>

                    </div>

                </div>


                <div class="contact-detail">

                    <div class="contact-icon">
                        📧
                    </div>

                    <div>

                        <h3>Email</h3>

                        <p>
                            support@eventsphere.com
                        </p>

                    </div>

                </div>


                <div class="contact-detail">

                    <div class="contact-icon">
                        📞
                    </div>

                    <div>

                        <h3>Phone</h3>

                        <p>
                            +977 9800000000
                        </p>

                    </div>

                </div>


            </div>

        </div>


        <!-- =================================
             CONTACT FORM
        ================================== -->

        <div class="contact-form-box">

            <h2>Send Us a Message</h2>


            <?php if ($success !== ""): ?>

                <div class="contact-success">

                    <?= e($success) ?>

                </div>

            <?php endif; ?>


            <?php if ($error !== ""): ?>

                <div class="contact-error">

                    <?= e($error) ?>

                </div>

            <?php endif; ?>


            <form method="POST" action="">


                <!-- CSRF TOKEN -->

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrf_token()) ?>"
                >


                <!-- NAME -->

                <div class="form-group">

                    <label for="full_name">
                        Full Name
                    </label>

                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        value="<?= e($name) ?>"
                        maxlength="100"
                        autocomplete="name"
                        placeholder="Enter your full name"
                        required
                    >

                </div>


                <!-- EMAIL -->

                <div class="form-group">

                    <label for="email">
                        Email Address
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= e($email) ?>"
                        maxlength="255"
                        autocomplete="email"
                        placeholder="Enter your email address"
                        required
                    >

                </div>


                <!-- SUBJECT -->

                <div class="form-group">

                    <label for="subject">
                        Subject
                    </label>

                    <input
                        type="text"
                        id="subject"
                        name="subject"
                        value="<?= e($subject) ?>"
                        maxlength="255"
                        placeholder="What is your message about?"
                        required
                    >

                </div>


                <!-- MESSAGE -->

                <div class="form-group">

                    <label for="message">
                        Message
                    </label>

                    <textarea
                        id="message"
                        name="message"
                        maxlength="5000"
                        placeholder="Write your message here..."
                        required
                    ><?= e($message) ?></textarea>

                </div>


                <!-- SUBMIT -->

                <button
                    type="submit"
                    class="contact-submit"
                >
                    Send Message
                </button>


            </form>

        </div>


    </div>

</section>


<!-- =========================================
     JAVASCRIPT
========================================= -->


<?php include __DIR__ . '/includes/footer.php'; ?>
