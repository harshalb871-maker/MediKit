<?php
require_once 'config/database.php';

class PatientAuth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    // Patient registration
    public function register($data) {
        try {
            // Check if email already exists
            $stmt = $this->db->query("SELECT id FROM patients WHERE email = ?", [$data['email']]);
            if ($stmt && $stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'Email already registered'];
            }
            
            // Hash password
            $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
            
            // Insert new patient
            $sql = "INSERT INTO patients (full_name, email, password_hash, date_of_birth, phone, address, 
                    emergency_contact, emergency_phone, blood_type, allergies, medical_conditions, current_medications) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $params = [
                $data['full_name'],
                $data['email'],
                $passwordHash,
                $data['date_of_birth'] ?? null,
                $data['phone'] ?? null,
                $data['address'] ?? null,
                $data['emergency_contact'] ?? null,
                $data['emergency_phone'] ?? null,
                $data['blood_type'] ?? null,
                $data['allergies'] ?? null,
                $data['medical_conditions'] ?? null,
                $data['current_medications'] ?? null
            ];
            
            $result = $this->db->query($sql, $params);
            
            if ($result) {
                $this->logAudit('patient', $this->db->lastInsertId(), 'register', 'New patient registration');
                return ['success' => true, 'message' => 'Registration successful', 'patient_id' => $this->db->lastInsertId()];
            } else {
                return ['success' => false, 'message' => 'Registration failed'];
            }
            
        } catch (Exception $e) {
            error_log("Patient registration error: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during registration'];
        }
    }
    
    // Patient login
    public function login($email, $password) {
        try {
            // Get patient by email
            $stmt = $this->db->query("SELECT * FROM patients WHERE email = ? AND is_active = 1", [$email]);
            
            if (!$stmt || $stmt->rowCount() === 0) {
                return ['success' => false, 'message' => 'Invalid credentials or account inactive'];
            }
            
            $patient = $stmt->fetch();
            
            // Verify password
            if (!password_verify($password, $patient['password_hash'])) {
                return ['success' => false, 'message' => 'Invalid credentials'];
            }
            
            // Create session
            $sessionToken = $this->createSession($patient['id']);
            
            // Update last login
            $this->db->query("UPDATE patients SET last_login = CURRENT_TIMESTAMP WHERE id = ?", [$patient['id']]);
            
            // Log audit
            $this->logAudit('patient', $patient['id'], 'login', 'Patient login successful');
            
            return [
                'success' => true,
                'message' => 'Login successful',
                'patient' => [
                    'id' => $patient['id'],
                    'full_name' => $patient['full_name'],
                    'email' => $patient['email']
                ],
                'session_token' => $sessionToken
            ];
            
        } catch (Exception $e) {
            error_log("Patient login error: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during login'];
        }
    }
    
    // Create session
    private function createSession($patientId) {
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));
        
        $sql = "INSERT INTO patient_sessions (patient_id, session_token, expires_at, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?)";
        
        $params = [
            $patientId,
            $token,
            $expiresAt,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        ];
        
        $this->db->query($sql, $params);
        return $token;
    }
    
    // Validate session
    public function validateSession($token) {
        try {
            $sql = "SELECT ps.*, p.* FROM patient_sessions ps 
                    JOIN patients p ON ps.patient_id = p.id 
                    WHERE ps.session_token = ? AND ps.expires_at > CURRENT_TIMESTAMP 
                    AND p.is_active = 1";
            
            $stmt = $this->db->query($sql, [$token]);
            
            if ($stmt && $stmt->rowCount() > 0) {
                return $stmt->fetch();
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("Session validation error: " . $e->getMessage());
            return false;
        }
    }
    
    // Logout
    public function logout($token) {
        try {
            $result = $this->db->query("DELETE FROM patient_sessions WHERE session_token = ?", [$token]);
            
            if ($result) {
                return ['success' => true, 'message' => 'Logout successful'];
            } else {
                return ['success' => false, 'message' => 'Logout failed'];
            }
            
        } catch (Exception $e) {
            error_log("Logout error: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during logout'];
        }
    }
    
    // Get patient profile
    public function getProfile($patientId) {
        try {
            $stmt = $this->db->query("SELECT * FROM patients WHERE id = ? AND is_active = 1", [$patientId]);
            
            if ($stmt && $stmt->rowCount() > 0) {
                $patient = $stmt->fetch();
                unset($patient['password_hash']); // Don't return password
                return $patient;
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("Get profile error: " . $e->getMessage());
            return false;
        }
    }
    
    // Update patient profile
    public function updateProfile($patientId, $data) {
        try {
            $sql = "UPDATE patients SET 
                    full_name = ?, date_of_birth = ?, phone = ?, address = ?, 
                    emergency_contact = ?, emergency_phone = ?, blood_type = ?, 
                    allergies = ?, medical_conditions = ?, current_medications = ?, 
                    updated_at = CURRENT_TIMESTAMP 
                    WHERE id = ?";
            
            $params = [
                $data['full_name'],
                $data['date_of_birth'] ?? null,
                $data['phone'] ?? null,
                $data['address'] ?? null,
                $data['emergency_contact'] ?? null,
                $data['emergency_phone'] ?? null,
                $data['blood_type'] ?? null,
                $data['allergies'] ?? null,
                $data['medical_conditions'] ?? null,
                $data['current_medications'] ?? null,
                $patientId
            ];
            
            $result = $this->db->query($sql, $params);
            
            if ($result) {
                $this->logAudit('patient', $patientId, 'update_profile', 'Profile updated');
                return ['success' => true, 'message' => 'Profile updated successfully'];
            } else {
                return ['success' => false, 'message' => 'Profile update failed'];
            }
            
        } catch (Exception $e) {
            error_log("Profile update error: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during profile update'];
        }
    }
    
    // Log audit trail
    private function logAudit($userType, $userId, $action, $details) {
        try {
            $sql = "INSERT INTO audit_log (user_type, user_id, action, details, ip_address) 
                    VALUES (?, ?, ?, ?, ?)";
            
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

