<?php
// Admin Dashboard Module
// Expects db_connect.php and session variables to be available

// Add a quick check
if ($_SESSION['role'] !== 'Admin') {
    die("Access Denied");
}

// Fetch Users
$users_query = $conn->query("SELECT * FROM users ORDER BY user_id DESC");

// Fetch Departments
$dept_query = $conn->query("SELECT * FROM departments ORDER BY department_name ASC");

?>

<div class="row">
    <!-- User Management Card -->
    <div class="col-lg-7 mb-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header card-header-brand d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-people-fill me-2"></i>User Management</h5>
                <button class="btn btn-sm btn-accent fw-bold rounded-pill shadow-sm">
                    <i class="bi bi-person-plus-fill me-1"></i> Add User
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0 align-middle">
                        <thead class="table-light text-secondary">
                            <tr>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($users_query->num_rows > 0): ?>
                                <?php while ($u = $users_query->fetch_assoc()): ?>
                                <tr>
                                    <td class="fw-bold"><?php echo htmlspecialchars($u['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($u['role']); ?></span></td>
                                    <td>
                                        <?php if ($u['status'] == 'Active'): ?>
                                            <span class="badge bg-success rounded-pill px-3">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger rounded-pill px-3">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-brand"><i class="bi bi-pencil-square"></i></button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center py-3 text-muted">No users found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Department Setup Card -->
    <div class="col-lg-5 mb-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header card-header-brand d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-building-fill me-2"></i>Departments</h5>
                <button class="btn btn-sm btn-accent fw-bold rounded-pill shadow-sm">
                    <i class="bi bi-plus-circle-fill me-1"></i> Add Dept
                </button>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php if ($dept_query->num_rows > 0): ?>
                        <?php while ($d = $dept_query->fetch_assoc()): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                                <div>
                                    <strong class="d-block text-brand"><?php echo htmlspecialchars($d['department_name']); ?></strong>
                                    <small class="text-muted"><i class="bi bi-door-open-fill me-1"></i><?php echo $d['total_rooms']; ?> Rooms</small>
                                </div>
                                <span class="badge bg-light text-dark border">
                                    Mgr ID: <?php echo $d['manager_doctor_id'] ? $d['manager_doctor_id'] : 'None'; ?>
                                </span>
                            </li>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <li class="list-group-item text-center py-4 text-muted">No departments created yet.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
