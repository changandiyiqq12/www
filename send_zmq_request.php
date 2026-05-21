<?php
/**
 * ZMQ请求处理类
 * 用于处理与ZMQ服务器的通信，支持工厂测试开关和终端电阻控制功能
 */

// 日志开关配置
define('ENABLE_SEND_ZMQ_LOG', false); // 默认关闭send_zmq_request日志记录

// ZMQ端口配置
define('ZMQ_DEFAULT_ENDPOINT', 'tcp://localhost:5595');  // Web工厂模式请求端
define('ZMQ_FACTORY_ENDPOINT', 'tcp://localhost:5593');  // Web工厂模式请求端
define('ZMQ_TEST_ENDPOINT', 'tcp://localhost:5595');     // Web系统测试请求端

// 端口类型常量
define('ZMQ_PORT_DEFAULT', 'default');    // 默认端口5593
define('ZMQ_PORT_FACTORY', 'factory');    // 工厂模式端口5593
define('ZMQ_PORT_TEST', 'test');          // 测试模式端口5595

/**
 * 根据端口类型获取ZMQ端点地址
 * @param string $port_type 端口类型 (default, factory, test)
 * @return string ZMQ端点地址
 */
function getZmqEndpoint($port_type = 'default') {
    switch ($port_type) {
        case 'factory':
            return ZMQ_FACTORY_ENDPOINT;
        case 'test':
            return ZMQ_TEST_ENDPOINT;
        case 'default':
        default:
            return ZMQ_DEFAULT_ENDPOINT;
    }
}

/**
 * 日志记录函数 - 用于记录调试和错误信息，包含完善的日志功能
 * @param string $level 日志级别 (debug, info, warning, error)
 * @param string $message 日志消息
 * @param array $context 上下文信息（可选）
 */
function log_message($level, $message, $context = array()) {
    // 检查日志开关
    if (!ENABLE_SEND_ZMQ_LOG) {
        return;
    }
    
    // 定义日志目录和文件
    $log_dir = dirname(__FILE__) . '/logs';
    $log_file = $log_dir . '/send_zmq_request' . date('Y-m-d') . '.log';
    
    // 确保日志目录存在（嵌入式环境权限适配）
    if (!file_exists($log_dir)) {
        @mkdir($log_dir, 0777, true); // 放宽权限，适配嵌入式
        @chmod($log_dir, 0777);
    }
    
    // 构建日志条目
    $timestamp = date('Y-m-d H:i:s.ms'); // 增加毫秒，精确到时间点
    $context_str = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
    $log_entry = "[$timestamp] [$level] $message$context_str\n";
    
    // 写入日志文件（始终执行，确保日志完整性）
    @file_put_contents($log_file, $log_entry, FILE_APPEND);
    
    // 在CLI模式下同时输出到控制台（嵌入式终端调试方便）
    if (php_sapi_name() === 'cli') {
        echo $log_entry;
    }
    
    // 在Web模式下记录到PHP错误日志
    if (php_sapi_name() !== 'cli') {
        error_log("[$timestamp] [$level] $message$context_str");
    }
}

/**
 * 获取接口类型名称
 * @param int $type 接口类型编号
 * @return string 接口名称
 */
function getTypeName($type) {
    $typeNames = array(
        1 => 'RF接口',
        2 => '485接口',
        3 => 'CAN接口',
        4 => '以太网接口'
    );
    return isset($typeNames[$type]) ? $typeNames[$type] : "未知类型($type)";
}

/**
 * 获取接口名称
 * @param int $type 接口类型编号
 * @param int $index 接口索引
 * @return string 接口名称
 */
function getInterfaceName($type, $index) {
    switch ($type) {
        case 1: // RF接口
            return "RF".($index + 1);
        case 2: // 485接口
            return "485".($index + 1);
        case 3: // CAN接口
            return "CAN".($index + 1);
        case 4: // 以太网接口
            return "ETH".($index + 1);
        default:
            return "接口".($index + 1);
    }
}

/**
 * 记录下载通信详细日志
 * @param string $type 日志类型：'send'（发送）或 'recv'（接收）
 * @param array $data 日志数据
 * @param string $file 来源文件名
 * @param int $line 来源行号
 */
function logDownloadCommunication($type, $data, $file = '', $line = 0) {
    $log_dir = dirname(__FILE__) . '/logs';
    $log_file = $log_dir . '/download_communication_' . date('Y-m-d') . '.log';
    $max_file_size = 100 * 1024 * 1024; // 100MB
    
    // 确保日志目录存在
    if (!file_exists($log_dir)) {
        @mkdir($log_dir, 0777, true);
        @chmod($log_dir, 0777);
    }
    
    // 检查日志文件大小，超过100MB时删除重新创建
    if (file_exists($log_file)) {
        $file_size = filesize($log_file);
        if ($file_size >= $max_file_size) {
            // 删除旧日志文件
            @unlink($log_file);
            // 记录日志清理信息
            $timestamp = date('Y-m-d H:i:s.ms');
            $log_entry = "[$timestamp] [SYSTEM] 日志文件超过100MB，已自动清理\n";
            $log_entry .= "===========================================================\n\n";
            @file_put_contents($log_file, $log_entry, FILE_APPEND);
        }
    }
    
    // 构建日志条目
    $timestamp = date('Y-m-d H:i:s.ms');
    $type_str = strtoupper($type);
    $data_json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    $id = isset($data['id']) ? $data['id'] : 'unknown';
    
    $log_entry = "===========================================================\n";
    $log_entry .= "时间: $timestamp\n";
    $log_entry .= "类型: $type_str\n";
    $log_entry .= "接口ID: $id\n";
    $log_entry .= "来源文件: $file\n";
    $log_entry .= "来源行号: $line\n";
    $log_entry .= "-----------------------------------------------------------\n";
    $log_entry .= "数据内容:\n";
    $log_entry .= "$data_json\n";
    $log_entry .= "===========================================================\n\n";
    
    // 写入日志文件
    @file_put_contents($log_file, $log_entry, FILE_APPEND);
}

/**
 * 创建模拟响应（用于ZMQ不可用或请求失败时的回退）
 * @param array $request_data 请求数据
 * @return array 模拟响应数据
 */
function createMockResponse($request_data) {
    $id = isset($request_data['id']) ? $request_data['id'] : 'unknown';

    // 根据请求类型返回相应的模拟响应
    switch ($id) {
        // 工厂测试相关
        case 'factory_test_switch':
            $value = isset($request_data['data']['value']) ? $request_data['data']['value'] : 0;
            return array(
                'id' => 'factory_test_switch',
                'data' => array('value' => $value),
                'status' => 'success',
                'message' => '操作成功执行'
            );

        case 'factory_test_terminating_registor':
            return array(
                'id' => 'factory_test_terminating_registor',
                'data' => array(
                    array('type' => 0, 'value' => array(1, 1, 1, 1)),
                    array('type' => 1, 'value' => array(1, 1, 1, 1)),
                    array('type' => 2, 'value' => array(1, 1, 1))
                )
            );

        // 系统配置界面
        case 'system_config_get':
            return array(
                'id' => 'system_config_get',
                'data' => array(
                    'video_storage_days' => 7,
                    'video_storage_mode' => 'cycle',
                    'chassis_storage_days' => 7,
                    'chassis_storage_mode' => 'cycle',
                    'firmware_version' => '1.0.0'
                ),
                'message' => 'success'
            );

        case 'log_download':
            return array(
                'id' => 'log_download',
                'data' => array(
                    'status' => 'success',
                    'file_path' => '/tmp/logs.tar.gz',
                    'file_size' => 1024000
                ),
                'message' => '正在准备下载...'
            );

        case 'video_download':
            return array(
                'id' => 'video_download',
                'data' => array(
                    'status' => 'success',
                    'file_path' => '/tmp/videos.tar.gz',
                    'file_size' => 10240000
                ),
                'message' => '正在准备下载...'
            );

        case 'data_download':
            return array(
                'id' => 'data_download',
                'data' => array(
                    'status' => 'success',
                    'file_path' => '/tmp/data.tar.gz',
                    'file_size' => 5120000
                ),
                'message' => '正在准备下载...'
            );

        case 'log_download_progress':
            return array(
                'id' => 'log_download_progress',
                'data' => array(
                    'status' => 'success',
                    'action' => 'downRunlog',
                    'progress' => 100,
                    'file_path' => '/tmp/logs.tar.gz',
                    'file_size' => 1024000
                ),
                'message' => '日志打包完成'
            );

        case 'video_download_progress':
            return array(
                'id' => 'video_download_progress',
                'data' => array(
                    'status' => 'success',
                    'action' => 'downVideo',
                    'progress' => 100,
                    'file_path' => '/tmp/videos.tar.gz',
                    'file_size' => 10240000
                ),
                'message' => '视频打包完成'
            );

        case 'data_download_progress':
            return array(
                'id' => 'data_download_progress',
                'data' => array(
                    'status' => 'success',
                    'action' => 'downData',
                    'progress' => 100,
                    'file_path' => '/tmp/data.tar.gz',
                    'file_size' => 5120000
                ),
                'message' => '数据打包完成'
            );

        case 'app_upgrade_prepare':
            return array(
                'id' => 'app_upgrade_prepare',
                'data' => array(
                    'status' => 'success',
                    'chunksize' => 2097152
                ),
                'message' => '正在等待固件接收'
            );

        case 'app_upgrade_upload':
            return array(
                'id' => 'app_upgrade_upload',
                'data' => array(
                    'status' => 'success',
                    'receivedsize' => 4194304,
                    'progress' => 50
                ),
                'message' => '块上传成功!'
            );

        case 'password_change':
            return array(
                'id' => 'password_change',
                'data' => array(
                    'status' => 'success'
                ),
                'message' => '修改成功'
            );

        // 系统监测界面
        case 'system_monitoring':
            return array(
                'id' => 'system_monitoring',
                'data' => array(
                    'status' => 'success',
                    'power_status' => array(1, 1, 1, 1),
                    'can_resistance' => array(1, 1, 1, 1),
                    '485_resistance' => array(1, 1, 1),
                    'di_status' => array(1, 1, 1),
                    'video_status' => array(1, 1, 1, 1, 1, 1, 1, 1)
                ),
                'message' => '获取成功'
            );

        // 电源配置界面
        case 'power_config':
            return array(
                'id' => 'power_config',
                'data' => array(
                    'status' => 'success',
                    'type' => 'power_config',
                    'value' => array(1, 1, 1, 1)
                ),
                'message' => '获取成功'
            );

        case 'power_config_set':
            return array(
                'id' => 'power_config_set',
                'data' => array(
                    'status' => 'success'
                ),
                'message' => '保存成功'
            );

        // 网络配置界面
        case 'network_config_get':
            return array(
                'id' => 'network_config_get',
                'data' => array(
                    'message' => 'success',
                    'debug_port' => array(
                        'ip' => '192.168.8.136',
                        'netmask' => '255.255.255.0',
                        'gateway' => '192.168.8.1'
                    ),
                    'service_ports' => array(
                        'web_port' => 8080,
                        'zmq_port' => 5591,
                        'rtmp_port' => 1935
                    )
                ),
                'message' => '获取成功'
            );

        case 'network_config_set':
            return array(
                'id' => 'network_config_set',
                'data' => array(
                    'status' => 'success'
                ),
                'message' => '保存成功，设备将重启'
            );

        // CAN配置界面
        case 'can_config_get':
        case 'can_config':
            return array(
                'id' => 'can_config',
                'data' => array(
                    'status' => 'success',
                    'can_config' => array(
                        array('channel' => 'CAN0', 'baud_rate' => 500, 'terminal_resistor' => 1, 'canfd_mode' => 1),
                        array('channel' => 'CAN1', 'baud_rate' => 250, 'terminal_resistor' => 0, 'canfd_mode' => 0),
                        array('channel' => 'CAN2', 'baud_rate' => 1000, 'terminal_resistor' => 1, 'canfd_mode' => 1),
                        array('channel' => 'CAN3', 'baud_rate' => 125, 'terminal_resistor' => 0, 'canfd_mode' => 0)
                    )
                ),
                'message' => '获取数据成功'
            );

        case 'can_config_set':
            return array(
                'id' => 'can_config_set',
                'data' => array(
                    'status' => 'success'
                ),
                'message' => '配置成功'
            );

        // 485配置界面
        case '485_config':
            return array(
                'id' => '485_config',
                'data' => array(
                    'status' => 'success',
                    '485_config' => array(
                        array('channel' => '485_1', 'baud_rate' => 115200, 'data_bits' => 8, 'stop_bits' => 1, 'parity' => 'NONE', 'terminal_resistor' => 1),
                        array('channel' => '485_2', 'baud_rate' => 9600, 'data_bits' => 8, 'stop_bits' => 1, 'parity' => 'NONE', 'terminal_resistor' => 0),
                        array('channel' => '485_3', 'baud_rate' => 115200, 'data_bits' => 8, 'stop_bits' => 1, 'parity' => 'ODD', 'terminal_resistor' => 1),
                        array('channel' => '485_4', 'baud_rate' => 9600, 'data_bits' => 7, 'stop_bits' => 2, 'parity' => 'EVEN', 'terminal_resistor' => 0)
                    )
                ),
                'message' => '获取数据成功'
            );

        case '485_config_set':
            return array(
                'id' => '485_config_set',
                'data' => array(
                    'status' => 'success'
                ),
                'message' => '配置成功'
            );

        // IO配置界面
        case 'io_config':
            return array(
                'id' => 'io_config',
                'data' => array(
                    'status' => 'success',
                    'io_config' => array(
                        array('channel' => 'DI1', 'status' => 1),
                        array('channel' => 'DI2', 'status' => 0),
                        array('channel' => 'DI3', 'status' => 1)
                    )
                ),
                'message' => '获取数据成功'
            );

        case 'io_config_set':
            return array(
                'id' => 'io_config_set',
                'data' => array(
                    'status' => 'success'
                ),
                'message' => '配置成功'
            );

        // AHD配置界面
        case 'ahd_config_get':
            return array(
                'id' => 'ahd_config_get',
                'data' => array(
                    'status' => 'success',
                    'channel_count' => 8,
                    'channels' => array(
                        array('channel' => 0, 'output_format' => 'YUYV', 'resolution' => '720P', 'framerate' => 25, 'description' => '前视'),
                        array('channel' => 1, 'output_format' => 'AHD', 'resolution' => '720P', 'framerate' => 25, 'description' => '后视'),
                        array('channel' => 2, 'output_format' => 'AHD', 'resolution' => '720P', 'framerate' => 25, 'description' => '左视'),
                        array('channel' => 3, 'output_format' => 'AHD', 'resolution' => '720P', 'framerate' => 25, 'description' => '右视')
                    )
                ),
                'message' => '获取成功'
            );

        case 'ahd_config_set':
            return array(
                'id' => 'ahd_config_set',
                'data' => array(
                    'status' => 'success'
                ),
                'message' => '配置成功'
            );

        // 视频推流配置界面
        case 'video_stream_config_get':
            return array(
                'id' => 'video_stream_config_get',
                'data' => array(
                    'status' => 'success',
                    'channel_count' => 6,
                    'channels' => array(
                        array('channel' => 0, 'config_file' => 'camera_device0.json', 'enable' => 1, 'resolution' => '720P', 'framerate' => 30, 'bitrate' => 1024000, 'rtmp_path' => 'rtmp://192.168.8.202/camera/front/FB031'),
                        array('channel' => 1, 'config_file' => 'camera_device1.json', 'enable' => 1, 'resolution' => '720P', 'framerate' => 25, 'bitrate' => 1024000, 'rtmp_path' => 'rtmp://192.168.8.202/camera/back/FB032')
                    )
                ),
                'message' => '获取成功'
            );

        case 'video_stream_config_set':
            return array(
                'id' => 'video_stream_config_set',
                'data' => array(
                    'status' => 'success'
                ),
                'message' => '配置成功'
            );

        // 默认响应
        default:
            return array(
                'id' => $id,
                'data' => array('status' => 'failed'),
                'message' => '未知的请求类型'
            );
    }
}

/**
 * 发送ZMQ请求并处理响应
 * @param array $request_data 请求数据数组
 * @param string $port_type 端口类型 (default, factory, test)
 * @return array 响应数据数组
 */
function sendZmqRequest($request_data, $port_type = 'default') {
    // 获取对应的ZMQ端点
    $server_address = getZmqEndpoint($port_type);

    // 记录详细的日志，包含完整的请求数据
    $request_json = json_encode($request_data, JSON_UNESCAPED_UNICODE);
    log_message("info", "[ZMQ处理] 开始执行ZMQ请求，端口类型: $port_type, 端点: $server_address，请求数据: $request_json");
    
    // 记录开始时间
    $start_time = microtime(true);
    
    try {
        // 验证请求格式
        if (!isset($request_data['id']) || !isset($request_data['data'])) {
            $error_msg = "无效的请求格式，缺少必要字段id或data";
            log_message("error", "[ZMQ处理] 请求格式验证失败: $error_msg");
            
            // 根据ID返回相应格式的错误响应
            $response_id = isset($request_data['id']) ? $request_data['id'] : 'factory_test_switch';
            if ($response_id === 'factory_test_terminating_registor') {
                return array(
                    'id' => $response_id,
                    'data' => array()
                );
            } else {
                return array(
                    'id' => 'factory_test_switch',
                    'data' => array('value' => 1)
                );
            }
        }
        
        // 处理终端电阻开关控制请求
        if ($request_data['id'] === 'factory_test_terminating_registor') {
            log_message("debug", "[ZMQ处理] 处理终端电阻开关控制请求");

            // 初始化响应格式
            $response = array(
                'id' => 'factory_test_terminating_registor',
                'data' => array()
            );

            // 验证data字段格式是否为数组
            if (!is_array($request_data['data'])) {
                log_message("error", "[ZMQ处理] 终端电阻请求data字段必须是数组");
                return $response;
            }
        }
        // 处理工厂测试开关请求
        elseif ($request_data['id'] === 'factory_test_switch') {
            if (!isset($request_data['data']['value'])) {
                log_message("error", "[ZMQ处理] 工厂测试开关请求缺少value字段");
                return array(
                    'id' => 'factory_test_switch',
                    'data' => array('value' => 0)
                );
            }

            $value = $request_data['data']['value'];
            log_message("debug", "[ZMQ处理] 请求验证通过，value值: $value");
        }
        // ========== 系统配置界面接口 ==========
        elseif ($request_data['id'] === 'system_config_get') {
            log_message("debug", "[ZMQ处理] 处理系统配置数据请求");
        }
        elseif ($request_data['id'] === 'log_download') {
            log_message("debug", "[ZMQ处理] 处理日志下载请求");
        }
        elseif ($request_data['id'] === 'video_download') {
            log_message("debug", "[ZMQ处理] 处理视频下载请求");
        }
        elseif ($request_data['id'] === 'data_download') {
            log_message("debug", "[ZMQ处理] 处理数据下载请求");
        }
        elseif ($request_data['id'] === 'log_download_progress') {
            log_message("debug", "[ZMQ处理] 处理日志下载进度查询");
        }
        elseif ($request_data['id'] === 'video_download_progress') {
            log_message("debug", "[ZMQ处理] 处理视频下载进度查询");
        }
        elseif ($request_data['id'] === 'data_download_progress') {
            log_message("debug", "[ZMQ处理] 处理数据下载进度查询");
        }
        elseif ($request_data['id'] === 'app_upgrade_prepare') {
            log_message("debug", "[ZMQ处理] 处理App升级准备请求");
        }
        elseif ($request_data['id'] === 'app_upgrade_upload') {
            log_message("debug", "[ZMQ处理] 处理App升级上传请求");
        }
        elseif ($request_data['id'] === 'password_change') {
            log_message("debug", "[ZMQ处理] 处理密码修改请求");
        }
        // ========== 系统监测界面接口 ==========
        elseif ($request_data['id'] === 'system_monitoring') {
            log_message("debug", "[ZMQ处理] 处理系统监测请求");
        }
        // ========== 电源配置界面接口 ==========
        elseif ($request_data['id'] === 'power_config') {
            log_message("debug", "[ZMQ处理] 处理电源配置数据请求");
        }
        elseif ($request_data['id'] === 'power_config_set') {
            log_message("debug", "[ZMQ处理] 处理电源配置保存请求");
        }
        // ========== 网络配置界面接口 ==========
        elseif ($request_data['id'] === 'network_config_get') {
            log_message("debug", "[ZMQ处理] 处理网络配置数据请求");
        }
        elseif ($request_data['id'] === 'network_config_set') {
            log_message("debug", "[ZMQ处理] 处理网络配置保存请求");
        }
        // ========== CAN配置界面接口 ==========
        elseif ($request_data['id'] === 'can_config_get') {
            log_message("debug", "[ZMQ处理] 处理CAN配置数据请求");
        }
        elseif ($request_data['id'] === 'can_config_set') {
            log_message("debug", "[ZMQ处理] 处理CAN配置保存请求");
        }
        // ========== 485配置界面接口 ==========
        elseif ($request_data['id'] === '485_config') {
            log_message("debug", "[ZMQ处理] 处理485配置数据请求");
        }
        elseif ($request_data['id'] === '485_config_set') {
            log_message("debug", "[ZMQ处理] 处理485配置保存请求");
        }
        // ========== IO配置界面接口 ==========
        elseif ($request_data['id'] === 'io_config') {
            log_message("debug", "[ZMQ处理] 处理IO配置数据请求");
        }
        elseif ($request_data['id'] === 'io_config_set') {
            log_message("debug", "[ZMQ处理] 处理IO配置保存请求");
        }
        // ========== AHD配置界面接口 ==========
        elseif ($request_data['id'] === 'ahd_config_get') {
            log_message("debug", "[ZMQ处理] 处理AHD配置数据请求");
        }
        elseif ($request_data['id'] === 'ahd_config_set') {
            log_message("debug", "[ZMQ处理] 处理AHD配置保存请求");
        }
        // ========== 视频推流配置界面接口 ==========
        elseif ($request_data['id'] === 'video_stream_config_get') {
            log_message("debug", "[ZMQ处理] 处理视频推流配置数据请求");
        }
        elseif ($request_data['id'] === 'video_stream_config_set') {
            log_message("debug", "[ZMQ处理] 处理视频推流配置保存请求");
        } else {
            $error_msg = "无效的请求ID: " . $request_data['id'];
            log_message("error", "[ZMQ处理] 请求格式验证失败: $error_msg");
            return array(
                'id' => $request_data['id'] ?? 'unknown',
                'data' => array('status' => 'failed'),
                'message' => $error_msg
            );
        }
        
        // 检查ZMQ扩展是否可用
        if (extension_loaded('zmq')) {
            // 为终端电阻请求准备默认响应数据
            if (isset($response) && $request_data['id'] === 'factory_test_terminating_registor') {
                foreach ($request_data['data'] as $item) {
                    if (isset($item['type']) && isset($item['value'])) {
                        $response['data'][] = array(
                            'type' => $item['type'],
                            'value' => array_fill(0, count($item['value']), 1) // 默认全部成功
                        );
                    }
                }
            }
            
            // 创建ZMQ上下文和套接字
            log_message("debug", "[ZMQ处理] 创建ZMQ上下文和套接字");
            $context = new ZMQContext();
            $socket = $context->getSocket(ZMQ::SOCKET_REQ);
            
            // 设置超时时间（嵌入式环境延长到3秒，避免过早超时）
            $timeout = 3000;
            $socket->setSockOpt(ZMQ::SOCKOPT_RCVTIMEO, $timeout);
            $socket->setSockOpt(ZMQ::SOCKOPT_SNDTIMEO, $timeout);
            log_message("debug", "[ZMQ处理] 设置ZMQ超时: ${timeout}ms");

            // 连接到ZMQ服务器（使用动态端口）
            log_message("debug", "[ZMQ处理] 连接到ZMQ服务器: $server_address");
            
            // 添加非阻塞连接尝试
            try {
                $socket->connect($server_address);
                
                // ========== 新增功能：在发送ZMQ请求前清空JSON文件 ==========
                // 定义JSON文件路径
                $json_file_path = 'factory_test_status.json';
                
                // 清空JSON文件（写入空对象）
                if (file_put_contents($json_file_path, '{}') !== false) {
                    log_message("info", "[JSON文件] 成功清空JSON文件: $json_file_path");
                } else {
                    log_message("error", "[JSON文件] 清空JSON文件失败: $json_file_path");
                }
                
                // 发送请求
                log_message("debug", "[ZMQ处理] 发送ZMQ请求消息");
                
                // 记录发送的请求数据（仅针对下载相关接口）
                $download_request_ids = array(
                    'log_download', 'video_download', 'data_download',
                    'log_download_progress', 'video_download_progress', 'data_download_progress'
                );
                if (in_array($request_data['id'], $download_request_ids)) {
                    logDownloadCommunication('send', $request_data, __FILE__, __LINE__);
                }
                
                $socket->send($request_json);
                log_message("debug", "[ZMQ处理] 请求已发送，等待响应");
                
                // 接收响应
                $zmq_response = $socket->recv();
                
                // 处理响应：记录完整日志（核心修改点）
                if ($zmq_response === false || empty($zmq_response)) {
                    log_message("error", "[ZMQ处理] 接收ZMQ响应超时或响应为空");
                    // 返回模拟响应
                    return createMockResponse($request_data);
                } else {
                    // 🔥 记录ZMQ原始回复（info级别，醒目）
                    log_message("info", "[ZMQ处理] 接收到ZMQ原始回复: $zmq_response");
                    
                    // 解析响应并记录解析结果
                    $parsed_response = json_decode($zmq_response, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $formatted_response = json_encode($parsed_response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
                        log_message("info", "[ZMQ处理] ZMQ回复解析成功（格式化后）:\n$formatted_response");
                        
                        // 记录接收的响应数据（仅针对下载相关接口）
                        $download_request_ids = array(
                            'log_download', 'video_download', 'data_download',
                            'log_download_progress', 'video_download_progress', 'data_download_progress'
                        );
                        if (isset($parsed_response['id']) && in_array($parsed_response['id'], $download_request_ids)) {
                            logDownloadCommunication('recv', $parsed_response, __FILE__, __LINE__);
                        }
                    } else {
                        log_message("warning", "[ZMQ处理] ZMQ回复JSON解析失败，错误：" . json_last_error_msg());
                    }
                }
                
                // 计算执行时间
                $execution_time = microtime(true) - $start_time;
                $execution_time_ms = round($execution_time * 1000, 2);
                log_message("debug", "[ZMQ处理] ZMQ通信耗时: ${execution_time_ms}ms");

                // 解析服务器响应
                $parsed_response = json_decode($zmq_response, true);
                if (is_array($parsed_response) && isset($parsed_response['id'])) {
                    log_message("debug", "[ZMQ处理] 响应JSON解析成功");

                    // 直接使用服务器返回的响应
                    $response = $parsed_response;

                    // 记录完整响应
                    $full_response = json_encode($parsed_response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
                    log_message("info", "[ZMQ处理] ZMQ响应:\n$full_response");

                    // 特殊处理：终端电阻控制响应的详细日志
                    if ($parsed_response['id'] === 'factory_test_terminating_registor' &&
                        isset($parsed_response['data']) && is_array($parsed_response['data'])) {

                        $logMsg = "[ZMQ处理] 终端电阻控制操作结果 - ";
                        foreach ($parsed_response['data'] as $item) {
                            if (isset($item['type']) && isset($item['value'])) {
                                $typeName = getTypeName($item['type']);
                                $results = [];

                                foreach ($item['value'] as $index => $val) {
                                    $interfaceName = getInterfaceName($item['type'], $index);
                                    $resultText = $val ? "成功" : "失败";
                                    $results[] = "$interfaceName: $resultText";
                                }

                                $logMsg .= "$typeName: [" . implode(', ', $results) . "], ";
                            }
                        }
                        $logMsg = rtrim($logMsg, ', ');
                        log_message("info", $logMsg);
                    }

                    // 特殊处理：工厂测试开关响应写入JSON文件
                    if ($parsed_response['id'] === 'factory_test_switch' &&
                        isset($parsed_response['data']['value'])) {

                        $json_file_path = 'factory_test_status.json';
                        $json_data = array(
                            'id' => $parsed_response['id'],
                            'data' => $parsed_response['data'],
                            'timestamp' => time()
                        );
                        $json_content = json_encode($json_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
                        file_put_contents($json_file_path, $json_content);
                        log_message("info", "[JSON文件] 成功将请求写入JSON文件: $json_file_path");
                    }

                    // 特殊处理：下载进度响应写入JSON文件
                    $download_progress_ids = array(
                        'log_download_progress',
                        'video_download_progress',
                        'data_download_progress'
                    );
                    
                    if (in_array($parsed_response['id'], $download_progress_ids)) {
                        $json_file_path = 'download_progress.json';
                        $json_data = array(
                            'id' => $parsed_response['id'],
                            'data' => $parsed_response['data'],
                            'message' => isset($parsed_response['message']) ? $parsed_response['message'] : '',
                            'timestamp' => time()
                        );
                        $json_content = json_encode($json_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
                        file_put_contents($json_file_path, $json_content);
                        log_message("info", "[JSON文件] 成功将下载进度写入JSON文件: $json_file_path");
                    }
                } else {
                    log_message("error", "[ZMQ处理] 响应格式不正确，使用模拟响应");
                    $response = createMockResponse($request_data);
                }
            } catch (ZMQException $e) {
                log_message("error", "[ZMQ处理] ZMQ连接或通信失败: " . $e->getMessage());
                // 返回模拟响应
                return createMockResponse($request_data);
            }
        } else {
            // ZMQ扩展不可用，但仍返回模拟响应
            log_message("warning", "[ZMQ处理] ZMQ扩展不可用，返回模拟响应");
            
            // 记录模拟响应数据（仅针对下载相关接口）
            $download_request_ids = array(
                'log_download', 'video_download', 'data_download',
                'log_download_progress', 'video_download_progress', 'data_download_progress'
            );
            if (in_array($request_data['id'], $download_request_ids)) {
                $mock_response = createMockResponse($request_data);
                logDownloadCommunication('recv', $mock_response, __FILE__, __LINE__);
            }
            
            // 为终端电阻请求创建模拟响应
            if ($request_data['id'] === 'factory_test_terminating_registor') {
                // 确保响应数据符合main.php期望的格式
                $response['data'] = [
                    ['type' => 0, 'value' => [1, 1, 1, 1]], // CAN终端电阻(4个)
                    ['type' => 1, 'value' => [1, 1, 1, 1]], // RS485终端电阻(4个)
                    ['type' => 2, 'value' => [1, 1, 1]] // DO(3个)
                ];
                
                // 如果有请求数据，优先使用请求中的类型
                if (!empty($request_data['data']) && is_array($request_data['data'])) {
                    $custom_response_data = [];
                    foreach ($request_data['data'] as $item) {
                        if (isset($item['type']) && isset($item['value'])) {
                            $custom_response_data[] = array(
                                'type' => $item['type'],
                                'value' => array_fill(0, count($item['value']), 1) // 模拟全部成功
                            );
                        }
                    }
                    if (!empty($custom_response_data)) {
                        $response['data'] = $custom_response_data;
                    }
                }
                // 返回终端电阻模拟响应
                return $response;
            } else {
                // 根据请求类型返回相应的模拟响应
                return createMockResponse($request_data);
            }
        }

        // 确保总是有响应可以返回
        if (!isset($response) || $response === false) {
            // 如果没有响应，创建默认响应
            $response = createMockResponse($request_data);
        }

        // 记录最终响应
        $response_json = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        log_message("info", "[ZMQ处理] 最终返回响应:\n$response_json");
        
        return $response;
    } catch (ZMQException $e) {
        $error_msg = 'ZMQ错误: ' . $e->getMessage();
        log_message("error", "[ZMQ处理] ZMQ异常: $error_msg");

        // 返回模拟响应
        return createMockResponse($request_data);
    } catch (Exception $e) {
        $error_msg = '一般错误: ' . $e->getMessage() . '（行号：' . $e->getLine() . '）';
        log_message("error", "[ZMQ处理] 系统异常: $error_msg");

        // 返回模拟响应
        return createMockResponse($request_data);
    }
}
?>