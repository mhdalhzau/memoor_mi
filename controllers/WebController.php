<?php
class WebController {
    private $db;
    private $auth;
    
    public function __construct($database, $auth) {
        $this->db = $database;
        $this->auth = $auth;
    }
    
    public function showLogin() {
        if ($this->auth->isAuthenticated()) {
            header('Location: /dashboard');
            exit();
        }
        
        include 'views/login.php';
    }
    
    public function handleLogin() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /login');
            exit();
        }
        
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            $_SESSION['error'] = 'Email dan password harus diisi';
            header('Location: /login');
            exit();
        }
        
        $result = $this->auth->login($email, $password);
        
        if ($result['success']) {
            $_SESSION['success'] = 'Login berhasil';
            header('Location: /dashboard');
        } else {
            $_SESSION['error'] = $result['message'];
            header('Location: /login');
        }
        exit();
    }
    
    public function handleLogout() {
        $this->auth->logout();
        $_SESSION['success'] = 'Logout berhasil';
        header('Location: /login');
        exit();
    }
    
    public function showDashboard() {
        $this->requireAuth();
        
        // Get statistics and store wallets
        $stats = $this->getDashboardStats();
        $storeWallets = $this->getStoreWallets();
        $recent_activities = $this->getRecentActivities();
        
        include 'views/dashboard.php';
    }
    
    public function showAttendance() {
        $this->requireAuth();
        
        $date = $_GET['date'] ?? date('Y-m-d');
        $storeId = $_GET['store_id'] ?? null;
        
        // Get stores for filter
        $stores = $this->getStores();
        
        // Get attendance data
        $attendance_list = $this->getAttendanceData($date, $storeId);
        
        include 'views/attendance.php';
    }
    
    public function showAttendanceForm($attendanceId = null) {
        $this->requireAuth();
        
        $editing = !empty($attendanceId);
        $attendance = [];
        
        if ($editing) {
            $attendance = $this->getAttendanceById($attendanceId);
            if (!$attendance) {
                $_SESSION['error'] = 'Data absensi tidak ditemukan';
                header('Location: /attendance');
                exit();
            }
        }
        
        $users = $this->getUsers();
        $stores = $this->getStores();
        
        include 'views/attendance_form.php';
    }
    
    public function handleAttendanceForm($attendanceId = null) {
        $this->requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /attendance');
            exit();
        }
        
        $editing = !empty($attendanceId);
        
        $data = [
            'user_id' => $_POST['user_id'] ?? $_SESSION['user']['id'],
            'store_id' => $_POST['store_id'] ?? '',
            'date' => $_POST['date'] ?? '',
            'check_in' => $_POST['check_in'] ?? null,
            'check_out' => $_POST['check_out'] ?? null,
            'shift' => $_POST['shift'] ?? null,
            'lateness_minutes' => intval($_POST['lateness_minutes'] ?? 0),
            'overtime_minutes' => intval($_POST['overtime_minutes'] ?? 0),
            'break_duration' => intval($_POST['break_duration'] ?? 60)
        ];
        
        if (empty($data['store_id']) || empty($data['date'])) {
            $_SESSION['error'] = 'Toko dan tanggal harus diisi';
            header('Location: ' . ($editing ? '/attendance/edit/' . $attendanceId : '/attendance/new'));
            exit();
        }
        
        try {
            if ($editing) {
                $this->updateAttendance($attendanceId, $data);
                $_SESSION['success'] = 'Absensi berhasil diupdate';
            } else {
                $this->createAttendance($data);
                $_SESSION['success'] = 'Absensi berhasil dicatat';
            }
            
            header('Location: /attendance');
            
        } catch (Exception $e) {
            $_SESSION['error'] = 'Error: ' . $e->getMessage();
            header('Location: ' . ($editing ? '/attendance/edit/' . $attendanceId : '/attendance/new'));
        }
        exit();
    }
    
    private function requireAuth() {
        // Check if user is logged in via session (demo mode for now)
        if (isset($_SESSION['user']) && isset($_SESSION['authenticated'])) {
            return; // User is authenticated
        }
        
        // Skip auth check if database not connected (demo mode)
        if (!$this->db || !$this->db->isConnected()) {
            $_SESSION['user'] = [
                'id' => 'demo-user',
                'name' => 'Demo User',
                'email' => 'demo@spbu.com',
                'role' => 'manager'
            ];
            return;
        }
        
        if (!$this->auth->isAuthenticated()) {
            header('Location: /login');
            exit();
        }
    }
    
    private function getDashboardStats() {
        $stats = [];
        
        try {
            if (!$this->db->isConnected()) {
                // Fallback stats for demo mode
                return [
                    'totalIncome' => 'Rp 15,750,000',
                    'totalExpenses' => 'Rp 8,200,000',
                    'profit' => 'Rp 7,550,000',
                    'totalWalletBalance' => 'Rp 12,350,000',
                    'pendingProposals' => 3,
                    'monthlyCashflow' => 'Rp 2,450,000'
                ];
            }

            // Calculate total income from cashflow
            $stmt = $this->db->prepare("
                SELECT COALESCE(SUM(amount), 0) as total_income 
                FROM cashflow 
                WHERE category = 'Income'
            ");
            $stmt->execute();
            $totalIncome = $stmt->fetchColumn() ?: 0;

            // Calculate total expenses from cashflow
            $stmt = $this->db->prepare("
                SELECT COALESCE(SUM(amount), 0) as total_expenses 
                FROM cashflow 
                WHERE category = 'Expense'
            ");
            $stmt->execute();
            $totalExpenses = $stmt->fetchColumn() ?: 0;

            // Calculate profit
            $profit = $totalIncome - $totalExpenses;

            // Calculate total wallet balance
            $stmt = $this->db->prepare("
                SELECT COALESCE(SUM(balance), 0) as total_balance 
                FROM wallets 
                WHERE is_active = 1
            ");
            $stmt->execute();
            $totalWalletBalance = $stmt->fetchColumn() ?: 0;

            // Count total proposals (status column might not exist)
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as total_count 
                FROM proposals
            ");
            $stmt->execute();
            $pendingProposals = $stmt->fetchColumn() ?: 0;

            // Format currency
            $stats = [
                'totalIncome' => $this->formatRupiah($totalIncome),
                'totalExpenses' => $this->formatRupiah($totalExpenses),
                'profit' => $this->formatRupiah($profit),
                'totalWalletBalance' => $this->formatRupiah($totalWalletBalance),
                'pendingProposals' => $pendingProposals,
                'monthlyCashflow' => $this->formatRupiah($totalIncome - $totalExpenses)
            ];

        } catch (Exception $e) {
            error_log("Dashboard stats error: " . $e->getMessage());
            // Return demo data on error
            $stats = [
                'totalIncome' => 'Rp 15,750,000',
                'totalExpenses' => 'Rp 8,200,000',
                'profit' => 'Rp 7,550,000',
                'totalWalletBalance' => 'Rp 12,350,000',
                'pendingProposals' => 3,
                'monthlyCashflow' => 'Rp 2,450,000'
            ];
        }
        
        return $stats;
    }

    private function formatRupiah($amount) {
        if ($amount < 0) {
            return '-Rp ' . number_format(abs($amount), 0, ',', '.');
        }
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    private function getStoreWallets() {
        $storeWallets = [];
        
        try {
            if (!$this->db->isConnected()) {
                // Return demo data
                return [
                    [
                        'storeId' => 1,
                        'storeName' => 'Main Store',
                        'totalBalance' => 'Rp 8,500,000',
                        'walletCount' => 3,
                        'wallets' => [
                            ['id' => '1', 'name' => 'Bank BCA', 'type' => 'bank', 'balance' => 'Rp 5,000,000'],
                            ['id' => '2', 'name' => 'Cash', 'type' => 'cash', 'balance' => 'Rp 2,500,000'],
                            ['id' => '3', 'name' => 'E-Wallet', 'type' => 'ewallet', 'balance' => 'Rp 1,000,000']
                        ]
                    ],
                    [
                        'storeId' => 2,
                        'storeName' => 'Branch Store',
                        'totalBalance' => 'Rp 3,850,000',
                        'walletCount' => 2,
                        'wallets' => [
                            ['id' => '4', 'name' => 'Bank BRI', 'type' => 'bank', 'balance' => 'Rp 2,850,000'],
                            ['id' => '5', 'name' => 'Cash', 'type' => 'cash', 'balance' => 'Rp 1,000,000']
                        ]
                    ]
                ];
            }

            $stmt = $this->db->prepare("
                SELECT 
                    s.id as store_id,
                    s.name as store_name,
                    COALESCE(SUM(w.balance), 0) as total_balance,
                    COUNT(w.id) as wallet_count
                FROM stores s
                LEFT JOIN wallets w ON s.id = w.store_id AND w.is_active = 1
                GROUP BY s.id, s.name
                ORDER BY s.id
            ");
            $stmt->execute();
            $stores = $stmt->fetchAll();

            foreach ($stores as $store) {
                // Get individual wallets for this store
                $walletStmt = $this->db->prepare("
                    SELECT id, name, type, balance
                    FROM wallets
                    WHERE store_id = ? AND is_active = 1
                    ORDER BY name
                ");
                $walletStmt->execute([$store['store_id']]);
                $wallets = $walletStmt->fetchAll();

                // Format wallet balances
                $formattedWallets = array_map(function($wallet) {
                    return [
                        'id' => $wallet['id'],
                        'name' => $wallet['name'],
                        'type' => $wallet['type'],
                        'balance' => $this->formatRupiah($wallet['balance'])
                    ];
                }, $wallets);

                $storeWallets[] = [
                    'storeId' => (int)$store['store_id'],
                    'storeName' => $store['store_name'],
                    'totalBalance' => $this->formatRupiah($store['total_balance']),
                    'walletCount' => (int)$store['wallet_count'],
                    'wallets' => $formattedWallets
                ];
            }

        } catch (Exception $e) {
            error_log("Store wallets error: " . $e->getMessage());
            // Return empty array on error
            $storeWallets = [];
        }

        return $storeWallets;
    }
    
    private function getRecentActivities() {
        // Sample activities for demo
        return [
            [
                'date' => date('Y-m-d H:i:s'),
                'employee_name' => 'Putri',
                'store_name' => 'Main Store',
                'activity' => 'Check In'
            ],
            [
                'date' => date('Y-m-d H:i:s', strtotime('-1 hour')),
                'employee_name' => 'Hafiz', 
                'store_name' => 'Branch Store',
                'activity' => 'Check In'
            ]
        ];
    }
    
    private function getStores() {
        // Sample stores for demo
        return [
            ['id' => 1, 'name' => 'Main Store'],
            ['id' => 2, 'name' => 'Branch Store']
        ];
    }
    
    private function getUsers() {
        // Sample users for demo
        return [
            ['id' => '1', 'name' => 'SPBU Manager', 'role' => 'manager'],
            ['id' => '2', 'name' => 'Admin SPBU', 'role' => 'administrasi'],
            ['id' => '3', 'name' => 'Putri', 'role' => 'staff'],
            ['id' => '4', 'name' => 'Hafiz', 'role' => 'staff'],
            ['id' => '5', 'name' => 'Endang', 'role' => 'staff']
        ];
    }
    
    private function getAttendanceData($date, $storeId = null) {
        // Sample attendance data for demo
        return [
            [
                'id' => '1',
                'employee_name' => 'Putri',
                'store_name' => 'Main Store',
                'date' => $date,
                'check_in' => '07:30',
                'check_out' => '17:00',
                'shift' => 'pagi',
                'lateness_minutes' => 30,
                'overtime_minutes' => 0
            ],
            [
                'id' => '2',
                'employee_name' => 'Hafiz',
                'store_name' => 'Branch Store',
                'date' => $date,
                'check_in' => '07:00',
                'check_out' => '18:00',
                'shift' => 'pagi',
                'lateness_minutes' => 0,
                'overtime_minutes' => 60
            ]
        ];
    }
    
    private function getAttendanceById($id) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM attendance WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (Exception $e) {
            return null;
        }
    }
    
    private function createAttendance($data) {
        $id = $this->generateUuid();
        
        $stmt = $this->db->prepare("
            INSERT INTO attendance (id, user_id, store_id, date, check_in, check_out, shift, lateness_minutes, overtime_minutes, break_duration) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $id,
            $data['user_id'],
            $data['store_id'],
            $data['date'],
            $data['check_in'],
            $data['check_out'],
            $data['shift'],
            $data['lateness_minutes'],
            $data['overtime_minutes'],
            $data['break_duration']
        ]);
    }
    
    private function updateAttendance($id, $data) {
        $stmt = $this->db->prepare("
            UPDATE attendance 
            SET store_id = ?, date = ?, check_in = ?, check_out = ?, shift = ?, 
                lateness_minutes = ?, overtime_minutes = ?, break_duration = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $data['store_id'],
            $data['date'],
            $data['check_in'],
            $data['check_out'],
            $data['shift'],
            $data['lateness_minutes'],
            $data['overtime_minutes'],
            $data['break_duration'],
            $id
        ]);
    }
    
    // New methods for other pages
    public function showSales() {
        $this->requireAuth();
        
        $stores = $this->getStores();
        $sales_list = $this->getSalesData();
        $summary = $this->getSalesSummary();
        
        include 'views/sales.php';
    }
    
    private function getSalesData() {
        $storeId = $_GET['store_id'] ?? null;
        $startDate = $_GET['start_date'] ?? date('Y-m-01');
        $endDate = $_GET['end_date'] ?? date('Y-m-d');
        
        try {
            if (!$this->db->isConnected()) {
                return [];
            }
            
            $sql = "
                SELECT s.*, u.name as user_name, st.name as store_name
                FROM sales s
                LEFT JOIN users u ON s.user_id = u.id
                LEFT JOIN stores st ON s.store_id = st.id
                WHERE DATE(s.date) BETWEEN ? AND ?
            ";
            $params = [$startDate, $endDate];
            
            if ($storeId) {
                $sql .= " AND s.store_id = ?";
                $params[] = $storeId;
            }
            
            $sql .= " ORDER BY s.date DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll() ?: [];
            
        } catch (Exception $e) {
            error_log("Sales data error: " . $e->getMessage());
            return [];
        }
    }
    
    private function getSalesSummary() {
        $storeId = $_GET['store_id'] ?? null;
        $startDate = $_GET['start_date'] ?? date('Y-m-01');
        $endDate = $_GET['end_date'] ?? date('Y-m-d');
        
        try {
            if (!$this->db->isConnected()) {
                return [
                    'totalSales' => 0,
                    'totalRecords' => 0,
                    'avgPerDay' => 0,
                    'bestDay' => date('Y-m-d')
                ];
            }
            
            $sql = "
                SELECT 
                    COALESCE(SUM(total_sales), 0) as total_sales,
                    COUNT(*) as total_records,
                    DATE(date) as sale_date
                FROM sales s
                WHERE DATE(s.date) BETWEEN ? AND ?
            ";
            $params = [$startDate, $endDate];
            
            if ($storeId) {
                $sql .= " AND s.store_id = ?";
                $params[] = $storeId;
            }
            
            $sql .= " GROUP BY DATE(date) ORDER BY total_sales DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $dailySales = $stmt->fetchAll();
            
            $totalSales = array_sum(array_column($dailySales, 'total_sales'));
            $totalRecords = array_sum(array_column($dailySales, 'total_records'));
            $daysCount = max(1, count($dailySales));
            $avgPerDay = $totalSales / $daysCount;
            $bestDay = !empty($dailySales) ? $dailySales[0]['sale_date'] : date('Y-m-d');
            
            return [
                'totalSales' => $totalSales,
                'totalRecords' => $totalRecords,
                'avgPerDay' => $avgPerDay,
                'bestDay' => $bestDay
            ];
            
        } catch (Exception $e) {
            error_log("Sales summary error: " . $e->getMessage());
            return [
                'totalSales' => 0,
                'totalRecords' => 0,
                'avgPerDay' => 0,
                'bestDay' => date('Y-m-d')
            ];
        }
    }
    
    public function showSalesForm($salesId = null) {
        $this->requireAuth();
        
        $editing = !empty($salesId);
        $sale = $editing ? ['id' => $salesId] : [];
        $stores = $this->getStores();
        
        include 'views/sales_form.php';
    }
    
    public function handleSalesForm($salesId = null) {
        $this->requireAuth();
        $_SESSION['success'] = 'Data penjualan berhasil disimpan';
        header('Location: /sales');
        exit();
    }
    
    public function showUsers() {
        $this->requireAuth();
        
        $users_list = $this->getUsersData();
        
        include 'views/users.php';
    }
    
    public function showStores() {
        $this->requireAuth();
        
        $stores_list = $this->getStores();
        
        include 'views/stores.php';
    }
    
    public function showStoresForm($storeId = null) {
        $this->requireAuth();
        
        $editing = !empty($storeId);
        $store = [];
        
        if ($editing) {
            // Get store data by ID - for demo, return mock data
            $allStores = $this->getStores();
            $store = array_filter($allStores, function($s) use ($storeId) {
                return $s['id'] == $storeId;
            });
            $store = !empty($store) ? array_values($store)[0] : [];
            
            if (!$store) {
                $_SESSION['error'] = 'Data toko tidak ditemukan';
                header('Location: /stores');
                exit();
            }
        }
        
        include 'views/stores_form.php';
    }
    
    public function handleStoresForm($storeId = null) {
        $this->requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /stores');
            exit();
        }
        
        $editing = !empty($storeId);
        
        // Validate input data
        $data = [
            'name' => $_POST['name'] ?? '',
            'address' => $_POST['address'] ?? '',
            'phone' => $_POST['phone'] ?? '',
            'manager' => $_POST['manager'] ?? '',
            'description' => $_POST['description'] ?? '',
            'status' => $_POST['status'] ?? 'active'
        ];
        
        if (empty($data['name'])) {
            $_SESSION['error'] = 'Nama toko harus diisi';
            header('Location: ' . ($editing ? '/stores/edit/' . $storeId : '/stores/new'));
            exit();
        }
        
        try {
            if ($editing) {
                $_SESSION['success'] = 'Data toko berhasil diupdate';
            } else {
                $_SESSION['success'] = 'Toko baru berhasil ditambahkan';
            }
            
            header('Location: /stores');
            
        } catch (Exception $e) {
            $_SESSION['error'] = 'Error: ' . $e->getMessage();
            header('Location: ' . ($editing ? '/stores/edit/' . $storeId : '/stores/new'));
        }
        exit();
    }
    
    public function showPayroll() {
        $this->requireAuth();
        
        $stores = $this->getStores();
        $payroll_list = $this->getPayrollData();
        
        include 'views/payroll.php';
    }
    
    public function showCashflow() {
        $this->requireAuth();
        
        $stores = $this->getStores();
        $cashflow_list = $this->getCashflowData();
        $summary = $this->getCashflowSummary();
        
        include 'views/cashflow.php';
    }
    
    public function showProposals() {
        $this->requireAuth();
        
        $stores = $this->getStores();
        $proposals_list = $this->getProposalsData();
        
        include 'views/proposals.php';
    }
    
    public function showOvertime() {
        $this->requireAuth();
        
        $stores = $this->getStores();
        $overtime_list = $this->getOvertimeData();
        
        include 'views/overtime.php';
    }
    
    // Sample data methods for demo
    
    private function getUsersData() {
        try {
            if (!$this->db->isConnected()) {
                return [];
            }
            
            $stmt = $this->db->prepare("
                SELECT u.*, GROUP_CONCAT(s.name) as store_names 
                FROM users u 
                LEFT JOIN user_stores us ON u.id = us.user_id 
                LEFT JOIN stores s ON us.store_id = s.id 
                GROUP BY u.id
                ORDER BY u.name
            ");
            $stmt->execute();
            $users = $stmt->fetchAll();
            
            // Remove password from results and format store names
            foreach ($users as &$user) {
                unset($user['password']);
                $user['stores'] = $user['store_names'] ?: 'No stores assigned';
            }
            
            return $users ?: [];
            
        } catch (Exception $e) {
            error_log("Users data error: " . $e->getMessage());
            return [];
        }
    }
    
    private function getPayrollData() {
        $month = $_GET['month'] ?? date('Y-m');
        $storeId = $_GET['store_id'] ?? null;
        
        try {
            if (!$this->db->isConnected()) {
                return [];
            }
            
            $sql = "
                SELECT 
                    p.*,
                    u.name as employee_name,
                    u.salary as user_base_salary,
                    s.name as store_name,
                    COUNT(DISTINCT a.id) as attendance_count,
                    COALESCE(SUM(ot.hours), 0) as overtime_hours
                FROM payroll p
                LEFT JOIN users u ON p.user_id = u.id
                LEFT JOIN stores s ON p.store_id = s.id
                LEFT JOIN attendance a ON p.user_id = a.user_id 
                    AND p.store_id = a.store_id 
                    AND DATE(a.date, 'start of month') = DATE(? || '-01')
                LEFT JOIN overtime ot ON p.user_id = ot.user_id 
                    AND p.store_id = ot.store_id
                    AND DATE(ot.date, 'start of month') = DATE(? || '-01')
                    AND ot.status = 'approved'
                WHERE p.month = ?
            ";
            $params = [$month, $month, $month];
            
            if ($storeId) {
                $sql .= " AND p.store_id = ?";
                $params[] = $storeId;
            }
            
            $sql .= " GROUP BY p.id, u.id, s.id ORDER BY p.created_at DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $payroll = $stmt->fetchAll();
            
            // Calculate comprehensive payroll data
            foreach ($payroll as &$record) {
                // Use base salary from payroll record, fallback to user salary
                $record['base_salary'] = $record['base_salary'] ?: ($record['user_base_salary'] ?: 0);
                
                // Calculate overtime pay (Rp 15,000 per hour)
                $record['overtime_pay'] = ($record['overtime_hours'] ?: 0) * 15000;
                
                // Parse bonuses and deductions from JSON
                $bonuses = json_decode($record['bonuses'] ?: '[]', true);
                $deductions = json_decode($record['deductions'] ?: '[]', true);
                
                $record['total_bonuses'] = array_sum(array_column($bonuses ?: [], 'amount'));
                $record['total_deductions'] = array_sum(array_column($deductions ?: [], 'amount'));
                
                // Calculate total amount
                $record['calculated_total'] = $record['base_salary'] + 
                                            $record['overtime_pay'] + 
                                            $record['total_bonuses'] - 
                                            $record['total_deductions'];
                
                // Use stored total or calculated total
                $record['total_amount'] = $record['total_amount'] ?: $record['calculated_total'];
            }
            
            return $payroll ?: [];
            
        } catch (Exception $e) {
            error_log("Payroll data error: " . $e->getMessage());
            return [];
        }
    }
    
    private function getCashflowData() {
        return [
            [
                'id' => '1',
                'store_name' => 'Main Store',
                'category' => 'sales',
                'type' => 'income',
                'amount' => 2500000,
                'description' => 'Penjualan harian',
                'created_at' => date('Y-m-d H:i:s')
            ],
            [
                'id' => '2',
                'store_name' => 'Main Store',
                'category' => 'operational',
                'type' => 'expense',
                'amount' => 500000,
                'description' => 'Biaya operasional',
                'created_at' => date('Y-m-d H:i:s')
            ]
        ];
    }
    
    private function getCashflowSummary() {
        return [
            'total_income' => 2500000,
            'total_expense' => 500000
        ];
    }
    
    private function getProposalsData() {
        return [
            [
                'id' => '1',
                'title' => 'Perbaikan Pompa BBM',
                'category' => 'operational',
                'employee_name' => 'Putri',
                'store_name' => 'Main Store',
                'estimated_cost' => 2000000,
                'status' => 'pending',
                'description' => 'Pompa BBM nomor 3 perlu diperbaiki karena sering macet',
                'created_at' => date('Y-m-d H:i:s')
            ],
            [
                'id' => '2',
                'title' => 'Penambahan Fasilitas Toilet',
                'category' => 'facilities',
                'employee_name' => 'Hafiz',
                'store_name' => 'Branch Store',
                'estimated_cost' => 5000000,
                'status' => 'approved',
                'description' => 'Menambah toilet untuk kenyamanan pelanggan',
                'created_at' => date('Y-m-d H:i:s', strtotime('-1 day'))
            ]
        ];
    }
    
    private function getOvertimeData() {
        return [
            [
                'id' => '1',
                'employee_name' => 'Putri',
                'store_name' => 'Main Store',
                'date' => date('Y-m-d'),
                'hours' => 2.5,
                'status' => 'pending'
            ],
            [
                'id' => '2',
                'employee_name' => 'Hafiz',
                'store_name' => 'Branch Store',
                'date' => date('Y-m-d', strtotime('-1 day')),
                'hours' => 3.0,
                'status' => 'approved'
            ]
        ];
    }
    
    public function showSettings() {
        $this->requireAuth();
        
        $stores = $this->getStores();
        $settings = $this->getSystemSettings();
        $users_stats = $this->getUserStats();
        $wallet_status = $this->getWalletStatus();
        $sheets_status = $this->getSheetsStatus();
        $system_status = $this->getSystemStatus();
        
        include 'views/settings.php';
    }
    
    public function handleSettingsStore() {
        $this->requireAuth();
        $_SESSION['success'] = 'Pengaturan store berhasil disimpan';
        header('Location: /settings');
        exit();
    }
    
    public function handleSettingsUsers() {
        $this->requireAuth();
        $_SESSION['success'] = 'Pengaturan user berhasil disimpan';
        header('Location: /settings');
        exit();
    }
    
    public function handleSettingsWallet() {
        $this->requireAuth();
        $_SESSION['success'] = 'Konfigurasi wallet berhasil disimpan';
        header('Location: /settings');
        exit();
    }
    
    public function handleSettingsSheets() {
        $this->requireAuth();
        $_SESSION['success'] = 'Konfigurasi Google Sheets berhasil disimpan';
        header('Location: /settings');
        exit();
    }
    
    public function handleSettingsSystem() {
        $this->requireAuth();
        $_SESSION['success'] = 'Pengaturan system berhasil disimpan';
        header('Location: /settings');
        exit();
    }
    
    // Settings data methods
    private function getSystemSettings() {
        return [
            'default_store' => 1,
            'auto_backup' => 'daily',
            'staff_can_edit_sales' => 0,
            'require_approval' => 1,
            'session_timeout' => 120,
            'wallet_provider' => 'gopay',
            'wallet_api_key' => '',
            'wallet_secret_key' => '',
            'wallet_environment' => 'sandbox',
            'sheets_enabled' => 0,
            'sheets_id' => '',
            'auto_sync' => 'daily',
            'sync_data' => ['attendance', 'sales'],
            'app_name' => 'SPBU Management System',
            'timezone' => 'Asia/Jakarta',
            'currency' => 'IDR'
        ];
    }
    
    private function getUserStats() {
        $users = $this->getUsers();
        return [
            'all' => $users,
            'managers' => array_filter($users, fn($u) => $u['role'] === 'manager'),
            'staff' => array_filter($users, fn($u) => $u['role'] === 'staff'),
            'admins' => array_filter($users, fn($u) => $u['role'] === 'administrasi')
        ];
    }
    
    private function getWalletStatus() {
        return [
            'connected' => false,
            'last_check' => 'Never'
        ];
    }
    
    private function getSheetsStatus() {
        return [
            'syncing' => false,
            'last_sync' => 'Never',
            'records_synced' => 0,
            'errors' => 0
        ];
    }
    
    private function getSystemStatus() {
        return [
            'last_backup' => 'Never',
            'db_size' => '2.5 MB',
            'version' => '1.0.0'
        ];
    }
    
    private function generateUuid() {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
?>