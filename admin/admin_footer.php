<?php
// admin/include/footer.php
?>

</main>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
(function () {
    var btn = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('adminSidebar');

    if (!btn || !sidebar) return;

    btn.addEventListener('click', function () {
        sidebar.classList.toggle('show');
    });
})();
</script>

</body>
</html>
