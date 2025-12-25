<?php
// resetfrontend.php
session_start();
require_once 'config.php';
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
    <title>Voucher Reset - MikroTik</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700&family=Rajdhani:wght@300;400;500;600&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="common.css">
    <!-- Page-specific styles can go here -->
    <style>
        /* Page-specific styles */
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem;
            border-radius: 10px;
            background: rgba(20, 20, 35, 0.4);
            border: 1px solid var(--glass-border);
            cursor: pointer;
            transition: var(--transition);
            margin-bottom: 1.25rem;
        }
        
        .checkbox-group:hover {
            border-color: var(--neon-blue);
            background: rgba(20, 20, 35, 0.6);
        }
        
        .checkbox-input {
            display: none;
        }
        
        .checkbox-box {
            width: 20px;
            height: 20px;
            border-radius: 4px;
            border: 2px solid var(--neon-purple);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: var(--transition);
        }
        
        .checkbox-input:checked + .checkbox-box {
            background: var(--neon-purple);
            border-color: var(--neon-purple);
            box-shadow: 0 0 10px rgba(150, 0, 255, 0.3);
        }
        
        .checkbox-box::after {
            content: '✓';
            color: white;
            font-size: 0.8rem;
            display: none;
        }
        
        .checkbox-input:checked + .checkbox-box::after {
            display: block;
        }
        
        .checkbox-label {
            color: var(--light);
            font-size: 0.9rem;
            font-family: 'Rajdhani', sans-serif;
            font-weight: 500;
        }
        
        .result-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        
        .result-card {
            background: rgba(20, 20, 35, 0.6);
            border-radius: 8px;
            padding: 0.75rem;
            border: 1px solid var(--glass-border);
            text-align: center;
        }
        
        .result-card .label {
            font-size: 0.7rem;
            color: var(--light-gray);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 0.25rem;
        }
        
        .result-card .value {
            font-family: 'Orbitron', sans-serif;
            font-size: 0.9rem;
            color: var(--neon-cyan);
            word-break: break-all;
        }
        
        .result-messages {
            background: rgba(20, 20, 35, 0.6);
            border-radius: 10px;
            padding: 1rem;
            border: 1px solid var(--glass-border);
            max-height: 200px;
            overflow-y: auto;
        }
        
        .result-message {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.5rem;
            margin-bottom: 0.5rem;
            border-radius: 6px;
            background: rgba(0, 0, 0, 0.2);
        }
        
        .result-message:last-child {
            margin-bottom: 0;
        }
        
        .result-message.success {
            border-left: 3px solid var(--neon-green);
        }
        
        .result-message.error {
            border-left: 3px solid var(--neon-pink);
        }
        
        .result-message.warning {
            border-left: 3px solid var(--neon-orange);
        }
        
        .result-message .icon {
            font-size: 0.9rem;
            flex-shrink: 0;
            margin-top: 0.1rem;
        }
        
        .result-message.success .icon {
            color: var(--neon-green);
        }
        
        .result-message.error .icon {
            color: var(--neon-pink);
        }
        
        .result-message.warning .icon {
            color: var(--neon-orange);
        }
        
        .result-message .text {
            font-size: 0.85rem;
            line-height: 1.4;
            flex: 1;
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
        
        .status-error {
            background: rgba(255, 0, 246, 0.1);
            border: 1px solid rgba(255, 0, 246, 0.3);
            color: var(--neon-pink);
        }
        
        .status-warning {
            background: rgba(255, 165, 0, 0.1);
            border: 1px solid rgba(255, 165, 0, 0.3);
            color: var(--neon-orange);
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
        
        .status-error .status-dot {
            background: var(--neon-pink);
        }
        
        .status-warning .status-dot {
            background: var(--neon-orange);
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        /* MAC address input formatting */
        #macAddress {
            font-family: 'Courier New', monospace;
            letter-spacing: 1px;
        }
        
        @media (max-width: 768px) {
            .result-grid {
                grid-template-columns: 1fr;
                gap: 0.5rem;
            }
            
            .result-messages {
                max-height: 150px;
            }
        }
        
        @media (max-width: 480px) {
            .checkbox-group {
                padding: 0.5rem;
            }
        }
        
        /* Scrollbar styling */
        .result-messages::-webkit-scrollbar {
            width: 4px;
        }
        
        .result-messages::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.2);
            border-radius: 2px;
        }
        
        .result-messages::-webkit-scrollbar-thumb {
            background: var(--neon-blue);
            border-radius: 2px;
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
                    <i class="fas fa-redo logo-icon"></i>
                </div>
                <div class="site-title">
                    <h1>MikroTik Manager</h1>
                    <p class="subtitle">Voucher Reset & Management</p>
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
            <!-- Your page content here -->
            <div class="section-header">
                <h2>
                    <i class="fas fa-sync-alt icon"></i>
                    Voucher Reset
                </h2>
                <p style="color: var(--light-gray); font-size: 0.9rem; margin-top: 0.5rem;">
                    Reset voucher usage or block access temporarily
                </p>
            </div>
            
            <form id="voucherForm">
                <input type="hidden" id="csrf_token" name="csrf_token">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="router">
                            <i class="fas fa-server"></i> Router
                        </label>
                        <select class="form-select" id="router" required>
                            <option value="" disabled selected>Select Router</option>
                            <?php foreach ($mikrotik_routers as $key => $router): ?>
                                <option value="<?= htmlspecialchars($key) ?>">
                                    <?= htmlspecialchars($router['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="voucherId">
                            <i class="fas fa-key"></i> Voucher ID
                        </label>
                        <input type="text" class="form-input" id="voucherId" placeholder="Enter Voucher ID">
                        <span class="form-hint">Leave blank if you only have MAC Address</span>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="macAddress">
                            <i class="fas fa-network-wired"></i> MAC Address
                        </label>
                        <input type="text" class="form-input" id="macAddress" placeholder="00:11:22:33:44:55">
                        <span class="form-hint">Format: XX:XX:XX:XX:XX:XX</span>
                    </div>
                </div>
                
                <label class="checkbox-group">
                    <input type="checkbox" class="checkbox-input" id="disableVoucher">
                    <span class="checkbox-box"></span>
                    <span class="checkbox-label">
                        <i class="fas fa-ban" style="color: var(--neon-pink); margin-right: 0.5rem;"></i>
                        Disable Voucher (Block Access)
                    </span>
                </label>
                
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="fas fa-sync-alt icon"></i>
                        Process Voucher
                    </button>
                    <button type="button" class="btn btn-secondary" id="clearBtn">
                        <i class="fas fa-times icon"></i>
                        Clear Form
                    </button>
                </div>
            </form>
            
            <!-- Results Section -->
            <div class="results-section" id="resultsSection" style="display: none; margin-top: 2rem;">
                <div class="section-header">
                    <h2>
                        <i class="fas fa-clipboard-check icon"></i>
                        Operation Results
                    </h2>
                </div>
                
                <div id="statusIndicator" class="status-indicator" style="display: none;">
                    <span class="status-dot"></span>
                    <span id="statusText">Processing...</span>
                </div>
                
                <div class="result-grid" id="resultGrid"></div>
                
                <div class="result-messages" id="resultMessages"></div>
                
                <div class="btn-group" style="margin-top: 1rem;">
                    <button class="btn btn-secondary" onclick="hideResults()">
                        <i class="fas fa-times icon"></i>
                        Close Results
                    </button>
                </div>
            </div>
        </main>
        
        <?php echo renderFooter(); ?>
        </footer>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize particles
            initParticles();
            
            // Set current year
            document.getElementById('currentYear').textContent = new Date().getFullYear();
            
            // Initialize CSRF token
            fetchCsrfToken();
            
            // Set up event listeners
            setupEventListeners();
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
        
        function fetchCsrfToken() {
            fetch('resetbackend.php?action=csrf_token')
                .then(response => response.json())
                .then(data => {
                    if (data.token) {
                        document.getElementById('csrf_token').value = data.token;
                    }
                })
                .catch(error => {
                    console.error('Error fetching CSRF token:', error);
                });
        }
        
        function setupEventListeners() {
            const form = document.getElementById('voucherForm');
            const submitBtn = document.getElementById('submitBtn');
            const clearBtn = document.getElementById('clearBtn');
            const macInput = document.getElementById('macAddress');
            
            // Form submission
            form.addEventListener('submit', handleFormSubmit);
            
            // Clear form
            clearBtn.addEventListener('click', clearForm);
            
            // MAC address auto-formatting
            macInput.addEventListener('input', formatMacAddress);
            
            // Input validation styling
            document.querySelectorAll('.form-input, .form-select').forEach(input => {
                input.addEventListener('blur', function() {
                    if (this.value.trim() !== '') {
                        this.style.borderColor = 'var(--neon-green)';
                    } else {
                        this.style.borderColor = 'var(--glass-border)';
                    }
                });
            });
        }
        
        async function handleFormSubmit(e) {
            e.preventDefault();
            
            const voucherId = document.getElementById('voucherId').value.trim();
            const macAddress = document.getElementById('macAddress').value.trim();
            const router = document.getElementById('router').value;
            const disableVoucher = document.getElementById('disableVoucher').checked;
            const csrfToken = document.getElementById('csrf_token').value;
            
            // Validation
            if (!voucherId && !macAddress) {
                showError('Please enter either Voucher ID or MAC Address');
                return;
            }
            
            if (macAddress && !isValidMAC(macAddress)) {
                showError('Invalid MAC address format. Use: XX:XX:XX:XX:XX:XX');
                return;
            }
            
            if (!router) {
                showError('Please select a router');
                return;
            }
            
            // Show loading state
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.classList.add('loading');
            showResultsSection();
            
            const formData = {
                csrf_token: csrfToken,
                router: router,
                voucher_id: voucherId,
                mac_address: macAddress,
                remove_cookies: true,
                disable_voucher: disableVoucher
            };
            
            try {
                const response = await fetch('resetbackend.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(formData)
                });
                
                const result = await response.json();
                displayResults(result);
                
            } catch (error) {
                displayError('Network error: ' + error.message);
            } finally {
                submitBtn.classList.remove('loading');
            }
        }
        
        function formatMacAddress(e) {
            let value = e.target.value.toUpperCase().replace(/[^A-F0-9]/g, '');
            if (value.length > 12) value = value.substr(0, 12);
            
            // Format as XX:XX:XX:XX:XX:XX
            let formatted = '';
            for (let i = 0; i < value.length; i++) {
                if (i > 0 && i % 2 === 0) {
                    formatted += ':';
                }
                formatted += value[i];
            }
            
            e.target.value = formatted;
        }
        
        function isValidMAC(mac) {
            const macRegex = /^([0-9A-Fa-f]{2}[:-]){5}([0-9A-Fa-f]{2})$/;
            return macRegex.test(mac);
        }
        
        function clearForm() {
            document.getElementById('voucherForm').reset();
            hideResults();
            
            // Reset input borders
            document.querySelectorAll('.form-input, .form-select').forEach(input => {
                input.style.borderColor = 'var(--glass-border)';
            });
        }
        
        function showResultsSection() {
            const resultsSection = document.getElementById('resultsSection');
            resultsSection.style.display = 'block';
            
            // Reset results
            document.getElementById('resultGrid').innerHTML = '';
            document.getElementById('resultMessages').innerHTML = '';
            document.getElementById('statusIndicator').style.display = 'none';
        }
        
        function hideResults() {
            document.getElementById('resultsSection').style.display = 'none';
        }
        
        function displayResults(result) {
            const statusIndicator = document.getElementById('statusIndicator');
            const statusText = document.getElementById('statusText');
            const resultGrid = document.getElementById('resultGrid');
            const resultMessages = document.getElementById('resultMessages');
            
            // Show status indicator
            statusIndicator.style.display = 'flex';
            
            // Set status based on result
            if (result.status === 'success') {
                statusIndicator.className = 'status-indicator status-success';
                statusText.textContent = 'Success';
            } else if (result.status === 'error') {
                statusIndicator.className = 'status-indicator status-error';
                statusText.textContent = 'Error';
            } else if (result.status === 'archived') {
                statusIndicator.className = 'status-indicator status-warning';
                statusText.textContent = 'Warning';
            } else {
                statusIndicator.className = 'status-indicator';
                statusText.textContent = 'Processing...';
            }
            
            // Display result grid
            if (result.display_name) {
                resultGrid.innerHTML = `
                    <div class="result-card">
                        <div class="label">Router</div>
                        <div class="value">${escapeHtml(result.display_name)}</div>
                    </div>
                    <div class="result-card">
                        <div class="label">Status</div>
                        <div class="value">${result.status.toUpperCase()}</div>
                    </div>
                `;
            }
            
            // Display messages
            if (result.lines && result.lines.length > 0) {
                result.lines.forEach(line => {
                    const messageDiv = document.createElement('div');
                    messageDiv.className = `result-message ${result.status}`;
                    
                    let iconClass = 'fas fa-info-circle';
                    if (result.status === 'success') {
                        iconClass = 'fas fa-check-circle';
                    } else if (result.status === 'error') {
                        iconClass = 'fas fa-times-circle';
                    } else if (result.status === 'archived') {
                        iconClass = 'fas fa-exclamation-circle';
                    }
                    
                    messageDiv.innerHTML = `
                        <i class="${iconClass} icon"></i>
                        <div class="text">${escapeHtml(line.content)}</div>
                    `;
                    
                    resultMessages.appendChild(messageDiv);
                });
            } else if (result.message) {
                const messageDiv = document.createElement('div');
                messageDiv.className = `result-message ${result.status}`;
                messageDiv.innerHTML = `
                    <i class="fas fa-info-circle icon"></i>
                    <div class="text">${escapeHtml(result.message)}</div>
                `;
                resultMessages.appendChild(messageDiv);
            }
            
            // Scroll to results
            document.getElementById('resultsSection').scrollIntoView({ 
                behavior: 'smooth', 
                block: 'start' 
            });
        }
        
        function displayError(message) {
            const resultMessages = document.getElementById('resultMessages');
            const statusIndicator = document.getElementById('statusIndicator');
            const statusText = document.getElementById('statusText');
            
            statusIndicator.style.display = 'flex';
            statusIndicator.className = 'status-indicator status-error';
            statusText.textContent = 'Error';
            
            const errorDiv = document.createElement('div');
            errorDiv.className = 'result-message error';
            errorDiv.innerHTML = `
                <i class="fas fa-times-circle icon"></i>
                <div class="text">${escapeHtml(message)}</div>
            `;
            
            resultMessages.innerHTML = '';
            resultMessages.appendChild(errorDiv);
            
            document.getElementById('resultsSection').scrollIntoView({ 
                behavior: 'smooth', 
                block: 'start' 
            });
        }
        
        function showError(message) {
            const resultsSection = document.getElementById('resultsSection');
            resultsSection.style.display = 'block';
            
            const statusIndicator = document.getElementById('statusIndicator');
            const statusText = document.getElementById('statusText');
            const resultMessages = document.getElementById('resultMessages');
            
            statusIndicator.style.display = 'flex';
            statusIndicator.className = 'status-indicator status-error';
            statusText.textContent = 'Error';
            
            resultMessages.innerHTML = `
                <div class="result-message error">
                    <i class="fas fa-times-circle icon"></i>
                    <div class="text">${escapeHtml(message)}</div>
                </div>
            `;
            
            resultsSection.scrollIntoView({ 
                behavior: 'smooth', 
                block: 'nearest' 
            });
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>
