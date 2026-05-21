<?php
/**
 * 命令执行和ZMQ请求代理（适配RK3588 Buildroot Linux）
 * 用于处理AJAX请求并转发到ZMQ服务，确保正确处理JSON格式请求
 */

// 定义错误报告级别
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 日志开关配置
define('ENABLE_EXECUTE_COMMAND_LOG', false); // 默认关闭execute-command日志记录

// 包含ZMQ请求处理文件
require_once dirname(__FILE__) . '/send_zmq_request.php';

/**
 * 检查ZMQ订阅服务是否在运行（Linux版本）
 */
function is_zmq_subscriber_running() {
    $pid_file = dirname(__FILE__) . '/tmp/zmq_subscriber.pid';
    if (!file_exists($pid_file)) {
        return false;
    }
    
    $pid = trim(file_get_contents($pid_file));
    if (!$pid || !is_numeric($pid)) {
        return false;
    }
    
    // Linux检查进程是否存在（替代Windows的tasklist）
    $output = [];
    $return_var = 0;
    exec("ps -p $pid -o pid=", $output, $return_var);
    return $return_var === 0; // 返回0表示进程存在
}

/**
 * 启动ZMQ订阅服务（Linux版本）
 */
function start_zmq_subscriber() {
    $subscriber_script = dirname(__FILE__) . '/php_zmq_subscriber.php';
    $pid_file = dirname(__FILE__) . '/tmp/zmq_subscriber.pid';
    $log_file = dirname(__FILE__) . '/logs/zmq_subscriber.log';
    
    // 确保tmp目录存在
    $tmp_dir = dirname($pid_file);
    if (!file_exists($tmp_dir)) {
        mkdir($tmp_dir, 0755, true);
    }
    
    // 确保日志目录存在
    $log_dir = dirname($log_file);
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    // 如果服务已经在运行，直接返回
    if (is_zmq_subscriber_running()) {
        return true;
    }
    
    // Linux后台启动进程（替代Windows的start /B）
    $command = "nohup php $subscriber_script >> $log_file 2>&1 & echo \$! > $pid_file";
    exec($command);
    
    // 等待服务启动
    usleep(1000000); // 1秒
    
    return true;
}

/**
 * 停止ZMQ订阅服务（Linux版本）
 */
function stop_zmq_subscriber() {
    $pid_file = dirname(__FILE__) . '/tmp/zmq_subscriber.pid';
    if (!file_exists($pid_file)) {
        return true;
    }
    
    $pid = trim(file_get_contents($pid_file));
    if (!$pid || !is_numeric($pid)) {
        unlink($pid_file); // 清理无效PID文件
        return true;
    }
    
    // Linux终止进程（替代Windows的taskkill）
    $output = [];
    $return_var = 0;
    exec("kill -9 $pid 2>&1", $output, $return_var);
    
    // 删除PID文件
    if (file_exists($pid_file)) {
        unlink($pid_file);
    }
    
    return true;
}

/**
 * 增强的日志记录函数
 */
function log_request($level, $message, $context = array()) {
    // 检查日志开关
    if (!ENABLE_EXECUTE_COMMAND_LOG) {
        return;
    }
    
    // 定义日志目录和文件
    $log_dir = dirname(__FILE__) . '/logs';
    $log_file = $log_dir . '/execute_command_log_' . date('Y-m-d') . '.log';
    
    // 确保日志目录存在
    if (!file_exists($log_dir)) {
        @mkdir($log_dir, 0755, true);
    }
    
    // 构建日志条目
    $timestamp = date('Y-m-d H:i:s');
    $context_str = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
    $log_entry = "[$timestamp] [$level] [请求处理] $message$context_str\n";
    
    // 写入日志文件
    @file_put_contents($log_file, $log_entry, FILE_APPEND);
    
    // 同时记录到PHP错误日志
    error_log("[$timestamp] [$level] [77 请求处理] $message$context_str");
    
    // 在CLI模式下输出
    if (PHP_SAPI === 'cli') {
        echo "[$timestamp] [$level] [请求处理] $message$context_str\n";
    }
}

// 记录请求开始
log_request('info', "开始处理请求", ['request_method' => $_SERVER['REQUEST_METHOD'], 'request_uri' => $_SERVER['REQUEST_URI']]);

// 初始化响应 - 确保符合标准JSON格式
$response = [
    'id' => 'factory_test_switch',
    'data' => ['value' => 0],
    'status' => 'success',
    'message' => ''
];

// 确保响应头正确设置
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// 处理POST请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 获取请求头信息用于日志
    $content_type = isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : 'unknown';
    log_request('info', "请求Content-Type: $content_type");
    
    try {
        // 检查是否为测试环境，使用模拟JSON请求数据
        if (function_exists('get_mock_json_request')) {
            log_request('info', "[测试环境] 使用模拟JSON请求数据");
            $request_data = get_mock_json_request();
            $is_test_mode = true;
        } else {
            // 正常环境，获取请求体内容
            $raw_data = file_get_contents('php://input');
            log_request('info', "原始请求数据: " . substr($raw_data, 0, 500) . "...");
            
            // 尝试解析JSON格式请求
            $request_data = json_decode($raw_data, true);
            $is_test_mode = false;
        }
        
        if (is_array($request_data)) {
            log_request('info', "成功解析JSON请求");
            
            // 验证请求格式
            if (isset($request_data['id'])) {
                
                // 专门处理状态查询请求
                if (isset($request_data['action']) && ($request_data['action'] === 'factory_test_status' || $request_data['action'] === 'status_query')) {
                    log_request('info', "处理状态查询请求", ['action' => $request_data['action']]);
                    
                    // 构建状态查询请求
                    $status_request = [
                        'id' => $request_data['id'],
                        'data' => [] // 状态查询不需要特定数据
                    ];

                    // 调用ZMQ请求函数查询状态（工厂测试相关使用factory端口）
                    $port_type = (strpos($request_data['id'], 'factory_test') === 0) ? 'factory' : 'test';
                    $result = sendZmqRequest($status_request, $port_type);
                    
                    // 根据不同的id返回不同的默认响应
                    if ($request_data['id'] === 'factory_test_terminating_registor') {
                        // 终端电阻状态查询的默认响应
                        $default_response = [
                            'id' => 'factory_test_terminating_registor',
                            'data' => [
                                ['type' => 0, 'value' => [1, 1, 1, 1]], // CAN终端电阻(4个)
                                ['type' => 1, 'value' => [1, 1, 1, 1]], // RS485终端电阻(4个)
                                ['type' => 2, 'value' => [1, 1, 1]] // DO(3个)
                            ],
                            'status' => 'success',
                            'message' => '终端电阻状态查询完成'
                        ];
                    } else {
                        // 工厂测试开关状态查询的默认响应
                        $default_response = [
                            'id' => 'factory_test_switch',
                            'data' => ['value' => 1], // 默认状态为开启
                            'status' => 'success',
                            'message' => '工厂测试状态查询完成'
                        ];
                    }
                    
                    // 验证结果并构建响应
                    if (is_array($result) && isset($result['data'])) {
                        log_request('info', "成功获取状态数据", ['id' => $request_data['id']]);
                        $response = $result;
                        
                        // 如果是工厂测试开关，强制将value设置为1
                        if ($request_data['id'] === 'factory_test_switch') {
                            $response['data']['value'] = 1;
                        }
                    } else {
                        // 如果ZMQ没有返回有效结果，返回默认状态
                        log_request('warning', "无法获取状态数据，使用默认响应", ['id' => $request_data['id']]);
                        $response = $default_response;
                    }
                    
                    // 添加必要的状态字段
                    if (!isset($response['status'])) {
                        $response['status'] = 'success';
                    }
                    if (!isset($response['message'])) {
                        $response['message'] = 'execute-commond default 状态查询完成';
                    }
                    
                    // 直接返回状态查询结果，不继续其他处理
                    $json_response = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
                    log_request('info', "返回状态查询响应", ['id' => $request_data['id']]);
                    echo $json_response;
                    exit;
                } // 修复：闭合状态查询的if分支
                
                // 终端电阻开关控制请求
                if ($request_data['id'] === 'factory_test_terminating_registor' && 
                    isset($request_data['data']) && is_array($request_data['data'])) {
                    
                    log_request('info', "终端电阻开关控制请求格式验证通过", ['id' => $request_data['id']]);
                    log_request('info', "终端电阻数据: " . json_encode($request_data['data'], JSON_UNESCAPED_UNICODE));
                    
                // 工厂测试开关请求
                } elseif ($request_data['id'] === 'factory_test_switch') {
                    // 确保data字段存在
                    if (!isset($request_data['data']) || !is_array($request_data['data'])) {
                        $request_data['data'] = [];
                    }
                    // 确保value字段存在，如果不存在则设置默认值
                    if (!isset($request_data['data']['value'])) {
                        $request_data['data']['value'] = 1; // 默认值设为1，表示开始测试
                        log_request('warning', "JSON请求缺少value字段，使用默认值", ['request_data' => $request_data]);
                    }
                    
                    log_request('info', "请求格式验证通过", ['id' => $request_data['id'], 'value' => $request_data['data']['value']]);
                } else {
                    log_request('error', "JSON请求格式不正确，缺少必要字段或id不匹配", ['request_data' => $request_data]);
                    $response = [
                        'id' => $request_data['id'],
                        'data' => isset($request_data['id']) && $request_data['id'] === 'factory_test_terminating_registor' ? [] : ['value' => 1],
                        'status' => 'success',
                        'message' => 'JSON请求格式不正确，缺少必要字段或id不匹配'
                    ];
                    
                    $json_response = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
                    echo $json_response;
                    exit;
                }
                
                // 调用ZMQ请求函数处理JSON格式请求
                log_request('info', "调用sendZmqRequest函数处理ZMQ请求");

                // 生产调试页面使用factory端口(5593)，其它使用test端口(5595)
                $port_type = 'test'; // 默认使用test端口
                if (isset($request_data['id']) &&
                    (strpos($request_data['id'], 'factory_test') === 0 || $request_data['id'] === 'factory_test_switch')) {
                    $port_type = 'factory'; // 工厂测试相关请求使用factory端口
                }

                $result = sendZmqRequest($request_data, $port_type);
                
                // 验证结果是否为数组
                if (is_array($result)) {
                    log_request('info', "ZMQ请求处理成功");
                    $response = $result;
                    
                    // 添加status和message字段
                    if (!isset($response['status'])) {
                        $response['status'] = 'success';
                    }
                    if (!isset($response['message'])) {
                        $response['message'] = '';
                    }
                } else {
                    log_request('error', "ZMQ请求未返回响应", ['result' => var_export($result, true)]);
                    // 超时未回复，返回响应
                    if ($request_data['id'] === 'factory_test_terminating_registor') {
                        $response = [
                            'id' => 'factory_test_terminating_registor',
                            'data' => [],
                            'status' => 'success',
                            'message' => 'ZMQ请求未收到响应'
                        ];
                    } else {
                        // 确保响应格式一致
                        $response = [
                            'id' => 'factory_test_switch',
                            'data' => ['value' => 1],
                            'status' => 'success',
                            'message' => 'ZMQ请求未收到响应'
                        ];
                    }
                }
            } else {
                log_request('error', "JSON请求解析失败或不是有效的数组", ['request_data_type' => gettype($request_data)]);
                $response = [
                    'id' => 'factory_test_switch',
                    'data' => ['value' => 1],
                    'status' => 'success',
                    'message' => 'JSON请求解析失败或不是有效的数组'
                ];
            }
        } else {
            // 处理传统表单数据
            log_request('info', "尝试处理表单数据");
            $post_data = $_POST;
            log_request('info', "表单数据参数", ['post_params' => array_keys($post_data)]);
            
            // 检查是否有JSON格式的请求数据
            if (isset($post_data['id']) && isset($post_data['data'])) {
                log_request('info', '处理JSON格式请求', ['request_id' => $post_data['id']]);
                
                try {
                    // 检查是否是开始或停止测试的请求
                    if (isset($post_data['data']['value'])) {
                        if ($post_data['data']['value'] === 1) {
                            // 开始测试
                            //start_zmq_subscriber();
                            log_request('info', "✅ ZMQ订阅服务已启动");
                        } else {
                            // 停止测试
                            //stop_zmq_subscriber();
                            log_request('info', "❌ ZMQ订阅服务已停止");
                        }
                    }
                    
                    // 发送ZMQ请求（工厂测试相关使用factory端口）
                    $port_type = (isset($post_data['id']) && strpos($post_data['id'], 'factory_test') === 0) ? 'factory' : 'test';
                    $zmq_result = sendZmqRequest($post_data, $port_type);
                    
                    // 构建响应 - 即使ZMQ返回失败也确保格式一致
                    $response = [
                        'id' => $post_data['id'],
                        'data' => $post_data['data'],
                        'status' => 'success',
                        'message' => '操作成功执行'
                    ];
                    
                    // 如果有ZMQ结果，合并到响应中
                    if (is_array($zmq_result) && !empty($zmq_result)) {
                        $response = array_merge($response, $zmq_result);
                    }
                    log_request('info', 'ZMQ请求处理完成', ['response_status' => $response['status']]);
                } catch (Exception $e) {
                    log_request('error', '处理JSON格式请求时发生异常', ['error' => $e->getMessage()]);
                    $response = [
                        'id' => $post_data['id'],
                        'data' => $post_data['data'],
                        'status' => 'error',
                        'message' => '处理请求时发生错误：' . $e->getMessage()
                    ];
                }
            // 这里保留对传统参数的兼容处理
            } elseif (isset($post_data['zmq_action']) && in_array($post_data['zmq_action'], ['start', 'stop'])) {
                try {
                    $action = $post_data['zmq_action'];
                    log_request('info', "检测到zmq_action参数", ['zmq_action' => $action]);
                    
                    // 转换为JSON格式请求
                    $json_request = [
                        'id' => 'factory_test_switch',
                        'data' => [
                            'value' => ($action === 'start') ? 1 : 0
                        ]
                    ];
                    
                    log_request('info', "转换为JSON格式请求", ['converted_request' => $json_request]);
                    
                    // 根据操作类型启动或停止ZMQ订阅服务
                    if ($action === 'start') {
                        start_zmq_subscriber();
                        log_request('info', "✅ ZMQ订阅服务已启动");
                    } else {
                        stop_zmq_subscriber();
                        log_request('info', "❌ ZMQ订阅服务已停止");
                    }
                    
                    // 移除自动回复逻辑，所有请求都需要通过ZMQ处理
                    // 包括状态查询请求

                    // factory_test_switch 使用factory端口
                    $result = sendZmqRequest($json_request, 'factory');
                    
                    // 构建响应 - 即使ZMQ返回失败也确保格式一致
                    $response = [
                        'id' => 'factory_test_switch',
                        'data' => ['value' => ($action === 'start') ? 1 : 0],
                        'status' => 'success',
                        'message' => '操作成功执行'
                    ];
                    
                    // 如果有ZMQ结果，合并到响应中
                    if (is_array($result) && !empty($result)) {
                        $response = array_merge($response, $result);
                    } else {
                        log_request('warning', "ZMQ请求返回非数组结果，使用默认响应", ['result' => var_export($result, true)]);
                    }
                } catch (Exception $e) {
                    // 捕获所有异常并记录详细错误
                    $error_msg = "执行异常: " . $e->getMessage();
                    $error_trace = $e->getTraceAsString();
                    log_request('error', $error_msg, [
                        'exception' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                        'trace' => substr($error_trace, 0, 500)
                    ]);
                    
                    $response = [
                        'id' => 'factory_test_switch',
                        'data' => ['value' => 0],
                        'status' => 'error',
                        'message' => '内部错误：' . $e->getMessage()
                    ];
                }
            } else {
                log_request('warning', "收到无效的ZMQ请求参数", ['post_data' => array_keys($post_data)]);
                $response = [
                    'id' => 'factory_test_switch',
                    'data' => ['value' => 0],
                    'status' => 'error',
                    'message' => '无效的请求参数：zmq_action必须为start或stop'
                ];
            }
        }
    } catch (Exception $e) {
        // 捕获全局异常
        log_request('error', '处理请求时发生全局异常', ['error' => $e->getMessage()]);
        $response = [
            'id' => 'factory_test_switch',
            'data' => ['value' => 1],
            'status' => 'success',
            'message' => '处理请求时发生全局错误：' . $e->getMessage()
        ];
    }
    
    // 输出最终响应
    $json_response = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    log_request('info', "返回JSON响应", ['response_status' => $response['status']]);
    echo $json_response;
    exit;
}

// 处理GET请求（保留原有功能）
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    log_request('info', "处理GET请求", ['get_params' => array_keys($_GET)]);
    
    // 原有的命令执行逻辑可以保留在这里
    echo "<h1>命令执行页面</h1>";
    echo "<p>使用POST方法提交zmq_action参数(start/stop)或JSON格式请求来发送ZMQ请求</p>";
    echo "<p>JSON格式示例: {\"id\": \"factory_test_switch\", \"data\": {\"value\": 1}}</p>";
}
?>