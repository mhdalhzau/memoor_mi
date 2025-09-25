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

// Get current menu title - provide default value for currentPage
$currentPage = $currentPage ?? 'dashboard';
$currentMenuTitle = $menuTitles[$currentPage] ?? $menuTitles['dashboard'];

// Generate user initials exactly like React
$userInitials = '';
if (isset($_SESSION['user']['name'])) {
    $nameParts = explode(' ', $_SESSION['user']['name']);
    foreach ($nameParts as $part) {
        $userInitials .= strtoupper(substr($part, 0, 1));
    }
}

// Menu items with Font Awesome icons
$menuItems = [
    [
        'id' => 'dashboard',
        'label' => 'Dashboard',
        'icon' => 'chart-bar',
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
        'icon' => 'chart-line',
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
        'icon' => 'users',
        'allowedRoles' => ['manager', 'administrasi']
    ],
    [
        'id' => 'piutang',
        'label' => 'Piutang (A/R)',
        'icon' => 'file-invoice',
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
        'icon' => 'box',
        'allowedRoles' => ['staff', 'manager', 'administrasi']
    ],
    [
        'id' => 'inventory',
        'label' => 'Inventory',
        'icon' => 'warehouse',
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
        'icon' => 'file-alt',
        'allowedRoles' => ['staff', 'manager', 'administrasi']
    ],
    [
        'id' => 'settings',
        'label' => 'Settings',
        'icon' => 'cog',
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
    
    <!-- Tailwind CSS Framework -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <script>
        // Tailwind config for custom colors
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        border: "hsl(220 13% 91%)",
                        input: "hsl(220 13% 91%)",
                        ring: "hsl(224 71.4% 4.1%)",
                        background: "hsl(0 0% 100%)",
                        foreground: "hsl(224 71.4% 4.1%)",
                        primary: {
                            DEFAULT: "hsl(220.9 39.3% 11%)",
                            foreground: "hsl(210 20% 98%)",
                        },
                        secondary: {
                            DEFAULT: "hsl(220 14.3% 95.9%)",
                            foreground: "hsl(220.9 39.3% 11%)",
                        },
                        destructive: {
                            DEFAULT: "hsl(0 84.2% 60.2%)",
                            foreground: "hsl(210 20% 98%)",
                        },
                        muted: {
                            DEFAULT: "hsl(220 14.3% 95.9%)",
                            foreground: "hsl(220 8.9% 46.1%)",
                        },
                        accent: {
                            DEFAULT: "hsl(220 14.3% 95.9%)",
                            foreground: "hsl(220.9 39.3% 11%)",
                        },
                        card: {
                            DEFAULT: "hsl(0 0% 100%)",
                            foreground: "hsl(224 71.4% 4.1%)",
                        },
                    },
                }
            }
        }
    </script>
</head>
<body>
    <!-- Mobile menu overlay -->
    <div id="mobile-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-30 lg:hidden hidden"></div>
    
    <!-- Mobile menu button -->
    <button id="mobile-menu-btn" class="fixed top-4 left-4 z-50 lg:hidden bg-white rounded-md p-2 shadow-md">
        <i class="fas fa-bars text-gray-600"></i>
    </button>

    <!-- Sidebar with responsive Tailwind classes -->
    <aside id="sidebar" class="fixed left-0 top-0 w-64 h-screen bg-card border-r border-border z-40 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out">
        <div class="p-6 border-b border-border">
            <div class="flex items-center gap-3">
                <div class="bg-primary rounded-lg w-10 h-10 flex items-center justify-center text-primary-foreground">
                    <i class="fas fa-building"></i>
                </div>
                <div>
                    <h6 class="font-semibold text-foreground" data-testid="text-store-name">
                        <?= getStoreName() ?>
                    </h6>
                    <small class="text-muted-foreground capitalize" data-testid="text-user-role">
                        <?= $_SESSION['user']['role'] ?? '' ?>
                    </small>
                </div>
            </div>
        </div>

        <nav class="p-4">
            <ul class="space-y-2">
                <?php foreach ($filteredMenuItems as $item): ?>
                <li>
                    <a class="flex items-center gap-3 px-3 py-2 rounded-md text-muted-foreground hover:bg-accent hover:text-accent-foreground transition-colors <?= $currentPage === $item['id'] ? 'bg-accent text-accent-foreground' : '' ?>" 
                       href="/<?= $item['id'] === 'dashboard' ? 'dashboard' : $item['id'] ?>"
                       data-testid="link-<?= $item['id'] ?>">
                        <i class="w-5 h-5 fas fa-<?= $item['icon'] ?>"></i>
                        <?= $item['label'] ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="absolute bottom-4 left-4 right-4">
            <a href="/logout" class="flex items-center gap-3 px-3 py-2 rounded-md text-muted-foreground hover:bg-accent hover:text-destructive transition-colors w-full" data-testid="button-logout">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        </div>
    </aside>

    <!-- TopBar with Tailwind classes -->
    <header class="bg-card border-b border-border p-4 lg:ml-64">
        <div class="flex items-center justify-between">
            <div class="ml-12 lg:ml-0">
                <h1 class="text-2xl font-bold text-foreground" data-testid="text-page-title">
                    <?= $currentMenuTitle['title'] ?>
                </h1>
                <p class="text-muted-foreground" data-testid="text-page-subtitle">
                    <?= $currentMenuTitle['subtitle'] ?>, <span class="font-medium"><?= $_SESSION['user']['name'] ?? '' ?></span>
                </p>
            </div>

            <div class="flex items-center gap-4">
                <button class="p-2 text-muted-foreground hover:text-foreground transition-colors" data-testid="button-notifications">
                    <i class="fas fa-bell"></i>
                </button>

                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 bg-primary rounded-full flex items-center justify-center text-primary-foreground text-sm font-medium" data-testid="text-user-initials">
                        <?= $userInitials ?>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content with Tailwind classes -->
    <main class="lg:ml-64 p-6 min-h-screen">
        <!-- Alerts with Tailwind styling -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="mb-4 bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-md flex items-center" role="alert">
                <i class="fas fa-check-circle mr-2"></i>
                <?= htmlspecialchars($_SESSION['success']) ?>
                <button type="button" class="ml-auto text-green-600 hover:text-green-800" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="mb-4 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-md flex items-center" role="alert">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                <?= htmlspecialchars($_SESSION['error']) ?>
                <button type="button" class="ml-auto text-red-600 hover:text-red-800" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <?= $content ?? '' ?>
    </main>

    <!-- Mobile menu JavaScript -->
    <script>
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('mobile-overlay');
        
        function toggleMobileMenu() {
            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');
        }
        
        mobileMenuBtn.addEventListener('click', toggleMobileMenu);
        overlay.addEventListener('click', toggleMobileMenu);
        
        // Close mobile menu when clicking nav links
        document.querySelectorAll('#sidebar a').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 1024) {
                    toggleMobileMenu();
                }
            });
        });
    </script>
</body>
</html>