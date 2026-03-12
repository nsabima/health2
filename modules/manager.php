<?php
// Manager Dashboard Module
if ($_SESSION['role'] !== 'Manager') {
    die("Access Denied");
}

// Fetch Department Stats
$dept_stats = $conn->query("
    SELECT d.department_name, d.total_rooms, 
           COUNT(doc.doctor_id) AS total_doctors
    FROM departments d
    LEFT JOIN doctors doc ON d.department_id = doc.department_id
    GROUP BY d.department_id
");

// Fetch Doctors with user info
$docs_query = $conn->query("
    SELECT u.full_name, d.specialty, d.office, d.phone, dep.department_name
    FROM doctors d
    JOIN users u ON d.user_id = u.user_id
    JOIN departments dep ON d.department_id = dep.department_id
    ORDER BY u.full_name ASC
");
?>

<div class="row">
    <!-- Department Statistics -->
    <div class="col-lg-5 mb-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header card-header-brand">
                <h5 class="mb-0"><i class="bi bi-bar-chart-fill me-2"></i>Department Statistics</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <?php if ($dept_stats->num_rows > 0): ?>
                        <?php while ($stat = $dept_stats->fetch_assoc()): ?>
                            <div class="col-12">
                                <div class="p-3 border rounded bg-light border-brand shadow-sm">
                                    <h6 class="fw-bold text-brand mb-2"><?php echo htmlspecialchars($stat['department_name']); ?></h6>
                                    <div class="d-flex justify-content-between text-muted small">
                                        <span><i class="bi bi-people-fill me-1"></i> Doctors: <?php echo $stat['total_doctors']; ?></span>
                                        <span><i class="bi bi-door-open-fill me-1"></i> Rooms: <?php echo $stat['total_rooms']; ?></span>
                                    </div>
                                    <div class="progress mt-2" style="height: 5px;">
                                        <div class="progress-bar bg-accent" role="progressbar" style="width: <?php echo min(100, $stat['total_doctors']*20); ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-4 text-muted">No departments to show.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Doctors List -->
    <div class="col-lg-7 mb-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header card-header-brand">
                <h5 class="mb-0"><i class="bi bi-heart-pulse-fill me-2"></i>Hospital Doctors</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0 align-middle">
                        <thead class="table-light text-secondary">
                            <tr>
                                <th>Doctor Name</th>
                                <th>Specialty</th>
                                <th>Department</th>
                                <th>Contact</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($docs_query->num_rows > 0): ?>
                                <?php while ($doc = $docs_query->fetch_assoc()): ?>
                                <tr>
                                    <td class="fw-bold text-brand"><i class="bi bi-file-medical-fill me-2 text-accent"></i><?php echo htmlspecialchars($doc['full_name']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($doc['specialty']); ?></span></td>
                                    <td><?php echo htmlspecialchars($doc['department_name']); ?></td>
                                    <td>
                                        <small class="d-block"><i class="bi bi-telephone text-muted me-1"></i> <?php echo htmlspecialchars($doc['phone']); ?></small>
                                        <small class="d-block"><i class="bi bi-building text-muted me-1"></i> <?php echo htmlspecialchars($doc['office']); ?></small>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center py-4 text-muted">No doctors found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
