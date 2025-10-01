<?php
session_start();
$signup_msg = isset($_SESSION['signup_msg']) ? $_SESSION['signup_msg'] : '';
$signin_msg = isset($_SESSION['signin_msg']) ? $_SESSION['signin_msg'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ping2Retrieve - Campus Lost & Found System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/index.css">
    <link rel="stylesheet" href="assets/password-toggle.css">
    <style>
        /* Enhanced Modal Styling */
        #feedbackModal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        #feedbackModal .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            max-width: 500px;
            width: 90%;
            text-align: center;
            position: relative;
            animation: modalSlideIn 0.3s ease-out;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        #closeFeedback {
            position: absolute;
            top: 15px;
            right: 20px;
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #666;
            transition: color 0.3s;
        }

        #closeFeedback:hover {
            color: #333;
        }

        #feedbackMessage {
            margin: 20px 0 30px 0;
            font-size: 16px;
            line-height: 1.6;
            color: #333;
        }

        /* Suspension-specific styling */
        .suspension-message {
            background: linear-gradient(135deg, #fff5f5 0%, #fed7d7 100%);
            border-left: 4px solid #e53e3e;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }

        .suspension-message::before {
            content: "⚠️";
            font-size: 24px;
            display: block;
            margin-bottom: 10px;
        }

        .suspension-title {
            font-weight: 600;
            color: #c53030;
            font-size: 18px;
            margin-bottom: 10px;
        }

        .suspension-text {
            color: #2d3748;
            font-size: 14px;
            line-height: 1.5;
        }

        .suspension-office {
            background: #e6fffa;
            border: 1px solid #81e6d9;
            border-radius: 6px;
            padding: 12px;
            margin-top: 15px;
            font-weight: 500;
            color: #234e52;
        }

        #okFeedback {
            background: linear-gradient(135deg, #4e54c8 0%, #8f94fb 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(78, 84, 200, 0.3);
        }

        #okFeedback:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(78, 84, 200, 0.4);
        }

        /* Enhanced Form Styling */
        .auth-form {
            padding: 30px;
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .form-group {
            margin-bottom: 25px;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2d3748;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group input {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #f8fafc;
        }

        .form-group input:focus {
            border-color: #4361ee;
            background: white;
            outline: none;
            box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.1);
            transform: translateY(-2px);
        }

        .form-group input.error {
            border-color: #e53e3e;
            background: #fff5f5;
        }

        .form-group input.success {
            border-color: #38a169;
            background: #f0fff4;
        }

        .form-error {
            color: #e53e3e;
            font-size: 12px;
            margin-top: 5px;
            display: none;
        }

        .form-error.show {
            display: block;
            animation: shake 0.5s ease-in-out;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        .submit-btn {
            width: 100%;
            padding: 16px;
            margin-top: 25px;
            background: linear-gradient(135deg, #4361ee 0%, #3f37c9 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .submit-btn:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(67, 97, 238, 0.3);
        }

        .submit-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        .submit-btn.loading {
            color: transparent;
        }

        .submit-btn.loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 20px;
            height: 20px;
            border: 2px solid transparent;
            border-top: 2px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: translate(-50%, -50%) rotate(0deg); }
            100% { transform: translate(-50%, -50%) rotate(360deg); }
        }

        .form-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            padding: 15px 0;
            border-top: 1px solid #e2e8f0;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: #4a5568;
        }

        .remember-me input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #4361ee;
        }

        .forgot-password {
            color: #4361ee;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: color 0.3s;
        }

        .forgot-password:hover {
            color: #3f37c9;
            text-decoration: underline;
        }
        
        .switch-form {
            margin-top: 25px;
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
        }

        .switch-form p {
            color: #4a5568;
            font-size: 14px;
        }
        
        .switch-form a {
            color: #4361ee;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
        }
        
        .switch-form a:hover {
            color: #3f37c9;
            text-decoration: underline;
        }
        
        /* Password strength indicator */
        .password-strength {
            margin-top: 8px;
            height: 4px;
            background: #e2e8f0;
            border-radius: 2px;
            overflow: hidden;
        }

        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .strength-weak { background: #e53e3e; }
        .strength-medium { background: #d69e2e; }
        .strength-strong { background: #38a169; }

        /* Success/Error message styling */
        .form-message {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
        }

        .form-message.success {
            background: #f0fff4;
            color: #22543d;
            border: 1px solid #9ae6b4;
        }

        .form-message.error {
            background: #fff5f5;
            color: #742a2a;
            border: 1px solid #feb2b2;
        }
    </style>
</head>
<body>
    <!-- Header Section -->
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <i class="fas fa-search-location"></i>
                    <span>Ping2Retrieve</span>
                </div>
                <nav>
                    <ul>
                        <li><a href="#" class="active">Home</a></li>
                        <li><a href="#features">Features</a></li>
                        <li><a href="#significance">Significance</a></li>
                        <!-- <li><a href="#tech">Technology</a></li> -->
                        <li><a href="#contact">Contact</a></li>
                    </ul>
                </nav>
                <button id="getStartedBtn" class="btn">Login</button>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>Occidental Mindoro State College - Mamburao Campus</h1>
            <p>Empowering students and staff with a modern solution to reunite lost items with their owners efficiently</p>
            <div class="btn-container">
                <button id="reportItemBtn" class="btn">Report an Item</button>
                <button id="browseItemsBtn" class="btn btn-secondary">Browse Lost & Found</button>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="features">
        <div class="container">
            <h2 class="section-title">System Features</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <h3>Instant Notifications</h3>
                    <p>Automated alerts keep users informed about their report status, reducing follow-up efforts and providing peace of mind.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <h3>Smart Search</h3>
                    <p>Advanced filtering options to search lost and found items by category, location, date, and keywords.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3>Performance Metrics</h3>
                    <p>Comprehensive evaluation based on ISO 25010 criteria including reliability, usability, security, and maintainability.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Significance Section -->
    <section id="significance" class="significance">
        <div class="container">
            <h2 class="section-title">Significance of Ping2Retrieve</h2>
            <div class="significance-grid">
                <div class="significance-card students">
                    <div class="significance-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <h3>For Students</h3>
                    <p>The system empowers users to quickly report lost items, search for found belongings, and save valuable time.</p>
                    
                    <ul class="benefits-list">
                        <li><i class="fas fa-check-circle"></i> Develops a supportive campus environment</li>
                        <li><i class="fas fa-check-circle"></i> Improves trust in institutional support</li>
                        <li><i class="fas fa-check-circle"></i> Reduces stress and time spent searching</li>
                        <li><i class="fas fa-check-circle"></i> Increases chances of item recovery</li>
                    </ul>
                </div>
                
                <div class="significance-card staff">
                    <div class="significance-icon">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <h3>For SAS Staff</h3>
                    <p>Helps staff immediately identify lost items and found belongings of students.</p>
                    
                    <ul class="benefits-list">
                        <li><i class="fas fa-check-circle"></i> Develops effective solutions for lost items</li>
                        <li><i class="fas fa-check-circle"></i> Streamlines item management processes</li>
                        <li><i class="fas fa-check-circle"></i> Reduces manual tracking efforts</li>
                        <li><i class="fas fa-check-circle"></i> Improves communication with students</li>
                    </ul>
                </div>
                
                <div class="significance-card office">
                    <div class="significance-icon">
                        <i class="fas fa-building"></i>
                    </div>
                    <h3>For Student Affairs Office</h3>
                    <p>Streamlines admin workflows by digitizing lost and found processes.</p>
                    
                    <ul class="benefits-list">
                        <li><i class="fas fa-check-circle"></i> Minimizes manual record keeping</li>
                        <li><i class="fas fa-check-circle"></i> Enables data-driven decision making</li>
                        <li><i class="fas fa-check-circle"></i> Improves resource allocation</li>
                        <li><i class="fas fa-check-circle"></i> Enhances institutional reputation</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Tech Stack Section -->
    <!-- <section id="tech" class="tech-stack">
        <div class="container">
            <h2>Technology Stack</h2>
            <div class="tech-icons">
                <div class="tech-item">
                    <div class="tech-icon">
                        <i class="fab fa-css3-alt"></i>
                    </div>
                    <span>Tailwind CSS</span>
                </div>
                
                <div class="tech-item">
                    <div class="tech-icon">
                        <i class="fas fa-code"></i>
                    </div>
                    <span>Visual Studio Code</span>
                </div>
                
                <div class="tech-item">
                    <div class="tech-icon">
                        <i class="fab fa-html5"></i>
                    </div>
                    <span>HTML5</span>
                </div>
                
                <div class="tech-item">
                    <div class="tech-icon">
                        <i class="fab fa-node-js"></i>
                    </div>
                    <span>Node.js</span>
                </div>
                
                <div class="tech-item">
                    <div class="tech-icon">
                        <i class="fab fa-react"></i>
                    </div>
                    <span>React.js</span>
                </div>
                
                <div class="tech-item">
                    <div class="tech-icon">
                        <i class="fab fa-php"></i>
                    </div>
                    <span>PHP</span>
                </div>
            </div>
        </div>
    </section> -->

    <!-- CTA Section -->
    <section class="cta">
        <div class="container">
            <div class="cta-content">
                <h2>How to use Ping2Retrive?</h2>
                <p>Click User Manual on how to use Ping2Retrieve.</p>
                <div class="btn-container">
                    <a href="#" class="btn btn-secondary">User Manual</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer id="contact">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>About Ping2Retrieve</h3>
                    <p>A modern lost and found system designed for educational institutions to efficiently manage lost items and reconnect them with their owners.</p>
                    <div class="social-links">
                        <a href="https://web.facebook.com/OMSCSAS"><i class="fab fa-facebook-f"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <a href="#">Home</a>
                    <a href="#features">Features</a>
                    <a href="#significance">Significance</a>
                    <!-- <a href="#tech">Technology</a> -->
                    <a href="#">User Manual</a>
                </div>
                
                <div class="footer-section">
                    <h3>Contact Us</h3>
                    <p><i class="fas fa-map-marker-alt"></i> Student Affairs and Services, OMSC, Mamburao Campus</p>
                    <p><i class="fas fa-phone"></i> -----------</p>
                    <p><i class="fas fa-clock"></i> Monday-Friday: 8AM-5PM</p>
                </div>
            </div>
            
            <div class="copyright">
                &copy; 2025 Ping2Retrieve. All rights reserved. | Designed for Educational Institutions
            </div>
        </div>
    </footer>

    <!-- Login/Signup Modal -->
    <div id="authModal" class="modal">
        <div class="modal-content">
            <button class="close-modal" onclick="closeModal()">&times;</button>
            
            <div class="auth-tabs">
                <div class="auth-tab active" data-tab="login">Login</div>
                <div class="auth-tab" data-tab="signup">Sign Up</div>
            </div>
            
            <!-- Login Form -->
            <form id="loginForm" class="auth-form" action="authentication/signin.php" method="POST">
                <?php if ($signin_msg): ?>
                    <div class="form-message"><?php echo htmlspecialchars($signin_msg); ?></div>
                <?php endif; ?>
                <div class="form-group">
                    <label for="loginStudentId">Student ID. No.</label>
                    <input type="text" id="loginStudentId" name="loginStudentId" placeholder="Ex. MBO22-IT-00001" required>
                </div>
                <div class="form-group">
                    <label for="loginPassword">Password</label>
                    <div class="password-input-group">
                        <input type="password" id="loginPassword" name="loginPassword" placeholder="Enter your password" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('loginPassword')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-footer">
                    <a href="#" class="forgot-password">Forgot password?</a>
                </div>
                <button class="submit-btn" type="submit">Log In</button>
                
                <div class="switch-form">
                    <p>Don't have an account? <a href="#" data-switch="signup">Sign Up</a></p>
                </div>
            </form>
            <!-- Signup Form -->
            <form id="signupForm" class="auth-form" action="authentication/signup.php" method="POST" style="display: none;">
                <?php if ($signup_msg): ?>
                    <div class="form-message"><?php echo htmlspecialchars($signup_msg); ?></div>
                <?php endif; ?>
                <div class="form-group">
                    <label for="signupName">Full Name</label>
                    <input type="text" id="signupName" name="signupName" placeholder="Enter your full name" required>
                </div>
                <div class="form-group">
                    <label for="signupEmail">Email Address</label>
                    <input type="email" id="signupEmail" name="signupEmail" placeholder="Enter your email" required>
                </div>
                <div class="form-group">
                    <label for="studentId">Student ID No.</label>
                    <input type="text" id="studentId" name="studentId" placeholder="Enter your student ID" required>
                </div>
                <div class="form-group">
                    <label for="signupPassword">Password</label>
                    <div class="password-input-group">
                        <input type="password" id="signupPassword" name="signupPassword" placeholder="Create a password" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('signupPassword')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="signupConfirm">Confirm Password</label>
                    <div class="password-input-group">
                        <input type="password" id="signupConfirm" name="signupConfirm" placeholder="Confirm your password" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('signupConfirm')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <div class="remember-me">
                        <input type="checkbox" id="terms" name="terms" required>
                        <label for="terms">I agree to the <a href="#" style="color: var(--primary);">Terms of Service</a> and <a href="#" style="color: var(--primary);">Privacy Policy</a></label>
                    </div>
                </div>
                <button class="submit-btn" type="submit">Create Account</button>
                
                <div class="switch-form">
                    <p>Already have an account? <a href="#" data-switch="login">Log In</a></p>
                </div>
            </form>
            </div>
    </div>

    <!-- Popup Modal for Feedback -->
    <div id="feedbackModal" style="display:none;">
      <div class="modal-content">
        <button id="closeFeedback">&times;</button>
        <div id="feedbackMessage" style="margin: 30px 0; font-size:1.1rem; line-height: 1.6;"></div>
        <button id="okFeedback" class="submit-btn" style="width:120px; margin-bottom:20px;">OK</button>
        </div>
    </div>

    <style>
        /* Enhanced Modal Styling */
        #feedbackModal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        #feedbackModal .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            max-width: 500px;
            width: 90%;
            text-align: center;
            position: relative;
            animation: modalSlideIn 0.3s ease-out;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        #closeFeedback {
            position: absolute;
            top: 15px;
            right: 20px;
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #666;
            transition: color 0.3s;
        }

        #closeFeedback:hover {
            color: #333;
        }

        #feedbackMessage {
            margin: 20px 0 30px 0;
            font-size: 16px;
            line-height: 1.6;
            color: #333;
        }

        /* Suspension-specific styling */
        .suspension-message {
            background: linear-gradient(135deg, #fff5f5 0%, #fed7d7 100%);
            border-left: 4px solid #e53e3e;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }

        .suspension-message::before {
            content: "⚠️";
            font-size: 24px;
            display: block;
            margin-bottom: 10px;
        }

        .suspension-title {
            font-weight: 600;
            color: #c53030;
            font-size: 18px;
            margin-bottom: 10px;
        }

        .suspension-text {
            color: #2d3748;
            font-size: 14px;
            line-height: 1.5;
        }

        .suspension-office {
            background: #e6fffa;
            border: 1px solid #81e6d9;
            border-radius: 6px;
            padding: 12px;
            margin-top: 15px;
            font-weight: 500;
            color: #234e52;
        }

        #okFeedback {
            background: linear-gradient(135deg, #4e54c8 0%, #8f94fb 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(78, 84, 200, 0.3);
        }

        #okFeedback:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(78, 84, 200, 0.4);
        }

        /* Enhanced Form Styling */
        .auth-form {
            padding: 30px;
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2d3748;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group input {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #f8fafc;
        }

        .form-group input:focus {
            border-color: #4361ee;
            background: white;
            outline: none;
            box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.1);
            transform: translateY(-2px);
        }

        .form-group input.error {
            border-color: #e53e3e;
            background: #fff5f5;
        }

        .form-group input.success {
            border-color: #38a169;
            background: #f0fff4;
        }

        .form-error {
            color: #e53e3e;
            font-size: 12px;
            margin-top: 5px;
            display: none;
        }

        .form-error.show {
            display: block;
            animation: shake 0.5s ease-in-out;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .submit-btn {
            width: 100%;
            padding: 16px;
            margin-top: 25px;
            background: linear-gradient(135deg, #4361ee 0%, #3f37c9 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .submit-btn:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(67, 97, 238, 0.3);
        }

        .submit-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        .submit-btn.loading {
            color: transparent;
        }

        .submit-btn.loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 20px;
            height: 20px;
            border: 2px solid transparent;
            border-top: 2px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: translate(-50%, -50%) rotate(0deg); }
            100% { transform: translate(-50%, -50%) rotate(360deg); }
        }

        .form-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            padding: 15px 0;
            border-top: 1px solid #e2e8f0;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: #4a5568;
        }

        .remember-me input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #4361ee;
        }

        .forgot-password {
            color: #4361ee;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: color 0.3s;
        }

        .forgot-password:hover {
            color: #3f37c9;
            text-decoration: underline;
        }

        .switch-form {
            margin-top: 25px;
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
        }

        .switch-form p {
            color: #4a5568;
            font-size: 14px;
        }

        .switch-form a {
            color: #4361ee;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
        }

        .switch-form a:hover {
            color: #3f37c9;
            text-decoration: underline;
        }

        /* Password strength indicator */
        .password-strength {
            margin-top: 8px;
            height: 4px;
            background: #e2e8f0;
            border-radius: 2px;
            overflow: hidden;
        }

        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .strength-weak { background: #e53e3e; }
        .strength-medium { background: #d69e2e; }
        .strength-strong { background: #38a169; }

        /* Success/Error message styling */
        .form-message {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
        }

        .form-message.success {
            background: #f0fff4;
            color: #22543d;
            border: 1px solid #9ae6b4;
        }

        .form-message.error {
            background: #fff5f5;
            color: #742a2a;
            border: 1px solid #feb2b2;
        }
    </style>
    <script>
        // Password toggle functionality
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const toggleBtn = input.parentElement.querySelector('.password-toggle i');
            
            if (input.type === 'password') {
                input.type = 'text';
                toggleBtn.className = 'fas fa-eye-slash';
            } else {
                input.type = 'password';
                toggleBtn.className = 'fas fa-eye';
            }
        }

        // Modal functionality
        const authModal = document.getElementById('authModal');
        const getStartedBtn = document.getElementById('getStartedBtn');
        const reportItemBtn = document.getElementById('reportItemBtn');
        const browseItemsBtn = document.getElementById('browseItemsBtn');
        const authTabs = document.querySelectorAll('.auth-tab');
        const loginForm = document.getElementById('loginForm');
        const signupForm = document.getElementById('signupForm');
        const switchLinks = document.querySelectorAll('.switch-form a');
        
        // Open modal when clicking "Get Started"
        getStartedBtn.addEventListener('click', () => {
            authModal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        });
        
        // Other buttons also open the modal
        reportItemBtn.addEventListener('click', () => {
            authModal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        });
        
        browseItemsBtn.addEventListener('click', () => {
            authModal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        });
        
        // Close modal
        function closeModal() {
            authModal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        // Close modal when clicking outside
        window.addEventListener('click', (e) => {
            if (e.target === authModal) {
                closeModal();
            }
        });
        
        // Switch between login and signup tabs
        authTabs.forEach(tab => {
            tab.addEventListener('click', () => {
                // Update active tab
                authTabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                
                // Show corresponding form
                const tabName = tab.getAttribute('data-tab');
                if (tabName === 'login') {
                    loginForm.style.display = 'block';
                    signupForm.style.display = 'none';
                } else {
                    loginForm.style.display = 'none';
                    signupForm.style.display = 'block';
                }
            });
        });
        
        // Switch between forms using the links at the bottom
        switchLinks.forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const target = link.getAttribute('data-switch');
                
                // Update tabs
                authTabs.forEach(tab => {
                    tab.classList.remove('active');
                    if (tab.getAttribute('data-tab') === target) {
                        tab.classList.add('active');
                    }
                });
                
                // Show corresponding form
                if (target === 'login') {
                    loginForm.style.display = 'block';
                    signupForm.style.display = 'none';
                } else {
                    loginForm.style.display = 'none';
                    signupForm.style.display = 'block';
                }
            });
        });
        
        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
        
        // Animation on scroll
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate');
                }
            });
        }, {
            threshold: 0.1
        });
        
        document.querySelectorAll('.feature-card, .significance-card').forEach(card => {
            observer.observe(card);
        });

        // Function to reset the signup form
        function resetSignupForm() {
            const signupForm = document.getElementById('signupForm');
            if (signupForm) {
                signupForm.reset();
            }
        }
        
        // Handle login form submission
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = this.querySelector('.submit-btn');
            const formData = new FormData(this);
            
            // Add loading state
            submitBtn.disabled = true;
            submitBtn.classList.add('loading');
            submitBtn.textContent = 'Signing In...';
            
            // Clear previous errors
            clearFormErrors(this);
            
            fetch('authentication/signin.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showFeedback(data.message, 'public/menu.php');
                } else {
                    showFeedback(data.message, null);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showFeedback('An error occurred. Please try again.', null);
            })
            .finally(() => {
                // Reset button state
                submitBtn.disabled = false;
                submitBtn.classList.remove('loading');
                submitBtn.textContent = 'Log In';
            });
        });
        
        // Handle signup form submission
        document.getElementById('signupForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = this.querySelector('.submit-btn');
            const formData = new FormData(this);
            
            // Validate form
            if (!validateSignupForm(this)) {
                return;
            }
            
            // Add loading state
            submitBtn.disabled = true;
            submitBtn.classList.add('loading');
            submitBtn.textContent = 'Creating Account...';
            
            // Clear previous errors
            clearFormErrors(this);
            
            fetch('authentication/signup.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showFeedback(data.message, 'index.php');
                    resetSignupForm();
                } else {
                    showFeedback(data.message, null);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showFeedback('An error occurred. Please try again.', null);
            })
            .finally(() => {
                // Reset button state
                submitBtn.disabled = false;
                submitBtn.classList.remove('loading');
                submitBtn.textContent = 'Create Account';
            });
        });

        // Form validation functions
        function validateSignupForm(form) {
            let isValid = true;
            const inputs = form.querySelectorAll('input[required]');
            
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    showFieldError(input, 'This field is required');
                    isValid = false;
                } else {
                    clearFieldError(input);
                }
            });
            
            // Validate email
            const emailInput = form.querySelector('input[type="email"]');
            if (emailInput && emailInput.value) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(emailInput.value)) {
                    showFieldError(emailInput, 'Please enter a valid email address');
                    isValid = false;
                }
            }
            
            // Validate password
            const passwordInput = form.querySelector('input[name="signupPassword"]');
            const confirmInput = form.querySelector('input[name="signupConfirm"]');
            
            if (passwordInput && confirmInput) {
                if (passwordInput.value.length < 6) {
                    showFieldError(passwordInput, 'Password must be at least 6 characters long');
                    isValid = false;
                } else if (passwordInput.value !== confirmInput.value) {
                    showFieldError(confirmInput, 'Passwords do not match');
                    isValid = false;
                }
            }
            
            // Validate student ID format
            const studentIdInput = form.querySelector('input[name="studentId"]');
            if (studentIdInput && studentIdInput.value) {
                const studentIdRegex = /^[A-Z]{3}\d{2}-[A-Z]{2}-\d{5}$/;
                if (!studentIdRegex.test(studentIdInput.value)) {
                    showFieldError(studentIdInput, 'Please enter a valid Student ID (e.g., MBO22-IT-00001)');
                    isValid = false;
                }
            }
            
            return isValid;
        }

        function showFieldError(input, message) {
            input.classList.add('error');
            input.classList.remove('success');
            
            // Remove existing error message
            const existingError = input.parentNode.querySelector('.form-error');
            if (existingError) {
                existingError.remove();
            }
            
            // Add new error message
            const errorDiv = document.createElement('div');
            errorDiv.className = 'form-error show';
            errorDiv.textContent = message;
            input.parentNode.appendChild(errorDiv);
        }

        function clearFieldError(input) {
            input.classList.remove('error');
            input.classList.add('success');
            
            const errorDiv = input.parentNode.querySelector('.form-error');
            if (errorDiv) {
                errorDiv.remove();
            }
        }

        function clearFormErrors(form) {
            const inputs = form.querySelectorAll('input');
            inputs.forEach(input => {
                input.classList.remove('error', 'success');
            });
            
            const errors = form.querySelectorAll('.form-error');
            errors.forEach(error => error.remove());
        }

        // Real-time validation
        document.addEventListener('DOMContentLoaded', function() {
            const signupForm = document.getElementById('signupForm');
            if (signupForm) {
                const inputs = signupForm.querySelectorAll('input');
                
                inputs.forEach(input => {
                    input.addEventListener('blur', function() {
                        if (this.value.trim()) {
                            validateField(this);
                        }
                    });
                    
                    input.addEventListener('input', function() {
                        if (this.classList.contains('error')) {
                            validateField(this);
                        }
                    });
                });
            }
        });

        function validateField(input) {
            const value = input.value.trim();
            
            if (!value) {
                showFieldError(input, 'This field is required');
                return;
            }
            
            switch (input.type) {
                case 'email':
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(value)) {
                        showFieldError(input, 'Please enter a valid email address');
                        return;
                    }
                    break;
                    
                case 'password':
                    if (input.name === 'signupPassword') {
                        if (value.length < 6) {
                            showFieldError(input, 'Password must be at least 6 characters long');
                            return;
                        }
                    } else if (input.name === 'signupConfirm') {
                        const passwordInput = input.parentNode.parentNode.querySelector('input[name="signupPassword"]');
                        if (passwordInput && value !== passwordInput.value) {
                            showFieldError(input, 'Passwords do not match');
                            return;
                        }
                    }
                    break;
            }
            
            // Check student ID format
            if (input.name === 'studentId') {
                const studentIdRegex = /^[A-Z]{3}\d{2}-[A-Z]{2}-\d{5}$/;
                if (!studentIdRegex.test(value)) {
                    showFieldError(input, 'Please enter a valid Student ID (e.g., MBO22-IT-00001)');
                    return;
                }
            }
            
            clearFieldError(input);
        }

        function showFeedback(message, redirectUrl) {
            const modal = document.getElementById('feedbackModal');
            const msg = document.getElementById('feedbackMessage');
            modal.style.display = 'flex';
            
            // Check if this is a suspension message
            if (message.includes('suspended') || message.includes('SAS Office')) {
                msg.innerHTML = `
                    <div class="suspension-message">
                        <div class="suspension-title">Account Suspended</div>
                        <div class="suspension-text">Your account has been suspended due to violation of rules of the system.</div>
                        <div class="suspension-office">
                            <i class="fas fa-building me-2"></i>
                            Please come to the SAS Office to reactivate your account
                        </div>
                    </div>
                `;
            } else {
                msg.textContent = message;
            }
            
            function closeModalAndRedirect() {
                modal.style.display = 'none';
                if (redirectUrl) window.location.href = redirectUrl;
            }
            document.getElementById('closeFeedback').onclick = closeModalAndRedirect;
            document.getElementById('okFeedback').onclick = closeModalAndRedirect;
            modal.onclick = function(e) {
                if (e.target === modal) {
                    // do nothing
                }
            };
        }
    </script>
<?php
unset($_SESSION['signup_msg'], $_SESSION['signin_msg']);
?>
</body>
</html>