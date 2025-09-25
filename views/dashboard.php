<?php
$title = 'Dashboard';
$currentPage = 'dashboard';
ob_start();
?>

<style>
.dashboard-card {
    background: hsl(var(--card));
    border: 1px solid hsl(var(--border));
    border-radius: var(--radius);
    box-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
}

.dashboard-card-content {
    padding: 1.5rem;
}

.icon-container {
    padding: 0.75rem;
    border-radius: 0.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 3rem;
    height: 3rem;
}

.icon-container.green {
    background-color: rgb(220 252 231);
    color: rgb(22 163 74);
}

.icon-container.red {
    background-color: rgb(254 226 226);
    color: rgb(220 38 38);
}

.icon-container.blue {
    background-color: rgb(219 234 254);
    color: rgb(37 99 235);
}

.wallet-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 1rem;
    overflow: hidden;
}

.wallet-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.wallet-balance {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.wallet-subtitle {
    opacity: 0.8;
    font-size: 0.875rem;
}

.wallet-actions {
    display: flex;
    gap: 0.5rem;
    margin-top: 1.5rem;
}

.wallet-btn {
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 0.5rem;
    font-size: 0.875rem;
    transition: all 0.2s;
}

.wallet-btn:hover {
    background: rgba(255, 255, 255, 0.3);
}

.activity-card {
    min-height: 300px;
}

.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    color: hsl(var(--muted-foreground));
}

.empty-state .icon {
    font-size: 3rem;
    opacity: 0.5;
    margin-bottom: 1rem;
}
</style>

<div class="mb-4" style="margin-bottom: 2rem;">
    <!-- Main Stats Cards - Exact match to React dashboard -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-md-6 col-lg-3">
            <div class="dashboard-card">
                <div class="dashboard-card-content">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-container green">
                            <i class="fas fa-trending-up"></i>
                        </div>
                        <div>
                            <p class="text-muted mb-1" style="font-size: 0.875rem;">Total Pemasukan</p>
                            <p class="h4 fw-bold mb-0" data-testid="text-total-income">
                                <?= $stats['totalIncome'] ?? "Rp 0" ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-lg-3">
            <div class="dashboard-card">
                <div class="dashboard-card-content">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-container red">
                            <i class="fas fa-trending-down"></i>
                        </div>
                        <div>
                            <p class="text-muted mb-1" style="font-size: 0.875rem;">Total Pengeluaran</p>
                            <p class="h4 fw-bold mb-0" data-testid="text-total-expenses">
                                <?= $stats['totalExpenses'] ?? "Rp 0" ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-lg-3">
            <div class="dashboard-card">
                <div class="dashboard-card-content">
                    <div class="d-flex align-items-center gap-3">
                        <?php
                        $isNegative = isset($stats['profit']) && strpos($stats['profit'], '-') !== false;
                        $iconColorClass = $isNegative ? 'red' : 'green';
                        $textColorClass = $isNegative ? 'text-danger' : 'text-success';
                        ?>
                        <div class="icon-container <?= $iconColorClass ?>">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div>
                            <p class="text-muted mb-1" style="font-size: 0.875rem;">Keuntungan</p>
                            <p class="h4 fw-bold mb-0 <?= $textColorClass ?>" data-testid="text-profit">
                                <?= $stats['profit'] ?? "Rp 0" ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-lg-3">
            <div class="dashboard-card">
                <div class="dashboard-card-content">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-container blue">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <div>
                            <p class="text-muted mb-1" style="font-size: 0.875rem;">Saldo Total Semua Store</p>
                            <p class="h4 fw-bold mb-0" data-testid="text-wallet-balance">
                                <?= $stats['totalWalletBalance'] ?? "Rp 0" ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Banking Style Wallet - Exact match to React MobileBankingWallet -->
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="wallet-card dashboard-card-content">
                <div class="wallet-header">
                    <div>
                        <h5 class="mb-0">Dompet Digital SPBU</h5>
                        <small class="wallet-subtitle">Kelola keuangan dengan mudah</small>
                    </div>
                    <i class="fas fa-credit-card" style="font-size: 1.5rem; opacity: 0.8;"></i>
                </div>
                
                <div class="wallet-balance">
                    <?= $stats['totalWalletBalance'] ?? "Rp 0" ?>
                </div>
                <div class="wallet-subtitle">Total saldo tersedia</div>
                
                <div class="wallet-actions">
                    <button class="wallet-btn">
                        <i class="fas fa-plus me-1"></i>
                        Top Up
                    </button>
                    <button class="wallet-btn">
                        <i class="fas fa-paper-plane me-1"></i>
                        Transfer
                    </button>
                    <button class="wallet-btn">
                        <i class="fas fa-history me-1"></i>
                        History
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Store Wallets - Exact match to React dashboard -->
    <?php if (!empty($storeWallets)): ?>
    <div class="row g-4 mb-4">
        <div class="col-12">
            <h5 class="mb-4">Store Wallets</h5>
            <div class="row g-4">
                <?php foreach ($storeWallets as $store): ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="dashboard-card">
                        <div class="dashboard-card-content">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h6 class="mb-0"><?= htmlspecialchars($store['storeName']) ?></h6>
                                <span class="badge bg-primary"><?= $store['walletCount'] ?> Wallets</span>
                            </div>
                            <div class="mb-3">
                                <p class="text-muted mb-1" style="font-size: 0.875rem;">Total Balance</p>
                                <p class="h5 fw-bold mb-0"><?= htmlspecialchars($store['totalBalance']) ?></p>
                            </div>
                            <div class="mt-3">
                                <small class="text-muted">Wallets:</small>
                                <?php foreach ($store['wallets'] as $wallet): ?>
                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <span class="small"><?= htmlspecialchars($wallet['name']) ?></span>
                                    <span class="small fw-bold"><?= htmlspecialchars($wallet['balance']) ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Recent Activity - Exact match to React dashboard -->
    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <div class="dashboard-card activity-card">
                <div class="dashboard-card-content">
                    <h5 class="mb-4">Recent Attendance</h5>
                    <div class="empty-state">
                        <div class="icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <p class="mb-0">No recent attendance records</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="dashboard-card activity-card">
                <div class="dashboard-card-content">
                    <h5 class="mb-4">Pending Actions</h5>
                    <div class="empty-state">
                        <div class="icon">
                            <i class="fas fa-file-text"></i>
                        </div>
                        <p class="mb-0">No pending actions</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'layout.php';
?>