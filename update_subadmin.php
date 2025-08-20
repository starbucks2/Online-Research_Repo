<?php
session_start();
include 'db.php';

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: subadmin_dashboard.php");
    exit();
}

// Determine if an admin is performing the update
$is_admin = isset($_SESSION['admin_id']);

// Target sub-admin id: if admin provides a target_id, use it; otherwise use logged-in sub-admin
$target_id = null;
if ($is_admin && !empty($_POST['target_id'])) {
    $target_id = (int)$_POST['target_id'];
} elseif (isset($_SESSION['subadmin_id'])) {
    $target_id = (int)$_SESSION['subadmin_id'];
}

if (!$target_id) {
    $_SESSION['error'] = "No sub-admin selected for update.";
    header('Location: ' . ($is_admin ? 'manage_subadmins.php' : 'subadmin_dashboard.php'));
    exit();
}

// Common fields
$fullname = trim($_POST['fullname'] ?? '');
$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';
// If non-admin (sub-admin editing self), current_password is required for password change
$current_password = $_POST['current_password'] ?? '';

if ($fullname === '') {
    $_SESSION['error'] = 'Full name is required.';
    header('Location: ' . ($is_admin ? 'manage_subadmins.php' : 'subadmin_dashboard.php'));
    exit();
}

try {
    // Fetch target sub-admin record
    $stmt = $conn->prepare("SELECT * FROM sub_admins WHERE id = ?");
    $stmt->execute([$target_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $_SESSION['error'] = 'Sub-admin account not found.';
        header('Location: ' . ($is_admin ? 'manage_subadmins.php' : 'subadmin_dashboard.php'));
        exit();
    }

    $changePassword = false;
    $new_hashed = null;

    if ($is_admin) {
        // Admin editing another sub-admin: allow updating email, permissions, and password without current password
        $email = trim($_POST['email'] ?? $user['email']);
        $permissions = isset($_POST['permissions']) ? $_POST['permissions'] : null; // may be null => leave unchanged

        // Basic email validation
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = 'A valid email is required.';
            header('Location: manage_subadmins.php');
            exit();
        }

        // Email uniqueness check
        $check = $conn->prepare("SELECT id FROM sub_admins WHERE email = ? AND id != ? LIMIT 1");
        $check->execute([$email, $target_id]);
        if ($check->rowCount() > 0) {
            $_SESSION['error'] = 'Email already in use by another account.';
            header('Location: manage_subadmins.php');
            exit();
        }

        // If admin provided a new password, validate
        if ($new_password !== '' || $confirm_password !== '') {
            if ($new_password === '' || $confirm_password === '') {
                $_SESSION['error'] = 'Please provide the new password and confirmation.';
                header('Location: manage_subadmins.php');
                exit();
            }
            if ($new_password !== $confirm_password) {
                $_SESSION['error'] = 'New passwords do not match.';
                header('Location: manage_subadmins.php');
                exit();
            }
            if (strlen($new_password) < 8) {
                $_SESSION['error'] = 'New password must be at least 8 characters long.';
                header('Location: manage_subadmins.php');
                exit();
            }
            // Require current password to match before allowing password change
            $current_password = $_POST['current_password'] ?? '';
            if ($current_password === '' || !password_verify($current_password, $user['password'])) {
                $_SESSION['error'] = 'Current password is incorrect. Password not changed.';
                header('Location: manage_subadmins.php');
                exit();
            }
            $changePassword = true;
            $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
        }

        // Build update query
        if ($changePassword) {
            $stmt = $conn->prepare("UPDATE sub_admins SET fullname = ?, email = ?, permissions = ?, password = ? WHERE id = ?");
            $ok = $stmt->execute([$fullname, $email, $permissions !== null ? json_encode($permissions) : $user['permissions'], $new_hashed, $target_id]);
        } else {
            $stmt = $conn->prepare("UPDATE sub_admins SET fullname = ?, email = ?, permissions = ? WHERE id = ?");
            $ok = $stmt->execute([$fullname, $email, $permissions !== null ? json_encode($permissions) : $user['permissions'], $target_id]);
        }

        if ($ok) {
            if ($changePassword) {
                $_SESSION['success'] = 'Password changed successfully.';
            } else {
                $_SESSION['success'] = 'Sub-admin updated successfully.';
            }
            header('Location: manage_subadmins.php');
            exit();
        } else {
            $_SESSION['error'] = 'No changes were saved.';
            header('Location: manage_subadmins.php');
            exit();
        }
    } else {
        // Sub-admin editing their own profile: require current password to change password, only fullname and password allowed
        if ($current_password !== '' || $new_password !== '' || $confirm_password !== '') {
            // Current password required
            if ($current_password === '') {
                $_SESSION['error'] = 'Current password is required to change your password.';
                header('Location: subadmin_dashboard.php');
                exit();
            }

            // Verify current password
            if (!password_verify($current_password, $user['password'])) {
                $_SESSION['error'] = 'Current password is incorrect.';
                header('Location: subadmin_dashboard.php');
                exit();
            }

            // Validate new password fields
            if ($new_password === '' || $confirm_password === '') {
                $_SESSION['error'] = 'Please provide the new password and confirmation.';
                header('Location: subadmin_dashboard.php');
                exit();
            }

            if ($new_password !== $confirm_password) {
                $_SESSION['error'] = 'New passwords do not match.';
                header('Location: subadmin_dashboard.php');
                exit();
            }

            if (strlen($new_password) < 8) {
                $_SESSION['error'] = 'New password must be at least 8 characters long.';
                header('Location: subadmin_dashboard.php');
                exit();
            }

            $changePassword = true;
            $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
        }

        // Perform update for self
        if ($changePassword) {
            $stmt = $conn->prepare("UPDATE sub_admins SET fullname = ?, password = ? WHERE id = ?");
            $ok = $stmt->execute([$fullname, $new_hashed, $target_id]);
        } else {
            $stmt = $conn->prepare("UPDATE sub_admins SET fullname = ? WHERE id = ?");
            $ok = $stmt->execute([$fullname, $target_id]);
        }

        if ($ok) {
            // Refresh session fullname from DB if this is the logged-in sub-admin
            if (isset($_SESSION['subadmin_id']) && $_SESSION['subadmin_id'] == $target_id) {
                $stmt = $conn->prepare("SELECT fullname FROM sub_admins WHERE id = ?");
                $stmt->execute([$target_id]);
                $updated = $stmt->fetch(PDO::FETCH_ASSOC);
                $_SESSION['fullname'] = $updated['fullname'] ?? $fullname;
            }
            if ($changePassword) {
                $_SESSION['success'] = 'Password changed successfully.';
            } else {
                $_SESSION['success'] = 'Profile updated successfully.';
            }
            header('Location: subadmin_dashboard.php');
            exit();
        } else {
            $_SESSION['error'] = 'No changes were saved.';
            header('Location: subadmin_dashboard.php');
            exit();
        }
    }
} catch (PDOException $e) {
    error_log('update_subadmin.php error: ' . $e->getMessage());
    $_SESSION['error'] = 'Failed to update profile: ' . $e->getMessage();
    header('Location: ' . ($is_admin ? 'manage_subadmins.php' : 'subadmin_dashboard.php'));
    exit();
}
