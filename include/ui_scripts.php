<?php
$flash = function_exists('get_flash') ? get_flash() : null;
$loadCharts = $loadCharts ?? false;
$loadFlatpickr = $loadFlatpickr ?? false;
?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <?php if ($loadCharts): ?>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
  <?php endif; ?>
  <?php if ($loadFlatpickr): ?>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
  <?php endif; ?>
  <script src="assets/js/hms-app.js?v=3.0"></script>

  <?php if ($flash): ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      if (window.Swal) {
        Swal.fire({
          toast: true,
          position: 'top-end',
          icon: <?php echo json_encode($flash['type']); ?>,
          title: <?php echo json_encode($flash['title']); ?>,
          text: <?php echo json_encode($flash['message']); ?>,
          showConfirmButton: false,
          timer: 3800,
          timerProgressBar: true
        });
      }
    });
  </script>
  <?php endif; ?>
</body>
</html>
