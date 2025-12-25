<?php
session_start();
// Include footer
require_once 'footer.php';      // <-- ADD THIS LINE HERE

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MikroTik Router Management</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700&family=Rajdhani:wght@300;400;500;600&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="common.css">
</head>
<body>
    <div class="particles" id="particles"></div>
    
    <div class="container">
        <!-- Header with Navigation -->
        <header class="header">
            <div class="logo-container">
                <div class="logo">
                    <i class="fas fa-network-wired logo-icon"></i>
                </div>
                <div class="site-title">
                    <h1>MikroTik Manager</h1>
                    <p class="subtitle">Voucher Management System</p>
                </div>
            </div>
            
            <!-- Navigation Menu -->
            <nav class="nav-menu">
                <a href="index.php" class="menu-btn active">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="mikrotik_manager_frontend.php" class="menu-btn">
                    <i class="fas fa-server"></i>
                    <span>Manage Servers</span>
                </a>
                <a href="generatorfrontend.php" class="menu-btn">
                    <i class="fas fa-key"></i>
                    <span>Generate</span>
                </a>
                <a href="voucherlistfrontend.php" class="menu-btn">
                    <i class="fas fa-list"></i>
                    <span>Voucher List</span>
                </a>
                <a href="resetfrontend.php" class="menu-btn">
                    <i class="fas fa-redo"></i>
                    <span>Reset</span>
                </a>
                <a href="unblockfrontend.php" class="menu-btn">
                    <i class="fas fa-shield-alt"></i>
                    <span>Unblock</span>
                </a>
                <a href="reportfrontend.php" class="menu-btn">
                    <i class="fas fa-chart-bar"></i>
                    <span>Reports</span>
                </a>
            </nav>
            
            <div class="status-badge">
                <i class="fas fa-circle" style="font-size: 0.3rem;"></i>
                <span>Connected</span>
            </div>
        </header>
        
        <main class="main-content">
            <section class="dashboard-section">
                <div class="section-header">
                    <h2>
                        <i class="fas fa-tachometer-alt icon"></i>
                        Quick Actions
                    </h2>
                </div>
                
                <!-- Compact Rectangle Menu Cards -->
                <div class="menu-grid">
                    <!-- Add New Server Card -->
                    <a href="mikrotik_manager_frontend.php" class="menu-card menu-card-primary">
                        <div class="menu-icon">
                            <i class="fas fa-plus-circle"></i>
                        </div>
                        <div class="menu-content">
                            <h3>Add New Server</h3>
                            <div class="menu-desc">Configure new MikroTik router</div>
                        </div>
                        <i class="fas fa-chevron-right menu-arrow"></i>
                    </a>
                    
                    <a href="resetfrontend.php" class="menu-card menu-card-primary">
                        <div class="menu-icon">
                            <i class="fas fa-redo"></i>
                        </div>
                        <div class="menu-content">
                            <h3>Reset Voucher</h3>
                            <div class="menu-desc">Reset voucher to default</div>
                        </div>
                        <i class="fas fa-chevron-right menu-arrow"></i>
                    </a>
                    
                    <a href="unblockfrontend.php" class="menu-card menu-card-danger">
                        <div class="menu-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div class="menu-content">
                            <h3>Block Voucher</h3>
                            <div class="menu-desc">Block/unblock vouchers</div>
                        </div>
                        <i class="fas fa-chevron-right menu-arrow"></i>
                    </a>
                    
                    <a href="generatorfrontend.php" class="menu-card menu-card-warning">
                        <div class="menu-icon">
                            <i class="fas fa-key"></i>
                        </div>
                        <div class="menu-content">
                            <h3>Generate Voucher</h3>
                            <div class="menu-desc">Create new voucher codes</div>
                        </div>
                        <i class="fas fa-chevron-right menu-arrow"></i>
                    </a>
                    
                    <a href="reportfrontend.php" class="menu-card menu-card-info">
                        <div class="menu-icon">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                        <div class="menu-content">
                            <h3>Sale Report</h3>
                            <div class="menu-desc">View sales statistics</div>
                        </div>
                        <i class="fas fa-chevron-right menu-arrow"></i>
                    </a>
                    
                    <a href="voucherlistfrontend.php" class="menu-card menu-card-primary">
                        <div class="menu-icon">
                            <i class="fas fa-list-check"></i>
                        </div>
                        <div class="menu-content">
                            <h3>Voucher List</h3>
                            <div class="menu-desc">View all vouchers</div>
                        </div>
                        <i class="fas fa-chevron-right menu-arrow"></i>
                    </a>
                    
                    <!-- Additional Actions -->
                    <a href="mikrotik_manager_frontend.php" class="menu-card menu-card-info">
                        <div class="menu-icon">
                            <i class="fas fa-cogs"></i>
                        </div>
                        <div class="menu-content">
                            <h3>Server Settings</h3>
                            <div class="menu-desc">Manage router configurations</div>
                        </div>
                        <i class="fas fa-chevron-right menu-arrow"></i>
                    </a>
                    
                    <a href="#" class="menu-card menu-card-warning" onclick="showBackupModal()">
                        <div class="menu-icon">
                            <i class="fas fa-database"></i>
                        </div>
                        <div class="menu-content">
                            <h3>Backup System</h3>
                            <div class="menu-desc">Create system backup</div>
                        </div>
                        <i class="fas fa-chevron-right menu-arrow"></i>
                    </a>
                </div>
            </section>
            
            
            
            <!-- Quick Server Form (Collapsible) -->
            <section class="dashboard-section">
                <div class="section-header">
                    <h2>
                        <i class="fas fa-plus-circle icon"></i>
                        Quick Add Server
                        <button class="btn btn-sm" onclick="toggleQuickForm()" style="margin-left: auto; padding: 0.3rem 0.8rem;">
                            <i class="fas fa-chevron-down"></i>
                            <span>Show Form</span>
                        </button>
                    </h2>
                </div>
                
                <div class="quick-server-form" id="quickServerForm" style="display: none;">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label" for="quickRouterName">Server Name</label>
                            <input type="text" class="form-input" id="quickRouterName" placeholder="e.g., Main Office Router">
                            <span class="form-hint">Display name for identification</span>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="quickRouterIP">IP Address</label>
                            <input type="text" class="form-input" id="quickRouterIP" placeholder="192.168.1.1">
                            <span class="form-hint">Router IP address</span>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="quickRouterPort">API Port</label>
                            <input type="number" class="form-input" id="quickRouterPort" value="8728">
                            <span class="form-hint">Default: 8728</span>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="quickRouterUser">Username</label>
                            <input type="text" class="form-input" id="quickRouterUser" placeholder="admin">
                            <span class="form-hint">API username</span>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="quickRouterPass">Password</label>
                            <input type="password" class="form-input" id="quickRouterPass" placeholder="••••••••">
                            <span class="form-hint">API password</span>
                        </div>
                    </div>
                    
                    <div class="btn-group">
                        <button class="btn btn-secondary" onclick="toggleQuickForm()">
                            <i class="fas fa-times"></i>
                            Cancel
                        </button>
                        <button class="btn btn-primary" onclick="addQuickServer()">
                            <i class="fas fa-save"></i>
                            Add Server
                        </button>
                    </div>
                </div>
            </section>
        </main>
        
        <?php echo renderFooter(); ?>
    </div>

    <!-- Backup Modal -->
    <div class="loading-overlay" id="backupModal">
        <div class="container" style="max-width: 400px; padding: 2rem;">
            <div class="section-header">
                <h2><i class="fas fa-database icon"></i> System Backup</h2>
            </div>
            
            <div class="form-group">
                <label class="form-label">Backup Type</label>
                <select class="form-select" id="backupType">
                    <option value="full">Full Backup</option>
                    <option value="config">Configuration Only</option>
                    <option value="vouchers">Vouchers Only</option>
                    <option value="logs">Log Files</option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">Include</label>
                <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                    <label style="display: flex; align-items: center; gap: 0.5rem;">
                        <input type="checkbox" checked> Server Configurations
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.5rem;">
                        <input type="checkbox" checked> Voucher Data
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.5rem;">
                        <input type="checkbox"> Log Files
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.5rem;">
                        <input type="checkbox"> User Settings
                    </label>
                </div>
            </div>
            
            <div class="btn-group">
                <button class="btn btn-secondary" onclick="hideBackupModal()">
                    <i class="fas fa-times"></i>
                    Cancel
                </button>
                <button class="btn btn-primary" onclick="createBackup()">
                    <i class="fas fa-download"></i>
                    Create Backup
                </button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Set current year
            document.getElementById('currentYear').textContent = new Date().getFullYear();
            
            // Initialize particles
            initParticles();
            
            // Load system stats
            loadSystemStats();
            
            // Menu card interactions
            initMenuCards();
            
            // Set active menu based on current page
            setActiveMenu();
        });
        
        function initParticles() {
            const particlesContainer = document.getElementById('particles');
            const particleCount = window.innerWidth < 768 ? 8 : 15;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                
                const size = Math.random() * 2 + 1;
                const posX = Math.random() * 100;
                const duration = Math.random() * 20 + 15;
                const delay = Math.random() * -15;
                const opacity = Math.random() * 0.15 + 0.05;
                
                const colors = [
                    'rgba(15, 240, 252, 0.25)',
                    'rgba(150, 0, 255, 0.25)',
                    'rgba(0, 255, 87, 0.25)',
                    'rgba(255, 0, 246, 0.25)'
                ];
                
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                particle.style.left = `${posX}%`;
                particle.style.animationDuration = `${duration}s`;
                particle.style.animationDelay = `${delay}s`;
                particle.style.opacity = opacity;
                particle.style.background = colors[Math.floor(Math.random() * colors.length)];
                
                particlesContainer.appendChild(particle);
            }
        }
        
        function loadSystemStats() {
            // Simulate loading stats (replace with actual API call)
            setTimeout(() => {
                document.getElementById('activeServers').textContent = '3';
                document.getElementById('totalVouchers').textContent = '1,245';
                document.getElementById('activeUsers').textContent = '89';
                document.getElementById('revenueToday').textContent = '$245.50';
            }, 500);
        }
        
        function initMenuCards() {
            document.querySelectorAll('.menu-card').forEach(card => {
                card.addEventListener('click', function(e) {
                    if (this.classList.contains('loading') || this.getAttribute('href') === '#') {
                        if (this.getAttribute('href') === '#') {
                            e.preventDefault();
                        }
                        return;
                    }
                    
                    this.classList.add('loading');
                    const icon = this.querySelector('.menu-icon i');
                    const originalIcon = icon.className;
                    
                    icon.className = 'fas fa-spinner fa-spin';
                    
                    setTimeout(() => {
                        this.classList.remove('loading');
                        icon.className = originalIcon;
                        window.location.href = this.href;
                    }, 800);
                    
                    e.preventDefault();
                });
            });
        }
        
        function setActiveMenu() {
            const currentPage = window.location.pathname.split('/').pop() || 'index.php';
            document.querySelectorAll('.menu-btn').forEach(btn => {
                btn.classList.remove('active');
                if (btn.getAttribute('href') === currentPage) {
                    btn.classList.add('active');
                }
            });
        }
        
        function toggleQuickForm() {
            const form = document.getElementById('quickServerForm');
            const button = document.querySelector('.section-header button');
            
            if (form.style.display === 'none') {
                form.style.display = 'block';
                button.innerHTML = '<i class="fas fa-chevron-up"></i> <span>Hide Form</span>';
            } else {
                form.style.display = 'none';
                button.innerHTML = '<i class="fas fa-chevron-down"></i> <span>Show Form</span>';
            }
        }
        
        function addQuickServer() {
            const name = document.getElementById('quickRouterName').value;
            const ip = document.getElementById('quickRouterIP').value;
            const port = document.getElementById('quickRouterPort').value;
            const user = document.getElementById('quickRouterUser').value;
            const pass = document.getElementById('quickRouterPass').value;
            
            if (!name || !ip || !user || !pass) {
                alert('Please fill in all required fields');
                return;
            }
            
            // Show loading
            const submitBtn = document.querySelector('#quickServerForm .btn-primary');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
            submitBtn.disabled = true;
            
            // Simulate API call (replace with actual)
            setTimeout(() => {
                alert(`Server "${name}" added successfully!`);
                document.getElementById('quickServerForm').reset();
                toggleQuickForm();
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                
                // Update stats
                const current = parseInt(document.getElementById('activeServers').textContent);
                document.getElementById('activeServers').textContent = (current + 1).toString();
            }, 1500);
        }
        
        function showBackupModal() {
            document.getElementById('backupModal').classList.add('active');
        }
        
        function hideBackupModal() {
            document.getElementById('backupModal').classList.remove('active');
        }
        
        function createBackup() {
            const backupType = document.getElementById('backupType').value;
            hideBackupModal();
            
            // Show loading
            const overlay = document.createElement('div');
            overlay.className = 'loading-overlay active';
            overlay.innerHTML = `
                <div class="loading-spinner"></div>
                <div class="loading-text">Creating ${backupType} backup...</div>
            `;
            document.body.appendChild(overlay);
            
            // Simulate backup creation
            setTimeout(() => {
                document.body.removeChild(overlay);
                alert(`Backup created successfully! Download will start automatically.`);
                // In real implementation, trigger file download here
            }, 2000);
        }
        
        // Mobile menu toggle (for very small screens)
        function toggleMobileMenu() {
            const navMenu = document.querySelector('.nav-menu');
            navMenu.classList.toggle('mobile-open');
        }
    </script>
</body>
</html>
