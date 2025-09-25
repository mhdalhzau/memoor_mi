<?php
$title = 'Dashboard';
$currentPage = 'dashboard';
ob_start();
?>


<div class="space-y-8">
    <!-- Main Stats Cards with Tailwind -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-card border border-border rounded-lg shadow-sm">
            <div class="p-6">
                <div class="flex items-center gap-3">
                    <div class="p-3 bg-green-100 text-green-600 rounded-lg w-12 h-12 flex items-center justify-center">
                        <i class="fas fa-arrow-trend-up"></i>
                    </div>
                    <div>
                        <p class="text-muted-foreground text-sm mb-1">Total Pemasukan</p>
                        <p class="text-2xl font-bold" data-testid="text-total-income">
                            <?= $stats['totalIncome'] ?? "Rp 0" ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-card border border-border rounded-lg shadow-sm">
            <div class="p-6">
                <div class="flex items-center gap-3">
                    <div class="p-3 bg-red-100 text-red-600 rounded-lg w-12 h-12 flex items-center justify-center">
                        <i class="fas fa-arrow-trend-down"></i>
                    </div>
                    <div>
                        <p class="text-muted-foreground text-sm mb-1">Total Pengeluaran</p>
                        <p class="text-2xl font-bold" data-testid="text-total-expenses">
                            <?= $stats['totalExpenses'] ?? "Rp 0" ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-card border border-border rounded-lg shadow-sm">
            <div class="p-6">
                <div class="flex items-center gap-3">
                    <?php
                    $isNegative = isset($stats['profit']) && strpos($stats['profit'], '-') !== false;
                    $iconColorClass = $isNegative ? 'bg-red-100 text-red-600' : 'bg-green-100 text-green-600';
                    $textColorClass = $isNegative ? 'text-red-600' : 'text-green-600';
                    ?>
                    <div class="p-3 <?= $iconColorClass ?> rounded-lg w-12 h-12 flex items-center justify-center">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div>
                        <p class="text-muted-foreground text-sm mb-1">Keuntungan</p>
                        <p class="text-2xl font-bold <?= $textColorClass ?>" data-testid="text-profit">
                            <?= $stats['profit'] ?? "Rp 0" ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-card border border-border rounded-lg shadow-sm">
            <div class="p-6">
                <div class="flex items-center gap-3">
                    <div class="p-3 bg-blue-100 text-blue-600 rounded-lg w-12 h-12 flex items-center justify-center">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div>
                        <p class="text-muted-foreground text-sm mb-1">Saldo Total Semua Store</p>
                        <p class="text-2xl font-bold" data-testid="text-wallet-balance">
                            <?= $stats['totalWalletBalance'] ?? "Rp 0" ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Banking Style Wallet with Tailwind -->
    <div class="bg-gradient-to-br from-indigo-500 to-purple-600 text-white rounded-xl p-6 overflow-hidden">
        <div class="flex justify-between items-center mb-4">
            <div>
                <h5 class="text-lg font-semibold mb-0">Dompet Digital SPBU</h5>
                <small class="opacity-80 text-sm">Kelola keuangan dengan mudah</small>
            </div>
            <i class="fas fa-credit-card text-2xl opacity-80"></i>
        </div>
        
        <div class="text-3xl font-bold mb-2">
            <?= $stats['totalWalletBalance'] ?? "Rp 0" ?>
        </div>
        <div class="opacity-80 text-sm mb-6">Total saldo tersedia</div>
        
        <div class="flex gap-2 flex-wrap">
            <button class="bg-white bg-opacity-20 hover:bg-opacity-30 transition-all px-4 py-2 rounded-lg text-sm">
                <i class="fas fa-plus mr-1"></i>
                Top Up
            </button>
            <button class="bg-white bg-opacity-20 hover:bg-opacity-30 transition-all px-4 py-2 rounded-lg text-sm">
                <i class="fas fa-paper-plane mr-1"></i>
                Transfer
            </button>
            <button class="bg-white bg-opacity-20 hover:bg-opacity-30 transition-all px-4 py-2 rounded-lg text-sm">
                <i class="fas fa-history mr-1"></i>
                History
            </button>
        </div>
    </div>

    <!-- Store Wallets with Tailwind -->
    <?php if (!empty($storeWallets)): ?>
    <div>
        <h5 class="text-xl font-semibold mb-4">Store Wallets</h5>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($storeWallets as $store): ?>
            <div class="bg-card border border-border rounded-lg shadow-sm">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-3">
                        <h6 class="font-semibold"><?= htmlspecialchars($store['storeName']) ?></h6>
                        <span class="bg-primary text-primary-foreground px-2 py-1 rounded-full text-xs"><?= $store['walletCount'] ?> Wallets</span>
                    </div>
                    <div class="mb-3">
                        <p class="text-muted-foreground text-sm mb-1">Total Balance</p>
                        <p class="text-xl font-bold"><?= htmlspecialchars($store['totalBalance']) ?></p>
                    </div>
                    <div class="mt-3">
                        <small class="text-muted-foreground">Wallets:</small>
                        <?php foreach ($store['wallets'] as $wallet): ?>
                        <div class="flex justify-between items-center mt-2">
                            <span class="text-sm"><?= htmlspecialchars($wallet['name']) ?></span>
                            <span class="text-sm font-bold"><?= htmlspecialchars($wallet['balance']) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Recent Activity with Tailwind -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-card border border-border rounded-lg shadow-sm min-h-[300px]">
            <div class="p-6">
                <h5 class="text-lg font-semibold mb-4">Recent Attendance</h5>
                <div class="text-center py-16 text-muted-foreground">
                    <div class="text-5xl opacity-50 mb-4">
                        <i class="fas fa-clock"></i>
                    </div>
                    <p>No recent attendance records</p>
                </div>
            </div>
        </div>

        <div class="bg-card border border-border rounded-lg shadow-sm min-h-[300px]">
            <div class="p-6">
                <h5 class="text-lg font-semibold mb-4">Pending Actions</h5>
                <div class="text-center py-16 text-muted-foreground">
                    <div class="text-5xl opacity-50 mb-4">
                        <i class="fas fa-file-text"></i>
                    </div>
                    <p>No pending actions</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'layout.php';
?>