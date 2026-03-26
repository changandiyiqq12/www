<?php
/**
 * 获取摄像头RTMP路径
 * 读取/root/camera/json/目录下的摄像头配置文件，解析rtmpPath
 */

// 设置响应头
header('Content-Type: application/json');

// 定义摄像头配置文件路径
$camera_json_path = '/root/camera/json/';

// 日志文件路径（Windows兼容）
$log_file = dirname(__FILE__) . '/logs/camera_rtmp_paths.log';
$camera_config_log = dirname(__FILE__) . '/logs/camera_config_details.log';

// 确保日志目录存在
if (!file_exists(dirname($log_file))) {
    mkdir(dirname($log_file), 0755, true);
}

/**
 * 记录操作日志
 * @param string $message 日志消息
 */
function log_operation($message) {
    $timestamp = date('Y-m-d H:i:s');
    error_log("[$timestamp] $message");
    
    // 同时写入文件日志
    global $log_file;
    $log_entry = "[$timestamp] $message\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND);
}

/**
 * 记录详细的摄像头配置日志
 */
function log_camera_config($camera_paths, $client_timestamp) {
    global $camera_config_log;
    $server_timestamp = date('Y-m-d H:i:s');
    
    // 准备日志内容
    $log_content = "==========================================\n";
    $log_content .= "[服务器时间] $server_timestamp\n";
    $log_content .= "[客户端时间] $client_timestamp\n";
    $log_content .= "摄像头RTMP路径配置:\n";
    
    // 摄像头标签映射
    $camera_labels = [
        'ahd1' => '前环视',
        'ahd2' => '左环视',
        'ahd3' => '右环视',
        'ahd4' => '后环视',
        'ahd5' => '司机环视',
        'ahd6' => '行车环视'
    ];
    
    foreach ($camera_paths as $camera_id => $rtmp_path) {
        $label = isset($camera_labels[$camera_id]) ? $camera_labels[$camera_id] : $camera_id;
        $log_content .= "  - $label ($camera_id): $rtmp_path\n";
    }
    
    $log_content .= "==========================================\n\n";
    
    // 写入日志文件
    file_put_contents($camera_config_log, $log_content, FILE_APPEND);
    return true;
}

/**
 * 获取所有摄像头的RTMP路径
 * @return array 摄像头RTMP路径数组
 */
function get_all_camera_rtmp_paths() {
    // 摄像头设备文件映射 - 优先使用Linux路径，不存在则使用Windows模拟路径
    $linuxBasePath = '/root/camera/json/camera_device';
    $windowsBasePath = './camera_configs/camera_device';
    $extension = '.json';
    
    // 检查Linux路径是否存在
    $useLinuxPath = file_exists('/root/camera/json');
    
    $camera_files = [
        'ahd1' => ($useLinuxPath ? $linuxBasePath : $windowsBasePath) . '0' . $extension,
        'ahd2' => ($useLinuxPath ? $linuxBasePath : $windowsBasePath) . '1' . $extension,
        'ahd3' => ($useLinuxPath ? $linuxBasePath : $windowsBasePath) . '2' . $extension,
        'ahd4' => ($useLinuxPath ? $linuxBasePath : $windowsBasePath) . '3' . $extension,
        'ahd5' => ($useLinuxPath ? $linuxBasePath : $windowsBasePath) . '4' . $extension,
        'ahd6' => ($useLinuxPath ? $linuxBasePath : $windowsBasePath) . '5' . $extension
    ];
    
    $camera_rtmp_paths = [];
    
    // 遍历所有摄像头文件
    foreach ($camera_files as $camera_id => $file_name) {
        $full_path = $file_name;
        $camera_rtmp_paths[$camera_id] = get_camera_rtmp_path($full_path);
    }
    
    return $camera_rtmp_paths;
}

/**
 * 从单个摄像头配置文件中获取RTMP路径
 * @param string $file_path 配置文件路径
 * @return string|false RTMP路径或false（如果读取失败）
 */
function get_camera_rtmp_path($file_path) {
    // 检查文件是否存在
    if (!file_exists($file_path)) {
        $error_msg = "摄像头配置文件不存在: $file_path";
        error_log($error_msg);
        
        // 写入文件日志
        global $log_file;
        $timestamp = date('Y-m-d H:i:s');
        file_put_contents($log_file, "[$timestamp] 警告: $error_msg\n", FILE_APPEND);
        
        return false;
    }
    
    // 读取文件内容
    $file_content = file_get_contents($file_path);
    if ($file_content === false) {
        $error_msg = "无法读取摄像头配置文件: $file_path";
        error_log($error_msg);
        
        // 写入文件日志
        global $log_file;
        $timestamp = date('Y-m-d H:i:s');
        file_put_contents($log_file, "[$timestamp] 错误: $error_msg\n", FILE_APPEND);
        
        return false;
    }
    
    // 解析JSON
    $json_data = json_decode($file_content, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $error_msg = "摄像头配置文件JSON解析失败: $file_path, 错误: " . json_last_error_msg();
        error_log($error_msg);
        
        // 写入文件日志
        global $log_file;
        $timestamp = date('Y-m-d H:i:s');
        file_put_contents($log_file, "[$timestamp] 错误: $error_msg\n", FILE_APPEND);
        
        return false;
    }
    
    // 检查是否包含rtmpPath字段
    if (isset($json_data['rtmpPath'])) {
        // 记录成功日志
        global $log_file;
        $timestamp = date('Y-m-d H:i:s');
        file_put_contents($log_file, "[$timestamp] 成功读取摄像头配置: $file_path\n", FILE_APPEND);
        
        return $json_data['rtmpPath'];
    }
    
    $error_msg = "摄像头配置文件中未找到rtmpPath字段: $file_path";
    error_log($error_msg);
    
    // 写入文件日志
    global $log_file;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($log_file, "[$timestamp] 警告: $error_msg\n", FILE_APPEND);
    
    return false;
}

// 处理POST请求（日志记录）
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $post_data = json_decode(file_get_contents('php://input'), true);
        
        if (isset($post_data['action']) && $post_data['action'] === 'log') {
            $client_timestamp = isset($post_data['timestamp']) ? $post_data['timestamp'] : '未知';
            $camera_paths = isset($post_data['camera_paths']) ? $post_data['camera_paths'] : [];
            
            // 记录详细的摄像头配置日志
            log_camera_config($camera_paths, $client_timestamp);
            log_operation("客户端请求记录摄像头配置日志，共" . count($camera_paths) . "个摄像头");
            
            echo json_encode([
                'success' => true,
                'message' => '摄像头配置已记录到日志'
            ]);
            exit;
        } else {
            echo json_encode([
                'success' => false,
                'message' => '无效的请求动作'
            ]);
            exit;
        }
    } catch (Exception $e) {
        $error_msg = "处理日志请求失败: " . $e->getMessage();
        log_operation($error_msg);
        
        echo json_encode([
            'success' => false,
            'message' => $error_msg
        ]);
        exit;
    }
}

// 处理GET请求（获取摄像头路径）
if ($_SERVER['REQUEST_METHOD'] === 'GET' || basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    try {
        log_operation("接收到获取摄像头RTMP路径的请求");
        // 获取所有摄像头RTMP路径
        $rtmp_paths = get_all_camera_rtmp_paths();
        
        // 记录日志
        log_operation("成功获取摄像头RTMP路径: 共" . count($rtmp_paths) . "个摄像头");
        
        // 返回JSON响应
        echo json_encode([
            'success' => true,
            'data' => $rtmp_paths,
            'timestamp' => time()
        ]);
    } catch (Exception $e) {
        $error_msg = "获取摄像头RTMP路径失败: " . $e->getMessage();
        log_operation($error_msg);
        
        echo json_encode([
            'success' => false,
            'message' => $error_msg
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => '不支持的请求方法'
    ]);
}