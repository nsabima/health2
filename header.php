<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthTech - Hospital Management System</title>
    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DataTables Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css">
    
    <style>
        /* 60-30-10 Color Rule and Design System */
        :root {
            /* 60% Surfaces */
            --bg-surface: #F8F9FA;
            --bg-card: #FFFFFF;
            /* 30% Corporate/Secondary */
            --color-navy: #2C3E50;
            --color-primary: #3498DB;
            --color-primary-hover: #2980B9;
            /* 10% Accents */
            --color-danger: #E74C3C;
            --color-warning: #F1C40F;
            --color-success: #27AE60;
            /* Text */
            --text-dark: #212529;
            --text-muted: #6C757D;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-surface);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            font-size: 0.9rem; /* Small but legible */
        }

        a { text-decoration: none; }
        
        /* Weights for hierarchy instead of big sizes */
        h1, h2, h3, h4, h5, h6 {
            font-weight: 700;
            color: var(--color-navy);
            margin-bottom: 1rem;
        }

        /* Buttons */
        .btn-primary {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
        }
        .btn-primary:hover {
            background-color: var(--color-primary-hover);
            border-color: var(--color-primary-hover);
        }
        .btn-danger { background-color: var(--color-danger); border-color: var(--color-danger); }
        .btn-warning { background-color: var(--color-warning); border-color: var(--color-warning); color: #000; }
        .btn-success { background-color: var(--color-success); border-color: var(--color-success); }
        
        /* Badges */
        .badge-warning { background-color: var(--color-warning); color: #000; }
        .badge-success { background-color: var(--color-success); }
        .badge-danger { background-color: var(--color-danger); }
        .badge-primary { background-color: var(--color-primary); }

        /* Cards */
        .card {
            background-color: var(--bg-card);
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); /* Subtle shadow */
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        
        .card-header {
            background-color: transparent;
            border-bottom: 1px solid #E9ECEF;
            padding: 1.25rem 1.5rem;
            font-weight: 600;
            color: var(--color-navy);
        }

        /* Layout styles */
        #wrapper {
            display: flex;
            width: 100%;
            align-items: stretch;
            min-height: 100vh;
        }

        #sidebar {
            min-width: 250px;
            max-width: 250px;
            background-color: var(--color-navy);
            color: #fff;
            transition: all 0.3s;
            display: flex;
            flex-direction: column;
        }

        #sidebar .sidebar-header {
            padding: 20px;
            background: rgba(0,0,0,0.1);
            font-weight: 700;
            font-size: 1.1rem;
            letter-spacing: 0.5px;
        }

        #sidebar ul.components {
            padding: 20px 0;
            flex: 1;
        }

        #sidebar ul li a {
            padding: 12px 20px;
            font-size: 0.95rem;
            display: block;
            color: rgba(255,255,255,0.8);
            font-weight: 500;
            transition: 0.2s;
        }

        #sidebar ul li a:hover {
            color: #fff;
            background: rgba(255,255,255,0.05);
            border-left: 3px solid var(--color-primary);
        }
        
        #sidebar ul li a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        #content {
            width: 100%;
            min-height: 100vh;
            transition: all 0.3s;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            background-color: var(--bg-card);
            padding: 15px 25px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.02);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .main-container {
            padding: 25px;
            flex: 1;
        }
        
        /* Table Styles */
        .table {
            font-size: 0.85rem;
        }
        .table thead th {
            border-bottom: 2px solid #DEE2E6;
            color: var(--text-muted);
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
        }
        table.dataTable.table-sm>thead>tr>th {
            padding-right: 20px;
        }
        
        /* Action Buttons in tables */
        .btn-action {
            padding: 0.2rem 0.4rem;
            font-size: 0.8rem;
            margin-right: 0.2rem;
            border-radius: 4px;
        }
    </style>
</head>
<body>

<?php if (isset($_SESSION['user_id'])): ?>
    <div id="wrapper">
        <!-- Sidebar Navigation -->
        <nav id="sidebar">
            <div class="sidebar-header">
                <i class="fa-solid fa-staff-snake me-2"></i> HealthTech
            </div>

            <ul class="list-unstyled components">
                <li>
                    <a href="dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
                </li>
                
                <?php if ($_SESSION['role'] === 'Admin'): ?>
                <li>
                    <a href="dashboard.php?module=users"><i class="fa-solid fa-users-gear"></i> Manage Users</a>
                </li>
                <?php endif; ?>
                
                <?php if (in_array($_SESSION['role'], ['Admin', 'Manager'])): ?>
                <li>
                    <a href="dashboard.php?module=departments"><i class="fa-solid fa-building-user"></i> Depts & Doctors</a>
                </li>
                <?php endif; ?>

                <?php if (in_array($_SESSION['role'], ['Manager', 'Doctor'])): ?>
                <li>
                    <a href="dashboard.php?module=patients"><i class="fa-solid fa-hospital-user"></i> Patient Records</a>
                </li>
                <?php endif; ?>

                <?php if ($_SESSION['role'] === 'Lab_Manager'): ?>
                <li>
                    <a href="dashboard.php?module=lab"><i class="fa-solid fa-flask-vial"></i> Lab Processing</a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>

        <!-- Page Content Wrapper -->
        <div id="content">
            <!-- Topbar -->
            <div class="topbar">
                <div class="fw-bold fs-5 text-navy">
                    <!-- Title injected specifically by pages if needed -->
                </div>
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-dark text-decoration-none dropdown-toggle" id="dropdownUser" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="me-2 text-end">
                            <span class="d-block fw-bold" style="font-size: 0.85rem; line-height: 1.2;"><?php echo htmlspecialchars($_SESSION['full_name'] ?? ''); ?></span>
                            <span class="text-muted" style="font-size: 0.75rem;"><?php echo htmlspecialchars($_SESSION['role'] ?? ''); ?></span>
                        </div>
                        <i class="fa-solid fa-circle-user fs-3 text-secondary"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2" aria-labelledby="dropdownUser">
                        <li><a class="dropdown-item py-2 text-danger fw-bold" href="logout.php"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i> Sign out</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="main-container">
<?php endif; ?>
