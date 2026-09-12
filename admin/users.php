<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

// Require admin login
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

if (!isAdmin()) {
    header("Location: ../index.php");
    exit();
}

// Delete User: POST + CSRF only.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user_id'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Invalid security token.');
        header("Location: users.php");
        exit();
    }

    $deleteId = (int)$_POST['delete_user_id'];

    if ($deleteId > 0 && $deleteId !== (int)$_SESSION['user_id']) {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $deleteId);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'User has been removed successfully.');
    } else {
        set_flash('danger', 'You cannot delete your own admin account.');
    }

    header("Location: users.php");
    exit();
}

// Search
$search = trim($_GET['search'] ?? '');

if ($search !== "") {
    $stmt = $conn->prepare("
        SELECT *
        FROM users
        WHERE firstname LIKE ?
        OR lastname LIKE ?
        OR email LIKE ?
        OR phone LIKE ?
        ORDER BY id DESC
    ");
    $like = "%{$search}%";
    $stmt->bind_param("ssss", $like, $like, $like, $like);
} else {
    $stmt = $conn->prepare("
        SELECT *
        FROM users
        ORDER BY id DESC
    ");
}

$stmt->execute();
$result = $stmt->get_result();

include '../includes/header.php';
?>

<?php include 'navbar.php'; ?>

<div class="dashboard-wrapper">
    <section class="dashboard">
        <div class="container">
            <div class="dashboard-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:15px;">
                <div>
                    <h1>Manage Users</h1>
                    <p>View registered attendees and administrator accounts.</p>
                </div>
            </div>

            <form method="GET" class="search-form" style="margin-bottom: 25px; display:flex; gap: 10px; max-width: 450px;">
                <input type="text" name="search" placeholder="Search by name, email or phone..." value="<?= e($search) ?>" style="flex:1; padding: 10px 14px; border:1px solid #cbd5e1; border-radius: 8px;">
                <button type="submit" class="btn btn-primary">Search</button>
                <?php if ($search !== ''): ?>
                    <a href="users.php" class="btn btn-outline">Clear</a>
                <?php endif; ?>
            </form>

            <div class="dashboard-table-container">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>Photo</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Joined</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while ($user = $result->fetch_assoc()): 
                                $image = "../assets/images/logo1.png";
                                if (!empty($user['profile_image']) && file_exists("../uploads/profile-images/" . $user['profile_image'])) {
                                    $image = "../uploads/profile-images/" . $user['profile_image'];
                                }
                            ?>
                                <tr>
                                    <td>
                                        <img src="<?= e($image) ?>" alt="<?= e($user['firstname']) ?>" style="width: 45px; height: 45px; border-radius: 50%; object-fit: cover;">
                                    </td>
                                    <td><strong><?= e($user['firstname'] . ' ' . $user['lastname']) ?></strong></td>
                                    <td><?= e($user['email']) ?></td>
                                    <td><?= e($user['phone'] ?? '-') ?></td>
                                    <td>
                                        <?php if (strtolower($user['role']) === "admin"): ?>
                                            <span class="badge badge-success">Administrator</span>
                                        <?php else: ?>
                                            <span class="badge badge-info">Attendee</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= !empty($user['created_at']) ? date("d M Y", strtotime($user['created_at'])) : '-' ?></td>
                                    <td>
                                        <?php if ((int)$user['id'] !== (int)$_SESSION['user_id']): ?>
                                            <form method="POST" style="display:inline" onsubmit="return confirm('Are you sure you want to delete this user?')">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="delete_user_id" value="<?= (int)$user['id'] ?>">
                                                <button type="submit" class="btn btn-danger" style="padding: 6px 12px; font-size: 13px;">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color:#94a3b8; font-size:13px;">(Current Account)</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align:center; padding:30px; color:#64748b;">
                                    No users found matching your search.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>

<?php
$stmt->close();
include '../includes/footer.php';
?>