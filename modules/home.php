<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold" style="color: var(--color-navy);"><i class="fa-solid fa-house-chimney-medical me-2"></i> Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></h2>
        <p class="text-muted">HealthTech Professional Dashboard | Role: <strong><?php echo htmlspecialchars($_SESSION['role']); ?></strong></p>
    </div>
</div>

<div class="row g-4">
    <!-- Quick Stats or Links (Generic for all roles for now) -->
    <div class="col-md-4">
        <div class="card shadow-sm border-0 h-100" style="border-left: 4px solid var(--color-primary) !important;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 text-navy">System Status</h5>
                    <i class="fa-solid fa-server fs-3 text-muted" style="opacity: 0.5;"></i>
                </div>
                <p class="text-success fw-bold mb-0"><i class="fa-solid fa-circle-check me-1"></i> All Systems Operational</p>
                <small class="text-muted d-block mt-2">Last checked: <?php echo date('H:i'); ?></small>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-transparent border-bottom-0 pb-0 pt-3">
                <h5 class="fw-bold text-navy mb-0">Recent Announcements</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info border-0 shadow-sm" style="background-color: #E1F0FA; color: var(--color-navy);">
                    <i class="fa-solid fa-bullhorn me-2 text-primary"></i>
                    <strong>System Upgrade Notice:</strong> The HealthTech v2.0 update is now active. Please report any issues to the IT administration.
                </div>
                <p class="text-muted small mb-0">
                    Use the navigation menu on the left to access your authorized modules. Access control policies are strictly enforced.
                </p>
            </div>
        </div>
    </div>
</div>
