<?php

?>
</main>

<footer class="app-footer">
    &copy; <?= date('Y') ?> ExpireAlert &mdash; Sistem Monitoring Kedaluwarsa Produk (FEFO)
</footer>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    (function() {
        var sidebar = document.getElementById('sidebar');
        var backdrop = document.getElementById('sidebarBackdrop');
        var tombol = document.getElementById('sidebarToggle');

        function toggleSidebar() {
            sidebar.classList.toggle('open');
            backdrop.classList.toggle('show');
        }
        if (tombol) {
            tombol.addEventListener('click', toggleSidebar);
        }
        backdrop.addEventListener('click', toggleSidebar);
    })();
</script>
</body>

</html>