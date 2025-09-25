<?php
class Database {
    private $connection;
    
    public function __construct() {
        $this->connect();
    }
    
    private function connect() {
        // Try to connect, but handle all exceptions
        try {
            $dsn = "sqlite:" . __DIR__ . "/../" . DB_NAME;
            $this->connection = new PDO($dsn);
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Create tables on first connection
            $this->createTables();
            $this->initializeSampleData();
            
        } catch (Exception $e) {
            // Connection failed, switch to demo mode
            $this->connection = null;
            error_log("Database connection failed, running in demo mode: " . $e->getMessage());
        }
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    public function isConnected() {
        return $this->connection !== null;
    }
    
    public function query($sql) {
        if ($this->connection) {
            return $this->connection->query($sql);
        }
        return false;
    }
    
    public function prepare($sql) {
        if ($this->connection) {
            return $this->connection->prepare($sql);
        }
        return false;
    }
    
    private function createTables() {
        // Create tables using SQLite syntax - matching TypeScript schema exactly
        $tables = [
            "CREATE TABLE IF NOT EXISTS users (
                id TEXT PRIMARY KEY,
                email TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                name TEXT NOT NULL,
                role TEXT NOT NULL,
                phone TEXT,
                salary REAL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS stores (
                id INTEGER PRIMARY KEY,
                name TEXT NOT NULL,
                address TEXT,
                phone TEXT,
                manager TEXT,
                description TEXT,
                status TEXT DEFAULT 'active',
                entry_time_start TEXT DEFAULT '07:00',
                entry_time_end TEXT DEFAULT '09:00',
                exit_time_start TEXT DEFAULT '17:00',
                exit_time_end TEXT DEFAULT '19:00',
                timezone TEXT DEFAULT 'Asia/Jakarta',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS user_stores (
                id TEXT PRIMARY KEY,
                user_id TEXT NOT NULL,
                store_id INTEGER NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS attendance (
                id TEXT PRIMARY KEY,
                user_id TEXT NOT NULL,
                store_id INTEGER NOT NULL,
                date DATETIME DEFAULT CURRENT_TIMESTAMP,
                check_in TEXT,
                check_out TEXT,
                shift TEXT,
                lateness_minutes INTEGER DEFAULT 0,
                overtime_minutes INTEGER DEFAULT 0,
                break_duration INTEGER DEFAULT 0,
                overtime REAL DEFAULT 0,
                notes TEXT,
                attendance_status TEXT DEFAULT 'belum_diatur',
                status TEXT DEFAULT 'pending',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS sales (
                id TEXT PRIMARY KEY,
                store_id INTEGER NOT NULL,
                user_id TEXT,
                date DATETIME DEFAULT CURRENT_TIMESTAMP,
                total_sales REAL NOT NULL,
                transactions INTEGER NOT NULL,
                average_ticket REAL,
                total_qris REAL DEFAULT 0,
                total_cash REAL DEFAULT 0,
                meter_start REAL,
                meter_end REAL,
                total_liters REAL,
                total_income REAL DEFAULT 0,
                total_expenses REAL DEFAULT 0,
                income_details TEXT,
                expense_details TEXT,
                shift TEXT,
                check_in TEXT,
                check_out TEXT,
                submission_date TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS cashflow (
                id TEXT PRIMARY KEY,
                store_id INTEGER NOT NULL,
                category TEXT NOT NULL,
                type TEXT NOT NULL,
                amount REAL NOT NULL,
                description TEXT,
                customer_id TEXT,
                piutang_id TEXT,
                payment_status TEXT DEFAULT 'lunas',
                jumlah_galon REAL,
                pajak_ongkos REAL,
                pajak_transfer REAL DEFAULT 2500,
                total_pengeluaran REAL,
                konter TEXT,
                pajak_transfer_rekening REAL,
                hasil REAL,
                date DATETIME DEFAULT CURRENT_TIMESTAMP,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS payroll (
                id TEXT PRIMARY KEY,
                user_id TEXT NOT NULL,
                store_id INTEGER NOT NULL,
                month TEXT NOT NULL,
                base_salary REAL NOT NULL,
                overtime_pay REAL DEFAULT 0,
                bonuses TEXT,
                deductions TEXT,
                total_amount REAL NOT NULL,
                status TEXT DEFAULT 'pending',
                paid_at DATETIME,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS proposals (
                id TEXT PRIMARY KEY,
                user_id TEXT NOT NULL,
                store_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                category TEXT NOT NULL,
                estimated_cost REAL,
                description TEXT NOT NULL,
                status TEXT DEFAULT 'pending',
                reviewed_by TEXT,
                reviewed_at DATETIME,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS overtime (
                id TEXT PRIMARY KEY,
                user_id TEXT NOT NULL,
                store_id INTEGER NOT NULL,
                date DATETIME NOT NULL,
                hours REAL NOT NULL,
                reason TEXT NOT NULL,
                status TEXT DEFAULT 'pending',
                approved_by TEXT,
                approved_at DATETIME,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS setoran (
                id TEXT PRIMARY KEY,
                employee_name TEXT NOT NULL,
                employee_id TEXT,
                jam_masuk TEXT NOT NULL,
                jam_keluar TEXT NOT NULL,
                nomor_awal REAL NOT NULL,
                nomor_akhir REAL NOT NULL,
                total_liter REAL NOT NULL,
                total_setoran REAL NOT NULL,
                qris_setoran REAL NOT NULL,
                cash_setoran REAL NOT NULL,
                expenses_data TEXT,
                total_expenses REAL NOT NULL,
                income_data TEXT,
                total_income REAL NOT NULL,
                total_keseluruhan REAL NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS customers (
                id TEXT PRIMARY KEY,
                name TEXT NOT NULL,
                email TEXT,
                phone TEXT,
                address TEXT,
                type TEXT DEFAULT 'customer',
                store_id INTEGER NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS piutang (
                id TEXT PRIMARY KEY,
                customer_id TEXT NOT NULL,
                store_id INTEGER NOT NULL,
                amount REAL NOT NULL,
                description TEXT NOT NULL,
                due_date DATETIME,
                status TEXT DEFAULT 'belum_lunas',
                paid_amount REAL DEFAULT 0,
                paid_at DATETIME,
                created_by TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS wallets (
                id TEXT PRIMARY KEY,
                store_id INTEGER NOT NULL,
                name TEXT NOT NULL,
                type TEXT NOT NULL,
                balance REAL DEFAULT 0,
                account_number TEXT,
                description TEXT,
                is_active INTEGER DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS payroll_config (
                id TEXT PRIMARY KEY,
                payroll_cycle TEXT NOT NULL DEFAULT '30',
                overtime_rate REAL NOT NULL DEFAULT 10000,
                start_date TEXT NOT NULL,
                next_payroll_date TEXT,
                is_active INTEGER DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS suppliers (
                id TEXT PRIMARY KEY,
                name TEXT NOT NULL,
                contact_person TEXT,
                phone TEXT,
                email TEXT,
                address TEXT,
                description TEXT,
                status TEXT DEFAULT 'active',
                store_id INTEGER NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS products (
                id TEXT PRIMARY KEY,
                name TEXT NOT NULL,
                description TEXT,
                sku TEXT,
                category TEXT,
                unit TEXT NOT NULL,
                buying_price REAL,
                selling_price REAL,
                supplier_id TEXT,
                status TEXT DEFAULT 'active',
                store_id INTEGER NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS inventory (
                id TEXT PRIMARY KEY,
                product_id TEXT NOT NULL,
                store_id INTEGER NOT NULL,
                current_stock REAL DEFAULT 0,
                minimum_stock REAL DEFAULT 0,
                maximum_stock REAL,
                last_updated DATETIME DEFAULT CURRENT_TIMESTAMP,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS inventory_transactions (
                id TEXT PRIMARY KEY,
                product_id TEXT NOT NULL,
                store_id INTEGER NOT NULL,
                type TEXT NOT NULL,
                quantity REAL NOT NULL,
                reference_type TEXT,
                reference_id TEXT,
                notes TEXT,
                user_id TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )"
        ];
        
        foreach ($tables as $sql) {
            $this->connection->exec($sql);
        }
    }
    
    private function initializeSampleData() {
        // Check if data already exists
        $stmt = $this->connection->prepare("SELECT COUNT(*) FROM stores");
        $stmt->execute();
        $count = $stmt->fetchColumn();
        
        if ($count > 0) {
            return; // Data already exists
        }
        
        // Create sample stores
        $this->connection->exec("
            INSERT INTO stores (id, name, address, phone, manager, description, status) VALUES
            (1, 'Main Store', '123 Main Street', '021-1234567', 'SPBU Manager', 'Main store location with full services', 'active'),
            (2, 'Branch Store', '456 Branch Avenue', '021-2345678', NULL, 'Branch store location', 'active')
        ");
        
        // Create sample users with hashed passwords
        $managerPassword = password_hash('manager123', PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        $adminPassword = password_hash('admin123', PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        $putriPassword = password_hash('putri123', PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        $hafizPassword = password_hash('hafiz123', PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        $endangPassword = password_hash('endang123', PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        
        $managerId = $this->generateUuid();
        $adminId = $this->generateUuid();
        $putriId = $this->generateUuid();
        $hafizId = $this->generateUuid();
        $endangId = $this->generateUuid();
        
        // Insert users one by one for SQLite
        $stmt = $this->connection->prepare("INSERT INTO users (id, email, password, name, role, salary) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$managerId, 'manager@spbu.com', $managerPassword, 'SPBU Manager', 'manager', 15000000]);
        $stmt->execute([$adminId, 'admin@spbu.com', $adminPassword, 'SPBU Administrator', 'administrasi', 12000000]);
        $stmt->execute([$putriId, 'putri@spbu.com', $putriPassword, 'Putri', 'staff', 8000000]);
        $stmt->execute([$hafizId, 'hafiz@spbu.com', $hafizPassword, 'Hafiz', 'staff', 8000000]);
        $stmt->execute([$endangId, 'endang@spbu.com', $endangPassword, 'Endang', 'staff', 8000000]);
        
        // Assign users to stores
        $stmt = $this->connection->prepare("INSERT INTO user_stores (id, user_id, store_id) VALUES (?, ?, ?)");
        $stmt->execute([$this->generateUuid(), $managerId, 1]);
        $stmt->execute([$this->generateUuid(), $managerId, 2]);
        $stmt->execute([$this->generateUuid(), $adminId, 1]);
        $stmt->execute([$this->generateUuid(), $adminId, 2]);
        $stmt->execute([$this->generateUuid(), $putriId, 1]);
        $stmt->execute([$this->generateUuid(), $hafizId, 1]);
        $stmt->execute([$this->generateUuid(), $endangId, 2]);
    }
    
    private function createSampleWallets() {
        // Wallets table is not defined in current schema - skip for now
    }
    
    private function generateUuid() {
        // Generate UUID v4 compatible with MySQL CHAR(36)
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // set version to 0100
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // set bits 6-7 to 10
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
?>