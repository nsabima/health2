<?php
include 'db_connect.php';
// Start session here since header.php might not be included immediately or we redirect
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {
        // Plain-text validation as per requirements (for now)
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
                $error_msg = "Your account is marked as Inactive. Contact Administrator.";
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

<div class="row justify-content-center mt-5">
    <div class="col-md-5">
        <div class="card shadow border-0 rounded-3">
            <div class="card-header card-header-brand text-center py-3 rounded-top">
                <i class="bi bi-box-arrow-in-right fs-1"></i>
                <h4 class="mb-0 fw-bold">Staff Login</h4>
            </div>
            <div class="card-body p-4 bg-white">

                <?php if(!empty($error_msg)): ?>
                    <div class="alert alert-warning fw-bold text-center border-warning">
                        <i class="bi bi-exclamation-triangle-fill text-accent me-2"></i>
                        <?php echo $error_msg; ?>
                    </div>
                <?php endif; ?>

                <form action="login.php" method="POST">
                    <div class="mb-3">
                        <label for="username" class="form-label fw-bold text-secondary">Username</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-brand border-end-0">
                                <i class="bi bi-person-fill"></i>
                            </span>
                            <input type="text" name="username" class="form-control border-start-0 ps-0" id="username" required autofocus>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label fw-bold text-secondary">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-brand border-end-0">
                                <i class="bi bi-key-fill"></i>
                            </span>
                            <input type="password" name="password" class="form-control border-start-0 ps-0" id="password" required>
                        </div>
                    </div>
                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-brand btn-lg fw-bold shadow-sm">
                            Login <i class="bi bi-arrow-right-circle ms-2"></i>
                        </button>
                    </div>
                </form>
                
            </div>
        </div>
    </div>
</div>

<!-- Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

<?php include 'footer.php'; ?>
