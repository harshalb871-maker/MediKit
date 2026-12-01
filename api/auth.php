<?php
header('Content-Type: application/json');
require_once '../includes/PatientAuth.php';

$auth = new PatientAuth();
$data = json_decode(file_get_contents('php://input'), true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($data['action'])) {
        switch ($data['action']) {
            case 'register':
                $result = $auth->register($data);
                echo json_encode($result);
                break;
                
            case 'login':
                if (isset($data['email']) && isset($data['password'])) {
                    $result = $auth->login($data['email'], $data['password']);
                    echo json_encode($result);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Email and password required']);
                }
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'No action specified']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>