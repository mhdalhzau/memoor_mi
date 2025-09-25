<?php
$title = 'Sales Management';
$currentPage = 'sales';
ob_start();

// Get selected store for tabs
$selectedStoreId = $_GET['store_id'] ?? (isset($stores[0]) ? $stores[0]['id'] : null);
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// Check permissions for delete and import
$canManage = $_SESSION['user']['role'] === 'manager' || $_SESSION['user']['role'] === 'administrasi';
?>

<style>
.sales-card {
    background: hsl(var(--card));
    border: 1px solid hsl(var(--border));
    border-radius: var(--radius);
    box-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
}

.summary-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 0.5rem;
    padding: 1.5rem;
    margin-bottom: 1rem;
}

.summary-card h3 {
    font-size: 2rem;
    font-weight: 700;
    margin: 0;
}

.store-tabs {
    display: flex;
    gap: 0.25rem;
    margin-bottom: 1.5rem;
    overflow-x: auto;
    padding-bottom: 0.5rem;
}

.store-tab {
    background: hsl(var(--muted));
    border: 1px solid hsl(var(--border));
    border-radius: 0.375rem;
    padding: 0.5rem 1rem;
    text-decoration: none;
    color: hsl(var(--muted-foreground));
    white-space: nowrap;
    transition: all 0.2s;
}

.store-tab.active {
    background: hsl(var(--primary));
    color: hsl(var(--primary-foreground));
    border-color: hsl(var(--primary));
}

.store-tab:hover {
    background: hsl(var(--accent));
    color: hsl(var(--accent-foreground));
}

.import-modal {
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

.import-content {
    background: hsl(var(--card));
    border-radius: 0.5rem;
    padding: 2rem;
    max-width: 600px;
    width: 90%;
    max-height: 80vh;
    overflow-y: auto;
    box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1);
}

.detail-modal {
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

.detail-content {
    background: hsl(var(--card));
    border-radius: 0.5rem;
    padding: 2rem;
    max-width: 800px;
    width: 90%;
    max-height: 80vh;
    overflow-y: auto;
    box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1);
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

.badge-success {
    background: #dcfce7;
    color: #166534;
}

.badge-warning {
    background: #fef3c7;
    color: #92400e;
}

.badge-danger {
    background: #fee2e2;
    color: #991b1b;
}

.btn-success {
    background: #10b981;
    color: white;
    border: none;
    padding: 0.5rem 1rem;
    border-radius: 0.375rem;
    cursor: pointer;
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

<!-- Header with Store Tabs -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">Sales Reports</h4>
    <div class="d-flex gap-2">
        <?php if ($canManage): ?>
        <button class="btn btn-outline-success btn-sm" onclick="showImportModal('<?= $selectedStoreId ?>')">
            <i class="fas fa-upload me-1"></i>
            Import Text
        </button>
        <button class="btn btn-outline-primary btn-sm" onclick="exportToGSheets()">
            <i class="fas fa-file-spreadsheet me-1"></i>
            Export to Sheets
        </button>
        <?php endif; ?>
        <button class="btn btn-outline-info btn-sm" onclick="exportToCSV()">
            <i class="fas fa-download me-1"></i>
            Export CSV
        </button>
    </div>
</div>

<!-- Store Tabs - Exact match to React -->
<div class="store-tabs">
    <a href="?store_id=&start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" 
       class="store-tab <?= !$selectedStoreId ? 'active' : '' ?>">
        <i class="fas fa-chart-line me-1"></i>
        Semua Toko
    </a>
    <?php foreach ($stores as $store): ?>
    <a href="?store_id=<?= $store['id'] ?>&start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" 
       class="store-tab <?= $selectedStoreId == $store['id'] ? 'active' : '' ?>"
       data-testid="tab-store-<?= $store['id'] ?>">
        <i class="fas fa-store me-1"></i>
        <?= htmlspecialchars($store['name']) ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- Filter Card -->
<div class="sales-card mb-4">
    <div class="p-4">
        <div class="d-flex align-items-center gap-2 mb-3">
            <i class="fas fa-filter"></i>
            <h6 class="mb-0">Filter Periode</h6>
        </div>
        <form method="GET" class="row g-3">
            <input type="hidden" name="store_id" value="<?= $selectedStoreId ?>">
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

<!-- Summary Cards - Exact match to React -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="summary-card">
            <div class="d-flex align-items-center gap-3">
                <i class="fas fa-chart-line" style="font-size: 2rem; opacity: 0.8;"></i>
                <div>
                    <p class="mb-1" style="opacity: 0.8;">Total Sales</p>
                    <h3 id="totalSalesAmount" data-testid="text-total-sales">
                        <?= isset($summary) ? 'Rp ' . number_format($summary['totalSales'], 0, ',', '.') : 'Rp 0' ?>
                    </h3>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="summary-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
            <div class="d-flex align-items-center gap-3">
                <i class="fas fa-clock" style="font-size: 2rem; opacity: 0.8;"></i>
                <div>
                    <p class="mb-1" style="opacity: 0.8;">Records</p>
                    <h3 id="totalRecords" data-testid="text-total-records">
                        <?= isset($summary) ? $summary['totalRecords'] : '0' ?>
                    </h3>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="summary-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
            <div class="d-flex align-items-center gap-3">
                <i class="fas fa-gas-pump" style="font-size: 2rem; opacity: 0.8;"></i>
                <div>
                    <p class="mb-1" style="opacity: 0.8;">Avg/Day</p>
                    <h3 id="avgPerDay" data-testid="text-avg-per-day">
                        <?= isset($summary) ? 'Rp ' . number_format($summary['avgPerDay'], 0, ',', '.') : 'Rp 0' ?>
                    </h3>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="summary-card" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
            <div class="d-flex align-items-center gap-3">
                <i class="fas fa-credit-card" style="font-size: 2rem; opacity: 0.8;"></i>
                <div>
                    <p class="mb-1" style="opacity: 0.8;">Best Day</p>
                    <h3 id="bestDay" data-testid="text-best-day">
                        <?= isset($summary) ? date('d/m', strtotime($summary['bestDay'])) : '-' ?>
                    </h3>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Sales Table -->
<div class="sales-card">
    <div class="p-4">
        <div class="d-flex align-items-center gap-2 mb-3">
            <i class="fas fa-table"></i>
            <h6 class="mb-0">Sales Records</h6>
        </div>
        
        <?php if (empty($sales_list)): ?>
            <div class="text-center py-5">
                <i class="fas fa-chart-line" style="font-size: 3rem; opacity: 0.3; margin-bottom: 1rem;"></i>
                <h5 class="text-muted">No Sales Data</h5>
                <p class="text-muted">No sales records found for the selected period</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Store</th>
                            <th>Staff</th>
                            <th>Time Range</th>
                            <th>Fuel Amount</th>
                            <th>Total Sales</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sales_list as $sale): ?>
                        <tr data-testid="row-sales-<?= $sale['id'] ?>">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fas fa-calendar-alt text-muted"></i>
                                    <?= date('d/m/Y', strtotime($sale['date'])) ?>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fas fa-store text-success"></i>
                                    <?= htmlspecialchars($sale['store_name']) ?>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fas fa-user text-primary"></i>
                                    <?= htmlspecialchars($sale['user_name']) ?>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fas fa-clock text-info"></i>
                                    <?= $sale['start_time'] ?> - <?= $sale['end_time'] ?>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fas fa-gas-pump text-warning"></i>
                                    <?= number_format($sale['fuel_amount'], 2) ?> L
                                </div>
                            </td>
                            <td>
                                <span class="fw-bold text-success" data-testid="text-sales-amount-<?= $sale['id'] ?>">
                                    Rp <?= number_format($sale['total_sales'], 0, ',', '.') ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-success">Complete</span>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button class="btn btn-outline-primary btn-sm" 
                                            onclick="showDetailModal('<?= $sale['id'] ?>')"
                                            data-testid="button-detail-<?= $sale['id'] ?>">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if ($canManage): ?>
                                    <button class="btn btn-outline-danger btn-sm"
                                            onclick="deleteSalesRecord('<?= $sale['id'] ?>')"
                                            data-testid="button-delete-<?= $sale['id'] ?>">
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

<!-- Import Text Modal -->
<div id="importModal" class="import-modal" style="display: none;">
    <div class="import-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0">
                <i class="fas fa-upload me-2"></i>
                Import Sales Data from Text
            </h5>
            <button class="btn-close" onclick="hideImportModal()">×</button>
        </div>
        
        <div id="importStep1">
            <p class="text-muted mb-3">Paste your sales report text below and we'll automatically parse it:</p>
            <textarea id="importTextData" class="form-control mb-3" rows="10" 
                      placeholder="Paste your sales report text here..." 
                      data-testid="textarea-import-text"></textarea>
            <div class="d-flex gap-2">
                <button class="btn btn-primary" onclick="parseImportText()" data-testid="button-parse-text">
                    <i class="fas fa-cog me-1"></i>
                    Parse Data
                </button>
                <button class="btn btn-secondary" onclick="hideImportModal()">Cancel</button>
            </div>
        </div>
        
        <div id="importStep2" style="display: none;">
            <h6 class="mb-3">Preview Parsed Data</h6>
            <div id="parsedDataPreview" class="mb-3"></div>
            <div class="d-flex gap-2">
                <button class="btn btn-success" onclick="confirmImport()" data-testid="button-confirm-import">
                    <i class="fas fa-check me-1"></i>
                    Confirm Import
                </button>
                <button class="btn btn-secondary" onclick="backToStep1()">Back</button>
            </div>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div id="detailModal" class="detail-modal" style="display: none;">
    <div class="detail-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0">
                <i class="fas fa-chart-line me-2"></i>
                Sales Record Detail
            </h5>
            <button class="btn-close" onclick="hideDetailModal()">×</button>
        </div>
        <div id="detailContent">
            <!-- Content will be loaded dynamically -->
        </div>
    </div>
</div>

<script>
let currentStoreId = '<?= $selectedStoreId ?>';
let currentStoreName = '<?= $selectedStoreId ? (isset($stores) ? array_values(array_filter($stores, fn($s) => $s['id'] == $selectedStoreId))[0]['name'] ?? 'Unknown' : 'Unknown') : 'All Stores' ?>';
let parsedImportData = null;

// Format rupiah
function formatRupiah(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(amount);
}

// Show import modal
function showImportModal(storeId) {
    if (!storeId) {
        alert('Please select a specific store to import data');
        return;
    }
    currentStoreId = storeId;
    document.getElementById('importModal').style.display = 'flex';
    document.getElementById('importTextData').focus();
}

// Hide import modal
function hideImportModal() {
    document.getElementById('importModal').style.display = 'none';
    document.getElementById('importStep1').style.display = 'block';
    document.getElementById('importStep2').style.display = 'none';
    document.getElementById('importTextData').value = '';
    parsedImportData = null;
}

// Parse import text - exact match to React parsing logic
function parseImportText() {
    const textData = document.getElementById('importTextData').value.trim();
    
    if (!textData) {
        alert('Please enter text data to parse');
        return;
    }
    
    try {
        // Simple parsing logic - matches React component
        const lines = textData.split('\n').map(line => line.trim()).filter(line => line);
        
        // Extract basic info
        let employeeName = '';
        let jamMasuk = '';
        let jamKeluar = '';
        let nomorAwal = 0;
        let nomorAkhir = 0;
        let totalLiter = 0;
        let cashSetoran = 0;
        let qrisSetoran = 0;
        let totalSetoran = 0;
        let expenses = [];
        let income = [];
        
        lines.forEach(line => {
            // Parse nama
            if (line.includes('Nama:')) {
                employeeName = line.split('Nama:')[1].trim();
            }
            
            // Parse jam
            if (line.includes('Jam:')) {
                const jamMatch = line.match(/\((\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})\)/);
                if (jamMatch) {
                    jamMasuk = jamMatch[1];
                    jamKeluar = jamMatch[2];
                }
            }
            
            // Parse nomor meter
            if (line.includes('Nomor Awal:')) {
                nomorAwal = parseFloat(line.split(':')[1].trim()) || 0;
            }
            if (line.includes('Nomor Akhir:')) {
                nomorAkhir = parseFloat(line.split(':')[1].trim()) || 0;
            }
            if (line.includes('Total Liter:')) {
                totalLiter = parseFloat(line.split(':')[1].replace('L', '').trim()) || 0;
            }
            
            // Parse setoran
            if (line.includes('Cash:')) {
                const amount = line.split(':')[1].replace(/[^\d]/g, '');
                cashSetoran = parseInt(amount) || 0;
            }
            if (line.includes('QRIS:')) {
                const amount = line.split(':')[1].replace(/[^\d]/g, '');
                qrisSetoran = parseInt(amount) || 0;
            }
            if (line.includes('Total:') && line.includes('Rp')) {
                const amount = line.split(':')[1].replace(/[^\d]/g, '');
                totalSetoran = parseInt(amount) || 0;
            }
            
            // Parse expenses
            if (line.startsWith('- ') && line.includes('Rp')) {
                const parts = line.substring(2).split(':');
                if (parts.length === 2) {
                    const description = parts[0].trim();
                    const amount = parseInt(parts[1].replace(/[^\d]/g, '')) || 0;
                    expenses.push({ description, amount });
                }
            }
        });
        
        // Calculate if not provided
        if (!totalLiter) totalLiter = Math.max(0, nomorAkhir - nomorAwal);
        if (!totalSetoran) totalSetoran = totalLiter * 11500;
        if (!cashSetoran) cashSetoran = Math.max(0, totalSetoran - qrisSetoran);
        
        parsedImportData = {
            employeeName,
            jamMasuk,
            jamKeluar,
            nomorAwal,
            nomorAkhir,
            totalLiter,
            cashSetoran,
            qrisSetoran,
            totalSetoran,
            expenses,
            income,
            storeId: currentStoreId,
            storeName: currentStoreName
        };
        
        // Show preview
        showParsedPreview();
        
    } catch (error) {
        alert('Error parsing text data: ' + error.message);
    }
}

// Show parsed preview
function showParsedPreview() {
    const data = parsedImportData;
    
    const previewHtml = `
        <div class="card">
            <div class="card-body">
                <h6 class="card-title">Parsed Sales Data</h6>
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Employee:</strong> ${data.employeeName}</p>
                        <p><strong>Store:</strong> ${data.storeName}</p>
                        <p><strong>Time:</strong> ${data.jamMasuk} - ${data.jamKeluar}</p>
                        <p><strong>Fuel Amount:</strong> ${data.totalLiter.toFixed(2)} L</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Cash:</strong> ${formatRupiah(data.cashSetoran)}</p>
                        <p><strong>QRIS:</strong> ${formatRupiah(data.qrisSetoran)}</p>
                        <p><strong>Total:</strong> ${formatRupiah(data.totalSetoran)}</p>
                        <p><strong>Expenses:</strong> ${data.expenses.length} items</p>
                    </div>
                </div>
                ${data.expenses.length > 0 ? `
                    <h6 class="mt-3">Expenses:</h6>
                    <ul class="list-unstyled">
                        ${data.expenses.map(exp => `<li>• ${exp.description}: ${formatRupiah(exp.amount)}</li>`).join('')}
                    </ul>
                ` : ''}
            </div>
        </div>
    `;
    
    document.getElementById('parsedDataPreview').innerHTML = previewHtml;
    document.getElementById('importStep1').style.display = 'none';
    document.getElementById('importStep2').style.display = 'block';
}

// Back to step 1
function backToStep1() {
    document.getElementById('importStep1').style.display = 'block';
    document.getElementById('importStep2').style.display = 'none';
}

// Confirm import
async function confirmImport() {
    if (!parsedImportData) {
        alert('No data to import');
        return;
    }
    
    try {
        const response = await fetch('/api/sales/import-from-setoran', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                storeId: parseInt(currentStoreId),
                textData: document.getElementById('importTextData').value
            })
        });
        
        const result = await response.json();
        
        if (response.ok) {
            let message = '✅ Sales record created';
            if (result.attendanceCreated) message += '\n✅ Attendance record created';
            if (result.cashflowEntriesCreated > 0) message += `\n✅ ${result.cashflowEntriesCreated} cashflow entries created`;
            
            alert(message);
            hideImportModal();
            location.reload(); // Refresh to show new data
        } else {
            throw new Error(result.message || 'Import failed');
        }
        
    } catch (error) {
        alert('Error importing data: ' + error.message);
    }
}

// Show detail modal
async function showDetailModal(salesId) {
    try {
        const response = await fetch(`/api/sales/${salesId}`);
        const data = await response.json();
        
        if (response.ok) {
            const detailHtml = `
                <div class="row">
                    <div class="col-md-6">
                        <h6>Basic Information</h6>
                        <p><strong>Date:</strong> ${new Date(data.date).toLocaleDateString('id-ID')}</p>
                        <p><strong>Store:</strong> ${data.storeName}</p>
                        <p><strong>Staff:</strong> ${data.staffName}</p>
                        <p><strong>Time Range:</strong> ${data.startTime} - ${data.endTime}</p>
                    </div>
                    <div class="col-md-6">
                        <h6>Sales Data</h6>
                        <p><strong>Fuel Amount:</strong> ${data.fuelAmount} L</p>
                        <p><strong>Cash Sales:</strong> ${formatRupiah(data.cashSales)}</p>
                        <p><strong>QRIS Sales:</strong> ${formatRupiah(data.qrisSales)}</p>
                        <p><strong>Total Sales:</strong> ${formatRupiah(data.totalSales)}</p>
                    </div>
                </div>
                
                ${data.expenses && data.expenses.length > 0 ? `
                    <hr>
                    <h6>Expenses</h6>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr><th>Description</th><th>Amount</th></tr>
                            </thead>
                            <tbody>
                                ${data.expenses.map(exp => `
                                    <tr>
                                        <td>${exp.description}</td>
                                        <td>${formatRupiah(exp.amount)}</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                ` : ''}
                
                ${data.income && data.income.length > 0 ? `
                    <hr>
                    <h6>Additional Income</h6>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr><th>Description</th><th>Amount</th></tr>
                            </thead>
                            <tbody>
                                ${data.income.map(inc => `
                                    <tr>
                                        <td>${inc.description}</td>
                                        <td>${formatRupiah(inc.amount)}</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                ` : ''}
                
                <?php if ($canManage): ?>
                <hr>
                <div class="d-flex justify-content-end">
                    <button class="btn btn-danger" onclick="deleteSalesRecord('${data.id}')">
                        <i class="fas fa-trash me-1"></i>
                        Delete Record
                    </button>
                </div>
                <?php endif; ?>
            `;
            
            document.getElementById('detailContent').innerHTML = detailHtml;
            document.getElementById('detailModal').style.display = 'flex';
        } else {
            throw new Error(data.message || 'Failed to load details');
        }
        
    } catch (error) {
        alert('Error loading details: ' + error.message);
    }
}

// Hide detail modal
function hideDetailModal() {
    document.getElementById('detailModal').style.display = 'none';
}

// Delete sales record
async function deleteSalesRecord(salesId) {
    if (!confirm('Are you sure you want to delete this sales record? This action cannot be undone.')) {
        return;
    }
    
    try {
        const response = await fetch(`/api/sales/${salesId}`, {
            method: 'DELETE'
        });
        
        if (response.ok) {
            alert('Sales record deleted successfully');
            hideDetailModal();
            location.reload(); // Refresh to update data
        } else {
            const error = await response.json();
            throw new Error(error.message || 'Failed to delete sales record');
        }
        
    } catch (error) {
        alert('Error deleting record: ' + error.message);
    }
}

// Export to Google Sheets
async function exportToGSheets() {
    try {
        const response = await fetch('/api/sales/export-gsheets', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                storeId: currentStoreId,
                startDate: '<?= $startDate ?>',
                endDate: '<?= $endDate ?>'
            })
        });
        
        const result = await response.json();
        
        if (response.ok) {
            alert('Data exported to Google Sheets successfully!');
            if (result.sheetUrl) {
                window.open(result.sheetUrl, '_blank');
            }
        } else {
            throw new Error(result.message || 'Export failed');
        }
        
    } catch (error) {
        alert('Error exporting to Google Sheets: ' + error.message);
    }
}

// Export to CSV
function exportToCSV() {
    // Simple CSV export
    let csv = 'Date,Store,Staff,Time Range,Fuel Amount,Cash Sales,QRIS Sales,Total Sales\n';
    
    const rows = document.querySelectorAll('tbody tr');
    rows.forEach(row => {
        const cells = row.querySelectorAll('td');
        if (cells.length >= 6) {
            const date = cells[0].textContent.trim();
            const store = cells[1].textContent.trim();
            const staff = cells[2].textContent.trim();
            const timeRange = cells[3].textContent.trim();
            const fuelAmount = cells[4].textContent.trim();
            const totalSales = cells[5].textContent.trim().replace(/[^\d]/g, '');
            
            csv += `"${date}","${store}","${staff}","${timeRange}","${fuelAmount}","","","${totalSales}"\n`;
        }
    });
    
    // Download CSV
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `sales_report_${new Date().toISOString().split('T')[0]}.csv`;
    a.click();
    URL.revokeObjectURL(url);
}

// Close modals on ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        hideImportModal();
        hideDetailModal();
    }
});
</script>

<?php
$content = ob_get_clean();
include 'layout.php';
?>