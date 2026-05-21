<?php
/*
 * Copyright (C) 2011 Texas Instruments Incorporated - http://www.ti.com/
 *
 * Redistribution and use in source and binary forms, with or without
 * modification, are permitted provided that the following conditions
 * are met:
 *
 *    Redistributions of source code must retain the above copyright
 *    notice, this list of conditions and the following disclaimer.
 *
 *    Redistributions in binary form must reproduce the above copyright
 *    notice, this list of conditions and the following disclaimer in the
 *    documentation and/or other materials provided with the
 *    distribution.
 *
 *    Neither the name of Texas Instruments Incorporated nor the names of
 *    its contributors may be used to endorse or promote products derived
 *    from this software without specific prior written permission.
 *
 *  THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS
 *  "AS IS" AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT
 *  LIMITED TO, THE IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS FOR
 *  A PARTICULAR PURPOSE ARE DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT
 *  OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT, INDIRECT, INCIDENTAL,
 *  SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING, BUT NOT
 *  LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE,
 *  DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY
 *  THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT
 *  (INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE
 *  OF THIS SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
 */

// 启动会话
session_start();

// 从配置文件读取密码，默认为 Root@123#
$password_config_file = __DIR__ . '/config/password.json';
$valid_password = 'Root@123#'; // 默认密码

if (file_exists($password_config_file)) {
    $password_config = json_decode(file_get_contents($password_config_file), true);
    if (isset($password_config['password']) && !empty($password_config['password'])) {
        $valid_password = $password_config['password'];
    }
}

// 简单的硬编码用户名（密码从配置文件读取）
$valid_username = "admin";

// 错误信息变量
$error_message = "";

// 检查是否已提交登录表单
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 获取用户输入
    $username = isset($_POST["username"]) ? trim($_POST["username"]) : "";
    $password = isset($_POST["password"]) ? trim($_POST["password"]) : "";
    
    // 验证用户名和密码
    if ($username === $valid_username && $password === $valid_password) {
        // 验证成功，设置会话变量
        $_SESSION["loggedin"] = true;
        $_SESSION["username"] = $username;
        
        // 重定向到主应用页面
        header("Location: main.php");
        exit;
    } else {
        // 验证失败，设置错误信息
        $error_message = "用户名或密码错误，请重试。";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>BL-IBOX自动驾驶交互控制器 - 登录</title>
    <meta http-equiv="X-UA-Compatible" content="IE=EDGE" />
    <meta charset="UTF-8">
    <link rel="stylesheet" type="text/css" href="css/fonts-min.css">
    <link rel="stylesheet" type="text/css" href="css/global.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            position: relative;
            overflow: hidden;
        }
        
        /* 水印效果 */
        body::before {
            content: "南京北路智控";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            font-size: 80px;
            color: rgba(0, 0, 0, 0.05);
            text-align: center;
            line-height: 100vh;
            transform: rotate(-15deg);
            z-index: 0;
            font-weight: bold;
            pointer-events: none;
        }
        
        .login-container {
            background-color: #fff;
            border-radius: 8px;
            padding: 30px;
            width: 400px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            position: relative;
            z-index: 1;
        }
        
        .login-title {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .login-title h2 {
            color: #0066cc;
            font-size: 20px;
            margin: 0 0 5px 0;
            font-weight: bold;
        }
        
        .login-title h3 {
            color: #0066cc;
            font-size: 18px;
            margin: 0;
            font-weight: normal;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-size: 14px;
        }
        
        .form-group input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #0066cc;
        }
        
        .login-button {
            width: 100%;
            padding: 12px;
            background-color: #0066cc;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
            font-weight: bold;
        }
        
        .login-button:hover {
            background-color: #0052a3;
        }
        
        .error-message {
            color: #f44336;
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
            background-color: #ffebee;
            border-radius: 4px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-title">
            <h2>BL-IBOX自动驾驶交互控制器</h2>
            <h2>WEB管理平台</h2>
        </div>
        
        <?php if (!empty($error_message)): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <form method="post" action="">
            <div class="form-group">
                <label for="username">用户名</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="form-group">
                <label for="password">密码</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="login-button">登录</button>
        </form>
    </div>
</body>
</html>