<?php
require_once 'config/database.php';

class AdminAuth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    // Admin login
    public function login($username, $password) {
        try {
            $stmt = $this->db->query("SELECT * FROM admin_users WHERE username = ? AND is_active = 1", [$username]);
            
            if (!$stmt || $stmt->rowCount() === 0) {
                return ['success' => false, 'message' => 'Invalid credentials or account inactive'];
            }
            
            $admin = $stmt->fetch();
            
            // Verify password
            if (!password_verify($password, $admin['password_hash'])) {
                return ['success' => false, 'message' => 'Invalid credentials'];
            }
            
            // Update last login
            $this->db->query("UPDATE admin_users SET last_login = CURRENT_TIMESTAMP WHERE id = ?", [$admin['id']]);
            
            // Log audit
            $this->logAudit('admin', $admin['id'], 'login', 'Admin login successful');
            
            return [
                'success' => true,
                'message' => 'Login successful',
                'admin' => [
                    'id' => $admin['id'],
                    'username' => $admin['username'],
                    'email' => $admin['email'],
                    'full_name' => $admin['full_name'],
                    'role' => $admin['role']
                ]
            ];
            
        } catch (Exception $e) {
            error_log("Admin login error: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during login'];
        }
    }
    
    // Get admin by ID
    public function getAdminById($adminId) {
        try {
            $stmt = $this->db->query("SELECT * FROM admin_users WHERE id = ? AND is_active = 1", [$adminId]);
            
            if ($stmt && $stmt->rowCount() > 0) {
                $admin = $stmt->fetch();
                unset($admin['password_hash']); // Don't return password
                return $admin;
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("Get admin error: " . $e->getMessage());
            return false;
        }
    }
    
    // Get dashboard statistics
    public function getDashboardStats() {
        try {
            $stats = [];
            
            // Total patients
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM patients WHERE is_active = 1");
            $stats['total_patients'] = $stmt ? $stmt->fetch()['count'] : 0;
            
            // Active sessions
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM patient_sessions WHERE expires_at > CURRENT_TIMESTAMP");
            $stats['active_sessions'] = $stmt ? $stmt->fetch()['count'] : 0;
            
            // Total admins
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM admin_users WHERE is_active = 1");
            $stats['total_admins'] = $stmt ? $stmt->fetch()['count'] : 0;
            
            // Total audits
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM audit_log");
            $stats['total_audits'] = $stmt ? $stmt->fetch()['count'] : 0;
            
            // Recent patients
            $stmt = $this->db->query("SELECT * FROM patients WHERE is_active = 1 ORDER BY created_at DESC LIMIT 10");
            $stats['recent_patients'] = $stmt ? $stmt->fetchAll() : [];
            
            // Recent audits
            $stmt = $this->db->query("SELECT * FROM audit_log ORDER BY created_at DESC LIMIT 10");
            $stats['recent_audits'] = $stmt ? $stmt->fetchAll() : [];
            
            return $stats;
            
        } catch (Exception $e) {
            error_log("Get dashboard stats error: " . $e->getMessage());
            return [
                'total_patients' => 0,
                'active_sessions' => 0,
                'total_admins' => 0,
                'total_audits' => 0,
                'recent_patients' => [],
                'recent_audits' => []
            ];
        }
    }
    
    // Get all patients with pagination
    public function getPatients($page = 1, $limit = 20, $search = '') {
        try {
            $offset = ($page - 1) * $limit;
            
            $whereClause = "WHERE is_active = 1";
            $params = [];
            
            if (!empty($search)) {
                $whereClause .= " AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ?)";
                $searchTerm = "%$search%";
                $params = [$searchTerm, $searchTerm, $searchTerm];
            }
            
            // Get total count
            $countSql = "SELECT COUNT(*) as count FROM patients $whereClause";
            $countStmt = $this->db->query($countSql, $params);
            $totalCount = $countStmt ? $countStmt->fetch()['count'] : 0;
            
            // Get patients
            $sql = "SELECT * FROM patients $whereClause ORDER BY created_at DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $this->db->query($sql, $params);
            $patients = $stmt ? $stmt->fetchAll() : [];
            
            return [
                'patients' => $patients,
                'total_count' => $totalCount,
                'total_pages' => ceil($totalCount / $limit),
                'current_page' => $page
            ];
            
        } catch (Exception $e) {
            error_log("Get patients error: " . $e->getMessage());
            return [
                'patients' => [],
                'total_count' => 0,
                'total_pages' => 0,
                'current_page' => $page
            ];
        }
    }
    
    // Get patient by ID
    public function getPatientById($patientId) {
        try {
            $stmt = $this->db->query("SELECT * FROM patients WHERE id = ?", [$patientId]);
            
            if ($stmt && $stmt->rowCount() > 0) {
                $patient = $stmt->fetch();
                unset($patient['password_hash']); // Don't return password
                return $patient;
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("Get patient error: " . $e->getMessage());
            return false;
        }
    }
    
    // Update patient status
    public function updatePatientStatus($patientId, $isActive) {
        try {
            $result = $this->db->query(
                "UPDATE patients SET is_active = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?", 
                [$isActive ? 1 : 0, $patientId]
            );
            
            if ($result) {
                $action = $isActive ? 'activate' : 'deactivate';
                $this->logAudit('admin', $_SESSION['admin_id'] ?? 0, 'update_patient_status', "Patient $action: ID $patientId");
                return ['success' => true, 'message' => 'Patient status updated successfully'];
            } else {
                return ['success' => false, 'message' => 'Failed to update patient status'];
            }
            
        } catch (Exception $e) {
            error_log("Update patient status error: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred while updating patient status'];
        }
    }
    
    // Delete patient
    public function deletePatient($patientId) {
        try {
            // Soft delete - just mark as inactive
            $result = $this->db->query(
                "UPDATE patients SET is_active = 0, updated_at = CURRENT_TIMESTAMP WHERE id = ?", 
                [$patientId]
            );
            
            if ($result) {
                $this->logAudit('admin', $_SESSION['admin_id'] ?? 0, 'delete_patient', "Patient soft deleted: ID $patientId");
                return ['success' => true, 'message' => 'Patient deleted successfully'];
            } else {
                return ['success' => false, 'message' => 'Failed to delete patient'];
            }
            
        } catch (Exception $e) {
            error_log("Delete patient error: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred while deleting patient'];
        }
    }
    
    // Get audit logs with pagination
    public function getAuditLogs($page = 1, $limit = 50, $filters = []) {
        try {
            $offset = ($page - 1) * $limit;
            
            $whereClause = "WHERE 1=1";
            $params = [];
            
            if (!empty($filters['user_type'])) {
                $whereClause .= " AND user_type = ?";
                $params[] = $filters['user_type'];
            }
            
            if (!empty($filters['action'])) {
                $whereClause .= " AND action LIKE ?";
                $params[] = "%{$filters['action']}%";
            }
            
            if (!empty($filters['date_from'])) {
                $whereClause .= " AND created_at >= ?";
                $params[] = $filters['date_from'] . ' 00:00:00';
            }
            
            if (!empty($filters['date_to'])) {
                $whereClause .= " AND created_at <= ?";
                $params[] = $filters['date_to'] . ' 23:59:59';
            }
            
            // Get total count
            $countSql = "SELECT COUNT(*) as count FROM audit_log $whereClause";
            $countStmt = $this->db->query($countSql, $params);
            $totalCount = $countStmt ? $countStmt->fetch()['count'] : 0;
            
            // Get audit logs
            $sql = "SELECT * FROM audit_log $whereClause ORDER BY created_at DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $this->db->query($sql, $params);
            $auditLogs = $stmt ? $stmt->fetchAll() : [];
            
            return [
                'audit_logs' => $auditLogs,
                'total_count' => $totalCount,
                'total_pages' => ceil($totalCount / $limit),
                'current_page' => $page
            ];
            
        } catch (Exception $e) {
            error_log("Get audit logs error: " . $e->getMessage());
            return [
                'audit_logs' => [],
                'total_count' => 0,
                'total_pages' => 0,
                'current_page' => $page
            ];
        }
    }
    
    // Create new admin user
    public function createAdmin($data) {
        try {
            // Check if username already exists
            $stmt = $this->db->query("SELECT id FROM admin_users WHERE username = ?", [$data['username']]);
            if ($stmt && $stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'Username already exists'];
            }
            
            // Check if email already exists
            $stmt = $this->db->query("SELECT id FROM admin_users WHERE email = ?", [$data['email']]);
            if ($stmt && $stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'Email already exists'];
            }
            
            // Hash password
            $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
            
            // Insert new admin
            $sql = "INSERT INTO admin_users (username, password_hash, email, full_name, role) VALUES (?, ?, ?, ?, ?)";
            
            $params = [
                $data['username'],
                $passwordHash,
                $data['email'],
                $data['full_name'],
                $data['role'] ?? 'admin'
            ];
            
            $result = $this->db->query($sql, $params);
            
            if ($result) {
                $this->logAudit('admin', $_SESSION['admin_id'] ?? 0, 'create_admin', "New admin created: {$data['username']}");
                return ['success' => true, 'message' => 'Admin user created successfully'];
            } else {
                return ['success' => false, 'message' => 'Failed to create admin user'];
            }
            
        } catch (Exception $e) {
            error_log("Create admin error: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred while creating admin user'];
        }
    }
    
    // Log audit trail
    private function logAudit($userType, $userId, $action, $details) {
        try {
            $sql = "INSERT INTO audit_log (user_type, user_id, action, details, ip_address) VALUES (?, ?, ?, ?, ?)";
            
            $params = [
                $userType,
                $userId,
                $action,
                $details,
                $_SERVER['REMOTE_ADDR'] ?? null
            ];
            
            $this->db->query($sql, $params);
            
        } catch (Exception $e) {
            error_log("Audit logging error: " . $e->getMessage());
        }
    }
}
?>

