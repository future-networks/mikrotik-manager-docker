
<?php
// navigation.php - Navigation component to include in all pages
function getActivePage() {
    $currentPage = basename($_SERVER['PHP_SELF']);
    return $currentPage;
}

function renderNavigation($activePage = '') {
    if (!$activePage) {
        $activePage = getActivePage();
    }
    
    $navItems = [
        'index.php' => ['icon' => 'fa-home', 'label' => 'Dashboard'],
        'mikrotik_manager_frontend.php' => ['icon' => 'fa-server', 'label' => 'Manage Servers'],
        'generatorfrontend.php' => ['icon' => 'fa-key', 'label' => 'Generate'],
        'voucherlistfrontend.php' => ['icon' => 'fa-list', 'label' => 'Voucher List'],
        'resetfrontend.php' => ['icon' => 'fa-redo', 'label' => 'Reset'],
        'unblockfrontend.php' => ['icon' => 'fa-shield-alt', 'label' => 'Unblock'],
        'reportfrontend.php' => ['icon' => 'fa-chart-bar', 'label' => 'Reports']
    ];
    
    $html = '
    <!-- Mobile Menu Toggle Button -->
    <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle Menu">
        <i class="fas fa-bars"></i>
    </button>
    
    <!-- Navigation Menu -->
    <nav class="nav-menu" id="navMenu">';
    
    foreach ($navItems as $page => $item) {
        $isActive = ($page === $activePage) ? 'active' : '';
        $html .= '
            <a href="' . $page . '" class="menu-btn ' . $isActive . '">
                <i class="fas ' . $item['icon'] . '"></i>
                <span>' . $item['label'] . '</span>
            </a>';
    }
    
    $html .= '</nav>';
    
    // Add JavaScript for mobile menu toggle
    $html .= '
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const mobileMenuToggle = document.getElementById("mobileMenuToggle");
        const navMenu = document.getElementById("navMenu");
        
        if (mobileMenuToggle && navMenu) {
            mobileMenuToggle.addEventListener("click", function() {
                navMenu.classList.toggle("mobile-open");
                this.classList.toggle("active");
                
                // Change icon
                const icon = this.querySelector("i");
                if (navMenu.classList.contains("mobile-open")) {
                    icon.className = "fas fa-times";
                } else {
                    icon.className = "fas fa-bars";
                }
            });
            
            // Close menu when clicking outside
            document.addEventListener("click", function(event) {
                if (!navMenu.contains(event.target) && !mobileMenuToggle.contains(event.target)) {
                    navMenu.classList.remove("mobile-open");
                    mobileMenuToggle.classList.remove("active");
                    mobileMenuToggle.querySelector("i").className = "fas fa-bars";
                }
            });
            
            // Close menu when clicking on a menu item (for mobile)
            navMenu.querySelectorAll(".menu-btn").forEach(btn => {
                btn.addEventListener("click", function() {
                    if (window.innerWidth <= 768) {
                        navMenu.classList.remove("mobile-open");
                        mobileMenuToggle.classList.remove("active");
                        mobileMenuToggle.querySelector("i").className = "fas fa-bars";
                    }
                });
            });
            
            // Close menu on window resize
            window.addEventListener("resize", function() {
                if (window.innerWidth > 768) {
                    navMenu.classList.remove("mobile-open");
                    mobileMenuToggle.classList.remove("active");
                    mobileMenuToggle.querySelector("i").className = "fas fa-bars";
                }
            });
        }
    });
    </script>';
    
    return $html;
}
?>
