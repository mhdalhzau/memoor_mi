<?php
$title = 'Payroll Management';
$currentPage = 'payroll';
ob_start();
?>

<!-- Filter Card -->
<div class="bg-card border border-border rounded-lg shadow-sm mb-6">
    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 p-6 border-b border-border">
        <div class="flex items-center gap-2">
            <i class="fas fa-dollar-sign text-green-600"></i>
            <h2 class="text-lg font-semibold">Filter Data Gaji</h2>
        </div>
        <?php if ($_SESSION['user']['role'] !== 'staff'): ?>
            <a href="/payroll/new" class="px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors font-medium" data-testid="button-new-payroll">
                <i class="fas fa-plus mr-2"></i>
                Proses Gaji Baru
            </a>
        <?php endif; ?>
    </div>
    <div class="p-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-foreground mb-2" for="month">Bulan</label>
                <input class="w-full px-3 py-2 border border-border rounded-md focus:outline-none focus:ring-2 focus:ring-primary" id="month" name="month" type="month" value="<?= $_GET['month'] ?? date('Y-m') ?>" data-testid="input-month" />
            </div>
            
            <?php if ($_SESSION['user']['role'] !== 'staff'): ?>
            <div>
                <label class="block text-sm font-medium text-foreground mb-2" for="store_id">Toko</label>
                <select class="w-full px-3 py-2 border border-border rounded-md focus:outline-none focus:ring-2 focus:ring-primary" id="store_id" name="store_id" data-testid="select-store">
                    <option value="">Semua Toko</option>
                    <?php foreach ($stores as $store): ?>
                        <option value="<?= $store['id'] ?>" <?= ($_GET['store_id'] ?? '') == $store['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($store['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            
            <div class="flex items-end">
                <button class="w-full px-4 py-2 border border-primary text-primary rounded-md hover:bg-primary hover:text-primary-foreground transition-colors font-medium" type="submit" data-testid="button-filter">
                    <i class="fas fa-search mr-2"></i>
                    Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Data Card -->
<div class="bg-card border border-border rounded-lg shadow-sm">
    <div class="flex items-center gap-2 p-6 border-b border-border">
        <i class="fas fa-users text-blue-600"></i>
        <h2 class="text-lg font-semibold">Data Gaji Karyawan</h2>
    </div>
    <div class="p-6">
        <?php if (empty($payroll_list)): ?>
            <div class="text-center py-12">
                <i class="fas fa-calendar-alt text-5xl text-muted-foreground/30 mb-4"></i>
                <h3 class="text-xl font-semibold text-muted-foreground mb-2">Tidak ada data gaji</h3>
                <p class="text-muted-foreground">Tidak ada data gaji untuk bulan yang dipilih.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-border">
                            <th class="text-left py-3 px-4 font-medium text-muted-foreground">Karyawan</th>
                            <th class="text-left py-3 px-4 font-medium text-muted-foreground">Toko</th>
                            <th class="text-left py-3 px-4 font-medium text-muted-foreground">Bulan</th>
                            <th class="text-left py-3 px-4 font-medium text-muted-foreground">Gaji Pokok</th>
                            <th class="text-left py-3 px-4 font-medium text-muted-foreground">Kehadiran</th>
                            <th class="text-left py-3 px-4 font-medium text-muted-foreground">Lembur</th>
                            <th class="text-left py-3 px-4 font-medium text-muted-foreground">Total Gaji</th>
                            <?php if ($_SESSION['user']['role'] !== 'staff'): ?>
                                <th class="text-left py-3 px-4 font-medium text-muted-foreground">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_payroll = 0;
                        foreach ($payroll_list as $payroll): 
                            // Use comprehensive calculated totals from enhanced database query
                            $overtime_pay = $payroll['overtime_pay'] ?? 0;
                            $total_bonuses = $payroll['total_bonuses'] ?? 0;
                            $total_deductions = $payroll['total_deductions'] ?? 0;
                            
                            // Always use calculated_total to ensure comprehensive calculation is authoritative
                            $total_pay = $payroll['calculated_total'];
                            $total_payroll += $total_pay;
                        ?>
                            <tr class="border-b border-border hover:bg-muted/50 transition-colors" data-testid="row-payroll-<?= $payroll['id'] ?>">
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-full overflow-hidden">
                                            <img class="w-full h-full object-cover" src="https://ui-avatars.com/api/?name=<?= urlencode($payroll['employee_name']) ?>&background=random" alt="<?= htmlspecialchars($payroll['employee_name']) ?>" />
                                        </div>
                                        <div class="font-medium text-foreground"><?= htmlspecialchars($payroll['employee_name']) ?></div>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-full bg-green-100 text-green-600 flex items-center justify-center">
                                            <i class="fas fa-store text-sm"></i>
                                        </div>
                                        <span class="text-sm"><?= htmlspecialchars($payroll['store_name']) ?></span>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        <?= date('M Y', strtotime($payroll['month'] . '-01')) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-blue-600" data-testid="text-base-salary-<?= $payroll['id'] ?>">
                                        Rp <?= number_format($payroll['base_salary'], 0, ',', '.') ?>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        <?= $payroll['attendance_count'] ?? 0 ?> hari
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="text-sm">
                                        <?php if (($payroll['overtime_hours'] ?? 0) > 0): ?>
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 mb-1">
                                                <?= $payroll['overtime_hours'] ?> jam
                                            </span>
                                            <div class="text-muted-foreground text-xs">
                                                +Rp <?= number_format($overtime_pay, 0, ',', '.') ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted-foreground">-</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="space-y-1">
                                        <div class="font-bold text-green-600 text-lg" data-testid="text-total-salary-<?= $payroll['id'] ?>">
                                            Rp <?= number_format($total_pay, 0, ',', '.') ?>
                                        </div>
                                        <?php if ($total_bonuses > 0 || $total_deductions > 0): ?>
                                            <div class="text-xs space-y-0.5">
                                                <?php if ($total_bonuses > 0): ?>
                                                    <div class="text-green-600">+Bonus: Rp <?= number_format($total_bonuses, 0, ',', '.') ?></div>
                                                <?php endif; ?>
                                                <?php if ($total_deductions > 0): ?>
                                                    <div class="text-red-600">-Potongan: Rp <?= number_format($total_deductions, 0, ',', '.') ?></div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <?php if ($_SESSION['user']['role'] !== 'staff'): ?>
                                    <td class="py-3 px-4">
                                        <div class="flex gap-1">
                                            <button class="p-2 text-blue-600 hover:bg-blue-50 rounded-md transition-colors" onclick="editPayroll('<?= $payroll['id'] ?>')" data-testid="button-edit-<?= $payroll['id'] ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="p-2 text-green-600 hover:bg-green-50 rounded-md transition-colors" onclick="viewSlip('<?= $payroll['id'] ?>')" data-testid="button-slip-<?= $payroll['id'] ?>">
                                                <i class="fas fa-file-alt"></i>
                                            </button>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-border bg-muted/30">
                            <td colspan="6" class="py-3 px-4 font-bold text-foreground">Total Penggajian:</td>
                            <td class="py-3 px-4 font-bold text-green-600 text-lg" data-testid="text-total-payroll">
                                Rp <?= number_format($total_payroll, 0, ',', '.') ?>
                            </td>
                            <?php if ($_SESSION['user']['role'] !== 'staff'): ?>
                                <td class="py-3 px-4"></td>
                            <?php endif; ?>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Payroll management functions
function editPayroll(payrollId) {
    window.location.href = `/payroll/edit/${payrollId}`;
}

function viewSlip(payrollId) {
    window.location.href = `/payroll/slip/${payrollId}`;
}

// Format rupiah
function formatRupiah(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(amount);
}
</script>

<!-- Add DataTables JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/umd/simple-datatables.min.js" crossorigin="anonymous"></script>
<script src="/assets/js/datatables-simple.js"></script>

<?php
$content = ob_get_clean();
include 'layout.php';
?>