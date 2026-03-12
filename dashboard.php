<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$role = $_SESSION['role'];
$module = isset($_GET['module']) ? $_GET['module'] : 'home';

include 'header.php'; 
?>

<!-- Module Router -->
<?php
switch ($module) {
    case 'home':
        include 'modules/home.php';
        break;
    case 'users':
        if ($role === 'Admin') {
            include 'modules/users_manage.php';
        } else {
            echo '<div class="alert alert-danger fw-bold"><i class="fa-solid fa-ban me-2"></i>Access Denied.</div>';
        }
        break;
    case 'departments':
        if (in_array($role, ['Admin', 'Manager'])) {
            include 'modules/departments_manage.php';
        } else {
            echo '<div class="alert alert-danger fw-bold"><i class="fa-solid fa-ban me-2"></i>Access Denied.</div>';
        }
        break;
    case 'patients':
        if (in_array($role, ['Manager', 'Doctor'])) {
            include 'modules/patient_records.php';
        } else {
            echo '<div class="alert alert-danger fw-bold"><i class="fa-solid fa-ban me-2"></i>Access Denied.</div>';
        }
        break;
    case 'lab':
        if ($role === 'Lab_Manager') {
            include 'modules/lab_processing.php';
        } else {
            echo '<div class="alert alert-danger fw-bold"><i class="fa-solid fa-ban me-2"></i>Access Denied.</div>';
        }
        break;
    default:
        include 'modules/home.php';
        break;
}
?>

<?php include 'footer.php'; ?>
