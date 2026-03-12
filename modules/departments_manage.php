<?php
if (!in_array($_SESSION['role'], ['Admin', 'Manager'])) die("Access Denied");
$is_admin = ($_SESSION['role'] === 'Admin');

// POST Handlers
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'add_dept' && $is_admin) {
        $name  = trim($_POST['department_name']);
        $rooms = (int)$_POST['total_rooms'];
        $stmt  = $conn->prepare("INSERT INTO departments (department_name, total_rooms) VALUES (?, ?)");
        $stmt->bind_param("si", $name, $rooms);
        $stmt->execute(); $stmt->close();
    }
    if ($_POST['action'] == 'delete_dept' && $is_admin) {
        $did  = (int)$_POST['dept_id'];
        $stmt = $conn->prepare("DELETE FROM departments WHERE department_id = ?");
        $stmt->bind_param("i", $did);
        $stmt->execute(); $stmt->close();
    }
    if ($_POST['action'] == 'add_doctor') {
        $user_id        = (int)$_POST['user_id'];
        $specialty      = trim($_POST['specialty']);
        $office         = trim($_POST['office']);
        $phone          = trim($_POST['phone']);
        $department_id  = (int)$_POST['department_id'];
        $start_date     = $_POST['start_date'];
        $stmt = $conn->prepare("INSERT INTO doctors (user_id, specialty, office, phone, department_id, start_date) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $user_id, $specialty, $office, $phone, $department_id, $start_date);
        $stmt->execute(); $stmt->close();
    }
    if ($_POST['action'] == 'delete_doctor' && $is_admin) {
        $did  = (int)$_POST['doctor_id'];
        $stmt = $conn->prepare("DELETE FROM doctors WHERE doctor_id = ?");
        $stmt->bind_param("i", $did);
        $stmt->execute(); $stmt->close();
    }
    header("Location: dashboard.php?module=departments"); exit();
}

// Fetch Data
$depts  = $conn->query("SELECT d.*, doc.doctor_id AS mgr_doc_id, u.full_name AS manager_name FROM departments d LEFT JOIN doctors doc ON d.manager_doctor_id = doc.doctor_id LEFT JOIN users u ON doc.user_id = u.user_id ORDER BY d.department_name");
$doctors = $conn->query("SELECT doc.doctor_id, doc.specialty, doc.office, doc.phone, doc.start_date, u.full_name, dep.department_name FROM doctors doc JOIN users u ON doc.user_id = u.user_id JOIN departments dep ON doc.department_id = dep.department_id ORDER BY u.full_name");
// Users eligible to become doctors (no existing doctor record)
$eligible_users = $conn->query("SELECT u.user_id, u.full_name FROM users u WHERE u.role='Doctor' AND u.user_id NOT IN (SELECT user_id FROM doctors) AND u.status='Active'");
$depts_dd = $conn->query("SELECT department_id, department_name FROM departments ORDER BY department_name");
?>

<!-- Tabs -->
<div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
    <h3 class="mb-0 text-navy"><i class="fa-solid fa-building-user me-2"></i>Departments &amp; Doctors</h3>
</div>

<ul class="nav nav-tabs mb-4" id="deptTab">
    <li class="nav-item"><a class="nav-link active fw-bold" data-bs-toggle="tab" href="#tabDepts"><i class="fa-solid fa-building me-1"></i> Departments</a></li>
    <li class="nav-item"><a class="nav-link fw-bold" data-bs-toggle="tab" href="#tabDoctors"><i class="fa-solid fa-user-doctor me-1"></i> Doctors</a></li>
</ul>

<div class="tab-content">

    <!-- Departments Tab -->
    <div class="tab-pane fade show active" id="tabDepts">
        <?php if ($is_admin): ?>
        <div class="text-end mb-3">
            <button class="btn btn-primary btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#addDeptModal">
                <i class="fa-solid fa-plus me-1"></i> Add Department
            </button>
        </div>
        <?php endif; ?>
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-sm dataTable w-100">
                        <thead>
                            <tr>
                                <th>Department</th>
                                <th>Rooms</th>
                                <th>Manager</th>
                                <?php if ($is_admin): ?><th class="text-end">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($depts && $depts->num_rows > 0): while ($d = $depts->fetch_assoc()): ?>
                            <tr>
                                <td class="fw-bold"><?php echo htmlspecialchars($d['department_name']); ?></td>
                                <td><span class="badge badge-primary"><?php echo $d['total_rooms']; ?></span></td>
                                <td><?php echo $d['manager_name'] ? htmlspecialchars($d['manager_name']) : '<span class="text-muted small">Unassigned</span>'; ?></td>
                                <?php if ($is_admin): ?>
                                <td class="text-end">
                                    <form action="dashboard.php?module=departments" method="POST" class="d-inline" onsubmit="return confirm('Delete this department?');">
                                        <input type="hidden" name="action" value="delete_dept">
                                        <input type="hidden" name="dept_id" value="<?php echo $d['department_id']; ?>">
                                        <button type="submit" class="btn btn-action btn-outline-danger"><i class="fa-solid fa-trash-can"></i></button>
                                    </form>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">No departments found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Doctors Tab -->
    <div class="tab-pane fade" id="tabDoctors">
        <div class="text-end mb-3">
            <button class="btn btn-primary btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#addDoctorModal">
                <i class="fa-solid fa-user-plus me-1"></i> Register Doctor
            </button>
        </div>
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-sm dataTable w-100">
                        <thead>
                            <tr>
                                <th>Full Name</th>
                                <th>Specialty</th>
                                <th>Department</th>
                                <th>Office</th>
                                <th>Phone</th>
                                <th>Start Date</th>
                                <?php if ($is_admin): ?><th class="text-end">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($doctors && $doctors->num_rows > 0): while ($doc = $doctors->fetch_assoc()): ?>
                            <tr>
                                <td class="fw-bold"><?php echo htmlspecialchars($doc['full_name']); ?></td>
                                <td><span class="badge badge-primary fw-normal"><?php echo htmlspecialchars($doc['specialty']); ?></span></td>
                                <td><?php echo htmlspecialchars($doc['department_name']); ?></td>
                                <td><?php echo htmlspecialchars($doc['office'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($doc['phone'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($doc['start_date']); ?></td>
                                <?php if ($is_admin): ?>
                                <td class="text-end">
                                    <form action="dashboard.php?module=departments" method="POST" class="d-inline" onsubmit="return confirm('Remove this doctor record?');">
                                        <input type="hidden" name="action" value="delete_doctor">
                                        <input type="hidden" name="doctor_id" value="<?php echo $doc['doctor_id']; ?>">
                                        <button type="submit" class="btn btn-action btn-outline-danger"><i class="fa-solid fa-trash-can"></i></button>
                                    </form>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="7" class="text-center text-muted py-3">No doctors registered yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Department Modal -->
<?php if ($is_admin): ?>
<div class="modal fade" id="addDeptModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title text-navy"><i class="fa-solid fa-building-circle-plus me-2"></i>Add Department</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="dashboard.php?module=departments" method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="add_dept">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Department Name</label>
                        <input type="text" name="department_name" class="form-control form-control-sm border-secondary" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Total Rooms</label>
                        <input type="number" name="total_rooms" min="1" class="form-control form-control-sm border-secondary" required>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold"><i class="fa-solid fa-save me-1"></i> Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Add Doctor Modal -->
<div class="modal fade" id="addDoctorModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title text-navy"><i class="fa-solid fa-user-doctor me-2"></i>Register Doctor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="dashboard.php?module=departments" method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="add_doctor">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Link to User Account</label>
                        <select name="user_id" class="form-select form-select-sm border-secondary" required>
                            <option value="">-- Select Doctor User --</option>
                            <?php if ($eligible_users && $eligible_users->num_rows > 0): while ($eu = $eligible_users->fetch_assoc()): ?>
                                <option value="<?php echo $eu['user_id']; ?>"><?php echo htmlspecialchars($eu['full_name']); ?></option>
                            <?php endwhile; else: ?>
                                <option disabled>No eligible users found</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label fw-bold small text-muted">Specialty</label>
                            <input type="text" name="specialty" class="form-control form-control-sm border-secondary" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label fw-bold small text-muted">Office</label>
                            <input type="text" name="office" class="form-control form-control-sm border-secondary">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label fw-bold small text-muted">Phone</label>
                            <input type="text" name="phone" class="form-control form-control-sm border-secondary">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label fw-bold small text-muted">Start Date</label>
                            <input type="date" name="start_date" class="form-control form-control-sm border-secondary" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Department</label>
                        <select name="department_id" class="form-select form-select-sm border-secondary" required>
                            <option value="">-- Select Department --</option>
                            <?php if ($depts_dd && $depts_dd->num_rows > 0): while ($dd = $depts_dd->fetch_assoc()): ?>
                                <option value="<?php echo $dd['department_id']; ?>"><?php echo htmlspecialchars($dd['department_name']); ?></option>
                            <?php endwhile; endif; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold"><i class="fa-solid fa-save me-1"></i> Register</button>
                </div>
            </form>
        </div>
    </div>
</div>
