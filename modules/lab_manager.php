<?php
// Lab Manager Dashboard Module
if ($_SESSION['role'] !== 'Lab_Manager') {
    die("Access Denied");
}

$user_id = $_SESSION['user_id'];

// Fetch Pending Lab Tests
$pending_query = $conn->query("
    SELECT r.record_id, r.test_date, p.names, p.ssn, l.description, doc_u.full_name AS doctor_name, r.notes
    FROM patient_lab_records r
    JOIN patients p ON r.patient_id = p.patient_id
    JOIN lab_test_catalog l ON r.test_code = l.test_code
    JOIN doctors d ON r.doctor_id = d.doctor_id
    JOIN users doc_u ON d.user_id = doc_u.user_id
    WHERE r.result = 'Pending'
    ORDER BY r.test_date ASC
");

// Fetch Completed Tests (Recent 10)
$completed_query = $conn->query("
    SELECT r.record_id, r.test_date, p.names, l.description, r.result, doc_u.full_name AS doctor_name, r.notes
    FROM patient_lab_records r
    JOIN patients p ON r.patient_id = p.patient_id
    JOIN lab_test_catalog l ON r.test_code = l.test_code
    JOIN doctors d ON r.doctor_id = d.doctor_id
    JOIN users doc_u ON d.user_id = doc_u.user_id
    WHERE r.result != 'Pending'
    ORDER BY r.test_date DESC LIMIT 10
");

// Handle Result Submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update_result') {
    $record_id = (int)$_POST['record_id'];
    $result = $_POST['result'];
    $tech_notes = trim($_POST['tech_notes']);
    
    // Append tech notes to existing notes if any
    if (!empty($tech_notes)) {
        $update = $conn->prepare("UPDATE patient_lab_records SET result = ?, lab_user_id = ?, notes = CONCAT(IFNULL(notes, ''), '\n[Tech Note] ', ?) WHERE record_id = ?");
        $update->bind_param("sisi", $result, $user_id, $tech_notes, $record_id);
    } else {
        $update = $conn->prepare("UPDATE patient_lab_records SET result = ?, lab_user_id = ? WHERE record_id = ?");
        $update->bind_param("sii", $result, $user_id, $record_id);
    }
    
    if($update->execute()) {
        echo "<script>alert('Test Result Updated Successfully!'); window.location.href='dashboard.php';</script>";
        exit();
    }
    $update->close();
}
?>

<div class="row">
    <!-- Pending Tests -->
    <div class="col-12 mb-4">
        <div class="card shadow-sm border-0 border-accent">
            <div class="card-header bg-accent text-dark fw-bold d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-hourglass-split me-2"></i>Pending Lab Tests</h5>
                <span class="badge bg-dark rounded-pill"><?php echo $pending_query->num_rows; ?> Pending</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0 align-middle">
                        <thead class="table-light text-secondary">
                            <tr>
                                <th>Test Info</th>
                                <th>Patient</th>
                                <th>Ordered By</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($pending_query->num_rows > 0): ?>
                                <?php while ($p = $pending_query->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong class="d-block text-brand"><?php echo htmlspecialchars($p['description']); ?></strong>
                                        <small class="text-muted"><i class="bi bi-clock me-1"></i><?php echo date('M j, Y g:i A', strtotime($p['test_date'])); ?></small>
                                    </td>
                                    <td>
                                        <span class="fw-bold"><?php echo htmlspecialchars($p['names']); ?></span><br>
                                        <small class="text-secondary">SSN: <?php echo htmlspecialchars($p['ssn']); ?></small>
                                    </td>
                                    <td>Dr. <?php echo htmlspecialchars($p['doctor_name']); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-brand shadow-sm" data-bs-toggle="modal" data-bs-target="#resultModal<?php echo $p['record_id']; ?>">
                                            <i class="bi bi-pencil-square me-1"></i> Enter Result
                                        </button>

                                        <!-- Modal for Entering Result -->
                                        <div class="modal fade" id="resultModal<?php echo $p['record_id']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header card-header-brand">
                                                        <h5 class="modal-title"><i class="bi bi-clipboard2-pulse-fill me-2 text-accent"></i>Enter Lab Result</h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form action="dashboard.php" method="POST">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="action" value="update_result">
                                                            <input type="hidden" name="record_id" value="<?php echo $p['record_id']; ?>">
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold text-secondary">Test Result</label>
                                                                <select name="result" class="form-select border-brand" required>
                                                                    <option value="">-- Select Result --</option>
                                                                    <option value="Positive">Positive</option>
                                                                    <option value="Negative">Negative</option>
                                                                </select>
                                                            </div>

                                                            <?php if (!empty($p['notes'])): ?>
                                                            <div class="mb-3 p-3 bg-light border rounded">
                                                                <strong class="text-brand d-block mb-1"><i class="bi bi-chat-left-text-fill me-1"></i>Doctor's Notes:</strong>
                                                                <p class="mb-0 text-muted small fst-italic"><?php echo nl2br(htmlspecialchars($p['notes'])); ?></p>
                                                            </div>
                                                            <?php endif; ?>

                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold text-secondary">Lab Technician Notes (Optional)</label>
                                                                <textarea name="tech_notes" class="form-control border-brand" rows="2" placeholder="Add findings or remarks..."></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer bg-light">
                                                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-brand shadow-sm"><i class="bi bi-save-fill me-1"></i> Save Result</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        <!-- End Modal -->
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center py-4 text-muted">No pending tests at the moment.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Recently Completed Tests -->
    <div class="col-12">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header card-header-brand border-bottom-0">
                <h5 class="mb-0"><i class="bi bi-check2-all me-2"></i>Recently Completed Tests</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0 align-middle">
                        <thead class="table-light text-secondary">
                            <tr>
                                <th>Test Info</th>
                                <th>Patient</th>
                                <th>Ordered By</th>
                                <th>Result</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($completed_query->num_rows > 0): ?>
                                <?php while ($c = $completed_query->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong class="d-block text-brand"><?php echo htmlspecialchars($c['description']); ?></strong>
                                        <small class="text-muted"><i class="bi bi-calendar-check me-1"></i><?php echo date('M j, Y g:i A', strtotime($c['test_date'])); ?></small>
                                    </td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($c['names']); ?></td>
                                    <td>Dr. <?php echo htmlspecialchars($c['doctor_name']); ?></td>
                                    <td>
                                        <?php if ($c['result'] == 'Positive'): ?>
                                            <span class="badge bg-danger rounded-pill shadow-sm px-3"><i class="bi bi-exclamation-circle-fill me-1"></i>Positive</span>
                                        <?php elseif ($c['result'] == 'Negative'): ?>
                                            <span class="badge bg-success rounded-pill shadow-sm px-3"><i class="bi bi-check-circle-fill me-1"></i>Negative</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center py-4 text-muted">No recently completed tests found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
