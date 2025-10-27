<?php 
session_start(); 
include 'connection/config.php';  

if ($_SERVER['REQUEST_METHOD'] == 'POST') {     
    $username = $_POST['username'] ?? '';     
    $password = $_POST['password'] ?? '';      

    if (empty($username) || empty($password)) {         
        $error = "Please enter both username and password!";     
    } else {                  
        $stmt = $conn->prepare("SELECT UserID, Username, FullName, PasswordHash, Role, Status FROM users WHERE Username = ?");         
        $stmt->bind_param("s", $username);         
        $stmt->execute();         
        $result = $stmt->get_result();         
        $user = $result->fetch_assoc();          

        if ($user && $user['Status'] == 'Active') {
            // التحقق من نوع التشفير
            $password_valid = false;
            
            // إذا كانت كلمة المرور تبدأ بـ $2y$ فهي مُشفرة بـ password_hash
            if (substr($user['PasswordHash'], 0, 3) === '$2y') {
                $password_valid = password_verify($password, $user['PasswordHash']);
            } else {
                // إذا لم تبدأ بـ $2y$ فهي مُشفرة بـ SHA256 (النظام القديم)
                $password_valid = ($user['PasswordHash'] === hash('sha256', $password));
            }
            
            if ($password_valid) {                         
                $_SESSION['UserID'] = $user['UserID'];             
                $_SESSION['Username'] = $user['Username'];             
                $_SESSION['FullName'] = $user['FullName'];             
                $_SESSION['Role'] = $user['Role'];
                               
                if ($_SESSION['Role'] === 'Admin') {                 
                    header("Location: admin_dashboard.php");                 
                    exit();             
                } else {                 
                    header("Location: employee_dashboard.php");                 
                    exit();             
                }
            } else {
                $error = "Invalid username or password!";
            }         
        } else {             
            $error = "Invalid username or password!";         
        }     
    } 
} 
?>  

<!DOCTYPE html> 
<html lang="en"> 
<head> 
    <meta charset="UTF-8"> 
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Blue Heaven Travel</title> 
    <style> 
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="%23ffffff" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="%23ffffff" opacity="0.1"/><circle cx="50" cy="10" r="1" fill="%23ffffff" opacity="0.1"/><circle cx="10" cy="90" r="1" fill="%23ffffff" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            animation: float 20s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        
        .login-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 50px 40px;
            border-radius: 24px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
            width: 100%;
            max-width: 450px;
            position: relative;
            animation: slideUp 0.8s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .company-logo {
            width: 150px;
            height: 150px;
            margin: 0 auto 20px;
            position: relative;
            animation: pulse 3s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        .logo-image {
            width: 100%;
            height: 100%;
            object-fit: contain;
            filter: drop-shadow(0 10px 30px rgba(33, 150, 243, 0.3));
        }
        
        .login-title {
            color: #333;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
            background: linear-gradient(135deg, #2196F3, #1976D2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .login-subtitle {
            color: #666;
            font-size: 16px;
            font-weight: 400;
            margin-bottom: 10px;
        }
        
        .company-name {
            font-size: 24px;
            font-weight: 700;
            background: linear-gradient(135deg, #2196F3, #1976D2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .form-group {
            margin-bottom: 25px;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-group input {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 16px;
            background: #f8f9fa;
            transition: all 0.3s ease;
            outline: none;
        }
        
        .form-group input:focus {
            border-color: #2196F3;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(33, 150, 243, 0.1);
            transform: translateY(-2px);
        }
        
        .form-group input::placeholder {
            color: #aaa;
        }
        
        .login-btn {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
        }
        
        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(33, 150, 243, 0.4);
        }
        
        .login-btn:active {
            transform: translateY(0);
        }
        
        .login-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s;
        }
        
        .login-btn:hover::before {
            left: 100%;
        }
        
        .error-message {
            background: linear-gradient(135deg, #ff6b6b, #ee5a24);
            color: white;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-weight: 500;
            text-align: center;
            box-shadow: 0 8px 25px rgba(255, 107, 107, 0.3);
            animation: shake 0.5s ease-in-out;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        /* للشاشات الصغيرة */
        @media (max-width: 480px) {
            .login-container {
                margin: 20px;
                padding: 30px 25px;
            }
            
            .company-logo {
                width: 120px;
                height: 120px;
            }
            
            .logo-image {
                width: 100px;
                height: 100px;
            }
            
            .login-title {
                font-size: 24px;
            }
            
            .company-name {
                font-size: 20px;
            }
            
            .form-group input {
                padding: 14px 16px;
            }
            
            .login-btn {
                padding: 16px;
            }
        }
        
        /* تأثيرات إضافية */
        .floating-shapes {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: -1;
        }
        
        .shape {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float-shapes 15s infinite linear;
        }
        
        .shape:nth-child(1) {
            width: 80px;
            height: 80px;
            left: 10%;
            animation-delay: 0s;
        }
        
        .shape:nth-child(2) {
            width: 120px;
            height: 120px;
            left: 80%;
            animation-delay: 5s;
        }
        
        .shape:nth-child(3) {
            width: 60px;
            height: 60px;
            left: 50%;
            animation-delay: 10s;
        }
        
        @keyframes float-shapes {
            0% {
                transform: translateY(100vh) rotate(0deg);
                opacity: 0;
            }
            10% {
                opacity: 1;
            }
            90% {
                opacity: 1;
            }
            100% {
                transform: translateY(-100px) rotate(360deg);
                opacity: 0;
            }
        }
    </style> 
</head> 
<body> 
    <div class="floating-shapes">
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
    </div>
    
    <div class="login-container">     
        <div class="login-header">
            <div class="company-logo">
                <img src="image/logo.png" alt="Blue Heaven Travel Logo" class="logo-image">
            </div>
            <h1 class="login-title">Welcome </h1>
            <p class="login-subtitle">Please sign in to your account</p>
            <div class="company-name">Blue Heaven Travel</div>
        </div>
        
        <?php if(!empty($error)): ?>
            <div class="error-message">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="post" action="">         
            <div class="form-group">
                <label for="username">Username</label>         
                <input type="text" id="username" name="username" placeholder="Enter your username" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>         
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>
            
            <button type="submit" class="login-btn">
                Sign In
            </button>     
        </form> 
    </div> 
</body> 
</html>