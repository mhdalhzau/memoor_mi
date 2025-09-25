<?php
$title = 'Cashflow Management';
$currentPage = 'cashflow';
ob_start();

// Check permissions 
$canManage = $_SESSION['user']['role'] === 'manager' || $_SESSION['user']['role'] === 'administrasi';
$selectedCategory = $_GET['category'] ?? 'all';
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// Cashflow categories exactly like React
$incomeTypes = [
    "Penjualan (Transfer rekening)",
    "Pendapatan Jasa/Komisi", 
    "Penambahan Modal",
    "Penagihan Utang/Cicilan",
    "Terima Pinjaman",
    "Transaksi Agen Pembayaran (Income)",
    "Pendapatan Di Luar Usaha",
    "Pendapatan Lain-lain"
];

$expenseTypes = [
    "Pembelian stok (Pembelian Minyak)",
    "Pembelian bahan baku", 
    "Biaya operasional",
    "Gaji/Bonus Karyawan",
    "Pemberian Utang",
    "Transaksi Agen Pembayaran (Expense)",
    "Pembayaran Utang/Cicilan",
    "Pengeluaran usaha untuk membayar utang/cicilan",
    "Pengeluaran Di Luar Usaha",
    "Pengeluaran Lain-lain"
];

$investmentTypes = ["Investasi Lain-lain"];
?>

<style>
.cashflow-card {
    background: hsl(var(--card));
    border: 1px solid hsl(var(--border));
    border-radius: var(--radius);
    box-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
    margin-bottom: 1.5rem;
}

.category-tabs {
    display: flex;
    gap: 0.25rem;
    margin-bottom: 1.5rem;
    overflow-x: auto;
    padding-bottom: 0.5rem;
}

.category-tab {
    background: hsl(var(--muted));
    border: 1px solid hsl(var(--border));
    border-radius: 0.375rem;
    padding: 0.5rem 1rem;
    text-decoration: none;
    color: hsl(var(--muted-foreground));
    white-space: nowrap;
    transition: all 0.2s;
}

.category-tab.active {
    background: hsl(var(--primary));
    color: hsl(var(--primary-foreground));
    border-color: hsl(var(--primary));
}

.category-tab.income {
    background: #dcfce7;
    color: #166534;
    border-color: #bbf7d0;
}

.category-tab.expense {
    background: #fee2e2;
    color: #991b1b;
    border-color: #fecaca;
}

.category-tab.investment {
    background: #dbeafe;
    color: #1e40af;
    border-color: #bfdbfe;
}

.summary-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 0.5rem;
    padding: 1.5rem;
    margin-bottom: 1rem;
}

.summary-card.income {
    background: linear-gradient(135deg, #10b981 0%, #065f46 100%);
}

.summary-card.expense {
    background: linear-gradient(135deg, #ef4444 0%, #991b1b 100%);
}

.summary-card.investment {
    background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%);
}

.summary-card h3 {
    font-size: 2rem;
    font-weight: 700;
    margin: 0;
}

.cashflow-modal {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.cashflow-modal-content {
    background: hsl(var(--card));
    border-radius: 0.5rem;
    padding: 2rem;
    max-width: 600px;
    width: 90%;
    max-height: 80vh;
    overflow-y: auto;
    box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1);
}

.conditional-field {
    background: hsl(var(--muted) / 0.3);
    border: 1px dashed hsl(var(--border));
    border-radius: 0.375rem;
    padding: 1rem;
    margin: 1rem 0;
}

.calculation-display {
    background: hsl(var(--muted));
    border-radius: 0.375rem;
    padding: 0.75rem;
    font-family: monospace;
    font-weight: 600;
    text-align: right;
}

.badge {
    display: inline-flex;
    align-items: center;
    border-radius: 0.375rem;
    padding: 0.25rem 0.75rem;
    font-size: 0.75rem;
    font-weight: 600;
    line-height: 1;
}

.badge-income {
    background: #dcfce7;
    color: #166534;
}

.badge-expense {
    background: #fee2e2;
    color: #991b1b;
}

.badge-investment {
    background: #dbeafe;
    color: #1e40af;
}

.badge-success {
    background: #dcfce7;
    color: #166534;
}

.badge-warning {
    background: #fef3c7;
    color: #92400e;
}

.btn-success {
    background: #10b981;
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 0.375rem;
    cursor: pointer;
    font-weight: 600;
}

.btn-danger {
    background: #ef4444;
    color: white;
    border: none;
    padding: 0.5rem 1rem;
    border-radius: 0.375rem;
    cursor: pointer;
}
</style>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">Cashflow Management</h4>
    <button class="btn btn-primary" onclick="showAddModal()" data-testid="button-add-cashflow">
        <i class="fas fa-plus me-1"></i>
        New Transaction
    </button>
</div>

<!-- Category Tabs -->
<div class="category-tabs">
    <a href="?category=all&start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" 
       class="category-tab <?= $selectedCategory === 'all' ? 'active' : '' ?>">
        <i class="fas fa-chart-line me-1"></i>
        All Transactions
    </a>
    <a href="?category=income&start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" 
       class="category-tab income <?= $selectedCategory === 'income' ? 'active' : '' ?>"
       data-testid="tab-income">
        <i class="fas fa-arrow-up me-1"></i>
        Income
    </a>
    <a href="?category=expense&start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" 
       class="category-tab expense <?= $selectedCategory === 'expense' ? 'active' : '' ?>"
       data-testid="tab-expense">
        <i class="fas fa-arrow-down me-1"></i>
        Expense
    </a>
    <a href="?category=investment&start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" 
       class="category-tab investment <?= $selectedCategory === 'investment' ? 'active' : '' ?>"
       data-testid="tab-investment">
        <i class="fas fa-chart-pie me-1"></i>
        Investment
    </a>
</div>

<!-- Filter Card -->
<div class="cashflow-card">
    <div class="p-4">
        <div class="d-flex align-items-center gap-2 mb-3">
            <i class="fas fa-filter"></i>
            <h6 class="mb-0">Filter Periode</h6>
        </div>
        <form method="GET" class="row g-3">
            <input type="hidden" name="category" value="<?= $selectedCategory ?>">
            <div class="col-md-4">
                <label class="form-label">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control" value="<?= $startDate ?>" data-testid="input-start-date">
            </div>
            <div class="col-md-4">
                <label class="form-label">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control" value="<?= $endDate ?>" data-testid="input-end-date">
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary" data-testid="button-filter">
                    <i class="fas fa-search me-1"></i>
                    Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="summary-card income">
            <div class="d-flex align-items-center gap-3">
                <i class="fas fa-arrow-up" style="font-size: 2rem; opacity: 0.8;"></i>
                <div>
                    <p class="mb-1" style="opacity: 0.8;">Total Income</p>
                    <h3 id="totalIncome" data-testid="text-total-income">
                        <?= isset($summary) ? 'Rp ' . number_format($summary['totalIncome'], 0, ',', '.') : 'Rp 0' ?>
                    </h3>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="summary-card expense">
            <div class="d-flex align-items-center gap-3">
                <i class="fas fa-arrow-down" style="font-size: 2rem; opacity: 0.8;"></i>
                <div>
                    <p class="mb-1" style="opacity: 0.8;">Total Expense</p>
                    <h3 id="totalExpense" data-testid="text-total-expense">
                        <?= isset($summary) ? 'Rp ' . number_format($summary['totalExpense'], 0, ',', '.') : 'Rp 0' ?>
                    </h3>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="summary-card">
            <div class="d-flex align-items-center gap-3">
                <i class="fas fa-calculator" style="font-size: 2rem; opacity: 0.8;"></i>
                <div>
                    <p class="mb-1" style="opacity: 0.8;">Net Flow</p>
                    <h3 id="netFlow" data-testid="text-net-flow">
                        <?= isset($summary) ? 'Rp ' . number_format($summary['netFlow'], 0, ',', '.') : 'Rp 0' ?>
                    </h3>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Transactions Table -->
<div class="cashflow-card">
    <div class="p-4">
        <div class="d-flex align-items-center gap-2 mb-3">
            <i class="fas fa-table"></i>
            <h6 class="mb-0">Transaction Records</h6>
        </div>
        
        <?php if (empty($transactions)): ?>
            <div class="text-center py-5">
                <i class="fas fa-money-bill-wave" style="font-size: 3rem; opacity: 0.3; margin-bottom: 1rem;"></i>
                <h5 class="text-muted">No Transactions</h5>
                <p class="text-muted">No cashflow records found for the selected period</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $transaction): ?>
                        <tr data-testid="row-transaction-<?= $transaction['id'] ?>">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fas fa-calendar-alt text-muted"></i>
                                    <?= date('d/m/Y', strtotime($transaction['date'])) ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-<?= strtolower($transaction['category']) ?>">
                                    <?= ucfirst($transaction['category']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="small">
                                    <?= htmlspecialchars($transaction['type']) ?>
                                </div>
                            </td>
                            <td>
                                <div class="fw-medium">
                                    <?= htmlspecialchars($transaction['description']) ?>
                                </div>
                                <?php if ($transaction['notes']): ?>
                                <div class="small text-muted">
                                    <?= htmlspecialchars($transaction['notes']) ?>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($transaction['customer_id']): ?>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fas fa-user text-primary"></i>
                                    <?= htmlspecialchars($transaction['customer_name']) ?>
                                </div>
                                <?php else: ?>
                                <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="fw-bold <?= $transaction['category'] === 'income' ? 'text-success' : 'text-danger' ?>" 
                                      data-testid="text-amount-<?= $transaction['id'] ?>">
                                    <?= $transaction['category'] === 'income' ? '+' : '-' ?>
                                    Rp <?= number_format($transaction['amount'], 0, ',', '.') ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?= $transaction['payment_status'] === 'lunas' ? 'success' : 'warning' ?>">
                                    <?= ucfirst($transaction['payment_status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button class="btn btn-outline-primary btn-sm" 
                                            onclick="viewTransaction('<?= $transaction['id'] ?>')"
                                            data-testid="button-view-<?= $transaction['id'] ?>">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if ($canManage): ?>
                                    <button class="btn btn-outline-secondary btn-sm"
                                            onclick="editTransaction('<?= $transaction['id'] ?>')"
                                            data-testid="button-edit-<?= $transaction['id'] ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-outline-danger btn-sm"
                                            onclick="deleteTransaction('<?= $transaction['id'] ?>')"
                                            data-testid="button-delete-<?= $transaction['id'] ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add/Edit Transaction Modal -->
<div id="transactionModal" class="cashflow-modal" style="display: none;">
    <div class="cashflow-modal-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0" id="modalTitle">
                <i class="fas fa-plus me-2"></i>
                Add New Transaction
            </h5>
            <button class="btn-close" onclick="hideTransactionModal()">×</button>
        </div>
        
        <form id="transactionForm">
            <input type="hidden" id="transactionId" name="id">
            
            <!-- Category Selection -->
            <div class="mb-3">
                <label class="form-label">Category</label>
                <select id="transactionCategory" name="category" class="form-select" required onchange="updateTypeOptions()" data-testid="select-category">
                    <option value="">Select Category</option>
                    <option value="income">Income</option>
                    <option value="expense">Expense</option>
                    <option value="investment">Investment</option>
                </select>
            </div>
            
            <!-- Type Selection -->
            <div class="mb-3">
                <label class="form-label">Transaction Type</label>
                <select id="transactionType" name="type" class="form-select" required onchange="updateConditionalFields()" data-testid="select-type">
                    <option value="">Select Type</option>
                </select>
            </div>
            
            <!-- Basic Fields -->
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">Date</label>
                    <input type="date" id="transactionDate" name="date" class="form-control" required data-testid="input-date">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Amount</label>
                    <input type="number" id="transactionAmount" name="amount" class="form-control" min="0" step="0.01" required data-testid="input-amount">
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Description</label>
                <input type="text" id="transactionDescription" name="description" class="form-control" required data-testid="input-description">
            </div>
            
            <div class="mb-3">
                <label class="form-label">Notes (Optional)</label>
                <textarea id="transactionNotes" name="notes" class="form-control" rows="3" data-testid="textarea-notes"></textarea>
            </div>
            
            <!-- Payment Status -->
            <div class="mb-3">
                <label class="form-label">Payment Status</label>
                <select id="paymentStatus" name="payment_status" class="form-select" required onchange="updateCustomerField()" data-testid="select-payment-status">
                    <option value="lunas">Lunas (Paid)</option>
                    <option value="belum_lunas">Belum Lunas (Unpaid)</option>
                </select>
            </div>
            
            <!-- Conditional Fields -->
            
            <!-- Customer Selection (for Pemberian Utang + belum_lunas) -->
            <div id="customerField" class="conditional-field" style="display: none;">
                <label class="form-label">Customer</label>
                <select id="customerId" name="customer_id" class="form-select" data-testid="select-customer">
                    <option value="">Select Customer</option>
                    <!-- Will be populated dynamically -->
                </select>
                <small class="form-text text-muted">Required for unpaid debt transactions</small>
            </div>
            
            <!-- Pembelian Minyak Fields -->
            <div id="pembelianMinyakFields" class="conditional-field" style="display: none;">
                <h6>Pembelian Minyak Details</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Jumlah Galon</label>
                        <input type="number" id="jumlahGalon" name="jumlah_galon" class="form-control" min="0" onchange="calculatePembelianMinyak()" data-testid="input-jumlah-galon">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Pajak Ongkos</label>
                        <input type="number" id="pajakOngkos" name="pajak_ongkos" class="form-control" min="0" onchange="calculatePembelianMinyak()" data-testid="input-pajak-ongkos">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Pajak Transfer</label>
                        <input type="number" id="pajakTransfer" name="pajak_transfer" class="form-control" min="0" value="2500" onchange="calculatePembelianMinyak()" data-testid="input-pajak-transfer">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Total Pengeluaran</label>
                        <div class="calculation-display" id="totalPengeluaran" data-testid="display-total-pengeluaran">Rp 0</div>
                    </div>
                </div>
            </div>
            
            <!-- Transfer Rekening Fields -->
            <div id="transferRekeningFields" class="conditional-field" style="display: none;">
                <h6>Transfer Rekening Details</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Konter</label>
                        <select id="konter" name="konter" class="form-select" onchange="calculateTransferRekening()" data-testid="select-konter">
                            <option value="Dia store">Dia store</option>
                            <option value="manual">Manual</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Pajak Transfer Rekening</label>
                        <input type="number" id="pajakTransferRekening" name="pajak_transfer_rekening" class="form-control" min="0" onchange="calculateTransferRekening()" data-testid="input-pajak-transfer-rekening">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Hasil</label>
                        <div class="calculation-display" id="hasil" data-testid="display-hasil">Rp 0</div>
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-success" data-testid="button-save-transaction">
                    <i class="fas fa-save me-1"></i>
                    Save Transaction
                </button>
                <button type="button" class="btn btn-secondary" onclick="hideTransactionModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
// Transaction types exactly like React
const incomeTypes = <?= json_encode($incomeTypes) ?>;
const expenseTypes = <?= json_encode($expenseTypes) ?>;
const investmentTypes = <?= json_encode($investmentTypes) ?>;

let customers = [];
let editingTransactionId = null;

// Format rupiah
function formatRupiah(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(amount);
}

// Load customers
async function loadCustomers() {
    try {
        const response = await fetch('/api/customers');
        customers = await response.json();
        
        const customerSelect = document.getElementById('customerId');
        customerSelect.innerHTML = '<option value="">Select Customer</option>';
        
        customers.forEach(customer => {
            const option = document.createElement('option');
            option.value = customer.id;
            option.textContent = customer.name;
            customerSelect.appendChild(option);
        });
    } catch (error) {
        console.error('Error loading customers:', error);
    }
}

// Show add modal
function showAddModal() {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus me-2"></i>Add New Transaction';
    document.getElementById('transactionForm').reset();
    document.getElementById('transactionId').value = '';
    document.getElementById('transactionDate').value = new Date().toISOString().split('T')[0];
    editingTransactionId = null;
    
    // Reset conditional fields
    hideAllConditionalFields();
    
    document.getElementById('transactionModal').style.display = 'flex';
    loadCustomers();
}

// Hide modal
function hideTransactionModal() {
    document.getElementById('transactionModal').style.display = 'none';
    hideAllConditionalFields();
}

// Update type options based on category
function updateTypeOptions() {
    const category = document.getElementById('transactionCategory').value;
    const typeSelect = document.getElementById('transactionType');
    
    typeSelect.innerHTML = '<option value="">Select Type</option>';
    
    let types = [];
    if (category === 'income') types = incomeTypes;
    else if (category === 'expense') types = expenseTypes;
    else if (category === 'investment') types = investmentTypes;
    
    types.forEach(type => {
        const option = document.createElement('option');
        option.value = type;
        option.textContent = type;
        typeSelect.appendChild(option);
    });
    
    // Reset conditional fields when category changes
    hideAllConditionalFields();
}

// Update conditional fields based on type and payment status
function updateConditionalFields() {
    const type = document.getElementById('transactionType').value;
    
    hideAllConditionalFields();
    
    // Show specific fields based on type
    if (type === 'Pembelian stok (Pembelian Minyak)') {
        document.getElementById('pembelianMinyakFields').style.display = 'block';
    } else if (type === 'Penjualan (Transfer rekening)') {
        document.getElementById('transferRekeningFields').style.display = 'block';
    }
    
    // Update customer field visibility
    updateCustomerField();
}

// Update customer field visibility
function updateCustomerField() {
    const type = document.getElementById('transactionType').value;
    const paymentStatus = document.getElementById('paymentStatus').value;
    
    // Show customer field for "Pemberian Utang" when "belum_lunas"
    if (type === 'Pemberian Utang' && paymentStatus === 'belum_lunas') {
        document.getElementById('customerField').style.display = 'block';
        document.getElementById('customerId').required = true;
    } else {
        document.getElementById('customerField').style.display = 'none';
        document.getElementById('customerId').required = false;
        document.getElementById('customerId').value = '';
    }
}

// Hide all conditional fields
function hideAllConditionalFields() {
    document.getElementById('customerField').style.display = 'none';
    document.getElementById('pembelianMinyakFields').style.display = 'none';
    document.getElementById('transferRekeningFields').style.display = 'none';
    
    // Reset required states
    document.getElementById('customerId').required = false;
}

// Calculate pembelian minyak totals - exact match to React
function calculatePembelianMinyak() {
    const jumlahGalon = parseFloat(document.getElementById('jumlahGalon').value) || 0;
    const pajakOngkos = parseFloat(document.getElementById('pajakOngkos').value) || 0;
    const pajakTransfer = parseFloat(document.getElementById('pajakTransfer').value) || 2500;
    const amount = parseFloat(document.getElementById('transactionAmount').value) || 0;
    
    if (jumlahGalon > 0 && amount > 0) {
        const totalPengeluaran = amount + pajakOngkos + pajakTransfer;
        document.getElementById('totalPengeluaran').textContent = formatRupiah(totalPengeluaran);
        
        // Update the main amount field
        document.getElementById('transactionAmount').value = totalPengeluaran;
    } else {
        document.getElementById('totalPengeluaran').textContent = 'Rp 0';
    }
}

// Calculate transfer rekening - exact match to React
function calculateTransferRekening() {
    const amount = parseFloat(document.getElementById('transactionAmount').value) || 0;
    const konter = document.getElementById('konter').value;
    
    if (amount > 0) {
        let pajakTransferRekening = 0;
        
        if (konter === 'Dia store') {
            // Auto calculate: 0.2% of amount
            pajakTransferRekening = Math.round(amount * 0.002);
            document.getElementById('pajakTransferRekening').value = pajakTransferRekening;
        } else {
            pajakTransferRekening = parseFloat(document.getElementById('pajakTransferRekening').value) || 0;
        }
        
        const hasil = amount - pajakTransferRekening;
        document.getElementById('hasil').textContent = formatRupiah(hasil);
    } else {
        document.getElementById('hasil').textContent = 'Rp 0';
    }
}

// Submit transaction form
document.getElementById('transactionForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());
    
    // Validate customer requirement
    const type = data.type;
    const paymentStatus = data.payment_status;
    
    if (type === 'Pemberian Utang' && paymentStatus === 'belum_lunas' && !data.customer_id) {
        alert('Customer selection is required for unpaid debt transactions');
        return;
    }
    
    try {
        const url = editingTransactionId ? `/api/cashflow/${editingTransactionId}` : '/api/cashflow';
        const method = editingTransactionId ? 'PUT' : 'POST';
        
        const response = await fetch(url, {
            method: method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (response.ok) {
            alert(editingTransactionId ? 'Transaction updated successfully!' : 'Transaction created successfully!');
            hideTransactionModal();
            location.reload(); // Refresh to show new data
        } else {
            throw new Error(result.message || 'Failed to save transaction');
        }
        
    } catch (error) {
        alert('Error saving transaction: ' + error.message);
    }
});

// View transaction details
async function viewTransaction(transactionId) {
    try {
        const response = await fetch(`/api/cashflow/${transactionId}`);
        const data = await response.json();
        
        if (response.ok) {
            // Show transaction details in modal or alert
            const details = `
Transaction Details:
Date: ${new Date(data.date).toLocaleDateString('id-ID')}
Category: ${data.category}
Type: ${data.type}
Amount: ${formatRupiah(data.amount)}
Description: ${data.description}
Status: ${data.payment_status}
${data.customer_name ? `Customer: ${data.customer_name}` : ''}
${data.notes ? `Notes: ${data.notes}` : ''}
            `;
            alert(details);
        } else {
            throw new Error(data.message || 'Failed to load transaction details');
        }
        
    } catch (error) {
        alert('Error loading transaction: ' + error.message);
    }
}

// Edit transaction
async function editTransaction(transactionId) {
    try {
        const response = await fetch(`/api/cashflow/${transactionId}`);
        const data = await response.json();
        
        if (response.ok) {
            // Populate form with existing data
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit me-2"></i>Edit Transaction';
            document.getElementById('transactionId').value = data.id;
            document.getElementById('transactionCategory').value = data.category;
            updateTypeOptions();
            document.getElementById('transactionType').value = data.type;
            document.getElementById('transactionDate').value = data.date;
            document.getElementById('transactionAmount').value = data.amount;
            document.getElementById('transactionDescription').value = data.description;
            document.getElementById('transactionNotes').value = data.notes || '';
            document.getElementById('paymentStatus').value = data.payment_status;
            
            if (data.customer_id) {
                document.getElementById('customerId').value = data.customer_id;
            }
            
            editingTransactionId = transactionId;
            updateConditionalFields();
            
            document.getElementById('transactionModal').style.display = 'flex';
            await loadCustomers();
            
            // Set customer after loading
            if (data.customer_id) {
                document.getElementById('customerId').value = data.customer_id;
            }
            
        } else {
            throw new Error(data.message || 'Failed to load transaction');
        }
        
    } catch (error) {
        alert('Error loading transaction: ' + error.message);
    }
}

// Delete transaction
async function deleteTransaction(transactionId) {
    if (!confirm('Are you sure you want to delete this transaction? This action cannot be undone.')) {
        return;
    }
    
    try {
        const response = await fetch(`/api/cashflow/${transactionId}`, {
            method: 'DELETE'
        });
        
        if (response.ok) {
            alert('Transaction deleted successfully');
            location.reload(); // Refresh to update data
        } else {
            const error = await response.json();
            throw new Error(error.message || 'Failed to delete transaction');
        }
        
    } catch (error) {
        alert('Error deleting transaction: ' + error.message);
    }
}

// Update amount when calculation fields change
document.getElementById('transactionAmount').addEventListener('input', function() {
    const type = document.getElementById('transactionType').value;
    
    if (type === 'Pembelian stok (Pembelian Minyak)') {
        calculatePembelianMinyak();
    } else if (type === 'Penjualan (Transfer rekening)') {
        calculateTransferRekening();
    }
});

// Close modal on ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        hideTransactionModal();
    }
});

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    loadCustomers();
});
</script>

<?php
$content = ob_get_clean();
include 'layout.php';
?>