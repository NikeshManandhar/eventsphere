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
    if (isAdmin()) {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: index.php");
    }
    exit();
}

/*
|--------------------------------------------------------------------------
| Variables
|--------------------------------------------------------------------------
*/

$message = "";
$messageType = "";
$email = "";
$redirect = trim($_GET['redirect'] ?? $_POST['redirect'] ?? '');

/*
|--------------------------------------------------------------------------
| Process Login
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $message = "Your session has expired. Please refresh the page and try again.";
        $messageType = "error";
    } else {

    /*
    |--------------------------------------------------------------------------
    | Get and clean input
    |--------------------------------------------------------------------------
    */

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    if ($email === '') {

        $message = "Email address is required.";
        $messageType = "error";

    } elseif (strlen($email) > 191) {

        $message = "Email address is too long.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $messageType = "error";

    } elseif ($password === '') {

        $message = "Password is required.";
        $messageType = "error";

    } elseif (strlen($password) < 8) {

        $message = "Password must be at least 8 characters.";
        $messageType = "error";

    } elseif (strlen($password) > 72) {

        $message = "Password must not exceed 72 characters.";
        $messageType = "error";

    } else {

        /*
        |--------------------------------------------------------------------------
        | Find User
        |--------------------------------------------------------------------------
        */

        $stmt = $conn->prepare("
            SELECT
                id,
                firstname,
                lastname,
                email,
                password,
                role,
                is_active
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        if (!$stmt) {

            $message = "Something went wrong. Please try again.";
            $messageType = "error";

        } else {

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();

            /*
            |--------------------------------------------------------------------------
            | User Found
            |--------------------------------------------------------------------------
            */

            if ($result && $result->num_rows === 1) {

                $user = $result->fetch_assoc();

                /*
                |--------------------------------------------------------------------------
                | Verify Password
                |--------------------------------------------------------------------------
                */

                if (!(int)$user['is_active']) {

                    $message = "This account is inactive. Please contact the administrator.";
                    $messageType = "error";

                } elseif (password_verify($password, $user['password'])) {

                    /*
                    |--------------------------------------------------------------------------
                    | Regenerate Session
                    |--------------------------------------------------------------------------
                    */

                    session_regenerate_id(true);

                    $_SESSION['user_id'] = (int)$user['id'];

                    $_SESSION['user_name'] =
                        trim($user['firstname'] . ' ' . $user['lastname']);

                    $_SESSION['user_email'] = $user['email'];

                    $_SESSION['role'] = $user['role'];

                    /*
                    |--------------------------------------------------------------------------
                    | Regular login must never authenticate an administrator.
                    | Admin accounts use /admin/login.php.
                    |--------------------------------------------------------------------------
                    */
                    if (strtolower((string)$user['role']) === 'admin') {
                        session_unset();
                        session_regenerate_id(true);
                        $message = "Administrators must use the Admin Login.";
                        $messageType = "error";
                        $stmt->close();
                        include __DIR__ . '/includes/header.php';
                        ?>
                        <section class="auth-section"><div class="container"><div class="auth-card"><div class="auth-content">
                            <h2>Login</h2><p class="auth-description">Welcome back! Login to continue.</p>
                            <div class="form-message error" role="alert"><?= e($message) ?></div>
                            <p><a class="btn btn-primary" href="admin/login.php">Go to Admin Login</a></p>
                            <div class="auth-footer">Regular user? <a href="register.php">Register</a></div>
                        </div></div></div></section>
                        <?php include __DIR__ . '/includes/footer.php'; exit();
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Update Last Login
                    |--------------------------------------------------------------------------
                    */

                    $update = $conn->prepare("
                        UPDATE users
                        SET last_login = NOW()
                        WHERE id = ?
                    ");

                    if ($update) {

                        $update->bind_param("i", $user['id']);
                        $update->execute();
                        $update->close();
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Redirect According To Role
                    |--------------------------------------------------------------------------
                    */

                    $safeRedirect = (preg_match('/^(booking\.php\?venue_id=\d+|review-estimate\.php\?venue_id=\d+|create-event\.php\?venue_id=\d+|submit-booking\.php\?venue_id=\d+|event-details\.php\?id=\d+)$/', $redirect) === 1) ? $redirect : "index.php";
                    header("Location: " . $safeRedirect);

                    exit();

                } else {

                    $message = "Invalid email or password.";
                    $messageType = "error";
                }

            } else {

                /*
                |--------------------------------------------------------------------------
                | Do not reveal whether email exists
                |--------------------------------------------------------------------------
                */

                $message = "Invalid email or password.";
                $messageType = "error";
            }

            $stmt->close();
        }
    }
    }
}

include __DIR__ . '/includes/header.php';

?>

<section class="auth-section">

    <div class="container">

        <div class="auth-card">

            <div class="auth-content">

                <h2>Login</h2>

                <p class="auth-description">
                    Welcome back! Login to continue.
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
                    id="loginForm"
                    data-form="login"
                    novalidate
                    autocomplete="on"
                >

                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="redirect" value="<?= e($redirect) ?>">

                    <!-- EMAIL -->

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

                    <!-- PASSWORD -->

                    <div class="form-group">

                        <label for="password">
                            Password
                            <span class="required"></span>
                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            minlength="8"
                            maxlength="72"
                            required
                        >

                        <small class="input-help">
                            Password must contain at least 8 characters, including one letter and one number.
                        </small>

                    </div>

                    <!-- SUBMIT -->

                    <button
                        type="submit"
                        class="btn btn-primary register-btn"
                    >
                        Login
                    </button>

                </form>

                <div class="auth-footer">

                    Don't have an account?

                    <a href="register.php?redirect=<?= e($redirect) ?>">
                        Register
                    </a>
                    <span> · </span>
                    <a href="admin/login.php">
                        Admin Login
                    </a>

                </div>

            </div>

        </div>

    </div>

</section>

<!-- EventSphere validation -->
<?php include __DIR__ . '/includes/footer.php'; ?>