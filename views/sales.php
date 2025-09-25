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


<!-- Header with Store Tabs -->
<div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 mb-6">
    <h1 class="text-2xl font-bold text-foreground">Sales Reports</h1>
    <div class="flex flex-wrap gap-2">
        <?php if ($canManage): ?>
        <button class="px-4 py-2 text-sm font-medium text-green-700 bg-green-50 border border-green-200 rounded-lg hover:bg-green-100 transition-colors" onclick="showImportModal('<?= $selectedStoreId ?>')">
            <i class="fas fa-upload mr-2"></i>
            Import Text
        </button>
        <button class="px-4 py-2 text-sm font-medium text-blue-700 bg-blue-50 border border-blue-200 rounded-lg hover:bg-blue-100 transition-colors" onclick="exportToGSheets()">
            <i class="fas fa-file-excel mr-2"></i>
            Export to Sheets
        </button>
        <?php endif; ?>
        <button class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-50 border border-gray-200 rounded-lg hover:bg-gray-100 transition-colors" onclick="exportToCSV()">
            <i class="fas fa-download mr-2"></i>
            Export CSV
        </button>
    </div>
</div>

<!-- Store Tabs -->
<div class="flex gap-1 mb-6 overflow-x-auto pb-2">
    <a href="?store_id=&start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" 
       class="<?= !$selectedStoreId ? 'bg-primary text-primary-foreground border-primary' : 'bg-muted text-muted-foreground border-border hover:bg-accent hover:text-accent-foreground' ?> flex items-center gap-2 px-4 py-2 border rounded-md text-sm font-medium whitespace-nowrap transition-colors">
        <i class="fas fa-chart-line"></i>
        Semua Toko
    </a>
    <?php foreach ($stores as $store): ?>
    <a href="?store_id=<?= $store['id'] ?>&start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" 
       class="<?= $selectedStoreId == $store['id'] ? 'bg-primary text-primary-foreground border-primary' : 'bg-muted text-muted-foreground border-border hover:bg-accent hover:text-accent-foreground' ?> flex items-center gap-2 px-4 py-2 border rounded-md text-sm font-medium whitespace-nowrap transition-colors"
       data-testid="tab-store-<?= $store['id'] ?>">
        <i class="fas fa-store"></i>
        <?= htmlspecialchars($store['name']) ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- Filter Card -->
<div class="bg-card border border-border rounded-lg shadow-sm mb-6">
    <div class="p-6">
        <div class="flex items-center gap-2 mb-4">
            <i class="fas fa-filter text-muted-foreground"></i>
            <h2 class="text-lg font-semibold">Filter Periode</h2>
        </div>
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <input type="hidden" name="store_id" value="<?= $selectedStoreId ?>">
            <div>
                <label class="block text-sm font-medium text-foreground mb-2">Dari Tanggal</label>
                <input type="date" name="start_date" class="w-full px-3 py-2 border border-border rounded-md focus:outline-none focus:ring-2 focus:ring-primary" value="<?= $startDate ?>" data-testid="input-start-date">
            </div>
            <div>
                <label class="block text-sm font-medium text-foreground mb-2">Sampai Tanggal</label>
                <input type="date" name="end_date" class="w-full px-3 py-2 border border-border rounded-md focus:outline-none focus:ring-2 focus:ring-primary" value="<?= $endDate ?>" data-testid="input-end-date">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors font-medium" data-testid="button-filter">
                    <i class="fas fa-search mr-2"></i>
                    Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
    <div class="bg-gradient-to-br from-blue-500 to-purple-600 text-white rounded-lg p-6">
        <div class="flex items-center gap-3">
            <i class="fas fa-chart-line text-2xl opacity-80"></i>
            <div>
                <p class="text-sm opacity-80 mb-1">Total Sales</p>
                <h3 class="text-2xl font-bold" id="totalSalesAmount" data-testid="text-total-sales">
                    <?= isset($summary) ? 'Rp ' . number_format($summary['totalSales'], 0, ',', '.') : 'Rp 0' ?>
                </h3>
            </div>
        </div>
    </div>
    <div class="bg-gradient-to-br from-pink-400 to-red-500 text-white rounded-lg p-6">
        <div class="flex items-center gap-3">
            <i class="fas fa-clock text-2xl opacity-80"></i>
            <div>
                <p class="text-sm opacity-80 mb-1">Records</p>
                <h3 class="text-2xl font-bold" id="totalRecords" data-testid="text-total-records">
                    <?= isset($summary) ? $summary['totalRecords'] : '0' ?>
                </h3>
            </div>
        </div>
    </div>
    <div class="bg-gradient-to-br from-cyan-400 to-blue-500 text-white rounded-lg p-6">
        <div class="flex items-center gap-3">
            <i class="fas fa-gas-pump text-2xl opacity-80"></i>
            <div>
                <p class="text-sm opacity-80 mb-1">Avg/Day</p>
                <h3 class="text-2xl font-bold" id="avgPerDay" data-testid="text-avg-per-day">
                    <?= isset($summary) ? 'Rp ' . number_format($summary['avgPerDay'], 0, ',', '.') : 'Rp 0' ?>
                </h3>
            </div>
        </div>
    </div>
    <div class="bg-gradient-to-br from-yellow-400 to-pink-500 text-white rounded-lg p-6">
        <div class="flex items-center gap-3">
            <i class="fas fa-credit-card text-2xl opacity-80"></i>
            <div>
                <p class="text-sm opacity-80 mb-1">Best Day</p>
                <h3 class="text-2xl font-bold" id="bestDay" data-testid="text-best-day">
                    <?= isset($summary) ? date('d/m', strtotime($summary['bestDay'])) : '-' ?>
                </h3>
            </div>
        </div>
    </div>
</div>

<!-- Sales Table -->
<div class="bg-card border border-border rounded-lg shadow-sm">
    <div class="p-6">
        <div class="flex items-center gap-2 mb-4">
            <i class="fas fa-table text-muted-foreground"></i>
            <h2 class="text-lg font-semibold">Sales Records</h2>
        </div>
        
        <?php if (empty($sales_list)): ?>
            <div class="text-center py-12">
                <i class="fas fa-chart-line text-5xl text-muted-foreground/30 mb-4"></i>
                <h3 class="text-xl font-semibold text-muted-foreground mb-2">No Sales Data</h3>
                <p class="text-muted-foreground">No sales records found for the selected period</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-border">
                            <th class="text-left py-3 px-4 font-medium text-muted-foreground">Date</th>
                            <th class="text-left py-3 px-4 font-medium text-muted-foreground">Store</th>
                            <th class="text-left py-3 px-4 font-medium text-muted-foreground">Staff</th>
                            <th class="text-left py-3 px-4 font-medium text-muted-foreground">Time Range</th>
                            <th class="text-left py-3 px-4 font-medium text-muted-foreground">Fuel Amount</th>
                            <th class="text-left py-3 px-4 font-medium text-muted-foreground">Total Sales</th>
                            <th class="text-left py-3 px-4 font-medium text-muted-foreground">Status</th>
                            <th class="text-left py-3 px-4 font-medium text-muted-foreground">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sales_list as $sale): ?>
                        <tr class="border-b border-border hover:bg-muted/50 transition-colors" data-testid="row-sales-<?= $sale['id'] ?>">
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-calendar-alt text-muted-foreground"></i>
                                    <span class="text-sm"><?= date('d/m/Y', strtotime($sale['date'])) ?></span>
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-store text-green-600"></i>
                                    <span class="text-sm"><?= htmlspecialchars($sale['store_name']) ?></span>
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-user text-blue-600"></i>
                                    <span class="text-sm"><?= htmlspecialchars($sale['user_name']) ?></span>
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-clock text-blue-500"></i>
                                    <span class="text-sm"><?= $sale['start_time'] ?> - <?= $sale['end_time'] ?></span>
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-gas-pump text-yellow-600"></i>
                                    <span class="text-sm"><?= number_format($sale['fuel_amount'], 2) ?> L</span>
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-semibold text-green-600" data-testid="text-sales-amount-<?= $sale['id'] ?>">
                                    Rp <?= number_format($sale['total_sales'], 0, ',', '.') ?>
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">Complete</span>
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex gap-1">
                                    <button class="p-2 text-blue-600 hover:bg-blue-50 rounded-md transition-colors" 
                                            onclick="showDetailModal('<?= $sale['id'] ?>')"
                                            data-testid="button-detail-<?= $sale['id'] ?>">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if ($canManage): ?>
                                    <button class="p-2 text-red-600 hover:bg-red-50 rounded-md transition-colors"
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
<div id="importModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50" style="display: none;">
    <div class="bg-card rounded-lg p-8 max-w-2xl w-full max-h-[80vh] overflow-y-auto mx-4 shadow-2xl">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-semibold flex items-center gap-2">
                <i class="fas fa-upload text-blue-600"></i>
                Import Sales Data from Text
            </h2>
            <button class="text-muted-foreground hover:text-foreground text-2xl" onclick="hideImportModal()">×</button>
        </div>
        
        <div id="importStep1">
            <p class="text-muted-foreground mb-4">Paste your sales report text below and we'll automatically parse it:</p>
            <textarea id="importTextData" class="w-full p-3 border border-border rounded-md focus:outline-none focus:ring-2 focus:ring-primary mb-4" rows="10" 
                      placeholder="Paste your sales report text here..." 
                      data-testid="textarea-import-text"></textarea>
            <div class="flex gap-2">
                <button class="px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors font-medium" onclick="parseImportText()" data-testid="button-parse-text">
                    <i class="fas fa-cog mr-2"></i>
                    Parse Data
                </button>
                <button class="px-4 py-2 bg-muted text-muted-foreground rounded-md hover:bg-muted/80 transition-colors font-medium" onclick="hideImportModal()">Cancel</button>
            </div>
        </div>
        
        <div id="importStep2" style="display: none;">
            <h3 class="text-lg font-semibold mb-4">Preview Parsed Data</h3>
            <div id="parsedDataPreview" class="mb-6"></div>
            <div class="flex gap-2">
                <button class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors font-medium" onclick="confirmImport()" data-testid="button-confirm-import">
                    <i class="fas fa-check mr-2"></i>
                    Confirm Import
                </button>
                <button class="px-4 py-2 bg-muted text-muted-foreground rounded-md hover:bg-muted/80 transition-colors font-medium" onclick="backToStep1()">Back</button>
            </div>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div id="detailModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50" style="display: none;">
    <div class="bg-card rounded-lg p-8 max-w-4xl w-full max-h-[80vh] overflow-y-auto mx-4 shadow-2xl">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-semibold flex items-center gap-2">
                <i class="fas fa-chart-line text-blue-600"></i>
                Sales Record Detail
            </h2>
            <button class="text-muted-foreground hover:text-foreground text-2xl" onclick="hideDetailModal()">×</button>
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