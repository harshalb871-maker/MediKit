<?php
require_once 'includes/PatientAuth.php';

// Clear the cookie
setcookie('patient_token', '', time() - 3600, '/');

// Redirect to login page
header('Location: index.php');
exit();
?>