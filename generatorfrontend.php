<?php 
session_start();
// Include footer
require_once 'footer.php';
// Include navigation
require_once 'navigation.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voucher Generator - MikroTik</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700&family=Rajdhani:wght@300;400;500;600&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="common.css">
    <style>
        /* Page-specific styles for Voucher Generator */
        .quick-gen-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(70px, 1fr));
            gap: 0.5rem;
            margin: 1rem 0;
        }
        
        .quick-gen-btn {
            padding: 0.5rem 0.25rem;
            background: rgba(20, 20, 35, 0.4);
            border: 1px solid var(--glass-border);
            border-radius: 6px;
            color: var(--light);
            font-family: 'Rajdhani', sans-serif;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
            font-size: 0.8rem;
            position: relative;
            overflow: hidden;
        }
        
        .quick-gen-btn:hover {
            border-color: var(--neon-blue);
            background: rgba(20, 20, 35, 0.6);
            transform: translateY(-1px);
        }
        
        .quick-gen-btn.active {
            background: linear-gradient(135deg, var(--neon-purple), var(--neon-blue));
            border-color: var(--neon-blue);
            box-shadow: 0 0 10px rgba(150, 0, 255, 0.3);
        }
        
        .result-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        
        .summary-card {
            background: rgba(20, 20, 35, 0.6);
            border-radius: 8px;
            padding: 0.75rem;
            border: 1px solid var(--glass-border);
            text-align: center;
        }
        
        .summary-card .label {
            font-size: 0.7rem;
            color: var(--light-gray);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 0.25rem;
        }
        
        .summary-card .value {
            font-family: 'Orbitron', sans-serif;
            font-size: 0.9rem;
            color: var(--neon-cyan);
        }
        
        .status-indicator {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .status-success {
            background: rgba(0, 255, 87, 0.1);
            border: 1px solid rgba(0, 255, 87, 0.3);
            color: var(--neon-green);
        }
        
        .status-warning {
            background: rgba(255, 165, 0, 0.1);
            border: 1px solid rgba(255, 165, 0, 0.3);
            color: var(--neon-orange);
        }
        
        .status-error {
            background: rgba(255, 0, 246, 0.1);
            border: 1px solid rgba(255, 0, 246, 0.3);
            color: var(--neon-pink);
        }
        
        .status-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        
        .status-success .status-dot {
            background: var(--neon-green);
        }
        
        .status-warning .status-dot {
            background: var(--neon-orange);
        }
        
        .status-error .status-dot {
            background: var(--neon-pink);
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        .result-messages {
            background: rgba(20, 20, 35, 0.6);
            border-radius: 8px;
            padding: 1rem;
            border: 1px solid var(--glass-border);
            max-height: 150px;
            overflow-y: auto;
        }
        
        .result-message {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            padding: 0.5rem;
            margin-bottom: 0.5rem;
            border-radius: 6px;
            background: rgba(0, 0, 0, 0.2);
            font-size: 0.85rem;
            line-height: 1.4;
        }
        
        .result-message:last-child {
            margin-bottom: 0;
        }
        
        .result-message.success {
            border-left: 3px solid var(--neon-green);
        }
        
        .result-message.warning {
            border-left: 3px solid var(--neon-orange);
        }
        
        .result-message.error {
            border-left: 3px solid var(--neon-pink);
        }
        
        .result-message .icon {
            font-size: 0.8rem;
            flex-shrink: 0;
            margin-top: 0.1rem;
        }
        
        .result-message.success .icon {
            color: var(--neon-green);
        }
        
        .result-message.warning .icon {
            color: var(--neon-orange);
        }
        
        .result-message.error .icon {
            color: var(--neon-pink);
        }
        
        /* Custom form layout */
        .form-full-width {
            grid-column: 1 / -1;
        }
        
        @media (min-width: 768px) {
            .form-full-width {
                grid-column: 1 / -1;
            }
        }
        
        /* Voucher preview */
        .voucher-preview {
            background: rgba(20, 20, 35, 0.4);
            border: 1px dashed var(--neon-blue);
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
            display: none;
        }
        
        .voucher-preview.active {
            display: block;
            animation: slideIn 0.3s ease;
        }
        
        .voucher-preview h4 {
            color: var(--neon-cyan);
            margin-bottom: 0.5rem;
            font-family: 'Rajdhani', sans-serif;
            font-size: 0.9rem;
        }
        
        .preview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 0.5rem;
            max-height: 200px;
            overflow-y: auto;
        }
        
        .voucher-sample {
            padding: 0.5rem;
            background: rgba(0, 0, 0, 0.2);
            border-radius: 4px;
            font-family: monospace;
            font-size: 0.8rem;
            color: var(--neon-green);
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="particles" id="particles"></div>
    
    <div class="container">
        <!-- Header with Navigation -->
        <header class="header">
            <div class="logo-container">
                <div class="logo">
                    <i class="fas fa-key logo-icon"></i>
                </div>
                <div class="site-title">
                    <h1>Voucher Generator</h1>
                    <p class="subtitle">Create Bulk Voucher Codes</p>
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
            <div class="section-header">
                <h2>
                    <i class="fas fa-bolt icon"></i>
                    Generate Vouchers
                </h2>
            </div>
            
            <!-- Main Form -->
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="router">
                        <i class="fas fa-server"></i> Select Router
                    </label>
                    <select class="form-select" id="router" required>
                        <option value="" disabled selected>Select Router</option>
                        <!-- Options will be populated by JavaScript -->
                    </select>
                    <span class="form-hint">Choose the MikroTik router</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="hotspotServer">
                        <i class="fas fa-wifi"></i> Hotspot Server
                    </label>
                    <select class="form-select" id="hotspotServer" required disabled>
                        <option value="" disabled selected>Select router first</option>
                    </select>
                    <span class="form-hint">Select hotspot server</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="profile">
                        <i class="fas fa-user-tag"></i> Profile
                    </label>
                    <select class="form-select" id="profile" required disabled>
                        <option value="" disabled selected>Select router first</option>
                    </select>
                    <span class="form-hint">Choose user profile</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="voucherPrefix">
                        <i class="fas fa-hashtag"></i> Voucher Prefix
                    </label>
                    <input type="text" class="form-input" id="voucherPrefix" placeholder="VOUCH" maxlength="10">
                    <span class="form-hint">Optional prefix for voucher codes</span>
                </div>
            </div>

            <!-- Quick Generate Buttons -->
            <div class="form-group form-full-width">
                <label class="form-label">
                    <i class="fas fa-bolt"></i> Quick Generate (90 Vouchers)
                </label>
                <div class="quick-gen-grid" id="quickGenButtons">
                    <button class="quick-gen-btn" data-days="1">1 Day</button>
                    <button class="quick-gen-btn" data-days="2">2 Days</button>
                    <button class="quick-gen-btn" data-days="5">5 Days</button>
                    <button class="quick-gen-btn" data-days="7">7 Days</button>
                    <button class="quick-gen-btn" data-days="10">10 Days</button>
                    <button class="quick-gen-btn" data-days="15">15 Days</button>
                    <button class="quick-gen-btn" data-days="20">20 Days</button>
                    <button class="quick-gen-btn" data-days="30">30 Days</button>
                </div>
            </div>

            <!-- Custom Settings -->
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="voucherCount">
                        <i class="fas fa-copy"></i> Voucher Count
                    </label>
                    <input type="number" class="form-input" id="voucherCount" min="1" max="1000" value="90" required>
                    <span class="form-hint">Max: 1000 vouchers per batch</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="uptime">
                        <i class="fas fa-clock"></i> Duration (Days)
                    </label>
                    <input type="number" class="form-input" id="uptime" min="1" max="365" value="1" required>
                    <span class="form-hint">Max: 365 days validity</span>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="btn-group">
                <button class="btn btn-secondary" id="fetchBtn">
                    <i class="fas fa-sync-alt icon"></i>
                    Refresh Data
                </button>
                <button class="btn btn-primary" id="generateBtn">
                    <i class="fas fa-bolt icon"></i>
                    Generate Vouchers
                </button>
                <button class="btn btn-success" id="previewBtn">
                    <i class="fas fa-eye icon"></i>
                    Preview
                </button>
            </div>
            
            <!-- Results Section -->
            <div class="results-section" id="resultsSection" style="display: none; margin-top: 2rem;">
                <div class="section-header">
                    <h2>
                        <i class="fas fa-clipboard-check icon"></i>
                        Generation Results
                    </h2>
                </div>
                
                <div id="statusIndicator" class="status-indicator" style="display: none;">
                    <span class="status-dot"></span>
                    <span id="statusText">Processing...</span>
                </div>

                <div class="result-summary" id="resultSummary"></div>

                <div class="result-messages" id="resultMessages"></div>
                
                <div class="btn-group" style="margin-top: 1rem;">
                    <button class="btn btn-secondary" onclick="hideResults()">
                        <i class="fas fa-times icon"></i>
                        Close Results
                    </button>
                    <button class="btn btn-primary" id="downloadPdfBtn" style="display: none;">
                        <i class="fas fa-download icon"></i>
                        Download PDF
                    </button>
                </div>
            </div>
        </main>
        
        <?php echo renderFooter(); ?>
    </div>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner"></div>
        <div class="loading-text" id="loadingText">Processing...</div>
    </div>

    <script src="https://unpkg.com/pdf-lib@1.17.1/dist/pdf-lib.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/downloadjs/1.4.8/download.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize
            setCurrentYear();
            initParticles();
            fetchRouters();
            setupEventListeners();
            updatePreview();
        });

        // Global variables
        let csrfToken = '';
        let currentVouchers = [];
        let pdfBlob = null;

        // Set current year
        function setCurrentYear() {
            document.getElementById('currentYear').textContent = new Date().getFullYear();
        }
        
        // Initialize particles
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

        // Setup event listeners
        function setupEventListeners() {
            // Quick generate buttons
            document.querySelectorAll('.quick-gen-btn').forEach(btn => {
                btn.addEventListener('click', handleQuickGenerate);
            });

            // Router change event
            document.getElementById('router').addEventListener('change', handleRouterChange);

            // Fetch button
            document.getElementById('fetchBtn').addEventListener('click', () => {
                fetchRouters();
                showMessage('Refreshing router data...', 'info');
            });

            // Generate button
            document.getElementById('generateBtn').addEventListener('click', handleGenerate);
            
            // Preview button
            document.getElementById('previewBtn').addEventListener('click', updatePreview);
            
            // Download PDF button
            document.getElementById('downloadPdfBtn').addEventListener('click', downloadPdf);
            
            // Input changes that should update preview
            document.getElementById('voucherPrefix').addEventListener('input', updatePreview);
            document.getElementById('voucherCount').addEventListener('input', updatePreview);
            document.getElementById('uptime').addEventListener('input', updatePreview);
        }

        // Quick generate handler
        function handleQuickGenerate(e) {
            const days = parseInt(e.target.dataset.days);
            
            // Set form values
            document.getElementById('voucherCount').value = 90;
            document.getElementById('uptime').value = days;
            
            // Highlight active button
            document.querySelectorAll('.quick-gen-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            e.target.classList.add('active');
            
            // Update preview
            updatePreview();
            
            showMessage(`Set to generate 90 vouchers for ${days} day${days > 1 ? 's' : ''}`, 'info');
        }

        // Handle router change
        async function handleRouterChange(e) {
            const router = e.target.value;
            if (!router) return;

            showLoading('Fetching profiles and servers...');
            
            try {
                const response = await fetch('generatorbackend.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'fetch_profiles_and_servers',
                        router
                    })
                });

                const result = await response.json();

                if (result.status === 'success') {
                    updateProfileSelect(result.profiles);
                    updateServerSelect(result.hotspotServers);
                    showMessage('Router data loaded successfully', 'success');
                    updatePreview();
                } else {
                    showMessage('Error loading data: ' + result.message, 'error');
                }
            } catch (error) {
                showMessage('Network error: ' + error.message, 'error');
            } finally {
                hideLoading();
            }
        }

        // Handle generate
        async function handleGenerate() {
            const router = document.getElementById('router').value;
            const hotspotServer = document.getElementById('hotspotServer').value;
            const profile = document.getElementById('profile').value;
            const voucherCount = parseInt(document.getElementById('voucherCount').value);
            const voucherPrefix = document.getElementById('voucherPrefix').value.trim();
            const uptime = parseInt(document.getElementById('uptime').value);

            // Validation
            if (!router) {
                showMessage('Please select a router', 'error');
                return;
            }
            if (!hotspotServer) {
                showMessage('Please select a hotspot server', 'error');
                return;
            }
            if (!profile) {
                showMessage('Please select a profile', 'error');
                return;
            }
            if (isNaN(voucherCount) || voucherCount < 1 || voucherCount > 1000) {
                showMessage('Please enter a valid number of vouchers (1-1000)', 'error');
                return;
            }
            if (isNaN(uptime) || uptime < 1 || uptime > 365) {
                showMessage('Please enter valid duration (1-365 days)', 'error');
                return;
            }

            // Show loading state
            const generateBtn = document.getElementById('generateBtn');
            generateBtn.classList.add('loading');
            
            // Show results section
            showResultsSection();

            try {
                const response = await fetch('generatorbackend.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'generate_vouchers',
                        router,
                        hotspotServer,
                        profile,
                        voucherCount,
                        voucherPrefix,
                        uptime
                    })
                });

                const result = await response.json();
                
                if (result.status === 'success' || result.status === 'partial') {
                    // Store generated vouchers
                    currentVouchers = result.vouchers;
                    
                    // Generate PDF
                    showLoading('Creating PDF...');
                    pdfBlob = await generatePdf(result.vouchers, result.identity);
                    hideLoading();
                    
                    // Show download button
                    document.getElementById('downloadPdfBtn').style.display = 'flex';
                    
                    // Display results
                    displayGenerationResults(result, voucherCount);
                } else {
                    showGenerationError(result.message);
                }
            } catch (error) {
                showGenerationError('Network error: ' + error.message);
            } finally {
                generateBtn.classList.remove('loading');
            }
        }
        
        // Update voucher preview
        function updatePreview() {
            const voucherPrefix = document.getElementById('voucherPrefix').value.trim();
            const voucherCount = parseInt(document.getElementById('voucherCount').value) || 0;
            const uptime = parseInt(document.getElementById('uptime').value) || 1;
            
            if (voucherCount > 0) {
                document.getElementById('voucherPreview').classList.add('active');
                const previewGrid = document.getElementById('previewGrid');
                previewGrid.innerHTML = '';
                
                // Generate sample vouchers (first 5 or up to voucherCount)
                const sampleCount = Math.min(5, voucherCount);
                for (let i = 1; i <= sampleCount; i++) {
                    const voucherCode = generateVoucherCode(voucherPrefix, i);
                    const voucherDiv = document.createElement('div');
                    voucherDiv.className = 'voucher-sample';
                    voucherDiv.textContent = `${voucherCode} (${uptime} day${uptime > 1 ? 's' : ''})`;
                    previewGrid.appendChild(voucherDiv);
                }
                
                if (voucherCount > 5) {
                    const moreDiv = document.createElement('div');
                    moreDiv.className = 'voucher-sample';
                    moreDiv.textContent = `... and ${voucherCount - 5} more`;
                    previewGrid.appendChild(moreDiv);
                }
            } else {
                document.getElementById('voucherPreview').classList.remove('active');
            }
        }
        
        // Generate sample voucher code
        function generateVoucherCode(prefix, index) {
            const randomPart = Math.random().toString(36).substr(2, 6).toUpperCase();
            if (prefix) {
                return `${prefix}-${index.toString().padStart(3, '0')}-${randomPart}`;
            }
            return `${index.toString().padStart(3, '0')}-${randomPart}`;
        }

        // Fetch routers
        async function fetchRouters() {
            try {
                const response = await fetch('generatorbackend.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'get_routers'
                    })
                });

                const result = await response.json();
                if (result.status === 'success') {
                    updateRouterSelect(result.routers);
                    showMessage('Routers loaded successfully', 'success');
                } else {
                    showMessage('Error loading routers: ' + result.message, 'error');
                }
            } catch (error) {
                showMessage('Network error: ' + error.message, 'error');
            }
        }

        // Update select elements
        function updateRouterSelect(routers) {
            const select = document.getElementById('router');
            select.innerHTML = '<option value="" disabled selected>Select Router</option>';
            routers.forEach(router => {
                const option = document.createElement('option');
                option.value = router.id;
                option.textContent = router.name;
                select.appendChild(option);
            });
        }

        function updateProfileSelect(profiles) {
            const select = document.getElementById('profile');
            select.innerHTML = '<option value="" disabled selected>Select Profile</option>';
            profiles.forEach(profile => {
                const option = document.createElement('option');
                option.value = profile;
                option.textContent = profile;
                select.appendChild(option);
            });
            select.disabled = false;
        }

        function updateServerSelect(servers) {
            const select = document.getElementById('hotspotServer');
            select.innerHTML = '<option value="" disabled selected>Select Hotspot Server</option>';
            servers.forEach(server => {
                const option = document.createElement('option');
                option.value = server;
                option.textContent = server;
                select.appendChild(option);
            });
            select.disabled = false;
        }

        // Display results
        function displayGenerationResults(result, requestedCount) {
            const routerSelect = document.getElementById('router');
            const routerName = routerSelect.options[routerSelect.selectedIndex].text;
            const hotspotServer = document.getElementById('hotspotServer').value;
            const profile = document.getElementById('profile').value;

            // Set status
            const statusIndicator = document.getElementById('statusIndicator');
            statusIndicator.style.display = 'flex';
            statusIndicator.className = 'status-indicator ' + 
                (result.status === 'success' ? 'status-success' : 
                 result.status === 'partial' ? 'status-warning' : 'status-error');
            
            document.getElementById('statusText').textContent = 
                result.status === 'success' ? 'Success' : 
                result.status === 'partial' ? 'Partial Success' : 'Error';

            // Update summary
            const summaryHtml = `
                <div class="summary-card">
                    <div class="label">Router</div>
                    <div class="value">${escapeHtml(routerName)}</div>
                </div>
                <div class="summary-card">
                    <div class="label">Generated</div>
                    <div class="value">${result.vouchers.length}</div>
                </div>
                <div class="summary-card">
                    <div class="label">Profile</div>
                    <div class="value">${escapeHtml(profile)}</div>
                </div>
                <div class="summary-card">
                    <div class="label">Server</div>
                    <div class="value">${escapeHtml(hotspotServer)}</div>
                </div>
            `;
            document.getElementById('resultSummary').innerHTML = summaryHtml;

            // Update messages
            const messagesDiv = document.getElementById('resultMessages');
            messagesDiv.innerHTML = '';

            if (result.message) {
                addResultMessage(result.message, result.status);
            }

            if (result.status === 'partial') {
                addResultMessage(`Generated ${result.vouchers.length} of ${requestedCount} vouchers`, 'warning');
                addResultMessage(`Duplicates skipped: ${requestedCount - result.vouchers.length}`, 'warning');
            }

            if (result.vouchers.length > 0) {
                addResultMessage(`${result.vouchers.length} vouchers created successfully`, 'success');
                addResultMessage('Click "Download PDF" to get printable vouchers', 'info');
            }

            // Scroll to results
            document.getElementById('resultsSection').scrollIntoView({ 
                behavior: 'smooth', 
                block: 'start' 
            });
        }

        function addResultMessage(text, type) {
            const messagesDiv = document.getElementById('resultMessages');
            const messageDiv = document.createElement('div');
            messageDiv.className = `result-message ${type}`;
            
            let iconClass = 'fas fa-info-circle';
            if (type === 'success') iconClass = 'fas fa-check-circle';
            if (type === 'warning') iconClass = 'fas fa-exclamation-triangle';
            if (type === 'error') iconClass = 'fas fa-times-circle';
            
            messageDiv.innerHTML = `
                <i class="${iconClass} icon"></i>
                <div class="text">${text}</div>
            `;
            
            messagesDiv.appendChild(messageDiv);
        }

        function showGenerationError(message) {
            const statusIndicator = document.getElementById('statusIndicator');
            statusIndicator.style.display = 'flex';
            statusIndicator.className = 'status-indicator status-error';
            document.getElementById('statusText').textContent = 'Error';
            
            const messagesDiv = document.getElementById('resultMessages');
            messagesDiv.innerHTML = '';
            addResultMessage(message, 'error');
            
            document.getElementById('resultsSection').scrollIntoView({ 
                behavior: 'smooth', 
                block: 'start' 
            });
        }

        // Show/hide results section
        function showResultsSection() {
            document.getElementById('resultsSection').style.display = 'block';
        }
        
        function hideResults() {
            document.getElementById('resultsSection').style.display = 'none';
        }

        // Show/hide loading
        function showLoading(text) {
            const overlay = document.getElementById('loadingOverlay');
            overlay.querySelector('.loading-text').textContent = text || 'Processing...';
            overlay.classList.add('active');
        }

        function hideLoading() {
            document.getElementById('loadingOverlay').classList.remove('active');
        }

        // Show message
        function showMessage(message, type = 'info') {
            const messagesDiv = document.getElementById('resultMessages');
            if (!messagesDiv) return;
            
            messagesDiv.innerHTML = '';
            addResultMessage(message, type);
            showResultsSection();
        }
        
        // Download PDF
        function downloadPdf() {
            if (!pdfBlob) {
                showMessage('No PDF available to download', 'error');
                return;
            }
            
            const router = document.getElementById('router').value;
            const profile = document.getElementById('profile').value;
            const count = currentVouchers.length;
            
            const filename = `Vouchers_${router}_${profile}_${count}_${Date.now()}.pdf`;
            download(pdfBlob, filename, "application/pdf");
            
            showMessage('PDF download started', 'success');
        }

        // PDF Generation
        async function generatePdf(vouchers, identity) {
            const { PDFDocument, StandardFonts, rgb } = PDFLib;

            try {
                const pdfDoc = await PDFDocument.create();
                let page = pdfDoc.addPage([595, 842]); // A4 size

                // Try to load logo
                const logoUrl = 'http://www.mkapp.fwh.is/zakir/image.png';
                let logoImage;
                
                try {
                    const logoResponse = await fetch(logoUrl);
                    if (logoResponse.ok) {
                        const logoArrayBuffer = await logoResponse.arrayBuffer();
                        const header = new Uint8Array(logoArrayBuffer).subarray(0, 4);
                        const headerStr = Array.from(header).map(b => b.toString(16).padStart(2, '0')).join('').toUpperCase();
                        
                        if (headerStr.includes('89504E47')) {
                            logoImage = await pdfDoc.embedPng(logoArrayBuffer);
                        } else if (headerStr.includes('FFD8FF')) {
                            logoImage = await pdfDoc.embedJpg(logoArrayBuffer);
                        }
                    }
                } catch (error) {
                    console.log('Logo not loaded:', error.message);
                }

                const pageWidth = page.getWidth();
                const pageHeight = page.getHeight();
                const margin = 20;
                const spacing = 10;

                const columns = 3;
                const rows = 10;
                const voucherWidth = (pageWidth - 2 * margin - (columns - 1) * spacing) / columns;
                const voucherHeight = (pageHeight - 2 * margin - (rows - 1) * spacing) / rows;

                const font = await pdfDoc.embedFont(StandardFonts.Helvetica);
                const fontBold = await pdfDoc.embedFont(StandardFonts.HelveticaBold);

                // Get current month
                const monthNames = ["January", "February", "March", "April", "May", "June",
                                "July", "August", "September", "October", "November", "December"];
                const currentMonth = monthNames[new Date().getMonth()];

                // Get form values
                const routerSelect = document.getElementById('router');
                const routerName = routerSelect.options[routerSelect.selectedIndex].text;
                const hotspotServer = document.getElementById('hotspotServer').value;
                const profile = document.getElementById('profile').value;
                const uptime = document.getElementById('uptime').value;

                for (let i = 0; i < vouchers.length; i++) {
                    const voucher = vouchers[i];
                    
                    // New page every 30 vouchers
                    if (i > 0 && i % (columns * rows) === 0) {
                        page = pdfDoc.addPage([595, 842]);
                    }
                    
                    // Calculate position
                    const indexOnPage = i % (columns * rows);
                    const col = indexOnPage % columns;
                    const row = Math.floor(indexOnPage / columns);
                    
                    const x = margin + col * (voucherWidth + spacing);
                    const y = pageHeight - margin - (row + 1) * (voucherHeight + spacing);
                    
                    // Draw voucher border
                    page.drawRectangle({
                        x,
                        y,
                        width: voucherWidth,
                        height: voucherHeight,
                        borderColor: rgb(0, 0, 0),
                        borderWidth: 1,
                    });

                    // Draw logo if available
                    if (logoImage) {
                        const logoWidth = 20;
                        const logoHeight = 20;
                        page.drawImage(logoImage, {
                            x: x + voucherWidth - logoWidth - 5,
                            y: y + voucherHeight - logoHeight - 5,
                            width: logoWidth,
                            height: logoHeight,
                        });
                    }

                    // Draw voucher info
                    const routerServerText = `${routerName} - ${hotspotServer}`;
                    page.drawText(routerServerText, {
                        x: x + 10,
                        y: y + voucherHeight - 25,
                        size: 7,
                        font,
                        color: rgb(0, 0, 0),
                    });

                    page.drawText(`Voucher No.: ${voucher.voucherNo}`, {
                        x: x + 10,
                        y: y + voucherHeight - 45,
                        size: 9,
                        font: fontBold,
                        color: rgb(0, 0, 0),
                    });

                    page.drawText(`Profile: ${profile} (${uptime} days)`, {
                        x: x + 10,
                        y: y + voucherHeight - 65,
                        size: 7,
                        font,
                        color: rgb(0, 0, 0),
                    });

                    // Draw month and serial
                    page.drawText(currentMonth, {
                        x: x + voucherWidth - 60,
                        y: y + voucherHeight - 65,
                        size: 7,
                        font,
                        color: rgb(0.5, 0.5, 0.5, 0.3),
                    });

                    page.drawText(`[${i + 1}]`, {
                        x: x + voucherWidth - 25,
                        y: y + voucherHeight - 65,
                        size: 7,
                        font,
                        color: rgb(0, 0, 0),
                    });
                }

                const pdfBytes = await pdfDoc.save();
                return new Blob([pdfBytes], { type: 'application/pdf' });
            } catch (error) {
                console.error('PDF generation error:', error);
                showMessage('Error generating PDF: ' + error.message, 'error');
                return null;
            }
        }
        
        // Escape HTML function
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Initialize router status check
        function checkRouterStatus() {
            const routerSelect = document.getElementById('router');
            if (routerSelect.value) {
                // Simulate status check (replace with actual API call)
                setTimeout(() => {
                    const statusBadge = document.querySelector('.status-badge');
                    statusBadge.innerHTML = '<i class="fas fa-circle" style="font-size: 0.3rem;"></i> <span>Connected</span>';
                }, 500);
            }
        }
        
        // Initialize router status check on change
        document.getElementById('router').addEventListener('change', checkRouterStatus);
    </script>
</body>
</html>
