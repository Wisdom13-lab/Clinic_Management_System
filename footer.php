<?php
// footer.php - Common layout footer
?>
    </main>

    <footer>
        <div style="max-width: 1400px; margin: 0 auto; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
            <div>
                &copy; <?php echo date('Y'); ?> <strong>Clinic Flow Management System</strong> &bull; Powered by PHP 8 &amp; MySQLi
            </div>
            <div>
                <a href="auto_init.php?reset=1" style="color: #64748b; text-decoration: underline; font-size: 0.8rem;">Reset Demo Data</a>
            </div>
        </div>
    </footer>
</body>
</html>
