<?php
// footer.php - Reusable footer component
function renderFooter($companyName = "FutureNetworks", $version = "v3.0.1") {
    $currentYear = date('Y');
    
    return '
    <footer class="footer">
        <div class="copyright">
            <span>' . htmlspecialchars($companyName) . ' &copy; <span id="currentYear">' . $currentYear . '</span></span>
            <span class="text-muted"> | ' . htmlspecialchars($version) . '</span>
        </div>
        <div class="footer-links">
            <a href="http://dubai143.mywire.org" class="footer-link">home</a>
            <a href="http://dubai143.mywire.org" class="footer-link">Services</a>
            <a href="http://dubai143.mywire.org" class="footer-link">Contact</a>
        </div>
    </footer>';
}
?>
