<?php
if ($_SESSION['role'] !== 'Admin') die("Access Denied");

// Handle Add/Edit User form submissions (Basic mock logic for now)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    // Logic goes here. For simplicity, we just reload to show the form was submitted.
    // In a full implementation, prepare statements would INSERT/UPDATE here.
    if ($_POST['action'] == 'add_user') {
        $username = $_POST['username'];
        $full_name = $_POST['full_name'];
        $role = $_POST['new_role'];
        $password = $_POST['password']; // Plain text as per specs
        
        $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $username, $password, $full_name, $role);
        $stmt->execute();
        $stmt->close();
    }
    // Delete action mapping
    if ($_POST['action'] == 'delete_user') {
        $uid = (int)$_POST['user_id'];
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        $stmt->close();
    }
}

// Fetch Users
$users_query = $conn->query("SELECT * FROM users ORDER BY user_id DESC");
?>

<div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
    <h3 class="mb-0 text-navy"><i class="fa-solid fa-users-gear me-2"></i>User Management</h3>
    <button class="btn btn-primary fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="fa-solid fa-user-plus me-1"></i> Add User
    </button>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-sm dataTable w-100">
                <thead>
                    <tr>
                        <th width="5%">ID</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th width="15%" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users_query && $users_query->num_rows > 0): ?>
                        <?php while ($u = $users_query->fetch_assoc()): ?>
                        <tr>
                            <td class="text-muted">#<?php echo $u['user_id']; ?></td>
                            <td class="fw-bold"><?php echo htmlspecialchars($u['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($u['username']); ?></td>
                            <td><span class="badge badge-primary fw-normal"><?php echo htmlspecialchars($u['role']); ?></span></td>
                            <td>
                                <?php if ($u['status'] == 'Active'): ?>
                                    <span class="badge badge-success px-2 py-1"><i class="fa-solid fa-circle-check me-1"></i>Active</span>
                                <?php else: ?>
                                    <span class="badge badge-danger px-2 py-1">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-action btn-outline-secondary" title="View Details"><i class="fa-solid fa-eye"></i></button>
                                <button class="btn btn-action btn-outline-primary" title="Edit User"><i class="fa-solid fa-pen-to-square"></i></button>
                                <form action="dashboard.php?module=users" method="POST" class="d-inline" onsubmit="return confirm('WARNING: Are you sure you want to delete this user? This action cannot be undone.');">
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="user_id" value="<?php echo $u['user_id']; ?>">
                                    <button type="submit" class="btn btn-action btn-outline-danger" title="Delete User"><i class="fa-solid fa-trash-can"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title text-navy" id="addUserModalLabel"><i class="fa-solid fa-user-plus me-2"></i>Create New User Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="dashboard.php?module=users" method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="add_user">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Full Name</label>
                        <input type="text" name="full_name" class="form-control form-control-sm border-secondary" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small text-muted">Username</label>
                            <input type="text" name="username" class="form-control form-control-sm border-secondary" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small text-muted">Initial Password</label>
                            <input type="password" name="password" class="form-control form-control-sm border-secondary" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">System Role</label>
                        <select name="new_role" class="form-select form-select-sm border-secondary" required>
                            <option value="">-- Select Role --</option>
                            <option value="Admin">System Administrator</option>
                            <option value="Manager">Hospital Manager</option>
                            <option value="Doctor">Medical Doctor</option>
                            <option value="Lab_Manager">Lab Manager</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary fw-bold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold"><i class="fa-solid fa-save me-1"></i> Save User</button>
                </div>
            </form>
        </div>
    </div>
</div>
