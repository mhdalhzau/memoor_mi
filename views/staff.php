<?php
$title = 'Setoran Harian';
$currentPage = 'staff';
ob_start();

// Get current date exactly like React
$currentDate = date('l, j F Y'); // Format: Monday, 25 September 2023

// Check if user has staff role for auto-selection
$currentUserIsStaff = $_SESSION['user']['role'] === 'staff';
$selectedStaffName = $currentUserIsStaff ? $_SESSION['user']['name'] : '';
?>

<style>
.staff-card {
    background: hsl(var(--card));
    border: 1px solid hsl(var(--border));
    border-radius: var(--radius);
    box-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
    margin-bottom: 1.5rem;
}

.staff-card-content {
    padding: 1.5rem;
}

.decimal-input {
    font-family: monospace;
}

.expense-item, .income-item {
    border: 1px solid hsl(var(--border));
    border-radius: 0.375rem;
    padding: 0.75rem;
    margin-bottom: 0.5rem;
    background: hsl(var(--muted) / 0.3);
}

.calculation-display {
    background: hsl(var(--muted));
    border-radius: 0.375rem;
    padding: 1rem;
    font-family: monospace;
    border: 2px solid hsl(var(--border));
}

.calculation-display input {
    background: transparent;
    border: none;
    font-family: inherit;
    font-weight: 700;
    font-size: 1.125rem;
    width: 100%;
    text-align: right;
}

.calculation-display input:focus {
    outline: none;
}

.validation-modal {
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

.validation-content {
    background: hsl(var(--card));
    border-radius: 0.5rem;
    padding: 2rem;
    max-width: 400px;
    width: 90%;
    box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1);
}

.btn-danger {
    background: hsl(var(--destructive));
    color: hsl(var(--destructive-foreground));
    border: none;
    padding: 0.5rem 1rem;
    border-radius: 0.375rem;
    cursor: pointer;
}

.btn-success {
    background: #10b981;
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 0.375rem;
    cursor: pointer;
    font-weight: 600;
    font-size: 1.125rem;
}

.btn-success:disabled {
    background: #d1d5db;
    cursor: not-allowed;
}

.attendance-info {
    background: rgb(239 246 255);
    border: 1px solid rgb(147 197 253);
    border-radius: 0.5rem;
    padding: 0.75rem;
    margin-top: 1rem;
}

.attendance-info.dark {
    background: rgb(30 58 138 / 0.2);
    border-color: rgb(59 130 246);
}

.alert-warning {
    background: rgb(254 243 199);
    border: 1px solid rgb(251 191 36);
    color: rgb(146 64 14);
    padding: 0.75rem;
    border-radius: 0.375rem;
    margin-bottom: 1rem;
}
</style>

<div class="max-w-2xl mx-auto">
    <!-- Header -->
    <div class="text-center mb-6">
        <h1 class="h3 fw-bold mb-2">Setoran Harian 📋</h1>
        <p class="text-muted fs-5" id="currentDate"><?= $currentDate ?></p>
    </div>

    <!-- Staff Selection Card -->
    <div class="staff-card">
        <div class="staff-card-content">
            <h5 class="fw-semibold mb-3">👤 Nama Staff</h5>
            <select id="staffSelect" class="form-select" data-testid="select-staff-name">
                <option value="">Pilih Nama Staff</option>
                <!-- Will be populated by JavaScript -->
            </select>
        </div>
    </div>

    <!-- Working Hours Card -->
    <div class="staff-card">
        <div class="staff-card-content">
            <h5 class="fw-semibold mb-4">🕐 Jam Kerja</h5>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Jam Masuk</label>
                    <input type="time" id="jamMasuk" class="form-control" data-testid="input-jam-masuk">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Jam Keluar</label>
                    <input type="time" id="jamKeluar" class="form-control" data-testid="input-jam-keluar">
                </div>
            </div>

            <!-- Auto-calculated Attendance Info -->
            <div id="attendanceInfo" class="attendance-info" style="display: none;">
                <h6 class="fw-semibold text-primary mb-2">📊 Info Attendance (Auto Calculated)</h6>
                <div class="row g-2">
                    <div class="col-md-4">
                        <span class="fw-medium">Shift:</span>
                        <span id="shiftDisplay" class="text-primary ms-1"></span>
                    </div>
                    <div class="col-md-4">
                        <span class="fw-medium">Telat:</span>
                        <span id="latenessDisplay" class="text-danger ms-1"></span>
                    </div>
                    <div class="col-md-4">
                        <span class="fw-medium">Lembur:</span>
                        <span id="overtimeDisplay" class="text-success ms-1"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Meter Data Card -->
    <div class="staff-card">
        <div class="staff-card-content">
            <h5 class="fw-semibold mb-4">⛽ Data Meter</h5>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Nomor Awal (Liter)</label>
                    <input type="text" id="nomorAwal" class="form-control decimal-input" 
                           placeholder="0" data-testid="input-nomor-awal">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Nomor Akhir (Liter)</label>
                    <input type="text" id="nomorAkhir" class="form-control decimal-input" 
                           placeholder="0" data-testid="input-nomor-akhir">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Total Liter</label>
                    <input type="text" id="totalLiter" class="form-control calculation-display" 
                           readonly data-testid="display-total-liter">
                </div>
            </div>
        </div>
    </div>

    <!-- Setoran Data Card -->
    <div class="staff-card">
        <div class="staff-card-content">
            <h5 class="fw-semibold mb-4">💰 Data Setoran</h5>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">QRIS Setoran</label>
                    <input type="text" id="qrisSetoran" class="form-control decimal-input" 
                           placeholder="0" data-testid="input-qris-setoran">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Cash Setoran</label>
                    <input type="text" id="cashSetoran" class="form-control calculation-display" 
                           readonly data-testid="display-cash-setoran">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Total Setoran</label>
                    <input type="text" id="totalSetoran" class="form-control calculation-display" 
                           readonly data-testid="display-total-setoran">
                </div>
            </div>
        </div>
    </div>

    <!-- Expenses Card -->
    <div class="staff-card">
        <div class="staff-card-content">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-semibold mb-0">💸 Pengeluaran (PU)</h5>
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="addExpenseItem()">
                    <i class="fas fa-plus me-1"></i>
                    Tambah
                </button>
            </div>
            <div id="expensesList">
                <!-- Dynamic expense items will be added here -->
            </div>
            <div class="calculation-display mt-3">
                <label class="form-label fw-medium">Total Pengeluaran:</label>
                <input type="text" id="totalExpenses" readonly data-testid="display-total-expenses">
            </div>
        </div>
    </div>

    <!-- Income Card -->
    <div class="staff-card">
        <div class="staff-card-content">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-semibold mb-0">💵 Pemasukan (PU)</h5>
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="addIncomeItem()">
                    <i class="fas fa-plus me-1"></i>
                    Tambah
                </button>
            </div>
            <div id="incomesList">
                <!-- Dynamic income items will be added here -->
            </div>
            <div class="calculation-display mt-3">
                <label class="form-label fw-medium">Total Pemasukan:</label>
                <input type="text" id="totalIncome" readonly data-testid="display-total-income">
            </div>
        </div>
    </div>

    <!-- Total Card -->
    <div class="staff-card">
        <div class="staff-card-content">
            <div class="calculation-display">
                <label class="form-label fw-bold fs-5">💼 Total Keseluruhan:</label>
                <input type="text" id="totalKeseluruhan" readonly class="fs-4" 
                       data-testid="display-total-keseluruhan">
            </div>
        </div>
    </div>

    <!-- Validation Warning -->
    <div id="validationWarning" class="alert-warning" style="display: none;">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <strong>Validasi Diperlukan:</strong> Masukkan nama Anda untuk validasi sebelum copy data.
    </div>

    <!-- Action Buttons -->
    <div class="d-flex gap-3 mb-4">
        <button id="copyButton" class="btn btn-success flex-fill" onclick="showValidation()" 
                disabled data-testid="button-copy-save">
            <i class="fas fa-copy me-2"></i>
            Copy & Save Data
        </button>
    </div>
</div>

<!-- Validation Modal -->
<div id="validationModal" class="validation-modal" style="display: none;">
    <div class="validation-content">
        <h5 class="fw-bold mb-3">🔐 Validasi Nama</h5>
        <p class="text-muted mb-3">Masukkan nama Anda untuk validasi:</p>
        <input type="text" id="validationPassword" class="form-control mb-3" 
               placeholder="Ketik nama Anda" data-testid="input-validation-password">
        <div class="d-flex gap-2">
            <button class="btn btn-primary" onclick="validatePassword()">Validasi</button>
            <button class="btn btn-secondary" onclick="hideValidation()">Batal</button>
        </div>
    </div>
</div>

<script>
// Global state - exact match to React
let staffUsers = [];
let selectedStaffName = '<?= $selectedStaffName ?>';
let employeeName = '';
let jamMasuk = '';
let jamKeluar = '';
let nomorAwal = 0;
let nomorAkhir = 0;
let qrisSetoran = 0;
let expenses = [];
let income = [];
let isValidated = false;
let validationPassword = '';

// Load staff users exactly like React
async function loadStaffUsers() {
    try {
        const response = await fetch('/api/users');
        const users = await response.json();
        staffUsers = users.filter(user => user.role === 'staff');
        
        const staffSelect = document.getElementById('staffSelect');
        staffSelect.innerHTML = '<option value="">Pilih Nama Staff</option>';
        
        staffUsers.forEach(user => {
            const option = document.createElement('option');
            option.value = user.name;
            option.textContent = user.name;
            if (user.name === selectedStaffName) {
                option.selected = true;
                employeeName = user.name;
            }
            staffSelect.appendChild(option);
        });
    } catch (error) {
        console.error('Error loading staff users:', error);
    }
}

// Decimal input validation - exact match to React useDecimalInput
function validateDecimalInput(inputValue) {
    let cleanedValue = inputValue;
    
    // Prevent alphabet input
    cleanedValue = cleanedValue.replace(/[a-zA-Z]/g, '');
    
    // Convert dots to commas
    cleanedValue = cleanedValue.replace(/\./g, ',');
    
    // Only allow numbers and commas
    cleanedValue = cleanedValue.replace(/[^0-9,]/g, '');
    
    // Max 3 digits after comma
    const parts = cleanedValue.split(',');
    if (parts.length > 2) {
        cleanedValue = parts[0] + ',' + parts[1];
    }
    if (parts.length === 2 && parts[1].length > 3) {
        cleanedValue = parts[0] + ',' + parts[1].substring(0, 3);
    }
    
    return cleanedValue;
}

// Shift detection - exact match to React
function detectShift(timeStr) {
    if (!timeStr) return 'pagi';
    
    const [hours] = timeStr.split(':').map(Number);
    
    if (hours >= 7 && hours < 15) return 'pagi';
    if (hours >= 15 && hours < 23) return 'sore';
    return 'malam';
}

// Lateness calculation - exact match to React
function calculateLateness(checkInTime, shift) {
    if (!checkInTime) return 0;
    
    const [hours, minutes] = checkInTime.split(':').map(Number);
    const checkInMinutes = hours * 60 + minutes;
    
    let shiftStart;
    switch (shift) {
        case 'pagi': shiftStart = 7 * 60; break; // 07:00
        case 'sore': shiftStart = 15 * 60; break; // 15:00
        case 'malam': shiftStart = 23 * 60; break; // 23:00
        default: shiftStart = 7 * 60;
    }
    
    const lateness = checkInMinutes - shiftStart;
    return Math.max(0, lateness);
}

// Overtime calculation - exact match to React
function calculateOvertime(checkOutTime, shift) {
    if (!checkOutTime) return 0;
    
    const [hours, minutes] = checkOutTime.split(':').map(Number);
    const checkOutMinutes = hours * 60 + minutes;
    
    let shiftEnd;
    switch (shift) {
        case 'pagi': shiftEnd = 15 * 60; break; // 15:00
        case 'sore': shiftEnd = 23 * 60; break; // 23:00
        case 'malam': shiftEnd = 7 * 60 + 24 * 60; break; // 07:00 next day
        default: shiftEnd = 15 * 60;
    }
    
    const overtime = checkOutMinutes - shiftEnd;
    return Math.max(0, overtime);
}

// Format rupiah - exact match to React
function formatRupiah(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(amount);
}

// Format number - exact match to React
function formatNumber(amount) {
    return new Intl.NumberFormat('id-ID').format(amount);
}

// Calculate all totals - exact match to React
function calculateTotals() {
    // Basic calculations
    const totalLiter = Math.max(0, nomorAkhir - nomorAwal);
    const totalSetoran = totalLiter * 11500;
    const cashSetoran = Math.max(0, totalSetoran - qrisSetoran);
    
    // Valid items only
    const validExpenses = expenses.filter(item => item.description.trim() && item.amount > 0);
    const validIncome = income.filter(item => item.description.trim() && item.amount > 0);
    
    const totalExpenses = validExpenses.reduce((sum, item) => sum + Number(item.amount), 0);
    const totalIncome = validIncome.reduce((sum, item) => sum + Number(item.amount), 0);
    const totalKeseluruhan = cashSetoran + totalIncome - totalExpenses;
    
    // Update displays
    document.getElementById('totalLiter').value = totalLiter.toFixed(2) + ' L';
    document.getElementById('totalSetoran').value = formatRupiah(totalSetoran);
    document.getElementById('cashSetoran').value = formatRupiah(cashSetoran);
    document.getElementById('totalExpenses').value = formatRupiah(totalExpenses);
    document.getElementById('totalIncome').value = formatRupiah(totalIncome);
    document.getElementById('totalKeseluruhan').value = formatRupiah(totalKeseluruhan);
    
    // Check if data is complete
    const isDataComplete = selectedStaffName.trim() !== '' &&
                          jamMasuk !== '' &&
                          jamKeluar !== '' &&
                          nomorAwal > 0 &&
                          nomorAkhir > nomorAwal &&
                          isValidated;
    
    document.getElementById('copyButton').disabled = !isDataComplete;
    
    return {
        totalLiter, totalSetoran, cashSetoran, 
        totalExpenses, totalIncome, totalKeseluruhan,
        validExpenses, validIncome
    };
}

// Update attendance info - exact match to React
function updateAttendanceInfo() {
    const attendanceInfo = document.getElementById('attendanceInfo');
    
    if (jamMasuk) {
        const shift = detectShift(jamMasuk);
        const lateness = calculateLateness(jamMasuk, shift);
        const overtime = jamKeluar ? calculateOvertime(jamKeluar, shift) : 0;
        
        document.getElementById('shiftDisplay').textContent = shift.toUpperCase();
        document.getElementById('latenessDisplay').textContent = lateness + ' menit';
        document.getElementById('overtimeDisplay').textContent = overtime + ' menit';
        
        attendanceInfo.style.display = 'block';
    } else {
        attendanceInfo.style.display = 'none';
    }
}

// Add expense item - exact match to React
function addExpenseItem() {
    // Validation like React
    const hasEmptyFields = expenses.some(item => !item.description.trim() || item.amount <= 0);
    
    if (hasEmptyFields) {
        alert('Lengkapi semua field pengeluaran sebelum menambah item baru');
        return;
    }
    
    const newItem = {
        id: Date.now().toString(),
        description: '',
        amount: 0
    };
    
    expenses.push(newItem);
    renderExpenses();
}

// Remove expense item
function removeExpenseItem(id) {
    expenses = expenses.filter(item => item.id !== id);
    renderExpenses();
    calculateTotals();
}

// Update expense item
function updateExpenseItem(id, field, value) {
    const item = expenses.find(item => item.id === id);
    if (item) {
        if (field === 'amount') {
            const cleanValue = validateDecimalInput(value);
            const numValue = cleanValue === '' || cleanValue === ',' ? 0 : parseFloat(cleanValue.replace(',', '.'));
            if (!isNaN(numValue) && numValue >= 0) {
                item[field] = numValue;
            }
        } else {
            item[field] = value;
        }
        calculateTotals();
    }
}

// Render expenses
function renderExpenses() {
    const container = document.getElementById('expensesList');
    container.innerHTML = '';
    
    expenses.forEach(item => {
        const div = document.createElement('div');
        div.className = 'expense-item';
        div.innerHTML = `
            <div class="row g-2">
                <div class="col-md-8">
                    <input type="text" class="form-control" placeholder="Deskripsi pengeluaran" 
                           value="${item.description}" 
                           onchange="updateExpenseItem('${item.id}', 'description', this.value)">
                </div>
                <div class="col-md-3">
                    <input type="text" class="form-control decimal-input" placeholder="0" 
                           value="${item.amount === 0 ? '' : item.amount.toString().replace('.', ',')}"
                           onchange="updateExpenseItem('${item.id}', 'amount', this.value)"
                           onpaste="event.preventDefault(); updateExpenseItem('${item.id}', 'amount', event.clipboardData.getData('text'))">
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-danger btn-sm" onclick="removeExpenseItem('${item.id}')">
                        <i class="fas fa-minus"></i>
                    </button>
                </div>
            </div>
        `;
        container.appendChild(div);
    });
}

// Add income item - exact match to React
function addIncomeItem() {
    const hasEmptyFields = income.some(item => !item.description.trim() || item.amount <= 0);
    
    if (hasEmptyFields) {
        alert('Lengkapi semua field pemasukan sebelum menambah item baru');
        return;
    }
    
    const newItem = {
        id: Date.now().toString(),
        description: '',
        amount: 0
    };
    
    income.push(newItem);
    renderIncome();
}

// Remove income item
function removeIncomeItem(id) {
    income = income.filter(item => item.id !== id);
    renderIncome();
    calculateTotals();
}

// Update income item
function updateIncomeItem(id, field, value) {
    const item = income.find(item => item.id === id);
    if (item) {
        if (field === 'amount') {
            const cleanValue = validateDecimalInput(value);
            const numValue = cleanValue === '' || cleanValue === ',' ? 0 : parseFloat(cleanValue.replace(',', '.'));
            if (!isNaN(numValue) && numValue >= 0) {
                item[field] = numValue;
            }
        } else {
            item[field] = value;
        }
        calculateTotals();
    }
}

// Render income
function renderIncome() {
    const container = document.getElementById('incomesList');
    container.innerHTML = '';
    
    income.forEach(item => {
        const div = document.createElement('div');
        div.className = 'income-item';
        div.innerHTML = `
            <div class="row g-2">
                <div class="col-md-8">
                    <input type="text" class="form-control" placeholder="Deskripsi pemasukan" 
                           value="${item.description}" 
                           onchange="updateIncomeItem('${item.id}', 'description', this.value)">
                </div>
                <div class="col-md-3">
                    <input type="text" class="form-control decimal-input" placeholder="0" 
                           value="${item.amount === 0 ? '' : item.amount.toString().replace('.', ',')}"
                           onchange="updateIncomeItem('${item.id}', 'amount', this.value)"
                           onpaste="event.preventDefault(); updateIncomeItem('${item.id}', 'amount', event.clipboardData.getData('text'))">
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-danger btn-sm" onclick="removeIncomeItem('${item.id}')">
                        <i class="fas fa-minus"></i>
                    </button>
                </div>
            </div>
        `;
        container.appendChild(div);
    });
}

// Show validation modal
function showValidation() {
    if (!isValidated) {
        document.getElementById('validationWarning').style.display = 'block';
        document.getElementById('validationModal').style.display = 'flex';
        document.getElementById('validationPassword').focus();
    } else {
        copyAndSave();
    }
}

// Hide validation modal
function hideValidation() {
    document.getElementById('validationModal').style.display = 'none';
    document.getElementById('validationWarning').style.display = 'none';
}

// Validate password - exact match to React
function validatePassword() {
    if (!employeeName.trim()) {
        alert('Pilih nama staff terlebih dahulu');
        return;
    }
    
    const password = document.getElementById('validationPassword').value;
    
    if (password.trim().toLowerCase() === employeeName.trim().toLowerCase()) {
        isValidated = true;
        hideValidation();
        alert('✅ Validasi Berhasil\nNama benar! Sekarang Anda dapat copy data');
        calculateTotals(); // Update button state
    } else {
        alert('❌ Validasi Gagal\nNama harus sama dengan nama Anda');
    }
}

// Copy and save - exact match to React
async function copyAndSave() {
    if (!isValidated) {
        showValidation();
        return;
    }
    
    try {
        const totals = calculateTotals();
        const currentDate = document.getElementById('currentDate').textContent;
        
        // Build report text exactly like React
        let reportText = `
Setoran Harian 📋
${currentDate}

🤷‍♂️ Nama: ${employeeName}
🕐 Jam: (${jamMasuk} - ${jamKeluar})

⛽ Data Meter:
Nomor Awal: ${nomorAwal}
Nomor Akhir: ${nomorAkhir}
Total Liter: ${totals.totalLiter.toFixed(2)} L

💰 Setoran:
Cash: ${formatRupiah(totals.cashSetoran)}
QRIS: ${formatRupiah(qrisSetoran)}
Total: ${formatRupiah(totals.totalSetoran)}`;

        // Add expenses if any
        if (totals.validExpenses.length > 0) {
            reportText += `

💸 Pengeluaran (PU):
${totals.validExpenses.map(item => `- ${item.description}: ${formatRupiah(item.amount)}`).join('\n')}
Total Pengeluaran: ${formatRupiah(totals.totalExpenses)}`;
        }

        // Add income if any
        if (totals.validIncome.length > 0) {
            reportText += `

💵 Pemasukan (PU):
${totals.validIncome.map(item => `- ${item.description}: ${formatRupiah(item.amount)}`).join('\n')}
Total Pemasukan: ${formatRupiah(totals.totalIncome)}`;
        }

        // Total
        reportText += `

💼 Total Keseluruhan: ${formatRupiah(totals.totalKeseluruhan)}`;

        // Copy to clipboard
        await navigator.clipboard.writeText(reportText.trim());
        
        // Save to database
        const selectedStaff = staffUsers.find(user => user.name === selectedStaffName);
        const setoranData = {
            employee_name: employeeName,
            employeeId: selectedStaff?.id || '',
            jam_masuk: jamMasuk,
            jam_keluar: jamKeluar,
            nomor_awal: nomorAwal,
            nomor_akhir: nomorAkhir,
            qris_setoran: qrisSetoran,
            total_liter: totals.totalLiter,
            total_setoran: totals.totalSetoran,
            cash_setoran: totals.cashSetoran,
            total_expenses: totals.totalExpenses,
            total_income: totals.totalIncome,
            total_keseluruhan: totals.totalKeseluruhan,
            validExpenses: totals.validExpenses,
            validIncome: totals.validIncome,
            expenses: totals.validExpenses,
            income: totals.validIncome
        };
        
        const response = await fetch('/api/setoran', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(setoranData)
        });
        
        if (response.ok) {
            alert('✅ Berhasil!\nData disalin ke clipboard dan disimpan ke database');
            resetForm();
        } else {
            throw new Error('Failed to save to database');
        }
        
    } catch (error) {
        alert('❌ Error\n' + error.message);
    }
}

// Reset form - exact match to React
function resetForm() {
    selectedStaffName = '';
    employeeName = '';
    jamMasuk = '';
    jamKeluar = '';
    nomorAwal = 0;
    nomorAkhir = 0;
    qrisSetoran = 0;
    expenses = [];
    income = [];
    isValidated = false;
    validationPassword = '';
    
    document.getElementById('staffSelect').value = '';
    document.getElementById('jamMasuk').value = '';
    document.getElementById('jamKeluar').value = '';
    document.getElementById('nomorAwal').value = '';
    document.getElementById('nomorAkhir').value = '';
    document.getElementById('qrisSetoran').value = '';
    document.getElementById('validationPassword').value = '';
    
    renderExpenses();
    renderIncome();
    calculateTotals();
    updateAttendanceInfo();
}

// Event listeners
document.getElementById('staffSelect').addEventListener('change', function(e) {
    selectedStaffName = e.target.value;
    const selectedStaff = staffUsers.find(user => user.name === selectedStaffName);
    if (selectedStaff) {
        employeeName = selectedStaff.name;
    }
    isValidated = false;
    document.getElementById('validationPassword').value = '';
    calculateTotals();
});

document.getElementById('jamMasuk').addEventListener('change', function(e) {
    jamMasuk = e.target.value;
    updateAttendanceInfo();
    calculateTotals();
});

document.getElementById('jamKeluar').addEventListener('change', function(e) {
    jamKeluar = e.target.value;
    updateAttendanceInfo();
    calculateTotals();
});

// Decimal inputs with validation
['nomorAwal', 'nomorAkhir', 'qrisSetoran'].forEach(id => {
    const element = document.getElementById(id);
    element.addEventListener('input', function(e) {
        const cleanValue = validateDecimalInput(e.target.value);
        e.target.value = cleanValue;
        
        const numValue = cleanValue === '' || cleanValue === ',' ? 0 : parseFloat(cleanValue.replace(',', '.'));
        if (!isNaN(numValue) && numValue >= 0) {
            if (id === 'nomorAwal') nomorAwal = numValue;
            else if (id === 'nomorAkhir') nomorAkhir = numValue;
            else if (id === 'qrisSetoran') qrisSetoran = numValue;
            
            calculateTotals();
        }
    });
    
    element.addEventListener('paste', function(e) {
        e.preventDefault();
        const paste = e.clipboardData.getData('text');
        const cleanValue = validateDecimalInput(paste);
        e.target.value = cleanValue;
        e.target.dispatchEvent(new Event('input'));
    });
});

// Validation modal close on ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        hideValidation();
    }
});

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    loadStaffUsers();
    calculateTotals();
});
</script>

<?php
$content = ob_get_clean();
include 'layout.php';
?>