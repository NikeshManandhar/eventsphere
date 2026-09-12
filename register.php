<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db_connect.php';

/*
|--------------------------------------------------------------------------
| Redirect if already logged in
|--------------------------------------------------------------------------
*/

if (isLoggedIn()) {
    header("Location: index.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| Variables
|--------------------------------------------------------------------------
*/

$message = "";
$messageType = "";

$firstname = "";
$lastname  = "";
$email     = "";
$redirect = trim($_GET['redirect'] ?? $_POST['redirect'] ?? '');

/*
|--------------------------------------------------------------------------
| Process Registration
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $message = "Your session has expired. Please refresh the page and try again.";
        $messageType = "error";
    } else {

    /*
    |--------------------------------------------------------------------------
    | Get and clean form data
    |--------------------------------------------------------------------------
    */

    $firstname = preg_replace(
        '/\s+/',
        ' ',
        trim($_POST['firstname'] ?? '')
    );

    $lastname = preg_replace(
        '/\s+/',
        ' ',
        trim($_POST['lastname'] ?? '')
    );

    $email = strtolower(
        trim($_POST['email'] ?? '')
    );

    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    /*
    |--------------------------------------------------------------------------
    | 1. Required field validation
    |--------------------------------------------------------------------------
    */

    if ($firstname === '') {

        $message = "First name is required.";
        $messageType = "error";

    } elseif ($lastname === '') {

        $message = "Last name is required.";
        $messageType = "error";

    } elseif ($email === '') {

        $message = "Email address is required.";
        $messageType = "error";

    } elseif ($password === '') {

        $message = "Password is required.";
        $messageType = "error";

    } elseif ($confirm === '') {

        $message = "Please confirm your password.";
        $messageType = "error";

    }

    /*
    |--------------------------------------------------------------------------
    | 2. First name validation
    |--------------------------------------------------------------------------
    */

    elseif (strlen($firstname) < 2 || strlen($firstname) > 50) {

        $message = "First name must be between 2 and 50 characters.";
        $messageType = "error";

    } elseif (
        !preg_match(
            "/^[A-Za-z]+(?:[ '-][A-Za-z]+)*$/",
            $firstname
        )
    ) {

        $message =
            "First name can contain only letters, spaces, hyphens and apostrophes.";

        $messageType = "error";

    }

    /*
    |--------------------------------------------------------------------------
    | 3. Last name validation
    |--------------------------------------------------------------------------
    */

    elseif (strlen($lastname) < 2 || strlen($lastname) > 50) {

        $message = "Last name must be between 2 and 50 characters.";
        $messageType = "error";

    } elseif (
        !preg_match(
            "/^[A-Za-z]+(?:[ '-][A-Za-z]+)*$/",
            $lastname
        )
    ) {

        $message =
            "Last name can contain only letters, spaces, hyphens and apostrophes.";

        $messageType = "error";

    }

    /*
    |--------------------------------------------------------------------------
    | 4. Email validation
    |--------------------------------------------------------------------------
    */

    elseif (strlen($email) > 191) {

        $message = "Email address is too long.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $messageType = "error";

    }

    /*
    |--------------------------------------------------------------------------
    | 5. Password length
    |--------------------------------------------------------------------------
    */

    elseif (strlen($password) < 8) {

        $message = "Password must be at least 8 characters.";
        $messageType = "error";

    }

    /*
    |--------------------------------------------------------------------------
    | 6. Password must contain a letter
    |--------------------------------------------------------------------------
    */

    elseif (!preg_match('/[A-Za-z]/', $password)) {

        $message = "Password must contain at least one letter.";
        $messageType = "error";

    }

    /*
    |--------------------------------------------------------------------------
    | 7. Password must contain a number
    |--------------------------------------------------------------------------
    */

    elseif (!preg_match('/[0-9]/', $password)) {

        $message = "Password must contain at least one number.";
        $messageType = "error";

    }

    /*
    |--------------------------------------------------------------------------
    | 8. Password special character
    |--------------------------------------------------------------------------
    */

    elseif (!preg_match('/[^A-Za-z0-9\s]/', $password)) {

        $message = "Password must contain at least one special character (for example !, @ or #).";
        $messageType = "error";

    }

    /*
    |--------------------------------------------------------------------------
    | 9. Password maximum length
    |--------------------------------------------------------------------------
    */

    elseif (strlen($password) > 72) {

        $message = "Password must not exceed 72 characters.";
        $messageType = "error";

    }

    /*
    |--------------------------------------------------------------------------
    | 10. Confirm password
    |--------------------------------------------------------------------------
    */

    elseif ($password !== $confirm) {

        $message = "Passwords do not match.";
        $messageType = "error";

    }

    /*
    |--------------------------------------------------------------------------
    | 9. Check duplicate email
    |--------------------------------------------------------------------------
    */

    else {

        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ? LIMIT 1"
        );

        if (!$check) {

            $message = "Something went wrong. Please try again.";
            $messageType = "error";

        } else {

            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {

                $message =
                    "An account with this email already exists.";

                $messageType = "error";

            } else {

                /*
                |--------------------------------------------------------------------------
                | 10. Hash password
                |--------------------------------------------------------------------------
                */

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                if ($hashedPassword === false) {

                    $message =
                        "Unable to secure your password. Please try again.";

                    $messageType = "error";

                } else {

                    /*
                    |--------------------------------------------------------------------------
                    | 11. Create user
                    |--------------------------------------------------------------------------
                    */

                    $role = "user";

                    $stmt = $conn->prepare(
                        "INSERT INTO users
                        (
                            firstname,
                            lastname,
                            email,
                            password,
                            role
                        )
                        VALUES (?, ?, ?, ?, ?)"
                    );

                    if (!$stmt) {

                        $message =
                            "Registration failed. Please try again.";

                        $messageType = "error";

                    } else {

                        $stmt->bind_param(
                            "sssss",
                            $firstname,
                            $lastname,
                            $email,
                            $hashedPassword,
                            $role
                        );

                        if ($stmt->execute()) {

                            if ($redirect !== '' && preg_match('/^(booking\.php\?venue_id=\d+|review-estimate\.php\?venue_id=\d+|create-event\.php\?venue_id=\d+|submit-booking\.php\?venue_id=\d+|event-details\.php\?id=\d+)$/', $redirect)) {
                                header('Location: login.php?redirect=' . urlencode($redirect));
                                exit();
                            }

                            $message =
                                "Registration successful! You can now login.";

                            $messageType = "success";

                            /*
                            |--------------------------------------------------------------------------
                            | Clear form after successful registration
                            |--------------------------------------------------------------------------
                            */

                            $firstname = "";
                            $lastname  = "";
                            $email     = "";

                        } else {

                            /*
                            |--------------------------------------------------------------------------
                            | Handle duplicate email race condition
                            |--------------------------------------------------------------------------
                            */

                            if ($stmt->errno === 1062) {

                                $message =
                                    "An account with this email already exists.";

                            } else {

                                $message =
                                    "Registration failed. Please try again.";
                            }

                            $messageType = "error";
                        }

                        $stmt->close();
                    }
                }
            }

            $check->close();
        }
    }
    }
}

/*
|--------------------------------------------------------------------------
| Header
|--------------------------------------------------------------------------
*/

include __DIR__ . '/includes/header.php';

?>

<section class="auth-section register-section">

    <div class="container">

        <div class="auth-card">

            <div class="auth-content">

                <h2>Create Account</h2>

                <p class="auth-description">
                    Join EventSphere and start booking amazing events.
                </p>

                <?php if ($message !== ""): ?>

                    <div
                        class="form-message <?= htmlspecialchars(
                            $messageType,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        role="alert"
                    >
                        <?= htmlspecialchars(
                            $message,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </div>

                <?php endif; ?>

                <form
                    method="POST"
                    action=""
                    id="registerForm"
                    data-form="register"
                    novalidate
                >

                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="redirect" value="<?= e($redirect) ?>">

                    <!-- First Name -->

                    <div class="form-group">

                        <label for="firstname">
                            First Name
                            <span class="required"></span>
                        </label>

                        <input
                            type="text"
                            id="firstname"
                            name="firstname"
                            value="<?= htmlspecialchars(
                                $firstname,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            placeholder="Enter your first name"
                            autocomplete="given-name"
                            minlength="2"
                            maxlength="50"
                            pattern="[A-Za-z]+(?:[ '-][A-Za-z]+)*"
                            required
                        >

                    </div>


                    <!-- Last Name -->

                    <div class="form-group">

                        <label for="lastname">
                            Last Name
                            <span class="required"></span>
                        </label>

                        <input
                            type="text"
                            id="lastname"
                            name="lastname"
                            value="<?= htmlspecialchars(
                                $lastname,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            placeholder="Enter your last name"
                            autocomplete="family-name"
                            minlength="2"
                            maxlength="50"
                            pattern="[A-Za-z]+(?:[ '-][A-Za-z]+)*"
                            required
                        >

                    </div>


                    <!-- Email -->

                    <div class="form-group">

                        <label for="email">
                            Email
                            <span class="required"></span>
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= htmlspecialchars(
                                $email,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            placeholder="Enter your email"
                            autocomplete="email"
                            maxlength="191"
                            required
                        >

                    </div>


                    <!-- Password -->

                    <div class="form-group">

                        <label for="password">
                            Password
                            <span class="required"></span>
                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Create password"
                            autocomplete="new-password"
                            minlength="8"
                            maxlength="72"
                            required
                        >

                        <small class="input-help">
                            8–72 characters with at least one letter, one number,
                            and one special character.
                        </small>

                    </div>


                    <!-- Confirm Password -->

                    <div class="form-group">

                        <label for="confirm_password">
                            Confirm Password
                            <span class="required"></span>
                        </label>

                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Confirm password"
                            autocomplete="new-password"
                            minlength="8"
                            required
                        >

                    </div>


                    <!-- Submit -->

                    <button
                        type="submit"
                        class="btn btn-primary register-btn"
                    >
                        Create Account
                    </button>

                </form>


                <div class="auth-footer">

                    Already have an account?

                    <a href="login.php<?= $redirect !== '' ? "?redirect=" . urlencode($redirect) : "" ?>">
                        Login
                    </a>

                </div>

            </div>

        </div>

    </div>

</section>

<?php include __DIR__ . '/includes/footer.php'; ?>