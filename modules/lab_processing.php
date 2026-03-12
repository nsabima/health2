<?php
if ($_SESSION['role'] !== 'Lab_Manager') die("Access Denied");
$lab_user_id = $_SESSION['user_id'];

// POST Handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_result') {
        $record_id = (int)$_POST['record_id'];
        $result    = $_POST['result'];
        $tech_note = trim($_POST['tech_note']);
        if ($tech_note !== '') {
            $stmt = $conn->prepare("UPDATE patient_lab_records SET result=?, lab_user_id=?, notes=CONCAT(IFNULL(notes,''), '\n[Lab] ', ?) WHERE record_id=?");
            $stmt->bind_param("sisi", $result, $lab_user_id, $tech_note, $record_id);
        } else {
            $stmt = $conn->prepare("UPDATE patient_lab_records SET result=?, lab_user_id=? WHERE record_id=?");
            $stmt->bind_param("sii", $result, $lab_user_id, $record_id);
        }
        $stmt->execute(); $stmt->close();
    }
    // Catalog CRUD
    if ($_POST['action'] === 'add_test') {
        $code = trim($_POST['test_code']);
        $desc = trim($_POST['description']);
        $cost = (float)$_POST['cost'];
        $stmt = $conn->prepare("INSERT INTO lab_test_catalog (test_code, description, cost) VALUES (?, ?, ?)");
        $stmt->bind_param("ssd", $code, $desc, $cost);
        $stmt->execute(); $stmt->close();
    }
    if ($_POST['action'] === 'delete_test') {
        $code = trim($_POST['test_code']);
        $stmt = $conn->prepare("DELETE FROM lab_test_catalog WHERE test_code=?");
        $stmt->bind_param("s", $code);
        $stmt->execute(); $stmt->close();
    }
    header("Location: dashboard.php?module=lab"); exit();
}

// Fetch pending tests
$pending = $conn->query("
    SELECT r.record_id, r.test_date, r.notes, p.names AS patient_name, p.ssn,
           l.description AS test_name, u.full_name AS doctor_name
    FROM patient_lab_records r
    JOIN patients p ON r.patient_id = p.patient_id
    JOIN lab_test_catalog l ON r.test_code = l.test_code
    JOIN doctors d ON r.doctor_id = d.doctor_id
    JOIN users u ON d.user_id = u.user_id
    WHERE r.result = 'Pending'
    ORDER BY r.test_date ASC
");

// Fetch recent completed
$completed = $conn->query("
    SELECT r.record_id, r.test_date, r.result, p.names AS patient_name,
           l.description AS test_name, u.full_name AS doctor_name
    FROM patient_lab_records r
    JOIN patients p ON r.patient_id = p.patient_id
    JOIN lab_test_catalog l ON r.test_code = l.test_code
    JOIN doctors d ON r.doctor_id = d.doctor_id
    JOIN users u ON d.user_id = u.user_id
    WHERE r.result != 'Pending'
    ORDER BY r.test_date DESC LIMIT 20
");

// Fetch catalog
$catalog = $conn->query("SELECT * FROM lab_test_catalog ORDER BY description ASC");
?>

<div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
    <h3 class="mb-0 text-navy"><i class="fa-solid fa-flask-vial me-2"></i>Lab Processing</h3>
</div>

<ul class="nav nav-tabs mb-4" id="labTab">
    <li class="nav-item"><a class="nav-link active fw-bold" data-bs-toggle="tab" href="#tabPending">
        <i class="fa-solid fa-hourglass-half me-1"></i> Pending Tests
        <span class="badge ms-1" style="background-color:var(--color-warning); color:#000;"><?php echo $pending ? $pending->num_rows : 0; ?></span>
    </a></li>
    <li class="nav-item"><a class="nav-link fw-bold" data-bs-toggle="tab" href="#tabCompleted"><i class="fa-solid fa-check-double me-1"></i> Completed</a></li>
    <li class="nav-item"><a class="nav-link fw-bold" data-bs-toggle="tab" href="#tabCatalog"><i class="fa-solid fa-book-medical me-1"></i> Test Catalog</a></li>
</ul>

<div class="tab-content">
    <!-- Pending Tests Tab -->
    <div class="tab-pane fade show active" id="tabPending">
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-sm dataTable w-100">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Test</th>
                                <th>Ordered By</th>
                                <th>Date Ordered</th>
                                <th>Doctor Notes</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($pending && $pending->num_rows > 0): while ($r = $pending->fetch_assoc()): ?>
                            <tr>
                                <td><span class="fw-bold"><?php echo htmlspecialchars($r['patient_name']); ?></span><br><small class="text-muted"><code><?php echo htmlspecialchars($r['ssn']); ?></code></small></td>
                                <td><?php echo htmlspecialchars($r['test_name']); ?></td>
                                <td>Dr. <?php echo htmlspecialchars($r['doctor_name']); ?></td>
                                <td><small><?php echo date('M j, Y H:i', strtotime($r['test_date'])); ?></small></td>
                                <td><small class="text-muted fst-italic"><?php echo $r['notes'] ? htmlspecialchars(substr($r['notes'], 0, 50)) . '...' : '—'; ?></small></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-primary btn-action"
                                        data-bs-toggle="modal"
                                        data-bs-target="#resultModal"
                                        data-record-id="<?php echo $r['record_id']; ?>"
                                        data-patient="<?php echo htmlspecialchars($r['patient_name']); ?>"
                                        data-test="<?php echo htmlspecialchars($r['test_name']); ?>"
                                        data-notes="<?php echo htmlspecialchars($r['notes'] ?? ''); ?>">
                                        <i class="fa-solid fa-pencil me-1"></i> Enter Result
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="6" class="text-center text-muted py-4"><i class="fa-solid fa-circle-check me-2 text-success"></i>No pending tests — all clear!</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Completed Tests Tab -->
    <div class="tab-pane fade" id="tabCompleted">
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-sm dataTable w-100">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Test</th>
                                <th>Ordered By</th>
                                <th>Date</th>
                                <th>Result</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($completed && $completed->num_rows > 0): while ($c = $completed->fetch_assoc()): ?>
                            <tr>
                                <td class="fw-bold"><?php echo htmlspecialchars($c['patient_name']); ?></td>
                                <td><?php echo htmlspecialchars($c['test_name']); ?></td>
                                <td>Dr. <?php echo htmlspecialchars($c['doctor_name']); ?></td>
                                <td><small><?php echo date('M j, Y H:i', strtotime($c['test_date'])); ?></small></td>
                                <td>
                                    <?php if ($c['result'] === 'Positive'): ?>
                                        <span class="badge badge-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Positive</span>
                                    <?php else: ?>
                                        <span class="badge badge-success"><i class="fa-solid fa-circle-check me-1"></i>Negative</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">No completed tests yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Test Catalog Tab -->
    <div class="tab-pane fade" id="tabCatalog">
        <div class="text-end mb-3">
            <button class="btn btn-primary btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#addTestModal">
                <i class="fa-solid fa-plus me-1"></i> Add Test
            </button>
        </div>
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-sm dataTable w-100">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Description</th>
                                <th>Cost</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($catalog && $catalog->num_rows > 0): while ($t = $catalog->fetch_assoc()): ?>
                            <tr>
                                <td><code><?php echo htmlspecialchars($t['test_code']); ?></code></td>
                                <td><?php echo htmlspecialchars($t['description']); ?></td>
                                <td class="fw-bold">$<?php echo number_format($t['cost'], 2); ?></td>
                                <td class="text-end">
                                    <form action="dashboard.php?module=lab" method="POST" class="d-inline" onsubmit="return confirm('Delete this test from the catalog?');">
                                        <input type="hidden" name="action" value="delete_test">
                                        <input type="hidden" name="test_code" value="<?php echo htmlspecialchars($t['test_code']); ?>">
                                        <button class="btn btn-action btn-outline-danger"><i class="fa-solid fa-trash-can"></i></button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Test catalog is empty.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enter Result Modal (shared, filled by JS) -->
<div class="modal fade" id="resultModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title text-navy"><i class="fa-solid fa-clipboard-list me-2"></i>Enter Lab Result</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="dashboard.php?module=lab" method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="update_result">
                    <input type="hidden" name="record_id" id="modal_record_id">
                    <div class="mb-2">
                        <small class="text-muted fw-bold">Patient: </small><span id="modal_patient" class="fw-bold"></span>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted fw-bold">Test: </small><span id="modal_test"></span>
                    </div>
                    <div class="mb-3 p-3 bg-light border border-secondary rounded" id="modal_notes_wrapper" style="display:none;">
                        <small class="fw-bold text-muted d-block mb-1"><i class="fa-solid fa-note-medical me-1"></i> Doctor's Notes:</small>
                        <p class="mb-0 text-muted small fst-italic" id="modal_notes_text"></p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Result</label>
                        <select name="result" class="form-select form-select-sm border-secondary" required>
                            <option value="">-- Select Result --</option>
                            <option value="Positive">Positive</option>
                            <option value="Negative">Negative</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Technician Note (Optional)</label>
                        <textarea name="tech_note" class="form-control form-control-sm border-secondary" rows="2" placeholder="Add findings or remarks..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold"><i class="fa-solid fa-save me-1"></i> Save Result</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Test Catalog Modal -->
<div class="modal fade" id="addTestModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title text-navy"><i class="fa-solid fa-vials me-2"></i>Add Lab Test to Catalog</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="dashboard.php?module=lab" method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="add_test">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Test Code (Unique)</label>
                        <input type="text" name="test_code" class="form-control form-control-sm border-secondary" placeholder="e.g. CBC01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Test Description</label>
                        <input type="text" name="description" class="form-control form-control-sm border-secondary" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Cost ($)</label>
                        <input type="number" name="cost" step="0.01" min="0" class="form-control form-control-sm border-secondary" required>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold"><i class="fa-solid fa-save me-1"></i> Add to Catalog</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Populate the shared result modal dynamically
document.getElementById('resultModal').addEventListener('show.bs.modal', function(event) {
    var btn = event.relatedTarget;
    document.getElementById('modal_record_id').value = btn.getAttribute('data-record-id');
    document.getElementById('modal_patient').textContent = btn.getAttribute('data-patient');
    document.getElementById('modal_test').textContent = btn.getAttribute('data-test');
    var notes = btn.getAttribute('data-notes');
    if (notes && notes.trim() !== '') {
        document.getElementById('modal_notes_text').textContent = notes;
        document.getElementById('modal_notes_wrapper').style.display = 'block';
    } else {
        document.getElementById('modal_notes_wrapper').style.display = 'none';
    }
});
</script>
