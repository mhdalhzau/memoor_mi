<?php
$title = 'Proposals Management';
$currentPage = 'proposals';
ob_start();
?>

<!-- Filter Card -->
<div class="bg-card border border-border rounded-lg shadow-sm mb-6">
    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 p-6 border-b border-border">
        <div class="flex items-center gap-2">
            <i class="fas fa-comments text-blue-600"></i>
            <h2 class="text-lg font-semibold">Filter Saran & Masukan</h2>
        </div>
        <a href="/proposals/new" class="px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors font-medium" data-testid="button-new-proposal">
            <i class="fas fa-plus mr-2"></i>
            Buat Saran Baru
        </a>
    </div>
    <div class="p-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-foreground mb-2" for="category">Kategori</label>
                <select class="w-full px-3 py-2 border border-border rounded-md focus:outline-none focus:ring-2 focus:ring-primary" id="category" name="category" data-testid="select-category">
                    <option value="">Semua Kategori</option>
                    <option value="operational" <?= ($_GET['category'] ?? '') === 'operational' ? 'selected' : '' ?>>Operasional</option>
                    <option value="service" <?= ($_GET['category'] ?? '') === 'service' ? 'selected' : '' ?>>Pelayanan</option>
                    <option value="facilities" <?= ($_GET['category'] ?? '') === 'facilities' ? 'selected' : '' ?>>Fasilitas</option>
                    <option value="inventory" <?= ($_GET['category'] ?? '') === 'inventory' ? 'selected' : '' ?>>Inventory</option>
                    <option value="safety" <?= ($_GET['category'] ?? '') === 'safety' ? 'selected' : '' ?>>Keselamatan</option>
                </select>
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

<!-- Proposals List -->
<?php if (empty($proposals_list)): ?>
    <div class="bg-card border border-border rounded-lg shadow-sm">
        <div class="p-12 text-center">
            <i class="fas fa-lightbulb text-6xl text-muted-foreground/30 mb-6"></i>
            <h3 class="text-xl font-semibold text-muted-foreground mb-2">Belum ada saran yang dibuat</h3>
            <p class="text-muted-foreground mb-6">Mulai berkontribusi dengan membuat saran untuk perbaikan sistem.</p>
            <a href="/proposals/new" class="px-6 py-3 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors font-medium" data-testid="button-first-proposal">
                <i class="fas fa-plus mr-2"></i>
                Buat Saran Pertama
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="space-y-6">
        <?php foreach ($proposals_list as $proposal): ?>
            <div class="bg-card border border-border rounded-lg shadow-sm" data-testid="proposal-card-<?= $proposal['id'] ?>">
                <div class="p-6">
                    <div class="flex flex-col lg:flex-row lg:justify-between lg:items-start gap-4">
                        <div class="flex-1">
                            <h3 class="text-lg font-semibold mb-2 flex items-center gap-2">
                                <i class="fas fa-lightbulb text-yellow-500"></i>
                                <?= htmlspecialchars($proposal['title']) ?>
                            </h3>
                            <div class="flex flex-wrap items-center gap-4 text-sm text-muted-foreground mb-4">
                                <span class="flex items-center gap-1">
                                    <i class="fas fa-user"></i>
                                    <?= htmlspecialchars($proposal['employee_name']) ?>
                                </span>
                                <span class="flex items-center gap-1">
                                    <i class="fas fa-store"></i>
                                    <?= htmlspecialchars($proposal['store_name']) ?>
                                </span>
                                <span class="flex items-center gap-1">
                                    <i class="fas fa-calendar-alt"></i>
                                    <?= date('d/m/Y', strtotime($proposal['created_at'] ?? 'today')) ?>
                                </span>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <?php
                            $categoryColors = [
                                'operational' => 'bg-blue-100 text-blue-800',
                                'service' => 'bg-green-100 text-green-800', 
                                'facilities' => 'bg-cyan-100 text-cyan-800',
                                'inventory' => 'bg-yellow-100 text-yellow-800',
                                'safety' => 'bg-red-100 text-red-800'
                            ];
                            $categoryColor = $categoryColors[$proposal['category']] ?? 'bg-gray-100 text-gray-800';
                            ?>
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?= $categoryColor ?>">
                                <?= ucfirst($proposal['category']) ?>
                            </span>
                            
                            <?php
                            $status = $proposal['status'] ?? 'pending';
                            $statusConfig = [
                                'approved' => ['bg-green-100 text-green-800', 'check-circle'],
                                'rejected' => ['bg-red-100 text-red-800', 'times-circle'],
                                'pending' => ['bg-yellow-100 text-yellow-800', 'clock']
                            ];
                            $statusStyle = $statusConfig[$status][0] ?? 'bg-gray-100 text-gray-800';
                            $statusIcon = $statusConfig[$status][1] ?? 'question-circle';
                            ?>
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?= $statusStyle ?>" data-testid="status-<?= $proposal['id'] ?>">
                                <i class="fas fa-<?= $statusIcon ?> mr-1"></i>
                                <?= ucfirst($status) ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <p class="text-foreground leading-relaxed"><?= nl2br(htmlspecialchars($proposal['description'] ?? 'Tidak ada deskripsi')) ?></p>
                        
                        <?php if ($proposal['estimated_cost']): ?>
                            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mt-4">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-dollar-sign text-yellow-600"></i>
                                    <span class="font-semibold text-yellow-800">Estimasi Biaya:</span>
                                    <span class="font-bold text-yellow-900">Rp <?= number_format($proposal['estimated_cost'], 0, ',', '.') ?></span>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($proposal['response'] ?? ''): ?>
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mt-4">
                                <div class="flex items-start gap-2">
                                    <i class="fas fa-comment-dots text-blue-600 mt-1"></i>
                                    <div>
                                        <span class="font-semibold text-blue-800 block mb-2">Tanggapan Management:</span>
                                        <p class="text-blue-700"><?= htmlspecialchars($proposal['response']) ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="border-t border-border pt-4 mt-4">
                        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
                            <div class="text-muted-foreground text-sm flex items-center gap-1">
                                <i class="fas fa-clock"></i>
                                Dibuat <?= date('d M Y, H:i', strtotime($proposal['created_at'] ?? 'today')) ?>
                            </div>
                            
                            <div class="flex flex-wrap gap-2">
                                <?php if ($proposal['user_id'] === $_SESSION['user']['id'] || $_SESSION['user']['role'] !== 'staff'): ?>
                                    <button class="p-2 text-blue-600 hover:bg-blue-50 rounded-md transition-colors" onclick="editProposal('<?= $proposal['id'] ?>')" data-testid="button-edit-<?= $proposal['id'] ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                <?php endif; ?>
                                
                                <?php if ($_SESSION['user']['role'] !== 'staff' && ($proposal['status'] ?? 'pending') === 'pending'): ?>
                                    <button class="px-3 py-1 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors text-sm font-medium" onclick="approveProposal('<?= $proposal['id'] ?>')" data-testid="button-approve-<?= $proposal['id'] ?>">
                                        <i class="fas fa-check mr-1"></i>
                                        Setujui
                                    </button>
                                    <button class="px-3 py-1 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors text-sm font-medium" onclick="rejectProposal('<?= $proposal['id'] ?>')" data-testid="button-reject-<?= $proposal['id'] ?>">
                                        <i class="fas fa-times mr-1"></i>
                                        Tolak
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
// Proposal management functions
function editProposal(proposalId) {
    window.location.href = `/proposals/edit/${proposalId}`;
}

async function approveProposal(proposalId) {
    if (!confirm('Apakah Anda yakin ingin menyetujui proposal ini?')) {
        return;
    }
    
    try {
        const response = await fetch(`/api/proposals/${proposalId}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                status: 'approved'
            })
        });
        
        const result = await response.json();
        
        if (response.ok) {
            // Update status badge in UI
            const statusBadge = document.querySelector(`[data-testid="status-${proposalId}"]`);
            if (statusBadge) {
                statusBadge.className = 'inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800';
                statusBadge.innerHTML = '<i class="fas fa-check-circle mr-1"></i>Approved';
            }
            
            // Hide action buttons
            const approveBtn = document.querySelector(`[data-testid="button-approve-${proposalId}"]`);
            const rejectBtn = document.querySelector(`[data-testid="button-reject-${proposalId}"]`);
            if (approveBtn) approveBtn.style.display = 'none';
            if (rejectBtn) rejectBtn.style.display = 'none';
            
            alert('Proposal berhasil disetujui!');
        } else {
            alert('Gagal menyetujui proposal: ' + (result.message || 'Unknown error'));
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
}

async function rejectProposal(proposalId) {
    const reason = prompt('Alasan penolakan (opsional):');
    if (reason === null) return; // User cancelled
    
    if (!confirm('Apakah Anda yakin ingin menolak proposal ini?')) {
        return;
    }
    
    try {
        const response = await fetch(`/api/proposals/${proposalId}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                status: 'rejected',
                response: reason || 'Ditolak oleh management'
            })
        });
        
        const result = await response.json();
        
        if (response.ok) {
            // Update status badge in UI
            const statusBadge = document.querySelector(`[data-testid="status-${proposalId}"]`);
            if (statusBadge) {
                statusBadge.className = 'inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800';
                statusBadge.innerHTML = '<i class="fas fa-times-circle mr-1"></i>Rejected';
            }
            
            // Hide action buttons
            const approveBtn = document.querySelector(`[data-testid="button-approve-${proposalId}"]`);
            const rejectBtn = document.querySelector(`[data-testid="button-reject-${proposalId}"]`);
            if (approveBtn) approveBtn.style.display = 'none';
            if (rejectBtn) rejectBtn.style.display = 'none';
            
            alert('Proposal berhasil ditolak!');
        } else {
            alert('Gagal menolak proposal: ' + (result.message || 'Unknown error'));
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
}
</script>

<?php
$content = ob_get_clean();
include 'layout.php';
?>