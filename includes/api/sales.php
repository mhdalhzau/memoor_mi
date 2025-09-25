<?php
class SalesApi {
    private $db;
    private $auth;
    
    public function __construct($database, $auth) {
        $this->db = $database;
        $this->auth = $auth;
    }
    
    public function handle($method, $segments) {
        switch ($method) {
            case 'GET':
                $this->getAllSales();
                break;
                
            case 'POST':
                if (!empty($segments) && $segments[0] === 'import-from-setoran') {
                    $this->importFromSetoran();
                } else {
                    $this->createSales();
                }
                break;
                
            case 'DELETE':
                if (!empty($segments)) {
                    $this->deleteSales($segments[0]);
                } else {
                    $this->sendError('Sales ID required', 400);
                }
                break;
                
            default:
                $this->sendError('Method not allowed', 405);
        }
    }
    
    private function getAllSales() {
        $this->auth->requireAuth();
        
        $storeId = $_GET['storeId'] ?? null;
        $startDate = $_GET['startDate'] ?? null;
        $endDate = $_GET['endDate'] ?? null;
        
        try {
            $sql = "
                SELECT s.*, u.name as user_name, st.name as store_name
                FROM sales s
                LEFT JOIN users u ON s.user_id = u.id
                LEFT JOIN stores st ON s.store_id = st.id
            ";
            $params = [];
            $conditions = [];
            
            if ($storeId) {
                $conditions[] = "s.store_id = ?";
                $params[] = $storeId;
            }
            
            if ($startDate) {
                $conditions[] = "DATE(s.date) >= ?";
                $params[] = $startDate;
            }
            
            if ($endDate) {
                $conditions[] = "DATE(s.date) <= ?";
                $params[] = $endDate;
            }
            
            if (!empty($conditions)) {
                $sql .= " WHERE " . implode(' AND ', $conditions);
            }
            
            $sql .= " ORDER BY s.date DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $sales = $stmt->fetchAll();
            
            $this->sendResponse($sales);
            
        } catch (PDOException $e) {
            $this->sendError('Failed to fetch sales: ' . $e->getMessage(), 500);
        }
    }
    
    private function createSales() {
        $this->auth->requireAuth();
        
        $data = $this->getJsonInput();
        $currentUser = $this->auth->getCurrentUser();
        
        if (!$data || !isset($data['store_id'], $data['total_sales'])) {
            $this->sendError('Missing required fields: store_id, total_sales', 400);
            return;
        }
        
        try {
            $salesId = $this->generateUuid();
            
            $stmt = $this->db->prepare("
                INSERT INTO sales (id, store_id, user_id, date, total_sales) 
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $salesId,
                $data['store_id'],
                $currentUser['id'],
                $data['date'] ?? date('Y-m-d H:i:s'),
                $data['total_sales']
            ]);
            
            $this->sendResponse(['message' => 'Sales record created successfully', 'sales_id' => $salesId], 201);
            
        } catch (PDOException $e) {
            $this->sendError('Failed to create sales record: ' . $e->getMessage(), 500);
        }
    }
    
    private function importFromSetoran() {
        $this->auth->requireRole(['manager', 'administrasi']);
        
        $data = $this->getJsonInput();
        
        if (!$data || !isset($data['storeId'], $data['textData'])) {
            $this->sendError('Missing required fields: storeId, textData', 400);
            return;
        }
        
        try {
            $parseResult = $this->parseTextData($data['textData']);
            
            // Check if parsing validation failed - return 400 with field errors (React format)
            if (!$parseResult['isValid']) {
                http_response_code(400);
                header('Content-Type: application/json');
                echo json_encode([
                    'message' => 'Validation failed',
                    'errors' => $parseResult['errors']
                ]);
                return;
            }
            
            // Start transaction
            $this->db->beginTransaction();
            
            $result = $this->createRecordsFromParsedData($data['storeId'], $parseResult['data']);
            
            // Commit transaction
            $this->db->commit();
            
            $this->sendResponse($result, 201);
            
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollback();
            }
            $this->sendError('Import failed: ' . $e->getMessage(), 500);
        }
    }
    
    private function parseTextData($textData) {
        $lines = array_map('trim', explode("\n", $textData));
        
        $data = [
            'employeeName' => null,
            'shift' => null,
            'checkIn' => null,
            'checkOut' => null,
            'meterStart' => null,
            'meterEnd' => null,
            'totalLiters' => null,
            'totalCash' => null,
            'totalQris' => null,
            'totalSales' => null,
            'totalIncome' => null,
            'totalExpenses' => null,
            'expenseDetails' => [],
            'incomeDetails' => []
        ];
        
        $errors = [];
        
        // Parse employee name and time - exact match to React
        foreach ($lines as $line) {
            // Employee name
            if (strpos($line, 'Nama:') !== false) {
                if (preg_match('/Nama:\s*(.+)/', $line, $matches)) {
                    $data['employeeName'] = trim($matches[1]);
                }
            }
            
            // Time range
            if (strpos($line, 'Jam:') !== false) {
                if (preg_match('/Jam:\s*\((\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})\)/', $line, $matches)) {
                    $data['checkIn'] = $matches[1];
                    $data['checkOut'] = $matches[2];
                    
                    // Detect shift based on start time
                    $startHour = (int)explode(':', $matches[1])[0];
                    if ($startHour >= 6 && $startHour < 14) {
                        $data['shift'] = 'pagi';
                    } elseif ($startHour >= 14 && $startHour < 22) {
                        $data['shift'] = 'siang';
                    } else {
                        $data['shift'] = 'malam';
                    }
                }
            }
            
            // Meter data
            if (strpos($line, 'Nomor Awal') !== false) {
                if (preg_match('/Nomor Awal\s*:\s*(\d+(?:\.\d+)?)/', $line, $matches)) {
                    $data['meterStart'] = (float)$matches[1];
                }
            }
            if (strpos($line, 'Nomor Akhir') !== false) {
                if (preg_match('/Nomor Akhir\s*:\s*(\d+(?:\.\d+)?)/', $line, $matches)) {
                    $data['meterEnd'] = (float)$matches[1];
                }
            }
            if (strpos($line, 'Total Liter') !== false) {
                if (preg_match('/Total Liter\s*:\s*(\d+(?:\.\d+)?)/', $line, $matches)) {
                    $data['totalLiters'] = (float)$matches[1];
                }
            }
            
            // Payment data
            if (strpos($line, 'Cash') !== false && strpos($line, 'Rp') !== false) {
                if (preg_match('/Cash\s*:\s*Rp\s*([\d,.]+)/', $line, $matches)) {
                    $data['totalCash'] = (float)str_replace([',', '.'], '', $matches[1]);
                }
            }
            if (strpos($line, 'QRIS') !== false && strpos($line, 'Rp') !== false) {
                if (preg_match('/QRIS\s*:\s*Rp\s*([\d,.]+)/', $line, $matches)) {
                    $data['totalQris'] = (float)str_replace([',', '.'], '', $matches[1]);
                }
            }
            
            // Totals
            if (strpos($line, 'Total Pengeluaran') !== false) {
                if (preg_match('/Total Pengeluaran\s*:\s*Rp\s*([\d,.]+)/', $line, $matches)) {
                    $data['totalExpenses'] = (float)str_replace([',', '.'], '', $matches[1]);
                }
            }
            if (strpos($line, 'Total Pemasukan') !== false) {
                if (preg_match('/Total Pemasukan\s*:\s*Rp\s*([\d,.]+)/', $line, $matches)) {
                    $data['totalIncome'] = (float)str_replace([',', '.'], '', $matches[1]);
                }
            }
            if (strpos($line, 'Total Keseluruhan') !== false) {
                if (preg_match('/Total Keseluruhan\s*:\s*Rp\s*([\d,.]+)/', $line, $matches)) {
                    $data['totalSales'] = (float)str_replace([',', '.'], '', $matches[1]);
                }
            }
        }
        
        // Parse detailed expenses and income - exact match to React
        $inExpenseSection = false;
        $inIncomeSection = false;
        
        foreach ($lines as $line) {
            if (strpos($line, '💸 Pengeluaran') !== false) {
                $inExpenseSection = true;
                $inIncomeSection = false;
                continue;
            }
            if (strpos($line, '💵 Pemasukan') !== false) {
                $inIncomeSection = true;
                $inExpenseSection = false;
                continue;
            }
            if (strpos($line, '💼 Total Keseluruhan') !== false) {
                $inExpenseSection = false;
                $inIncomeSection = false;
                continue;
            }
            
            if ($inExpenseSection && strpos($line, ':') !== false && strpos($line, 'Rp') !== false) {
                if (preg_match('/\*\s*(.+):\s*Rp\s*([\d,.]+)/', $line, $matches)) {
                    $data['expenseDetails'][] = [
                        'description' => trim($matches[1]),
                        'amount' => (float)str_replace([',', '.'], '', $matches[2])
                    ];
                }
            }
            
            if ($inIncomeSection && strpos($line, ':') !== false && strpos($line, 'Rp') !== false) {
                if (preg_match('/\*\s*(.+):\s*Rp\s*([\d,.]+)/', $line, $matches)) {
                    $data['incomeDetails'][] = [
                        'description' => trim($matches[1]),
                        'amount' => (float)str_replace([',', '.'], '', $matches[2])
                    ];
                }
            }
        }
        
        // Validate required fields - return structured errors like React
        $fieldErrors = [];
        
        if (!$data['employeeName']) {
            $fieldErrors['employeeName'] = 'Employee name (Nama) is required';
        }
        
        if (!$data['checkIn'] || !$data['checkOut']) {
            $fieldErrors['timeRange'] = 'Check-in and check-out times (Jam) are required';
        }
        
        if ($data['meterStart'] === null || $data['meterEnd'] === null) {
            $fieldErrors['meterReadings'] = 'Meter start and end readings (Nomor Awal/Akhir) are required';
        }
        
        if ($data['meterStart'] !== null && $data['meterEnd'] !== null && $data['meterEnd'] <= $data['meterStart']) {
            $fieldErrors['meterReadings'] = 'Meter end reading must be greater than start reading';
        }
        
        if ($data['totalSales'] === null && $data['totalCash'] === null) {
            $fieldErrors['salesAmount'] = 'Total sales amount or cash amount is required';
        }
        
        // Return data with validation results
        return [
            'data' => $data,
            'errors' => $fieldErrors,
            'isValid' => empty($fieldErrors)
        ];
    }
    
    private function createRecordsFromParsedData($storeId, $parsedData) {
        $result = [
            'attendanceCreated' => false,
            'cashflowEntriesCreated' => 0,
            'employeeMatched' => false
        ];
        
        // Find user by employee name
        $userId = null;
        if ($parsedData['employeeName']) {
            $stmt = $this->db->prepare("SELECT id FROM users WHERE name = ? AND role = 'staff'");
            $stmt->execute([$parsedData['employeeName']]);
            $user = $stmt->fetch();
            if ($user) {
                $userId = $user['id'];
                $result['employeeMatched'] = true;
            }
        }
        
        $currentUser = $this->auth->getCurrentUser();
        $finalUserId = $userId ?: $currentUser['id'];
        
        // Create sales record
        $salesId = $this->generateUuid();
        $stmt = $this->db->prepare("
            INSERT INTO sales (id, store_id, user_id, date, employee_name, shift, 
                              check_in_time, check_out_time, meter_start, meter_end, 
                              total_liters, total_cash, total_qris, total_sales, 
                              total_income, total_expenses) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $salesId,
            $storeId,
            $finalUserId,
            date('Y-m-d H:i:s'),
            $parsedData['employeeName'],
            $parsedData['shift'],
            $parsedData['checkIn'],
            $parsedData['checkOut'],
            $parsedData['meterStart'],
            $parsedData['meterEnd'],
            $parsedData['totalLiters'],
            $parsedData['totalCash'],
            $parsedData['totalQris'],
            $parsedData['totalSales'],
            $parsedData['totalIncome'],
            $parsedData['totalExpenses']
        ]);
        
        // Create attendance record if we have time data
        if ($parsedData['checkIn'] && $parsedData['checkOut'] && $userId) {
            $attendanceId = $this->generateUuid();
            $stmt = $this->db->prepare("
                INSERT INTO attendance (id, user_id, store_id, date, check_in_time, 
                                      check_out_time, shift, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'approved')
            ");
            
            $stmt->execute([
                $attendanceId,
                $userId,
                $storeId,
                date('Y-m-d'),
                $parsedData['checkIn'],
                $parsedData['checkOut'],
                $parsedData['shift']
            ]);
            
            $result['attendanceCreated'] = true;
        }
        
        // Create cashflow entries for expenses
        foreach ($parsedData['expenseDetails'] as $expense) {
            $cashflowId = $this->generateUuid();
            $stmt = $this->db->prepare("
                INSERT INTO cashflow (id, store_id, user_id, date, category, type, 
                                    description, amount) 
                VALUES (?, ?, ?, ?, 'Expense', 'operational', ?, ?)
            ");
            
            $stmt->execute([
                $cashflowId,
                $storeId,
                $finalUserId,
                date('Y-m-d H:i:s'),
                $expense['description'],
                $expense['amount']
            ]);
            
            $result['cashflowEntriesCreated']++;
        }
        
        // Create cashflow entries for income
        foreach ($parsedData['incomeDetails'] as $income) {
            $cashflowId = $this->generateUuid();
            $stmt = $this->db->prepare("
                INSERT INTO cashflow (id, store_id, user_id, date, category, type, 
                                    description, amount) 
                VALUES (?, ?, ?, ?, 'Income', 'sales', ?, ?)
            ");
            
            $stmt->execute([
                $cashflowId,
                $storeId,
                $finalUserId,
                date('Y-m-d H:i:s'),
                $income['description'],
                $income['amount']
            ]);
            
            $result['cashflowEntriesCreated']++;
        }
        
        return $result;
        
        // This is a placeholder for setoran import functionality
        // In the full implementation, this would connect to the setoran API
        
        $this->sendResponse(['message' => 'Setoran import functionality placeholder', 'status' => 'not_implemented']);
    }
    
    private function deleteSales($salesId) {
        $this->auth->requireRole(['manager', 'administrasi']);
        
        try {
            $stmt = $this->db->prepare("DELETE FROM sales WHERE id = ?");
            $stmt->execute([$salesId]);
            
            if ($stmt->rowCount() === 0) {
                $this->sendError('Sales record not found', 404);
                return;
            }
            
            $this->sendResponse(['message' => 'Sales record deleted successfully']);
            
        } catch (PDOException $e) {
            $this->sendError('Failed to delete sales record: ' . $e->getMessage(), 500);
        }
    }
    
    private function getJsonInput() {
        return json_decode(file_get_contents('php://input'), true);
    }
    
    private function sendResponse($data, $status = 200) {
        http_response_code($status);
        echo json_encode($data);
    }
    
    private function sendError($message, $status = 400) {
        http_response_code($status);
        echo json_encode(['message' => $message]);
    }
    
    private function generateUuid() {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
?>