<?php
// Frontend for managing MikroTik routers configuration
session_start();
// Include navigation
require_once 'navigation.php';
// Security check - Add authentication if needed
$authorized = true; // Change this to your authentication logic
// Include footer
require_once 'footer.php';
if (!$authorized) {
    header('HTTP/1.0 403 Forbidden');
    exit('Access denied');
}

// Load existing configuration - FIXED
$config_file = __DIR__ . '/config.php';
$current_config = [];

if (file_exists($config_file)) {
    // Read the file and extract the routers array
    $content = file_get_contents($config_file);
    
    // Look for the $mikrotik_routers array
    if (preg_match('/\$mikrotik_routers\s*=\s*\[(.*?)\];/s', $content, $matches)) {
        $router_array_content = $matches[1];
        
        // Parse each router manually (safer than eval)
        $pattern = "/'([^']+)'\s*=>\s*\[(.*?)\]/s";
        if (preg_match_all($pattern, $router_array_content, $router_matches, PREG_SET_ORDER)) {
            foreach ($router_matches as $router_match) {
                $router_key = $router_match[1];
                $router_data = $router_match[2];
                
                // Parse individual properties
                $name = extractRouterValue($router_data, 'name');
                $host = extractRouterValue($router_data, 'host');
                $user = extractRouterValue($router_data, 'user');
                $pass = extractRouterValue($router_data, 'pass');
                $port = extractRouterValue($router_data, 'port', true);
                
                $current_config[$router_key] = [
                    'name' => $name,
                    'host' => $host,
                    'user' => $user,
                    'pass' => $pass,
                    'port' => intval($port)
                ];
            }
        }
    }
}

function extractRouterValue($data, $key, $is_numeric = false) {
    $pattern = "/'$key'\s*=>\s*'([^']+)'/";
    if ($is_numeric) {
        $pattern = "/'$key'\s*=>\s*(\d+)/";
    }
    
    if (preg_match($pattern, $data, $matches)) {
        return $matches[1];
    }
    
    return $is_numeric ? '8728' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>MikroTik Router Manager</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700&family=Rajdhani:wght@300;400;500;600&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="common.css">
    <style>
        /* Page-specific styles */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 2rem;
        }

        @media (min-width: 992px) {
            .dashboard-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        .router-list-section {
            max-height: 600px;
            overflow-y: auto;
        }

        .router-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        @media (min-width: 768px) {
            .router-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            }
        }

        .router-card {
            background: rgba(20, 20, 35, 0.4);
            border-radius: 10px;
            padding: 1.25rem;
            border: 1px solid var(--glass-border);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .router-card:hover {
            border-color: var(--neon-blue);
            box-shadow: 0 5px 15px rgba(15, 240, 252, 0.1);
            transform: translateY(-2px);
        }

        .router-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid var(--glass-border);
        }

        .router-name {
            font-family: 'Orbitron', sans-serif;
            font-size: 1.1rem;
            color: var(--neon-cyan);
        }

        .router-actions {
            display: flex;
            gap: 0.5rem;
        }

        .action-btn {
            width: 30px;
            height: 30px;
            border-radius: 6px;
            border: 1px solid var(--glass-border);
            background: rgba(20, 20, 35, 0.6);
            color: var(--light);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .action-btn:hover {
            border-color: var(--neon-blue);
            background: rgba(15, 240, 252, 0.1);
            color: var(--neon-blue);
        }

        .action-btn.delete:hover {
            border-color: var(--neon-pink);
            background: rgba(255, 0, 246, 0.1);
            color: var(--neon-pink);
        }

        .router-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem;
        }

        .detail-item {
            font-size: 0.85rem;
        }

        .detail-label {
            color: var(--light-gray);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.25rem;
        }

        .detail-value {
            color: var(--light);
            font-family: 'Inter', sans-serif;
            word-break: break-all;
            font-weight: 500;
        }

        .detail-value.host {
            font-family: 'Roboto Mono', monospace;
            font-size: 0.8rem;
            color: var(--neon-green);
        }

        /* No routers message */
        .no-routers {
            text-align: center;
            padding: 2rem;
            color: var(--light-gray);
        }

        .no-routers i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--neon-purple);
            opacity: 0.5;
        }

        .no-routers p {
            font-size: 1rem;
            margin-bottom: 0.5rem;
        }

        .router-count {
            font-family: 'Orbitron', sans-serif;
            font-size: 0.9rem;
            color: var(--neon-cyan);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--glass-border);
        }

        /* Fixed Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(5px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s ease, visibility 0.3s ease;
            padding: 1rem;
        }

        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .modal {
            background: var(--glass);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            width: 100%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            animation: modalIn 0.3s ease;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
        }

        @keyframes modalIn {
            from { opacity: 0; transform: translateY(-20px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--glass-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(10, 10, 20, 0.8);
        }

        .modal-header h3 {
            font-family: 'Orbitron', sans-serif;
            font-size: 1.2rem;
            color: var(--light);
        }

        .modal-close {
            background: none;
            border: none;
            color: var(--light-gray);
            font-size: 1.5rem;
            cursor: pointer;
            transition: var(--transition);
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
        }

        .modal-close:hover {
            color: var(--neon-pink);
            background: rgba(255, 0, 246, 0.1);
        }

        .modal-body {
            padding: 1.5rem;
        }

        .modal-footer {
            padding: 1.5rem;
            border-top: 1px solid var(--glass-border);
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            background: rgba(10, 10, 20, 0.8);
        }

        @media (max-width: 768px) {
            .router-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.75rem;
            }

            .router-actions {
                align-self: flex-end;
            }
            
            .modal {
                max-width: 95%;
                margin: 0 auto;
            }
            
            .modal-footer {
                flex-direction: column;
            }
            
            .modal-footer .btn {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .router-details {
                grid-template-columns: 1fr;
            }
            
            .modal-header, .modal-body, .modal-footer {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="particles" id="particles"></div>
    
    <div class="container">
        <header class="header">
    <div class="logo-container">
        <div class="logo">
            <i class="fas fa-network-wired logo-icon"></i>
        </div>
        <div class="site-title">
            <h1>MikroTik Router Manager</h1>
            <p class="subtitle">Configure and Manage Router Connections</p>
        </div>
    </div>
    
    <!-- Navigation Menu -->
    <?php echo renderNavigation(); ?>
    
    <div class="status-badge">
        <i class="fas fa-circle" style="font-size: 0.3rem;"></i>
        <span>Connected</span>
    </div>
</header>

        <main class="main-content">
            <div class="dashboard-grid">
                <!-- Add Router Form -->
                <div class="form-section">
                    <div class="section-header">
                        <h2>
                            <i class="fas fa-plus-circle icon"></i>
                            Add New Router
                        </h2>
                    </div>

                    <form id="routerForm" method="POST">
                        <input type="hidden" id="csrf_token" name="csrf_token" value="<?php echo bin2hex(random_bytes(32)); ?>">
                        <input type="hidden" id="router_key" name="router_key" value="">
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" for="router_name">Router Name</label>
                                <input type="text" class="form-input" id="router_name" name="router_name" required 
                                       placeholder="e.g., Office Router">
                                <span class="form-hint">Display name for identification</span>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="router_id">Router ID</label>
                                <input type="text" class="form-input" id="router_id" name="router_id" required 
                                       placeholder="e.g., router1, office_router" 
                                       pattern="[a-z0-9_]+" title="Lowercase letters, numbers, and underscores only">
                                <span class="form-hint">Used in code (lowercase, no spaces)</span>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="router_host">Host Address</label>
                                <input type="text" class="form-input" id="router_host" name="router_host" required 
                                       placeholder="e.g., router.example.com:8728">
                                <span class="form-hint">IP/Domain with port (default: 8728)</span>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="router_port">Port</label>
                                <input type="number" class="form-input" id="router_port" name="router_port" 
                                       value="8728" min="1" max="65535">
                                <span class="form-hint">MikroTik API port (default: 8728)</span>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="router_user">Username</label>
                                <input type="text" class="form-input" id="router_user" name="router_user" required 
                                       placeholder="MikroTik username">
                                <span class="form-hint">API username with read/write access</span>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="router_pass">Password</label>
                                <input type="password" class="form-input" id="router_pass" name="router_pass" required 
                                       placeholder="Password">
                                <span class="form-hint">API password</span>
                            </div>
                        </div>

                        <div class="form-buttons">
                            <button type="button" id="clearBtn" class="btn btn-secondary">
                                <i class="fas fa-times icon"></i>
                                Clear
                            </button>
                            <button type="submit" id="saveBtn" class="btn btn-primary">
                                <i class="fas fa-save icon"></i>
                                Save Router
                            </button>
                        </div>
                    </form>

                    <div id="formStatus" class="status-message"></div>
                </div>

                <!-- Router List -->
                <div class="router-list-section">
                    <div class="section-header">
                        <h2>
                            <i class="fas fa-list icon"></i>
                            Configured Routers
                        </h2>
                    </div>

                    <div class="router-count" id="routerCount">
                        <?php 
                        $count = count($current_config);
                        echo "{$count} Router" . ($count !== 1 ? 's' : '') . " Configured";
                        ?>
                    </div>

                    <div class="router-grid" id="routerList">
                        <?php if (empty($current_config)): ?>
                            <div class="no-routers">
                                <i class="fas fa-router"></i>
                                <p>No routers configured yet</p>
                                <p>Add your first router using the form</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($current_config as $key => $router): ?>
                                <div class="router-card" data-key="<?php echo htmlspecialchars($key); ?>">
                                    <div class="router-header">
                                        <div class="router-name"><?php echo htmlspecialchars($router['name']); ?></div>
                                        <div class="router-actions">
                                            <button class="action-btn edit-btn" title="Edit Router">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="action-btn delete delete-btn" title="Delete Router">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="router-details">
                                        <div class="detail-item">
                                            <div class="detail-label">ID</div>
                                            <div class="detail-value"><?php echo htmlspecialchars($key); ?></div>
                                        </div>
                                        <div class="detail-item">
                                            <div class="detail-label">Host</div>
                                            <div class="detail-value host"><?php echo htmlspecialchars($router['host']); ?></div>
                                        </div>
                                        <div class="detail-item">
                                            <div class="detail-label">Port</div>
                                            <div class="detail-value"><?php echo htmlspecialchars($router['port']); ?></div>
                                        </div>
                                        <div class="detail-item">
                                            <div class="detail-label">Username</div>
                                            <div class="detail-value"><?php echo htmlspecialchars($router['user']); ?></div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>

        <?php echo renderFooter(); ?>
    </div>

    <!-- Delete Confirmation Modal - FIXED POSITION -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal">
            <div class="modal-header">
                <h3><i class="fas fa-exclamation-triangle" style="color: var(--neon-pink); margin-right: 10px;"></i>Confirm Deletion</h3>
                <button class="modal-close" id="closeDeleteModal">&times;</button>
            </div>
            <div class="modal-body">
                <p style="font-size: 1.1rem; margin-bottom: 1rem;">Are you sure you want to delete router <strong>"<span id="deleteRouterName" style="color: var(--neon-cyan);">Router Name</span>"</strong>?</p>
                <div class="form-hint" style="padding: 0.75rem; background: rgba(255, 0, 246, 0.05); border-radius: 6px; border-left: 3px solid var(--neon-pink);">
                    <i class="fas fa-exclamation-circle" style="color: var(--neon-pink); margin-right: 8px;"></i>
                    <span>This action cannot be undone. The router configuration will be permanently removed from the system.</span>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" id="cancelDelete">
                    <i class="fas fa-times"></i>
                    Cancel
                </button>
                <button class="btn btn-primary" id="confirmDelete" style="background: linear-gradient(135deg, var(--neon-pink), #ff0055);">
                    <i class="fas fa-trash"></i>
                    Delete Router
                </button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize particles
            initParticles();
            
            // Form elements
            const routerForm = document.getElementById('routerForm');
            const routerKeyInput = document.getElementById('router_key');
            const routerNameInput = document.getElementById('router_name');
            const routerIdInput = document.getElementById('router_id');
            const routerHostInput = document.getElementById('router_host');
            const routerPortInput = document.getElementById('router_port');
            const routerUserInput = document.getElementById('router_user');
            const routerPassInput = document.getElementById('router_pass');
            const saveBtn = document.getElementById('saveBtn');
            const clearBtn = document.getElementById('clearBtn');
            const formStatus = document.getElementById('formStatus');
            
            // Router list elements
            const routerList = document.getElementById('routerList');
            const routerCount = document.getElementById('routerCount');
            
            // Modal elements
            const deleteModal = document.getElementById('deleteModal');
            const closeDeleteModal = document.getElementById('closeDeleteModal');
            const cancelDeleteBtn = document.getElementById('cancelDelete');
            const confirmDeleteBtn = document.getElementById('confirmDelete');
            const deleteRouterName = document.getElementById('deleteRouterName');
            
            let routerToDelete = null;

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

            // Generate router ID from name
            routerNameInput.addEventListener('input', function() {
                if (!routerKeyInput.value) { // Only auto-generate if not editing
                    const name = routerNameInput.value.toLowerCase()
                        .replace(/[^a-z0-9\s]/g, '')
                        .replace(/\s+/g, '_');
                    routerIdInput.value = name;
                }
            });

            // Auto-extract port from host
            routerHostInput.addEventListener('blur', function() {
                const host = routerHostInput.value;
                const portMatch = host.match(/:(\d+)$/);
                if (portMatch && !routerPortInput.value) {
                    routerPortInput.value = portMatch[1];
                }
            });

            // Clear form
            clearBtn.addEventListener('click', function() {
                routerForm.reset();
                routerKeyInput.value = '';
                routerPortInput.value = '8728';
                formStatus.className = 'status-message';
                formStatus.textContent = '';
                saveBtn.innerHTML = '<i class="fas fa-save icon"></i> Save Router';
                routerIdInput.readOnly = false;
            });

            // Edit router
            document.querySelectorAll('.edit-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const routerCard = this.closest('.router-card');
                    const routerKey = routerCard.dataset.key;
                    const routerName = routerCard.querySelector('.router-name').textContent;
                    const routerDetails = routerCard.querySelectorAll('.detail-value');
                    
                    // Populate form
                    routerKeyInput.value = routerKey;
                    routerNameInput.value = routerName;
                    routerIdInput.value = routerKey;
                    routerIdInput.readOnly = true;
                    routerHostInput.value = routerDetails[1].textContent;
                    routerPortInput.value = routerDetails[2].textContent;
                    routerUserInput.value = routerDetails[3].textContent;
                    routerPassInput.value = ''; // Password not shown for security
                    
                    saveBtn.innerHTML = '<i class="fas fa-sync icon"></i> Update Router';
                    
                    // Scroll to form
                    routerForm.scrollIntoView({ behavior: 'smooth' });
                });
            });

            // Delete router - FIXED MODAL POSITIONING
            document.querySelectorAll('.delete-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const routerCard = this.closest('.router-card');
                    routerToDelete = routerCard.dataset.key;
                    const routerName = routerCard.querySelector('.router-name').textContent;
                    
                    // Update modal content
                    deleteRouterName.textContent = routerName;
                    
                    // Show modal - FIXED: modal is now properly positioned
                    deleteModal.classList.add('active');
                    
                    // Prevent body scrolling when modal is open
                    document.body.style.overflow = 'hidden';
                });
            });

            // Close delete modal
            closeDeleteModal.addEventListener('click', closeModal);
            cancelDeleteBtn.addEventListener('click', closeModal);

            // Close modal on ESC key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeModal();
                }
            });

            // Close modal when clicking on overlay (outside modal)
            deleteModal.addEventListener('click', function(e) {
                if (e.target === deleteModal) {
                    closeModal();
                }
            });

            function closeModal() {
                deleteModal.classList.remove('active');
                routerToDelete = null;
                // Restore body scrolling
                document.body.style.overflow = 'auto';
            }

            // Confirm delete - FIXED
            confirmDeleteBtn.addEventListener('click', async function() {
                if (!routerToDelete) return;
                
                confirmDeleteBtn.classList.add('loading');
                confirmDeleteBtn.disabled = true;
                cancelDeleteBtn.disabled = true;
                
                try {
                    console.log('Deleting router:', routerToDelete);
                    
                    const response = await fetch('mikrotik_manager_backend.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            action: 'delete_router',
                            router_key: routerToDelete
                        })
                    });
                    
                    console.log('Response status:', response.status);
                    const result = await response.json();
                    console.log('Response result:', result);
                    
                    if (result.status === 'success') {
                        // Remove router card
                        const routerCard = document.querySelector(`.router-card[data-key="${routerToDelete}"]`);
                        if (routerCard) {
                            routerCard.remove();
                        }
                        
                        // Update count
                        updateRouterCount();
                        
                        // Show success message
                        showFormMessage('Router deleted successfully', 'success');
                        
                        // Close modal
                        closeModal();
                    } else {
                        showFormMessage('Error: ' + result.message, 'error');
                    }
                } catch (error) {
                    console.error('Delete error:', error);
                    showFormMessage('Network error: ' + error.message, 'error');
                } finally {
                    confirmDeleteBtn.classList.remove('loading');
                    confirmDeleteBtn.disabled = false;
                    cancelDeleteBtn.disabled = false;
                }
            });

            // Form submission
            routerForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                saveBtn.classList.add('loading');
                saveBtn.disabled = true;
                
                const formData = {
                    action: routerKeyInput.value ? 'update_router' : 'add_router',
                    router_key: routerKeyInput.value || routerIdInput.value,
                    router_name: routerNameInput.value,
                    router_host: routerHostInput.value,
                    router_port: routerPortInput.value,
                    router_user: routerUserInput.value,
                    router_pass: routerPassInput.value
                };
                
                try {
                    const response = await fetch('mikrotik_manager_backend.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(formData)
                    });
                    
                    const result = await response.json();
                    
                    if (result.status === 'success') {
                        if (formData.action === 'add_router') {
                            // Add new router card
                            addRouterCard(result.router);
                            showFormMessage('Router added successfully', 'success');
                            routerForm.reset();
                            routerPortInput.value = '8728';
                        } else {
                            // Update existing router
                            updateRouterCard(result.router);
                            showFormMessage('Router updated successfully', 'success');
                        }
                        
                        updateRouterCount();
                    } else {
                        showFormMessage('Error: ' + result.message, 'error');
                    }
                } catch (error) {
                    showFormMessage('Network error: ' + error.message, 'error');
                } finally {
                    saveBtn.classList.remove('loading');
                    saveBtn.disabled = false;
                }
            });

            // Helper functions
            function showFormMessage(message, type) {
                formStatus.textContent = message;
                formStatus.className = `status-message active ${type}`;
                
                // Auto-hide after 5 seconds
                setTimeout(() => {
                    formStatus.classList.remove('active');
                }, 5000);
            }

            function addRouterCard(router) {
                const routerCard = document.createElement('div');
                routerCard.className = 'router-card';
                routerCard.dataset.key = router.key;
                
                routerCard.innerHTML = `
                    <div class="router-header">
                        <div class="router-name">${escapeHtml(router.name)}</div>
                        <div class="router-actions">
                            <button class="action-btn edit-btn" title="Edit Router">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="action-btn delete delete-btn" title="Delete Router">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    <div class="router-details">
                        <div class="detail-item">
                            <div class="detail-label">ID</div>
                            <div class="detail-value">${escapeHtml(router.key)}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Host</div>
                            <div class="detail-value host">${escapeHtml(router.host)}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Port</div>
                            <div class="detail-value">${escapeHtml(router.port)}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Username</div>
                            <div class="detail-value">${escapeHtml(router.user)}</div>
                        </div>
                    </div>
                `;
                
                routerList.appendChild(routerCard);
                
                // Add event listeners to new buttons
                routerCard.querySelector('.edit-btn').addEventListener('click', function() {
                    const routerKey = routerCard.dataset.key;
                    const routerName = routerCard.querySelector('.router-name').textContent;
                    const routerDetails = routerCard.querySelectorAll('.detail-value');
                    
                    routerKeyInput.value = routerKey;
                    routerNameInput.value = routerName;
                    routerIdInput.value = routerKey;
                    routerIdInput.readOnly = true;
                    routerHostInput.value = routerDetails[1].textContent;
                    routerPortInput.value = routerDetails[2].textContent;
                    routerUserInput.value = routerDetails[3].textContent;
                    routerPassInput.value = '';
                    
                    saveBtn.innerHTML = '<i class="fas fa-sync icon"></i> Update Router';
                    routerForm.scrollIntoView({ behavior: 'smooth' });
                });
                
                routerCard.querySelector('.delete-btn').addEventListener('click', function() {
                    routerToDelete = routerCard.dataset.key;
                    const routerName = routerCard.querySelector('.router-name').textContent;
                    
                    deleteRouterName.textContent = routerName;
                    deleteModal.classList.add('active');
                    document.body.style.overflow = 'hidden';
                });
                
                // Remove "no routers" message if present
                const noRouters = document.querySelector('.no-routers');
                if (noRouters) {
                    noRouters.remove();
                }
            }

            function updateRouterCard(router) {
                const routerCard = document.querySelector(`.router-card[data-key="${router.key}"]`);
                if (routerCard) {
                    routerCard.querySelector('.router-name').textContent = router.name;
                    const details = routerCard.querySelectorAll('.detail-value');
                    details[0].textContent = router.key;
                    details[1].textContent = router.host;
                    details[2].textContent = router.port;
                    details[3].textContent = router.user;
                }
            }

            function updateRouterCount() {
                const count = document.querySelectorAll('.router-card').length;
                routerCount.textContent = `${count} Router${count !== 1 ? 's' : ''} Configured`;
                
                if (count === 0) {
                    routerList.innerHTML = `
                        <div class="no-routers">
                            <i class="fas fa-router"></i>
                            <p>No routers configured yet</p>
                            <p>Add your first router using the form</p>
                        </div>
                    `;
                }
            }

            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }
        });
    </script>
</body>
</html>

