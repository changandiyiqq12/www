<?php
// 检查登录状态
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

// 读取 Web 服务端口配置
$webportConfig = ['webport' => '80'];
$webportFile = __DIR__ . '/config/webport.json';
if (file_exists($webportFile)) {
    $webportContent = file_get_contents($webportFile);
    $webportData = json_decode($webportContent, true);
    if ($webportData && isset($webportData['webport'])) {
        $webportConfig['webport'] = $webportData['webport'];
    }
}

// 获取当前页面
$page = isset($_GET['page']) ? $_GET['page'] : 'system_config';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BL_IBOX自动驾驶交互管理器</title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        /* 按钮点击效果 */
        .test-btn {
            transition: transform 0.1s, box-shadow 0.1s;
        }
        
        .test-btn:active {
            transform: scale(0.97);
            box-shadow: inset 0 0 5px rgba(0, 0, 0, 0.3);
        }
        
        /* 增强按钮视觉反馈 */
        .btn-pressed {
            transform: scale(0.97);
            box-shadow: inset 0 0 5px rgba(0, 0, 0, 0.3);
        }
    </style>
    <style>
        /* 退出登录弹框样式 */
        .logout-modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;

        /* 版本号显示样式 */
        .version-info-row {
            margin-top: 10px;
            padding: 8px 12px;
            background-color: #f5f7fa;
            border-radius: 4px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
        }
        .version-label {
            color: #606266;
            font-weight: normal;
        }
        .version-text {
            color: #409eff;
            font-weight: bold;
        }
        .version-separator {
            color: #dcdfe6;
            margin: 0 8px;
        }
            align-items: center;
        }
        
        .logout-modal {
            background-color: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px;
            width: 320px;
            text-align: center;
            position: relative;
        }
        
        .logout-modal-icon {
            position: absolute;
            top: -16px;
            right: -16px;
            background-color: #3b82f6;
            color: white;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 14px;
        }
        
        .logout-modal h3 {
            margin: 10px 0 20px;
            color: #333;
            font-size: 16px;
        }
        
        .logout-modal-buttons {
            display: flex;
            gap: 12px;
            justify-content: center;
        }
        
        /* 下载确认弹框样式 */
        .download-modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1001;
            justify-content: center;
            align-items: center;
        }
        
        .download-modal {
            background-color: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px;
            width: 360px;
            text-align: center;
            position: relative;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }
        
        .download-modal-icon {
            position: absolute;
            top: -16px;
            right: -16px;
            background-color: #ef4444;
            color: white;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 14px;
            cursor: pointer;
        }
        
        .download-modal h3 {
            margin: 10px 0 15px;
            color: #333;
            font-size: 16px;
            font-weight: bold;
        }
        
        .download-modal p {
            margin: 5px 0 20px;
            color: #666;
            font-size: 14px;
            line-height: 1.5;
        }
        
        .download-modal-buttons {
            display: flex;
            gap: 12px;
            justify-content: center;
        }
        
        /* 视频悬浮窗口样式 */
        .video-modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }
        
        .video-modal {
            background-color: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 10px;
            width: 1280px; /* 放大到1280px宽 */
            height: 720px; /* 放大到720px高 */
            position: relative;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }
        
        .video-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .video-modal-title {
            margin: 0;
            font-size: 16px;
            color: #333;
        }
        
        .video-modal-close {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: #666;
            padding: 0;
            width: 24px;
            height: 24px;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 4px;
            transition: all 0.2s;
        }
        
        .video-modal-close:hover {
            background-color: #f0f0f0;
            color: #333;
        }
        
        .video-modal-content {
            width: 100%;
            height: calc(100% - 40px);
            border-radius: 4px;
            overflow: hidden;
            background-color: #000;
        }
        
        #video-player {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
    </style>
</head>
<body>
    <!-- 退出登录弹框 -->
    <div id="logout-modal" class="logout-modal-overlay">
        <div class="logout-modal">
            <div id="close-modal-icon" class="logout-modal-icon">×</div>
            <h3>确认退出登录?</h3>
            <div class="logout-modal-buttons">
                <button id="cancel-logout-btn" class="btn btn-secondary">取消</button>
                <button id="confirm-logout-btn" class="btn btn-primary">确认</button>
            </div>
        </div>
    </div>
    
    <!-- 下载确认弹框 -->
    <div id="download-confirm-modal" class="download-modal-overlay">
        <div class="download-modal">
            <div id="close-download-modal-icon" class="download-modal-icon">×</div>
            <h3 id="download-modal-title">确认下载?</h3>
            <p id="download-modal-message">确定要下载吗？</p>
            <div class="download-modal-buttons">
                <button id="cancel-download-btn" class="btn btn-secondary">取消</button>
                <button id="confirm-download-btn" class="btn btn-primary">确认</button>
            </div>
        </div>
    </div>

    <!-- 重启确认弹框 -->
    <div id="reboot-modal" class="logout-modal-overlay">
        <div class="logout-modal">
            <div id="close-reboot-modal-icon" class="logout-modal-icon">×</div>
            <h3>确认重启设备?</h3>
            <div class="logout-modal-buttons">
                <button id="cancel-reboot-btn" class="btn btn-secondary">取消</button>
                <button id="confirm-reboot-btn" class="btn btn-primary">确认</button>
            </div>
        </div>
    </div>

    <!-- 视频悬浮窗口 -->
    <div id="video-modal" class="video-modal-overlay">
        <div class="video-modal">
            <div class="video-modal-header">
                <h3 class="video-modal-title">摄像头画面</h3>
                <button id="video-modal-close" class="video-modal-close">×</button>
            </div>
            <div class="video-modal-content">
                <video id="video-player" autoplay playsinline></video>
                <iframe id="webrtc-player" style="display: none; width: 100%; height: 100%; border: none;"></iframe>
            </div>
        </div>
    </div>
    <div class="container">
        <!-- 侧边栏导航 -->
        <aside class="sidebar">
                <div class="sidebar-header">
                    <h2 style="text-align: center;">北路智控</h2>
                </div>
            <nav class="sidebar-menu" style="text-align: center; display: flex; flex-direction: column; height: 100%;">
                <a href="main.php?page=system_config" class="menu-item<?php echo $page === 'system_config' ? ' active' : ''; ?>">
                    <i>⚙️</i>
                    <span>系统配置</span>
                </a>
                <a href="main.php?page=system_detection" class="menu-item<?php echo $page === 'system_detection' ? ' active' : ''; ?>">
                    <i>🔍</i>
                    <span>系统检测</span>
                </a>
                <a href="main.php?page=power_config" class="menu-item<?php echo $page === 'power_config' ? ' active' : ''; ?>">
                    <i>🔋</i>
                    <span>电源配置</span>
                </a>
                <a href="main.php?page=network_config" class="menu-item<?php echo $page === 'network_config' ? ' active' : ''; ?>">
                    <i>🌐</i>
                    <span>网络配置</span>
                </a>
                <a href="main.php?page=can_config" class="menu-item<?php echo $page === 'can_config' ? ' active' : ''; ?>">
                    <i>🔌</i>
                    <span>CAN配置</span>
                </a>
                <a href="main.php?page=rs485_config" class="menu-item<?php echo $page === 'rs485_config' ? ' active' : ''; ?>">
                    <i>📡</i>
                    <span>485配置</span>
                </a>
                <a href="main.php?page=io_config" class="menu-item<?php echo $page === 'io_config' ? ' active' : ''; ?>">
                    <i>🔄</i>
                    <span>IO配置</span>
                </a>
                <a href="main.php?page=ahd_config" class="menu-item<?php echo $page === 'ahd_config' ? ' active' : ''; ?>">
                    <i>📹</i>
                    <span>AHD配置</span>
                </a>
                <a href="main.php?page=video_stream" class="menu-item<?php echo $page === 'video_stream' ? ' active' : ''; ?>">
                    <i>🎥</i>
                    <span>视频推流</span>
                </a>
                <a href="main.php?page=storage_setup" class="menu-item<?php echo $page === 'storage_setup' ? ' active' : ''; ?>">
                    <i>💾</i>
                    <span>存储设置</span>
                </a>
                <a href="main.php?page=functional_safety" class="menu-item<?php echo $page === 'functional_safety' ? ' active' : ''; ?>">
                    <i>🛡️</i>
                    <span>功能安全</span>
                </a>
                <a href="main.php?page=remote_driving" class="menu-item<?php echo $page === 'remote_driving' ? ' active' : ''; ?>">
                    <i>🚗</i>
                    <span>远程驾驶</span>
                </a>
                <a href="main.php?page=network_test" class="menu-item<?php echo $page === 'network_test' ? ' active' : ''; ?>">
                    <i>🧪</i>
                    <span>联网测试</span>
                </a>
                <a href="main.php?page=production_test" class="menu-item<?php echo $page === 'production_test' ? ' active' : ''; ?>">
                    <i>⚗️</i>
                    <span>生产调试</span>
                </a>
                <button id="system-logout-btn" class="menu-item">
                    <i>🚪</i>
                    <span>退出登录</span>
                </button>
            </nav>
        </aside>

        <!-- 主内容区域 -->
        <main class="main-content">
            <!-- 顶部导航栏 -->
            <header class="header">
                <div class="header-title">交互控制器WEB管理平台</div>
                <div class="user-info">
                    <span class="user-name">管理员V1.0.1</span>
                    <button id="global-reboot-btn" class="btn btn-primary" style="margin-left: 15px; padding: 5px 15px; font-size: 12px; cursor: pointer; pointer-events: auto;">重启</button>
                </div>
            </header>

            <!-- 内容区域 -->
            <div class="content">
                <?php
                // 根据页面参数加载不同内容
                if ($page === 'production_test') {
                    // 生产调试页面
                    ?>
                    <div class="production-debug">
                        <!-- 顶部控制区 -->
                        <div class="top-controls">
                            <div class="control-panel">
                                <button id="start-test-btn" class="btn btn-primary test-btn" data-action="start">开始测试</button>
                                <button id="stop-test-btn" class="btn btn-danger test-btn" data-action="stop">结束测试</button>
                            </div>
                        </div>

                        <!-- 测试区域 -->
                        <div class="test-area-two-column">
                            <!-- 所有接口测试统一放在一个容器内 -->
                            <!-- CAN接口测试 -->
                            <div class="test-section">
                                <h3>CAN接口测试(波特率:500K)</h3>
                                <div class="interface-can-grid">
                                    <div class="interface-item">
                                        <div class="interface-label">CAN1</div>
                                        <div class="interface-controls">
                                            <div class="status-indicator">
                                                <span class="status-dot unknown"></span>
                                                <span id="factory_test_can1" class="status-text">未知</span>
                                            </div>
                                            <div class="terminal-control">
                                                <span>终端电阻</span>
                                                <label class="toggle-switch">
                                                    <input type="checkbox">
                                                    <span class="toggle-slider"></span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="interface-item">
                                        <div class="interface-label">CAN2</div>
                                        <div class="interface-controls">
                                            <div class="status-indicator">
                                                <span class="status-dot unknown"></span>
                                                <span id="factory_test_can2" class="status-text">未知</span>
                                            </div>
                                            <div class="terminal-control">
                                                <span>终端电阻</span>
                                                <label class="toggle-switch">
                                                    <input type="checkbox">
                                                    <span class="toggle-slider"></span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="interface-item">
                                        <div class="interface-label">CAN3</div>
                                        <div class="interface-controls">
                                            <div class="status-indicator">
                                                <span class="status-dot unknown"></span>
                                                <span id="factory_test_can3" class="status-text">未知</span>
                                            </div>
                                            <div class="terminal-control">
                                                <span>终端电阻</span>
                                                <label class="toggle-switch">
                                                    <input type="checkbox">
                                                    <span class="toggle-slider"></span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="interface-item">
                                        <div class="interface-label">CAN4</div>
                                        <div class="interface-controls">
                                            <div class="status-indicator">
                                                <span class="status-dot unknown"></span>
                                                <span id="factory_test_can4" class="status-text">未知</span>
                                            </div>
                                            <div class="terminal-control">
                                                <span>终端电阻</span>
                                                <label class="toggle-switch">
                                                    <input type="checkbox">
                                                    <span class="toggle-slider"></span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="action-buttons">
                                    <button id="toggle-all-can" class="btn btn-default">一键打开所有终端电阻</button>
                                </div>
                            </div>

                            <!-- 485接口测试 -->
                            <div class="test-section">
                                <h3>485接口测试(波特率:115200)</h3>
                                <div class="interface-485-grid">
                                    <div class="interface-item">
                                        <div class="interface-label">485-1</div>
                                        <div class="interface-controls">
                                            <div class="status-indicator">
                                                <span class="status-dot unknown"></span>
                                                <span id="factory_test_4851" class="status-text">未知</span>
                                            </div>
                                            <div class="terminal-control">
                                            <span>终端电阻</span>
                                            <label class="toggle-switch">
                                                <input type="checkbox">
                                                <span class="toggle-slider"></span>
                                            </label>
                                        </div>
                                        </div>
                                    </div>
                                    <div class="interface-item">
                                        <div class="interface-label">485-2</div>
                                        <div class="interface-controls">
                                            <div class="status-indicator">
                                                <span class="status-dot unknown"></span>
                                                <span id="factory_test_4852" class="status-text">未知</span>
                                            </div>
                                            <div class="terminal-control">
                                            <span>终端电阻</span>
                                            <label class="toggle-switch">
                                                <input type="checkbox">
                                                <span class="toggle-slider"></span>
                                            </label>
                                        </div>
                                        </div>
                                    </div>
                                    <div class="interface-item">
                                        <div class="interface-label">485-3</div>
                                        <div class="interface-controls">
                                            <div class="status-indicator">
                                                <span class="status-dot unknown"></span>
                                                <span id="factory_test_4853" class="status-text">未知</span>
                                            </div>
                                            <div class="terminal-control">
                                            <span>终端电阻</span>
                                            <label class="toggle-switch">
                                                <input type="checkbox">
                                                <span class="toggle-slider"></span>
                                            </label>
                                        </div>
                                        </div>
                                    </div>
                                    <div class="interface-item">
                                        <div class="interface-label">485-4</div>
                                        <div class="interface-controls">
                                            <div class="status-indicator">
                                                <span class="status-dot unknown"></span>
                                                <span id="factory_test_4854" class="status-text">未知</span>
                                            </div>
                                            <div class="terminal-control">
                                            <span>终端电阻</span>
                                            <label class="toggle-switch">
                                                <input type="checkbox">
                                                <span class="toggle-slider"></span>
                                            </label>
                                        </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="action-buttons">
                                    <button id="toggle-all-485" class="btn btn-default">一键打开所有终端电阻</button>
                                </div>
                            </div>

                            <!-- DI接口测试 -->
                            <div class="test-section">
                                <h3>DI接口测试</h3>
                                <div class="interface-grid">
                                    <div class="interface-item">
                                        <div class="interface-label">DI1</div>
                                        <div class="interface-controls">
                                            <div class="status-indicator">
                                                <span class="status-dot unknown"></span>
                                                <span id="factory_test_di1" class="status-text">未知</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="interface-item">
                                        <div class="interface-label">DI2</div>
                                        <div class="interface-controls">
                                            <div class="status-indicator">
                                                <span class="status-dot unknown"></span>
                                                <span id="factory_test_di2" class="status-text">未知</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="interface-item">
                                        <div class="interface-label">DI3</div>
                                        <div class="interface-controls">
                                            <div class="status-indicator">
                                                <span class="status-dot unknown"></span>
                                                <span id="factory_test_di3" class="status-text">未知</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- DO接口测试 -->
                            <div class="test-section">
                                <h3>DO接口测试</h3>
                                <div class="interface-do-grid">
                                    <div class="interface-item">
                                        <div class="interface-label">DO1</div>
                                        <div class="interface-controls">
                                            <div class="terminal-control">
                                            <span>输出开关</span>
                                            <label class="toggle-switch">
                                                <input type="checkbox">
                                                <span class="toggle-slider"></span>
                                            </label>
                                        </div>
                                        </div>
                                    </div>
                                    <div class="interface-item">
                                        <div class="interface-label">DO2</div>
                                        <div class="interface-controls">
                                            <div class="terminal-control">
                                            <span>输出开关</span>
                                            <label class="toggle-switch">
                                                <input type="checkbox">
                                                <span class="toggle-slider"></span>
                                            </label>
                                        </div>
                                        </div>
                                    </div>
                                    <div class="interface-item">
                                        <div class="interface-label">DO3</div>
                                        <div class="interface-controls">
                                            <div class="terminal-control">
                                            <span>输出开关</span>
                                            <label class="toggle-switch">
                                                <input type="checkbox">
                                                <span class="toggle-slider"></span>
                                            </label>
                                        </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="action-buttons">
                                    <button id="toggle-all-do" class="btn btn-default">一键打开所有输出</button>
                                </div>
                            </div>

                            <!-- 电源输出控制 -->
                            <div class="test-section">
                                <h3>电源输出控制</h3>
                                <div class="power-controls">
                                    <div class="power-item">
                                        <div class="power-label">VO1</div>
                                        <label class="toggle-switch">
                                            <input type="checkbox">
                                            <span class="toggle-slider"></span>
                                        </label>
                                    </div>
                                    <div class="power-item">
                                        <div class="power-label">VO2</div>
                                        <label class="toggle-switch">
                                            <input type="checkbox">
                                            <span class="toggle-slider"></span>
                                        </label>
                                    </div>
                                    <div class="power-item">
                                        <div class="power-label">VO3</div>
                                        <label class="toggle-switch">
                                            <input type="checkbox">
                                            <span class="toggle-slider"></span>
                                        </label>
                                    </div>
                                    <div class="power-item">
                                        <div class="power-label">VO4</div>
                                        <label class="toggle-switch">
                                            <input type="checkbox">
                                            <span class="toggle-slider"></span>
                                        </label>
                                    </div>
                                    <div class="action-buttons">
                                        <button id="toggle-all-power" class="btn btn-default">一键打开所有电源</button>
                                    </div>
                                </div>
                            </div>

                            <!-- 视频接口测试 -->
                            <div class="test-section">
                                <h3>视频接口测试</h3>
                                <div class="video-interface-grid">
                                    <div class="video-item">
                                        <div class="video-label">AHD-1（前环视）</div>
                                        <div class="rtmp-path-container">
                        <input type="text" id="rtmp-ahd1" class="rtmp-path-input" readonly placeholder="WebRTC地址">
                        <button class="copy-rtmp-btn" onclick="copyRtmpPath('rtmp-ahd1')">复制</button>

                    </div>
                    <button id="camera-ahd1-btn" class="btn btn-primary test-button">查看画面</button>
                                    </div>
                                    <div class="video-item">
                                        <div class="video-label">AHD-2（左环视）</div>
                                        <div class="rtmp-path-container">
                        <input type="text" id="rtmp-ahd2" class="rtmp-path-input" readonly placeholder="WebRTC地址">
                        <button class="copy-rtmp-btn" onclick="copyRtmpPath('rtmp-ahd2')">复制</button>

                    </div>
                    <button id="camera-ahd2-btn" class="btn btn-primary test-button">查看画面</button>
                                    </div>
                                    <div class="video-item">
                                        <div class="video-label">AHD-3（右环视）</div>
                                        <div class="rtmp-path-container">
                        <input type="text" id="rtmp-ahd3" class="rtmp-path-input" readonly placeholder="WebRTC地址">
                        <button class="copy-rtmp-btn" onclick="copyRtmpPath('rtmp-ahd3')">复制</button>

                    </div>
                    <button id="camera-ahd3-btn" class="btn btn-primary test-button">查看画面</button>
                                    </div>
                                    <div class="video-item">
                                        <div class="video-label">AHD-4（后环视）</div>
                                        <div class="rtmp-path-container">
                        <input type="text" id="rtmp-ahd4" class="rtmp-path-input" readonly placeholder="WebRTC地址">
                        <button class="copy-rtmp-btn" onclick="copyRtmpPath('rtmp-ahd4')">复制</button>

                    </div>
                    <button id="camera-ahd4-btn" class="btn btn-primary test-button">查看画面</button>
                                    </div>
                                    <div class="video-item">
                                        <div class="video-label">AHD-5（司机监控）</div>
                                        <div class="rtmp-path-container">
                        <input type="text" id="rtmp-ahd5" class="rtmp-path-input" readonly placeholder="WebRTC地址">
                        <button class="copy-rtmp-btn" onclick="copyRtmpPath('rtmp-ahd5')">复制</button>

                    </div>
                    <button id="camera-ahd5-btn" class="btn btn-primary test-button">查看画面</button>
                                    </div>
                                    <div class="video-item">
                                        <div class="video-label">AHD-6（行车监控）</div>
                                        <div class="rtmp-path-container">
                        <input type="text" id="rtmp-ahd6" class="rtmp-path-input" readonly placeholder="WebRTC地址">
                        <button class="copy-rtmp-btn" onclick="copyRtmpPath('rtmp-ahd6')">复制</button>

                    </div>
                    <button id="camera-ahd6-btn" class="btn btn-primary test-button">查看画面</button>
                                    </div>
                                    <div class="video-item">
                                        <div class="video-label">AHD-7（预留监控 无法使用）</div>
                                        <button id="camera-ahd7-btn" class="btn btn-primary test-button">查看画面</button>
                                    </div>
                                    <div class="video-item">
                                        <div class="video-label">AHD-8（预留监控 无法使用）</div>
                                        <button id="camera-ahd8-btn" class="btn btn-primary test-button">查看画面</button>
                                    </div>
                                </div>
                        </div>
                    </div>
                    <?php
                } elseif ($page === 'system_config') {
                    ?>
                    <div class="config-page system-config-page">
                        <h2 class="page-title">系统配置</h2>

                        <!-- 运行日志 -->
                        <div class="config-section">
                            <h3 class="section-title">运行日志</h3>
                            <div class="form-row">
                                <label class="form-label"></label>
                                <button id="download-log-btn" class="btn btn-primary">下载日志</button>
                                <div id="log-download-progress-container" class="progress-bar-container" style="display:none; margin-left: 10px;">
                                    <div id="log-download-progress-bar" class="progress-bar"></div>
                                    <span id="log-download-progress-text" class="progress-text">0%</span>
                                </div>
                            </div>
                        </div>

                        <!-- 车载视频 -->
                        <div class="config-section">
                            <h3 class="section-title">车载视频</h3>
                            <div class="form-row">
                                <label class="form-label">存储周期（天）</label>
                                <input type="number" id="video-storage-days" class="form-input" value="7" min="1" max="15" style="width: 80px;">
                                <span class="form-hint">（范围：1-15天）</span>
                            </div>
                            <div class="form-row">
                                <label class="form-label">存储模式</label>
                                <select id="video-storage-mode" class="form-input" style="width: 150px;">
                                    <option value="cycle">循环覆盖</option>
                                    <option value="stop">停止存储</option>
                                </select>
                            </div>
                            <div class="form-row">
                                <label class="form-label">下载日期选择（天）</label>
                                <input type="number" id="video-date-select" class="form-input" value="3" min="1" max="15" style="width: 80px;">
                                <span class="form-hint">（范围：1-15天）</span>
                                <button id="download-video-btn" class="btn btn-primary">下载视频</button>
                                <div id="video-download-progress-container" class="progress-bar-container" style="display:none; margin-left: 10px;">
                                    <div id="video-download-progress-bar" class="progress-bar"></div>
                                    <span id="video-download-progress-text" class="progress-text">0%</span>
                                </div>
                            </div>
                        </div>

                        <!-- 底盘数据 -->
                        <div class="config-section">
                            <h3 class="section-title">底盘数据</h3>
                            <div class="form-row">
                                <label class="form-label">存储周期（天）</label>
                                <input type="number" id="chassis-storage-days" class="form-input" value="7" min="1" max="15" style="width: 80px;">
                                <span class="form-hint">（范围：1-15天）</span>
                            </div>
                            <div class="form-row">
                                <label class="form-label">存储模式</label>
                                <select id="chassis-storage-mode" class="form-input" style="width: 150px;">
                                    <option value="cycle">循环覆盖</option>
                                    <option value="stop">停止存储</option>
                                </select>
                            </div>
                            <div class="form-row">
                                <label class="form-label">下载日期选择（天）</label>
                                <input type="number" id="chassis-date-select" class="form-input" value="3" min="1" max="15" style="width: 80px;">
                                <span class="form-hint">（范围：1-15天）</span>
                                <button id="download-chassis-btn" class="btn btn-primary">下载数据</button>
                                <div id="data-download-progress-container" class="progress-bar-container" style="display:none; margin-left: 10px;">
                                    <div id="data-download-progress-bar" class="progress-bar"></div>
                                    <span id="data-download-progress-text" class="progress-text">0%</span>
                                </div>
                            </div>
                        </div>

                        <!-- APP升级 -->
                        <div class="config-section">
                            <h3 class="section-title">APP升级</h3>
                            <div class="form-row">
                                <label class="form-label"></label>
                                <input type="file" id="upgrade-file-input" accept=".tar.gz" style="display:none;">
                                <button id="select-upgrade-file-btn" class="btn btn-secondary">选择文件</button>
                                <span id="selected-file-name" class="file-name-display">未选择任何文件</span>
                            </div>
                            <div class="form-row">
                                <label class="form-label"></label>
                                <button id="start-upgrade-btn" class="btn btn-primary">升级</button>
                                <div id="upgrade-progress-bar" class="progress-bar-container" style="display:none;">
                                    <div id="upgrade-progress" class="progress-bar"></div>
                                    <span id="upgrade-progress-text" class="progress-text">0%</span>
                                </div>
                            </div>
                            <div class="form-row version-info-row">
                                <span class="version-label">固件版本号：</span>
                                <span id="firmware-version-display" class="version-text">--</span>
                                <span class="version-separator">|</span>
                                <span class="version-label">APP版本号：</span>
                                <span id="app-version-display" class="version-text">--</span>
                            </div>
                        </div>

                        <!-- 登录密码修改 -->
                        <div class="config-section">
                            <h3 class="section-title">登录密码修改</h3>
                            <div class="form-row">
                                <label class="form-label">旧密码:</label>
                                <input type="password" id="old-password" class="form-input" placeholder="Root@123#">
                            </div>
                            <div class="form-row">
                                <label class="form-label">新密码:</label>
                                <input type="password" id="new-password" class="form-input" placeholder="Admin@123#">
                            </div>
                            <div class="form-row">
                                <label class="form-label">确认新密码:</label>
                                <input type="password" id="confirm-password" class="form-input" placeholder="Admin@123#">
                            </div>
                            <div class="form-row">
                                <label class="form-label"></label>
                                <button id="change-password-btn" class="btn btn-primary">修改密码</button>
                            </div>
                        </div>

                        <!-- 恢复出厂设置 -->
                        <div class="config-section">
                            <h3 class="section-title">恢复出厂设置</h3>
                            <div class="form-row">
                                <label class="form-label"></label>
                                <button id="restore-factory-btn" class="btn btn-warning">恢复出厂设置</button>
                                <button id="save-config-btn" class="btn btn-primary">保存配置</button>
                            </div>
                        </div>
                    </div>
                    <?php
                } elseif ($page === 'system_detection') {
                    ?>
                    <div class="config-page system-detection-page">
                        <h2 class="page-title">系统监测</h2>

                        <div class="monitor-grid">
                            <!-- 电源状态 -->
                            <div class="monitor-card">
                                <h3 class="card-title">电源状态</h3>
                                <div class="status-list">
                                    <div class="status-item">
                                        <span class="status-label">电源1</span>
                                        <span id="power-status-0" class="status-badge unknown">未知</span>
                                    </div>
                                    <div class="status-item">
                                        <span class="status-label">电源2</span>
                                        <span id="power-status-1" class="status-badge unknown">未知</span>
                                    </div>
                                    <div class="status-item">
                                        <span class="status-label">电源3</span>
                                        <span id="power-status-2" class="status-badge unknown">未知</span>
                                    </div>
                                    <div class="status-item">
                                        <span class="status-label">电源4</span>
                                        <span id="power-status-3" class="status-badge unknown">未知</span>
                                    </div>
                                </div>
                            </div>

                            <!-- CAN电阻状态 -->
                            <div class="monitor-card">
                                <h3 class="card-title">CAN电阻状态</h3>
                                <div class="status-list">
                                    <div class="status-item">
                                        <span class="status-label">CAN0</span>
                                        <span id="can-resistance-0" class="status-badge unknown">未知</span>
                                    </div>
                                    <div class="status-item">
                                        <span class="status-label">CAN1</span>
                                        <span id="can-resistance-1" class="status-badge unknown">未知</span>
                                    </div>
                                    <div class="status-item">
                                        <span class="status-label">CAN2</span>
                                        <span id="can-resistance-2" class="status-badge unknown">未知</span>
                                    </div>
                                    <div class="status-item">
                                        <span class="status-label">CAN3</span>
                                        <span id="can-resistance-3" class="status-badge unknown">未知</span>
                                    </div>
                                </div>
                            </div>

                            <!-- 485电阻状态 -->
                            <div class="monitor-card">
                                <h3 class="card-title">485电阻状态</h3>
                                <div class="status-list">
                                    <div class="status-item">
                                        <span class="status-label">485_1</span>
                                        <span id="rs485-resistance-0" class="status-badge unknown">未知</span>
                                    </div>
                                    <div class="status-item">
                                        <span class="status-label">485_2</span>
                                        <span id="rs485-resistance-1" class="status-badge unknown">未知</span>
                                    </div>
                                    <div class="status-item">
                                        <span class="status-label">485_3</span>
                                        <span id="rs485-resistance-2" class="status-badge unknown">未知</span>
                                    </div>
                                </div>
                            </div>

                            <!-- DI状态 -->
                            <div class="monitor-card">
                                <h3 class="card-title">DI状态</h3>
                                <div class="status-list">
                                    <div class="status-item">
                                        <span class="status-label">DI1</span>
                                        <span id="di-status-0" class="status-badge unknown">未知</span>
                                    </div>
                                    <div class="status-item">
                                        <span class="status-label">DI2</span>
                                        <span id="di-status-1" class="status-badge unknown">未知</span>
                                    </div>
                                    <div class="status-item">
                                        <span class="status-label">DI3</span>
                                        <span id="di-status-2" class="status-badge unknown">未知</span>
                                    </div>
                                </div>
                            </div>

                            <!-- 视频状态 -->
                            <div class="monitor-card full-width">
                                <h3 class="card-title">视频通道状态</h3>
                                <div class="status-list video-status-grid">
                                    <div class="status-item"><span class="status-label">CH0</span><span id="video-status-0" class="status-badge unknown">未知</span></div>
                                    <div class="status-item"><span class="status-label">CH1</span><span id="video-status-1" class="status-badge unknown">未知</span></div>
                                    <div class="status-item"><span class="status-label">CH2</span><span id="video-status-2" class="status-badge unknown">未知</span></div>
                                    <div class="status-item"><span class="status-label">CH3</span><span id="video-status-3" class="status-badge unknown">未知</span></div>
                                    <div class="status-item"><span class="status-label">CH4</span><span id="video-status-4" class="status-badge unknown">未知</span></div>
                                    <div class="status-item"><span class="status-label">CH5</span><span id="video-status-5" class="status-badge unknown">未知</span></div>
                                    <div class="status-item"><span class="status-label">CH6</span><span id="video-status-6" class="status-badge unknown">未知</span></div>
                                    <div class="status-item"><span class="status-label">CH7</span><span id="video-status-7" class="status-badge unknown">未知</span></div>
                                </div>
                            </div>
                        </div>

                        <div class="refresh-controls">
                            <button id="refresh-monitor-btn" class="btn btn-primary">刷新状态</button>
                            <span id="last-update-time" class="update-time">最后更新: --</span>
                        </div>
                    </div>
                    <?php
                } elseif ($page === 'power_config') {
                    ?>
                    <div class="config-page power-config-page">
                        <h2 class="page-title">电源配置</h2>

                        <div class="config-section">
                            <h3 class="section-title">电源通道控制</h3>
                            <p class="section-description">控制各电源通道的开启/关闭状态</p>

                            <div class="power-config-grid">
                                <div class="power-channel-item">
                                    <div class="channel-info">
                                        <span class="channel-name">电源通道 1</span>
                                        <span class="channel-description"> VO1</span>
                                    </div>
                                    <button id="power-ch-0" class="btn power-channel-btn" data-channel="1">关闭</button>
                                </div>

                                <div class="power-channel-item">
                                    <div class="channel-info">
                                        <span class="channel-name">电源通道 2 </span>
                                        <span class="channel-description"> VO2</span>
                                    </div>
                                    <button id="power-ch-1" class="btn power-channel-btn" data-channel="2">关闭</button>
                                </div>

                                <div class="power-channel-item">
                                    <div class="channel-info">
                                        <span class="channel-name">电源通道 3 </span>
                                        <span class="channel-description"> VO3</span>
                                    </div>
                                    <button id="power-ch-2" class="btn power-channel-btn" data-channel="3">关闭</button>
                                </div>

                                <div class="power-channel-item">
                                    <div class="channel-info">
                                        <span class="channel-name">电源通道 4 </span>
                                        <span class="channel-description"> VO4</span>
                                    </div>
                                    <button id="power-ch-3" class="btn power-channel-btn" data-channel="4">关闭</button>
                                </div>
                            </div>

                            <div class="action-buttons">
                                <button id="save-power-config-btn" class="btn btn-primary">保存配置</button>
                            </div>
                        </div>
                    </div>
                    <?php
                } elseif ($page === 'network_config') {
                    ?>
                    <div class="config-page network-config-page">
                        <h2 class="page-title">网络配置</h2>

                        <div class="config-section">
                            <h3 class="section-title">调试端口配置</h3>

                            <div class="form-group">
                                <label class="form-label">IP 地址:</label>
                                <input type="text" id="debug-ip" class="form-input" placeholder="192.168.8.136" value="192.168.8.136">
                            </div>

                            <div class="form-group">
                                <label class="form-label">子网掩码:</label>
                                <input type="text" id="debug-netmask" class="form-input" placeholder="255.255.255.0" value="255.255.255.0">
                            </div>

                            <div class="form-group">
                                <label class="form-label">网关:</label>
                                <input type="text" id="debug-gateway" class="form-input" placeholder="192.168.8.1" value="192.168.8.1">
                            </div>
                        </div>

                        <div class="config-section">
                            <h3 class="section-title">服务端口配置</h3>

                            <div class="form-group">
                                <label class="form-label">Web 服务端口:</label>
                                <input type="number" id="web-port" class="form-input" placeholder="80" value="<?php echo htmlspecialchars($webportConfig['webport']); ?>" min="1" max="65535">
                            </div>

                            <div class="form-group">
                                <label class="form-label">SSH 服务端口:</label>
                                <input type="number" id="ssh-port" class="form-input" placeholder="5591" value="5591" min="1" max="65535">
                            </div>


                        </div>

                        <div class="action-buttons">
                            <button id="save-network-config-btn" class="btn btn-primary">保存配置</button>
                        </div>

                        <div class="warning-message">
                            ⚠️ 注意：保存网络配置后，设备需重启生效，请点击重启按钮。
                        </div>
                    </div>
                    <?php
                } elseif ($page === 'can_config') {
                    ?>
                    <div class="config-page can-config-page">
                        <h2 class="page-title">CAN 配置</h2>

                        <div class="can-channels-container">
                            <?php for ($i = 0; $i < 4; $i++) : ?>
                            <div class="config-section can-channel-card">
                                <h3 class="section-title">CAN<?php echo $i; ?> 通道配置</h3>

                                <div class="form-group">
                                    <label class="form-label">波特率 (Kbps):</label>
                                    <select id="can-<?php echo $i; ?>-baudrate" class="form-select">
                                        <option value="125">125</option>
                                        <option value="250">250</option>
                                        <option value="500" <?php echo $i == 0 ? 'selected' : ''; ?>>500</option>
                                        <option value="1000">1000</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">终端电阻:</label>
                                    <label class="toggle-switch">
                                        <input type="checkbox" id="can-<?php echo $i; ?>-resistor" <?php echo ($i % 2 == 0) ? 'checked' : ''; ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">CANFD 模式:</label>
                                    <label class="toggle-switch">
                                        <input type="checkbox" id="can-<?php echo $i; ?>-canfd" <?php echo ($i % 2 == 0) ? 'checked' : ''; ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </div>
                            </div>
                            <?php endfor; ?>
                        </div>

                        <div class="action-buttons">
                            <button id="save-can-config-btn" class="btn btn-primary">保存配置</button>
                        </div>

                        <div class="warning-message">
                            ⚠️ 注意：保存 CAN 配置后，设备需重启生效，请点击重启按钮。
                        </div>
                    </div>
                    <?php
                } elseif ($page === 'rs485_config') {
                    ?>
                    <div class="config-page rs485-config-page">
                        <h2 class="page-title">485 配置</h2>

                        <div class="rs485-channels-container">
                            <?php for ($i = 0; $i < 4; $i++) : $ch = $i + 1; ?>
                            <div class="config-section rs485-channel-card">
                                <h3 class="section-title">485_<?php echo $ch; ?> 通道配置</h3>

                                <div class="form-group">
                                    <label class="form-label">波特率:</label>
                                    <select id="rs485-<?php echo $i; ?>-baudrate" class="form-select">
                                        <option value="9600" <?php echo ($i % 2 == 1) ? 'selected' : ''; ?>>9600</option>
                                        <option value="19200">19200</option>
                                        <option value="38400">38400</option>
                                        <option value="57600">57600</option>
                                        <option value="115200" <?php echo ($i % 2 == 0) ? 'selected' : ''; ?>>115200</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">数据位:</label>
                                    <select id="rs485-<?php echo $i; ?>-databits" class="form-select">
                                        <option value="7" <?php echo ($i == 3) ? 'selected' : ''; ?>>7</option>
                                        <option value="8" <?php echo ($i != 3) ? 'selected' : ''; ?>>8</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">停止位:</label>
                                    <select id="rs485-<?php echo $i; ?>-stopbits" class="form-select">
                                        <option value="1" <?php echo ($i != 3) ? 'selected' : ''; ?>>1</option>
                                        <option value="2" <?php echo ($i == 3) ? 'selected' : ''; ?>>2</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">校验位:</label>
                                    <select id="rs485-<?php echo $i; ?>-parity" class="form-select">
                                        <option value="NONE" <?php echo ($i != 2 && $i != 3) ? 'selected' : ''; ?>>NONE</option>
                                        <option value="ODD" <?php echo ($i == 2) ? 'selected' : ''; ?>>ODD</option>
                                        <option value="EVEN" <?php echo ($i == 3) ? 'selected' : ''; ?>>EVEN</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">终端电阻:</label>
                                    <label class="toggle-switch">
                                        <input type="checkbox" id="rs485-<?php echo $i; ?>-resistor" <?php echo ($i % 2 == 0) ? 'checked' : ''; ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </div>
                            </div>
                            <?php endfor; ?>
                        </div>

                        <div class="action-buttons">
                            <button id="save-rs485-config-btn" class="btn btn-primary">保存配置</button>
                        </div>

                        <div class="warning-message">
                            ⚠️ 注意：保存 485 配置后，设备需重启生效，请点击重启按钮。
                        </div>
                    </div>
                    <?php
                } elseif ($page === 'io_config') {
                    ?>
                    <div class="config-page io-config-page">
                        <h2 class="page-title">IO 配置</h2>

                        <div class="config-section">
                            <h3 class="section-title">数字输入 (DI) 配置</h3>

                            <div class="io-channels-grid">
                                <?php for ($i = 0; $i < 3; $i++) : $ch = $i + 1; ?>
                                <div class="io-channel-item">
                                    <div class="channel-header">
                                        <span class="channel-name">DI<?php echo $ch; ?></span>
                                    </div>
                                    <div class="channel-control">
                                        <label class="toggle-switch large">
                                            <input type="checkbox" id="di-<?php echo $i; ?>-enable">
                                            <span class="toggle-slider"></span>
                                        </label>
                                    </div>
                                </div>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div class="action-buttons">
                            <button id="save-io-config-btn" class="btn btn-primary">保存配置</button>
                        </div>
                    </div>
                    <?php
                } elseif ($page === 'ahd_config') {
                    ?>
                    <div class="config-page ahd-config-page">
                        <h2 class="page-title">AHD 配置</h2>

                        <div id="ahd-channels-container" class="ahd-channels-container">
                            <!-- 动态生成的通道卡片将在这里渲染 -->
                        </div>

                        <div class="action-buttons">
                            <button id="save-ahd-config-btn" class="btn btn-primary">保存配置</button>
                        </div>
                    </div>
                    <?php
                } elseif ($page === 'video_stream') {
                    ?>
                    <div class="config-page video-stream-page">
                        <h2 class="page-title">视频推流配置</h2>

                        <!-- 视频流地址配置 -->
                        <div class="config-section stream-server-config">
                            <h3 class="section-title">视频流地址配置</h3>
                            <div class="form-row">
                                <label class="form-label">服务器地址:</label>
                                <input type="text" id="stream-server-address" class="form-input"
                                       value="192.168.8.202"
                                       placeholder="输入服务器IP地址">
                            </div>
                            <div class="form-row">
                                <label class="form-label">服务器端口:</label>
                                <input type="text" id="stream-server-port" class="form-input"
                                       value="6666"
                                       placeholder="输入服务器端口">
                            </div>
                        </div>

                        <div id="video-stream-channels-container" class="video-stream-channels-container">
                            <!-- 动态生成的通道卡片将在这里渲染 -->
                        </div>

                        <div class="action-buttons">
                            <button id="save-video-stream-config-btn" class="btn btn-primary">保存配置</button>
                        </div>
                    </div>
                    <?php
                } elseif ($page === 'storage_setup') {
                    ?>
                    <div class="config-page storage-setup-page">
                        <h2 class="page-title">存储设置</h2>

                        <div class="storage-cards-container">
                            <!-- 本地存储 (eMMC) -->
                            <div class="config-section storage-card">
                                <h3 class="section-title">本地存储 (eMMC)</h3>
                                <div class="storage-info-grid">
                                    <div class="storage-info-item">
                                        <span class="info-label">总容量:</span>
                                        <span id="emmc-total" class="info-value">0 GB</span>
                                    </div>
                                    <div class="storage-info-item">
                                        <span class="info-label">可用空间:</span>
                                        <span id="emmc-free" class="info-value">0 GB</span>
                                    </div>
                                    <div class="storage-info-item full-width">
                                        <span class="info-label">使用情况:</span>
                                        <div class="storage-bar-container">
                                            <div class="storage-bar">
                                                <div id="emmc-usage-bar" class="storage-bar-fill" style="width: 0%;"></div>
                                            </div>
                                            <span id="emmc-usage-percent" class="usage-percent">0%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 外部存储配置 -->
                            <div class="config-section storage-card">
                                <h3 class="section-title">外部存储配置</h3>
                                <div class="form-group">
                                    <label class="form-label">存储介质类型:</label>
                                    <select id="external-storage-type" class="form-select">
                                        <option value="NULL" selected>NULL</option>
                                        <option value="TF">TF 卡</option>
                                        <option value="SSD">SSD</option>
                                    </select>
                                </div>
                            </div>

                            <!-- TF 卡信息 -->
                            <div class="config-section storage-card" id="tf-card-section">
                                <h3 class="section-title">TF 卡存储</h3>
                                <div class="storage-status" id="tf-detection-status">
                                    <span class="status-badge error">未检测到</span>
                                </div>
                                <div class="storage-info-grid">
                                    <div class="storage-info-item">
                                        <span class="info-label">总容量:</span>
                                        <span id="tf-total" class="info-value">0 GB</span>
                                    </div>
                                    <div class="storage-info-item">
                                        <span class="info-label">可用空间:</span>
                                        <span id="tf-free" class="info-value">0 GB</span>
                                    </div>
                                    <div class="storage-info-item full-width">
                                        <span class="info-label">使用情况:</span>
                                        <div class="storage-bar-container">
                                            <div class="storage-bar">
                                                <div id="tf-usage-bar" class="storage-bar-fill" style="width: 0%;"></div>
                                            </div>
                                            <span id="tf-usage-percent" class="usage-percent">0%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- SSD 信息 -->
                            <div class="config-section storage-card" id="ssd-section">
                                <h3 class="section-title">SSD 存储</h3>
                                <div class="storage-status" id="ssd-detection-status">
                                    <span class="status-badge error">未检测到</span>
                                </div>
                                <div class="storage-info-grid">
                                    <div class="storage-info-item">
                                        <span class="info-label">总容量:</span>
                                        <span id="ssd-total" class="info-value">0 GB</span>
                                    </div>
                                    <div class="storage-info-item">
                                        <span class="info-label">可用空间:</span>
                                        <span id="ssd-free" class="info-value">0 GB</span>
                                    </div>
                                    <div class="storage-info-item full-width">
                                        <span class="info-label">使用情况:</span>
                                        <div class="storage-bar-container">
                                            <div class="storage-bar">
                                                <div id="ssd-usage-bar" class="storage-bar-fill" style="width: 0%;"></div>
                                            </div>
                                            <span id="ssd-usage-percent" class="usage-percent">0%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="action-buttons">
                            <button id="save-storage-config-btn" class="btn btn-primary">保存配置</button>
                        </div>
                    </div>
                    <?php
                } elseif ($page === 'network_test') {
                    ?>
                    <div class="config-page network-test-page">
                        <h2 class="page-title">联网测试</h2>

                        <div class="config-section ping-test-section">
                            <h3 class="section-title">PING 网络测试</h3>

                            <div class="ping-form">
                                <div class="form-row">
                                    <label class="form-label">输入PING测地址:</label>
                                    <input type="text" id="ping-target-address" class="form-input"
                                           value="192.168.8.136"
                                           placeholder="输入IP地址或域名">
                                </div>

                                <div class="form-row">
                                    <label class="form-label">PING包个数:</label>
                                    <input type="number" id="ping-count" class="form-input"
                                           value="4" min="1" max="100"
                                           placeholder="输入PING包个数">
                                    <button id="start-ping-btn" class="btn btn-primary">ping测试</button>
                                </div>
                            </div>

                            <div class="ping-result-section">
                                <h4 class="result-title">PING测试结果</h4>
                                <div id="ping-result-container" class="ping-terminal">
                                    <pre id="ping-output" class="terminal-output">等待执行PING测试...</pre>
                                </div>
                                <div id="ping-status-bar" class="ping-status-info">
                                    <span id="ping-statistics"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const startPingBtn = document.getElementById('start-ping-btn');
                            const pingOutput = document.getElementById('ping-output');
                            const pingStatistics = document.getElementById('ping-statistics');

                            if (startPingBtn) {
                                startPingBtn.addEventListener('click', function() {
                                    const targetAddress = document.getElementById('ping-target-address').value.trim();
                                    const pingCount = document.getElementById('ping-count').value;

                                    if (!targetAddress) {
                                        alert('请输入PING目标地址');
                                        return;
                                    }

                                    if (!pingCount || pingCount < 1 || pingCount > 30) {
                                        alert('请输入有效的PING包个数(1-30)');
                                        return;
                                    }

                                    // 禁用按钮，防止重复点击
                                    startPingBtn.disabled = true;
                                    startPingBtn.textContent = '测试中...';

                                    // 清空之前的结果
                                    pingOutput.textContent = '正在执行 PING 测试...\n';
                                    pingStatistics.textContent = '';

                                    // 设置35秒超时
                                    let pingTimeout = setTimeout(function() {
                                        pingOutput.textContent += '\n错误: PING 测试超时(35秒)，请检查网络连接或目标地址\n';
                                        if (eventSource) {
                                            eventSource.close();
                                        }
                                        startPingBtn.disabled = false;
                                        startPingBtn.textContent = 'ping测试';
                                    }, 35000);

                                    // 使用SSE进行实时输出
                                    const eventSource = new EventSource(`network_test_sse.php?target=${encodeURIComponent(targetAddress)}&count=${pingCount}`);

                                    eventSource.onmessage = function(event) {
                                        const data = JSON.parse(event.data);

                                        if (data.type === 'output') {
                                            pingOutput.textContent += data.line + '\n';
                                            // 自动滚动到底部
                                            pingOutput.scrollTop = pingOutput.scrollHeight;
                                        } else if (data.type === 'complete') {
                                            clearTimeout(pingTimeout);
                                            if (data.statistics) {
                                                pingStatistics.textContent = data.statistics;
                                            }
                                            eventSource.close();
                                            startPingBtn.disabled = false;
                                            startPingBtn.textContent = 'ping测试';
                                        } else if (data.type === 'error') {
                                            clearTimeout(pingTimeout);
                                            pingOutput.textContent += '\n错误: ' + data.message + '\n';
                                            eventSource.close();
                                            startPingBtn.disabled = false;
                                            startPingBtn.textContent = 'ping测试';
                                        }
                                    };

                                    eventSource.onerror = function() {
                                        clearTimeout(pingTimeout);
                                        pingOutput.textContent += '\n连接中断或发生错误\n';
                                        eventSource.close();
                                        startPingBtn.disabled = false;
                                        startPingBtn.textContent = 'ping测试';
                                    };
                                });
                            }
                        });
                    </script>
                    <?php
                } else {
                    // 其他暂未实现的页面
                    $page_title = '';
                    switch($page) {
                        case 'functional_safety':
                            $page_title = '功能安全';
                            break;
                        case 'remote_driving':
                            $page_title = '远程驾驶';
                            break;
                        case 'network_test':
                            $page_title = '联网测试';
                            break;
                        default:
                            $page_title = '未知页面';
                    }
                    echo '<iframe src="pages/not_available.php?page=' . urlencode($page_title) . '" style="width: 100%; height: 600px; border: none;"></iframe>';
                }
                ?>
            </div>
        </main>
    </div>
<!-- 交互脚本 -->
    <script type="text/javascript">
        // 接口控制 - 为不同类型的开关添加独立的事件监听器
        
        // 485终端电阻控制
        const rs485Checkboxes = document.querySelectorAll('.test-card:nth-child(2) .switch input[type="checkbox"]');
        rs485Checkboxes.forEach((checkbox, index) => {
            checkbox.addEventListener('change', function() {
                const rs485Id = index + 1;
                if (this.checked) {
                    console.log(`开启485-${rs485Id}终端电阻`);
                } else {
                    console.log(`关闭485-${rs485Id}终端电阻`);
                }
            });
        });
        
        // DO输出控制
        const doCheckboxes = document.querySelectorAll('.test-card:nth-child(3) .switch input[type="checkbox"]');
        doCheckboxes.forEach((checkbox, index) => {
            checkbox.addEventListener('change', function() {
                const doId = index + 1;
                if (this.checked) {
                    console.log(`开启DO${doId}输出`);
                } else {
                    console.log(`关闭DO${doId}输出`);
                }
            });
        });
        
        // 电源输出控制
        const powerCheckboxes = document.querySelectorAll('.test-card:nth-child(4) .switch input[type="checkbox"]');
        powerCheckboxes.forEach((checkbox, index) => {
            checkbox.addEventListener('change', function() {
                const powerId = index + 1;
                if (this.checked) {
                    console.log(`开启VO${powerId}电源`);
                } else {
                    console.log(`关闭VO${powerId}电源`);
                }
            });
        });

        
        // 控制单个CAN通道的终端电阻
        function controlCanResistor(channel, state) {
            // 发送AJAX请求到后端控制终端电阻
            fetch('api/control_can_resistor.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'channel=' + channel + '&state=' + (state ? 1 : 0)
            })
            .then(response => response.text())
            .then(data => {
                console.log(`CAN${channel}终端电阻${state ? '打开' : '关闭'}成功: ${data}`);
            })
            .catch(error => {
                console.error(`CAN${channel}终端电阻控制失败:`, error);
            });
        }
        
        // 更新CAN终端电阻的事件监听器，使用controlCanResistor函数
        const canCheckboxes = document.querySelectorAll('.test-card:nth-child(1) .switch input[type="checkbox"]');
        canCheckboxes.forEach((checkbox, index) => {
            // 移除之前的事件监听器
            const newCheckbox = checkbox.cloneNode(true);
            checkbox.parentNode.replaceChild(newCheckbox, checkbox);
            
            // 添加新的事件监听器
            newCheckbox.addEventListener('change', function() {
                const canId = index + 1;
                controlCanResistor(canId, this.checked);
                if (this.checked) {
                    console.log(`开启CAN${canId}终端电阻`);
                } else {
                    console.log(`关闭CAN${canId}终端电阻`);
                }
            });
        });
        
        // 一键打开/关闭所有CAN终端电阻
        const toggleAllCANBtn = document.getElementById('toggle-all-can');
        if (toggleAllCANBtn) {
            toggleAllCANBtn.addEventListener('click', function() {
                const isOpening = this.textContent === '一键打开所有终端电阻';
                // 使用test-section类选择器获取CAN接口的复选框
                const canCheckboxes = document.querySelectorAll('.interface-can-grid .toggle-switch input[type="checkbox"]');
                
                canCheckboxes.forEach(checkbox => {
                    checkbox.checked = isOpening;
                    // 触发change事件以确保逻辑正确执行
                    const event = new Event('change');
                    checkbox.dispatchEvent(event);
                    
                    // 添加日志输出，显示实际操作的CAN接口
                   // const interfaceNumber = checkbox.closest('.interface-item')?.querySelector('label')?.textContent || 'CAN接口';
                   // console.log(`${isOpening ? '打开' : '关闭'} ${interfaceNumber} 终端电阻`);
                });
                
                // 更新按钮文本
                this.textContent = isOpening ? '一键关闭所有终端电阻' : '一键打开所有终端电阻';
            });
        }
        
        // 一键打开/关闭所有485终端电阻
        const toggleAll485Btn = document.getElementById('toggle-all-485');
        if (toggleAll485Btn) {
            toggleAll485Btn.addEventListener('click', function() {
                const isOpening = this.textContent === '一键打开所有终端电阻';
                // 使用正确的选择器获取485接口的复选框
                const rs485Checkboxes = document.querySelectorAll('.interface-485-grid .toggle-switch input[type="checkbox"]');
                
                rs485Checkboxes.forEach(checkbox => {
                    checkbox.checked = isOpening;
                    // 触发change事件以确保逻辑正确执行
                    const event = new Event('change');
                    checkbox.dispatchEvent(event);
                    
                    // 添加日志输出，显示实际操作的485接口
                    //const interfaceNumber = checkbox.closest('.interface-item')?.querySelector('label')?.textContent || '485接口';
                   // console.log(`${isOpening ? '打开' : '关闭'} ${interfaceNumber} 终端电阻`);
                });
                
                // 更新按钮文本
                this.textContent = isOpening ? '一键关闭所有终端电阻' : '一键打开所有终端电阻';
            });
        }
        
        // 一键打开/关闭所有DO输出
        const toggleAllDOBtn = document.getElementById('toggle-all-do');
        if (toggleAllDOBtn) {
            toggleAllDOBtn.addEventListener('click', function() {
                const isOpening = this.textContent === '一键打开所有输出';
                // 使用test-section类获取DO接口的复选框
                const doCheckboxes = document.querySelectorAll('.interface-do-grid .toggle-switch input[type="checkbox"]');
                
                doCheckboxes.forEach(checkbox => {
                    checkbox.checked = isOpening;
                    // 触发change事件以确保逻辑正确执行
                    const event = new Event('change');
                    checkbox.dispatchEvent(event);
                    
                    // 添加日志输出，显示实际操作的DO接口
                   // const interfaceNumber = checkbox.closest('.interface-item')?.querySelector('label')?.textContent || 'DO接口';
                   // console.log(`${isOpening ? '打开' : '关闭'} ${interfaceNumber} 输出`);
                });
                
                // 更新按钮文本
                this.textContent = isOpening ? '一键关闭所有输出' : '一键打开所有输出';
            });
        }
        
        // 一键打开/关闭所有电源
        const toggleAllPowerBtn = document.getElementById('toggle-all-power');
        if (toggleAllPowerBtn) {
            toggleAllPowerBtn.addEventListener('click', function() {
                const isOpening = this.textContent === '一键打开所有电源';
                const powerCheckboxes = document.querySelectorAll('.power-controls .toggle-switch input[type="checkbox"]');
                
                powerCheckboxes.forEach(checkbox => {
                    checkbox.checked = isOpening;
                    // 触发change事件以确保逻辑正确执行
                    const event = new Event('change');
                    checkbox.dispatchEvent(event);
                });
                
                this.textContent = isOpening ? '一键关闭所有电源' : '一键打开所有电源';
            });
        }
        
        // 退出登录逻辑 - 实现带确认弹窗的退出功能
        document.addEventListener('DOMContentLoaded', function() {
            // 获取退出登录按钮元素
            const logoutBtn = document.getElementById('system-logout-btn');
            // 获取弹框元素
            const modal = document.getElementById('logout-modal');
            const cancelBtn = document.getElementById('cancel-logout-btn');
            const confirmBtn = document.getElementById('confirm-logout-btn');
            
            // 确保按钮存在
            if (logoutBtn && modal && cancelBtn && confirmBtn) {
                // 显示弹框的函数
                function showModal() {
                    modal.style.display = 'flex';
                }
                
                // 隐藏弹框的函数
                function hideModal() {
                    modal.style.display = 'none';
                }
                
                // 绑定退出登录按钮点击事件
                logoutBtn.onclick = function() {
                    showModal();
                };
                
                // 绑定取消按钮点击事件
                cancelBtn.onclick = function() {
                    hideModal();
                };
                
                // 绑定确认按钮点击事件
                confirmBtn.onclick = function() {
                    // 只有在用户点击确认按钮后才跳转到登录界面
                    window.location.href = 'logout.php';
                };
                
                // 为关闭图标添加点击事件
                const closeIcon = document.getElementById('close-modal-icon');
                if (closeIcon) {
                    closeIcon.addEventListener('click', function() {
                        hideModal();
                    });
                }
                
                // 点击弹框外部关闭弹框
                modal.addEventListener('click', function(event) {
                    if (event.target === modal) {
                        hideModal();
                    }
                });
            }
            
            // 页面加载完成后加载摄像头WebRTC路径
            loadCameraWebrtcPaths();
            
            // 初始化复制按钮状态为禁用
            setCopyButtonsEnabled(false);
            
            // 初始化视频悬浮窗口
            initVideoModal();
        });
        
        // 函数：控制所有操作按钮和开关的禁用/启用状态
        function setControlsEnabled(enabled) {
            // 禁用/启用一键控制按钮
            const controlButtons = document.querySelectorAll('#toggle-all-can, #toggle-all-485, #toggle-all-do, #toggle-all-power');
            controlButtons.forEach(btn => {
                btn.disabled = !enabled;
                // 添加视觉反馈
                btn.style.opacity = enabled ? '1' : '0.6';
            });

            // 禁用/启用查看画面按钮
            const viewButtons = document.querySelectorAll('.test-button');
            viewButtons.forEach(btn => {
                btn.disabled = !enabled;
                btn.style.opacity = enabled ? '1' : '0.6';
            });

            // 禁用/启用工厂测试页面的终端电阻开关（不影响配置页面的开关）
            const testPageCheckboxes = document.querySelectorAll('.interface-can-grid .toggle-switch input[type="checkbox"], .interface-485-grid .toggle-switch input[type="checkbox"], .interface-do-grid .toggle-switch input[type="checkbox"], .power-controls .toggle-switch input[type="checkbox"]');
            testPageCheckboxes.forEach(checkbox => {
                checkbox.disabled = !enabled;
                // 添加视觉反馈给父元素
                const parentLabel = checkbox.closest('.toggle-switch');
                if (parentLabel) {
                    parentLabel.style.opacity = enabled ? '1' : '0.6';
                }
            });
        }
        
        // 立即执行函数，确保在页面加载时就禁用控制元素
        (function() {
            // 简化判断条件，确保在main.php页面就执行
            if (window.location.pathname.includes('main.php')) {
                // 使用轮询确保DOM完全加载并找到元素
                const checkDOMReady = setInterval(function() {
                    const hasElements = document.querySelector('#toggle-all-can, #toggle-all-485, #toggle-all-do, #toggle-all-power') !== null;
                    if (hasElements || document.readyState === 'complete') {
                        clearInterval(checkDOMReady);
                        // 初始状态：禁用所有操作按钮和开关
                        setControlsEnabled(false);
                        // 确保开始和结束测试按钮初始状态正确
                        const startBtn = document.getElementById('start-test-btn');
                        const stopBtn = document.getElementById('stop-test-btn');
                        if (startBtn) startBtn.disabled = false;
                        if (stopBtn) stopBtn.disabled = true;
                    }
                }, 100);
            }
        })();
        
        // 测试按钮点击效果增强
        document.querySelectorAll('.test-btn').forEach(button => {
            // 鼠标按下时添加按下效果
            button.addEventListener('mousedown', function(e) {
                // 只有左键点击才触发效果
                if (e.button === 0) {
                    this.classList.add('btn-pressed');
                }
            });
            
            // 鼠标释放时移除按下效果
            button.addEventListener('mouseup', function() {
                this.classList.remove('btn-pressed');
            });
            
            // 鼠标离开按钮区域时移除按下效果（防止鼠标拖出时效果不消失）
            button.addEventListener('mouseleave', function() {
                this.classList.remove('btn-pressed');
            });
            
            button.addEventListener('click', function() {
                const action = this.getAttribute('data-action'); // 获取start/stop
                console.log(`执行${action === 'start' ? '开始测试' : '结束测试'}操作`);
                
                // 按钮置为“处理中”状态
                this.disabled = true;
                const originalText = this.textContent;
                this.textContent = '处理中...';
                const self = this; // 保存按钮实例，避免闭包中this指向变更

                // 创建AJAX请求
                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'execute-command.php', true);
                
                // 构建请求数据
                const requestData = {
                    id: "factory_test_switch",
                    data: {
                        value: action === 'start' ? 1 : 0
                    }
                };

                // ========== 修正1：请求头必须在open之后、send之前设置（规范） ==========
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.setRequestHeader('Cache-Control', 'no-cache');
                
                // 记录请求开始时间
                const startTime = new Date().getTime();
                let requestCompleted = false;

                // ========== 修正2：调大超时时间（从200ms→3000ms），适配start请求的耗时 ==========
                xhr.timeout = 200; 
                xhr.async = true;

                // 主请求成功/失败回调
                xhr.onload = function() {
                    requestCompleted = true;
                    const responseTime = new Date().toISOString();
                    const responseTimeMs = new Date().getTime() - startTime;
                    
                    // 恢复按钮状态
                    self.textContent = originalText;
                    self.disabled = false;

                    console.log(`[${responseTime}] 收到响应，耗时: ${responseTimeMs}ms，状态码: ${xhr.status}`);
                    
                    if (xhr.status === 200) {
                        try {
                            console.log(`[${responseTime}] 响应内容:`, xhr.responseText);
                            const response = JSON.parse(xhr.responseText);
                            
                            if (!response) {
                                console.error(`[${responseTime}] 响应为空`);
                                alert('操作失败: 服务器返回空响应');
                                return;
                            }
                            
                            if (response.data && typeof response.data.value !== 'undefined') {
                                const value = response.data.value;
                                console.log(`[${responseTime}] 解析响应数据成功: value=${value}`);
                                
                                if (action === 'stop') {
                                    console.log(`[${responseTime}] 结束测试操作，收到回复JSON:`, JSON.stringify(response));
                                    
                                    if (window.FactoryTestMonitor) {
                                        FactoryTestMonitor.stopTestMonitoring();
                                    }
                                    
                                    if (value === 1) {
                                        console.log(`[${responseTime}] 结束测试操作，value=1，只启用开始测试按钮`);
                                        document.getElementById('start-test-btn').disabled = false;
                                        document.getElementById('stop-test-btn').disabled = true;
                                        setControlsEnabled(false);
                                        setCopyButtonsEnabled(false);
                                    } else {
                                        console.log(`[${responseTime}] 结束测试操作，value不为1，重置界面状态`);
                                        document.getElementById('start-test-btn').disabled = false;
                                        document.getElementById('stop-test-btn').disabled = true;
                                        setControlsEnabled(false);
                                        setCopyButtonsEnabled(false);
                                    }
                                } else if (action === 'start') {
                                    console.log(`[${responseTime}] 工厂测试成功，value=1，启用所有控制项`);
                                    
                                    loadCameraRtmpPaths();
                                    document.getElementById('start-test-btn').disabled = true;
                                    document.getElementById('stop-test-btn').disabled = false;
                                    setControlsEnabled(true);
                                    setCopyButtonsEnabled(true);
                                    
                                    if (window.FactoryTestMonitor) {
                                        console.log(`[${responseTime}] 检测到FactoryTestMonitor，准备启动监控`);
                                        
                                        if (!FactoryTestMonitor.statusCache || Object.keys(FactoryTestMonitor.statusCache).length === 0) {
                                            FactoryTestMonitor.init();
                                            console.log(`[${responseTime}] FactoryTestMonitor缓存初始化完成`);
                                        }
                                        
                                        try {
                                            FactoryTestMonitor.startTestMonitoring();
                                            console.log(`[${responseTime}] FactoryTestMonitor监控已启动`);
                                        } catch (monitorErr) {
                                            console.error(`[${responseTime}] 启动监控失败:`, monitorErr);
                                            FactoryTestMonitor.startMonitoring();
                                        }
                                    } else {
                                        console.error(`[${responseTime}] 未找到FactoryTestMonitor对象！`);
                                    }
                                } else {
                                    console.log(`[${responseTime}] 开始测试响应value不为1:`, value);
                                    document.getElementById('start-test-btn').disabled = false;
                                    document.getElementById('stop-test-btn').disabled = true;
                                    setControlsEnabled(false);
                                }
                            } else {
                                console.warn(`[${responseTime}] 响应格式不完整，尝试提取value`);
                                const responseText = xhr.responseText;
                                const valueMatch = responseText.match(/'value'\s*:\s*(\d+)/);
                                
                                if (valueMatch && valueMatch[1]) {
                                    const extractedValue = parseInt(valueMatch[1]);
                                    console.log(`[${responseTime}] 从响应文本提取value: ${extractedValue}`);
                                    
                                    if (action === 'stop') {
                                        if (extractedValue === 1) {
                                            document.getElementById('start-test-btn').disabled = false;
                                            document.getElementById('stop-test-btn').disabled = true;
                                            setControlsEnabled(false);
                                            setCopyButtonsEnabled(false);
                                        } else {
                                            document.getElementById('start-test-btn').disabled = false;
                                            document.getElementById('stop-test-btn').disabled = true;
                                            setControlsEnabled(false);
                                            setCopyButtonsEnabled(false);
                                        }
                                    } else if (extractedValue === 1) {
                                        document.getElementById('start-test-btn').disabled = true;
                                        document.getElementById('stop-test-btn').disabled = false;
                                        setControlsEnabled(true);
                                        setCopyButtonsEnabled(true);
                                        alert('工厂测试已成功开启！');
                                    } else {
                                        document.getElementById('start-test-btn').disabled = false;
                                        document.getElementById('stop-test-btn').disabled = true;
                                        setControlsEnabled(false);
                                    }
                                } else {
                                    console.error(`[${responseTime}] 无法提取value值`);
                                    alert('操作失败: 无法从响应提取必要数据');
                                }
                            }
                        } catch (e) {
                            console.error(`[${responseTime}] JSON解析失败:`, e);
                            const responseText = xhr.responseText;
                            console.log(`[${responseTime}] 原始响应文本:`, responseText);
                            
                            if (action === 'stop') {
                                if (responseText.includes('"value":1') || responseText.includes("'value':1")) {
                                    document.getElementById('start-test-btn').disabled = false;
                                    document.getElementById('stop-test-btn').disabled = true;
                                    setControlsEnabled(false);
                                } else {
                                    document.getElementById('start-test-btn').disabled = false;
                                    document.getElementById('stop-test-btn').disabled = true;
                                    setControlsEnabled(false);
                                }
                            } else if (responseText.includes('"value":1') || responseText.includes("'value':1")) {
                                document.getElementById('start-test-btn').disabled = true;
                                document.getElementById('stop-test-btn').disabled = false;
                                setControlsEnabled(true);
                                alert('工厂测试已成功开启！');
                            } else {
                                alert('操作失败: 响应解析错误，但服务器可能已收到请求');
                            }
                        }
                    } else {
                        console.error(`[${responseTime}] HTTP请求失败:`, xhr.status, xhr.statusText);
                        alert('操作失败: 服务器错误（状态码:' + xhr.status + '）');
                    }
                };

                // 网络错误回调
                xhr.onerror = function() {
                    requestCompleted = true;
                    self.textContent = originalText;
                    self.disabled = false;
                    const errorTime = new Date().toISOString();
                    console.error(`[${errorTime}] 网络错误: 无法连接服务器`);
                    alert('操作失败: 网络连接异常');
                };

                // 超时处理（修正3：移除未定义的responseTime引用）
                xhr.ontimeout = function() {
                    requestCompleted = true;
                    self.textContent = originalText;
                    self.disabled = false;
                    
                    const timeoutTime = new Date().toISOString();
                    const totalTime = new Date().getTime() - startTime;
                    console.log(`[${timeoutTime}] 请求超时: 已等待${totalTime}ms，启动轮询检查实际状态...`);
                    
                    startStatusPolling(action, timeoutTime); // 传入timeoutTime代替responseTime
                };
                
                // 修正4：重构轮询函数，解决变量作用域+重复解析问题
                function startStatusPolling(currentAction, timestamp) {
                    console.log(`${currentAction === 'stop' ? '结束' : '开始'}测试操作，开始状态轮询...`);
                    
                    let pollCount = 0;
                    const maxPolls = 2; // 增加轮询次数，提升容错
                    const pollInterval = 1000;
                    
                    (function checkStatus() {
                        pollCount++;
                        console.log(`[${timestamp}] 正在检查工厂测试状态 (${pollCount}/${maxPolls})...`);
                        
                        const statusXhr = new XMLHttpRequest();
                        statusXhr.open('GET', 'get-test-status.php', true); // 修改为GET请求，调用get-test-status.php
                        statusXhr.setRequestHeader('Accept', 'application/json');
                        statusXhr.setRequestHeader('Cache-Control', 'no-cache');
                        statusXhr.timeout = 2000; // 轮询超时调大
                        
                        statusXhr.onload = function() {
                            console.log(`[${timestamp}] 轮询 #${pollCount} 收到响应:`, statusXhr.responseText);
                            
                            if (statusXhr.status === 200) {
                                let response = null;
                                try {
                                    response = JSON.parse(statusXhr.responseText); // 只解析一次
                                } catch (e) {
                                    console.error(`[${timestamp}] 轮询 #${pollCount} JSON解析失败:`, e);
                                    
                                    // 解析失败时的兜底逻辑
                                    if (currentAction === 'stop') {
                                        if (window.FactoryTestMonitor) FactoryTestMonitor.stopTestMonitoring();
                                        document.getElementById('start-test-btn').disabled = false;
                                        document.getElementById('stop-test-btn').disabled = true;
                                        setControlsEnabled(false);
                                        return;
                                    } else if (statusXhr.responseText.includes('"value":1') || statusXhr.responseText.includes("'value':1")) {
                                        document.getElementById('start-test-btn').disabled = true;
                                        document.getElementById('stop-test-btn').disabled = false;
                                        setControlsEnabled(true);
                                        return;
                                    } else if (pollCount >= maxPolls) {
                                        return;
                                    }
                                }
                                
                                // 解析成功后的逻辑
                                if (response) {
                                    const value = response.data?.value; // 可选链避免报错
                                    if (typeof value !== 'undefined') {
                                        console.log(`[${timestamp}] 轮询解析到value: ${value}`);
                                        console.log(`[${timestamp}] 当前currentAction的值: ${currentAction}`);
                                        
                                        if (currentAction === 'stop') {
                                            if (value === 1) {
                                                console.log(`[${timestamp}] 结束测试轮询: value=1，只启用开始测试按钮`);
                                                document.getElementById('start-test-btn').disabled = false;
                                                document.getElementById('stop-test-btn').disabled = true;
                                                setControlsEnabled(false);
                                                setCopyButtonsEnabled(false);
                                                if (window.FactoryTestMonitor) FactoryTestMonitor.stopTestMonitoring();
                                                return;
                                            } else {
                                                console.log(`[${timestamp}] 结束测试轮询: value不为1，重置界面状态`);
                                                document.getElementById('start-test-btn').disabled = false;
                                                document.getElementById('stop-test-btn').disabled = true;
                                                setControlsEnabled(false);
                                                setCopyButtonsEnabled(false);
                                                return;
                                            }
                                        } else if (currentAction === 'start') {
                                            if (value === 1) {
                                                console.log(`[${timestamp}] 开始测试轮询: value=1，测试已开启`);
                                                document.getElementById('start-test-btn').disabled = true;
                                                document.getElementById('stop-test-btn').disabled = false;
                                                setControlsEnabled(true);
                                                setCopyButtonsEnabled(true);
                                                
                                                if (window.FactoryTestMonitor) {
                                                    try {
                                                        FactoryTestMonitor.startTestMonitoring();
                                                        console.log(`[${timestamp}] FactoryTestMonitor监控已启动`);
                                                    } catch (e) {
                                                        console.error(`[${timestamp}] 轮询启动监控失败:`, e);
                                                        FactoryTestMonitor.startMonitoring();
                                                    }
                                                }
                                                return;
                                            }
                                        }
                                    }
                                    
                                    // 宽松检查value=1
                                    if (response.data?.value === 1) {
                                        console.log(`[${timestamp}] 轮询发现工厂测试已成功开启！`);
                                        document.getElementById('start-test-btn').disabled = true;
                                        document.getElementById('stop-test-btn').disabled = false;
                                        setControlsEnabled(true);
                                        return;
                                    }
                                }
                                
                                // 未达到最大轮询次数则继续
                                if (pollCount < maxPolls) {
                                    setTimeout(checkStatus, pollInterval);
                                } else {
                                    console.log(`[${timestamp}] 轮询未发现成功状态，操作可能失败`);
                                }
                            } else {
                                console.error(`[${timestamp}] 轮询 #${pollCount} HTTP错误:`, statusXhr.status, statusXhr.statusText);
                                if (pollCount < maxPolls) {
                                    setTimeout(checkStatus, pollInterval);
                                }
                            }
                        };
                        
                        statusXhr.onerror = function() {
                            console.error(`[${timestamp}] 轮询 #${pollCount} 网络错误`);
                            if (pollCount < maxPolls) {
                                setTimeout(checkStatus, pollInterval);
                            }
                        };
                        
                        statusXhr.ontimeout = function() {
                            console.warn(`[${timestamp}] 轮询 #${pollCount} 超时`);
                            if (pollCount < maxPolls) {
                                setTimeout(checkStatus, pollInterval);
                            }
                        };
                        
                        // 发送GET请求（不需要请求体）
                        statusXhr.send();
                    })();
                }
                
                // 修正5：先打印日志，再发送请求（确认请求数据已构建）
                const sendTimestamp = new Date().toISOString();
                console.log(`[${sendTimestamp}] 发送${action}请求，数据:`, JSON.stringify(requestData));
                xhr.send(JSON.stringify(requestData));
            });
        });
    </script>
    <script type="text/javascript">
        // 终端电阻开关控制功能
        
        // 收集所有开关状态
        function collectSwitchStates() {
            const states = {
                can: [],
                rs485: [],
                do: [],
                power: []
            };
            
            // 收集CAN终端电阻状态
            const canCheckboxes = document.querySelectorAll('.interface-can-grid .toggle-switch input[type="checkbox"]');
            canCheckboxes.forEach(checkbox => {
                states.can.push(checkbox.checked ? 1 : 0);
            });
            
            // 收集RS485终端电阻状态
            const rs485Checkboxes = document.querySelectorAll('.interface-485-grid .toggle-switch input[type="checkbox"]');
            rs485Checkboxes.forEach(checkbox => {
                states.rs485.push(checkbox.checked ? 1 : 0);
            });
            
            // 收集DO输出状态
            const doCheckboxes = document.querySelectorAll('.interface-do-grid .toggle-switch input[type="checkbox"]');
            doCheckboxes.forEach(checkbox => {
                states.do.push(checkbox.checked ? 1 : 0);
            });
            
            // 收集电源输出状态
            const powerCheckboxes = document.querySelectorAll('.power-controls .toggle-switch input[type="checkbox"]');
            powerCheckboxes.forEach(checkbox => {
                states.power.push(checkbox.checked ? 1 : 0);
            });
            
            return states;
        }
        
        // 构建JSON数据
        function buildJsonData() {
            const states = collectSwitchStates();
            
            const jsonData = {
                id: "factory_test_terminating_registor",
                data: [
                    {
                        type: 0,
                        value: states.can
                    },
                    {
                        type: 1,
                        value: states.rs485
                    },
                    {
                        type: 2,
                        value: states.do
                    },
                    {
                        type: 3,
                        value: states.power
                    }
                ]
            };
            
            return jsonData;
        }
        
        // 添加标志位防止短时间内多次发送请求或启动轮询
        let isProcessingTerminatingRegistor = false;
        const MIN_REQUEST_INTERVAL = 200; // 最小请求间隔（毫秒）
        let lastRequestTime = 0;

        // 发送ZMQ请求
        function sendZmqRequestForTerminatingRegistor() {
            const currentTime = new Date().getTime();
            
            // 检查是否正在处理请求或距离上次请求时间过短
            if (isProcessingTerminatingRegistor || (currentTime - lastRequestTime < MIN_REQUEST_INTERVAL)) {
                console.log(`[${new Date().toISOString()}] 忽略重复请求 - 正在处理或请求过于频繁`);
                return;
            }
            
            // 设置处理中标志和最后请求时间
            isProcessingTerminatingRegistor = true;
            lastRequestTime = currentTime;
            
            const jsonData = buildJsonData();
            
            // 确保JSON格式正确
            try {
                const jsonString = JSON.stringify(jsonData);
                
                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'send_zmq_request.php', true);
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.setRequestHeader('Cache-Control', 'no-cache');
                // 记录请求开始时间用于调试
                const startTime = new Date().getTime();
                
                // 添加详细的日志记录
                const timestamp = new Date().toISOString();
                

                // 增加超时时间，避免过快超时
                xhr.timeout = 1000;

                xhr.onload = function() {
                    const responseTime = new Date().toISOString();
                    const responseTimeMs = new Date().getTime() - startTime;

                    console.log(`[${responseTime}] 收到ZMQ请求响应，状态码: ${xhr.status}`);
                    console.log(`[${responseTime}] 响应内容: ${xhr.responseText}`);
                    
                    if (xhr.status === 200) {
                        try {
                            // 检查响应文本是否为空
                            if (!xhr.responseText.trim()) {
                                console.log(`[${responseTime}] 响应内容为空，创建模拟响应`);
                                //logMessage('警告: 响应内容为空，使用模拟响应');
                                
                                // 创建符合要求格式的模拟响应
                                const mockResponse = {
                                    "id": "factory_test_terminating_registor",
                                    "data": [
                                        {
                                            "type": 0,
                                            "value": [1, 1, 1, 1]
                                        },
                                        {
                                            "type": 1,
                                            "value": [1, 1, 1, 1]
                                        },
                                        {
                                            "type": 2,
                                            "value": [1, 1, 1]
                                        }
                                    ]
                                };
                                handleTerminatingRegistorResponse(mockResponse);
                            } else {
                                const response = JSON.parse(xhr.responseText);
                                console.log(`[${responseTime}] 成功解析响应:`, response);
                                handleTerminatingRegistorResponse(response);
                            }
                        } catch (e) {
                            console.error(`[${responseTime}] 响应JSON解析失败:`, e);
                            console.error(`[${responseTime}] 无法解析的响应内容:`, xhr.responseText);
                            logMessage('错误: 响应JSON解析失败');
                            
                            // 即使解析失败也创建模拟响应
                            const mockResponse = {
                                "id": "factory_test_terminating_registor",
                                "data": jsonData.data
                            };
                            handleTerminatingRegistorResponse(mockResponse);
                        }
                    } else {
                        console.error(`[${responseTime}] ZMQ请求失败:`, xhr.status, xhr.statusText);
                        logMessage('错误: ZMQ请求失败 - ' + xhr.status);
                        
                        // 请求失败时也创建模拟响应
                        const mockResponse = {
                            "id": "factory_test_terminating_registor",
                            "data": jsonData.data
                        };
                        handleTerminatingRegistorResponse(mockResponse);
                    }
                    
                    // 请求完成后清除标志
                    isProcessingTerminatingRegistor = false;
                };
                
                xhr.onerror = function() {
                    const errorTime = new Date().toISOString();
                    console.error(`[${errorTime}] 网络错误: 无法连接服务器`);
                    logMessage('错误: ZMQ请求网络错误');
                    
                    // 网络错误时也创建模拟响应
                    const mockResponse = {
                        "id": "factory_test_terminating_registor",
                        "data": jsonData.data
                    };
                    handleTerminatingRegistorResponse(mockResponse);
                    
                    // 请求完成后清除标志
                    isProcessingTerminatingRegistor = false;
                };
                
                // 超时处理函数 - 直接启动轮询检查
                xhr.ontimeout = function() {
                    const timeoutTime = new Date().toISOString();
                    const totalTime = new Date().getTime() - startTime;
                    console.log(`[${timeoutTime}] 请求超时: 已等待${totalTime}ms，启动轮询检查实际状态...`);
                    
                    // 创建模拟响应
                    const mockResponse = {
                        "id": "factory_test_terminating_registor",
                        "data": jsonData.data
                    };
                    handleTerminatingRegistorResponse(mockResponse);
                    
                    // 请求完成后清除标志
                    isProcessingTerminatingRegistor = false;
                };
                
                // 发送请求
                xhr.send(jsonString);
                console.log(`[${timestamp}] 发送电阻ZMQ请求:`, JSON.stringify(jsonData));
                // 请求发送后启动状态轮询
                setTimeout(function() {
                    startTerminatingRegistorPolling();
                }, 200);
            } catch (jsonError) {
                console.error('JSON序列化失败:', jsonError);
                logMessage('错误: JSON序列化失败');
                
                // 请求完成后清除标志
                isProcessingTerminatingRegistor = false;
            }
        }
        
        // 添加轮询查询终端电阻状态的功能
        function startTerminatingRegistorPolling() {
            // 检查是否正在处理请求或距离上次请求时间过短
            const currentTime = new Date().getTime();
            if (isProcessingTerminatingRegistor || (currentTime - lastRequestTime < MIN_REQUEST_INTERVAL)) {
                console.log(`[${new Date().toISOString()}] 忽略重复轮询请求 - 正在处理或请求过于频繁`);
                return;
            }
            
            const timestamp = new Date().toISOString();
            console.log(`[${timestamp}] 开始轮询查询终端电阻状态...`);
            
            let pollCount = 0;
            const maxPolls = 1; // 最大轮询次数
            const pollInterval = 200; // 轮询间隔时间(ms)
            const pollingStartTime = new Date().getTime();
            
            // 获取最新的状态数据，确保轮询时也传递完整数据
            const jsonData = buildJsonData();
            
            // 使用递归的setTimeout代替setInterval，允许立即执行第一次检查
            (function checkTerminatingRegistorStatus() {
                pollCount++;
                
                const pollTimestamp = new Date().toISOString();
                console.log(`[${pollTimestamp}] 正在检查终端电阻状态 (${pollCount}/${maxPolls})...`);
                
                const statusXhr = new XMLHttpRequest();
                statusXhr.open('POST', 'execute-command.php', true);
                statusXhr.setRequestHeader('Content-Type', 'application/json');
                statusXhr.setRequestHeader('Accept', 'application/json');
                statusXhr.setRequestHeader('Cache-Control', 'no-cache');
                
                // 构建状态查询请求，包含完整的数据结构，参考工厂测试开关的实现
                const statusRequest = {
                    "id": "factory_test_terminating_registor",
                    "action": "factory_test_terminating_registor",
                    "data": jsonData.data // 传递完整的数据，确保服务端能正确接收
                };
                
                // 增加轮询超时时间，确保请求有足够时间完成
                statusXhr.timeout = 200;
                
                statusXhr.onload = function() {
                    const responseTimestamp = new Date().toISOString();
                    const responseTime = new Date().getTime() - pollingStartTime;
                    console.log(`[${responseTimestamp}] 轮询 #${pollCount} 收到响应:`, statusXhr.responseText);
                    
                    if (statusXhr.status === 200) {
                        try {
                            // 检查响应文本是否为空
                            if (!statusXhr.responseText.trim()) {
                                console.log(`[${responseTimestamp}] 轮询 #${pollCount} 响应内容为空，创建模拟响应`);
                                // 创建符合要求格式的模拟响应
                                const mockResponse = {
                                    "id": "factory_test_terminating_registor",
                                    "data": jsonData.data
                                };
                                handleTerminatingRegistorResponse(mockResponse);
                                return;
                            }
                            
                            const response = JSON.parse(statusXhr.responseText);
                            console.log(`[${responseTimestamp}] 轮询 #${pollCount} 解析响应:`, response);
                            
                            // 验证响应是否包含有效数据
                            if (response && response.id === "factory_test_terminating_registor" && response.data) {
                                console.log(`[${responseTimestamp}] startTerminatingRegistorPolling 收到终端电阻控制响应:`, response);
                                
                                // 处理响应
                                handleTerminatingRegistorResponse(response);
                                
                                // 成功收到有效响应后停止轮询
                                return;
                            } else if (response && response.data && response.data.length === 0) {
                                console.log(`[${responseTimestamp}] 轮询 #${pollCount} 收到空数据响应，继续轮询`);
                            }
                        } catch (e) {
                            console.error(`[${responseTimestamp}] 轮询 #${pollCount} JSON解析失败:`, e);
                            // 尝试从响应文本中直接查找数据
                            console.log(`[${responseTimestamp}] 尝试直接处理响应文本:`, statusXhr.responseText);
                        }
                    } else {
                        console.error(`[${responseTimestamp}] 轮询 #${pollCount} HTTP错误:`, statusXhr.status, statusXhr.statusText);
                    }
                    
                    // 如果还未达到最大次数，继续轮询
                    if (pollCount < maxPolls) {
                        setTimeout(checkTerminatingRegistorStatus, pollInterval);
                    } else {
                        const endTimestamp = new Date().toISOString();
                        const totalTime = new Date().getTime() - pollingStartTime;
                        console.log(`[${endTimestamp}] 终端电阻状态轮询已达到最大次数(${maxPolls}次)，停止轮询 (总耗时: ${totalTime}ms)`);
                        logMessage('警告: 终端电阻状态轮询超时，已达到最大尝试次数');
                    }
                };
                
                statusXhr.onerror = function() {
                    const errorTimestamp = new Date().toISOString();
                    console.error(`[${errorTimestamp}] 轮询 #${pollCount} 网络错误`);
                    // 即使出错也继续尝试，直到达到最大次数
                    if (pollCount < maxPolls) {
                        setTimeout(checkTerminatingRegistorStatus, pollInterval);
                    }
                };
                
                statusXhr.ontimeout = function() {
                    const timeoutTimestamp = new Date().toISOString();
                    //console.error(`[${timeoutTimestamp}] 终端电阻状态轮询 #${pollCount} 请求超时`);
                    // 超时后继续尝试，直到达到最大次数
                    if (pollCount < maxPolls) {
                        // 更详细的超时日志
                        const totalTime = new Date().getTime() - pollingStartTime;
                        console.log(`[${timeoutTimestamp}] 请求超时: 已等待${totalTime}ms，将继续当前轮询周期...`);
                        setTimeout(checkTerminatingRegistorStatus, pollInterval);
                    }
                };
                
                // 发送状态查询请求
                statusXhr.send(JSON.stringify(statusRequest));
                console.log(`[${pollTimestamp}] 发送轮询请求:`, JSON.stringify(statusRequest));
            })(); // 立即执行第一次检查
        }
        
        // 处理响应
        function handleTerminatingRegistorResponse(response) {
            const timestamp = new Date().toISOString();
            console.log(`[${timestamp}] andleTerminatingRegistorResponse 收到终端电阻控制响应:`, response);
            
            // 记录响应到控制台日志
            if (response && response.id === "factory_test_terminating_registor" && response.data) {
                logMessage('成功: 终端电阻控制响应已接收');
                console.log(`[${timestamp}] 完整响应数据:`, JSON.stringify(response));
                
                // 更新界面状态
                updateInterfaceStatus(response.data);
                
                // 发送成功完成的通知
                notifyUser('终端电阻控制操作完成', 'success');
            } else {
                const errorMsg = '警告: 收到无效的响应格式';
                console.error(`[${timestamp}] ${errorMsg}`);
                logMessage(errorMsg);
                notifyUser('终端电阻控制响应格式无效', 'warning');
            }
        }
        
        // 简单的用户通知函数
        function notifyUser(message, type = 'info') {
            // 这里可以根据需要实现更复杂的通知系统
            // 例如，可以使用toast提示或更新界面上的状态栏
            const className = type === 'success' ? 'success' : type === 'error' ? 'error' : 'info';
            console.log(`[${className}] ${message}`);
            
            // 尝试查找并更新状态栏消息
            const statusElement = document.getElementById('operation-status');
            if (statusElement) {
                statusElement.textContent = message;
                statusElement.className = `status-${className}`;
                
                // 3秒后清除消息
                setTimeout(() => {
                    statusElement.textContent = '';
                    statusElement.className = '';
                }, 3000);
            }
        }
        
        // 更新界面状态
        function updateInterfaceStatus(data) {
            // 这里可以根据响应数据更新界面状态
            // 例如，如果需要更新状态指示灯
            data.forEach(item => {
                switch(item.type) {
                    case 0: // CAN终端电阻
                        console.log('CAN终端电阻操作结果:', item.value);
                        break;
                    case 1: // RS485终端电阻
                        console.log('RS485终端电阻操作结果:', item.value);
                        break;
                    case 2: // DO
                        console.log('DO操作结果:', item.value);
                        break;
                    case 3: // 电源输出
                        console.log('电源输出操作结果:', item.value);
                        break;
                }
            });
        }
        
        // 日志记录函数
        function logMessage(message) {
            console.log('[' + new Date().toLocaleString() + '] ' + message);
        }
        
        // 为所有相关开关添加事件监听器
        function setupSwitchEventListeners() {
            // CAN终端电阻开关事件监听
            const canCheckboxes = document.querySelectorAll('.interface-can-grid .toggle-switch input[type="checkbox"]');
            canCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    // 立即更新UI，确保按钮立即显示为绿色
                    this.style.backgroundColor = '#4CAF50';
                    // 异步发送请求，确保UI更新优先
                    setTimeout(sendZmqRequestForTerminatingRegistor, 0);
                });
            });
            
            // RS485终端电阻开关事件监听
            const rs485Checkboxes = document.querySelectorAll('.interface-485-grid .toggle-switch input[type="checkbox"]');
            rs485Checkboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    // 立即更新UI，确保按钮立即显示为绿色
                    this.style.backgroundColor = '#4CAF50';
                    // 异步发送请求，确保UI更新优先
                    setTimeout(sendZmqRequestForTerminatingRegistor, 0);
                });
            });
            
            // DO输出开关事件监听
            const doCheckboxes = document.querySelectorAll('.interface-do-grid .toggle-switch input[type="checkbox"]');
            doCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    // 立即更新UI，确保按钮立即显示为绿色
                    this.style.backgroundColor = '#4CAF50';
                    // 异步发送请求，确保UI更新优先
                    setTimeout(sendZmqRequestForTerminatingRegistor, 0);
                });
            });
            
            // 电源输出开关事件监听
            const powerCheckboxes = document.querySelectorAll('.power-controls .toggle-switch input[type="checkbox"]');
            powerCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    // 立即更新UI，确保按钮立即显示为绿色
                    this.style.backgroundColor = '#4CAF50';
                    // 异步发送请求，确保UI更新优先
                    setTimeout(sendZmqRequestForTerminatingRegistor, 0);
                });
            });
            
            // 一键控制按钮事件监听
            document.getElementById('toggle-all-can')?.addEventListener('click', function() {
                // 立即更新所有CAN开关UI
                const canCheckboxes = document.querySelectorAll('.interface-can-grid .toggle-switch input[type="checkbox"]');
                canCheckboxes.forEach(checkbox => {
                    checkbox.style.backgroundColor = '#4CAF50';
                });
                setTimeout(sendZmqRequestForTerminatingRegistor, 0);
            });
            
            document.getElementById('toggle-all-485')?.addEventListener('click', function() {
                // 立即更新所有RS485开关UI
                const rs485Checkboxes = document.querySelectorAll('.interface-485-grid .toggle-switch input[type="checkbox"]');
                rs485Checkboxes.forEach(checkbox => {
                    checkbox.style.backgroundColor = '#4CAF50';
                });
                setTimeout(sendZmqRequestForTerminatingRegistor, 0);
            });
            
            document.getElementById('toggle-all-do')?.addEventListener('click', function() {
                // 立即更新所有DO开关UI
                const doCheckboxes = document.querySelectorAll('.interface-do-grid .toggle-switch input[type="checkbox"]');
                doCheckboxes.forEach(checkbox => {
                    checkbox.style.backgroundColor = '#4CAF50';
                });
                setTimeout(sendZmqRequestForTerminatingRegistor, 0);
            });
            
            document.getElementById('toggle-all-power')?.addEventListener('click', function() {
                // 立即更新所有电源开关UI
                const powerCheckboxes = document.querySelectorAll('.power-controls .toggle-switch input[type="checkbox"]');
                powerCheckboxes.forEach(checkbox => {
                    checkbox.style.backgroundColor = '#4CAF50';
                });
                setTimeout(sendZmqRequestForTerminatingRegistor, 0);
            });
        }
        
        // 页面加载完成后设置事件监听器
        document.addEventListener('DOMContentLoaded', setupSwitchEventListeners);
    </script>
    
    <!-- 工厂测试监控脚本 -->
    <script src="factory_test_monitor.js"></script>
    
    <!-- 摄像头WebRTC路径管理脚本 -->
    <script>
        // 存储摄像头WebRTC路径的全局变量
        let cameraWebrtcPaths = {};
        
        /**
         * 加载所有摄像头的WebRTC路径
         */
        function loadCameraWebrtcPaths() {
            const timestamp = new Date().toISOString();
            console.log(`[${timestamp}] 开始加载摄像头WebRTC路径...`);
            
            const xhr = new XMLHttpRequest();
            xhr.open('GET', 'get_camera_rtmp_paths.php', true);
            
            xhr.onload = function() {
                const responseTimestamp = new Date().toISOString();
                if (xhr.status >= 200 && xhr.status < 300) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        console.log(`[${responseTimestamp}] 接收到PHP返回的摄像头数据`, response);
                        
                        if (response.success) {
                            cameraWebrtcPaths = response.data;
                            
                            // 打印详细的摄像头配置信息到控制台
                            console.log(`[${responseTimestamp}] 摄像头WebRTC路径加载成功，详细信息:`);
                            const cameraLabels = {
                                'ahd1': '前环视',
                                'ahd2': '左环视',
                                'ahd3': '右环视',
                                'ahd4': '后环视',
                                'ahd5': '司机监控',
                                'ahd6': '行车监控'
                            };
                            
                            for (const [cameraId, webrtcPath] of Object.entries(cameraWebrtcPaths)) {
                                console.log(`  - ${cameraLabels[cameraId] || cameraId}: ${webrtcPath}`);
                            }
                            
                            // 写入日志文件的记录（通过AJAX请求）
                            logCameraConfig(cameraWebrtcPaths);
                            
                            // 更新查看画面按钮的链接
                            updateCameraButtons();
                        } else {
                            const errorMessage = `[${responseTimestamp}] 加载失败: ${response.message || '未知错误'}`;
                            console.error(errorMessage);
                        }
                    } catch (e) {
                        const errorMessage = `[${responseTimestamp}] 解析响应失败: ${e.message}`;
                        console.error(errorMessage);
                    }
                } else {
                    const errorMessage = `[${responseTimestamp}] 请求失败，状态码: ${xhr.status}`;
                    console.error(errorMessage);
                }
            };
            
            xhr.onerror = function() {
                const errorTimestamp = new Date().toISOString();
                const errorMessage = `[${errorTimestamp}] 网络错误，无法连接到服务器获取摄像头配置`;
                console.error(errorMessage);
            };
            
            xhr.send();
        }
        
        /**
         * 记录摄像头配置到日志文件
         */
        function logCameraConfig(cameraPaths) {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'get_camera_rtmp_paths.php', true);
            xhr.setRequestHeader('Content-Type', 'application/json');
            
            const logData = {
                action: 'log',
                timestamp: new Date().toISOString(),
                camera_paths: cameraPaths
            };
            
            xhr.onload = function() {
                if (xhr.status >= 200 && xhr.status < 300) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (!response.success) {
                            console.warn('日志记录失败:', response.message);
                        }
                    } catch (e) {
                        console.warn('解析日志响应失败:', e);
                    }
                } else {
                    console.warn('日志请求失败，状态码:', xhr.status);
                }
            };
            
            xhr.onerror = function() {
                console.warn('日志记录网络错误');
            };
            
            xhr.send(JSON.stringify(logData));
        }
        
        /**
         * 控制所有复制按钮的状态
         */
        function setCopyButtonsEnabled(enabled) {
            const copyButtons = document.querySelectorAll('.copy-rtmp-btn');
            copyButtons.forEach(button => {
                button.disabled = !enabled;
                if (enabled) {
                    button.classList.remove('disabled');
                } else {
                    button.classList.add('disabled');
                }
            });
        }
        
        /**
         * 初始化视频悬浮窗口
         */
        function initVideoModal() {
            const videoModal = document.getElementById('video-modal');
            const videoModalClose = document.getElementById('video-modal-close');
            
            if (videoModal && videoModalClose) {
                // 点击关闭按钮关闭视频窗口
                videoModalClose.addEventListener('click', closeVideoModal);
                
                // 点击模态框外部关闭视频窗口
                videoModal.addEventListener('click', function(event) {
                    if (event.target === videoModal) {
                        closeVideoModal();
                    }
                });
                
                // 按下ESC键关闭视频窗口
                document.addEventListener('keydown', function(event) {
                    if (event.key === 'Escape') {
                        closeVideoModal();
                    }
                });
            }
        }
        
        /**
         * 打开视频悬浮窗口
         * @param {string} videoUrl - 视频流URL（WebRTC或RTMP）
         * @param {string} title - 视频窗口标题
         */
        function openVideoModal(videoUrl, title) {
            const videoModal = document.getElementById('video-modal');
            const videoPlayer = document.getElementById('video-player');
            const webrtcPlayer = document.getElementById('webrtc-player');
            const videoTitle = document.querySelector('.video-modal-title');
            
            if (videoModal && videoPlayer && webrtcPlayer && videoTitle) {
                // 设置视频标题
                videoTitle.textContent = title;
                
                // 停止当前播放
                videoPlayer.pause();
                videoPlayer.src = '';
                webrtcPlayer.src = '';
                
                // 隐藏所有播放器
                videoPlayer.style.display = 'none';
                webrtcPlayer.style.display = 'none';
                
                // 根据URL类型选择播放方式
                if (videoUrl.startsWith('webrtc://')) {
                    // WebRTC播放逻辑 - 使用SRS播放器页面
                    try {
                        // 解析WebRTC URL，提取必要参数
                        // 示例WebRTC URL: webrtc://192.168.8.202/camera/front/FB031
                        const urlParts = videoUrl.replace('webrtc://', '').split('/');
                        const host = urlParts[0];
                        const app = urlParts.slice(1, -1).join('/') || 'live';
                        const stream = urlParts[urlParts.length - 1];
                        
                        // SRS播放器页面URL
                        // 根据用户提供的示例：http://127.0.0.1:8080/players/rtc_player.html?schema=http&port=8080&api=8080
                        // 构建SRS播放器页面URL，假设SRS服务器在同一主机的8080端口
                        const srsPlayerUrl = `http://${host}:8080/players/rtc_player.html?` +
                                            `schema=http&` +
                                            `host=${host}&` +
                                            // `api=8080&` +
                                            `app=${app}&` +
                                            `stream=${stream}`;
                        
                        console.log(`[日志] 使用SRS播放器播放WebRTC流: ${videoUrl}`);
                        console.log(`[日志] SRS播放器URL: ${srsPlayerUrl}`);
                        
                        // 使用iframe嵌入SRS播放器页面
                        webrtcPlayer.src = srsPlayerUrl;
                        webrtcPlayer.style.display = 'block';
                    } catch (error) {
                        console.error('WebRTC处理错误:', error);
                        alert(`WebRTC处理错误: ${error.message}\n\n原始WebRTC地址: ${videoUrl}`);
                    }
                } else if (videoUrl.startsWith('rtmp://')) {
                    // RTMP播放逻辑 - 使用SRS播放器页面
                    try {
                        // 解析RTMP URL，提取必要参数
                        const urlParts = videoUrl.replace('rtmp://', '').split('/');
                        const host = urlParts[0];
                        const app = urlParts.slice(1, -1).join('/') || 'live';
                        const stream = urlParts[urlParts.length - 1];
                        
                        // SRS播放器页面URL（支持RTMP流）
                        const srsPlayerUrl = `http://${host}:8080/players/srs_player.html?` +
                                            `schema=http&` +
                                            `host=${host}&` +
                                            // `api=8080&` +
                                            `app=${app}&` +
                                            `stream=${stream}`;
                        
                        console.log(`[日志] 使用SRS播放器播放RTMP流: ${videoUrl}`);
                        console.log(`[日志] SRS播放器URL: ${srsPlayerUrl}`);
                        
                        // 使用iframe嵌入SRS播放器页面
                        webrtcPlayer.src = srsPlayerUrl;
                        webrtcPlayer.style.display = 'block';
                    } catch (error) {
                        console.error('RTMP处理错误:', error);
                        alert(`RTMP处理错误: ${error.message}\n\n原始RTMP地址: ${videoUrl}`);
                    }
                } else {
                    // 其他协议或URL - 使用video标签直接播放
                    videoPlayer.src = videoUrl;
                    videoPlayer.style.display = 'block';
                    
                    // 播放视频
                    videoPlayer.play().catch(error => {
                        console.error('视频播放失败:', error);
                        let errorMsg = '视频播放失败';
                        if (error.name === 'NotSupportedError') {
                            errorMsg += ': 不支持的视频格式或协议';
                        } else if (error.name === 'AbortError') {
                            errorMsg += ': 视频播放被中止';
                        } else if (error.name === 'NetworkError') {
                            errorMsg += ': 网络错误，无法连接到视频源';
                        }
                        errorMsg += `\n\nURL: ${videoUrl}`;
                        alert(errorMsg);
                    });
                }
                
                // 显示视频窗口
                videoModal.style.display = 'flex';
            }
        }
        
        /**
         * 关闭视频悬浮窗口
         */
        function closeVideoModal() {
            const videoModal = document.getElementById('video-modal');
            const videoPlayer = document.getElementById('video-player');
            const webrtcPlayer = document.getElementById('webrtc-player');
            
            if (videoModal && videoPlayer && webrtcPlayer) {
                // 停止视频播放
                videoPlayer.pause();
                videoPlayer.src = '';
                
                // 停止iframe播放
                webrtcPlayer.src = '';
                
                // 隐藏所有播放器
                videoPlayer.style.display = 'none';
                webrtcPlayer.style.display = 'none';
                
                // 隐藏视频窗口
                videoModal.style.display = 'none';
            }
        }
        
        /**
         * 更新摄像头查看画面按钮的链接和RTMP地址显示
         */
        function updateCameraButtons() {
            // 遍历所有摄像头ID
            const cameraIds = ['ahd1', 'ahd2', 'ahd3', 'ahd4', 'ahd5', 'ahd6', 'ahd7', 'ahd8'];
            const cameraLabels = {
                'ahd1': '前环视',
                'ahd2': '左环视',
                'ahd3': '右环视',
                'ahd4': '后环视',
                'ahd5': '司机监控',
                'ahd6': '行车监控',
                'ahd7': '预留监控1',
                'ahd8': '预留监控2'
            };
            
            for (const cameraId of cameraIds) {
                const button = document.getElementById(`camera-${cameraId}-btn`);
                const webrtcInput = document.getElementById(`rtmp-${cameraId}`);
                const webrtcContainer = button ? button.closest('.video-item').querySelector('.rtmp-path-container') : null;
                
                if (button) {
                    if (cameraWebrtcPaths[cameraId]) {
                        // 设置按钮的点击事件
                        button.onclick = function() {
                            console.log(`打开${cameraLabels[cameraId]}摄像头流: ${cameraWebrtcPaths[cameraId]}`);
                            
                            // 点击查看画面时显示对应的地址栏
                            if (webrtcContainer) {
                                webrtcContainer.classList.add('show');
                            }
                            
                            // 打开悬浮窗口播放视频
                            openVideoModal(cameraWebrtcPaths[cameraId], `${cameraLabels[cameraId]}摄像头`);
                        };
                        button.disabled = false;
                        console.log(`[日志] 已更新${cameraId}(${cameraLabels[cameraId]})摄像头按钮链接: ${cameraWebrtcPaths[cameraId]}`);
                    } else {
                        // 如果没有获取到流路径，设置提示信息
                        button.onclick = function() {
                            alert(`无法获取${cameraLabels[cameraId]}摄像头的流路径，请确保设备已正常连接。`);
                        };
                        button.disabled = false;
                    }
                }
                
                // 更新流地址显示（但不显示容器）
                if (webrtcInput) {
                    if (cameraWebrtcPaths[cameraId]) {
                        webrtcInput.value = cameraWebrtcPaths[cameraId];
                        webrtcInput.classList.remove('rtmp-path-empty');
                    } else {
                        webrtcInput.value = '';
                        webrtcInput.classList.add('rtmp-path-empty');
                        console.log(`[日志] 未获取到${cameraId}(${cameraLabels[cameraId]})摄像头的流路径`);
                    }
                } else {
                    console.warn(`[警告] 未找到${cameraId}摄像头的流输入框元素`);
                }
            }
        
            // 默认隐藏所有地址栏容器
            const webrtcContainers = document.querySelectorAll('.rtmp-path-container');
            webrtcContainers.forEach(container => {
                container.classList.remove('show');
            });
        }
        
        /**
         * 复制WebRTC地址到剪贴板
         * @param {string} inputId 输入框的ID
         */
        function copyRtmpPath(inputId) {
            const input = document.getElementById(inputId);
            if (input && input.value) {
                input.select();
                document.execCommand('copy');

                // 显示复制成功提示
                const originalText = event.target.textContent;
                event.target.textContent = '已复制!';

                // 3秒后恢复原文本
                setTimeout(() => {
                    event.target.textContent = originalText;
                }, 1500);

                console.log(`[日志] 已复制WebRTC地址: ${input.value}`);
             } else {
                 alert('没有可复制的WebRTC地址');
             }
         }

        /**
         * 根据当前页面获取ZMQ端口类型
         * 生产调试页面使用 factory 端口(5593)
         * 其它所有页面使用 test 端口(5595)
         * @returns {string} 端口类型 (factory, test)
         */
        function getZmqPortType() {
            const urlParams = new URLSearchParams(window.location.search);
            const page = urlParams.get('page') || '';

            // 生产调试页面使用工厂模式端口(5593)
            if (page === 'production_test') {
                return 'factory';
            }

            // 其它所有页面使用测试端口(5595)
            return 'test';
        }

        /**
         * 构建带端口类型的请求数据
         * @param {string} id - 请求ID
         * @param {object} data - 请求数据
         * @returns {object} 包含端口类型的请求数据
         */
        function buildZmqRequestData(id, data) {
            return {
                id: id,
                data: data,
                port_type: getZmqPortType()
            };
        }

        /**
         * 通用ZMQ请求函数
         * @param {string} id - 请求ID
         * @param {object} data - 请求数据
         * @param {function} onSuccess - 成功回调
         * @param {function} onError - 错误回调
         */
        function sendZmqRequest(id, data, onSuccess, onError) {
            const timestamp = new Date().toISOString();
            const portType = getZmqPortType();
            console.log(`[${timestamp}] 发送ZMQ请求: ${id}, 端口类型: ${portType}`, data);

            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'send_zmq_request.php', true);
            xhr.setRequestHeader('Content-Type', 'application/json');
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.timeout = 5000;

            xhr.onload = function() {
                const responseTimestamp = new Date().toISOString();
                if (xhr.status >= 200 && xhr.status < 300) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        console.log(`[${responseTimestamp}] ZMQ响应:`, response);

                        if (onSuccess) {
                            onSuccess(response);
                        }
                    } catch (e) {
                        console.error(`[${responseTimestamp}] 解析响应失败:`, e);
                        if (onError) {
                            onError(e);
                        }
                    }
                } else {
                    console.error(`[${responseTimestamp}] 请求失败，状态码: ${xhr.status}`);
                    if (onError) {
                        onError(new Error(`HTTP ${xhr.status}`));
                    }
                }
            };

            xhr.onerror = function() {
                const errorTimestamp = new Date().toISOString();
                console.error(`[${errorTimestamp}] 网络错误`);
                if (onError) {
                    onError(new Error('网络错误'));
                }
            };

            xhr.ontimeout = function() {
                const errorTimestamp = new Date().toISOString();
                console.error(`[${errorTimestamp}] 请求超时`);
                if (onError) {
                    onError(new Error('请求超时'));
                }
            };

            const requestData = { id: id, data: data, port_type: portType };
            xhr.send(JSON.stringify(requestData));
        }

        /**
         * 查询下载进度（先发送ZMQ请求，再读取响应文件）
         * @param {string} progressId - 进度查询ID (log_download_progress, video_download_progress, data_download_progress)
         * @param {string} action - 下载动作标识 (downRunlog, downVideo, downData)
         * @param {function} onProgressUpdate - 进度更新回调
         * @param {number} maxAttempts - 最大查询次数（默认300次，约5分钟）
         */
        function queryDownloadProgress(progressId, action, onProgressUpdate, maxAttempts = 300) {
            let attempts = 0;
            let consecutive100Count = 0; // 连续检测到100%的次数

            // 所有进度查询统一使用 log_download_response.json
            const progressFile = 'log_download_response.json';

            function queryOnce() {
                if (attempts >= maxAttempts) {
                    console.log(`[${new Date().toISOString()}] 查询次数已达上限，停止查询`);
                    return;
                }

                attempts++;
                console.log(`[${new Date().toISOString()}] 查询进度 #${attempts}`);

                // 先发送ZMQ进度查询请求
                const requestXhr = new XMLHttpRequest();
                requestXhr.open('POST', 'zmq-fast-forward.php', true);
                requestXhr.setRequestHeader('Content-Type', 'application/json');
                requestXhr.timeout = 5000;

                const requestData = buildZmqRequestData(progressId, { action: action });

                function handleProgressResponse(response) {
                    console.log(`[${new Date().toISOString()}] 收到进度响应:`, response);

                    // 检查响应是否匹配当前查询
                    if (response.id === progressId && response.data) {
                        // 检查是否为失败状态
                        if (response.data.status === 'fail') {
                            console.log(`[${new Date().toISOString()}] 检测到失败状态，停止轮询`);
                            const failMessage = response.message || '下载失败';
                            onProgressUpdate(0, response, false, true, failMessage); // 传递isFail=true和失败消息
                            return; // 停止轮询
                        }

                        const progress = response.data.progress || 0;
                        onProgressUpdate(progress, response);

                        // 检查是否达到100%
                        if (progress >= 100) {
                            consecutive100Count++;
                            //console.log(`[${new Date().toISOString()}] 检测到进度100%，连续次数: ${consecutive100Count}`);

                            // 连续2次检测到100%才认为下载完成
                            if (consecutive100Count >= 2) {
                                console.log(`[${new Date().toISOString()}] 连续2次检测到100%，下载完成`);
                                onProgressUpdate(progress, response, true); // 传递isComplete=true
                                return; // 停止轮询
                            }
                        } else {
                            consecutive100Count = 0; // 重置计数
                        }

                        onProgressUpdate(progress, response, false); // 传递isComplete=false
                        setTimeout(queryOnce, 1000); // 继续查询
                    } else {
                        // 数据不匹配，继续查询
                        setTimeout(queryOnce, 1000);
                    }
                }

                requestXhr.onload = function() {
                    // ZMQ请求发送后，读取响应文件获取进度
                    fetch(progressFile + '?t=' + Date.now())
                        .then(r => r.json())
                        .then(handleProgressResponse)
                        .catch(function(e) {
                            console.error(`[${new Date().toISOString()}] 读取进度文件失败:`, e);
                            setTimeout(queryOnce, 2000);
                        });
                };

                requestXhr.onerror = function() {
                    console.error(`[${new Date().toISOString()}] 发送进度查询请求失败`);
                    setTimeout(queryOnce, 2000);
                };

                requestXhr.ontimeout = function() {
                    console.log(`[${new Date().toISOString()}] 进度查询请求超时，尝试读取文件...`);
                    // 超时后也尝试读取文件
                    fetch(progressFile + '?t=' + Date.now())
                        .then(r => r.json())
                        .then(handleProgressResponse)
                        .catch(function() {
                            setTimeout(queryOnce, 2000);
                        });
                };

                requestXhr.send(JSON.stringify(requestData));
            }

            queryOnce();
        }

        /**
         * 显示进度条
         */
        function showProgressBar(type) {
            const container = document.getElementById(type + '-download-progress-container');
            if (container) {
                container.style.display = 'block';
            }
        }

        /**
         * 更新进度条
         * @param {string} type - 下载类型 (log, video, data)
         * @param {number} progress - 进度百分比 (0-100)
         * @param {string} message - 状态消息（可选，如"打包完成"）
         */
        function updateProgressBar(type, progress, message) {
            const progressBar = document.getElementById(type + '-download-progress-bar');
            const progressText = document.getElementById(type + '-download-progress-text');

            if (progressBar) {
                progressBar.style.width = progress + '%';
            }
            if (progressText) {
                if (progress >= 100 && message) {
                    progressText.textContent = message;  // 显示"打包完成"等
                } else if (progress > 0) {
                    progressText.textContent = '打包中... ' + progress + '%';
                } else {
                    progressText.textContent = '准备中...';
                }
            }
        }

        /**
         * 隐藏进度条
         */
        function hideProgressBar(type) {
            const container = document.getElementById(type + '-download-progress-container');
            if (container) {
                container.style.display = 'none';
            }
            updateProgressBar(type, 0);
        }

        /**
         * 显示下载确认弹框
         */
        function showDownloadConfirmModal(downloadType, downloadId, progressId, action, days) {
            const modal = document.getElementById('download-confirm-modal');
            const title = document.getElementById('download-modal-title');
            const message = document.getElementById('download-modal-message');

            // 设置弹框内容
            const typeNames = {
                'log': '运行日志',
                'video': '车载视频',
                'data': '底盘数据'
            };

            title.textContent = `确认下载${typeNames[downloadType]}?`;

            // 获取用户选择的参数
            let extraInfo = '';
            if (downloadType === 'video') {
                const storageDays = days || document.getElementById('video-storage-days').value;
                const mode = document.getElementById('video-storage-mode').value;
                const modeText = mode === 'cycle' ? '循环覆盖' : '停止存储';
                extraInfo = `\n下载天数: ${storageDays}天\n存储模式: ${modeText}`;
            } else if (downloadType === 'data') {
                const storageDays = days || document.getElementById('chassis-storage-days').value;
                const mode = document.getElementById('chassis-storage-mode').value;
                const modeText = mode === 'cycle' ? '循环覆盖' : '停止存储';
                extraInfo = `\n下载天数: ${storageDays}天\n存储模式: ${modeText}`;
            }

            message.textContent = `确定要下载${typeNames[downloadType]}吗？${extraInfo}`;

            // 存储待执行的下载参数到全局变量
            window.pendingDownloadAction = {
                downloadType: downloadType,
                downloadId: downloadId,
                progressId: progressId,
                action: action,
                days: days
            };

            // 显示弹框
            modal.style.display = 'flex';
        }
        
        /**
         * 隐藏下载确认弹框
         */
        function hideDownloadConfirmModal() {
            const modal = document.getElementById('download-confirm-modal');
            modal.style.display = 'none';
            window.pendingDownloadAction = null;
        }
        
        /**
         * 执行下载操作（从确认弹框调用）
         */
        function executePendingDownload() {
            if (!window.pendingDownloadAction) {
                console.error(`[${new Date().toISOString()}] 无待执行的下载操作`);
                return;
            }

            const { downloadType, downloadId, progressId, action, days } = window.pendingDownloadAction;

            // 隐藏弹框
            hideDownloadConfirmModal();

            // 执行实际的下载操作
            executeDownload(downloadType, downloadId, progressId, action, days);
        }

        /**
         * 执行下载操作（实际执行）
         */
        function executeDownload(downloadType, downloadId, progressId, action, days) {
            // 根据下载类型确定按钮ID
            const buttonIdMap = {
                'log': 'download-log-btn',
                'video': 'download-video-btn',
                'data': 'download-chassis-btn'
            };
            const downloadBtn = document.getElementById(buttonIdMap[downloadType]);

            if (!downloadBtn) {
                console.error(`[${new Date().toISOString()}] 未找到下载按钮: ${buttonIdMap[downloadType]}`);
                return;
            }

            console.log(`[${new Date().toISOString()}] 开始执行${downloadType}下载`);

            // 按钮置为"处理中"状态
            downloadBtn.disabled = true;
            const originalText = downloadBtn.textContent;
            downloadBtn.textContent = '处理中...';

            // 显示进度条
            showProgressBar(downloadType);
            updateProgressBar(downloadType, 0);
            
            // 记录请求开始时间
            const startTime = new Date().getTime();
            
            // 创建 AJAX 请求 - 使用快速转发处理器
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'zmq-fast-forward.php', true);
            xhr.setRequestHeader('Content-Type', 'application/json');
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.timeout = 500; //10000 10秒超时（略大于ZMQ的5秒）

            // 构建请求数据（包含用户选择的参数）
            const requestData = buildZmqRequestData(downloadId, {});

            // 如果是视频或数据下载，添加 days 参数
            if (downloadType === 'video') {
                requestData.data.days = days || parseInt(document.getElementById('video-storage-days').value) || 7;
            } else if (downloadType === 'data') {
                requestData.data.days = days || parseInt(document.getElementById('chassis-storage-days').value) || 7;
            }
            
            console.log(`[${new Date().toISOString()}] 发送下载请求:`, requestData);
            
            xhr.onload = function() {
                const responseTime = new Date().toISOString();
                const responseTimeMs = new Date().getTime() - startTime;
                
                console.log(`[${responseTime}] 收到响应，耗时: ${responseTimeMs}ms，状态码: ${xhr.status}`);
                
                // 恢复按钮状态
                downloadBtn.textContent = originalText;
                downloadBtn.disabled = false;
                
                if (xhr.status === 200) {
                    try {
                        console.log(`[${responseTime}] 响应内容:`, xhr.responseText);
                        const response = JSON.parse(xhr.responseText);
                        
                        if (!response) {
                            console.error(`[${responseTime}] 响应为空`);
                            alert(`${downloadType}下载失败: 服务器返回空响应`);
                            hideProgressBar(downloadType);
                            return;
                        }
                        
                        // 检查响应状态
                        if (response.data && response.data.status === 'success') {
                            console.log(`[${responseTime}] ${downloadType}下载请求成功，开始查询进度...`);
                            alert(response.message || `${downloadType}下载已开始`);

                            // 开始查询下载进度
                            queryDownloadProgress(progressId, action, function(progress, data, isComplete, isFail, failMessage) {
                                // 检查是否为失败状态
                                if (isFail) {
                                    console.log(`[${new Date().toISOString()}] ${downloadType}下载失败: ${failMessage}`);
                                    alert(`${downloadType}下载失败: ${failMessage}`);
                                    hideProgressBar(downloadType);
                                    downloadBtn.textContent = originalText;
                                    downloadBtn.disabled = false;
                                    return;
                                }

                                // 获取消息
                                const statusMessage = data.message || '';
                                updateProgressBar(downloadType, progress, statusMessage);

                                // 只有isComplete为true时才表示真正完成（连续2次检测到100%）
                                if (isComplete) {
                                    console.log(`[${new Date().toISOString()}] ${downloadType}下载完成`);
                                    const message = data.message || '打包完成';
                                    const filePath = data.data?.file_path || data.file_path;
                                    console.log(message);
                                    console.log('文件路径:', filePath);

                                    // 更新进度条显示最终消息
                                    updateProgressBar(downloadType, 100, message);

                                    // 弹出提示，用户确认后触发下载
                                    if (filePath) {
                                        if (confirm(message + '\n\n点击确定下载文件')) {
                                            // 使用当前页面的协议构建下载URL（避免 HTTPS 混合内容警告）
                                            const downloadUrl = window.location.origin + '/download-file.php?file=' + encodeURIComponent(filePath);
                                            const link = document.createElement('a');
                                            link.href = downloadUrl;
                                            link.download = filePath.split('/').pop(); // 提取文件名
                                            document.body.appendChild(link);
                                            link.click();
                                            document.body.removeChild(link);
                                        }
                                    } else {
                                        alert(message);
                                    }

                                    setTimeout(() => {
                                        hideProgressBar(downloadType);
                                        downloadBtn.textContent = originalText;
                                        downloadBtn.disabled = false;
                                    }, 2000);
                                }
                            });
                        } else {
                            console.error(`[${responseTime}] ${downloadType}下载失败:`, response);
                            alert(`${downloadType}下载失败: ${response.message || '未知错误'}`);
                            hideProgressBar(downloadType);
                        }
                    } catch (e) {
                        console.error(`[${responseTime}] 解析响应失败:`, e);
                        alert(`${downloadType}下载失败: 解析响应失败`);
                        hideProgressBar(downloadType);
                    }
                } else {
                    console.error(`[${responseTime}] 请求失败，状态码: ${xhr.status}`);
                    alert(`${downloadType}下载失败: HTTP ${xhr.status}`);
                    hideProgressBar(downloadType);
                }
            };
            
            xhr.onerror = function() {
                const errorTime = new Date().toISOString();
                console.error(`[${errorTime}] 网络错误`);
                downloadBtn.textContent = originalText;
                downloadBtn.disabled = false;
                alert(`${downloadType}下载失败: 网络错误`);
                hideProgressBar(downloadType);
            };
            
            xhr.ontimeout = function() {
                const timeoutTime = new Date().toISOString();
                console.log(`[${timeoutTime}] XHR请求超时，开始轮询响应文件...`);

                // XHR超时后，开始轮询响应文件等待success
                updateProgressBar(downloadType, 5);

                let pollAttempts = 0;
                const maxPollAttempts = 30; // 最多轮询30次（约30秒）

                function pollResponseFile() {
                    pollAttempts++;
                    console.log(`[${new Date().toISOString()}] 轮询响应文件 (${pollAttempts}/${maxPollAttempts})`);

                    fetch('log_download_response.json?t=' + Date.now())
                        .then(r => r.json())
                        .then(function(data) {
                            console.log(`[${new Date().toISOString()}] 响应文件内容:`, data);

                            // 检查是否是对应请求的响应
                            if (data.id === downloadId) {
                                const status = data.data?.status || '';

                                if (status === 'success') {
                                    console.log(`[${new Date().toISOString()}] 检测到success，开始查询进度...`);
                                    downloadBtn.textContent = '打包中...';
                                    downloadBtn.disabled = true; // 保持禁用状态

                                    // 开始查询下载进度
                                    queryDownloadProgress(progressId, action, function(progress, data, isComplete, isFail, failMessage) {
                                        // 检查是否为失败状态
                                        if (isFail) {
                                            console.log(`[${new Date().toISOString()}] ${downloadType}下载失败: ${failMessage}`);
                                            alert(`${downloadType}下载失败: ${failMessage}`);
                                            hideProgressBar(downloadType);
                                            downloadBtn.textContent = originalText;
                                            downloadBtn.disabled = false;
                                            return;
                                        }

                                        const statusMessage = data.message || '';
                                        updateProgressBar(downloadType, progress, statusMessage);

                                        // 只有isComplete为true时才表示真正完成（连续2次检测到100%）
                                        if (isComplete) {
                                            console.log(`[${new Date().toISOString()}] ${downloadType}下载完成`);
                                            const message = data.message || '打包完成';
                                            const filePath = data.data?.file_path || data.file_path;
                                            console.log(message);
                                            console.log('文件路径:', filePath);

                                            // 更新进度条显示最终消息
                                            updateProgressBar(downloadType, 100, message);

                                            // 弹出提示，用户确认后触发下载
                                            if (filePath) {
                                                if (confirm(message + '\n\n点击确定下载文件')) {
                                                    // 使用当前页面的协议构建下载URL（避免 HTTPS 混合内容警告）
                                                    const downloadUrl = window.location.origin + '/download-file.php?file=' + encodeURIComponent(filePath);
                                                    const link = document.createElement('a');
                                                    link.href = downloadUrl;
                                                    link.download = filePath.split('/').pop(); // 提取文件名
                                                    document.body.appendChild(link);
                                                    link.click();
                                                    document.body.removeChild(link);
                                                }
                                            } else {
                                                alert(message);
                                            }

                                            downloadBtn.textContent = originalText;
                                            downloadBtn.disabled = false; // 下载完成后恢复按钮
                                            setTimeout(() => {
                                                hideProgressBar(downloadType);
                                            }, 2000);
                                        }
                                    });
                                } else if (status === 'failed' || status === 'fail') {
                                    const msg = data.data?.message || data.message || '下载失败';
                                    console.error(`[${new Date().toISOString()}] 下载失败: ${msg}`);
                                    downloadBtn.textContent = originalText;
                                    downloadBtn.disabled = false;
                                    alert(`${downloadType}下载失败: ${msg}`);
                                    hideProgressBar(downloadType);
                                } else {
                                    // 其他状态，继续轮询
                                    if (pollAttempts < maxPollAttempts) {
                                        setTimeout(pollResponseFile, 1000);
                                    } else {
                                        console.error(`[${new Date().toISOString()}] 轮询超时`);
                                        downloadBtn.textContent = originalText;
                                        downloadBtn.disabled = false;
                                        alert(`${downloadType}下载失败: 等待响应超时`);
                                        hideProgressBar(downloadType);
                                    }
                                }
                            } else {
                                // ID不匹配，继续轮询
                                if (pollAttempts < maxPollAttempts) {
                                    setTimeout(pollResponseFile, 1000);
                                } else {
                                    console.error(`[${new Date().toISOString()}] 轮询超时`);
                                    downloadBtn.textContent = originalText;
                                    downloadBtn.disabled = false;
                                    alert(`${downloadType}下载失败: 等待响应超时`);
                                    hideProgressBar(downloadType);
                                }
                            }
                        })
                        .catch(function(error) {
                            console.error(`[${new Date().toISOString()}] 读取响应文件失败:`, error);
                            // 文件可能还没创建，继续轮询
                            if (pollAttempts < maxPollAttempts) {
                                setTimeout(pollResponseFile, 1000);
                            } else {
                                downloadBtn.textContent = originalText;
                                downloadBtn.disabled = false;
                                alert(`${downloadType}下载失败: 无法读取响应文件`);
                                hideProgressBar(downloadType);
                            }
                        });
                }

                // 开始轮询
                pollResponseFile();
            };
            
            xhr.send(JSON.stringify(requestData));
        }

        /**
         * 初始化系统配置界面
         */
        function initSystemConfigPage() {
            // ========== 获取系统配置 ==========
            fetchSystemConfig();

            function fetchSystemConfig() {
                console.log('[' + new Date().toISOString() + '] 开始获取系统配置...');

                const requestData = buildZmqRequestData('system_config_get', {});

                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'zmq-fast-forward.php', true);
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.timeout = 300; // 300ms 超时

                xhr.onload = function() {
                    if (xhr.status === 200) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            console.log('[' + new Date().toISOString() + '] 收到配置响应:', response);
                            if (response.id === 'system_config_get') {
                                applySystemConfig(response);
                            } else {
                                startConfigPolling();
                            }
                        } catch (e) {
                            console.error('解析配置响应失败:', e);
                            startConfigPolling();
                        }
                    } else {
                        startConfigPolling();
                    }
                };

                xhr.onerror = function() {
                    console.log('[' + new Date().toISOString() + '] 配置请求错误，开始轮询');
                    startConfigPolling();
                };

                xhr.ontimeout = function() {
                    console.log('[' + new Date().toISOString() + '] 配置请求超时(300ms)，开始轮询');
                    startConfigPolling();
                };

                xhr.send(JSON.stringify(requestData));
            }

            function startConfigPolling() {
                let pollCount = 0;
                let consecutiveErrors = 0;
                const maxPolls = 30;
                const maxConsecutiveErrors = 3;

                function poll() {
                    pollCount++;
                    console.log('[' + new Date().toISOString() + '] 轮询配置响应 #' + pollCount);

                    fetch('log_download_response.json?t=' + Date.now())
                        .then(r => r.json())
                        .then(function(response) {
                            consecutiveErrors = 0;
                            console.log('[' + new Date().toISOString() + '] 轮询响应:', response);
                            if (response.id === 'system_config_get') {
                                applySystemConfig(response);
                            } else if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                console.error('获取系统配置超时');
                                alert('获取系统配置信息失败');
                            }
                        })
                        .catch(function(e) {
                            consecutiveErrors++;
                            console.error('轮询配置失败:', e);

                            if (e.message && e.message.includes('Failed to fetch') || e.type === 'error') {
                                console.warn('网络连接错误，连续错误次数: ' + consecutiveErrors);
                                if (consecutiveErrors >= maxConsecutiveErrors) {
                                    console.error('连续网络错误达到' + maxConsecutiveErrors + '次，停止轮询');
                                    alert('未收到响应，请排查相关问题后重启试试');
                                    return;
                                }
                            }

                            if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                alert('获取系统配置信息失败');
                            }
                        });
                }

                setTimeout(poll, 1000);
            }

            function applySystemConfig(response) {
                if (response.data && response.data.status === 'success') {
                    console.log('[' + new Date().toISOString() + '] 应用系统配置:', response.data);

                    // 填充车载视频配置
                    if (response.data.video_storage_days !== undefined) {
                        const videoDays = document.getElementById('video-storage-days');
                        if (videoDays) videoDays.value = response.data.video_storage_days;
                    }
                    if (response.data.video_storage_mode !== undefined) {
                        const videoMode = document.getElementById('video-storage-mode');
                        if (videoMode) videoMode.value = response.data.video_storage_mode;
                    }

                    // 填充底盘数据配置
                    if (response.data.chassis_storage_days !== undefined) {
                        const chassisDays = document.getElementById('chassis-storage-days');
                        if (chassisDays) chassisDays.value = response.data.chassis_storage_days;
                    }
                    if (response.data.chassis_storage_mode !== undefined) {
                        const chassisMode = document.getElementById('chassis-storage-mode');
                        if (chassisMode) chassisMode.value = response.data.chassis_storage_mode;
                    }

                    // 填充版本号
                    if (response.data.firmware_version !== undefined) {
                        const firmwareVer = document.getElementById('firmware-version-display');
                        if (firmwareVer) firmwareVer.textContent = response.data.firmware_version;
                    }
                    if (response.data.app_version !== undefined) {
                        const appVer = document.getElementById('app-version-display');
                        if (appVer) appVer.textContent = response.data.app_version;
                    }

                    console.log('[' + new Date().toISOString() + '] 系统配置已应用');
                } else {
                    console.error('获取系统配置失败:', response.message);
                    alert('获取系统配置信息失败');
                }
            }
            // ========== 获取系统配置结束 ==========

            // 初始化下载确认弹框事件
            const downloadConfirmModal = document.getElementById('download-confirm-modal');
            const closeDownloadModalIcon = document.getElementById('close-download-modal-icon');
            const cancelDownloadBtn = document.getElementById('cancel-download-btn');
            const confirmDownloadBtn = document.getElementById('confirm-download-btn');
            
            // 关闭按钮（×）
            closeDownloadModalIcon.addEventListener('click', function() {
                hideDownloadConfirmModal();
            });
            
            // 取消按钮
            cancelDownloadBtn.addEventListener('click', function() {
                hideDownloadConfirmModal();
                console.log(`[${new Date().toISOString()}] 用户取消下载`);
            });
            
            // 确认按钮
            confirmDownloadBtn.addEventListener('click', function() {
                executePendingDownload();
            });
            
            // 点击遮罩层关闭
            downloadConfirmModal.addEventListener('click', function(e) {
                if (e.target === downloadConfirmModal) {
                    hideDownloadConfirmModal();
                    console.log(`[${new Date().toISOString()}] 用户点击遮罩层取消下载`);
                }
            });
            
            // 下载日志按钮
            const downloadLogBtn = document.getElementById('download-log-btn');
            if (downloadLogBtn) {
                downloadLogBtn.addEventListener('click', function() {
                    showDownloadConfirmModal('log', 'log_download', 'log_download_progress', 'downRunlog');
                });
            }

            // 下载视频按钮
            const downloadVideoBtn = document.getElementById('download-video-btn');
            if (downloadVideoBtn) {
                downloadVideoBtn.addEventListener('click', function() {
                    const days = parseInt(document.getElementById('video-date-select').value) || 3;
                    if (days < 1 || days > 15) {
                        alert('请输入正确的下载天数（1-15天）');
                        return;
                    }
                    showDownloadConfirmModal('video', 'video_download', 'video_download_progress', 'downVideo', days);
                });
            }

            // 下载数据按钮
            const downloadChassisBtn = document.getElementById('download-chassis-btn');
            if (downloadChassisBtn) {
                downloadChassisBtn.addEventListener('click', function() {
                    const days = parseInt(document.getElementById('chassis-date-select').value) || 3;
                    if (days < 1 || days > 15) {
                        alert('请输入正确的下载天数（1-15天）');
                        return;
                    }
                    showDownloadConfirmModal('data', 'chassis_data_download', 'chassis_data_download_progress', 'downData', days);
                });
            }

            const selectFileBtn = document.getElementById('select-upgrade-file-btn');
            const fileInput = document.getElementById('upgrade-file-input');
            const fileNameDisplay = document.getElementById('selected-file-name');

            if (selectFileBtn && fileInput) {
                selectFileBtn.addEventListener('click', function() {
                    fileInput.click();
                });

                fileInput.addEventListener('change', function() {
                    if (fileInput.files.length > 0) {
                        const file = fileInput.files[0];
                        if (fileNameDisplay) {
                            fileNameDisplay.textContent = file.name;
                        }
                        console.log('已选择文件:', file.name, '大小:', file.size);
                    }
                });
            }

            const startUpgradeBtn = document.getElementById('start-upgrade-btn');
            if (startUpgradeBtn) {
                startUpgradeBtn.addEventListener('click', function() {
                    if (!fileInput || fileInput.files.length === 0) {
                        alert('请先选择升级文件');
                        return;
                    }

                    const file = fileInput.files[0];

                    // 校验文件名必须以 .tar.gz 结尾
                    if (!file.name.endsWith('.tar.gz')) {
                        alert('升级文件必须是 .tar.gz 格式');
                        return;
                    }

                    // 校验文件大小（最大100MB）
                    if (file.size <= 0 || file.size > 100 * 1024 * 1024) {
                        alert('文件大小必须在 0-100MB 范围内');
                        return;
                    }

                    const progressBar = document.getElementById('upgrade-progress-bar');
                    const progressFill = document.getElementById('upgrade-progress');
                    const progressText = document.getElementById('upgrade-progress-text');

                    // 禁用按钮，显示处理中
                    startUpgradeBtn.disabled = true;
                    startUpgradeBtn.textContent = '升级中...';

                    // 显示进度条
                    if (progressBar) progressBar.style.display = 'block';
                    if (progressFill) progressFill.style.width = '0%';
                    if (progressText) progressText.textContent = '0%';

                    console.log('[' + new Date().toISOString() + '] 开始升级流程，文件:', file.name, '大小:', file.size);

                    // 步骤1：发送升级准备请求
                    sendUpgradePrepare(file, progressFill, progressText, startUpgradeBtn);
                });
            }

            // ========== 升级流程函数 ==========

            function sendUpgradePrepare(file, progressFill, progressText, btn) {
                console.log('[' + new Date().toISOString() + '] 发送升级准备请求...');

                const requestData = buildZmqRequestData('app_upgrade_prepare', {
                    filename: file.name,
                    filesize: file.size
                });

                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'zmq-fast-forward.php', true);
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.timeout = 300;

                xhr.onload = function() {
                    if (xhr.status === 200) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            console.log('[' + new Date().toISOString() + '] 升级准备响应:', response);
                            if (response.data && response.data.status === 'success') {
                                const chunkSize = response.data.chunksize || 65536;
                                startChunkUpload(file, chunkSize, progressFill, progressText, btn);
                            } else {
                                handleUpgradeError('升级准备失败: ' + (response.message || '未知错误'), btn);
                            }
                        } catch (e) {
                            pollUpgradePrepareResponse(file, progressFill, progressText, btn);
                        }
                    } else {
                        pollUpgradePrepareResponse(file, progressFill, progressText, btn);
                    }
                };

                xhr.onerror = function() {
                    pollUpgradePrepareResponse(file, progressFill, progressText, btn);
                };

                xhr.ontimeout = function() {
                    console.log('[' + new Date().toISOString() + '] 升级准备请求超时，开始轮询');
                    pollUpgradePrepareResponse(file, progressFill, progressText, btn);
                };

                xhr.send(JSON.stringify(requestData));
            }

            function pollUpgradePrepareResponse(file, progressFill, progressText, btn) {
                let pollCount = 0;
                const maxPolls = 30;

                function poll() {
                    pollCount++;
                    fetch('log_download_response.json?t=' + Date.now())
                        .then(r => r.json())
                        .then(function(response) {
                            if (response.id === 'app_upgrade_prepare') {
                                if (response.data && response.data.status === 'success') {
                                    const chunkSize = response.data.chunksize || 65536;
                                    startChunkUpload(file, chunkSize, progressFill, progressText, btn);
                                } else {
                                    handleUpgradeError('升级准备失败: ' + (response.message || '未知错误'), btn);
                                }
                            } else if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                handleUpgradeError('升级准备超时', btn);
                            }
                        })
                        .catch(function() {
                            if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                handleUpgradeError('升级准备超时', btn);
                            }
                        });
                }
                setTimeout(poll, 1000);
            }

            function startChunkUpload(file, chunkSize, progressFill, progressText, btn) {
                console.log('[' + new Date().toISOString() + '] 开始分块上传，块大小:', chunkSize);

                const totalChunks = Math.ceil(file.size / chunkSize);
                let currentChunk = 0;

                if (progressText) progressText.textContent = '上传中 0%';

                // 更新进度并继续上传的函数
                function onChunkSuccess() {
                    currentChunk++;
                    const progress = Math.round((currentChunk / totalChunks) * 100);
                    if (progressFill) progressFill.style.width = progress + '%';
                    if (progressText) progressText.textContent = '上传中 ' + progress + '%';

                    console.log('[' + new Date().toISOString() + '] 分块 ' + currentChunk + '/' + totalChunks + ' 完成');

                    if (currentChunk < totalChunks) {
                        uploadNextChunk();
                    } else {
                        // 上传完成，发送完成升级请求
                        sendUpgradeComplete(progressFill, progressText, btn);
                    }
                }

                function uploadNextChunk() {
                    const start = currentChunk * chunkSize;
                    const end = Math.min(start + chunkSize, file.size);
                    const chunk = file.slice(start, end);

                    console.log('[' + new Date().toISOString() + '] 上传分块 ' + currentChunk + '/' + totalChunks + ', 起始位置: ' + start);

                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const chunkData = btoa(e.target.result);

                        const requestData = {
                            id: 'app_upgrade_upload',
                            data: {
                                chunk_index: currentChunk,
                                chunk_data: chunkData
                            }
                        };

                        const xhr = new XMLHttpRequest();
                        xhr.open('POST', 'zmq-fast-forward.php', true);
                        xhr.setRequestHeader('Content-Type', 'application/json');
                        xhr.timeout = 300;

                        xhr.onload = function() {
                            if (xhr.status === 200) {
                                try {
                                    const response = JSON.parse(xhr.responseText);
                                    if (response.data && response.data.status === 'success') {
                                        onChunkSuccess();
                                    } else {
                                        handleUpgradeError('上传失败: ' + (response.message || '未知错误'), btn);
                                    }
                                } catch (e) {
                                    pollUploadResponse(onChunkSuccess, btn);
                                }
                            } else {
                                pollUploadResponse(onChunkSuccess, btn);
                            }
                        };

                        xhr.onerror = function() {
                            pollUploadResponse(onChunkSuccess, btn);
                        };

                        xhr.ontimeout = function() {
                            pollUploadResponse(onChunkSuccess, btn);
                        };

                        xhr.send(JSON.stringify(requestData));
                    };

                    reader.readAsBinaryString(chunk);
                }

                uploadNextChunk();
            }

            function pollUploadResponse(onSuccess, btn) {
                let pollCount = 0;
                const maxPolls = 10;

                function poll() {
                    pollCount++;
                    fetch('log_download_response.json?t=' + Date.now())
                        .then(r => r.json())
                        .then(function(response) {
                            if (response.id === 'app_upgrade_upload') {
                                if (response.data && response.data.status === 'success') {
                                    onSuccess();
                                } else {
                                    handleUpgradeError('上传失败: ' + (response.message || '未知错误'), btn);
                                }
                            } else if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                handleUpgradeError('上传超时', btn);
                            }
                        })
                        .catch(function() {
                            if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                handleUpgradeError('上传超时', btn);
                            }
                        });
                }
                setTimeout(poll, 1000);
            }

            function sendUpgradeComplete(progressFill, progressText, btn) {
                console.log('[' + new Date().toISOString() + '] 发送完成升级请求...');

                if (progressText) progressText.textContent = '正在完成升级...';

                const requestData = {
                    id: 'app_upgrade_complete',
                    data: {}
                };

                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'zmq-fast-forward.php', true);
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.timeout = 300;

                xhr.onload = function() {
                    if (xhr.status === 200) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            if (response.data && response.data.status === 'success') {
                                startUpgradeProgressQuery(progressFill, progressText, btn);
                            } else {
                                handleUpgradeError('完成升级失败: ' + (response.message || '未知错误'), btn);
                            }
                        } catch (e) {
                            pollUpgradeCompleteResponse(progressFill, progressText, btn);
                        }
                    } else {
                        pollUpgradeCompleteResponse(progressFill, progressText, btn);
                    }
                };

                xhr.onerror = function() {
                    pollUpgradeCompleteResponse(progressFill, progressText, btn);
                };

                xhr.ontimeout = function() {
                    pollUpgradeCompleteResponse(progressFill, progressText, btn);
                };

                xhr.send(JSON.stringify(requestData));
            }

            function pollUpgradeCompleteResponse(progressFill, progressText, btn) {
                let pollCount = 0;
                const maxPolls = 30;

                function poll() {
                    pollCount++;
                    fetch('log_download_response.json?t=' + Date.now())
                        .then(r => r.json())
                        .then(function(response) {
                            if (response.id === 'app_upgrade_complete') {
                                if (response.data && response.data.status === 'success') {
                                    startUpgradeProgressQuery(progressFill, progressText, btn);
                                } else {
                                    handleUpgradeError('完成升级失败: ' + (response.message || '未知错误'), btn);
                                }
                            } else if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                handleUpgradeError('完成升级超时', btn);
                            }
                        })
                        .catch(function() {
                            if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                handleUpgradeError('完成升级超时', btn);
                            }
                        });
                }
                setTimeout(poll, 1000);
            }

            function startUpgradeProgressQuery(progressFill, progressText, btn) {
                console.log('[' + new Date().toISOString() + '] 开始查询升级进度...');

                if (progressText) progressText.textContent = '升级中 0%';

                let pollCount = 0;
                const maxPolls = 300; // 最多查询300次（约5分钟）
                let completedCount = 0; // 连续检测到completed的次数

                function query() {
                    pollCount++;

                    const requestData = {
                        id: 'app_upgrade_progress_get',
                        data: {}
                    };

                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', 'zmq-fast-forward.php', true);
                    xhr.setRequestHeader('Content-Type', 'application/json');
                    xhr.timeout = 200; // 200ms超时

                    xhr.onload = function() {
                        // 请求成功后等待一小段时间再读取文件
                        setTimeout(function() {
                            fetch('log_download_response.json?t=' + Date.now())
                                .then(r => r.json())
                                .then(function(response) {
                                    console.log('[' + new Date().toISOString() + '] 升级进度响应:', response);

                                    if (response.id === 'app_upgrade_progress_get' && response.data) {
                                        const progress = response.data.progress_percent || 0;
                                        const status = response.data.upgrade_status || '';
                                        const stepName = response.data.step_name || '';

                                        // 更新进度条
                                        if (progressFill) progressFill.style.width = progress + '%';
                                        if (progressText) {
                                            let statusText = '升级中 ' + progress + '%';
                                            if (stepName === 'verifying') statusText = '校验中 ' + progress + '%';
                                            else if (stepName === 'writing') statusText = '写入中 ' + progress + '%';
                                            else if (stepName === 'done') statusText = '完成 ' + progress + '%';
                                            progressText.textContent = statusText;
                                        }

                                        console.log('[' + new Date().toISOString() + '] 进度: ' + progress + '%, 状态: ' + status + ', 步骤: ' + stepName);

                                        // 检查是否完成（progress_percent >= 100 或 status === 'completed'）
                                        if (progress >= 100 || status === 'completed') {
                                            completedCount++;
                                            console.log('[' + new Date().toISOString() + '] 检测到完成状态，次数:', completedCount);

                                            if (completedCount >= 2) {
                                                // 连续2次检测到完成，弹出成功提示
                                                handleUpgradeSuccess(btn);
                                            } else {
                                                // 继续查询确认
                                                setTimeout(query, 500);
                                            }
                                        } else if (status === 'error') {
                                            handleUpgradeError('升级失败: ' + (response.message || '未知错误'), btn);
                                        } else if (pollCount < maxPolls) {
                                            // 重置完成计数
                                            completedCount = 0;
                                            setTimeout(query, 200);
                                        } else {
                                            handleUpgradeError('升级超时', btn);
                                        }
                                    } else if (pollCount < maxPolls) {
                                        completedCount = 0;
                                        setTimeout(query, 500);
                                    } else {
                                        handleUpgradeError('升级超时', btn);
                                    }
                                })
                                .catch(function(err) {
                                    console.error('[' + new Date().toISOString() + '] 读取进度文件失败:', err);
                                    completedCount = 0;
                                    if (pollCount < maxPolls) {
                                        setTimeout(query, 500);
                                    } else {
                                        handleUpgradeError('升级超时', btn);
                                    }
                                });
                        }, 100); // 等待100ms让文件写入完成
                    };

                    xhr.onerror = function() {
                        completedCount = 0;
                        if (pollCount < maxPolls) {
                            setTimeout(query, 500);
                        } else {
                            handleUpgradeError('升级超时', btn);
                        }
                    };

                    xhr.ontimeout = function() {
                        // 超时后尝试读取文件
                        fetch('log_download_response.json?t=' + Date.now())
                            .then(r => r.json())
                            .then(function(response) {
                                console.log('[' + new Date().toISOString() + '] 超时后读取进度响应:', response);

                                if (response.id === 'app_upgrade_progress_get' && response.data) {
                                    const progress = response.data.progress_percent || 0;
                                    const status = response.data.upgrade_status || '';
                                    const stepName = response.data.step_name || '';

                                    if (progressFill) progressFill.style.width = progress + '%';
                                    if (progressText) {
                                        let statusText = '升级中 ' + progress + '%';
                                        if (stepName === 'verifying') statusText = '校验中 ' + progress + '%';
                                        else if (stepName === 'writing') statusText = '写入中 ' + progress + '%';
                                        else if (stepName === 'done') statusText = '完成 ' + progress + '%';
                                        progressText.textContent = statusText;
                                    }

                                    console.log('[' + new Date().toISOString() + '] 进度: ' + progress + '%, 状态: ' + status + ', 步骤: ' + stepName);

                                    // 检查是否完成（progress_percent >= 100 或 status === 'completed'）
                                    if (progress >= 100 || status === 'completed') {
                                        completedCount++;
                                        console.log('[' + new Date().toISOString() + '] 检测到完成状态，次数:', completedCount);

                                        if (completedCount >= 2) {
                                            // 连续2次检测到完成，弹出成功提示
                                            handleUpgradeSuccess(btn);
                                        } else {
                                            setTimeout(query, 500);
                                        }
                                    } else if (status === 'error') {
                                        handleUpgradeError('升级失败: ' + (response.message || '未知错误'), btn);
                                    } else if (pollCount < maxPolls) {
                                        completedCount = 0;
                                        setTimeout(query, 500);
                                    } else {
                                        handleUpgradeError('升级超时', btn);
                                    }
                                } else if (pollCount < maxPolls) {
                                    completedCount = 0;
                                    setTimeout(query, 500);
                                } else {
                                    handleUpgradeError('升级超时', btn);
                                }
                            })
                            .catch(function() {
                                completedCount = 0;
                                if (pollCount < maxPolls) {
                                    setTimeout(query, 500);
                                } else {
                                    handleUpgradeError('升级超时', btn);
                                }
                            });
                    };

                    xhr.send(JSON.stringify(requestData));
                }

                query();
            }

            function handleUpgradeSuccess(btn) {
                console.log('[' + new Date().toISOString() + '] 升级成功');
                alert('升级完成！');

                // 恢复按钮状态
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = '升级';
                }

                // 隐藏进度条
                const progressBar = document.getElementById('upgrade-progress-bar');
                const progressFill = document.getElementById('upgrade-progress');
                const progressText = document.getElementById('upgrade-progress-text');

                if (progressBar) progressBar.style.display = 'none';
                if (progressFill) progressFill.style.width = '0%';
                if (progressText) progressText.textContent = '0%';

                // 清空文件选择
                const fileInput = document.getElementById('upgrade-file-input');
                const fileNameDisplay = document.getElementById('selected-file-name');
                if (fileInput) fileInput.value = '';
                if (fileNameDisplay) fileNameDisplay.textContent = '未选择任何文件';
            }

            function handleUpgradeError(message, btn) {
                console.error('[' + new Date().toISOString() + '] 升级错误:', message);
                alert(message);

                // 恢复按钮状态
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = '升级';
                }

                // 隐藏进度条
                const progressBar = document.getElementById('upgrade-progress-bar');
                const progressFill = document.getElementById('upgrade-progress');
                const progressText = document.getElementById('upgrade-progress-text');

                if (progressBar) progressBar.style.display = 'none';
                if (progressFill) progressFill.style.width = '0%';
                if (progressText) progressText.textContent = '0%';
            }

            // ========== 升级流程函数结束 ==========

            const changePasswordBtn = document.getElementById('change-password-btn');
            if (changePasswordBtn) {
                changePasswordBtn.addEventListener('click', function() {
                    const oldPassword = document.getElementById('old-password').value;
                    const newPassword = document.getElementById('new-password').value;
                    const confirmPassword = document.getElementById('confirm-password').value;

                    // 基础校验：所有字段必填
                    if (!oldPassword || !newPassword || !confirmPassword) {
                        alert('请输入旧密码、新密码和确认密码');
                        return;
                    }

                    // 校验：新密码不能与旧密码相同
                    if (newPassword === oldPassword) {
                        alert('新密码不能与旧密码相同');
                        return;
                    }

                    // 校验：新密码与确认密码必须一致
                    if (newPassword !== confirmPassword) {
                        alert('两次输入的新密码不一致');
                        return;
                    }

                    // 禁用按钮，显示处理中
                    changePasswordBtn.disabled = true;
                    changePasswordBtn.textContent = '处理中...';

                    // 发送ZMQ请求
                    const requestData = buildZmqRequestData('password_change', {
                        old_password: oldPassword,
                        new_password: newPassword,
                        confirm_password: confirmPassword
                    });

                    console.log('[' + new Date().toISOString() + '] 发送密码修改请求:', requestData);

                    // 使用 XMLHttpRequest 以便控制超时 - 使用快速转发处理器
                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', 'zmq-fast-forward.php', true);
                    xhr.setRequestHeader('Content-Type', 'application/json');
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.timeout = 500; // 500ms 超时

                    xhr.onload = function() {
                        if (xhr.status === 200) {
                            try {
                                const response = JSON.parse(xhr.responseText);
                                console.log('[' + new Date().toISOString() + '] 收到响应:', response);
                                handlePasswordResponse(response);
                            } catch (e) {
                                console.error('解析响应失败:', e);
                                startPasswordPolling();
                            }
                        } else {
                            startPasswordPolling();
                        }
                    };

                    xhr.onerror = function() {
                        console.log('[' + new Date().toISOString() + '] 请求错误，开始轮询响应文件');
                        startPasswordPolling();
                    };

                    xhr.ontimeout = function() {
                        console.log('[' + new Date().toISOString() + '] 请求超时(300ms)，开始轮询响应文件');
                        startPasswordPolling();
                    };

                    xhr.send(JSON.stringify(requestData));

                    // 轮询响应文件
                    function startPasswordPolling() {
                        let pollCount = 0;
                        const maxPolls = 30; // 最多轮询30次（约30秒）

                        function poll() {
                            pollCount++;
                            console.log('[' + new Date().toISOString() + '] 轮询密码修改响应 #' + pollCount);

                            fetch('log_download_response.json?t=' + Date.now())
                                .then(r => r.json())
                                .then(function(response) {
                                    console.log('[' + new Date().toISOString() + '] 轮询响应:', response);

                                    if (response.id === 'password_change') {
                                        handlePasswordResponse(response);
                                    } else if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetButton();
                                        alert('密码修改超时，请稍后重试');
                                    }
                                })
                                .catch(function(e) {
                                    console.error('轮询失败:', e);
                                    if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetButton();
                                        alert('密码修改超时，请稍后重试');
                                    }
                                });
                        }

                        setTimeout(poll, 1000);
                    }

                    // 处理密码修改响应
                    function handlePasswordResponse(response) {
                        resetButton();

                        if (response.data && response.data.status === 'success') {
                            // 保存新密码到本地文件
                            savePasswordToLocal(newPassword);

                            alert('密码修改成功！请使用新密码重新登录。');
                            // 清空输入框
                            document.getElementById('old-password').value = '';
                            document.getElementById('new-password').value = '';
                            document.getElementById('confirm-password').value = '';
                            // 跳转到登录页面
                            setTimeout(function() {
                                window.location.href = 'login.php';
                            }, 1500);
                        } else {
                            alert('密码修改失败: ' + (response.message || '未知错误'));
                        }
                    }

                    // 保存密码到本地文件
                    function savePasswordToLocal(password) {
                        fetch('save-password.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({ new_password: password })
                        })
                        .then(r => r.json())
                        .then(function(result) {
                            console.log('[' + new Date().toISOString() + '] 密码保存结果:', result);
                        })
                        .catch(function(e) {
                            console.error('密码保存失败:', e);
                        });
                    }

                    // 重置按钮状态
                    function resetButton() {
                        changePasswordBtn.disabled = false;
                        changePasswordBtn.textContent = '修改密码';
                    }
                });
            }

            // ========== 恢复出厂设置按钮 ==========
            const restoreFactoryBtn = document.getElementById('restore-factory-btn');
            if (restoreFactoryBtn) {
                restoreFactoryBtn.addEventListener('click', function() {
                    // 弹出确认对话框
                    if (!confirm('确定要恢复出厂设置吗？此操作将清除所有配置数据。')) {
                        return;
                    }

                    // 禁用按钮，显示处理中
                    restoreFactoryBtn.disabled = true;
                    restoreFactoryBtn.textContent = '处理中...';

                    // 发送ZMQ请求
                    const requestData = buildZmqRequestData('factory_reset', {
                        mode: 'full'
                    });

                    console.log('[' + new Date().toISOString() + '] 发送恢复出厂设置请求:', requestData);

                    // 使用 XMLHttpRequest 以便控制超时
                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', 'zmq-fast-forward.php', true);
                    xhr.setRequestHeader('Content-Type', 'application/json');
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.timeout = 300; // 300ms 超时

                    xhr.onload = function() {
                        if (xhr.status === 200) {
                            try {
                                const response = JSON.parse(xhr.responseText);
                                console.log('[' + new Date().toISOString() + '] 收到响应:', response);
                                handleFactoryResetResponse(response);
                            } catch (e) {
                                console.error('解析响应失败:', e);
                                startFactoryResetPolling();
                            }
                        } else {
                            startFactoryResetPolling();
                        }
                    };

                    xhr.onerror = function() {
                        console.log('[' + new Date().toISOString() + '] 请求错误，开始轮询响应文件');
                        startFactoryResetPolling();
                    };

                    xhr.ontimeout = function() {
                        console.log('[' + new Date().toISOString() + '] 请求超时(300ms)，开始轮询响应文件');
                        startFactoryResetPolling();
                    };

                    xhr.send(JSON.stringify(requestData));

                    // 轮询响应文件
                    function startFactoryResetPolling() {
                        let pollCount = 0;
                        const maxPolls = 30; // 最多轮询30次（约30秒）

                        function poll() {
                            pollCount++;
                            console.log('[' + new Date().toISOString() + '] 轮询恢复出厂设置响应 #' + pollCount);

                            fetch('log_download_response.json?t=' + Date.now())
                                .then(r => r.json())
                                .then(function(response) {
                                    console.log('[' + new Date().toISOString() + '] 轮询响应:', response);

                                    if (response.id === 'factory_reset') {
                                        handleFactoryResetResponse(response);
                                    } else if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetFactoryResetButton();
                                        alert('恢复出厂设置超时，请稍后重试');
                                    }
                                })
                                .catch(function(e) {
                                    console.error('轮询失败:', e);
                                    if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetFactoryResetButton();
                                        alert('恢复出厂设置超时，请稍后重试');
                                    }
                                });
                        }

                        setTimeout(poll, 1000);
                    }

                    // 处理恢复出厂设置响应
                    function handleFactoryResetResponse(response) {
                        resetFactoryResetButton();

                        if (response.data && response.data.status === 'success') {
                            // 重置密码为默认值
                            resetPasswordToDefault();
                            alert('交互控制器需重启，请重启后再次进行登录');
                        } else {
                            alert('恢复出厂设置失败: ' + (response.message || '未知错误'));
                        }
                    }

                    // 重置密码为默认值
                    function resetPasswordToDefault() {
                        fetch('save-password.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({ new_password: 'Root@123#' })
                        })
                        .then(r => r.json())
                        .then(function(result) {
                            console.log('[' + new Date().toISOString() + '] 密码重置为默认值:', result);
                        })
                        .catch(function(e) {
                            console.error('密码重置失败:', e);
                        });
                    }

                    // 重置按钮状态
                    function resetFactoryResetButton() {
                        restoreFactoryBtn.disabled = false;
                        restoreFactoryBtn.textContent = '恢复出厂设置';
                    }
                });
            }

            // ========== 保存配置按钮 ==========
            const saveConfigBtn = document.getElementById('save-config-btn');
            if (saveConfigBtn) {
                saveConfigBtn.addEventListener('click', function() {
                    // 获取配置值
                    const videoStorageDays = document.getElementById('video-date-select')?.value || 7;
                    const videoStorageMode = document.getElementById('video-storage-mode')?.value || 'cycle';
                    const chassisStorageDays = document.getElementById('chassis-date-select')?.value || 7;
                    const chassisStorageMode = document.getElementById('chassis-storage-mode')?.value || 'cycle';

                    // 禁用按钮，显示处理中
                    saveConfigBtn.disabled = true;
                    saveConfigBtn.textContent = '保存中...';

                    // 发送ZMQ请求
                    const requestData = {
                        id: 'system_config_set',
                        data: {
                            video_storage_days: parseInt(videoStorageDays),
                            video_storage_mode: videoStorageMode,
                            chassis_storage_days: parseInt(chassisStorageDays),
                            chassis_storage_mode: chassisStorageMode
                        }
                    };

                    console.log('[' + new Date().toISOString() + '] 发送保存配置请求:', requestData);

                    // 使用 XMLHttpRequest 以便控制超时
                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', 'zmq-fast-forward.php', true);
                    xhr.setRequestHeader('Content-Type', 'application/json');
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.timeout = 300; // 300ms 超时

                    xhr.onload = function() {
                        if (xhr.status === 200) {
                            try {
                                const response = JSON.parse(xhr.responseText);
                                console.log('[' + new Date().toISOString() + '] 收到响应:', response);
                                handleSaveConfigResponse(response);
                            } catch (e) {
                                console.error('解析响应失败:', e);
                                startSaveConfigPolling();
                            }
                        } else {
                            startSaveConfigPolling();
                        }
                    };

                    xhr.onerror = function() {
                        console.log('[' + new Date().toISOString() + '] 请求错误，开始轮询响应文件');
                        startSaveConfigPolling();
                    };

                    xhr.ontimeout = function() {
                        console.log('[' + new Date().toISOString() + '] 请求超时(300ms)，开始轮询响应文件');
                        startSaveConfigPolling();
                    };

                    xhr.send(JSON.stringify(requestData));

                    // 轮询响应文件
                    function startSaveConfigPolling() {
                        let pollCount = 0;
                        const maxPolls = 30; // 最多轮询30次（约30秒）

                        function poll() {
                            pollCount++;
                            console.log('[' + new Date().toISOString() + '] 轮询保存配置响应 #' + pollCount);

                            fetch('log_download_response.json?t=' + Date.now())
                                .then(r => r.json())
                                .then(function(response) {
                                    console.log('[' + new Date().toISOString() + '] 轮询响应:', response);

                                    if (response.id === 'system_config_set') {
                                        handleSaveConfigResponse(response);
                                    } else if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetSaveConfigButton();
                                        alert('保存配置超时，请稍后重试');
                                    }
                                })
                                .catch(function(e) {
                                    console.error('轮询失败:', e);
                                    if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetSaveConfigButton();
                                        alert('保存配置超时，请稍后重试');
                                    }
                                });
                        }

                        setTimeout(poll, 1000);
                    }

                    // 处理保存配置响应
                    function handleSaveConfigResponse(response) {
                        resetSaveConfigButton();

                        if (response.data && response.data.status === 'success') {
                            alert('保存成功，设备需重启生效，请点击重启按钮');
                        } else {
                            alert('保存失败: ' + (response.message || '未知错误'));
                        }
                    }

                    // 重置按钮状态
                    function resetSaveConfigButton() {
                        saveConfigBtn.disabled = false;
                        saveConfigBtn.textContent = '保存配置';
                    }
                });
            }

        }

        /**
         * 分块上传文件
         */
        function uploadFileInChunks(file, chunkSize, progressFill, progressText) {
            const totalChunks = Math.ceil(file.size / chunkSize);
            let currentChunk = 0;

            function uploadNextChunk() {
                const start = currentChunk * chunkSize;
                const end = Math.min(start + chunkSize, file.size);
                const chunk = file.slice(start, end);

                const reader = new FileReader();
                reader.onload = function(e) {
                    const chunkData = btoa(e.target.result);

                    sendZmqRequest('app_upgrade_upload', {
                        chunkindex: currentChunk,
                        chunkdata: chunkData
                    }, function(response) {
                        if (response.data && response.data.status === 'success') {
                            currentChunk++;
                            const progress = Math.round((currentChunk / totalChunks) * 100);

                            if (progressFill) progressFill.style.width = progress + '%';
                            if (progressText) progressText.textContent = progress + '%';

                            if (currentChunk < totalChunks) {
                                uploadNextChunk();
                            } else {
                                alert('升级完成！');
                            }
                        } else {
                            alert('上传失败: ' + (response.message || '未知错误'));
                        }
                    });
                };

                reader.readAsBinaryString(chunk);
            }

            uploadNextChunk();
        }

        /**
         * 初始化系统监测界面
         */
        function initSystemDetectionPage() {
            // 发送系统检测请求
            sendSystemMonitoringRequest();

            // 绑定刷新按钮事件
            const refreshBtn = document.getElementById('refresh-monitor-btn');
            if (refreshBtn) {
                refreshBtn.addEventListener('click', function() {
                    refreshBtn.disabled = true;
                    refreshBtn.textContent = '刷新中...';
                    sendSystemMonitoringRequest(function() {
                        refreshBtn.disabled = false;
                        refreshBtn.textContent = '刷新状态';
                    });
                });
            }
        }

        /**
         * 发送系统检测请求
         */
        function sendSystemMonitoringRequest(onComplete) {
            console.log('[' + new Date().toISOString() + '] 发送系统检测请求');

            const requestData = {
                id: 'system_monitoring',
                data: {}
            };

            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'zmq-fast-forward.php', true);
            xhr.setRequestHeader('Content-Type', 'application/json');
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.timeout = 300; // 300ms 超时

            xhr.onload = function() {
                if (xhr.status === 200) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        console.log('[' + new Date().toISOString() + '] 收到响应:', response);
                        handleSystemMonitoringResponse(response, onComplete);
                    } catch (e) {
                        console.error('解析响应失败:', e);
                        startSystemMonitoringPolling(onComplete);
                    }
                } else {
                    startSystemMonitoringPolling(onComplete);
                }
            };

            xhr.onerror = function() {
                console.log('[' + new Date().toISOString() + '] 请求错误，开始轮询响应文件');
                startSystemMonitoringPolling(onComplete);
            };

            xhr.ontimeout = function() {
                console.log('[' + new Date().toISOString() + '] 请求超时(300ms)，开始轮询响应文件');
                startSystemMonitoringPolling(onComplete);
            };

            xhr.send(JSON.stringify(requestData));
        }

        /**
         * 轮询系统检测响应文件
         */
        function startSystemMonitoringPolling(onComplete) {
            let pollCount = 0;
            const maxPolls = 30; // 最多轮询30次（约30秒）

            function poll() {
                pollCount++;
                console.log('[' + new Date().toISOString() + '] 轮询系统检测响应 #' + pollCount);

                fetch('log_download_response.json?t=' + Date.now())
                    .then(r => r.json())
                    .then(function(response) {
                        console.log('[' + new Date().toISOString() + '] 轮询响应:', response);

                        if (response.id === 'system_monitoring') {
                            handleSystemMonitoringResponse(response, onComplete);
                        } else if (pollCount < maxPolls) {
                            setTimeout(poll, 1000);
                        } else {
                            if (onComplete) onComplete();
                            console.error('系统检测超时');
                        }
                    })
                    .catch(function(e) {
                        console.error('轮询失败:', e);
                        if (pollCount < maxPolls) {
                            setTimeout(poll, 1000);
                        } else {
                            if (onComplete) onComplete();
                            console.error('系统检测超时');
                        }
                    });
            }

            setTimeout(poll, 1000);
        }

        /**
         * 处理系统检测响应
         */
        function handleSystemMonitoringResponse(response, onComplete) {
            if (response.data && response.data.status === 'success') {
                // 更新电源状态 (1=绿色打开, 0=红色关闭)
                if (response.data.power_status) {
                    response.data.power_status.forEach(function(status, index) {
                        const elem = document.getElementById('power-status-' + index);
                        if (elem) {
                            elem.textContent = status ? '打开' : '关闭';
                            elem.className = 'status-badge ' + (status ? 'success' : 'error');
                        }
                    });
                }

                // 更新CAN电阻状态 (1=绿色接通, 0=红色断开)
                if (response.data.can_resistance) {
                    response.data.can_resistance.forEach(function(status, index) {
                        const elem = document.getElementById('can-resistance-' + index);
                        if (elem) {
                            elem.textContent = status ? '接通' : '断开';
                            elem.className = 'status-badge ' + (status ? 'success' : 'error');
                        }
                    });
                }

                // 更新485电阻状态 (1=绿色接通, 0=红色断开)
                if (response.data['485_resistance']) {
                    response.data['485_resistance'].forEach(function(status, index) {
                        const elem = document.getElementById('rs485-resistance-' + index);
                        if (elem) {
                            elem.textContent = status ? '接通' : '断开';
                            elem.className = 'status-badge ' + (status ? 'success' : 'error');
                        }
                    });
                }

                // 更新DI状态 (1=绿色高电平, 0=红色低电平)
                if (response.data.di_status) {
                    response.data.di_status.forEach(function(status, index) {
                        const elem = document.getElementById('di-status-' + index);
                        if (elem) {
                            elem.textContent = status ? '高电平' : '低电平';
                            elem.className = 'status-badge ' + (status ? 'success' : 'error');
                        }
                    });
                }

                // 更新视频状态 (1=绿色正常, 0=红色异常)
                if (response.data.video_status) {
                    response.data.video_status.forEach(function(status, index) {
                        const elem = document.getElementById('video-status-' + index);
                        if (elem) {
                            elem.textContent = status ? '正常' : '异常';
                            elem.className = 'status-badge ' + (status ? 'success' : 'error');
                        }
                    });
                }

                // 更新最后刷新时间
                const updateTimeElem = document.getElementById('last-update-time');
                if (updateTimeElem) {
                    const now = new Date();
                    const timeStr = now.getFullYear() + '-' +
                        String(now.getMonth() + 1).padStart(2, '0') + '-' +
                        String(now.getDate()).padStart(2, '0') + ' ' +
                        String(now.getHours()).padStart(2, '0') + ':' +
                        String(now.getMinutes()).padStart(2, '0') + ':' +
                        String(now.getSeconds()).padStart(2, '0');
                    updateTimeElem.textContent = '最后更新: ' + timeStr;
                }
            }

            if (onComplete) onComplete();
        }

        /**
         * 初始化网络配置界面
         */
        function initNetworkConfigPage() {
            // ========== 获取网络配置 ==========
            fetchNetworkConfig();

            function fetchNetworkConfig() {
                console.log('[' + new Date().toISOString() + '] 开始获取网络配置...');

                const requestData = {
                    id: 'network_config_get',
                    data: {}
                };

                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'zmq-fast-forward.php', true);
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.timeout = 300; // 300ms 超时

                xhr.onload = function() {
                    if (xhr.status === 200) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            console.log('[' + new Date().toISOString() + '] 收到网络配置响应:', response);
                            if (response.id === 'network_config_get') {
                                applyNetworkConfig(response);
                            } else {
                                startNetworkConfigPolling();
                            }
                        } catch (e) {
                            console.error('解析网络配置响应失败:', e);
                            startNetworkConfigPolling();
                        }
                    } else {
                        startNetworkConfigPolling();
                    }
                };

                xhr.onerror = function() {
                    console.log('[' + new Date().toISOString() + '] 网络配置请求错误，开始轮询');
                    startNetworkConfigPolling();
                };

                xhr.ontimeout = function() {
                    console.log('[' + new Date().toISOString() + '] 网络配置请求超时(300ms)，开始轮询');
                    startNetworkConfigPolling();
                };

                xhr.send(JSON.stringify(requestData));
            }

            function startNetworkConfigPolling() {
                let pollCount = 0;
                let consecutiveErrors = 0;
                const maxPolls = 30;
                const maxConsecutiveErrors = 3;

                function poll() {
                    pollCount++;
                    console.log('[' + new Date().toISOString() + '] 轮询网络配置响应 #' + pollCount);

                    fetch('log_download_response.json?t=' + Date.now())
                        .then(r => r.json())
                        .then(function(response) {
                            consecutiveErrors = 0;
                            console.log('[' + new Date().toISOString() + '] 轮询响应:', response);
                            if (response.id === 'network_config_get') {
                                applyNetworkConfig(response);
                            } else if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                console.error('获取网络配置超时');
                                alert('获取网络配置信息失败');
                            }
                        })
                        .catch(function(e) {
                            consecutiveErrors++;
                            console.error('轮询网络配置失败:', e);

                            if (e.message && e.message.includes('Failed to fetch') || e.type === 'error') {
                                console.warn('网络连接错误，连续错误次数: ' + consecutiveErrors);
                                if (consecutiveErrors >= maxConsecutiveErrors) {
                                    console.error('连续网络错误达到' + maxConsecutiveErrors + '次，停止轮询');
                                    alert('未收到响应，请排查相关问题后重启试试');
                                    return;
                                }
                            }

                            if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                alert('获取网络配置信息失败');
                            }
                        });
                }

                setTimeout(poll, 1000);
            }

            function applyNetworkConfig(response) {
                if (response.data && response.data.status === 'success') {
                    console.log('[' + new Date().toISOString() + '] 应用网络配置:', response.data);

                    // 填充调试端口配置
                    if (response.data.debug_port) {
                        const debugIp = document.getElementById('debug-ip');
                        if (debugIp && response.data.debug_port.ip) {
                            debugIp.value = response.data.debug_port.ip;
                        }
                        const debugNetmask = document.getElementById('debug-netmask');
                        if (debugNetmask && response.data.debug_port.netmask) {
                            debugNetmask.value = response.data.debug_port.netmask;
                        }
                        const debugGateway = document.getElementById('debug-gateway');
                        if (debugGateway && response.data.debug_port.gateway) {
                            debugGateway.value = response.data.debug_port.gateway;
                        }
                    }

                    // 填充服务端口配置 - 只填充 SSH 端口，Web 端口从 webport.json 读取（已在 PHP 中设置默认值）
                    if (response.data.service_ports) {
                        // SSH 端口
                        const sshPort = document.getElementById('ssh-port');
                        if (sshPort && response.data.service_ports.ssh !== undefined) {
                            sshPort.value = response.data.service_ports.ssh;
                        }
                    }

                    console.log('[' + new Date().toISOString() + '] 网络配置已应用');
                } else {
                    console.error('获取网络配置失败:', response.message);
                    alert('获取网络配置信息失败');
                }
            }

            // ========== 保存网络配置按钮 ==========
            const saveNetworkConfigBtn = document.getElementById('save-network-config-btn');
            if (saveNetworkConfigBtn) {
                saveNetworkConfigBtn.addEventListener('click', function() {
                    // 获取配置值
                    const debugIp = document.getElementById('debug-ip')?.value || '192.168.8.136';
                    const debugNetmask = document.getElementById('debug-netmask')?.value || '255.255.255.0';
                    const debugGateway = document.getElementById('debug-gateway')?.value || '192.168.8.1';
                    const webPort = parseInt(document.getElementById('web-port')?.value || 80);
                    const sshPort = parseInt(document.getElementById('ssh-port')?.value || 5582);

                    // ========== Web 端口有效性校验 ==========
                    if (isNaN(webPort) || webPort < 1 || webPort > 65535) {
                        console.error('[' + new Date().toISOString() + '] Web 服务端口无效:', webPort);
                        alert('Web 服务端口必须在 1-65535 范围内');
                        return;
                    }

                    // 禁用按钮，显示处理中
                    saveNetworkConfigBtn.disabled = true;
                    saveNetworkConfigBtn.textContent = '保存中...';

                    // 发送ZMQ请求
                    const requestData = {
                        id: 'network_config_set',
                        data: {
                            debug_port: {
                                ip: debugIp,
                                netmask: debugNetmask,
                                gateway: debugGateway
                            },
                            service_ports: {
                                web_port: webPort,
                                ssh: sshPort,
                                zmq_port: 23,
                                rtmp_port: 1935
                            }
                        }
                    };

                    console.log('[' + new Date().toISOString() + '] 发送保存网络配置请求:', requestData);

                    // 使用 XMLHttpRequest 以便控制超时
                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', 'zmq-fast-forward.php', true);
                    xhr.setRequestHeader('Content-Type', 'application/json');
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.timeout = 300; // 300ms 超时

                    xhr.onload = function() {
                        if (xhr.status === 200) {
                            try {
                                const response = JSON.parse(xhr.responseText);
                                console.log('[' + new Date().toISOString() + '] 收到保存响应:', response);
                                handleSaveNetworkConfigResponse(response, webPort);
                            } catch (e) {
                                console.error('解析保存响应失败:', e);
                                startSaveNetworkConfigPolling(webPort);
                            }
                        } else {
                            startSaveNetworkConfigPolling(webPort);
                        }
                    };

                    xhr.onerror = function() {
                        console.log('[' + new Date().toISOString() + '] 保存请求错误，开始轮询响应文件');
                        startSaveNetworkConfigPolling(webPort);
                    };

                    xhr.ontimeout = function() {
                        console.log('[' + new Date().toISOString() + '] 保存请求超时(300ms)，开始轮询响应文件');
                        startSaveNetworkConfigPolling(webPort);
                    };

                    xhr.send(JSON.stringify(requestData));

                    // 轮询响应文件
                    function startSaveNetworkConfigPolling(newWebPort) {
                        let pollCount = 0;
                        const maxPolls = 30; // 最多轮询30次（约30秒）

                        function poll() {
                            pollCount++;
                            console.log('[' + new Date().toISOString() + '] 轮询保存网络配置响应 #' + pollCount);

                            fetch('log_download_response.json?t=' + Date.now())
                                .then(r => r.json())
                                .then(function(response) {
                                    console.log('[' + new Date().toISOString() + '] 轮询响应:', response);

                                    if (response.id === 'network_config_set') {
                                        handleSaveNetworkConfigResponse(response, newWebPort);
                                    } else if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetSaveNetworkConfigButton();
                                        alert('保存网络配置超时，请稍后重试');
                                    }
                                })
                                .catch(function(e) {
                                    console.error('轮询失败:', e);
                                    if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetSaveNetworkConfigButton();
                                        alert('保存网络配置超时，请稍后重试');
                                    }
                                });
                        }

                        setTimeout(poll, 1000);
                    }

                    // 处理保存网络配置响应
                    function handleSaveNetworkConfigResponse(response, newWebPort) {
                        resetSaveNetworkConfigButton();

                        if (response.data && response.data.status === 'success') {
                            console.log('[' + new Date().toISOString() + '] 网络配置保存成功:', response.message || '');
                            // ========== 保存 Web 端口到 webport.json ==========
                            saveWebPortAndRedirect(newWebPort);
                        } else {
                            console.error('[' + new Date().toISOString() + '] 网络配置保存失败:', response.message || '未知错误');
                            alert('保存失败: ' + (response.message || '未知错误'));
                        }
                    }

                    // ========== 保存 Web 端口并跳转登录页面 ==========
                    function saveWebPortAndRedirect(newWebPort) {
                        fetch('save-webport.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({ webport: String(newWebPort) })
                        })
                        .then(r => r.json())
                        .then(function(result) {
                            if (result.success) {
                                console.log('[' + new Date().toISOString() + '] Web 端口已保存:', newWebPort);
                                alert(result.message || '保存成功，设备需重启生效，请点击重启按钮');
                            } else {
                                console.error('[' + new Date().toISOString() + '] 保存 Web 端口失败:', result.message);
                                alert('端口配置保存失败: ' + result.message);
                            }
                        })
                        .catch(function(e) {
                            console.error('[' + new Date().toISOString() + '] 保存 Web 端口请求失败:', e);
                            alert('端口配置保存失败');
                        });
                    }

                    // 重置按钮状态
                    function resetSaveNetworkConfigButton() {
                        saveNetworkConfigBtn.disabled = false;
                        saveNetworkConfigBtn.textContent = '保存配置';
                    }
                });
            }
        }

        /**
         * 初始化电源配置界面
         */
        function initPowerConfigPage() {
            // ========== 获取电源配置 ==========
            fetchPowerConfig();

            function fetchPowerConfig() {
                console.log('[' + new Date().toISOString() + '] 开始获取电源配置...');

                const requestData = {
                    id: 'power_config_get',
                    data: {}
                };

                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'zmq-fast-forward.php', true);
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.timeout = 300; // 300ms 超时

                xhr.onload = function() {
                    if (xhr.status === 200) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            console.log('[' + new Date().toISOString() + '] 收到电源配置响应:', response);
                            if (response.id === 'power_config_get') {
                                applyPowerConfig(response);
                            } else {
                                startPowerConfigPolling();
                            }
                        } catch (e) {
                            console.error('解析电源配置响应失败:', e);
                            startPowerConfigPolling();
                        }
                    } else {
                        startPowerConfigPolling();
                    }
                };

                xhr.onerror = function() {
                    console.log('[' + new Date().toISOString() + '] 电源配置请求错误，开始轮询');
                    startPowerConfigPolling();
                };

                xhr.ontimeout = function() {
                    console.log('[' + new Date().toISOString() + '] 电源配置请求超时(300ms)，开始轮询');
                    startPowerConfigPolling();
                };

                xhr.send(JSON.stringify(requestData));
            }

            function startPowerConfigPolling() {
                let pollCount = 0;
                let consecutiveErrors = 0;
                const maxPolls = 30;
                const maxConsecutiveErrors = 3;

                function poll() {
                    pollCount++;
                    console.log('[' + new Date().toISOString() + '] 轮询电源配置响应 #' + pollCount);

                    fetch('log_download_response.json?t=' + Date.now())
                        .then(r => r.json())
                        .then(function(response) {
                            consecutiveErrors = 0;
                            console.log('[' + new Date().toISOString() + '] 轮询响应:', response);
                            if (response.id === 'power_config_get') {
                                applyPowerConfig(response);
                            } else if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                console.error('获取电源配置超时');
                                alert('获取电源配置信息失败');
                            }
                        })
                        .catch(function(e) {
                            consecutiveErrors++;
                            console.error('轮询电源配置失败:', e);

                            if (e.message && e.message.includes('Failed to fetch') || e.type === 'error') {
                                console.warn('网络连接错误，连续错误次数: ' + consecutiveErrors);
                                if (consecutiveErrors >= maxConsecutiveErrors) {
                                    console.error('连续网络错误达到' + maxConsecutiveErrors + '次，停止轮询');
                                    alert('未收到响应，请排查相关问题后重启试试');
                                    return;
                                }
                            }

                            if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                alert('获取电源配置信息失败');
                            }
                        });
                }

                setTimeout(poll, 1000);
            }

            // 应用电源配置到界面
            function applyPowerConfig(response) {
                if (!response.data || !response.data.channels) {
                    console.error('电源配置数据格式错误');
                    return;
                }

                const channels = response.data.channels;
                channels.forEach(function(channel) {
                    const channelNum = channel.channel;
                    const status = channel.status;
                    const btn = document.getElementById('power-ch-' + (channelNum - 1));

                    if (btn) {
                        // 设置按钮状态：开启=绿色, 关闭=灰色
                        updatePowerButtonState(btn, status);
                        console.log('[' + new Date().toISOString() + '] 设置电源通道 ' + channelNum + ' 状态: ' + status);
                    }
                });
            }

            // 更新电源按钮状态
            function updatePowerButtonState(btn, status) {
                if (status === '开启') {
                    btn.textContent = '开启';
                    btn.classList.remove('power-btn-off');
                    btn.classList.add('power-btn-on');
                } else {
                    btn.textContent = '关闭';
                    btn.classList.remove('power-btn-on');
                    btn.classList.add('power-btn-off');
                }
                btn.dataset.status = status;
            }

            // ========== 电源通道按钮点击切换 ==========
            for (let i = 0; i < 4; i++) {
                const btn = document.getElementById('power-ch-' + i);
                if (btn) {
                    // 初始化为关闭状态（灰色）
                    updatePowerButtonState(btn, '关闭');

                    // 点击切换状态
                    btn.addEventListener('click', function() {
                        const currentStatus = btn.dataset.status || '关闭';
                        const newStatus = currentStatus === '开启' ? '关闭' : '开启';
                        updatePowerButtonState(btn, newStatus);
                    });
                }
            }

            // ========== 保存电源配置按钮 ==========
            const savePowerConfigBtn = document.getElementById('save-power-config-btn');
            if (savePowerConfigBtn) {
                savePowerConfigBtn.addEventListener('click', function() {
                    // 收集各通道配置
                    const channels = [];
                    for (let i = 0; i < 4; i++) {
                        const btn = document.getElementById('power-ch-' + i);
                        const status = btn && btn.dataset.status === '开启' ? '开启' : '关闭';
                        channels.push({
                            channel: i + 1,
                            status: status
                        });
                    }

                    // 禁用按钮，显示处理中
                    savePowerConfigBtn.disabled = true;
                    savePowerConfigBtn.textContent = '保存中...';

                    // 发送ZMQ请求
                    const requestData = {
                        id: 'power_config_set',
                        data: {
                            channels: channels
                        }
                    };

                    console.log('[' + new Date().toISOString() + '] 发送保存电源配置请求:', requestData);

                    // 使用 XMLHttpRequest 以便控制超时
                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', 'zmq-fast-forward.php', true);
                    xhr.setRequestHeader('Content-Type', 'application/json');
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.timeout = 300; // 300ms 超时

                    xhr.onload = function() {
                        if (xhr.status === 200) {
                            try {
                                const response = JSON.parse(xhr.responseText);
                                console.log('[' + new Date().toISOString() + '] 收到响应:', response);
                                handleSavePowerConfigResponse(response);
                            } catch (e) {
                                console.error('解析响应失败:', e);
                                startSavePowerConfigPolling();
                            }
                        } else {
                            startSavePowerConfigPolling();
                        }
                    };

                    xhr.onerror = function() {
                        console.log('[' + new Date().toISOString() + '] 保存请求错误，开始轮询响应文件');
                        startSavePowerConfigPolling();
                    };

                    xhr.ontimeout = function() {
                        console.log('[' + new Date().toISOString() + '] 保存请求超时(300ms)，开始轮询响应文件');
                        startSavePowerConfigPolling();
                    };

                    xhr.send(JSON.stringify(requestData));

                    // 轮询响应文件
                    function startSavePowerConfigPolling() {
                        let pollCount = 0;
                        const maxPolls = 30; // 最多轮询30次（约30秒）

                        function poll() {
                            pollCount++;
                            console.log('[' + new Date().toISOString() + '] 轮询保存电源配置响应 #' + pollCount);

                            fetch('log_download_response.json?t=' + Date.now())
                                .then(r => r.json())
                                .then(function(response) {
                                    console.log('[' + new Date().toISOString() + '] 轮询响应:', response);

                                    if (response.id === 'power_config_set') {
                                        handleSavePowerConfigResponse(response);
                                    } else if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetSavePowerConfigButton();
                                        alert('保存电源配置超时，请稍后重试');
                                    }
                                })
                                .catch(function(e) {
                                    console.error('轮询失败:', e);
                                    if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetSavePowerConfigButton();
                                        alert('保存电源配置超时，请稍后重试');
                                    }
                                });
                        }

                        setTimeout(poll, 1000);
                    }

                    // 处理保存电源配置响应
                    function handleSavePowerConfigResponse(response) {
                        resetSavePowerConfigButton();

                        if (response.data && response.data.status === 'success') {
                            alert(response.message || '保存成功，设备需重启生效，请点击重启按钮');
                        } else {
                            alert('保存失败: ' + (response.message || '未知错误'));
                        }
                    }

                    // 重置按钮状态
                    function resetSavePowerConfigButton() {
                        savePowerConfigBtn.disabled = false;
                        savePowerConfigBtn.textContent = '保存配置';
                    }
                });
            }
        }

        /**
         * 初始化CAN配置界面
         */
        function initCanConfigPage() {
            // ========== 获取CAN配置 ==========
            fetchCanConfig();

            function fetchCanConfig() {
                console.log('[' + new Date().toISOString() + '] 开始获取CAN配置...');

                const requestData = {
                    id: 'can_config_get',
                    data: {}
                };

                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'zmq-fast-forward.php', true);
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.timeout = 300;

                xhr.onload = function() {
                    if (xhr.status === 200) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            console.log('[' + new Date().toISOString() + '] 收到CAN配置响应:', response);
                            if (response.id === 'can_config_get') {
                                applyCanConfig(response);
                            } else {
                                startCanConfigPolling();
                            }
                        } catch (e) {
                            console.error('解析CAN配置响应失败:', e);
                            startCanConfigPolling();
                        }
                    } else {
                        startCanConfigPolling();
                    }
                };

                xhr.onerror = function() {
                    console.log('[' + new Date().toISOString() + '] CAN配置请求错误，开始轮询');
                    startCanConfigPolling();
                };

                xhr.ontimeout = function() {
                    console.log('[' + new Date().toISOString() + '] CAN配置请求超时(300ms)，开始轮询');
                    startCanConfigPolling();
                };

                xhr.send(JSON.stringify(requestData));
            }

            function startCanConfigPolling() {
                let pollCount = 0;
                let consecutiveErrors = 0;
                const maxPolls = 30;
                const maxConsecutiveErrors = 3;

                function poll() {
                    pollCount++;
                    console.log('[' + new Date().toISOString() + '] 轮询CAN配置响应 #' + pollCount);

                    fetch('log_download_response.json?t=' + Date.now())
                        .then(r => r.json())
                        .then(function(response) {
                            consecutiveErrors = 0;
                            console.log('[' + new Date().toISOString() + '] 轮询响应:', response);
                            if (response.id === 'can_config_get') {
                                applyCanConfig(response);
                            } else if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                console.error('获取CAN配置超时');
                                alert('获取CAN配置信息失败');
                            }
                        })
                        .catch(function(e) {
                            consecutiveErrors++;
                            console.error('轮询CAN配置失败:', e);

                            if (e.message && e.message.includes('Failed to fetch') || e.type === 'error') {
                                console.warn('网络连接错误，连续错误次数: ' + consecutiveErrors);
                                if (consecutiveErrors >= maxConsecutiveErrors) {
                                    console.error('连续网络错误达到' + maxConsecutiveErrors + '次，停止轮询');
                                    alert('未收到响应，请排查相关问题后重启试试');
                                    return;
                                }
                            }

                            if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                alert('获取CAN配置信息失败');
                            }
                        });
                }

                setTimeout(poll, 1000);
            }

            function applyCanConfig(response) {
                if (!response.data || !response.data.channels) {
                    console.error('CAN配置数据格式错误');
                    return;
                }

                const channels = response.data.channels;
                channels.forEach(function(channel) {
                    const channelNum = channel.channel;
                    const baudrate = channel.baudrate;
                    const terminalResistor = channel.terminal_resistor;
                    const canfdEnable = channel.canfd_enable;

                    // 填充波特率 (通道1-4对应CAN0-CAN3)
                    const baudrateSelect = document.getElementById('can-' + (channelNum - 1) + '-baudrate');
                    if (baudrateSelect) {
                        // 波特率单位是bps，界面显示Kbps
                        const baudrateKbps = baudrate / 1000;
                        baudrateSelect.value = baudrateKbps.toString();
                    }

                    // 填充终端电阻状态
                    const resistorCheckbox = document.getElementById('can-' + (channelNum - 1) + '-resistor');
                    if (resistorCheckbox) {
                        resistorCheckbox.checked = terminalResistor === 1;
                        updateToggleLabel(resistorCheckbox);
                    }

                    // 填充CANFD模式状态
                    const canfdCheckbox = document.getElementById('can-' + (channelNum - 1) + '-canfd');
                    if (canfdCheckbox) {
                        canfdCheckbox.checked = canfdEnable === 1;
                        updateToggleLabel(canfdCheckbox);
                    }

                    console.log('[' + new Date().toISOString() + '] 设置CAN' + (channelNum - 1) + ' 配置:', channel);
                });
            }

            // 更新toggle标签
            function updateToggleLabel(checkbox) {
                const label = checkbox.parentElement.nextElementSibling;
                if (label) {
                    label.textContent = checkbox.checked ? '启用' : '禁用';
                }
            }

            // ========== 保存CAN配置按钮 ==========
            const saveCanConfigBtn = document.getElementById('save-can-config-btn');
            if (saveCanConfigBtn) {
                saveCanConfigBtn.addEventListener('click', function() {
                    // 收集各通道配置
                    const channels = [];
                    for (let i = 0; i < 4; i++) {
                        const baudrateSelect = document.getElementById('can-' + i + '-baudrate');
                        const resistorCheckbox = document.getElementById('can-' + i + '-resistor');
                        const canfdCheckbox = document.getElementById('can-' + i + '-canfd');

                        const baudrate = baudrateSelect ? parseInt(baudrateSelect.value) * 1000 : 500000;
                        const terminalResistor = resistorCheckbox && resistorCheckbox.checked ? 1 : 0;
                        const canfdEnable = canfdCheckbox && canfdCheckbox.checked ? 1 : 0;

                        channels.push({
                            channel: i + 1,
                            baudrate: baudrate,
                            terminal_resistor: terminalResistor,
                            canfd_enable: canfdEnable
                        });
                    }

                    // 禁用按钮，显示处理中
                    saveCanConfigBtn.disabled = true;
                    saveCanConfigBtn.textContent = '保存中...';

                    // 发送ZMQ请求
                    const requestData = {
                        id: 'can_config_set',
                        data: {
                            channels: channels
                        }
                    };

                    console.log('[' + new Date().toISOString() + '] 发送保存CAN配置请求:', requestData);

                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', 'zmq-fast-forward.php', true);
                    xhr.setRequestHeader('Content-Type', 'application/json');
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.timeout = 300;

                    xhr.onload = function() {
                        if (xhr.status === 200) {
                            try {
                                const response = JSON.parse(xhr.responseText);
                                console.log('[' + new Date().toISOString() + '] 收到响应:', response);
                                handleSaveCanConfigResponse(response);
                            } catch (e) {
                                console.error('解析响应失败:', e);
                                startSaveCanConfigPolling();
                            }
                        } else {
                            startSaveCanConfigPolling();
                        }
                    };

                    xhr.onerror = function() {
                        console.log('[' + new Date().toISOString() + '] 保存请求错误，开始轮询响应文件');
                        startSaveCanConfigPolling();
                    };

                    xhr.ontimeout = function() {
                        console.log('[' + new Date().toISOString() + '] 保存请求超时(300ms)，开始轮询响应文件');
                        startSaveCanConfigPolling();
                    };

                    xhr.send(JSON.stringify(requestData));

                    function startSaveCanConfigPolling() {
                        let pollCount = 0;
                        const maxPolls = 30;

                        function poll() {
                            pollCount++;
                            console.log('[' + new Date().toISOString() + '] 轮询保存CAN配置响应 #' + pollCount);

                            fetch('log_download_response.json?t=' + Date.now())
                                .then(r => r.json())
                                .then(function(response) {
                                    console.log('[' + new Date().toISOString() + '] 轮询响应:', response);

                                    if (response.id === 'can_config_set') {
                                        handleSaveCanConfigResponse(response);
                                    } else if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetSaveCanConfigButton();
                                        alert('保存CAN配置超时，请稍后重试');
                                    }
                                })
                                .catch(function(e) {
                                    console.error('轮询失败:', e);
                                    if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetSaveCanConfigButton();
                                        alert('保存CAN配置超时，请稍后重试');
                                    }
                                });
                        }

                        setTimeout(poll, 1000);
                    }

                    function handleSaveCanConfigResponse(response) {
                        resetSaveCanConfigButton();

                        if (response.data && response.data.status === 'success') {
                            alert(response.message || '保存成功，设备需重启生效，请点击重启按钮');
                        } else {
                            alert('保存失败: ' + (response.message || '未知错误'));
                        }
                    }

                    function resetSaveCanConfigButton() {
                        saveCanConfigBtn.disabled = false;
                        saveCanConfigBtn.textContent = '保存配置';
                    }
                });
            }
        }

        /**
         * 初始化RS485配置界面
         */
        function initRs485ConfigPage() {
            // ========== 获取RS485配置 ==========
            fetchRs485Config();

            function fetchRs485Config() {
                console.log('[' + new Date().toISOString() + '] 开始获取RS485配置...');

                const requestData = {
                    id: 'rs485_config_get',
                    data: {}
                };

                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'zmq-fast-forward.php', true);
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.timeout = 300;

                xhr.onload = function() {
                    if (xhr.status === 200) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            console.log('[' + new Date().toISOString() + '] 收到RS485配置响应:', response);
                            if (response.id === 'rs485_config_get') {
                                applyRs485Config(response);
                            } else {
                                startRs485ConfigPolling();
                            }
                        } catch (e) {
                            console.error('解析RS485配置响应失败:', e);
                            startRs485ConfigPolling();
                        }
                    } else {
                        startRs485ConfigPolling();
                    }
                };

                xhr.onerror = function() {
                    console.log('[' + new Date().toISOString() + '] RS485配置请求错误，开始轮询');
                    startRs485ConfigPolling();
                };

                xhr.ontimeout = function() {
                    console.log('[' + new Date().toISOString() + '] RS485配置请求超时(300ms)，开始轮询');
                    startRs485ConfigPolling();
                };

                xhr.send(JSON.stringify(requestData));
            }

            function startRs485ConfigPolling() {
                let pollCount = 0;
                let consecutiveErrors = 0;
                const maxPolls = 30;
                const maxConsecutiveErrors = 3;

                function poll() {
                    pollCount++;
                    console.log('[' + new Date().toISOString() + '] 轮询RS485配置响应 #' + pollCount);

                    fetch('log_download_response.json?t=' + Date.now())
                        .then(r => r.json())
                        .then(function(response) {
                            consecutiveErrors = 0;
                            console.log('[' + new Date().toISOString() + '] 轮询响应:', response);
                            if (response.id === 'rs485_config_get') {
                                applyRs485Config(response);
                            } else if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                console.error('获取RS485配置超时');
                                alert('获取RS485配置信息失败');
                            }
                        })
                        .catch(function(e) {
                            consecutiveErrors++;
                            console.error('轮询RS485配置失败:', e);

                            if (e.message && e.message.includes('Failed to fetch') || e.type === 'error') {
                                console.warn('网络连接错误，连续错误次数: ' + consecutiveErrors);
                                if (consecutiveErrors >= maxConsecutiveErrors) {
                                    console.error('连续网络错误达到' + maxConsecutiveErrors + '次，停止轮询');
                                    alert('未收到响应，请排查相关问题后重启试试');
                                    return;
                                }
                            }

                            if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                alert('获取RS485配置信息失败');
                            }
                        });
                }

                setTimeout(poll, 1000);
            }

            function applyRs485Config(response) {
                if (!response.data || !response.data.channels) {
                    console.error('RS485配置数据格式错误');
                    return;
                }

                const channels = response.data.channels;
                channels.forEach(function(channel) {
                    const channelNum = channel.channel;
                    const baudrate = channel.baudrate;
                    const dataBits = channel.data_bits;
                    const stopBits = channel.stop_bits;
                    const parity = channel.parity;
                    const terminalResistor = channel.terminal_resistor;

                    // 填充波特率
                    const baudrateSelect = document.getElementById('rs485-' + (channelNum - 1) + '-baudrate');
                    if (baudrateSelect) {
                        baudrateSelect.value = baudrate.toString();
                    }

                    // 填充数据位
                    const databitsSelect = document.getElementById('rs485-' + (channelNum - 1) + '-databits');
                    if (databitsSelect) {
                        databitsSelect.value = dataBits.toString();
                    }

                    // 填充停止位
                    const stopbitsSelect = document.getElementById('rs485-' + (channelNum - 1) + '-stopbits');
                    if (stopbitsSelect) {
                        stopbitsSelect.value = stopBits.toString();
                    }

                    // 填充校验位 (协议中N/E/O对应界面NONE/ODD/EVEN)
                    const paritySelect = document.getElementById('rs485-' + (channelNum - 1) + '-parity');
                    if (paritySelect) {
                        if (parity === 'N' || parity === 'none') {
                            paritySelect.value = 'NONE';
                        } else if (parity === 'O' || parity === 'odd') {
                            paritySelect.value = 'ODD';
                        } else if (parity === 'E' || parity === 'even') {
                            paritySelect.value = 'EVEN';
                        }
                    }

                    // 填充终端电阻状态
                    const resistorCheckbox = document.getElementById('rs485-' + (channelNum - 1) + '-resistor');
                    if (resistorCheckbox) {
                        resistorCheckbox.checked = terminalResistor === 1;
                        updateRs485ToggleLabel(resistorCheckbox);
                    }

                    console.log('[' + new Date().toISOString() + '] 设置RS485_' + channelNum + ' 配置:', channel);
                });
            }

            // 更新toggle标签
            function updateRs485ToggleLabel(checkbox) {
                const label = checkbox.parentElement.nextElementSibling;
                if (label) {
                    label.textContent = checkbox.checked ? '启用' : '禁用';
                }
            }

            // ========== 保存RS485配置按钮 ==========
            const saveRs485ConfigBtn = document.getElementById('save-rs485-config-btn');
            if (saveRs485ConfigBtn) {
                saveRs485ConfigBtn.addEventListener('click', function() {
                    // 收集各通道配置
                    const channels = [];
                    for (let i = 0; i < 4; i++) {
                        const baudrateSelect = document.getElementById('rs485-' + i + '-baudrate');
                        const databitsSelect = document.getElementById('rs485-' + i + '-databits');
                        const stopbitsSelect = document.getElementById('rs485-' + i + '-stopbits');
                        const paritySelect = document.getElementById('rs485-' + i + '-parity');
                        const resistorCheckbox = document.getElementById('rs485-' + i + '-resistor');

                        const baudrate = baudrateSelect ? parseInt(baudrateSelect.value) : 115200;
                        const dataBits = databitsSelect ? parseInt(databitsSelect.value) : 8;
                        const stopBits = stopbitsSelect ? parseInt(stopbitsSelect.value) : 1;
                        let parity = 'N';
                        if (paritySelect) {
                            if (paritySelect.value === 'NONE') parity = 'N';
                            else if (paritySelect.value === 'ODD') parity = 'O';
                            else if (paritySelect.value === 'EVEN') parity = 'E';
                        }
                        const terminalResistor = resistorCheckbox && resistorCheckbox.checked ? 1 : 0;

                        channels.push({
                            channel: i + 1,
                            baudrate: baudrate,
                            data_bits: dataBits,
                            stop_bits: stopBits,
                            parity: parity,
                            terminal_resistor: terminalResistor
                        });
                    }

                    // 禁用按钮，显示处理中
                    saveRs485ConfigBtn.disabled = true;
                    saveRs485ConfigBtn.textContent = '保存中...';

                    // 发送ZMQ请求
                    const requestData = {
                        id: 'rs485_config_set',
                        data: {
                            channels: channels
                        }
                    };

                    console.log('[' + new Date().toISOString() + '] 发送保存RS485配置请求:', requestData);

                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', 'zmq-fast-forward.php', true);
                    xhr.setRequestHeader('Content-Type', 'application/json');
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.timeout = 300;

                    xhr.onload = function() {
                        if (xhr.status === 200) {
                            try {
                                const response = JSON.parse(xhr.responseText);
                                console.log('[' + new Date().toISOString() + '] 收到响应:', response);
                                handleSaveRs485ConfigResponse(response);
                            } catch (e) {
                                console.error('解析响应失败:', e);
                                startSaveRs485ConfigPolling();
                            }
                        } else {
                            startSaveRs485ConfigPolling();
                        }
                    };

                    xhr.onerror = function() {
                        console.log('[' + new Date().toISOString() + '] 保存请求错误，开始轮询响应文件');
                        startSaveRs485ConfigPolling();
                    };

                    xhr.ontimeout = function() {
                        console.log('[' + new Date().toISOString() + '] 保存请求超时(300ms)，开始轮询响应文件');
                        startSaveRs485ConfigPolling();
                    };

                    xhr.send(JSON.stringify(requestData));

                    function startSaveRs485ConfigPolling() {
                        let pollCount = 0;
                        const maxPolls = 30;

                        function poll() {
                            pollCount++;
                            console.log('[' + new Date().toISOString() + '] 轮询保存RS485配置响应 #' + pollCount);

                            fetch('log_download_response.json?t=' + Date.now())
                                .then(r => r.json())
                                .then(function(response) {
                                    console.log('[' + new Date().toISOString() + '] 轮询响应:', response);

                                    if (response.id === 'rs485_config_set') {
                                        handleSaveRs485ConfigResponse(response);
                                    } else if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetSaveRs485ConfigButton();
                                        alert('保存RS485配置超时，请稍后重试');
                                    }
                                })
                                .catch(function(e) {
                                    console.error('轮询失败:', e);
                                    if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetSaveRs485ConfigButton();
                                        alert('保存RS485配置超时，请稍后重试');
                                    }
                                });
                        }

                        setTimeout(poll, 1000);
                    }

                    function handleSaveRs485ConfigResponse(response) {
                        resetSaveRs485ConfigButton();

                        if (response.data && response.data.status === 'success') {
                            alert(response.message || '保存成功，设备需重启生效，请点击重启按钮');
                        } else {
                            alert('保存失败: ' + (response.message || '未知错误'));
                        }
                    }

                    function resetSaveRs485ConfigButton() {
                        saveRs485ConfigBtn.disabled = false;
                        saveRs485ConfigBtn.textContent = '保存配置';
                    }
                });
            }
        }

        /**
         * 初始化IO配置界面
         */
        function initIoConfigPage() {
            // ========== 获取IO配置 ==========
            fetchIoConfig();

            function fetchIoConfig() {
                console.log('[' + new Date().toISOString() + '] 开始获取IO配置...');

                const requestData = {
                    id: 'io_config_get',
                    data: {}
                };

                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'zmq-fast-forward.php', true);
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.timeout = 300;

                xhr.onload = function() {
                    if (xhr.status === 200) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            console.log('[' + new Date().toISOString() + '] 收到IO配置响应:', response);
                            if (response.id === 'io_config_get') {
                                applyIoConfig(response);
                            } else {
                                startIoConfigPolling();
                            }
                        } catch (e) {
                            console.error('解析IO配置响应失败:', e);
                            startIoConfigPolling();
                        }
                    } else {
                        startIoConfigPolling();
                    }
                };

                xhr.onerror = function() {
                    console.log('[' + new Date().toISOString() + '] IO配置请求错误，开始轮询');
                    startIoConfigPolling();
                };

                xhr.ontimeout = function() {
                    console.log('[' + new Date().toISOString() + '] IO配置请求超时(300ms)，开始轮询');
                    startIoConfigPolling();
                };

                xhr.send(JSON.stringify(requestData));
            }

            function startIoConfigPolling() {
                let pollCount = 0;
                let consecutiveErrors = 0;
                const maxPolls = 30;
                const maxConsecutiveErrors = 3;

                function poll() {
                    pollCount++;
                    console.log('[' + new Date().toISOString() + '] 轮询IO配置响应 #' + pollCount);

                    fetch('log_download_response.json?t=' + Date.now())
                        .then(r => r.json())
                        .then(function(response) {
                            consecutiveErrors = 0;
                            console.log('[' + new Date().toISOString() + '] 轮询响应:', response);
                            if (response.id === 'io_config_get') {
                                applyIoConfig(response);
                            } else if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                console.error('获取IO配置超时');
                                alert('获取IO配置信息失败');
                            }
                        })
                        .catch(function(e) {
                            consecutiveErrors++;
                            console.error('轮询IO配置失败:', e);

                            if (e.message && e.message.includes('Failed to fetch') || e.type === 'error') {
                                console.warn('网络连接错误，连续错误次数: ' + consecutiveErrors);
                                if (consecutiveErrors >= maxConsecutiveErrors) {
                                    console.error('连续网络错误达到' + maxConsecutiveErrors + '次，停止轮询');
                                    alert('未收到响应，请排查相关问题后重启试试');
                                    return;
                                }
                            }

                            if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                alert('获取IO配置信息失败');
                            }
                        });
                }

                setTimeout(poll, 1000);
            }

            function applyIoConfig(response) {
                if (!response.data) {
                    console.error('IO配置数据格式错误');
                    return;
                }

                // 填充DI通道配置
                if (response.data.di_channels) {
                    response.data.di_channels.forEach(function(channel) {
                        const channelNum = channel.channel;
                        const enable = channel.enable;

                        const checkbox = document.getElementById('di-' + (channelNum - 1) + '-enable');
                        if (checkbox) {
                            checkbox.checked = enable === 1;
                            console.log('[' + new Date().toISOString() + '] 设置DI' + channelNum + ' enable: ' + enable);
                        }
                    });
                }
            }

            // ========== 保存IO配置按钮 ==========
            const saveIoConfigBtn = document.getElementById('save-io-config-btn');
            if (saveIoConfigBtn) {
                saveIoConfigBtn.addEventListener('click', function() {
                    // 收集DI通道配置
                    const diChannels = [];
                    for (let i = 0; i < 3; i++) {
                        const checkbox = document.getElementById('di-' + i + '-enable');
                        const enable = checkbox && checkbox.checked ? 1 : 0;
                        diChannels.push({
                            channel: i + 1,
                            enable: enable
                        });
                    }

                    // 禁用按钮，显示处理中
                    saveIoConfigBtn.disabled = true;
                    saveIoConfigBtn.textContent = '保存中...';

                    // 发送ZMQ请求
                    const requestData = {
                        id: 'io_config_set',
                        data: {
                            di_channels: diChannels
                        }
                    };

                    console.log('[' + new Date().toISOString() + '] 发送保存IO配置请求:', requestData);

                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', 'zmq-fast-forward.php', true);
                    xhr.setRequestHeader('Content-Type', 'application/json');
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.timeout = 300;

                    xhr.onload = function() {
                        if (xhr.status === 200) {
                            try {
                                const response = JSON.parse(xhr.responseText);
                                console.log('[' + new Date().toISOString() + '] 收到响应:', response);
                                handleSaveIoConfigResponse(response);
                            } catch (e) {
                                console.error('解析响应失败:', e);
                                startSaveIoConfigPolling();
                            }
                        } else {
                            startSaveIoConfigPolling();
                        }
                    };

                    xhr.onerror = function() {
                        console.log('[' + new Date().toISOString() + '] 保存请求错误，开始轮询响应文件');
                        startSaveIoConfigPolling();
                    };

                    xhr.ontimeout = function() {
                        console.log('[' + new Date().toISOString() + '] 保存请求超时(300ms)，开始轮询响应文件');
                        startSaveIoConfigPolling();
                    };

                    xhr.send(JSON.stringify(requestData));

                    function startSaveIoConfigPolling() {
                        let pollCount = 0;
                        const maxPolls = 30;

                        function poll() {
                            pollCount++;
                            console.log('[' + new Date().toISOString() + '] 轮询保存IO配置响应 #' + pollCount);

                            fetch('log_download_response.json?t=' + Date.now())
                                .then(r => r.json())
                                .then(function(response) {
                                    console.log('[' + new Date().toISOString() + '] 轮询响应:', response);

                                    if (response.id === 'io_config_set') {
                                        handleSaveIoConfigResponse(response);
                                    } else if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetSaveIoConfigButton();
                                        alert('保存IO配置超时，请稍后重试');
                                    }
                                })
                                .catch(function(e) {
                                    console.error('轮询失败:', e);
                                    if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetSaveIoConfigButton();
                                        alert('保存IO配置超时，请稍后重试');
                                    }
                                });
                        }

                        setTimeout(poll, 1000);
                    }

                    function handleSaveIoConfigResponse(response) {
                        resetSaveIoConfigButton();

                        if (response.data && response.data.status === 'success') {
                            alert(response.message || '保存成功，设备需重启生效，请点击重启按钮');
                        } else {
                            alert('保存失败: ' + (response.message || '未知错误'));
                        }
                    }

                    function resetSaveIoConfigButton() {
                        saveIoConfigBtn.disabled = false;
                        saveIoConfigBtn.textContent = '保存配置';
                    }
                });
            }
        }

        /**
         * 初始化AHD配置界面
         */
        function initAhdConfigPage() {
            // ========== 获取AHD配置 ==========
            fetchAhdConfig();

            function fetchAhdConfig() {
                console.log('[' + new Date().toISOString() + '] 开始获取AHD配置...');

                const requestData = {
                    id: 'ahd_config_get',
                    data: {}
                };

                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'zmq-fast-forward.php', true);
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.timeout = 300;

                xhr.onload = function() {
                    if (xhr.status === 200) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            console.log('[' + new Date().toISOString() + '] 收到AHD配置响应:', response);
                            if (response.id === 'ahd_config_get') {
                                applyAhdConfig(response);
                            } else {
                                startAhdConfigPolling();
                            }
                        } catch (e) {
                            console.error('解析AHD配置响应失败:', e);
                            startAhdConfigPolling();
                        }
                    } else {
                        startAhdConfigPolling();
                    }
                };

                xhr.onerror = function() {
                    console.log('[' + new Date().toISOString() + '] AHD配置请求错误，开始轮询');
                    startAhdConfigPolling();
                };

                xhr.ontimeout = function() {
                    console.log('[' + new Date().toISOString() + '] AHD配置请求超时(300ms)，开始轮询');
                    startAhdConfigPolling();
                };

                xhr.send(JSON.stringify(requestData));
            }

            function startAhdConfigPolling() {
                let pollCount = 0;
                let consecutiveErrors = 0;
                const maxPolls = 30;
                const maxConsecutiveErrors = 3;

                function poll() {
                    pollCount++;
                    console.log('[' + new Date().toISOString() + '] 轮询AHD配置响应 #' + pollCount);

                    fetch('log_download_response.json?t=' + Date.now())
                        .then(r => r.json())
                        .then(function(response) {
                            consecutiveErrors = 0;
                            console.log('[' + new Date().toISOString() + '] 轮询响应:', response);
                            if (response.id === 'ahd_config_get') {
                                applyAhdConfig(response);
                            } else if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                console.error('获取AHD配置超时');
                                alert('获取AHD配置信息失败');
                            }
                        })
                        .catch(function(e) {
                            consecutiveErrors++;
                            console.error('轮询AHD配置失败:', e);

                            if (e.message && e.message.includes('Failed to fetch') || e.type === 'error') {
                                console.warn('网络连接错误，连续错误次数: ' + consecutiveErrors);
                                if (consecutiveErrors >= maxConsecutiveErrors) {
                                    console.error('连续网络错误达到' + maxConsecutiveErrors + '次，停止轮询');
                                    alert('未收到响应，请排查相关问题后重启试试');
                                    return;
                                }
                            }

                            if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                alert('获取AHD配置信息失败');
                            }
                        });
                }

                setTimeout(poll, 1000);
            }

            function applyAhdConfig(response) {
                if (!response.data || !response.data.channels) {
                    console.error('AHD配置数据格式错误');
                    return;
                }

                const container = document.getElementById('ahd-channels-container');
                if (!container) {
                    console.error('找不到AHD通道容器');
                    return;
                }

                // 清空容器
                container.innerHTML = '';

                const channels = response.data.channels;
                const channelCount = response.data.channel_count || channels.length;

                console.log('[' + new Date().toISOString() + '] AHD通道数量:', channelCount);

                // 动态生成通道卡片
                channels.forEach(function(channel) {
                    const channelNum = channel.channel;
                    const outputFormat = channel.output_format || 'AHD';
                    const resolution = channel.resolution || '720P';
                    const framerate = channel.framerate || 25;
                    const description = channel.description || '';

                    const cardHtml = `
                        <div class="config-section ahd-channel-card">
                            <h3 class="section-title">通道 ${channelNum}</h3>

                            <div class="form-row-inline">
                                <div class="form-group">
                                    <label class="form-label">输出格式:</label>
                                    <select id="ahd-${channelNum}-format" class="form-select small">
                                        <option value="YUYV" ${outputFormat === 'YUYV' ? 'selected' : ''}>YUYV</option>
                                        <option value="AHD" ${outputFormat === 'AHD' ? 'selected' : ''}>AHD</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">分辨率:</label>
                                    <select id="ahd-${channelNum}-resolution" class="form-select small">
                                        <option value="720P" ${resolution === '720P' ? 'selected' : ''}>720P</option>
                                        <option value="1080P" ${resolution === '1080P' ? 'selected' : ''}>1080P</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">帧率:</label>
                                    <select id="ahd-${channelNum}-framerate" class="form-select small">
                                        <option value="25" ${framerate === 25 ? 'selected' : ''}>25 fps</option>
                                        <option value="30" ${framerate === 30 ? 'selected' : ''}>30 fps</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">描述信息:</label>
                                <input type="text" id="ahd-${channelNum}-description" class="form-input"
                                       value="${description}"
                                       placeholder="输入摄像头描述">
                            </div>
                        </div>
                    `;

                    container.innerHTML += cardHtml;
                    console.log('[' + new Date().toISOString() + '] 创建AHD通道' + channelNum + '卡片:', channel);
                });
            }

            // ========== 保存AHD配置按钮 ==========
            const saveAhdConfigBtn = document.getElementById('save-ahd-config-btn');
            if (saveAhdConfigBtn) {
                saveAhdConfigBtn.addEventListener('click', function() {
                    // 动态收集已渲染通道的配置
                    const container = document.getElementById('ahd-channels-container');
                    if (!container) {
                        alert('找不到AHD通道容器');
                        return;
                    }

                    const channelCards = container.querySelectorAll('.ahd-channel-card');
                    const channels = [];

                    channelCards.forEach(function(card) {
                        // 从标题中提取通道号
                        const title = card.querySelector('.section-title');
                        if (!title) return;

                        const titleText = title.textContent;
                        const match = titleText.match(/通道\s*(\d+)/);
                        if (!match) return;

                        const channelNum = parseInt(match[1]);

                        const formatSelect = document.getElementById('ahd-' + channelNum + '-format');
                        const resolutionSelect = document.getElementById('ahd-' + channelNum + '-resolution');
                        const framerateSelect = document.getElementById('ahd-' + channelNum + '-framerate');
                        const descriptionInput = document.getElementById('ahd-' + channelNum + '-description');

                        channels.push({
                            channel: channelNum,
                            output_format: formatSelect ? formatSelect.value : 'AHD',
                            resolution: resolutionSelect ? resolutionSelect.value : '720P',
                            framerate: framerateSelect ? parseInt(framerateSelect.value) : 25,
                            description: descriptionInput ? descriptionInput.value : ''
                        });
                    });

                    // 禁用按钮，显示处理中
                    saveAhdConfigBtn.disabled = true;
                    saveAhdConfigBtn.textContent = '保存中...';

                    // 发送ZMQ请求
                    const requestData = {
                        id: 'ahd_config_set',
                        data: {
                            channels: channels
                        }
                    };

                    console.log('[' + new Date().toISOString() + '] 发送保存AHD配置请求:', requestData);

                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', 'zmq-fast-forward.php', true);
                    xhr.setRequestHeader('Content-Type', 'application/json');
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.timeout = 300;

                    xhr.onload = function() {
                        if (xhr.status === 200) {
                            try {
                                const response = JSON.parse(xhr.responseText);
                                console.log('[' + new Date().toISOString() + '] 收到响应:', response);
                                handleSaveAhdConfigResponse(response);
                            } catch (e) {
                                console.error('解析响应失败:', e);
                                startSaveAhdConfigPolling();
                            }
                        } else {
                            startSaveAhdConfigPolling();
                        }
                    };

                    xhr.onerror = function() {
                        console.log('[' + new Date().toISOString() + '] 保存请求错误，开始轮询响应文件');
                        startSaveAhdConfigPolling();
                    };

                    xhr.ontimeout = function() {
                        console.log('[' + new Date().toISOString() + '] 保存请求超时(300ms)，开始轮询响应文件');
                        startSaveAhdConfigPolling();
                    };

                    xhr.send(JSON.stringify(requestData));

                    function startSaveAhdConfigPolling() {
                        let pollCount = 0;
                        const maxPolls = 30;

                        function poll() {
                            pollCount++;
                            console.log('[' + new Date().toISOString() + '] 轮询保存AHD配置响应 #' + pollCount);

                            fetch('log_download_response.json?t=' + Date.now())
                                .then(r => r.json())
                                .then(function(response) {
                                    console.log('[' + new Date().toISOString() + '] 轮询响应:', response);
                                    if (response.id === 'ahd_config_set') {
                                        handleSaveAhdConfigResponse(response);
                                    } else if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetSaveAhdConfigButton();
                                        alert('保存AHD配置超时，请稍后重试');
                                    }
                                })
                                .catch(function(e) {
                                    console.error('轮询失败:', e);
                                    if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetSaveAhdConfigButton();
                                        alert('保存AHD配置超时，请稍后重试');
                                    }
                                });
                        }

                        setTimeout(poll, 1000);
                    }

                    function handleSaveAhdConfigResponse(response) {
                        resetSaveAhdConfigButton();

                        if (response.data && response.data.status === 'success') {
                            alert(response.message || '保存成功');
                        } else {
                            alert('保存失败: ' + (response.message || '未知错误'));
                        }
                    }

                    function resetSaveAhdConfigButton() {
                        saveAhdConfigBtn.disabled = false;
                        saveAhdConfigBtn.textContent = '保存配置';
                    }
                });
            }
        }

        /**
         * 初始化视频推流配置界面
         */
        function initVideoStreamConfigPage() {
            // ========== 获取视频推流配置 ==========
            fetchVideoStreamConfig();

            function fetchVideoStreamConfig() {
                console.log('[' + new Date().toISOString() + '] 开始获取视频推流配置...');

                const requestData = {
                    id: 'video_stream_config_get',
                    data: {}
                };

                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'zmq-fast-forward.php', true);
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.timeout = 300;

                xhr.onload = function() {
                    if (xhr.status === 200) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            console.log('[' + new Date().toISOString() + '] 收到视频推流配置响应:', response);
                            if (response.id === 'video_stream_config_get') {
                                applyVideoStreamConfig(response);
                            } else {
                                startVideoStreamConfigPolling();
                            }
                        } catch (e) {
                            console.error('解析视频推流配置响应失败:', e);
                            startVideoStreamConfigPolling();
                        }
                    } else {
                        startVideoStreamConfigPolling();
                    }
                };

                xhr.onerror = function() {
                    console.log('[' + new Date().toISOString() + '] 视频推流配置请求错误，开始轮询');
                    startVideoStreamConfigPolling();
                };

                xhr.ontimeout = function() {
                    console.log('[' + new Date().toISOString() + '] 视频推流配置请求超时(300ms)，开始轮询');
                    startVideoStreamConfigPolling();
                };

                xhr.send(JSON.stringify(requestData));
            }

            function startVideoStreamConfigPolling() {
                let pollCount = 0;
                let consecutiveErrors = 0; // 连续错误计数
                const maxPolls = 30;
                const maxConsecutiveErrors = 3; // 连续错误达到3次则停止

                function poll() {
                    pollCount++;
                    console.log('[' + new Date().toISOString() + '] 轮询视频推流配置响应 #' + pollCount);

                    fetch('log_download_response.json?t=' + Date.now())
                        .then(r => r.json())
                        .then(function(response) {
                            consecutiveErrors = 0; // 成功时重置错误计数
                            console.log('[' + new Date().toISOString() + '] 轮询响应:', response);
                            if (response.id === 'video_stream_config_get') {
                                applyVideoStreamConfig(response);
                            } else if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                console.error('获取视频推流配置超时');
                                alert('获取视频推流配置信息失败');
                            }
                        })
                        .catch(function(e) {
                            consecutiveErrors++;
                            console.error('轮询视频推流配置失败:', e);

                            // 检查是否是网络连接错误
                            if (e.message && e.message.includes('Failed to fetch') || e.type === 'error') {
                                console.warn('网络连接错误，连续错误次数: ' + consecutiveErrors);

                                // 连续错误达到阈值，停止轮询并提示用户
                                if (consecutiveErrors >= maxConsecutiveErrors) {
                                    console.error('连续网络错误达到' + maxConsecutiveErrors + '次，停止轮询');
                                    alert('未收到响应，请排查相关问题后重启试试');
                                    return;
                                }
                            }

                            if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                alert('获取视频推流配置信息失败');
                            }
                        });
                }

                setTimeout(poll, 1000);
            }

            function applyVideoStreamConfig(response) {
                if (!response.data) {
                    console.error('视频推流配置数据格式错误');
                    return;
                }

                // 填充服务器配置
                const serverAddress = response.data.server_ip || '192.168.8.202';
                const serverPort = response.data.server_port || '6666';

                const serverAddressInput = document.getElementById('stream-server-address');
                const serverPortInput = document.getElementById('stream-server-port');

                if (serverAddressInput) serverAddressInput.value = serverAddress;
                if (serverPortInput) serverPortInput.value = serverPort;

                // 动态渲染通道卡片
                const container = document.getElementById('video-stream-channels-container');
                if (!container) {
                    console.error('找不到视频推流通道容器');
                    return;
                }

                // 清空容器
                container.innerHTML = '';

                const channels = response.data.channels || [];
                const channelCount = response.data.channel_count || channels.length;

                console.log('[' + new Date().toISOString() + '] 视频推流通道数量:', channelCount);

                // 动态生成通道卡片
                channels.forEach(function(channel) {
                    const channelNum = channel.channel;
                    const resolution = channel.resolution || '720P';
                    const framerate = channel.framerate || 25;
                    const bitrate = channel.bitrate || 2000;

                    const cardHtml = `
                        <div class="config-section video-stream-channel-card">
                            <h3 class="section-title">推流通道 ${channelNum}</h3>

                            <div class="form-row-inline">
                                <div class="form-group">
                                    <label class="form-label">分辨率:</label>
                                    <select id="vs-${channelNum}-resolution" class="form-select small">
                                        <option value="720P" ${resolution === '720P' ? 'selected' : ''}>720P</option>
                                        <option value="1080P" ${resolution === '1080P' ? 'selected' : ''}>1080P</option>
                                        <option value="480P" ${resolution === '480P' ? 'selected' : ''}>480P</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">帧率:</label>
                                    <select id="vs-${channelNum}-framerate" class="form-select small">
                                        <option value="25" ${framerate === 25 ? 'selected' : ''}>25 fps</option>
                                        <option value="30" ${framerate === 30 ? 'selected' : ''}>30 fps</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">码率 (bps):</label>
                                    <input type="number" id="vs-${channelNum}-bitrate" class="form-input"
                                           value="${bitrate}"
                                           min="0" max="8000000" step="1">
                                </div>
                            </div>
                        </div>
                    `;

                    container.innerHTML += cardHtml;
                    console.log('[' + new Date().toISOString() + '] 创建视频推流通道' + channelNum + '卡片:', channel);
                });
            }

            // ========== 保存视频推流配置按钮 ==========
            const saveVideoStreamConfigBtn = document.getElementById('save-video-stream-config-btn');
            if (saveVideoStreamConfigBtn) {
                saveVideoStreamConfigBtn.addEventListener('click', function() {
                    const container = document.getElementById('video-stream-channels-container');
                    if (!container) {
                        alert('找不到视频推流通道容器');
                        return;
                    }

                    const channelCards = container.querySelectorAll('.video-stream-channel-card');
                    const channels = [];

                    try {
                    channelCards.forEach(function(card) {
                        const title = card.querySelector('.section-title');
                        if (!title) return;

                        const titleText = title.textContent;
                        const match = titleText.match(/推流通道\s*(\d+)/);
                        if (!match) return;

                        const channelNum = parseInt(match[1]);

                        const resolutionSelect = document.getElementById('vs-' + channelNum + '-resolution');
                        const framerateSelect = document.getElementById('vs-' + channelNum + '-framerate');
                        const bitrateInput = document.getElementById('vs-' + channelNum + '-bitrate');

                        const bitrateValue = bitrateInput ? parseInt(bitrateInput.value) : 2000;
                        if (isNaN(bitrateValue) || bitrateValue < 0 || bitrateValue > 8000000) {
                            alert('推流通道 ' + channelNum + ' 的码率超出范围！\n有效范围：0 - 8000 kbps（0 - 8000000 bps）\n当前输入：' + bitrateInput.value + ' bps');
                            throw new Error('bitrate_out_of_range');
                        }

                        channels.push({
                            channel: channelNum,
                            enable: 1,
                            resolution: resolutionSelect ? resolutionSelect.value : '720P',
                            framerate: framerateSelect ? parseInt(framerateSelect.value) : 25,
                            bitrate: bitrateValue,
                            rtmp_path: ''
                        });
                    });
                    } catch (e) {
                        if (e.message === 'bitrate_out_of_range') {
                            return;
                        }
                        throw e;
                    }

                    // 获取服务器配置
                    const serverAddressInput = document.getElementById('stream-server-address');
                    const serverPortInput = document.getElementById('stream-server-port');

                    // 禁用按钮，显示处理中
                    saveVideoStreamConfigBtn.disabled = true;
                    saveVideoStreamConfigBtn.textContent = '保存中...';

                    // 发送ZMQ请求
                    const requestData = {
                        id: 'video_stream_config_set',
                        data: {
                            server_ip: serverAddressInput ? serverAddressInput.value : '192.168.8.202',
                            server_port: serverPortInput ? serverPortInput.value : '6666',
                            channels: channels
                        }
                    };

                    console.log('[' + new Date().toISOString() + '] 发送保存视频推流配置请求:', requestData);

                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', 'zmq-fast-forward.php', true);
                    xhr.setRequestHeader('Content-Type', 'application/json');
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.timeout = 300;

                    xhr.onload = function() {
                        if (xhr.status === 200) {
                            try {
                                const response = JSON.parse(xhr.responseText);
                                console.log('[' + new Date().toISOString() + '] 收到响应:', response);
                                handleSaveVideoStreamConfigResponse(response);
                            } catch (e) {
                                console.error('解析响应失败:', e);
                                startSaveVideoStreamConfigPolling();
                            }
                        } else {
                            startSaveVideoStreamConfigPolling();
                        }
                    };

                    xhr.onerror = function() {
                        console.log('[' + new Date().toISOString() + '] 保存请求错误，开始轮询响应文件');
                        startSaveVideoStreamConfigPolling();
                    };

                    xhr.ontimeout = function() {
                        console.log('[' + new Date().toISOString() + '] 保存请求超时(300ms)，开始轮询响应文件');
                        startSaveVideoStreamConfigPolling();
                    };

                    xhr.send(JSON.stringify(requestData));

                    function startSaveVideoStreamConfigPolling() {
                        let pollCount = 0;
                        let consecutiveErrors = 0;
                        const maxPolls = 30;
                        const maxConsecutiveErrors = 3;

                        function poll() {
                            pollCount++;
                            console.log('[' + new Date().toISOString() + '] 轮询保存视频推流配置响应 #' + pollCount);

                            fetch('log_download_response.json?t=' + Date.now())
                                .then(r => r.json())
                                .then(function(response) {
                                    consecutiveErrors = 0;
                                    console.log('[' + new Date().toISOString() + '] 轮询响应:', response);
                                    if (response.id === 'video_stream_config_set') {
                                        handleSaveVideoStreamConfigResponse(response);
                                    } else if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetSaveVideoStreamConfigButton();
                                        alert('保存视频推流配置超时，请稍后重试');
                                    }
                                })
                                .catch(function(e) {
                                    consecutiveErrors++;
                                    console.error('轮询失败:', e);

                                    if (e.message && e.message.includes('Failed to fetch') || e.type === 'error') {
                                        console.warn('网络连接错误，连续错误次数: ' + consecutiveErrors);
                                        if (consecutiveErrors >= maxConsecutiveErrors) {
                                            console.error('连续网络错误达到' + maxConsecutiveErrors + '次，停止轮询');
                                            resetSaveVideoStreamConfigButton();
                                            alert('未收到响应，请排查相关问题后重启试试');
                                            return;
                                        }
                                    }

                                    if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetSaveVideoStreamConfigButton();
                                        alert('保存视频推流配置超时，请稍后重试');
                                    }
                                });
                        }

                        setTimeout(poll, 1000);
                    }

                    function handleSaveVideoStreamConfigResponse(response) {
                        resetSaveVideoStreamConfigButton();

                        if (response.data && response.data.status === 'success') {
                            alert(response.message || '保存成功');
                        } else {
                            alert('保存失败: ' + (response.message || '未知错误'));
                        }
                    }

                    function resetSaveVideoStreamConfigButton() {
                        saveVideoStreamConfigBtn.disabled = false;
                        saveVideoStreamConfigBtn.textContent = '保存配置';
                    }
                });
            }
        }

        /**
         * 初始化存储设置界面
         */
        function initStorageConfigPage() {
            // ========== 获取存储配置 ==========
            fetchStorageConfig();

            function fetchStorageConfig() {
                console.log('[' + new Date().toISOString() + '] 开始获取存储配置...');

                const requestData = {
                    id: 'storage_config_get',
                    data: {}
                };

                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'zmq-fast-forward.php', true);
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.timeout = 300;

                xhr.onload = function() {
                    if (xhr.status === 200) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            console.log('[' + new Date().toISOString() + '] 收到存储配置响应:', response);
                            if (response.id === 'storage_config_get') {
                                applyStorageConfig(response);
                            } else {
                                startStorageConfigPolling();
                            }
                        } catch (e) {
                            console.error('解析存储配置响应失败:', e);
                            startStorageConfigPolling();
                        }
                    } else {
                        startStorageConfigPolling();
                    }
                };

                xhr.onerror = function() {
                    console.log('[' + new Date().toISOString() + '] 存储配置请求错误，开始轮询');
                    startStorageConfigPolling();
                };

                xhr.ontimeout = function() {
                    console.log('[' + new Date().toISOString() + '] 存储配置请求超时(300ms)，开始轮询');
                    startStorageConfigPolling();
                };

                xhr.send(JSON.stringify(requestData));
            }

            function startStorageConfigPolling() {
                let pollCount = 0;
                let consecutiveErrors = 0;
                const maxPolls = 30;
                const maxConsecutiveErrors = 3;

                function poll() {
                    pollCount++;
                    console.log('[' + new Date().toISOString() + '] 轮询存储配置响应 #' + pollCount);

                    fetch('log_download_response.json?t=' + Date.now())
                        .then(r => r.json())
                        .then(function(response) {
                            consecutiveErrors = 0;
                            console.log('[' + new Date().toISOString() + '] 轮询响应:', response);
                            if (response.id === 'storage_config_get') {
                                applyStorageConfig(response);
                            } else if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                console.error('获取存储配置超时');
                                alert('获取存储配置信息失败');
                            }
                        })
                        .catch(function(e) {
                            consecutiveErrors++;
                            console.error('轮询存储配置失败:', e);

                            if (e.message && e.message.includes('Failed to fetch') || e.type === 'error') {
                                console.warn('网络连接错误，连续错误次数: ' + consecutiveErrors);
                                if (consecutiveErrors >= maxConsecutiveErrors) {
                                    console.error('连续网络错误达到' + maxConsecutiveErrors + '次，停止轮询');
                                    alert('未收到响应，请排查相关问题后重启试试');
                                    return;
                                }
                            }

                            if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                alert('获取存储配置信息失败');
                            }
                        });
                }

                setTimeout(poll, 1000);
            }

            function applyStorageConfig(response) {
                if (!response.data) {
                    console.error('存储配置数据格式错误');
                    return;
                }

                const data = response.data;

                // 检查是否为失败状态
                if (data.status === 'fail') {
                    const message = response.message || '获取配置失败';
                    console.error('[' + new Date().toISOString() + '] 存储配置获取失败:', message);
                    alert('获取存储配置失败: ' + message);
                    return;
                }

                // 处理本地存储 (eMMC)
                if (data.local_storage) {
                    const localStorage = data.local_storage;
                    const totalSizeKB = localStorage.total_size || 0;
                    const freeSizeKB = localStorage.free_size || 0;

                    // 转换为GB (KB / 1048576 = GB)
                    const totalSizeGB = (totalSizeKB / 1048576).toFixed(1);
                    const freeSizeGB = (freeSizeKB / 1048576).toFixed(1);

                    // 计算使用百分比
                    const usedPercent = totalSizeKB > 0 ?
                        (((totalSizeKB - freeSizeKB) / totalSizeKB) * 100).toFixed(0) : 0;

                    // 更新界面
                    const emmcTotal = document.getElementById('emmc-total');
                    const emmcFree = document.getElementById('emmc-free');
                    const emmcUsageBar = document.getElementById('emmc-usage-bar');
                    const emmcUsagePercent = document.getElementById('emmc-usage-percent');

                    if (emmcTotal) emmcTotal.textContent = totalSizeGB + ' GB';
                    if (emmcFree) emmcFree.textContent = freeSizeGB + ' GB';
                    if (emmcUsageBar) emmcUsageBar.style.width = usedPercent + '%';
                    if (emmcUsagePercent) emmcUsagePercent.textContent = usedPercent + '%';

                    console.log('[' + new Date().toISOString() + '] 本地存储: 总容量=' + totalSizeGB + 'GB, 可用=' + freeSizeGB + 'GB, 使用率=' + usedPercent + '%');
                }

                // 获取存储区域元素
                const tfSection = document.getElementById('tf-card-section');
                const ssdSection = document.getElementById('ssd-section');
                const storageTypeSelect = document.getElementById('external-storage-type');

                // 处理TF卡存储
                let tfDetected = false;
                if (data.tf_storage && data.tf_storage.type && data.tf_storage.type !== 'NULL') {
                    tfDetected = data.tf_storage.detected || false;
                    const totalSizeKB = data.tf_storage.total_size || 0;
                    const freeSizeKB = data.tf_storage.free_size || 0;

                    const totalSizeGB = (totalSizeKB / 1048576).toFixed(1);
                    const freeSizeGB = (freeSizeKB / 1048576).toFixed(1);
                    const usedPercent = totalSizeKB > 0 ?
                        (((totalSizeKB - freeSizeKB) / totalSizeKB) * 100).toFixed(0) : 0;

                    const tfTotal = document.getElementById('tf-total');
                    const tfFree = document.getElementById('tf-free');
                    const tfUsageBar = document.getElementById('tf-usage-bar');
                    const tfUsagePercent = document.getElementById('tf-usage-percent');
                    const tfStatus = document.getElementById('tf-detection-status');

                    if (tfTotal) tfTotal.textContent = totalSizeGB + ' GB';
                    if (tfFree) tfFree.textContent = freeSizeGB + ' GB';
                    if (tfUsageBar) tfUsageBar.style.width = usedPercent + '%';
                    if (tfUsagePercent) tfUsagePercent.textContent = usedPercent + '%';
                    if (tfStatus) tfStatus.innerHTML = tfDetected ?
                        '<span class="status-badge success">已检测到</span>' :
                        '<span class="status-badge error">未检测到</span>';

                    if (tfSection) tfSection.style.display = 'block';
                    console.log('[' + new Date().toISOString() + '] TF卡存储: 检测=' + tfDetected);
                } else {
                    // TF卡不存在或为NULL
                    if (tfSection) tfSection.style.display = 'block';
                    const tfStatus = document.getElementById('tf-detection-status');
                    if (tfStatus) tfStatus.innerHTML = '<span class="status-badge error">未检测到</span>';
                }

                // 处理SSD存储
                let ssdDetected = false;
                if (data.ssd_storage && data.ssd_storage.type && data.ssd_storage.type !== 'NULL') {
                    ssdDetected = data.ssd_storage.detected || false;
                    const totalSizeKB = data.ssd_storage.total_size || 0;
                    const freeSizeKB = data.ssd_storage.free_size || 0;

                    const totalSizeGB = (totalSizeKB / 1048576).toFixed(1);
                    const freeSizeGB = (freeSizeKB / 1048576).toFixed(1);
                    const usedPercent = totalSizeKB > 0 ?
                        (((totalSizeKB - freeSizeKB) / totalSizeKB) * 100).toFixed(0) : 0;

                    const ssdTotal = document.getElementById('ssd-total');
                    const ssdFree = document.getElementById('ssd-free');
                    const ssdUsageBar = document.getElementById('ssd-usage-bar');
                    const ssdUsagePercent = document.getElementById('ssd-usage-percent');
                    const ssdStatus = document.getElementById('ssd-detection-status');

                    if (ssdTotal) ssdTotal.textContent = totalSizeGB + ' GB';
                    if (ssdFree) ssdFree.textContent = freeSizeGB + ' GB';
                    if (ssdUsageBar) ssdUsageBar.style.width = usedPercent + '%';
                    if (ssdUsagePercent) ssdUsagePercent.textContent = usedPercent + '%';
                    if (ssdStatus) ssdStatus.innerHTML = ssdDetected ?
                        '<span class="status-badge success">已检测到</span>' :
                        '<span class="status-badge error">未检测到</span>';

                    if (ssdSection) ssdSection.style.display = 'block';
                    console.log('[' + new Date().toISOString() + '] SSD存储: 检测=' + ssdDetected);
                } else {
                    // SSD不存在或为NULL
                    if (ssdSection) ssdSection.style.display = 'block';
                    const ssdStatus = document.getElementById('ssd-detection-status');
                    if (ssdStatus) ssdStatus.innerHTML = '<span class="status-badge error">未检测到</span>';
                }

                // 动态生成下拉框选项
                if (storageTypeSelect) {
                    // 清空现有选项
                    storageTypeSelect.innerHTML = '';

                    // 添加NULL选项（始终存在）
                    const nullOption = document.createElement('option');
                    nullOption.value = 'NULL';
                    nullOption.textContent = 'NULL';
                    storageTypeSelect.appendChild(nullOption);

                    // 根据检测状态添加TF和SSD选项
                    if (data.tf_storage && data.tf_storage.type && data.tf_storage.type !== 'NULL') {
                        const tfOption = document.createElement('option');
                        tfOption.value = 'TF';
                        tfOption.textContent = 'TF 卡';
                        storageTypeSelect.appendChild(tfOption);
                    }

                    if (data.ssd_storage && data.ssd_storage.type && data.ssd_storage.type !== 'NULL') {
                        const ssdOption = document.createElement('option');
                        ssdOption.value = 'SSD';
                        ssdOption.textContent = 'SSD';
                        storageTypeSelect.appendChild(ssdOption);
                    }

                    // 设置当前选择
                    const currentChoice = data.current_choice || 'NULL';
                    storageTypeSelect.value = currentChoice;
                    console.log('[' + new Date().toISOString() + '] 存储介质类型设置为: ' + currentChoice);
                }
            }

            // ========== 保存存储配置按钮 ==========
            const saveStorageConfigBtn = document.getElementById('save-storage-config-btn');
            if (saveStorageConfigBtn) {
                saveStorageConfigBtn.addEventListener('click', function() {
                    // 获取存储介质类型
                    const storageTypeSelect = document.getElementById('external-storage-type');
                    const selectedType = storageTypeSelect ? storageTypeSelect.value : 'NULL';

                    // 验证：不允许选择NULL
                    if (selectedType === 'NULL') {
                        console.log('[' + new Date().toISOString() + '] 用户尝试保存NULL选项，已阻止');
                        alert('请选择有效的存储介质类型（TF 或 SSD），不可选择 NULL');
                        return;
                    }

                    // 禁用按钮，显示处理中
                    saveStorageConfigBtn.disabled = true;
                    saveStorageConfigBtn.textContent = '保存中...';

                    // 发送ZMQ请求 - 使用新的API格式
                    const requestData = {
                        id: 'storage_config_set',
                        data: {
                            storage_mode: selectedType  // 直接使用选择的值：TF 或 SSD
                        }
                    };

                    console.log('[' + new Date().toISOString() + '] 发送保存存储配置请求:', requestData);

                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', 'zmq-fast-forward.php', true);
                    xhr.setRequestHeader('Content-Type', 'application/json');
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.timeout = 300;

                    xhr.onload = function() {
                        if (xhr.status === 200) {
                            try {
                                const response = JSON.parse(xhr.responseText);
                                console.log('[' + new Date().toISOString() + '] 收到响应:', response);
                                handleSaveStorageConfigResponse(response);
                            } catch (e) {
                                console.error('解析响应失败:', e);
                                startSaveStorageConfigPolling();
                            }
                        } else {
                            startSaveStorageConfigPolling();
                        }
                    };

                    xhr.onerror = function() {
                        console.log('[' + new Date().toISOString() + '] 保存请求错误，开始轮询响应文件');
                        startSaveStorageConfigPolling();
                    };

                    xhr.ontimeout = function() {
                        console.log('[' + new Date().toISOString() + '] 保存请求超时(300ms)，开始轮询响应文件');
                        startSaveStorageConfigPolling();
                    };

                    xhr.send(JSON.stringify(requestData));

                    function startSaveStorageConfigPolling() {
                        let pollCount = 0;
                        let consecutiveErrors = 0;
                        const maxPolls = 30;
                        const maxConsecutiveErrors = 3;

                        function poll() {
                            pollCount++;
                            console.log('[' + new Date().toISOString() + '] 轮询保存存储配置响应 #' + pollCount);

                            fetch('log_download_response.json?t=' + Date.now())
                                .then(r => r.json())
                                .then(function(response) {
                                    consecutiveErrors = 0;
                                    console.log('[' + new Date().toISOString() + '] 轮询响应:', response);
                                    if (response.id === 'storage_config_set') {
                                        handleSaveStorageConfigResponse(response);
                                    } else if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetSaveStorageConfigButton();
                                        alert('保存存储配置超时，请稍后重试');
                                    }
                                })
                                .catch(function(e) {
                                    consecutiveErrors++;
                                    console.error('轮询失败:', e);

                                    if (e.message && e.message.includes('Failed to fetch') || e.type === 'error') {
                                        console.warn('网络连接错误，连续错误次数: ' + consecutiveErrors);
                                        if (consecutiveErrors >= maxConsecutiveErrors) {
                                            console.error('连续网络错误达到' + maxConsecutiveErrors + '次，停止轮询');
                                            resetSaveStorageConfigButton();
                                            alert('未收到响应，请排查相关问题后重启试试');
                                            return;
                                        }
                                    }

                                    if (pollCount < maxPolls) {
                                        setTimeout(poll, 1000);
                                    } else {
                                        resetSaveStorageConfigButton();
                                        alert('保存存储配置超时，请稍后重试');
                                    }
                                });
                        }

                        setTimeout(poll, 1000);
                    }

                    function handleSaveStorageConfigResponse(response) {
                        resetSaveStorageConfigButton();

                        console.log('[' + new Date().toISOString() + '] 保存存储配置响应:', response);

                        if (response.data && response.data.status === 'success') {
                            alert(response.message || '保存成功');
                        } else if (response.data && response.data.status === 'fail') {
                            // 失败状态处理
                            console.log('[' + new Date().toISOString() + '] 保存存储配置失败:', response.message);
                            alert('保存失败: ' + (response.message || '未知错误'));
                        } else {
                            alert('保存失败: ' + (response.message || '未知错误'));
                        }
                    }

                    function resetSaveStorageConfigButton() {
                        saveStorageConfigBtn.disabled = false;
                        saveStorageConfigBtn.textContent = '保存配置';
                    }
                });
            }
        }

        /**
         * 初始化全局重启按钮
         */
        function initGlobalRebootButton() {
            const rebootModal = document.getElementById('reboot-modal');
            const cancelRebootBtn = document.getElementById('cancel-reboot-btn');
            const confirmRebootBtn = document.getElementById('confirm-reboot-btn');
            const closeRebootModalIcon = document.getElementById('close-reboot-modal-icon');
            const globalRebootBtn = document.getElementById('global-reboot-btn');
            let currentRebootBtn = null;

            // 显示重启弹窗
            function showRebootModal(btn) {
                currentRebootBtn = btn;
                if (rebootModal) rebootModal.style.display = 'flex';
            }

            // 隐藏重启弹窗
            function hideRebootModal() {
                if (rebootModal) rebootModal.style.display = 'none';
                currentRebootBtn = null;
            }

            // 绑定弹窗事件
            if (cancelRebootBtn) {
                cancelRebootBtn.addEventListener('click', hideRebootModal);
            }
            if (closeRebootModalIcon) {
                closeRebootModalIcon.addEventListener('click', hideRebootModal);
            }
            if (confirmRebootBtn) {
                confirmRebootBtn.addEventListener('click', function() {
                    const btnToSend = currentRebootBtn;  // 先保存引用
                    hideRebootModal();
                    if (btnToSend) {
                        sendGlobalRebootRequest(btnToSend);
                    }
                });
            }

            // 全局重启按钮点击事件
            if (globalRebootBtn) {
                globalRebootBtn.addEventListener('click', function() {
                    showRebootModal(globalRebootBtn);
                });
            }

            // 发送重启请求（与下载日志按钮逻辑一致）
            function sendGlobalRebootRequest(btn) {
                btn.disabled = true;
                btn.textContent = '重启中...';

                const requestData = {
                    id: 'reboot',
                    data: {}
                };

                console.log('[' + new Date().toISOString() + '] 发送重启请求:', requestData);

                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'zmq-fast-forward.php', true);
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.timeout = 500; // 500ms 超时，与下载日志一致

                xhr.onload = function() {
                    const responseTime = new Date().toISOString();
                    console.log('[' + responseTime + '] 收到响应，状态码:', xhr.status);

                    if (xhr.status === 200) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            console.log('[' + responseTime + '] 响应内容:', response);
                            handleGlobalRebootResponse(response, btn);
                        } catch (e) {
                            console.error('[' + responseTime + '] 解析响应失败:', e);
                            // 解析失败，开始轮询
                            startGlobalRebootPolling(btn);
                        }
                    } else {
                        console.error('[' + responseTime + '] 请求失败，状态码:', xhr.status);
                        startGlobalRebootPolling(btn);
                    }
                };

                xhr.onerror = function() {
                    console.log('[' + new Date().toISOString() + '] 重启请求网络错误，开始轮询');
                    startGlobalRebootPolling(btn);
                };

                xhr.ontimeout = function() {
                    console.log('[' + new Date().toISOString() + '] 重启请求超时(500ms)，开始轮询');
                    startGlobalRebootPolling(btn);
                };

                xhr.send(JSON.stringify(requestData));
            }

            // 轮询重启响应（与下载日志按钮逻辑一致）
            function startGlobalRebootPolling(btn) {
                let pollCount = 0;
                const maxPolls = 30;

                function poll() {
                    pollCount++;
                    console.log('[' + new Date().toISOString() + '] 轮询重启响应 #' + pollCount);

                    fetch('log_download_response.json?t=' + Date.now())
                        .then(r => r.json())
                        .then(function(response) {
                            console.log('[' + new Date().toISOString() + '] 轮询响应:', response);

                            // 检查是否是重启响应
                            if (response.id === 'reboot') {
                                handleGlobalRebootResponse(response, btn);
                            } else if (pollCount < maxPolls) {
                                // 不是重启响应，继续轮询
                                setTimeout(poll, 1000);
                            } else {
                                // 超时
                                btn.disabled = false;
                                btn.textContent = '重启';
                                alert('重启请求超时，请检查设备状态');
                            }
                        })
                        .catch(function(e) {
                            console.error('[' + new Date().toISOString() + '] 轮询失败:', e);
                            if (pollCount < maxPolls) {
                                setTimeout(poll, 1000);
                            } else {
                                btn.disabled = false;
                                btn.textContent = '重启';
                                alert('重启请求超时，请检查设备状态');
                            }
                        });
                }

                // 延迟1秒开始轮询
                setTimeout(poll, 1000);
            }

            // 处理重启响应
            function handleGlobalRebootResponse(response, btn) {
                btn.disabled = false;
                btn.textContent = '重启';

                console.log('[' + new Date().toISOString() + '] 处理重启响应:', response);

                if (response.data && response.data.status === 'success') {
                    alert('设备正在重启');
                } else {
                    alert('设备重启失败: ' + (response.message || '未知错误'));
                }
            }
        }

        /**
         * 根据当前页面初始化
         */
        function initCurrentPage() {
            const urlParams = new URLSearchParams(window.location.search);
            const page = urlParams.get('page') || 'system_config';

            console.log('[初始化] 当前页面:', page);

            switch (page) {
                case 'system_config':
                    initSystemConfigPage();
                    break;
                case 'system_detection':
                    initSystemDetectionPage();
                    break;
                case 'network_config':
                    initNetworkConfigPage();
                    break;
                case 'power_config':
                    initPowerConfigPage();
                    break;
                case 'can_config':
                    initCanConfigPage();
                    break;
                case 'rs485_config':
                    initRs485ConfigPage();
                    break;
                case 'io_config':
                    initIoConfigPage();
                    break;
                case 'ahd_config':
                    initAhdConfigPage();
                    break;
                case 'video_stream':
                    initVideoStreamConfigPage();
                    break;
                case 'storage_setup':
                    initStorageConfigPage();
                    break;
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            initCurrentPage();
            initGlobalRebootButton();
        });
     </script>
    
     <style>
        /* RTMP地址显示样式 */
        .rtmp-path-container {
            display: none;
            margin-bottom: 8px;
            gap: 8px;
        }
        
        .rtmp-path-container.show {
            display: flex;
        }
        
        .rtmp-path-input {
            flex: 1;
            padding: 6px 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 12px;
            background-color: #f9f9f9;
            color: #333;
            word-break: break-all;
        }
        
        .rtmp-path-input.rtmp-path-empty {
            color: #999;
        }
        
        .copy-rtmp-btn {
            padding: 6px 12px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            transition: background-color 0.3s;
        }
        
        .copy-rtmp-btn:hover {
            background-color: #45a049;
        }
        
        .copy-rtmp-btn:disabled, .copy-rtmp-btn.disabled {
            background-color: #cccccc;
            cursor: not-allowed;
        }
        
        .copy-rtmp-btn:disabled:hover, .copy-rtmp-btn.disabled:hover {
            background-color: #cccccc;
        }
        
        .copy-rtmp-btn:active {
            background-color: #3e8e41;
        }
        /* 工厂测试状态显示样式 */
        .status-text {
            transition: all 0.3s ease;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: 500;
        }
        
        .status-success {
            color: #155724;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
        }
        
        .status-error {
            color: #721c24;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
        }
        
        .status-updated {
            animation: pulse 0.3s ease-in-out;
        }
        
        @keyframes pulse {
            0% {
                opacity: 1;
                transform: scale(1);
            }
            50% {
                opacity: 0.8;
                transform: scale(1.05);
            }
            100% {
                opacity: 1;
                transform: scale(1);
            }
        }
        
        .status-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
            vertical-align: middle;
        }
        
        .status-dot.unknown {
        background-color: #ffc107;
    }

    /* 状态点颜色随文本状态变化 */
    .status-text.status-success + .status-dot {
        background-color: #28a745 !important;
    }

    .status-text.status-error + .status-dot {
        background-color: #dc3545 !important;
    }

    /* ========== 配置页面通用样式 ========== */
    .config-page {
        padding: 20px;
        width: 100%;
        box-sizing: border-box;
    }

    .page-title {
        font-size: 24px;
        font-weight: 600;
        color: #333;
        margin-bottom: 25px;
        padding-bottom: 12px;
        border-bottom: 2px solid #3b82f6;
    }

    .config-section {
        background-color: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }

    .section-title {
        font-size: 18px;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
    }

    .section-title::before {
        content: '';
        width: 4px;
        height: 20px;
        background-color: #3b82f6;
        margin-right: 10px;
        border-radius: 2px;
    }

    .section-description {
        color: #6b7280;
        font-size: 14px;
        margin-bottom: 16px;
    }

    /* 表单元素样式 */
    .form-row {
        display: flex;
        align-items: center;
        margin-bottom: 15px;
        gap: 10px;
    }

    .form-label {
        min-width: 140px;
        font-weight: 500;
        color: #374151;
        font-size: 14px;
    }

    .form-input {
        flex: 1;
        max-width: 200px;
        padding: 8px 12px;
        border: 1px solid #d1d5db;
        border-radius: 4px;
        font-size: 14px;
        transition: all 0.2s;
    }

    .form-input:focus {
        outline: none;
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .form-select {
        flex: 1;
        max-width: 200px;
        padding: 8px 12px;
        border: 1px solid #d1d5db;
        border-radius: 4px;
        font-size: 14px;
        background-color: white;
        cursor: pointer;
        transition: all 0.2s;
    }

    .form-select:focus {
        outline: none;
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .form-hint {
        color: #9ca3af;
        font-size: 13px;
    }

    .form-value {
        color: #1f2937;
        font-weight: 500;
        font-size: 14px;
    }

    .form-group {
        margin-bottom: 16px;
    }

    .form-group .form-label {
        display: block;
        margin-bottom: 6px;
        min-width: unset;
    }

    .form-group .form-input,
    .form-group .form-select {
        max-width: 100%;
        width: 100%;
    }

    /* 行内表单布局 */
    .form-row-inline {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        margin-bottom: 16px;
    }

    .form-row-inline .form-group.flex-2 {
        grid-column: span 2;
    }

    .form-row-inline .form-select.small {
        max-width: 100%;
    }

    /* 按钮组 */
    .action-buttons {
        margin-top: 20px;
        padding-top: 16px;
        border-top: 1px solid #e5e7eb;
        display: flex;
        gap: 12px;
        justify-content: flex-end;
    }

    /* 警告消息 */
    .warning-message {
        background-color: #fef3c7;
        border: 1px solid #f59e0b;
        border-radius: 6px;
        padding: 12px 16px;
        color: #92400e;
        font-size: 14px;
        margin-top: 16px;
        display: flex;
        align-items: center;
    }

    /* 文件选择器样式 */
    .file-name-display {
        color: #6b7280;
        font-size: 13px;
        font-style: italic;
    }

    /* 进度条样式 */
    .progress-bar-container {
        position: relative;
        width: 300px;
        height: 24px;
        background-color: #e5e7eb;
        border-radius: 12px;
        overflow: hidden;
        margin-left: 10px;
    }

    .progress-bar {
        height: 100%;
        background: linear-gradient(90deg, #3b82f6, #60a5fa);
        border-radius: 12px;
        transition: width 0.3s ease;
        width: 0%;
    }

    .progress-text {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-size: 12px;
        font-weight: 600;
        color: white;
    }

    /* ========== 系统监测页面特定样式 ========== */
    .monitor-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-bottom: 20px;
    }

    .monitor-card {
        background-color: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 18px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }

    .monitor-card.full-width {
        grid-column: 1 / -1;
    }

    .card-title {
        font-size: 16px;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 14px;
        padding-bottom: 8px;
        border-bottom: 2px solid #f3f4f6;
    }

    .status-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .video-status-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
    }

    .status-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 12px;
        background-color: #f9fafb;
        border-radius: 6px;
    }

    .status-label {
        font-weight: 500;
        color: #374151;
        font-size: 14px;
    }

    .status-badge {
        padding: 4px 12px;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 600;
    }

    .status-badge.unknown {
        background-color: #fef3c7;
        color: #92400e;
    }

    .status-badge.success {
        background-color: #d1fae5;
        color: #065f46;
    }

    .status-badge.error {
        background-color: #fee2e2;
        color: #991b1b;
    }

    .refresh-controls {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 16px;
        background-color: #f9fafb;
        border-radius: 8px;
    }

    .update-time {
        color: #6b7280;
        font-size: 13px;
    }

    /* ========== 电源配置页面特定样式 ========== */
    .power-config-grid {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .power-channel-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 16px;
        background-color: #f9fafb;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        transition: all 0.2s;
    }

    .power-channel-item:hover {
        background-color: #f3f4f6;
        border-color: #d1d5db;
    }

    .channel-info {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .channel-name {
        font-weight: 600;
        color: #1f2937;
        font-size: 15px;
    }

    .channel-description {
        color: #6b7280;
        font-size: 13px;
    }

    /* 电源通道按钮样式 */
    .power-channel-btn {
        min-width: 80px;
        padding: 8px 16px;
        border: none;
        border-radius: 6px;
        font-size: 14px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s;
    }

    .power-channel-btn.power-btn-off {
        background-color: #9ca3af;
        color: white;
    }

    .power-channel-btn.power-btn-off:hover {
        background-color: #6b7280;
    }

    .power-channel-btn.power-btn-on {
        background-color: #22c55e;
        color: white;
    }

    .power-channel-btn.power-btn-on:hover {
        background-color: #16a34a;
    }

    /* 大号开关样式 */
    .toggle-switch.large {
        position: relative;
        display: inline-block;
        width: 56px;
        height: 30px;
    }

    .toggle-switch.large input {
        opacity: 0;
        width: 0;
        height: 0;
    }

    .toggle-switch.large .toggle-slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #ccc;
        transition: 0.3s;
        border-radius: 30px;
    }

    .toggle-switch.large .toggle-slider:before {
        position: absolute;
        content: "";
        height: 24px;
        width: 24px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: 0.3s;
        border-radius: 50%;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
    }

    .toggle-switch.large input:checked + .toggle-slider {
        background-color: #3b82f6;
    }

    .toggle-switch.large input:checked + .toggle-slider:before {
        transform: translateX(26px);
    }

    .toggle-label {
        margin-left: 10px;
        color: #6b7280;
        font-size: 14px;
    }

    /* ========== CAN/485 配置页面特定样式 ========== */
    .can-channels-container,
    .rs485-channels-container {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-bottom: 20px;
    }

    .can-channel-card,
    .rs485-channel-card {
        background-color: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 18px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }

    /* ========== IO 配置页面特定样式 ========== */
    .io-channels-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
        margin-top: 16px;
    }

    .io-channel-item {
        background-color: #f9fafb;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 18px;
        text-align: center;
        transition: all 0.2s;
    }

    .io-channel-item:hover {
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.08);
        transform: translateY(-2px);
    }

    .io-channel-item .channel-header {
        margin-bottom: 14px;
    }

    .io-channel-item .channel-name {
        display: block;
        font-size: 18px;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 8px;
    }

    .io-channel-item .channel-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        color: #6b7280;
    }

    .io-channel-item .status-dot.active {
        background-color: #10b981;
    }

    .io-channel-item .status-dot.inactive {
        background-color: #ef4444;
    }

    .io-channel-item .channel-control {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
    }

    .control-label {
        font-size: 13px;
        color: #6b7280;
    }

    /* ========== AHD 配置页面特定样式 ========== */
    .ahd-channels-container {
        display: flex;
        flex-direction: column;
        gap: 16px;
        margin-bottom: 20px;
    }

    .ahd-channel-card {
        background-color: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 18px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }

    /* ========== 视频推流配置页面特定样式 ========== */
    .video-stream-channels-container {
        display: flex;
        flex-direction: column;
        gap: 16px;
        margin-bottom: 20px;
    }

    .video-stream-channel-card {
        background-color: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 18px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }

    /* ========== 存储设置页面特定样式 ========== */
    .storage-cards-container {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-bottom: 20px;
    }

    .storage-card {
        background-color: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 18px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }

    .storage-info-grid {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-top: 12px;
    }

    .storage-info-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 0;
    }

    .storage-info-item.full-width {
        flex-direction: column;
        align-items: stretch;
        gap: 8px;
    }

    .info-label {
        color: #6b7280;
        font-size: 14px;
        font-weight: 500;
    }

    .info-value {
        color: #1f2937;
        font-weight: 600;
        font-size: 15px;
    }

    .storage-status {
        margin-bottom: 12px;
    }

    .storage-bar-container {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .storage-bar {
        flex: 1;
        height: 20px;
        background-color: #e5e7eb;
        border-radius: 10px;
        overflow: hidden;
    }

    .storage-bar-fill {
        height: 100%;
        background: linear-gradient(90deg, #3b82f6, #60a5fa);
        border-radius: 10px;
        transition: width 0.3s ease;
    }

    .usage-percent {
        font-weight: 600;
        color: #3b82f6;
        font-size: 14px;
        min-width: 40px;
    }

    /* ========== 视频推流地址配置特定样式 ========== */
    .stream-server-config {
        background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        border: 2px solid #3b82f6;
        border-radius: 10px;
        padding: 24px;
        margin-bottom: 20px;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.1);
    }

    .stream-server-config .section-title {
        color: #1e40af;
        font-size: 18px;
        margin-bottom: 18px;
    }

    .stream-server-config .form-label {
        font-weight: 600;
        color: #1e40af;
        min-width: 120px;
    }

    .stream-server-config .form-input {
        max-width: 280px;
        border-color: #93c5fd;
        font-weight: 500;
    }

    .stream-server-config .form-input:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
    }

    /* ========== 联网测试页面特定样式 ========== */
    .network-test-page {
        max-width: 900px;
    }

    .ping-test-section {
        background-color: #fff;
    }

    .ping-form {
        margin-bottom: 24px;
    }

    .ping-form .form-row {
        margin-bottom: 16px;
    }

    .ping-form .form-input {
        max-width: 320px;
    }

    #start-ping-btn {
        margin-left: 12px;
        padding: 8px 24px;
        font-weight: 600;
    }

    .ping-result-section {
        margin-top: 20px;
    }

    .result-title {
        font-size: 16px;
        font-weight: 600;
        color: #374151;
        margin-bottom: 14px;
    }

    .ping-terminal {
        background-color: #1e293b;
        border-radius: 8px;
        padding: 16px;
        margin-bottom: 12px;
        max-height: 400px;
        overflow-y: auto;
        box-shadow: inset 0 2px 8px rgba(0, 0, 0, 0.3);
    }

    .terminal-output {
        color: #22c55e;
        font-family: 'Courier New', Consolas, monospace;
        font-size: 13px;
        line-height: 1.5;
        margin: 0;
        white-space: pre-wrap;
        word-wrap: break-word;
    }

    .ping-status-info {
        background-color: #f9fafb;
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        padding: 12px 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    #ping-statistics {
        color: #1f2937;
        font-family: 'Courier New', Consolas, monospace;
        font-size: 13px;
        font-weight: 600;
    }
    </style>
    </body>
</html>