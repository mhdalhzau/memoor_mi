<?php
class Auth {
    private $db;
    private $current_user;
    
    public function __construct($database) {
        $this->db = $database;
        $this->current_user = null;
        
        // Load current user from session
        if (isset($_SESSION['user_id'])) {
            $this->loadUserFromSession();
        }
    }
    
    public function register($email, $password, $name, $role, $phone = null, $salary = null) {
        try {
            // Check if user already exists
            if ($this->getUserByEmail($email)) {
                return ['success' => false, 'message' => 'User already exists'];
            }
            
            // Hash password
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
            
            // Generate UUID
            $userId = $this->generateUuid();
            
            // Create user
            $stmt = $this->db->prepare("
                INSERT INTO users (id, email, password, name, role, phone, salary) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([$userId, $email, $hashedPassword, $name, $role, $phone, $salary]);
            
            return [
                'success' => true, 
                'message' => 'User created successfully',
                'user_id' => $userId
            ];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
        }
    }
    
    public function login($email, $password) {
        try {
            // Get user from database
            $user = $this->getUserByEmail($email);
            
            if (!$user) {
                return ['success' => false, 'message' => 'Email atau password salah'];
            }
            
            // Verify password
            if (!password_verify($password, $user['password'])) {
                return ['success' => false, 'message' => 'Email atau password salah'];
            }
            
            // Get user's store access
            $userStores = $this->getUserStores($user['id']);
            
            // Create session user data
            $sessionUser = [
                'id' => $user['id'],
                'email' => $user['email'],
                'name' => $user['name'],
                'role' => $user['role'],
                'phone' => $user['phone'],
                'salary' => $user['salary'],
                'stores' => $userStores,
                'current_store_id' => $userStores[0]['id'] ?? null // Default to first store
            ];
            
            $_SESSION['user'] = $sessionUser;
            $_SESSION['authenticated'] = true;
            $_SESSION['user_id'] = $user['id'];
            $this->current_user = $sessionUser;
            
            return ['success' => true, 'message' => 'Login berhasil', 'user' => $sessionUser];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Login gagal: ' . $e->getMessage()];
        }
    }
    
    public function logout() {
        session_destroy();
        $this->current_user = null;
        return ['success' => true, 'message' => 'Logged out successfully'];
    }
    
    public function getCurrentUser() {
        return $this->current_user;
    }
    
    public function isAuthenticated() {
        return $this->current_user !== null;
    }
    
    public function hasRole($roles) {
        if (!$this->isAuthenticated()) {
            return false;
        }
        
        if (is_string($roles)) {
            $roles = [$roles];
        }
        
        return in_array($this->current_user['role'], $roles);
    }
    
    public function requireAuth() {
        if (!$this->isAuthenticated()) {
            http_response_code(401);
            echo json_encode(['message' => 'Authentication required']);
            exit();
        }
    }
    
    public function requireRole($roles) {
        $this->requireAuth();
        
        if (!$this->hasRole($roles)) {
            http_response_code(403);
            echo json_encode(['message' => 'Insufficient permissions']);
            exit();
        }
    }
    
    private function getUserByEmail($email) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }
    
    private function loadUserFromSession() {
        if (isset($_SESSION['user']) && $_SESSION['authenticated']) {
            $this->current_user = $_SESSION['user'];
        } else {
            // Invalid session, clear it
            session_destroy();
        }
    }
    
    public function getUserStores($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT s.* FROM stores s 
                INNER JOIN user_stores us ON s.id = us.store_id 
                WHERE us.user_id = ? AND s.status = 'active'
                ORDER BY s.name
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }
    
    public function hasStoreAccess($storeId) {
        if (!$this->isAuthenticated()) {
            return false;
        }
        
        $userStores = $this->current_user['stores'] ?? [];
        foreach ($userStores as $store) {
            if ($store['id'] == $storeId) {
                return true;
            }
        }
        
        return false;
    }
    
    public function getCurrentStoreId() {
        return $this->current_user['current_store_id'] ?? null;
    }
    
    public function switchStore($storeId) {
        if (!$this->hasStoreAccess($storeId)) {
            return ['success' => false, 'message' => 'Akses ke toko ditolak'];
        }
        
        $_SESSION['user']['current_store_id'] = $storeId;
        $this->current_user['current_store_id'] = $storeId;
        
        return ['success' => true, 'message' => 'Berhasil beralih toko'];
    }
    
    public function requireStoreAccess($storeId) {
        $this->requireAuth();
        
        if (!$this->hasStoreAccess($storeId)) {
            http_response_code(403);
            echo json_encode(['message' => 'Akses ke toko ditolak']);
            exit();
        }
    }
    
    public function canManageUsers() {
        return $this->hasRole(['manager', 'administrasi']);
    }
    
    public function canManageStores() {
        return $this->hasRole(['manager']);
    }
    
    public function canManagePayroll() {
        return $this->hasRole(['manager', 'administrasi']);
    }
    
    public function canApproveProposals() {
        return $this->hasRole(['manager']);
    }
    
    public function canApproveOvertime() {
        return $this->hasRole(['manager']);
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