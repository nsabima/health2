<?php if (isset($_SESSION['user_id'])): ?>
            </div> <!-- End .main-container -->
        </div> <!-- End #content -->
    </div> <!-- End #wrapper -->
<?php endif; ?>

<!-- jQuery & Bootstrap Bundle (includes Popper) -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- DataTables Core & Bootstrap 5 Integration -->
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>

<script>
    $(document).ready(function() {
        // Initialize all tables with class 'dataTable'
        $('.dataTable').DataTable({
            "pageLength": 10,
            "lengthMenu": [5, 10, 25, 50],
            "language": {
                "search": "",
                "searchPlaceholder": "Search records...",
                "lengthMenu": "Display _MENU_ entries"
            },
            "dom": "<'row mb-3'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-md-end'f>>" +
                   "<'row'<'col-sm-12'tr>>" +
                   "<'row mt-3'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
        });
        
        // Add bootstrap input styling to DataTables search
        $('.dataTables_filter input').addClass('form-control form-control-sm border-secondary d-inline-block w-auto');
        $('.dataTables_length select').addClass('form-select form-select-sm border-secondary d-inline-block w-auto');
    });
</script>

</body>
</html>
