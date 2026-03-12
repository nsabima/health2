<?php
// Doctor Dashboard Module
if ($_SESSION['role'] !== 'Doctor') {
    die("Access Denied");
}

$user_id = $_SESSION['user_id'];

// Get Doctor ID
$stmt = $conn->prepare("SELECT doctor_id FROM doctors WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
$doc = $res->fetch_assoc();
$doctor_id = $doc['doctor_id'];
$stmt->close();

// Fetch Patients
$patients_query = $conn->query("SELECT * FROM patients ORDER BY names ASC");

// Fetch Lab Test Catalog
$catalog_query = $conn->query("SELECT * FROM lab_test_catalog ORDER BY description ASC");

// Fetch Recent Records for this Doctor
$records_stmt = $conn->prepare("
    SELECT p.names, p.ssn, l.description, r.test_date, r.result, r.notes 
    FROM patient_lab_records r
    JOIN patients p ON r.patient_id = p.patient_id
    JOIN lab_test_catalog l ON r.test_code = l.test_code
    WHERE r.doctor_id = ?
    ORDER BY r.test_date DESC LIMIT 10
");
$records_stmt->bind_param("i", $doctor_id);
$records_stmt->execute();
$records_query = $records_stmt->get_result();
$records_stmt->close();

// Handle Form Submission for new Order
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'order_test') {
    $patient_id = $_POST['patient_id'];
    $test_code = $_POST['test_code'];
    $notes = trim($_POST['notes']);
    
    $insert = $conn->prepare("INSERT INTO patient_lab_records (patient_id, test_code, doctor_id, notes, result) VALUES (?, ?, ?, ?, 'Pending')");
    $insert->bind_param("isis", $patient_id, $test_code, $doctor_id, $notes);
    if($insert->execute()) {
        echo "<script>alert('Lab Test Ordered Successfully!'); window.location.href='dashboard.php';</script>";
        exit();
    }
    $insert->close();
}
?>

<div class="row">
    <!-- Order Lab Test -->
    <div class="col-lg-4 mb-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-accent text-dark fw-bold d-flex align-items-center">
                <i class="bi bi-file-medical-fill me-2 fs-5"></i>
                <h5 class="mb-0">Order Lab Test</h5>
            </div>
            <div class="card-body p-4 bg-white border border-accent rounded-bottom">
                <form action="dashboard.php" method="POST">
                    <input type="hidden" name="action" value="order_test">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold text-secondary">Select Patient</label>
                        <select name="patient_id" class="form-select border-brand shadow-sm" required>
                            <option value="">-- Choose Patient --</option>
                            <?php while ($p = $patients_query->fetch_assoc()): ?>
                                <option value="<?php echo $p['patient_id']; ?>"><?php echo htmlspecialchars($p['names']) . ' (' . htmlspecialchars($p['ssn']) . ')'; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-secondary">Select Lab Test</label>
                        <select name="test_code" class="form-select border-brand shadow-sm" required>
                            <option value="">-- Choose Test --</option>
                            <?php while ($c = $catalog_query->fetch_assoc()): ?>
                                <option value="<?php echo $c['test_code']; ?>"><?php echo htmlspecialchars($c['description']); ?> - $<?php echo $c['cost']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-secondary">Clinical Notes</label>
                        <textarea name="notes" class="form-control border-brand shadow-sm" rows="3" placeholder="Add any relevant notes for the lab technician..."></textarea>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-brand fw-bold shadow-sm">
                            <i class="bi bi-send-fill me-2"></i> Submit Order
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Recent Patients & Results -->
    <div class="col-lg-8 mb-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header card-header-brand d-flex align-items-center">
                <i class="bi bi-clock-history me-2"></i>
                <h5 class="mb-0">Recent Patient Records & Results</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0 align-middle">
                        <thead class="table-light text-secondary">
                            <tr>
                                <th>Patient Name</th>
                                <th>Test Ordered</th>
                                <th>Date</th>
                                <th>Result</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (isset($records_query) && $records_query->num_rows > 0): ?>
                                <?php while ($r = $records_query->fetch_assoc()): ?>
                                <tr>
                                    <td class="fw-bold text-brand"><?php echo htmlspecialchars($r['names']); ?></td>
                                    <td><?php echo htmlspecialchars($r['description']); ?></td>
                                    <td><small class="text-muted"><i class="bi bi-calendar-event me-1"></i><?php echo date('M j, Y g:i A', strtotime($r['test_date'])); ?></small></td>
                                    <td>
                                        <?php if ($r['result'] == 'Pending'): ?>
                                            <span class="badge bg-warning text-dark px-3 rounded-pill position-relative border border-warning shadow-sm">
                                                <span class="spinner-grow spinner-grow-sm text-dark position-absolute top-50 start-0 translate-middle-y ms-1" style="width: 0.8rem; height: 0.8rem;" role="status" aria-hidden="true"></span>
                                                <span class="ms-2 ps-1">Pending</span>
                                            </span>
                                        <?php elseif ($r['result'] == 'Positive'): ?>
                                            <span class="badge bg-danger rounded-pill shadow-sm px-3"><i class="bi bi-exclamation-circle-fill me-1"></i>Positive</span>
                                        <?php else: ?>
                                            <span class="badge bg-success rounded-pill shadow-sm px-3"><i class="bi bi-check-circle-fill me-1"></i>Negative</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($r['notes'])): ?>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo htmlspecialchars($r['notes']); ?>">
                                                <i class="bi bi-chat-text-fill"></i>
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted small">None</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center py-4 text-muted">No recent records found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-light text-end">
                <button class="btn btn-sm btn-outline-brand"><i class="bi bi-list-ul me-1"></i> View All Records</button>
            </div>
        </div>
    </div>
</div>

<script>
    // Initialize tooltips
    document.addEventListener("DOMContentLoaded", function(){
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        })
    });
</script>
