<?php
session_start();
include 'db_connect.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {
        // Plain-text validation as per requirements
        $sql = "SELECT user_id, username, full_name, role, status FROM users WHERE username = ? AND password = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $username, $password);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            if ($user['status'] == 'Active') {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                
                header("Location: dashboard.php");
                exit();
            } else {
                $error_msg = "Your account is marked as Inactive. Contact SuperAdmin.";
            }
        } else {
            $error_msg = "Invalid username or password.";
        }
        $stmt->close();
    } else {
        $error_msg = "Please enter both username and password.";
    }
}
?>

<?php include 'header.php'; ?>

<div class="container d-flex flex-column justify-content-center align-items-center" style="min-height: 80vh;">
    
    <div class="text-center mb-4">
        <i class="fa-solid fa-staff-snake text-primary" style="font-size: 2.5rem; color: var(--color-primary) !important;"></i>
        <h4 class="mt-3 text-navy fw-bold" style="color: var(--color-navy);">HealthTech Professional</h4>
        <p class="text-muted" style="font-size: 0.9rem;">Enterprise System Login</p>
    </div>

    <div class="card shadow" style="width: 100%; max-width: 400px; border-top: 4px solid var(--color-primary);">
        <div class="card-body p-4 p-md-5">
            <h5 class="fw-bold text-dark mb-4 text-center">Sign In</h5>
            
            <?php if(!empty($error_msg)): ?>
                <div class="alert alert-danger py-2 px-3 fw-bold" style="font-size: 0.85rem; border-left: 4px solid var(--color-danger);">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> <?php echo $error_msg; ?>
                </div>
            <?php endif; ?>

            <form action="index.php" method="POST">
                <div class="mb-3">
                    <label for="username" class="form-label fw-bold text-navy" style="font-size: 0.85rem;">Username</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0">
                            <i class="fa-solid fa-user"></i>
                        </span>
                        <input type="text" name="username" class="form-control border-start-0 ps-0" id="username" required autofocus placeholder="Enter your username">
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="password" class="form-label fw-bold text-navy" style="font-size: 0.85rem;">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                        <input type="password" name="password" class="form-control border-start-0 ps-0" id="password" required placeholder="Enter your password">
                    </div>
                </div>
                
                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-primary py-2 fw-bold shadow-sm">
                        <i class="fa-solid fa-right-to-bracket me-2"></i> Authenticate
                    </button>
                </div>
            </form>
            
            <div class="text-center mt-4">
                <small class="text-muted"><i class="fa-solid fa-circle-info me-1"></i> Unauthorized access is strictly prohibited.</small>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
