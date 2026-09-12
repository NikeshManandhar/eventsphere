<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db_connect.php';


/* =====================================================
   LOGIN CHECK
===================================================== */

if (!isLoggedIn()) {

    header("Location: ../login.php");
    exit();

}


/* =====================================================
   ADMIN CHECK
===================================================== */

if (isAdmin()) {

    header("Location: ../login.php");
    exit();

}


/* =====================================================
   USER ID
===================================================== */

$userId = (int) $_SESSION['user_id'];

$message = "";
$messageType = "";


/* =====================================================
   UPLOAD DIRECTORY
===================================================== */

$uploadDir = "../uploads/profile-images/";


if (!is_dir($uploadDir)) {

    mkdir($uploadDir, 0755, true);

}


/* =====================================================
   FETCH CURRENT USER
===================================================== */

$stmt = $conn->prepare("

    SELECT
        id,
        firstname,
        lastname,
        email,
        phone,
        address,
        profile_image

    FROM users

    WHERE id = ?

    LIMIT 1

");

$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();


if ($result->num_rows === 0) {

    $stmt->close();

    session_destroy();

    header("Location: ../login.php");
    exit();

}


$user = $result->fetch_assoc();

$stmt->close();


/* =====================================================
   UPDATE PROFILE
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['update_profile'])) {


    $firstname = trim($_POST['firstname'] ?? '');
    $lastname  = trim($_POST['lastname'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $address   = trim($_POST['address'] ?? '');


    /* -----------------------------------------------
       VALIDATION
    ------------------------------------------------ */

    if ($firstname === '' || $lastname === '') {

        $message = "First name and last name are required.";
        $messageType = "error";

    } else {


        $profileImage = $user['profile_image'];


        /* -------------------------------------------
           PROFILE IMAGE UPLOAD
        -------------------------------------------- */

        if (
            isset($_FILES['profile_image']) &&
            $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE
        ) {


            if (
                $_FILES['profile_image']['error']
                !== UPLOAD_ERR_OK
            ) {

                $message = "There was a problem uploading the image.";
                $messageType = "error";

            } else {


                $file = $_FILES['profile_image'];


                /* -----------------------------------
                   SIZE LIMIT: 2 MB
                ------------------------------------ */

                if ($file['size'] > 2 * 1024 * 1024) {

                    $message =
                        "Profile image must be smaller than 2 MB.";

                    $messageType = "error";

                } else {


                    /* --------------------------------
                       CHECK REAL MIME TYPE
                    --------------------------------- */

                    $finfo = finfo_open(FILEINFO_MIME_TYPE);

                    $mimeType = finfo_file(
                        $finfo,
                        $file['tmp_name']
                    );

                    finfo_close($finfo);


                    $allowedTypes = [

                        'image/jpeg' => 'jpg',
                        'image/png'  => 'png',
                        'image/webp' => 'webp'

                    ];


                    if (
                        !isset(
                            $allowedTypes[$mimeType]
                        )
                    ) {

                        $message =
                            "Only JPG, PNG and WEBP images are allowed.";

                        $messageType = "error";

                    } else {


                        /* ----------------------------
                           GENERATE SAFE FILE NAME
                        ----------------------------- */

                        $extension =
                            $allowedTypes[$mimeType];

                        $newFileName =
                            'profile_' .
                            $userId .
                            '_' .
                            time() .
                            '.' .
                            $extension;


                        $destination =
                            $uploadDir .
                            $newFileName;


                        if (
                            move_uploaded_file(
                                $file['tmp_name'],
                                $destination
                            )
                        ) {


                            /* ------------------------
                               DELETE OLD IMAGE
                            ------------------------- */

                            if (
                                !empty($user['profile_image'])
                            ) {

                                $oldImage =
                                    $uploadDir .
                                    basename(
                                        $user['profile_image']
                                    );

                                if (
                                    file_exists($oldImage)
                                ) {

                                    unlink($oldImage);

                                }

                            }


                            $profileImage =
                                $newFileName;

                        } else {

                            $message =
                                "Unable to save the profile image.";

                            $messageType = "error";

                        }

                    }

                }

            }

        }


        /* -------------------------------------------
           UPDATE DATABASE
        -------------------------------------------- */

        if ($messageType !== "error") {


            $updateStmt = $conn->prepare("

                UPDATE users

                SET
                    firstname = ?,
                    lastname = ?,
                    phone = ?,
                    address = ?,
                    profile_image = ?

                WHERE id = ?

            ");


            $updateStmt->bind_param(
                "sssssi",
                $firstname,
                $lastname,
                $phone,
                $address,
                $profileImage,
                $userId
            );


            if ($updateStmt->execute()) {

                $message =
                    "Profile updated successfully.";

                $messageType = "success";


                /* -------------------------------
                   UPDATE LOCAL USER DATA
                -------------------------------- */

                $user['firstname'] =
                    $firstname;

                $user['lastname'] =
                    $lastname;

                $user['phone'] =
                    $phone;

                $user['address'] =
                    $address;

                $user['profile_image'] =
                    $profileImage;

            } else {

                $message =
                    "Unable to update your profile.";

                $messageType = "error";

            }


            $updateStmt->close();

        }

    }

}


/* =====================================================
   CHANGE PASSWORD
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['change_password'])) {


    $currentPassword =
        $_POST['current_password'] ?? '';

    $newPassword =
        $_POST['new_password'] ?? '';

    $confirmPassword =
        $_POST['confirm_password'] ?? '';


    if (
        $currentPassword === '' ||
        $newPassword === '' ||
        $confirmPassword === ''
    ) {

        $message =
            "Please fill in all password fields.";

        $messageType = "error";

    } elseif (
        strlen($newPassword) < 8
    ) {

        $message =
            "New password must be at least 8 characters.";

        $messageType = "error";

    } elseif (
        $newPassword !== $confirmPassword
    ) {

        $message =
            "New passwords do not match.";

        $messageType = "error";

    } else {


        /* -------------------------------------------
           GET CURRENT HASH
        -------------------------------------------- */

        $passwordStmt = $conn->prepare("

            SELECT password

            FROM users

            WHERE id = ?

            LIMIT 1

        ");

        $passwordStmt->bind_param(
            "i",
            $userId
        );

        $passwordStmt->execute();

        $passwordResult =
            $passwordStmt->get_result();

        $passwordData =
            $passwordResult->fetch_assoc();

        $passwordStmt->close();


        /* -------------------------------------------
           VERIFY OLD PASSWORD
        -------------------------------------------- */

        if (
            !$passwordData ||
            !password_verify(
                $currentPassword,
                $passwordData['password']
            )
        ) {

            $message =
                "Current password is incorrect.";

            $messageType = "error";

        } else {


            /* ---------------------------------------
               HASH NEW PASSWORD
            ---------------------------------------- */

            $newHash =
                password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                );


            $passwordUpdate =
                $conn->prepare("

                    UPDATE users

                    SET password = ?

                    WHERE id = ?

                ");


            $passwordUpdate->bind_param(
                "si",
                $newHash,
                $userId
            );


            if (
                $passwordUpdate->execute()
            ) {

                $message =
                    "Password changed successfully.";

                $messageType = "success";

            } else {

                $message =
                    "Unable to change password.";

                $messageType = "error";

            }


            $passwordUpdate->close();

        }

    }

}


/* =====================================================
   PROFILE IMAGE
===================================================== */

$profileImage =
    "../assets/images/logo1.png";


if (
    !empty($user['profile_image']) &&
    file_exists(
        $uploadDir .
        basename($user['profile_image'])
    )
) {

    $profileImage =
        $uploadDir .
        basename($user['profile_image']);

}


include __DIR__ . '/../includes/header.php';


?>


<style>

/* =====================================================
   PROFILE PAGE
===================================================== */

.profile-page {
    max-width: 1100px;
    margin: 0 auto;
}


/* HEADER */

.profile-header {
    margin-bottom: 30px;
}

.profile-header h1 {
    margin-bottom: 8px;
    color: #1f2937;
}

.profile-header p {
    color: #6b7280;
}


/* MESSAGE */

.profile-message {
    padding: 14px 18px;
    border-radius: 10px;
    margin-bottom: 25px;
    font-weight: 600;
}

.profile-message.success {
    background: #e8f8ee;
    color: #18733a;
    border: 1px solid #b8e5c8;
}

.profile-message.error {
    background: #fdeaea;
    color: #b42318;
    border: 1px solid #f5b5b0;
}


/* GRID */

.profile-grid {
    display: grid;
    grid-template-columns: 320px 1fr;
    gap: 25px;
}


/* CARD */

.profile-card {
    background: #ffffff;
    border-radius: 18px;
    padding: 28px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.07);
}


/* PROFILE SIDE */

.profile-summary {
    text-align: center;
}

.profile-avatar {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    object-fit: cover;
    border: 5px solid #eee;
    margin-bottom: 18px;
}

.profile-summary h2 {
    margin: 5px 0;
    color: #1f2937;
}

.profile-summary p {
    color: #6b7280;
    word-break: break-word;
}


/* FORM */

.profile-form h2 {
    margin-top: 0;
    color: #1f2937;
}

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    margin-bottom: 7px;
    font-weight: 600;
    color: #374151;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #d1d5db;
    border-radius: 9px;
    font-family: inherit;
    font-size: 14px;
    outline: none;
}

.form-group input:focus,
.form-group textarea:focus {
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99,102,241,.12);
}

.form-group textarea {
    min-height: 100px;
    resize: vertical;
}


/* EMAIL */

.readonly-field {
    background: #f3f4f6;
    cursor: not-allowed;
}


/* PASSWORD */

.password-section {
    margin-top: 35px;
    padding-top: 25px;
    border-top: 1px solid #eee;
}


/* BUTTON */

.profile-btn {
    background: #5b5ce2;
    color: #ffffff;
    border: none;
    border-radius: 9px;
    padding: 12px 22px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
}

.profile-btn:hover {
    background: #4f46d8;
}


/* RESPONSIVE */

@media (max-width: 800px) {

    .profile-grid {
        grid-template-columns: 1fr;
    }

    .profile-card {
        padding: 20px;
    }

}

</style>


<div class="dashboard-wrapper">

<section class="dashboard">

<div class="container profile-page">


<!-- =====================================================
     HEADER
===================================================== -->

<div class="profile-header">

    <h1>👤 My Profile</h1>

    <p>
        Manage your EventSphere account information.
    </p>

</div>


<!-- =====================================================
     MESSAGE
===================================================== -->

<?php if ($message !== ""): ?>

<div class="profile-message <?= $messageType ?>">

    <?= htmlspecialchars($message) ?>

</div>

<?php endif; ?>


<!-- =====================================================
     PROFILE GRID
===================================================== -->

<div class="profile-grid">


<!-- =====================================================
     PROFILE SUMMARY
===================================================== -->

<div class="profile-card profile-summary">

    <img
        src="<?= htmlspecialchars($profileImage) ?>"
        alt="Profile Picture"
        class="profile-avatar"
    >

    <h2>
        <?= htmlspecialchars(
            $user['firstname'] .
            ' ' .
            $user['lastname']
        ) ?>
    </h2>

    <p>
        <?= htmlspecialchars(
            $user['email']
        ) ?>
    </p>

</div>


<!-- =====================================================
     PROFILE FORM
===================================================== -->

<div class="profile-card profile-form">

<h2>
    ✏️ Personal Information
</h2>

<br>


<form
    method="POST"
    enctype="multipart/form-data"
>


<div class="form-group">

<label>
    Profile Picture
</label>

<input
    type="file"
    name="profile_image"
    accept=".jpg,.jpeg,.png,.webp"
>

<small>
    JPG, PNG or WEBP. Maximum 2 MB.
</small>

</div>


<div class="form-group">

<label>
    First Name
</label>

<input
    type="text"
    name="firstname"
    value="<?= htmlspecialchars(
        $user['firstname']
    ) ?>"
    required
>

</div>


<div class="form-group">

<label>
    Last Name
</label>

<input
    type="text"
    name="lastname"
    value="<?= htmlspecialchars(
        $user['lastname']
    ) ?>"
    required
>

</div>


<div class="form-group">

<label>
    Email
</label>

<input
    type="email"
    value="<?= htmlspecialchars(
        $user['email']
    ) ?>"
    class="readonly-field"
    readonly
>

</div>


<div class="form-group">

<label>
    Phone
</label>

<input
    type="text"
    name="phone"
    value="<?= htmlspecialchars(
        $user['phone'] ?? ''
    ) ?>"
    placeholder="Enter your phone number"
>

</div>


<div class="form-group">

<label>
    Address
</label>

<textarea
    name="address"
    placeholder="Enter your address"
><?= htmlspecialchars(
    $user['address'] ?? ''
) ?></textarea>

</div>


<button
    type="submit"
    name="update_profile"
    class="profile-btn"
>
    💾 Save Changes
</button>


</form>


<!-- =====================================================
     PASSWORD
===================================================== -->

<div class="password-section">

<h2>
    🔐 Change Password
</h2>

<br>


<form method="POST">


<div class="form-group">

<label>
    Current Password
</label>

<input
    type="password"
    name="current_password"
    required
>

</div>


<div class="form-group">

<label>
    New Password
</label>

<input
    type="password"
    name="new_password"
    minlength="8"
    required
>

</div>


<div class="form-group">

<label>
    Confirm New Password
</label>

<input
    type="password"
    name="confirm_password"
    minlength="8"
    required
>

</div>


<button
    type="submit"
    name="change_password"
    class="profile-btn"
>
    🔑 Change Password
</button>


</form>

</div>


</div>

</div>

</div>

</section>

</div>


<?php

include __DIR__ . '/../includes/footer.php';

?>