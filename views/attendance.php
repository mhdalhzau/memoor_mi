<?php
$title = 'Attendance Management';
$currentPage = 'attendance';  // Match React currentPage
ob_start();

// Get user permissions - exact match to React canEdit logic
$canEdit = $_SESSION['user']['role'] === 'manager' || $_SESSION['user']['role'] === 'administrasi';

// Check view mode
$view = $_GET['view'] ?? 'list';
$selectedEmployeeId = $_GET['employee_id'] ?? null;
$month = (int)($_GET['month'] ?? date('n')) - 1; // Convert to 0-based index for consistency with React
$year = (int)($_GET['year'] ?? date('Y'));

// Helper functions - exact match to React
function daysInMonth($m, $y) {
    return date('t', mktime(0, 0, 0, $m + 1, 1, $y));
}

function dayName($y, $m, $d) {
    return date('l', mktime(0, 0, 0, $m + 1, $d, $y));
}

function monthName($m, $y) {
    return date('F Y', mktime(0, 0, 0, $m + 1, 1, $y));
}
?>

<style>
.attendance-card {
    background: hsl(var(--card));
    border: 1px solid hsl(var(--border));
    border-radius: var(--radius);
    box-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
}

.attendance-table {
    overflow-x: auto;
}

.attendance-cell {
    padding: 0.25rem;
    border: 1px solid hsl(var(--border));
}

.attendance-input {
    width: 100%;
    border: none;
    background: transparent;
    font-size: 0.875rem;
    padding: 0.25rem;
}

.attendance-input:focus {
    outline: 2px solid hsl(var(--ring));
    outline-offset: 2px;
}

.save-banner {
    position: fixed;
    top: 4rem;
    left: 50%;
    transform: translateX(-50%);
    background: hsl(var(--primary));
    color: hsl(var(--primary-foreground));
    padding: 0.75rem 1.5rem;
    border-radius: 0.5rem;
    box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
    z-index: 50;
    display: none;
}

.month-nav {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}

.month-nav button {
    background: hsl(var(--primary));
    color: hsl(var(--primary-foreground));
    border: none;
    border-radius: 0.375rem;
    padding: 0.5rem;
    cursor: pointer;
}

.summary-text {
    background: hsl(var(--muted));
    padding: 1rem;
    border-radius: 0.375rem;
    font-family: monospace;
    white-space: pre-line;
    margin-top: 1rem;
}

.back-button {
    background: hsl(var(--muted));
    color: hsl(var(--muted-foreground));
    border: 1px solid hsl(var(--border));
    border-radius: 0.375rem;
    padding: 0.5rem 1rem;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 1.5rem;
}

.back-button:hover {
    background: hsl(var(--accent));
    color: hsl(var(--accent-foreground));
}
</style>

<?php if ($view === 'list'): ?>
<!-- Employee List View - Exact match to React -->
<div class="attendance-card">
    <div class="p-6">
        <div class="d-flex align-items-center gap-2 mb-3">
            <i class="fas fa-user-check" style="width: 1.25rem; height: 1.25rem;"></i>
            <h5 class="mb-0">Daftar Karyawan</h5>
        </div>
        <p class="text-muted mb-4">Pilih karyawan untuk melihat detail absensi</p>
        
        <?php if (!$canEdit): ?>
        <div class="alert alert-warning d-flex align-items-center mb-4">
            <i class="fas fa-info-circle me-2"></i>
            <span>Anda hanya dapat melihat data. Hanya manager dan administrasi yang dapat mengedit absensi.</span>
        </div>
        <?php endif; ?>

        <?php if (isset($employees) && count($employees) > 0): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employees as $employee): ?>
                    <tr data-testid="card-employee-<?= $employee['id'] ?>">
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="d-flex align-items-center justify-content-center bg-secondary rounded-circle" style="width: 2.5rem; height: 2.5rem;">
                                    <span class="fw-medium" style="font-size: 0.875rem;">
                                        <?= strtoupper(substr($employee['name'], 0, 2)) ?>
                                    </span>
                                </div>
                                <span class="fw-medium" data-testid="text-employee-name-<?= $employee['id'] ?>"><?= htmlspecialchars($employee['name']) ?></span>
                            </div>
                        </td>
                        <td data-testid="text-employee-email-<?= $employee['id'] ?>"><?= htmlspecialchars($employee['email']) ?></td>
                        <td>
                            <span class="badge bg-primary"><?= htmlspecialchars($employee['role']) ?></span>
                        </td>
                        <td>
                            <a href="?view=detail&employee_id=<?= $employee['id'] ?>&month=<?= $month + 1 ?>&year=<?= $year ?>" 
                               class="btn btn-primary btn-sm" 
                               data-testid="link-attendance-detail-<?= $employee['id'] ?>">
                                <i class="fas fa-eye me-1"></i>
                                Lihat Detail
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="text-center py-5 text-muted">
            <div style="font-size: 3rem; opacity: 0.5; margin-bottom: 1rem;">
                <i class="fas fa-users"></i>
            </div>
            <p>Tidak ada data karyawan</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($view === 'detail' && $selectedEmployeeId): ?>
<?php
// Get selected employee data
$selectedEmployee = null;
if (isset($employees)) {
    foreach ($employees as $emp) {
        if ($emp['id'] == $selectedEmployeeId) {
            $selectedEmployee = $emp;
            break;
        }
    }
}

if (!$selectedEmployee) {
    echo '<div class="alert alert-danger">Karyawan tidak ditemukan</div>';
    echo '<a href="?view=list" class="back-button"><i class="fas fa-arrow-left"></i> Kembali ke Daftar</a>';
} else {
    // Generate month data exactly like React
    $days = daysInMonth($month, $year);
    $monthData = [];
    
    for ($d = 1; $d <= $days; $d++) {
        $dateStr = sprintf('%04d-%02d-%02d', $year, $month + 1, $d);
        
        // Find existing attendance for this date (this would come from database in real implementation)
        $existingAttendance = null;
        if (isset($attendanceData)) {
            foreach ($attendanceData as $att) {
                if (substr($att['date'], 0, 10) === $dateStr) {
                    $existingAttendance = $att;
                    break;
                }
            }
        }
        
        $monthData[] = [
            'id' => $existingAttendance['id'] ?? null,
            'date' => $dateStr,
            'day' => dayName($year, $month, $d),
            'shift' => $existingAttendance['shift'] ?? 'pagi',
            'checkIn' => $existingAttendance['check_in'] ?? '',
            'checkOut' => $existingAttendance['check_out'] ?? '',
            'latenessMinutes' => $existingAttendance['lateness_minutes'] ?? 0,
            'overtimeMinutes' => $existingAttendance['overtime_minutes'] ?? 0,
            'attendanceStatus' => $existingAttendance['attendance_status'] ?? '',
            'notes' => $existingAttendance['notes'] ?? '',
            'status' => $existingAttendance['status'] ?? 'pending'
        ];
    }
?>

<!-- Back Button -->
<a href="?view=list" class="back-button" data-testid="button-back-to-list">
    <i class="fas fa-chevron-left"></i>
    Kembali ke Daftar
</a>

<!-- Detail View Header -->
<div class="attendance-card mb-4">
    <div class="p-6">
        <div class="d-flex justify-content-between align-items-start mb-4">
            <div>
                <h4 class="mb-1" data-testid="text-employee-name">Absensi: <?= htmlspecialchars($selectedEmployee['name']) ?></h4>
                <p class="text-muted mb-0" data-testid="text-current-month"><?= monthName($month, $year) ?></p>
            </div>
            
            <!-- Month Navigation - Exact match to React -->
            <div class="month-nav">
                <a href="?view=detail&employee_id=<?= $selectedEmployeeId ?>&month=<?= $month === 0 ? 12 : $month ?>&year=<?= $month === 0 ? $year - 1 : $year ?>" class="btn btn-outline-primary" data-testid="button-prev-month">
                    <i class="fas fa-chevron-left"></i>
                </a>
                
                <select class="form-select" style="width: auto;" onchange="window.location.href='?view=detail&employee_id=<?= $selectedEmployeeId ?>&month=' + this.value + '&year=<?= $year ?>'">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= ($m === $month + 1) ? 'selected' : '' ?>>
                        <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                    </option>
                    <?php endfor; ?>
                </select>
                
                <select class="form-select" style="width: auto;" onchange="window.location.href='?view=detail&employee_id=<?= $selectedEmployeeId ?>&month=<?= $month + 1 ?>&year=' + this.value">
                    <?php for ($y = 2023; $y <= 2026; $y++): ?>
                    <option value="<?= $y ?>" <?= ($y === $year) ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
                
                <a href="?view=detail&employee_id=<?= $selectedEmployeeId ?>&month=<?= $month === 11 ? 1 : $month + 2 ?>&year=<?= $month === 11 ? $year + 1 : $year ?>" class="btn btn-outline-primary" data-testid="button-next-month">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="d-flex gap-2 mb-4">
            <?php if ($canEdit): ?>
            <button class="btn btn-success" onclick="saveData()" data-testid="button-save-changes">
                <i class="fas fa-save me-1"></i>
                Simpan
            </button>
            <button class="btn btn-outline-secondary" onclick="resetData()">
                <i class="fas fa-undo me-1"></i>
                Batal
            </button>
            <?php endif; ?>
            <button class="btn btn-outline-primary" onclick="exportCSV()" data-testid="button-export-csv">
                <i class="fas fa-download me-1"></i>
                Export CSV
            </button>
        </div>

        <!-- Monthly Attendance Table - Exact match to React -->
        <div class="attendance-table">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Hari</th>
                        <th>Shift</th>
                        <th>Jam Masuk</th>
                        <th>Jam Keluar</th>
                        <th>Telat (menit)</th>
                        <th>Lembur (menit)</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($monthData as $index => $row): ?>
                    <tr data-testid="row-attendance-<?= $row['date'] ?>">
                        <td class="attendance-cell"><?= date('d/m', strtotime($row['date'])) ?></td>
                        <td class="attendance-cell"><?= $row['day'] ?></td>
                        <td class="attendance-cell">
                            <?php if ($canEdit): ?>
                            <select class="attendance-input" data-row="<?= $index ?>" data-field="shift" data-testid="select-shift-<?= $row['date'] ?>">
                                <option value="pagi" <?= $row['shift'] === 'pagi' ? 'selected' : '' ?>>Pagi</option>
                                <option value="sore" <?= $row['shift'] === 'sore' ? 'selected' : '' ?>>Sore</option>
                                <option value="malam" <?= $row['shift'] === 'malam' ? 'selected' : '' ?>>Malam</option>
                            </select>
                            <?php else: ?>
                            <?= $row['shift'] ?>
                            <?php endif; ?>
                        </td>
                        <td class="attendance-cell">
                            <input type="time" class="attendance-input" value="<?= $row['checkIn'] ?>" 
                                   data-row="<?= $index ?>" data-field="checkIn" 
                                   data-testid="input-checkin-<?= $row['date'] ?>"
                                   <?= $canEdit ? '' : 'readonly' ?>>
                        </td>
                        <td class="attendance-cell">
                            <input type="time" class="attendance-input" value="<?= $row['checkOut'] ?>" 
                                   data-row="<?= $index ?>" data-field="checkOut"
                                   data-testid="input-checkout-<?= $row['date'] ?>"
                                   <?= $canEdit ? '' : 'readonly' ?>>
                        </td>
                        <td class="attendance-cell">
                            <input type="number" class="attendance-input" value="<?= $row['latenessMinutes'] ?>" 
                                   data-row="<?= $index ?>" data-field="latenessMinutes" min="0"
                                   <?= $canEdit ? '' : 'readonly' ?>>
                        </td>
                        <td class="attendance-cell">
                            <input type="number" class="attendance-input" value="<?= $row['overtimeMinutes'] ?>" 
                                   data-row="<?= $index ?>" data-field="overtimeMinutes" min="0"
                                   <?= $canEdit ? '' : 'readonly' ?>>
                        </td>
                        <td class="attendance-cell">
                            <?php if ($canEdit): ?>
                            <select class="attendance-input" data-row="<?= $index ?>" data-field="attendanceStatus" data-testid="select-status-<?= $row['date'] ?>">
                                <option value="" <?= $row['attendanceStatus'] === '' ? 'selected' : '' ?>>-</option>
                                <option value="hadir" <?= $row['attendanceStatus'] === 'hadir' ? 'selected' : '' ?>>Hadir</option>
                                <option value="cuti" <?= $row['attendanceStatus'] === 'cuti' ? 'selected' : '' ?>>Cuti</option>
                                <option value="alpha" <?= $row['attendanceStatus'] === 'alpha' ? 'selected' : '' ?>>Alpha</option>
                            </select>
                            <?php else: ?>
                            <?= $row['attendanceStatus'] ?>
                            <?php endif; ?>
                        </td>
                        <td class="attendance-cell">
                            <input type="text" class="attendance-input" value="<?= htmlspecialchars($row['notes']) ?>" 
                                   data-row="<?= $index ?>" data-field="notes" placeholder="Keterangan"
                                   data-testid="textarea-notes-<?= $row['date'] ?>"
                                   <?= $canEdit ? '' : 'readonly' ?>>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Summary - Exact match to React -->
        <div class="summary-text">
            <?php
            $hadir = array_filter($monthData, fn($r) => $r['attendanceStatus'] === 'hadir');
            $cuti = array_filter($monthData, fn($r) => $r['attendanceStatus'] === 'cuti');
            $alpha = array_filter($monthData, fn($r) => $r['attendanceStatus'] === 'alpha');
            $totalTelat = array_sum(array_column($monthData, 'latenessMinutes'));
            $totalLembur = array_sum(array_column($monthData, 'overtimeMinutes'));
            
            echo "Total Telat: {$totalTelat} menit (" . number_format($totalTelat / 60, 2) . " jam)\n";
            echo "Total Lembur: {$totalLembur} menit (" . number_format($totalLembur / 60, 2) . " jam)\n";
            echo "Total: Hadir " . count($hadir) . ", Cuti " . count($cuti) . ", Alpha " . count($alpha);
            ?>
        </div>
    </div>
</div>

<!-- Save Banner -->
<div id="saveBanner" class="save-banner">
    <span>Ada perubahan yang belum disimpan</span>
    <button onclick="saveData()" class="btn btn-light btn-sm ms-2">Simpan</button>
</div>

<script>
let hasChanges = false;
let monthData = <?= json_encode($monthData) ?>;
let canEdit = <?= json_encode($canEdit) ?>;

// Track changes exactly like React
document.addEventListener('change', function(e) {
    if (!canEdit) return;
    
    const row = e.target.dataset.row;
    const field = e.target.dataset.field;
    
    if (row !== undefined && field !== undefined) {
        monthData[row][field] = e.target.value;
        hasChanges = true;
        document.getElementById('saveBanner').style.display = 'block';
        
        // Auto-calculate lateness and overtime like React
        if (field === 'checkIn' || field === 'checkOut' || field === 'shift') {
            if (monthData[row].checkIn && monthData[row].checkOut) {
                // Add calculation logic here
                calculateLatenessAndOvertime(row);
            }
        }
    }
});

function calculateLatenessAndOvertime(rowIndex) {
    // Implementation would match React calculation logic
    // For now, simplified version
}

function saveData() {
    if (!canEdit) {
        alert('Anda tidak memiliki izin untuk menyimpan data');
        return;
    }
    
    // Filter records with data
    const recordsToSave = monthData.filter(row => 
        row.checkIn || row.checkOut || row.attendanceStatus
    );
    
    // Send to server (implementation needed)
    fetch('/api/attendance/save', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
            employeeId: '<?= $selectedEmployeeId ?>',
            records: recordsToSave 
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            hasChanges = false;
            document.getElementById('saveBanner').style.display = 'none';
            alert('Data berhasil disimpan!');
        } else {
            alert('Gagal menyimpan data: ' + data.message);
        }
    })
    .catch(error => {
        alert('Error: ' + error.message);
    });
}

function resetData() {
    if (confirm('Yakin ingin membatalkan semua perubahan?')) {
        location.reload();
    }
}

function exportCSV() {
    let csv = "Tanggal,Hari,Shift,Jam Masuk,Jam Keluar,Telat (menit),Lembur (menit),Status,Keterangan\n";
    monthData.forEach(r => {
        csv += `${r.date},${r.day},${r.shift},${r.checkIn},${r.checkOut},${r.latenessMinutes},${r.overtimeMinutes},${r.attendanceStatus},${r.notes}\n`;
    });
    
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `Absensi_<?= $selectedEmployee['name'] ?>_<?= $month + 1 ?>-<?= $year ?>.csv`;
    a.click();
    URL.revokeObjectURL(url);
}
</script>

<?php } ?>
<?php endif; ?>

<?php
$content = ob_get_clean();
include 'layout.php';
?>