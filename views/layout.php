<?php
// Get menu titles identical to React topbar
$menuTitles = [
    'dashboard' => ['title' => 'Dashboard', 'subtitle' => 'Welcome back'],
    'staff-management' => ['title' => 'Staff Management', 'subtitle' => 'Manage staff attendance and overtime'],
    'sales' => ['title' => 'Sales Reports', 'subtitle' => 'View and export sales data'],
    'cashflow' => ['title' => 'Cashflow Management', 'subtitle' => 'Track income and expenses'],
    'customers' => ['title' => 'Customers', 'subtitle' => 'Manage customer information'],
    'piutang' => ['title' => 'Piutang (A/R)', 'subtitle' => 'Manage accounts receivable'],
    'suppliers' => ['title' => 'Suppliers', 'subtitle' => 'Manage supplier information'],
    'products' => ['title' => 'Products', 'subtitle' => 'Manage product catalog'],
    'inventory' => ['title' => 'Inventory', 'subtitle' => 'Track stock levels'],
    'payroll' => ['title' => 'Payroll Management', 'subtitle' => 'Manage staff payroll'],
    'proposal' => ['title' => 'Proposals', 'subtitle' => 'Submit and review proposals'],
    'overtime' => ['title' => 'Overtime Management', 'subtitle' => 'Approve overtime requests'],
    'settings' => ['title' => 'Settings', 'subtitle' => 'Manage system settings']
];

// Get current menu title
$currentMenuTitle = $menuTitles[$currentPage ?? 'dashboard'] ?? $menuTitles['dashboard'];

// Generate user initials exactly like React
$userInitials = '';
if (isset($_SESSION['user']['name'])) {
    $nameParts = explode(' ', $_SESSION['user']['name']);
    foreach ($nameParts as $part) {
        $userInitials .= strtoupper(substr($part, 0, 1));
    }
}

// Menu items exactly matching React sidebar
$menuItems = [
    [
        'id' => 'dashboard',
        'label' => 'Dashboard',
        'icon' => 'bar-chart-3',
        'allowedRoles' => ['staff', 'manager', 'administrasi']
    ],
    [
        'id' => 'staff-management',
        'label' => 'Staff Management',
        'icon' => 'user-check',
        'allowedRoles' => ['manager', 'administrasi']
    ],
    [
        'id' => 'sales',
        'label' => 'Sales Reports',
        'icon' => 'trending-up',
        'allowedRoles' => ['manager', 'administrasi']
    ],
    [
        'id' => 'cashflow',
        'label' => 'Cashflow',
        'icon' => 'dollar-sign',
        'allowedRoles' => ['manager', 'administrasi']
    ],
    [
        'id' => 'customers',
        'label' => 'Customers',
        'icon' => 'contact',
        'allowedRoles' => ['manager', 'administrasi']
    ],
    [
        'id' => 'piutang',
        'label' => 'Piutang (A/R)',
        'icon' => 'receipt',
        'allowedRoles' => ['manager', 'administrasi']
    ],
    [
        'id' => 'suppliers',
        'label' => 'Suppliers',
        'icon' => 'truck',
        'allowedRoles' => ['staff', 'manager', 'administrasi']
    ],
    [
        'id' => 'products',
        'label' => 'Products',
        'icon' => 'package',
        'allowedRoles' => ['staff', 'manager', 'administrasi']
    ],
    [
        'id' => 'inventory',
        'label' => 'Inventory',
        'icon' => 'archive',
        'allowedRoles' => ['staff', 'manager', 'administrasi']
    ],
    [
        'id' => 'payroll',
        'label' => 'Payroll',
        'icon' => 'wallet',
        'allowedRoles' => ['manager', 'administrasi']
    ],
    [
        'id' => 'proposal',
        'label' => 'Proposals',
        'icon' => 'file-text',
        'allowedRoles' => ['staff', 'manager', 'administrasi']
    ],
    [
        'id' => 'settings',
        'label' => 'Settings',
        'icon' => 'settings',
        'allowedRoles' => ['manager']
    ]
];

// Filter menu items by user role
$filteredMenuItems = [];
if (isset($_SESSION['user']['role'])) {
    foreach ($menuItems as $item) {
        if (in_array($_SESSION['user']['role'], $item['allowedRoles'])) {
            $filteredMenuItems[] = $item;
        }
    }
}

// Get store name matching React logic
function getStoreName() {
    if (isset($_SESSION['user']['stores']) && count($_SESSION['user']['stores']) > 0) {
        return count($_SESSION['user']['stores']) === 1 
            ? $_SESSION['user']['stores'][0]['name'] 
            : $_SESSION['user']['stores'][0]['name'] . ' +' . (count($_SESSION['user']['stores']) - 1);
    }
    
    // Fallback to ID-based mapping
    $storeId = $_SESSION['user']['storeId'] ?? 1;
    switch ($storeId) {
        case 1: return "Store 1";
        case 2: return "Store 2";
        default: return "Store";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $currentMenuTitle['title'] ?> - SPBU Management System</title>
    
    <!-- Modern CSS Framework (matching React design) -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        :root {
            --background: 0 0% 100%;
            --foreground: 224 71.4% 4.1%;
            --card: 0 0% 100%;
            --card-foreground: 224 71.4% 4.1%;
            --popover: 0 0% 100%;
            --popover-foreground: 224 71.4% 4.1%;
            --primary: 220.9 39.3% 11%;
            --primary-foreground: 210 20% 98%;
            --secondary: 220 14.3% 95.9%;
            --secondary-foreground: 220.9 39.3% 11%;
            --muted: 220 14.3% 95.9%;
            --muted-foreground: 220 8.9% 46.1%;
            --accent: 220 14.3% 95.9%;
            --accent-foreground: 220.9 39.3% 11%;
            --destructive: 0 84.2% 60.2%;
            --destructive-foreground: 210 20% 98%;
            --border: 220 13% 91%;
            --input: 220 13% 91%;
            --ring: 224 71.4% 4.1%;
            --radius: 0.5rem;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 16rem;
            height: 100vh;
            background: hsl(var(--card));
            border-right: 1px solid hsl(var(--border));
            z-index: 40;
        }

        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid hsl(var(--border));
        }

        .store-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .store-icon {
            background: hsl(var(--primary));
            border-radius: 0.5rem;
            width: 2.5rem;
            height: 2.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            color: hsl(var(--primary-foreground));
        }

        .sidebar-nav {
            padding: 1rem;
        }

        .nav-item {
            margin-bottom: 0.5rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem;
            border-radius: 0.375rem;
            color: hsl(var(--muted-foreground));
            text-decoration: none;
            transition: all 0.2s;
        }

        .nav-link:hover {
            background: hsl(var(--accent));
            color: hsl(var(--accent-foreground));
        }

        .nav-link.active {
            background: hsl(var(--accent));
            color: hsl(var(--accent-foreground));
        }

        .nav-icon {
            width: 1.25rem;
            height: 1.25rem;
        }

        .topbar {
            background: hsl(var(--card));
            border-bottom: 1px solid hsl(var(--border));
            padding: 1rem 1.5rem;
            margin-left: 16rem;
        }

        .topbar-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .page-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: hsl(var(--foreground));
            margin: 0;
        }

        .page-subtitle {
            color: hsl(var(--muted-foreground));
            margin: 0;
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-avatar {
            width: 2rem;
            height: 2rem;
            background: hsl(var(--primary));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: hsl(var(--primary-foreground));
            font-size: 0.875rem;
            font-weight: 500;
        }

        .main-content {
            margin-left: 16rem;
            padding: 1.5rem;
            min-height: calc(100vh - 4rem);
        }

        .logout-btn {
            position: absolute;
            bottom: 1rem;
            left: 1rem;
            right: 1rem;
        }

        .btn-ghost {
            background: transparent;
            border: none;
            color: hsl(var(--muted-foreground));
            padding: 0.75rem;
            border-radius: 0.375rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            width: 100%;
            text-align: left;
            transition: all 0.2s;
        }

        .btn-ghost:hover {
            background: hsl(var(--accent));
            color: hsl(var(--destructive));
        }
    </style>
</head>
<body>
    <!-- Sidebar - Exact match to React sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="store-info">
                <div class="store-icon">
                    <i class="fas fa-building"></i>
                </div>
                <div>
                    <h6 class="fw-semibold mb-0" data-testid="text-store-name">
                        <?= getStoreName() ?>
                    </h6>
                    <small class="text-muted text-capitalize" data-testid="text-user-role">
                        <?= $_SESSION['user']['role'] ?? '' ?>
                    </small>
                </div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <ul class="list-unstyled">
                <?php foreach ($filteredMenuItems as $item): ?>
                <li class="nav-item">
                    <a class="nav-link <?= ($currentPage ?? '') === $item['id'] ? 'active' : '' ?>" 
                       href="/<?= $item['id'] === 'dashboard' ? 'dashboard' : $item['id'] ?>"
                       data-testid="link-<?= $item['id'] ?>">
                        <i class="nav-icon fas fa-<?= str_replace('_', '-', $item['icon']) ?>"></i>
                        <?= $item['label'] ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="logout-btn">
            <a href="/logout" class="btn-ghost" data-testid="button-logout">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        </div>
    </aside>

    <!-- TopBar - Exact match to React topbar -->
    <header class="topbar">
        <div class="topbar-content">
            <div>
                <h1 class="page-title" data-testid="text-page-title">
                    <?= $currentMenuTitle['title'] ?>
                </h1>
                <p class="page-subtitle" data-testid="text-page-subtitle">
                    <?= $currentMenuTitle['subtitle'] ?>, <span class="fw-medium"><?= $_SESSION['user']['name'] ?? '' ?></span>
                </p>
            </div>

            <div class="topbar-actions">
                <button class="btn btn-ghost" data-testid="button-notifications">
                    <i class="fas fa-bell"></i>
                </button>

                <div class="d-flex align-items-center gap-2">
                    <div class="user-avatar" data-testid="text-user-initials">
                        <?= $userInitials ?>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Alerts exactly matching React toast styling -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?= htmlspecialchars($_SESSION['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?= htmlspecialchars($_SESSION['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <?= $content ?>
    </main>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>