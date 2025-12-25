<?php
// voucherlistfrontend.php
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
    <title>Voucher List - MikroTik</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700&family=Rajdhani:wght@300;400;500;600&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="common.css">
    <!-- Page-specific styles can go here -->
    <style>
        /* Page-specific styles - only essential styles that aren't in common.css */
        .controls-grid {
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
            margin-bottom: 1.5rem;
        }
        
        .group-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.8rem;
            justify-content: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--glass-border);
        }
        
        .group-actions button {
            padding: 0.6rem 1rem;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.85rem;
            flex: 1 1 45%;
            text-align: center;
            border: 1px solid transparent;
        }
        
        .group-actions #disable-selected-btn {
            background-color: rgba(255, 140, 0, 0.1);
            border-color: var(--neon-orange);
            color: var(--neon-orange);
        }
        
        .group-actions #enable-selected-btn {
            background-color: rgba(0, 255, 87, 0.1);
            border-color: var(--neon-green);
            color: var(--neon-green);
        }
        
        .group-actions #remove-selected-btn {
            background-color: rgba(255, 0, 246, 0.1);
            border-color: var(--neon-pink);
            color: var(--neon-pink);
        }
        
        .group-actions #print-selected-btn {
            background-color: rgba(15, 240, 252, 0.1);
            border-color: var(--neon-blue);
            color: var(--neon-blue);
        }
        
        .group-actions button:disabled {
            opacity: 0.4;
            cursor: not-allowed;
            background-color: rgba(0, 0, 0, 0.2) !important;
            box-shadow: none !important;
        }
        
        .group-actions button:hover:not(:disabled) {
            box-shadow: 0 0 10px currentColor;
            opacity: 1;
        }
        
        .form-group {
            position: relative;
        }
        
        label {
            display: block;
            margin-bottom: 0.4rem;
            font-weight: 500;
            color: var(--neon-green);
            font-size: 1rem;
            text-shadow: 0 0 3px rgba(0, 255, 87, 0.3);
        }
        
        select, input[type="date"] {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid var(--neon-purple);
            border-radius: 8px;
            background: rgba(0, 0, 0, 0.3);
            color: var(--light);
            font-family: 'Rajdhani', sans-serif;
            font-size: 0.9rem;
            transition: var(--transition);
            appearance: none;
            -webkit-appearance: none;
            cursor: pointer;
        }
        
        select option {
            background: var(--darker);
            color: var(--light);
        }
        
        select:focus, input[type="date"]:focus {
            border-color: var(--neon-blue);
            box-shadow: 0 0 0 3px rgba(15, 240, 252, 0.2);
            outline: none;
            background: rgba(0, 0, 0, 0.5);
        }
        
        .select-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .select-wrapper::after {
            content: "\f0d7";
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            position: absolute;
            right: 10px;
            color: var(--neon-pink);
            pointer-events: none;
        }
        
        #status-message {
            text-align: center;
            padding: 0.8rem;
            margin: 1rem 0;
            border-radius: 6px;
            font-weight: 600;
            color: var(--neon-orange);
            background-color: rgba(255, 140, 0, 0.1);
            border: 1px solid var(--neon-orange);
            display: none;
            animation: fadeIn 0.5s ease-out;
            font-size: 0.9rem;
        }
        
        .loader {
            border: 3px solid var(--glass-border);
            border-top: 3px solid var(--neon-blue);
            border-radius: 50%;
            width: 30px;
            height: 30px;
            animation: spin 1s linear infinite;
            margin: 1rem auto;
            display: none;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .status-active {
            color: var(--neon-green);
            font-weight: 700;
        }
        
        .status-expired, .status-disabled {
            color: var(--neon-pink);
            font-weight: 700;
        }
        
        .status-not-used {
            color: var(--neon-blue);
        }
        
        .status-placeholder {
            text-align: center;
            color: var(--neon-purple);
            padding: 2rem;
            font-size: 1rem;
        }
        
        .action-btns {
            display: flex;
            flex-wrap: wrap;
            gap: 0.3rem;
        }
        
        .action-btns button {
            background: none;
            border: 1px solid var(--neon-purple);
            color: var(--neon-purple);
            padding: 4px 8px;
            border-radius: 4px;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.8rem;
            line-height: 1;
        }
        
        .action-btns .remove-btn {
            border-color: var(--neon-pink);
            color: var(--neon-pink);
        }
        
        .action-btns .disable-btn {
            border-color: var(--neon-orange);
            color: var(--neon-orange);
        }
        
        .action-btns .enable-btn {
            border-color: var(--neon-green);
            color: var(--neon-green);
        }
        
        .action-btns .print-btn {
            border-color: var(--neon-blue);
            color: var(--neon-blue);
        }
        
        .action-btns button:hover {
            opacity: 0.8;
            box-shadow: 0 0 6px currentColor;
        }
        
        @media (max-width: 768px) {
            .controls-grid {
                gap: 0.8rem;
            }
            
            .group-actions {
                flex-direction: column;
                align-items: stretch;
            }
            
            .group-actions button {
                flex: 1 1 100%;
                padding: 0.7rem;
                font-size: 0.9rem;
            }
            
            .action-btns {
                display: flex;
                flex-wrap: wrap;
                gap: 4px;
                justify-content: flex-start;
            }
            
            .action-btns button {
                font-size: 0.75rem;
                padding: 3px 6px;
            }
            
            #voucher-table th:nth-child(4),
            #voucher-table td:nth-child(4),
            #voucher-table th:nth-child(5),
            #voucher-table td:nth-child(5),
            #voucher-table th:nth-child(6),
            #voucher-table td:nth-child(6),
            #voucher-table th:nth-child(8),
            #voucher-table td:nth-child(8) {
                display: none;
            }
        }
        
        @media (max-width: 480px) {
            .header h1 {
                font-size: 1rem;
            }
            
            select, input[type="date"] {
                padding: 0.6rem;
                font-size: 0.85rem;
            }
            
            .status-placeholder {
                font-size: 0.9rem;
                padding: 1.5rem;
            }
            
            .loader {
                width: 25px;
                height: 25px;
            }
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
                    <i class="fas fa-list logo-icon"></i>
                </div>
                <div class="site-title">
                    <h1>MikroTik Manager</h1>
                    <p class="subtitle">Voucher List Management</p>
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
                    <i class="fas fa-list icon"></i>
                    Voucher List
                </h2>
            </div>
            
            <div id="loading-spinner" class="loader"></div>
            <div id="status-message"></div>
            
            <div class="controls-grid">
                <div class="form-group select-wrapper">
                    <label for="router-select"><i class="fas fa-server"></i> Select Router</label>
                    <select id="router-select">
                        <option value="" disabled selected>Loading Routers...</option>
                    </select>
                </div>
                <div class="form-group select-wrapper">
                    <label for="comment-select"><i class="fas fa-tag"></i> Select Voucher Group (Comment)</label>
                    <select id="comment-select" disabled>
                        <option value="" disabled selected>Select Router First...</option>
                    </select>
                </div>
            </div>
            
            <div class="group-actions">
                <button id="disable-selected-btn" data-action="disable_bulk" disabled>
                    <i class="fas fa-minus-circle"></i> Disable Selected
                </button>
                <button id="enable-selected-btn" data-action="enable_bulk" disabled>
                    <i class="fas fa-check-circle"></i> Enable Selected
                </button>
                <button id="remove-selected-btn" data-action="remove_bulk" disabled>
                    <i class="fas fa-trash"></i> Remove Selected
                </button>
                <button id="print-selected-btn" data-action="print_bulk" disabled>
                    <i class="fas fa-print"></i> Print Selected
                </button>
            </div>
            
            <div class="table-responsive">
                <table id="voucher-table" class="data-table">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="select-all"></th>
                            <th>#</th>
                            <th>User / Code</th>
                            <th>Server</th>
                            <th>Profile</th>
                            <th>Uptime</th>
                            <th>Group Comment</th>
                            <th>Creation Date</th>
                            <th>Status</th>
                            <th style="width: 150px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="voucher-table-body">
                        <tr>
                            <td colspan="10" class="status-placeholder">
                                <i class="fas fa-hand-pointer"></i> Select a Router and Voucher Group to view the list.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </main>
        
        <?php echo renderFooter(); ?>
    </div>
    
    <script src="https://unpkg.com/pdf-lib@1.17.1/dist/pdf-lib.js"></script>
    <script src="https://unpkg.com/@pdf-lib/fontkit/dist/fontkit.umd.js"></script>
    <script>
        // Initialize particles
        document.addEventListener('DOMContentLoaded', function() {
            // Set current year
            document.getElementById('currentYear').textContent = new Date().getFullYear();
            
            // Initialize particles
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
            
            // Load routers
            fetchRouters();
            
            // Set up event listeners
            setupEventListeners();
        });
        
        // ... rest of your existing JavaScript code remains exactly the same ...
        // (All the functions: showStatus, showLoading, hideStatus, updateBulkActionButtonState, 
        // refreshCurrentGroup, fetchRouters, fetchComments, fetchVouchers, renderVouchers,
        // handleCheckboxChange, bulkActionSelected, toggleVoucherStatus, removeVoucher,
        // printIndividualVoucher, printSelectedVouchers, printVouchersAsPdf)
        
        // Keep all your existing JavaScript functions exactly as they were
        
        const routerSelect = document.getElementById('router-select');
        const commentSelect = document.getElementById('comment-select');
        const voucherTableBody = document.getElementById('voucher-table-body');
        const statusMessage = document.getElementById('status-message');
        const loadingSpinner = document.getElementById('loading-spinner');
        const disableSelectedBtn = document.getElementById('disable-selected-btn');
        const enableSelectedBtn = document.getElementById('enable-selected-btn');
        const removeSelectedBtn = document.getElementById('remove-selected-btn');
        const printSelectedBtn = document.getElementById('print-selected-btn');
        const selectedActionButtons = [disableSelectedBtn, enableSelectedBtn, removeSelectedBtn, printSelectedBtn];
        const selectAllCheckbox = document.getElementById('select-all');
        let selectedVouchers = new Set();
        let currentVoucherList = [];

        function showStatus(message, isError = false) {
            statusMessage.textContent = message;
            statusMessage.style.display = 'block';
            statusMessage.style.backgroundColor = isError ? 'rgba(255, 0, 246, 0.1)' : 'rgba(0, 255, 87, 0.1)';
            statusMessage.style.borderColor = isError ? 'var(--neon-pink)' : 'var(--neon-green)';
            statusMessage.style.color = isError ? 'var(--neon-pink)' : 'var(--neon-green)';
            loadingSpinner.style.display = 'none';
        }

        function showLoading(message) {
            statusMessage.textContent = message;
            statusMessage.style.display = 'block';
            statusMessage.style.backgroundColor = 'rgba(15, 240, 252, 0.1)';
            statusMessage.style.borderColor = 'var(--neon-blue)';
            statusMessage.style.color = 'var(--neon-blue)';
            loadingSpinner.style.display = 'block';
        }

        function hideStatus() {
            statusMessage.style.display = 'none';
            loadingSpinner.style.display = 'none';
        }

        function updateBulkActionButtonState() {
            const hasSelection = selectedVouchers.size > 0;
            selectedActionButtons.forEach(btn => btn.disabled = !hasSelection);
            const totalVouchers = currentVoucherList.length;
            selectAllCheckbox.checked = totalVouchers > 0 && selectedVouchers.size === totalVouchers;
            selectAllCheckbox.indeterminate = selectedVouchers.size > 0 && selectedVouchers.size < totalVouchers;
            selectAllCheckbox.disabled = totalVouchers === 0;
        }

        function refreshCurrentGroup() {
            const routerId = routerSelect.value;
            const comment = commentSelect.value;
            if (routerId && comment) {
                selectedVouchers.clear();
                updateBulkActionButtonState();
                fetchVouchers(routerId, comment);
            }
        }

        async function fetchRouters() {
            showLoading("Connecting to system to fetch router list...");
            updateBulkActionButtonState();
            try {
                const response = await fetch('voucherlistbackend.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'get_routers' })
                });
                const result = await response.json();
                if (result.status === 'success') {
                    routerSelect.innerHTML = '<option value="" disabled selected>Select a Router</option>';
                    result.routers.forEach(router => {
                        const option = document.createElement('option');
                        option.value = router.id;
                        option.textContent = router.name;
                        routerSelect.appendChild(option);
                    });
                    hideStatus();
                } else {
                    showStatus("Error fetching routers: " + result.message, true);
                    routerSelect.innerHTML = '<option value="" disabled selected>Failed to load routers</option>';
                }
            } catch (error) {
                console.error('fetchRouters error:', error);
                showStatus("Network error: Could not connect to the backend script.", true);
                routerSelect.innerHTML = '<option value="" disabled selected>Failed to load routers</option>';
            }
        }

        async function fetchComments(routerId) {
            showLoading("Fetching voucher groups (comments) from " + routerId + "...");
            commentSelect.innerHTML = '<option value="" disabled selected>Loading Groups...</option>';
            commentSelect.disabled = true;
            selectedVouchers.clear();
            updateBulkActionButtonState();
            currentVoucherList = [];
            voucherTableBody.innerHTML = '<tr><td colspan="10" class="status-placeholder"><i class="fas fa-sync-alt fa-spin"></i> Loading voucher groups...</td></tr>';
            try {
                const response = await fetch('voucherlistbackend.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'fetch_comments', router: routerId })
                });
                const result = await response.json();
                if (result.status === 'success') {
                    commentSelect.innerHTML = '<option value="" disabled selected>Select a Voucher Group</option>';
                    result.comments.forEach(commentObj => {
                        const option = document.createElement('option');
                        option.value = commentObj.comment;
                        option.textContent = commentObj.display;
                        commentSelect.appendChild(option);
                    });
                    commentSelect.disabled = false;
                    voucherTableBody.innerHTML = '<tr><td colspan="10" class="status-placeholder"><i class="fas fa-check-circle"></i> Router connected. Select a Voucher Group.</td></tr>';
                    hideStatus();
                } else {
                    showStatus("Error fetching comments: " + result.message, true);
                    voucherTableBody.innerHTML = '<tr><td colspan="10" class="status-placeholder"><i class="fas fa-exclamation-triangle"></i> ' + result.message + '</td></tr>';
                }
            } catch (error) {
                showStatus("Network error while fetching comments.", true);
                voucherTableBody.innerHTML = '<tr><td colspan="10" class="status-placeholder"><i class="fas fa-unlink"></i> Network error.</td></tr>';
            }
        }

        async function fetchVouchers(routerId, comment) {
            showLoading("Fetching vouchers for group '" + comment + "'...");
            voucherTableBody.innerHTML = '<tr><td colspan="10" class="status-placeholder"><i class="fas fa-sync-alt fa-spin"></i> Fetching vouchers...</td></tr>';
            selectedVouchers.clear();
            updateBulkActionButtonState();
            try {
                const response = await fetch('voucherlistbackend.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'fetch_vouchers', router: routerId, comment: comment })
                });
                const result = await response.json();
                if (result.status === 'success') {
                    currentVoucherList = result.vouchers;
                    renderVouchers(result.vouchers);
                    showStatus(`Successfully loaded ${result.vouchers.length} vouchers for group '${comment}'.`);
                } else {
                    currentVoucherList = [];
                    renderVouchers([]);
                    showStatus("Error fetching vouchers: " + result.message, true);
                }
            } catch (error) {
                currentVoucherList = [];
                renderVouchers([]);
                showStatus("Network error while fetching vouchers.", true);
            }
        }

        function renderVouchers(vouchers) {
            voucherTableBody.innerHTML = '';
            if (vouchers.length === 0) {
                voucherTableBody.innerHTML = '<tr><td colspan="10" class="status-placeholder"><i class="fas fa-box-open"></i> No vouchers found for this group.</td></tr>';
                selectAllCheckbox.checked = false;
                selectAllCheckbox.indeterminate = false;
                selectAllCheckbox.disabled = true;
                return;
            }
            vouchers.forEach((voucher, index) => {
                const tr = document.createElement('tr');
                const statusClass = voucher.disabled === 'true' ? 'status-disabled' :
                                    voucher.uptime !== '0s' ? 'status-active' : 'status-not-used';
                const statusText = voucher.disabled === 'true' ? 'Disabled' :
                                   voucher.uptime !== '0s' ? 'Active' : 'Not Used';
                let creationDate = 'Unknown';
                const commentParts = voucher.comment.split('-');
                if (commentParts.length >= 3 && commentParts[0] === 'vc') {
                    const dateParts = commentParts[2].split('.');
                    if (dateParts.length === 3) {
                        const day = dateParts[0];
                        const month = dateParts[1];
                        const year = '20' + dateParts[2];
                        creationDate = `${year}-${month}-${day}`;
                    }
                }
                tr.innerHTML = `
                    <td><input type="checkbox" class="voucher-checkbox" data-id="${voucher.id}" data-name="${voucher.name}" ${selectedVouchers.has(voucher.id) ? 'checked' : ''}></td>
                    <td>${index + 1}</td>
                    <td>${voucher.name}</td>
                    <td>${voucher.server}</td>
                    <td>${voucher.profile}</td>
                    <td>${voucher.uptime}</td>
                    <td>${voucher.comment}</td>
                    <td>${creationDate}</td>
                    <td class="${statusClass}">${statusText}</td>
                    <td class="action-btns">
                        <button class="print-btn" onclick="printIndividualVoucher('${voucher.id}', '${voucher.name}')"><i class="fas fa-print"></i> Print</button>
                        ${voucher.disabled === 'true'
                            ? `<button class="enable-btn" onclick="toggleVoucherStatus('${voucher.id}', 'enable_voucher', '${voucher.name}')"><i class="fas fa-check"></i> Enable</button>`
                            : `<button class="disable-btn" onclick="toggleVoucherStatus('${voucher.id}', 'disable_voucher', '${voucher.name}')"><i class="fas fa-minus"></i> Disable</button>`
                        }
                        <button class="remove-btn" onclick="removeVoucher('${voucher.id}', '${voucher.name}')"><i class="fas fa-trash-alt"></i> Remove</button>
                    </td>
                `;
                voucherTableBody.appendChild(tr);
            });
            updateBulkActionButtonState();
            voucherTableBody.querySelectorAll('.voucher-checkbox').forEach(checkbox => {
                checkbox.addEventListener('change', handleCheckboxChange);
            });
        }

        function handleCheckboxChange(event) {
            const id = event.target.getAttribute('data-id');
            if (event.target.checked) {
                selectedVouchers.add(id);
            } else {
                selectedVouchers.delete(id);
            }
            updateBulkActionButtonState();
        }

        selectAllCheckbox.addEventListener('change', () => {
            const isChecked = selectAllCheckbox.checked;
            selectedVouchers.clear();
            const allCheckboxes = voucherTableBody.querySelectorAll('.voucher-checkbox');
            allCheckboxes.forEach(checkbox => {
                checkbox.checked = isChecked;
                if (isChecked) {
                    selectedVouchers.add(checkbox.getAttribute('data-id'));
                }
            });
            updateBulkActionButtonState();
        });

        async function bulkActionSelected(action, button) {
            const routerId = routerSelect.value;
            const actionMap = {
                'disable_bulk': ['/ip/hotspot/user/disable', 'Disabled', 'Disable'],
                'enable_bulk': ['/ip/hotspot/user/enable', 'Enabled', 'Enable'],
                'remove_bulk': ['/ip/hotspot/user/remove', 'Removed', 'Remove']
            };
            const [endpoint, actionName, confirmName] = actionMap[action];
            const ids = Array.from(selectedVouchers);
            const count = ids.length;
            if (!routerId || count === 0) return;
            if (!confirm(`Are you sure you want to ${confirmName} the ${count} selected vouchers? This action is immediate.`)) {
                return;
            }
            showLoading(`${confirmName} ${count} selected vouchers...`);
            selectedActionButtons.forEach(btn => btn.disabled = true);
            const originalHtml = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing';
            try {
                const response = await fetch('voucherlistbackend.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: action.replace('_bulk', '_group'), router: routerId, ids: ids })
                });
                const result = await response.json();
                if (result.status === 'success') {
                    showStatus(result.message);
                    refreshCurrentGroup();
                } else {
                    throw new Error(result.message);
                }
            } catch (error) {
                console.error("Bulk Action Execution Error:", error);
                showStatus(`Failed to perform bulk action: ${error.message}`, true);
            } finally {
                button.innerHTML = originalHtml;
            }
        }

        async function toggleVoucherStatus(id, action, name) {
            if (!confirm(`Are you sure you want to ${action.includes('enable') ? 'enable' : 'disable'} voucher ${name}?`)) {
                return;
            }
            const routerId = routerSelect.value;
            showLoading(`${action.includes('enable') ? 'Enabling' : 'Disabling'} voucher ${name}...`);
            try {
                const response = await fetch('voucherlistbackend.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: action, router: routerId, id: id })
                });
                const result = await response.json();
                if (result.status === 'success') {
                    showStatus(result.message);
                    refreshCurrentGroup();
                } else {
                    throw new Error(result.message);
                }
            } catch (error) {
                showStatus(`Failed to ${action.includes('enable') ? 'enable' : 'disable'} voucher ${name}: ${error.message}`, true);
            }
        }

        async function removeVoucher(id, name) {
            if (!confirm(`Are you sure you want to permanently REMOVE voucher ${name}? This cannot be undone.`)) {
                return;
            }
            const routerId = routerSelect.value;
            showLoading(`Removing voucher ${name}...`);
            try {
                const response = await fetch('voucherlistbackend.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'remove_voucher', router: routerId, id: id })
                });
                const result = await response.json();
                if (result.status === 'success') {
                    showStatus(result.message);
                    refreshCurrentGroup();
                } else {
                    throw new Error(result.message);
                }
            } catch (error) {
                showStatus(`Network error while removing voucher ${name}.`, true);
            }
        }

        async function printIndividualVoucher(id, name) {
            const routerId = routerSelect.value;
            if (!routerId || !id) {
                showStatus('No router or voucher selected for printing.', true);
                return;
            }
            showLoading(`Generating PDF for voucher ${name}...`);
            try {
                const voucher = currentVoucherList.find(v => v.id === id);
                if (!voucher) {
                    throw new Error(`Voucher ${name} not found in current list.`);
                }
                const routerInfo = {
                    identity: routerSelect.options[routerSelect.selectedIndex].text,
                    routerName: routerSelect.options[routerSelect.selectedIndex].text
                };
                await printVouchersAsPdf([voucher], routerInfo);
                showStatus(`Successfully generated PDF for voucher ${name}. Download should start now.`);
            } catch (error) {
                console.error("Individual Print Execution Error:", error);
                showStatus(`Failed to generate PDF for voucher ${name}: ${error.message || 'An unknown error occurred.'}`, true);
            }
        }

        async function printSelectedVouchers(button) {
            const routerId = routerSelect.value;
            const selectedIds = Array.from(selectedVouchers);
            if (!routerId || selectedIds.length === 0) {
                showStatus('No router or vouchers selected for printing.', true);
                return;
            }
            const selectedVouchersData = currentVoucherList.filter(voucher => selectedIds.includes(voucher.id));
            if (selectedVouchersData.length === 0) {
                showStatus('No valid vouchers selected for printing.', true);
                return;
            }
            showLoading(`Generating PDF for ${selectedVouchersData.length} selected vouchers...`);
            selectedActionButtons.forEach(btn => btn.disabled = true);
            const originalHtml = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing';
            try {
                const routerInfo = {
                    identity: routerSelect.options[routerSelect.selectedIndex].text,
                    routerName: routerSelect.options[routerSelect.selectedIndex].text
                };
                await printVouchersAsPdf(selectedVouchersData, routerInfo);
                showStatus(`Successfully generated PDF for ${selectedVouchersData.length} selected vouchers. Download should start now.`);
            } catch (error) {
                console.error("Bulk Print Execution Error:", error);
                showStatus(`Failed to generate PDF: ${error.message || 'An unknown error occurred during PDF creation.'}`, true);
            } finally {
                button.innerHTML = originalHtml;
                updateBulkActionButtonState();
            }
        }

        async function printVouchersAsPdf(vouchers, routerInfo) {
            const { PDFDocument, rgb, StandardFonts } = PDFLib;
            const pdfDoc = await PDFDocument.create();
            pdfDoc.registerFontkit(fontkit);
            try {
                const font = await pdfDoc.embedFont(StandardFonts.Helvetica);
                const fontBold = await pdfDoc.embedFont(StandardFonts.HelveticaBold);
                const iconUrl = 'http://www.mkapp.fwh.is/zakir/image.png';
                let iconImage;
                try {
                    const iconResponse = await fetch(iconUrl);
                    if (!iconResponse.ok) throw new Error('Failed to fetch icon');
                    const iconArrayBuffer = await iconResponse.arrayBuffer();
                    const header = new Uint8Array(iconArrayBuffer).subarray(0, 4);
                    const headerStr = Array.from(header).map(b => b.toString(16).padStart(2, '0')).join('').toUpperCase();
                    if (headerStr.includes('89504E47')) {
                        iconImage = await pdfDoc.embedPng(iconArrayBuffer);
                    } else if (headerStr.includes('FFD8FF')) {
                        iconImage = await pdfDoc.embedJpg(iconArrayBuffer);
                    } else {
                        throw new Error('Unsupported image format. Please use PNG or JPG.');
                    }
                } catch (error) {
                    console.error('Error loading icon:', error);
                    showStatus('Warning: Could not load icon from URL. Generating PDF without icon.', true);
                }
                let page = pdfDoc.addPage([595, 842]);
                const pageWidth = page.getWidth();
                const pageHeight = page.getHeight();
                const margin = 20;
                const spacing = 10;
                const columns = 3;
                const rows = 10;
                const voucherWidth = (pageWidth - 2 * margin - (columns - 1) * spacing) / columns;
                const voucherHeight = (pageHeight - 2 * margin - (rows - 1) * spacing) / rows;
                const monthNames = ["January", "February", "March", "April", "May", "June",
                                    "July", "August", "September", "October", "November", "December"];
                const currentMonth = monthNames[new Date().getMonth()];
                for (let i = 0; i < vouchers.length; i++) {
                    const voucher = vouchers[i];
                    if (i > 0 && i % (columns * rows) === 0) {
                        page = pdfDoc.addPage([595, 842]);
                    }
                    const indexOnPage = i % (columns * rows);
                    const col = indexOnPage % columns;
                    const row = Math.floor(indexOnPage / columns);
                    const x = margin + col * (voucherWidth + spacing);
                    const y = pageHeight - margin - (row + 1) * (voucherHeight + spacing);
                    page.drawRectangle({
                        x,
                        y,
                        width: voucherWidth,
                        height: voucherHeight,
                        borderColor: rgb(0, 0, 0),
                        borderWidth: 1
                    });
                    const innerX = x + 5;
                    const innerY = y + 5;
                    const innerWidth = voucherWidth - 10;
                    const innerHeight = voucherHeight - 10;
                    page.drawRectangle({
                        x: innerX,
                        y: innerY,
                        width: innerWidth,
                        height: innerHeight,
                        borderColor: rgb(0, 0, 0),
                        borderWidth: 1,
                        borderDashArray: [2, 2]
                    });
                    if (iconImage) {
                        const maxWidth = 20;
                        const maxHeight = 20;
                        let width = maxWidth;
                        let height = maxHeight;
                        const aspectRatio = iconImage.width / iconImage.height;
                        if (aspectRatio > 1) {
                            height = maxWidth / aspectRatio;
                        } else {
                            width = maxHeight * aspectRatio;
                        }
                        page.drawImage(iconImage, {
                            x: innerX + innerWidth - width - 2,
                            y: innerY + innerHeight - height - 2,
                            width,
                            height
                        });
                    }
                    const routerAndServerText = `${routerInfo.identity} ${voucher.server}`;
                    page.drawText(routerAndServerText, {
                        x: x + 10,
                        y: y + voucherHeight - 20,
                        size: 8,
                        font,
                        color: rgb(0, 0, 0)
                    });
                    page.drawText(`Voucher No.: ${voucher.name}`, {
                        x: x + 10,
                        y: y + voucherHeight - 40,
                        size: 10,
                        font: fontBold,
                        color: rgb(0, 0, 0)
                    });
                    page.drawText(`Profile: ${voucher.profile}`, {
                        x: x + 10,
                        y: y + voucherHeight - 60,
                        size: 8,
                        font,
                        color: rgb(0, 0, 0)
                    });
                    page.drawText(currentMonth, {
                        x: x + voucherWidth - 60,
                        y: y + voucherHeight - 60,
                        size: 8,
                        font,
                        color: rgb(0.5, 0.5, 0.5, 0.3)
                    });
                    page.drawText(`[${i + 1}]`, {
                        x: x + voucherWidth - 25,
                        y: y + voucherHeight - 60,
                        size: 8,
                        font,
                        color: rgb(0, 0, 0)
                    });
                }
                const pdfBytes = await pdfDoc.save();
                const blob = new Blob([pdfBytes], { type: 'application/pdf' });
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = `Vouchers_${routerInfo.routerName}_${Date.now()}.pdf`;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            } catch (error) {
                console.error("PDF Generation Error:", error);
                throw new Error(`Failed to generate PDF: ${error.message}`);
            }
        }

        function setupEventListeners() {
            routerSelect.addEventListener('change', (event) => {
                const routerId = event.target.value;
                if (routerId) {
                    fetchComments(routerId);
                }
            });

            commentSelect.addEventListener('change', (event) => {
                const routerId = routerSelect.value;
                const comment = event.target.value;
                if (routerId && comment) {
                    fetchVouchers(routerId, comment);
                }
            });

            selectedActionButtons.forEach(button => {
                if (button.id === 'print-selected-btn') {
                    button.addEventListener('click', (e) => {
                        printSelectedVouchers(e.currentTarget);
                    });
                } else {
                    button.addEventListener('click', (e) => {
                        const action = e.currentTarget.getAttribute('data-action');
                        bulkActionSelected(action, e.currentTarget);
                    });
                }
            });
        }
    </script>
</body>
</html>
