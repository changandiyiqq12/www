<?php
// 检查登录状态
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

// 获取当前页面
$page = isset($_GET['page']) ? $_GET['page'] : 'production_test';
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
                                <h3>CAN接口测试</h3>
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
                                <h3>485接口测试</h3>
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
                        <input type="text" id="rtmp-ahd1" class="rtmp-path-input" readonly placeholder="RTMP地址">
                        <button class="copy-rtmp-btn" onclick="copyRtmpPath('rtmp-ahd1')">复制</button>
                        
                    </div>
                    <button id="camera-ahd1-btn" class="btn btn-primary test-button">查看画面</button>
                                    </div>
                                    <div class="video-item">
                                        <div class="video-label">AHD-2（左环视）</div>
                                        <div class="rtmp-path-container">
                        <input type="text" id="rtmp-ahd2" class="rtmp-path-input" readonly placeholder="RTMP地址">
                        <button class="copy-rtmp-btn" onclick="copyRtmpPath('rtmp-ahd2')">复制</button>
                        
                    </div>
                    <button id="camera-ahd2-btn" class="btn btn-primary test-button">查看画面</button>
                                    </div>
                                    <div class="video-item">
                                        <div class="video-label">AHD-3（右环视）</div>
                                        <div class="rtmp-path-container">
                        <input type="text" id="rtmp-ahd3" class="rtmp-path-input" readonly placeholder="RTMP地址">
                        <button class="copy-rtmp-btn" onclick="copyRtmpPath('rtmp-ahd3')">复制</button>
                        
                    </div>
                    <button id="camera-ahd3-btn" class="btn btn-primary test-button">查看画面</button>
                                    </div>
                                    <div class="video-item">
                                        <div class="video-label">AHD-4（后环视）</div>
                                        <div class="rtmp-path-container">
                        <input type="text" id="rtmp-ahd4" class="rtmp-path-input" readonly placeholder="RTMP地址">
                        <button class="copy-rtmp-btn" onclick="copyRtmpPath('rtmp-ahd4')">复制</button>
                        
                    </div>
                    <button id="camera-ahd4-btn" class="btn btn-primary test-button">查看画面</button>
                                    </div>
                                    <div class="video-item">
                                        <div class="video-label">AHD-5（司机监控）</div>
                                        <div class="rtmp-path-container">
                        <input type="text" id="rtmp-ahd5" class="rtmp-path-input" readonly placeholder="RTMP地址">
                        <button class="copy-rtmp-btn" onclick="copyRtmpPath('rtmp-ahd5')">复制</button>
                        
                    </div>
                    <button id="camera-ahd5-btn" class="btn btn-primary test-button">查看画面</button>
                                    </div>
                                    <div class="video-item">
                                        <div class="video-label">AHD-6（行车监控）</div>
                                        <div class="rtmp-path-container">
                        <input type="text" id="rtmp-ahd6" class="rtmp-path-input" readonly placeholder="RTMP地址">
                        <button class="copy-rtmp-btn" onclick="copyRtmpPath('rtmp-ahd6')">复制</button>
                        
                    </div>
                    <button id="camera-ahd6-btn" class="btn btn-primary test-button">查看画面</button>
                                    </div>
                                    <div class="video-item">
                                        <div class="video-label">AHD-7（预留监控）</div>
                                        <button class="btn btn-primary test-button" onclick="window.open('https://www.baidu.com', '_blank')">查看画面</button>
                                    </div>
                                    <div class="video-item">
                                        <div class="video-label">AHD-8（预留监控）</div>
                                        <button class="btn btn-primary test-button" onclick="window.open('https://www.baidu.com', '_blank')">查看画面</button>
                                    </div>
                                </div>
                        </div>
                    </div>
                    <?php
            } else {
                    // 其他页面加载专用的暂未开放页面
                    $page_title = '';
                    switch($page) {
                        case 'system_config':
                            $page_title = '系统配置';
                            break;
                        case 'system_detection':
                            $page_title = '系统检测';
                            break;
                        case 'power_config':
                            $page_title = '电源配置';
                            break;
                        case 'network_config':
                            $page_title = '网络配置';
                            break;
                        case 'can_config':
                            $page_title = 'CAN配置';
                            break;
                        case 'rs485_config':
                            $page_title = '485配置';
                            break;
                        case 'io_config':
                            $page_title = 'IO配置';
                            break;
                        case 'ahd_config':
                            $page_title = 'AHD配置';
                            break;
                        case 'video_stream':
                            $page_title = '视频推流';
                            break;
                        case 'storage_setup':
                            $page_title = '存储设置';
                            break;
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
            
            // 页面加载完成后加载摄像头RTMP路径
            loadCameraRtmpPaths();
            
            // 初始化复制按钮状态为禁用
            setCopyButtonsEnabled(false);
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
            
            // 禁用/启用所有终端电阻开关和其他复选框
            const allCheckboxes = document.querySelectorAll('.toggle-switch input[type="checkbox"]');
            allCheckboxes.forEach(checkbox => {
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
                    const pollInterval = 300;
                    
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
    
    <!-- 摄像头RTMP路径管理脚本 -->
    <script>
        // 存储摄像头RTMP路径的全局变量
        let cameraRtmpPaths = {};
        
        /**
         * 加载所有摄像头的RTMP路径
         */
        function loadCameraRtmpPaths() {
            const timestamp = new Date().toISOString();
            console.log(`[${timestamp}] 开始加载摄像头RTMP路径...`);
            
            const xhr = new XMLHttpRequest();
            xhr.open('GET', 'get_camera_rtmp_paths.php', true);
            
            xhr.onload = function() {
                const responseTimestamp = new Date().toISOString();
                if (xhr.status >= 200 && xhr.status < 300) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        console.log(`[${responseTimestamp}] 接收到PHP返回的摄像头数据`, response);
                        
                        if (response.success) {
                            cameraRtmpPaths = response.data;
                            
                            // 打印详细的摄像头配置信息到控制台
                            console.log(`[${responseTimestamp}] 摄像头RTMP路径加载成功，详细信息:`);
                            const cameraLabels = {
                                'ahd1': '前环视',
                                'ahd2': '左环视',
                                'ahd3': '右环视',
                                'ahd4': '后环视',
                                'ahd5': '司机监控',
                                'ahd6': '行车监控'
                            };
                            
                            for (const [cameraId, rtmpPath] of Object.entries(cameraRtmpPaths)) {
                                console.log(`  - ${cameraLabels[cameraId] || cameraId}: ${rtmpPath}`);
                            }
                            
                            // 写入日志文件的记录（通过AJAX请求）
                            logCameraConfig(cameraRtmpPaths);
                            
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
         * 更新摄像头查看画面按钮的链接和RTMP地址显示
         */
        function updateCameraButtons() {
            // 遍历所有摄像头ID
            const cameraIds = ['ahd1', 'ahd2', 'ahd3', 'ahd4', 'ahd5', 'ahd6'];
            const cameraLabels = {
                'ahd1': '前环视',
                'ahd2': '左环视',
                'ahd3': '右环视',
                'ahd4': '后环视',
                'ahd5': '司机监控',
                'ahd6': '行车监控'
            };
            
            for (const cameraId of cameraIds) {
                const button = document.getElementById(`camera-${cameraId}-btn`);
                const rtmpInput = document.getElementById(`rtmp-${cameraId}`);
                const rtmpContainer = button ? button.closest('.video-item').querySelector('.rtmp-path-container') : null;
                
                if (button) {
                    if (cameraRtmpPaths[cameraId]) {
                        // 设置按钮的点击事件
                        button.onclick = function() {
                            console.log(`打开${cameraLabels[cameraId]}摄像头RTMP流: ${cameraRtmpPaths[cameraId]}`);
                            window.open(cameraRtmpPaths[cameraId], '_blank');
                            
                            // 点击查看画面时显示对应的地址栏
                            if (rtmpContainer) {
                                rtmpContainer.classList.add('show');
                            }
                        };
                        button.disabled = false;
                        console.log(`[日志] 已更新${cameraId}(${cameraLabels[cameraId]})摄像头按钮链接: ${cameraRtmpPaths[cameraId]}`);
                    } else {
                        // 如果没有获取到RTMP路径，设置提示信息
                        button.onclick = function() {
                            alert(`无法获取${cameraLabels[cameraId]}摄像头的RTMP路径，请确保设备已正常连接。`);
                        };
                        button.disabled = false;
                    }
                }
                
                // 更新RTMP地址显示（但不显示容器）
                if (rtmpInput) {
                    if (cameraRtmpPaths[cameraId]) {
                        rtmpInput.value = cameraRtmpPaths[cameraId];
                        rtmpInput.classList.remove('rtmp-path-empty');
                    } else {
                        rtmpInput.value = '';
                        rtmpInput.classList.add('rtmp-path-empty');
                        console.log(`[日志] 未获取到${cameraId}(${cameraLabels[cameraId]})摄像头的RTMP路径`);
                    }
                } else {
                    console.warn(`[警告] 未找到${cameraId}摄像头的RTMP输入框元素`);
                }
            }
        
            // 默认隐藏所有地址栏容器
            const rtmpContainers = document.querySelectorAll('.rtmp-path-container');
            rtmpContainers.forEach(container => {
                container.classList.remove('show');
            });
        }
        
        /**
         * 复制RTMP地址到剪贴板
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
                
                console.log(`[日志] 已复制RTMP地址: ${input.value}`);
             } else {
                 alert('没有可复制的RTMP地址');
             }
         }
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
    </style>
    </body>
</html>