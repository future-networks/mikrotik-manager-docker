<?php
require_once 'config.php';
require_once 'routeros_api.class.php';
// Include navigation
require_once 'navigation.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UnManager MAC - MikroTik</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700&family=Rajdhani:wght@300;400;500;600&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="common.css">
    <!-- Page-specific styles can go here -->
    <style>
        :root {
            --neon-blue: #0ff0fc;
            --neon-purple: #9600ff;
            --neon-pink: #ff00f6;
            --neon-green: #00ff57;
            --dark: #0a0a12;
            --darker: #050508;
            --light: #e0e0ff;
            --glass: rgba(15, 15, 30, 0.7);
            --glass-border: rgba(100, 100, 255, 0.2);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Rajdhani', sans-serif;
            background: var(--dark);
            color: var(--light);
            min-height: 100vh;
            padding: 2rem;
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(150, 0, 255, 0.1) 0%, transparent 20%),
                radial-gradient(circle at 90% 80%, rgba(0, 255, 87, 0.1) 0%, transparent 20%),
                linear-gradient(to bottom, var(--darker), var(--dark));
            overflow-x: hidden;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: var(--glass);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-radius: 15px;
            border: 1px solid var(--glass-border);
            box-shadow: 
                0 0 15px rgba(150, 0, 255, 0.3),
                0 0 30px rgba(0, 0, 0, 0.5);
            animation: pulseGlow 8s infinite alternate;
            position: relative;
            z-index: 1;
        }

        @keyframes pulseGlow {
            0% { box-shadow: 0 0 15px rgba(150, 0, 255, 0.3), 0 0 30px rgba(0, 0, 0, 0.5); }
            33% { box-shadow: 0 0 20px rgba(0, 255, 87, 0.3), 0 0 35px rgba(0, 0, 0, 0.5); }
            66% { box-shadow: 0 0 20px rgba(0, 240, 252, 0.3), 0 0 35px rgba(0, 0, 0, 0.5); }
            100% { box-shadow: 0 0 20px rgba(255, 0, 246, 0.3), 0 0 35px rgba(0, 0, 0, 0.5); }
        }

        .header {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--glass-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
        }

        .header::before {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100%;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--neon-blue), var(--neon-purple), transparent);
            background-size: 200% 100%;
            animation: scanline 3s linear infinite;
        }

        @keyframes scanline {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }

        .title {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .title h1 {
            font-family: 'Orbitron', sans-serif;
            font-weight: 600;
            font-size: 1.8rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            background: linear-gradient(to right, var(--neon-blue), var(--neon-purple), var(--neon-pink));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            text-shadow: 0 0 5px rgba(150, 0, 255, 0.3);
            animation: textGlow 4s ease-in-out infinite alternate;
        }

        @keyframes textGlow {
            0% { text-shadow: 0 0 5px rgba(150, 0, 255, 0.3); }
            50% { text-shadow: 0 0 10px rgba(0, 240, 252, 0.5), 0 0 20px rgba(150, 0, 255, 0.3); }
            100% { text-shadow: 0 0 15px rgba(255, 0, 246, 0.5), 0 0 25px rgba(150, 0, 255, 0.3); }
        }

        .title .icon {
            font-size: 1.8rem;
            color: var(--neon-blue);
            filter: drop-shadow(0 0 5px var(--neon-blue));
            animation: iconPulse 2s ease-in-out infinite;
        }

        @keyframes iconPulse {
            0%, 100% { transform: scale(1); filter: drop-shadow(0 0 5px var(--neon-blue)); }
            50% { transform: scale(1.1); filter: drop-shadow(0 0 10px var(--neon-blue)); }
        }

        .controls {
            padding: 1.5rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1.5rem;
            border-bottom: 1px solid var(--glass-border);
        }

        .router-select {
            min-width: 250px;
            padding: 0.8rem 1rem;
            border-radius: 50px;
            border: 2px solid var(--neon-purple);
            background: rgba(0, 0, 0, 0.3);
            color: var(--light);
            font-family: 'Rajdhani', sans-serif;
            appearance: none;
            transition: all 0.3s ease;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%230ff0fc'%3e%3cpath d='M7 10l5 5 5-5z'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1rem;
            cursor: pointer;
        }

        .router-select:focus {
            outline: none;
            border-color: var(--neon-blue);
            box-shadow: 0 0 0 3px rgba(15, 240, 252, 0.2);
            background: rgba(0, 0, 0, 0.5);
        }

        .router-select option {
            background: var(--darker);
            color: var(--light);
        }

        .search-box {
            position: relative;
            flex-grow: 1;
            max-width: 300px;
        }

        .search-box input {
            width: 100%;
            padding: 0.8rem 1rem 0.8rem 3rem;
            border-radius: 50px;
            border: 2px solid var(--neon-purple);
            background: rgba(0, 0, 0, 0.3);
            color: var(--light);
            font-family: 'Rajdhani', sans-serif;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--neon-blue);
            box-shadow: 0 0 0 3px rgba(15, 240, 252, 0.2);
            background: rgba(0, 0, 0, 0.5);
        }

        .search-box .search-icon {
            position: absolute;
            left: 1.2rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--neon-blue);
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border-radius: 50px;
            border: none;
            font-family: 'Rajdhani', sans-serif;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
            z-index: 1;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transform: translateX(-100%);
            transition: transform 0.6s ease;
            z-index: -1;
        }

        .btn:hover::before {
            transform: translateX(100%);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--neon-purple), var(--neon-blue));
            color: var(--light);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(150, 0, 255, 0.5);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--neon-pink), #ff0055);
            color: var(--light);
        }

        .btn-danger:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(255, 0, 246, 0.5);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
        }

        .table-container {
            padding: 0 2rem 2rem;
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            background: rgba(0, 0, 0, 0.3);
            border-radius: 15px;
            overflow: hidden;
            border: 1px solid var(--glass-border);
        }

        .table th {
            background: rgba(0, 0, 0, 0.5);
            color: var(--neon-blue);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 1px;
            padding: 1rem 1.5rem;
            text-align: left;
            border-bottom: 1px solid var(--glass-border);
        }

        .table td {
            padding: 1.2rem 1.5rem;
            border-bottom: 1px solid var(--glass-border);
            transition: all 0.3s ease;
        }

        .table tr:last-child td {
            border-bottom: none;
        }

        .table tr:hover td {
            background: rgba(255, 255, 255, 0.05);
            transform: translateX(5px);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 0.8rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .status-blocked {
            background: rgba(255, 0, 246, 0.1);
            color: var(--neon-pink);
            border: 1px solid var(--neon-pink);
        }

        .loader {
            display: none;
            align-items: center;
            gap: 0.8rem;
            color: var(--neon-blue);
            font-size: 0.9rem;
            padding: 1.5rem;
        }

        .loader.active {
            display: flex;
        }

        .spinner {
            width: 20px;
            height: 20px;
            border: 3px solid rgba(15, 240, 252, 0.1);
            border-top-color: var(--neon-blue);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .empty-state {
            padding: 2rem;
            text-align: left;
            color: var(--neon-blue);
            display: flex;
            align-items: center;
            gap: 1.5rem;
            opacity: 0.8;
        }

        .empty-state .content {
            text-align: left;
        }

        .empty-state .icon {
            font-size: 2.5rem;
            opacity: 0.7;
            flex-shrink: 0;
            color: var(--neon-purple);
        }

        .empty-state h3 {
            margin-bottom: 0.5rem;
            color: var(--light);
            font-weight: 600;
            font-family: 'Orbitron', sans-serif;
        }

        .empty-state p {
            margin-top: 0;
            font-size: 0.95rem;
        }

        .text-muted {
            color: var(--neon-blue);
            opacity: 0.7;
            font-style: italic;
        }

        @keyframes fadeInRow {
            from { opacity: 0; transform: translateX(20px); }
            to { opacity: 1; transform: translateX(0); }
        }

        .table-row {
            animation: fadeInRow 0.5s ease-out forwards;
            opacity: 0;
        }

        .table-row:nth-child(1) { animation-delay: 0.1s; }
        .table-row:nth-child(2) { animation-delay: 0.2s; }
        .table-row:nth-child(3) { animation-delay: 0.3s; }
        .table-row:nth-child(4) { animation-delay: 0.4s; }

        /* Binary code animation in background */
        .binary-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            opacity: 0.05;
            pointer-events: none;
            overflow: hidden;
        }

        .binary-code {
            position: absolute;
            color: var(--neon-green);
            font-family: monospace;
            font-size: 16px;
            white-space: nowrap;
            animation: fall linear infinite;
            text-shadow: 0 0 5px var(--neon-green);
        }

        @keyframes fall {
            to { transform: translateY(100vh); }
        }

        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }
            
            .container {
                border-radius: 15px;
            }
            
            .header, .controls, .table-container {
                padding: 1rem;
            }
            
            .title h1 {
                font-size: 1.4rem;
            }
            
            .controls {
                gap: 1rem;
            }
            
            .router-select, .search-box {
                min-width: 100%;
            }
            
            .table th, .table td {
                padding: 0.8rem 1rem;
            }
            
            .btn {
                padding: 0.7rem 1.2rem;
            }

            .empty-state {
                padding: 1.5rem;
                gap: 1rem;
                flex-direction: column;
                text-align: center;
            }

            .empty-state .icon {
                font-size: 2rem;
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
                    <i class="fas fa-redo logo-icon"></i>
                </div>
                <h1>MikroTik Manager</h1>
                <p class="subtitle">Block MAC</p>
                </div>
            </div>
            </div>
             <!-- Navigation Menu -->
            <?php echo renderNavigation(); ?>
          <div class="status-badge">
                <i class="fas fa-circle" style="font-size: 0.3rem;"></i>
                <span>Connected</span>
            </div>
        </header>
        
        <div class="controls">
            <select id="routerSelect" class="router-select">
                <option value="">-- Select Router --</option>
                <?php foreach ($mikrotik_routers as $id => $router): ?>
                    <option value="<?= $id ?>"><?= htmlspecialchars($router['name']) ?></option>
                <?php endforeach; ?>
            </select>
            
            <div class="search-box">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="searchMac" placeholder="Search by MAC..." disabled>
            </div>
            
            <div class="search-box">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="searchComment" placeholder="Search by Voucher..." disabled>
            </div>
            
            <button id="refreshBtn" class="btn btn-primary" disabled>
                <i class="fas fa-sync-alt"></i>
                <span>Refresh</span>
            </button>
        </div>
        
        <div class="table-container">
            <table class="table" id="blockedIpsTable">
                <thead>
                    <tr>
                        <th>IP Address</th>
                        <th>MAC Address</th>
                        <th>Voucher</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="5" class="empty-state">
                            <div class="icon"><i class="fas fa-network-wired"></i></div>
                            <div class="content">
                                <h3>NO ROUTER SELECTED</h3>
                                <p>Please select a router from the dropdown</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    $(document).ready(function() {
        // Create falling binary code animation
        const binaryBg = document.getElementById('binaryBg');
        const chars = '01';
        
        function createBinaryStream() {
            const element = document.createElement('div');
            element.className = 'binary-code';
            
            let content = '';
            const length = Math.floor(Math.random() * 30) + 10;
            for (let i = 0; i < length; i++) {
                content += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            
            element.textContent = content;
            
            const left = Math.random() * 100;
            const duration = Math.random() * 10 + 10;
            const delay = Math.random() * -20;
            const opacity = Math.random() * 0.5 + 0.1;
            
            element.style.left = `${left}%`;
            element.style.animationDuration = `${duration}s`;
            element.style.animationDelay = `${delay}s`;
            element.style.opacity = opacity;
            
            binaryBg.appendChild(element);
            
            setTimeout(() => {
                element.remove();
            }, duration * 1000);
        }
        
        for (let i = 0; i < 20; i++) {
            setTimeout(createBinaryStream, i * 500);
        }
        
        setInterval(createBinaryStream, 1000);

        let currentRouter = '';
        
        $('#routerSelect').change(function() {
            currentRouter = $(this).val();
            if (currentRouter) {
                $('#searchMac, #searchComment, #refreshBtn').prop('disabled', false);
                loadBlockedIps();
            } else {
                $('#searchMac, #searchComment, #refreshBtn').prop('disabled', true);
                $('#blockedIpsTable tbody').html(
                    '<tr><td colspan="5" class="empty-state">' +
                    '<div class="icon"><i class="fas fa-network-wired"></i></div>' +
                    '<div class="content">' +
                    '<h3>NO ROUTER SELECTED</h3>' +
                    '<p>Please select a router from the dropdown</p>' +
                    '</div>' +
                    '</td></tr>'
                );
            }
        });
        
        $('#refreshBtn').click(function() {
            if (currentRouter) {
                loadBlockedIps();
            }
        });
        
        $('#searchMac, #searchComment').on('keyup', function() {
            const value = $(this).val().toLowerCase();
            const columnIndex = $(this).attr('id') === 'searchMac' ? 1 : 2;
            
            $('#blockedIpsTable tbody tr').each(function() {
                if ($(this).find('td').length > 1) {
                    const cellText = $(this).find('td').eq(columnIndex).text().toLowerCase();
                    $(this).toggle(cellText.includes(value));
                }
            });
        });
        
        function loadBlockedIps() {
            $('#loader').addClass('active');
            $.get('get_blocks.php', {router: currentRouter}, function(data) {
                $('#blockedIpsTable tbody').empty();
                
                if (data.error) {
                    $('#blockedIpsTable tbody').append(
                        '<tr><td colspan="5" class="empty-state">' +
                        '<div class="icon"><i class="fas fa-exclamation-triangle"></i></div>' +
                        '<div class="content">' +
                        '<h3>ERROR LOADING DATA</h3>' +
                        '<p>' + data.error + '</p>' +
                        '</div>' +
                        '</td></tr>'
                    );
                } else if (data.length === 0) {
                    $('#blockedIpsTable tbody').append(
                        '<tr><td colspan="5" class="empty-state">' +
                        '<div class="icon"><i class="fas fa-inbox"></i></div>' +
                        '<div class="content">' +
                        '<h3>NO BLOCKED IPS</h3>' +
                        '<p>No blocked IPs found on this router</p>' +
                        '</div>' +
                        '</td></tr>'
                    );
                } else {
                    $.each(data, function(index, item) {
                        const row = $(
                            '<tr class="table-row">' +
                            '<td>' + (item.address || '<span class="text-muted">N/A</span>') + '</td>' +
                            '<td>' + (item.mac || '<span class="text-muted">N/A</span>') + '</td>' +
                            '<td>' + (item.comment || '<span class="text-muted">None</span>') + '</td>' +
                            '<td><span class="status-badge status-blocked"><i class="fas fa-ban"></i> Blocked</span></td>' +
                            '<td><button class="btn btn-danger btn-sm unblock-btn" data-id="' + item.id + '"><i class="fas fa-unlock"></i> Unblock</button></td>' +
                            '</tr>'
                        );
                        $('#blockedIpsTable tbody').append(row);
                    });
                }
            }, 'json').fail(function() {
                $('#blockedIpsTable tbody').html(
                    '<tr><td colspan="5" class="empty-state">' +
                    '<div class="icon"><i class="fas fa-exclamation-triangle"></i></div>' +
                    '<div class="content">' +
                    '<h3>CONNECTION ERROR</h3>' +
                    '<p>Failed to connect to server</p>' +
                    '</div>' +
                    '</td></tr>'
                );
            }).always(function() {
                $('#loader').removeClass('active');
            });
        }
        
        $(document).on('click', '.unblock-btn', function() {
            const btn = $(this);
            const id = btn.data('id');
            
            if (confirm('Are you sure you want to unblock this IP?')) {
                $('#loader').addClass('active');
                $.post('unblockbackend.php', {router: currentRouter, id: id}, function(response) {
                    if (response.success) {
                        btn.closest('tr').remove();
                        if ($('#blockedIpsTable tbody tr').length === 0) {
                            $('#blockedIpsTable tbody').html(
                                '<tr><td colspan="5" class="empty-state">' +
                                '<div class="icon"><i class="fas fa-inbox"></i></div>' +
                                '<div class="content">' +
                                '<h3>NO BLOCKED IPS</h3>' +
                                '<p>No blocked IPs found on this router</p>' +
                                '</div>' +
                                '</td></tr>'
                            );
                        }
                    }
                }, 'json').always(function() {
                    $('#loader').removeClass('active');
                });
            }
        });
    });
    </script>
</body>
</html>
