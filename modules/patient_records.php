<?php
if (!in_array($_SESSION['role'], ['Manager', 'Doctor'])) die("Access Denied");
$is_doctor = ($_SESSION['role'] === 'Doctor');

// Fetch doctor_id for current user if role=Doctor
$current_doctor_id = null;
if ($is_doctor) {
    $d_stmt = $conn->prepare("SELECT doctor_id FROM doctors WHERE user_id = ?");
    $d_stmt->bind_param("i", $_SESSION['user_id']);
    $d_stmt->execute();
    $d_res = $d_stmt->get_result();
    if ($d_row = $d_res->fetch_assoc()) $current_doctor_id = $d_row['doctor_id'];
    $d_stmt->close();
}

// POST Handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_patient' && $is_doctor) {
        $ssn  = trim($_POST['ssn']);
        $name = trim($_POST['names']);
        $sex  = $_POST['sex'];
        $dob  = $_POST['dob'] ?: null;
        $stmt = $conn->prepare("INSERT INTO patients (ssn, names, sex, date_of_birth) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $ssn, $name, $sex, $dob);
        $stmt->execute(); $stmt->close();
    }
    if ($_POST['action'] === 'delete_patient' && $is_doctor) {
        $pid  = (int)$_POST['patient_id'];
        $stmt = $conn->prepare("DELETE FROM patients WHERE patient_id = ?");
        $stmt->bind_param("i", $pid);
        $stmt->execute(); $stmt->close();
    }
    if ($_POST['action'] === 'order_test' && $is_doctor && $current_doctor_id) {
        $patient_id = (int)$_POST['patient_id'];
        $test_code  = trim($_POST['test_code']);
        $notes      = trim($_POST['notes']);
        $stmt = $conn->prepare("INSERT INTO patient_lab_records (patient_id, test_code, doctor_id, notes) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $patient_id, $test_code, $current_doctor_id, $notes);
        $stmt->execute(); $stmt->close();
    }
    header("Location: dashboard.php?module=patients"); exit();
}

// Fetch data
$patients    = $conn->query("SELECT * FROM patients ORDER BY names ASC");
$test_catalog = $conn->query("SELECT test_code, description, cost FROM lab_test_catalog ORDER BY description ASC");
$patients_dd  = $conn->query("SELECT patient_id, names, ssn FROM patients ORDER BY names ASC");
?>

<div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
    <h3 class="mb-0 text-navy"><i class="fa-solid fa-hospital-user me-2"></i>Patient Records</h3>
    <?php if ($is_doctor): ?>
    <div>
        <button class="btn btn-primary btn-sm fw-bold me-2" data-bs-toggle="modal" data-bs-target="#addPatientModal">
            <i class="fa-solid fa-user-plus me-1"></i> Register Patient
        </button>
        <button class="btn btn-sm fw-bold btn-outline-warning text-dark" data-bs-toggle="modal" data-bs-target="#orderTestModal">
            <i class="fa-solid fa-flask me-1"></i> Order Lab Test
        </button>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-sm dataTable w-100">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>SSN</th>
                        <th>Sex</th>
                        <th>Date of Birth</th>
                        <?php if ($is_doctor): ?><th class="text-end">Actions</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($patients && $patients->num_rows > 0): while ($p = $patients->fetch_assoc()): ?>
                    <tr>
                        <td class="text-muted">#<?php echo $p['patient_id']; ?></td>
                        <td class="fw-bold"><?php echo htmlspecialchars($p['names']); ?></td>
                        <td><code><?php echo htmlspecialchars($p['ssn']); ?></code></td>
                        <td>
                            <?php if ($p['sex'] === 'Male'): ?>
                                <span class="badge badge-primary fw-normal"><i class="fa-solid fa-mars me-1"></i>Male</span>
                            <?php else: ?>
                                <span class="badge" style="background-color: #9B59B6;"><i class="fa-solid fa-venus me-1"></i>Female</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $p['date_of_birth'] ? htmlspecialchars($p['date_of_birth']) : '<span class="text-muted">—</span>'; ?></td>
                        <?php if ($is_doctor): ?>
                        <td class="text-end">
                            <form action="dashboard.php?module=patients" method="POST" class="d-inline" onsubmit="return confirm('Delete this patient record?');">
                                <input type="hidden" name="action" value="delete_patient">
                                <input type="hidden" name="patient_id" value="<?php echo $p['patient_id']; ?>">
                                <button class="btn btn-action btn-outline-danger"><i class="fa-solid fa-trash-can"></i></button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="6" class="text-center py-3 text-muted">No patient records found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($is_doctor): ?>
<!-- Add Patient Modal -->
<div class="modal fade" id="addPatientModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title text-navy"><i class="fa-solid fa-user-plus me-2"></i>Register New Patient</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="dashboard.php?module=patients" method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="add_patient">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Full Name</label>
                        <input type="text" name="names" class="form-control form-control-sm border-secondary" required>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label fw-bold small text-muted">SSN (Unique ID)</label>
                            <input type="text" name="ssn" class="form-control form-control-sm border-secondary" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label fw-bold small text-muted">Sex</label>
                            <select name="sex" class="form-select form-select-sm border-secondary" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Date of Birth</label>
                        <input type="date" name="dob" class="form-control form-control-sm border-secondary">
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

<!-- Order Lab Test Modal -->
<div class="modal fade" id="orderTestModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title text-navy"><i class="fa-solid fa-flask me-2"></i>Order Lab Test</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="dashboard.php?module=patients" method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="order_test">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Select Patient</label>
                        <select name="patient_id" class="form-select form-select-sm border-secondary" required>
                            <option value="">-- Choose Patient --</option>
                            <?php if ($patients_dd && $patients_dd->num_rows > 0): while ($pd = $patients_dd->fetch_assoc()): ?>
                                <option value="<?php echo $pd['patient_id']; ?>">
                                    <?php echo htmlspecialchars($pd['names']); ?> (<?php echo htmlspecialchars($pd['ssn']); ?>)
                                </option>
                            <?php endwhile; endif; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Select Test</label>
                        <select name="test_code" class="form-select form-select-sm border-secondary" required>
                            <option value="">-- Choose Test --</option>
                            <?php if ($test_catalog && $test_catalog->num_rows > 0): while ($tc = $test_catalog->fetch_assoc()): ?>
                                <option value="<?php echo $tc['test_code']; ?>">
                                    [<?php echo htmlspecialchars($tc['test_code']); ?>] <?php echo htmlspecialchars($tc['description']); ?> — $<?php echo number_format($tc['cost'], 2); ?>
                                </option>
                            <?php endwhile; endif; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Clinical Notes (Optional)</label>
                        <textarea name="notes" class="form-control form-control-sm border-secondary" rows="3" placeholder="Relevant notes for lab technician..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold"><i class="fa-solid fa-paper-plane me-1"></i> Submit Order</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
