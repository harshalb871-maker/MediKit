<?php
session_start();
require_once 'includes/PatientAuth.php';

// Check if user is already logged in
if (isset($_COOKIE['patient_token'])) {
    $auth = new PatientAuth();
    $patient = $auth->validateSession($_COOKIE['patient_token']);
    if ($patient) {
        header('Location: patient.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthLock - Patient Authentication</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0a0a0a 0%, #1a1a2e 25%, #16213e 50%, #0f3460 75%, #533483 100%);
            color: #e0e0e0;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        }
        .auth-card {
            width: 95%;
            max-width: 500px;
            background: rgba(20, 20, 35, 0.9);
            border: 2px solid #00ffff;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 0 30px rgba(0, 255, 255, 0.3), inset 0 0 30px rgba(0, 255, 255, 0.1);
            backdrop-filter: blur(10px);
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            justify-content: center;
            margin-bottom: 16px;
        }
        .brand i {
            color: #00ffff;
            text-shadow: 0 0 14px #00ffff;
        }
        h1 {
            margin: 0;
            font-size: 1.3rem;
            color: #00ffff;
            text-shadow: 0 0 10px #00ffff;
            text-align: center;
        }
        .tabs {
            display: flex;
            gap: 8px;
            margin: 16px 0 12px 0;
        }
        .btn {
            background: linear-gradient(45deg, #00ffff, #0080ff);
            color: #fff;
            border: none;
            padding: 10px 16px;
            border-radius: 8px;
            cursor: pointer;
            box-shadow: 0 0 18px rgba(0, 255, 255, 0.3);
            transition: all 0.3s ease;
        }
        .btn:hover {
            box-shadow: 0 0 26px rgba(0, 255, 255, 0.5);
            transform: translateY(-2px);
        }
        .btn-secondary {
            background: linear-gradient(45deg, #ff0066, #ff6600);
            box-shadow: 0 0 18px rgba(255, 0, 102, 0.3);
        }
        .btn-secondary:hover {
            box-shadow: 0 0 26px rgba(255, 0, 102, 0.5);
        }
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        .muted {
            color: #b8b8b8;
            font-size: 0.9rem;
            text-align: center;
        }
        .field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 12px;
        }
        label {
            color: #e0e0e0;
            font-size: 0.95rem;
        }
        input, select, textarea {
            padding: 12px;
            border-radius: 8px;
            border: 1px solid rgba(0, 255, 255, 0.2);
            background: rgba(0, 0, 0, 0.5);
            color: #e0e0e0;
            font-size: 14px;
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #00ffff;
            box-shadow: 0 0 10px rgba(0, 255, 255, 0.3);
        }
        .hidden {
            display: none;
        }
        .footer {
            margin-top: 16px;
            text-align: center;
            color: #b8b8b8;
            font-size: 0.85rem;
        }
        .actions {
            display: flex;
            gap: 10px;
            justify-content: space-between;
        }
        .message {
            padding: 10px;
            border-radius: 8px;
            margin: 10px 0;
            text-align: center;
        }
        .message.success {
            background: rgba(0, 255, 0, 0.2);
            border: 1px solid #00ff00;
            color: #00ff00;
        }
        .message.error {
            background: rgba(255, 0, 0, 0.2);
            border: 1px solid #ff0000;
            color: #ff0000;
        }
        .loading {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #ffffff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 1s ease-in-out infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="brand">
            <i class="fas fa-user-md"></i>
            <h1>Patient Portal</h1>
        </div>
        
        <div class="tabs">
            <button id="tabSignIn" class="btn">Sign In</button>
            <button id="tabRegister" class="btn btn-secondary">Register</button>
        </div>

        <!-- Sign In Form -->
        <form id="signInForm">
            <div class="field">
                <label for="signinEmail">Email</label>
                <input id="signinEmail" type="email" placeholder="you@example.com" required>
            </div>
            <div class="field">
                <label for="signinPassword">Password</label>
                <input id="signinPassword" type="password" placeholder="••••••••" required>
            </div>
            <div class="actions">
                <button type="submit" class="btn" id="signinBtn">
                    <i class="fas fa-right-to-bracket"></i> Sign In
                </button>
                <a href="index.html" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
            </div>
        </form>

        <!-- Registration Form -->
        <form id="registerForm" class="hidden">
            <div class="field">
                <label for="regName">Full Name *</label>
                <input id="regName" type="text" placeholder="Your full name" required>
            </div>
            <div class="field">
                <label for="regEmail">Email *</label>
                <input id="regEmail" type="email" placeholder="you@example.com" required>
            </div>
            <div class="field">
                <label for="regPassword">Password *</label>
                <input id="regPassword" type="password" placeholder="Minimum 8 characters" required>
            </div>
            <div class="field">
                <label for="regConfirmPassword">Confirm Password *</label>
                <input id="regConfirmPassword" type="password" placeholder="Confirm your password" required>
            </div>
            
            <div class="form-row">
                <div class="field">
                    <label for="regDOB">Date of Birth</label>
                    <input id="regDOB" type="date">
                </div>
                <div class="field">
                    <label for="regPhone">Phone Number</label>
                    <input id="regPhone" type="tel" placeholder="+1 (555) 123-4567">
                </div>
            </div>
            
            <div class="field">
                <label for="regAddress">Address</label>
                <textarea id="regAddress" rows="2" placeholder="Your address"></textarea>
            </div>
            
            <div class="form-row">
                <div class="field">
                    <label for="regEmergencyContact">Emergency Contact</label>
                    <input id="regEmergencyContact" type="text" placeholder="Emergency contact name">
                </div>
                <div class="field">
                    <label for="regEmergencyPhone">Emergency Phone</label>
                    <input id="regEmergencyPhone" type="tel" placeholder="Emergency phone number">
                </div>
            </div>
            
            <div class="form-row">
                <div class="field">
                    <label for="regBloodType">Blood Type</label>
                    <select id="regBloodType">
                        <option value="">Select blood type</option>
                        <option value="A+">A+</option>
                        <option value="A-">A-</option>
                        <option value="B+">B+</option>
                        <option value="B-">B-</option>
                        <option value="AB+">AB+</option>
                        <option value="AB-">AB-</option>
                        <option value="O+">O+</option>
                        <option value="O-">O-</option>
                    </select>
                </div>
                <div class="field">
                    <label for="regAllergies">Allergies</label>
                    <input id="regAllergies" type="text" placeholder="Any allergies">
                </div>
            </div>
            
            <div class="field">
                <label for="regMedicalConditions">Medical Conditions</label>
                <textarea id="regMedicalConditions" rows="2" placeholder="Any existing medical conditions"></textarea>
            </div>
            
            <div class="field">
                <label for="regCurrentMedications">Current Medications</label>
                <textarea id="regCurrentMedications" rows="2" placeholder="List current medications"></textarea>
            </div>
            
            <button type="submit" class="btn" id="registerBtn" style="width: 100%">
                <i class="fas fa-user-plus"></i> Create Account
            </button>
        </form>

        <div id="authMsg" class="message" style="display: none;"></div>
        
        <div class="footer">
            Secure patient authentication system with encrypted data storage.
        </div>
    </div>

    <script>
        const tabSignIn = document.getElementById('tabSignIn');
        const tabRegister = document.getElementById('tabRegister');
        const signInForm = document.getElementById('signInForm');
        const registerForm = document.getElementById('registerForm');
        const authMsg = document.getElementById('authMsg');
        const signinBtn = document.getElementById('signinBtn');
        const registerBtn = document.getElementById('registerBtn');

        // Tab switching
        tabSignIn.addEventListener('click', () => {
            signInForm.classList.remove('hidden');
            registerForm.classList.add('hidden');
            hideMessage();
        });

        tabRegister.addEventListener('click', () => {
            registerForm.classList.remove('hidden');
            signInForm.classList.add('hidden');
            hideMessage();
        });

        // Show message function
        function showMessage(message, type = 'error') {
            authMsg.textContent = message;
            authMsg.className = `message ${type}`;
            authMsg.style.display = 'block';
        }

        function hideMessage() {
            authMsg.style.display = 'none';
        }

        // Loading state
        function setLoading(button, isLoading) {
            if (isLoading) {
                button.disabled = true;
                button.innerHTML = '<span class="loading"></span> Processing...';
            } else {
                button.disabled = false;
                if (button.id === 'signinBtn') {
                    button.innerHTML = '<i class="fas fa-right-to-bracket"></i> Sign In';
                } else {
                    button.innerHTML = '<i class="fas fa-user-plus"></i> Create Account';
                }
            }
        }

        // Sign In Form
        signInForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            setLoading(signinBtn, true);
            hideMessage();

            const email = document.getElementById('signinEmail').value.trim();
            const password = document.getElementById('signinPassword').value;

            try {
                const response = await fetch('api/auth.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'login',
                        email: email,
                        password: password
                    })
                });

                const result = await response.json();

                if (result.success) {
                    showMessage(result.message, 'success');
                    setTimeout(() => {
                        window.location.href = 'patient.php';
                    }, 1000);
                } else {
                    showMessage(result.message, 'error');
                }
            } catch (error) {
                showMessage('Network error. Please try again.', 'error');
            } finally {
                setLoading(signinBtn, false);
            }
        });

        // Registration Form
        registerForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            setLoading(registerBtn, true);
            hideMessage();

            const password = document.getElementById('regPassword').value;
            const confirmPassword = document.getElementById('regConfirmPassword').value;

            if (password !== confirmPassword) {
                showMessage('Passwords do not match.', 'error');
                setLoading(registerBtn, false);
                return;
            }

            if (password.length < 8) {
                showMessage('Password must be at least 8 characters long.', 'error');
                setLoading(registerBtn, false);
                return;
            }

            const formData = {
                action: 'register',
                full_name: document.getElementById('regName').value.trim(),
                email: document.getElementById('regEmail').value.trim(),
                password: password,
                date_of_birth: document.getElementById('regDOB').value || null,
                phone: document.getElementById('regPhone').value || null,
                address: document.getElementById('regAddress').value || null,
                emergency_contact: document.getElementById('regEmergencyContact').value || null,
                emergency_phone: document.getElementById('regEmergencyPhone').value || null,
                blood_type: document.getElementById('regBloodType').value || null,
                allergies: document.getElementById('regAllergies').value || null,
                medical_conditions: document.getElementById('regMedicalConditions').value || null,
                current_medications: document.getElementById('regCurrentMedications').value || null
            };

            try {
                const response = await fetch('api/auth.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(formData)
                });

                const result = await response.json();

                if (result.success) {
                    showMessage('Registration successful! Redirecting...', 'success');
                    setTimeout(() => {
                        window.location.href = 'patient.php';
                    }, 1500);
                } else {
                    showMessage(result.message, 'error');
                }
            } catch (error) {
                showMessage('Network error. Please try again.', 'error');
            } finally {
                setLoading(registerBtn, false);
            }
        });

        // Initialize tabs
        tabSignIn.click();
    </script>
</body>
</html>
