<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('output_buffering', 0); // 确保无缓冲
ob_implicit_flush(1);
ini_set('gc_enable', 1);
ini_set('opcache.enable', 0);
ini_set('zend.enable_gc', 1);

// -------------------------- 核心配置（补充缺失常量 + 日志控制宏定义）--------------------------
define('ZMQ_ENDPOINT', 'tcp://localhost:5581'); // 用户要求的端口
define('SUBSCRIBE_TOPIC', 'factory_test_result'); // 订阅主题（固定）
define('RECV_TIMEOUT', 3000); // 接收超时（3秒，避免CPU空转）
define('RECONNECT_INTERVAL', 2000); // 重连间隔（2秒，适应嵌入式网络）
define('LOG_DIR', dirname(__FILE__) . '/logs'); // 日志目录
define('NO_MSG_TIMEOUT', 10000); // 10秒无消息超时
define('LOG_ERROR_TO_CONSOLE', false); // 打印错误到控制台
define('LOG_ERROR_TO_FILE', false); // 记录错误到日志文件
define('IO_THREAD_WAIT', 200000); // 补充缺失常量：IO线程等待时间（微秒）
define('MSG_DELAY', 0); // 补充缺失常量：消息处理延迟（微秒，0.5秒）

// 日志控制宏定义（核心新增：默认关闭非错误日志）
define('ENABLE_STEP_LOG', false); // 是否打印步骤日志（[消息XXX] 这类，默认关闭）
define('ENABLE_BUSINESS_LOG', false); // 是否打印业务日志（主题/消息/更新结果，默认关闭）
// --------------------------------------------------------------------------------

// 接口类型映射（严格匹配用户要求）
$type_map = [
    0 => 'can1',
    1 => 'can2',
    2 => 'can3',
    3 => 'can4',
    4 => '4851',
    5 => '4852',
    6 => '4853',
    7 => '4854',
    8 => 'di1',
    9 => 'di2',
    10 => 'di3'
];

// 堆损坏定位回调
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error) {
        $isHeapCorrupted = strpos($error['message'], 'zend_mm_heap corrupted') !== false;
        $errType = $isHeapCorrupted ? 'Zend内存堆损坏（zend_mm_heap corrupted）' : '未知错误';
        
        echo "\n\n==================================================\n";
        echo "❌ 程序异常终止！【定位结果】\n";
        echo "错误类型：{$errType}\n";
        echo "错误行号：{$error['line']} 行\n";
        echo "错误文件：{$error['file']}\n";
        echo "错误信息：{$error['message']}\n";
        echo "==================================================\n";
    } else {
        echo "\n✅ 程序正常退出\n";
    }
});

// 日志函数（支持控制台和文件记录，新增业务日志控制）
function print_log($level, $message) {
    // 非错误级别 + 未启用业务日志 → 直接返回（不打印）
    if ($level !== 'error' && !ENABLE_BUSINESS_LOG) {
        return;
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $level_str = strtoupper($level);
    
    // 1. 控制台打印配置
    if (LOG_ERROR_TO_CONSOLE) {
        $color_map = [
            'success' => "\033[32m", // 绿色
            'error' => "\033[31m",   // 红色
            'topic' => "\033[35m",   // 紫色
            'data' => "\033[33m",    // 黄色
            'info' => "\033[34m"     // 蓝色
        ];
        $color = isset($color_map[$level]) ? $color_map[$level] : "\033[37m"; // 默认白色
        $reset = "\033[0m";
        
        $terminal_msg = sprintf(
            "%s[%s] [%s] %s%s\n",
            $color, $timestamp, $level_str, $message, $reset
        );
        echo $terminal_msg;
        
        // 错误信息同时输出到标准错误流
        if ($level === 'error') {
            fwrite(STDERR, $terminal_msg);
        }
    }

    // 2. 文件日志配置
    if (LOG_ERROR_TO_FILE) {
        try {
            if (!file_exists(LOG_DIR)) {
                @mkdir(LOG_DIR, 0777, true);
            }
            $log_file = LOG_DIR . '/zmq_sub_' . date('Y-m-d') . '.log';
            $file_msg = sprintf("[%s] [%s] %s\n", $timestamp, $level_str, $message);
            @file_put_contents($log_file, $file_msg, FILE_APPEND);
        } catch (Exception $e) {
            // 日志写入失败不影响主程序
            if (LOG_ERROR_TO_CONSOLE) {
                fprintf(STDERR, "[ERROR] 日志写入失败: %s\n", $e->getMessage());
            }
        }
    }
}

// 详细步骤日志函数（新增步骤日志控制）
function logStep($msgNo, $step, $detail) {
    // 未启用步骤日志 → 直接返回（不打印）
    if (!ENABLE_STEP_LOG) {
        return;
    }
    $time = date('Y-m-d H:i:s.u');
    echo "[{$time}] [消息{$msgNo}] [步骤：{$step}] {$detail}\n";
    flush();
}

// 保存测试结果到文件（核心优化：修复时间戳问题）
function saveTestResult($type, $value) {
    global $type_map;
    
    // 1. 校验type合法性
    if (!isset($type_map[$type])) {
        print_log('error', "无效的接口类型：{$type}（仅支持0-10）");
        return false;
    }
    // 2. 校验value合法性（仅0/1）
    if (!in_array($value, [0, 1])) {
        print_log('error', "无效的测试值：{$value}（仅支持0=失败/1=成功）");
        return false;
    }
    
    $interface_name = $type_map[$type];
    $result_file = dirname(__FILE__) . '/factory_test_results.json';
    
    // 3. 读取当前的测试结果（保证JSON结构完整）
    $results = [];
    if (file_exists($result_file)) {
        $json_content = file_get_contents($result_file);
        $results = json_decode($json_content, true);
        // 若JSON解析失败，重置为空数组
        if (!is_array($results)) {
            print_log('warning', "JSON文件解析失败，重置为空数组");
            $results = [];
        }
    }
    
    // ===================== 关键修复：时间戳校准 =====================
    $current_timestamp = time(); // 获取系统当前秒级时间戳
    // 校验时间戳是否为合法的10位数字（2000-01-01 00:00:00 对应 946684800，2030-01-01 对应 1893456000）
    $min_valid_timestamp = 946684800; // 2000年1月1日的时间戳（10位）
    $max_valid_timestamp = 1893456000; // 2030年1月1日的时间戳（10位）
    
    // 如果系统时间非法（小于2000年），使用「固定基准值 + 自增补偿」
    if ($current_timestamp < $min_valid_timestamp || $current_timestamp > $max_valid_timestamp) {
        print_log('warning', "系统时间异常（当前time()={$current_timestamp}），使用补偿时间戳");
        // 方案1：使用毫秒级时间戳（13位，兼容性更强）
        $current_timestamp = (int)(microtime(true) * 1000);
        // 方案2：若要保持秒级，用「2025年基准值 + 自增」（可选）
        // static $compensate_offset = 0;
        // $current_timestamp = 1735689600 + $compensate_offset++; // 2025-01-01 00:00:00 + 自增
    }
    // ==============================================================
    
    // 4. 更新对应接口的结果和时间戳（严格匹配用户要求的格式）
    $results[$interface_name] = [
        'value' => intval($value), // 强制转为整型，避免字符串
        'timestamp' => $current_timestamp // 校准后的时间戳
    ];
    
    // 5. 保存结果到文件（格式化+无转义）
    $json_options = JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_NUMERIC_CHECK;
    if (file_put_contents($result_file, json_encode($results, $json_options))) {
        print_log('success', "已更新 {$interface_name} 测试结果：value={$value}，timestamp={$current_timestamp}");
        return true;
    } else {
        print_log('error', "保存 {$interface_name} 测试结果失败（文件权限/磁盘空间问题）");
        return false;
    }
}

try {
    print_log('info', "===== ZMQ订阅程序启动（基于 zmq_subscriber2.php 优化）=====");
    print_log('info', "订阅主题：" . SUBSCRIBE_TOPIC);
    print_log('info', "连接端点：" . ZMQ_ENDPOINT);
    print_log('info', "按 Ctrl+C 停止程序\n");
    flush();
    usleep(100000);

    // 步骤1：扩展验证
    logStep(0, '初始化', '验证ZMQ扩展');
    if (!extension_loaded('zmq') || !class_exists('ZMQContext')) {
        fwrite(STDERR, "❌ 错误：PHP未安装ZMQ扩展！\n");
        fwrite(STDERR, "安装步骤：\n1. pecl install zmq-beta\n2. php.ini添加：extension=zmq.so\n");
        exit(1);
    }
    logStep(0, '初始化', 'ZMQ扩展验证通过');
    $sys_time = time();
    $sys_date = date('Y-m-d H:i:s', $sys_time);
    print_log('info', "当前系统时间戳（time()）：{$sys_time}");
    print_log('info', "当前系统日期：{$sys_date}");
    if ($sys_time < 946684800) { // 小于2000年
        print_log('error', "⚠️ 系统时间未同步！请检查嵌入式系统的NTP/手动时间设置");
    }
    usleep(200000);

    // 步骤2：创建ZMQ上下文（优化：显式关闭线程安全，适配嵌入式）
    logStep(0, '初始化', '创建ZMQ上下文');
    $context = new ZMQContext(1, false); // 1个IO线程，非线程安全（匹配嵌入式PHP）
    if (!$context) {
        throw new Exception("创建ZMQ上下文失败");
    }
    logStep(0, '初始化', 'ZMQ上下文创建成功');
    usleep(IO_THREAD_WAIT); // 修复：使用已定义的常量

    // 步骤3：创建SUB Socket
    logStep(0, '初始化', '创建SUB Socket');
    $subscriber = $context->getSocket(ZMQ::SOCKET_SUB);
    if (!$subscriber) {
        throw new Exception("创建ZMQ SUB Socket失败");
    }
    
    // 关键配置（适配嵌入式环境）
    $subscriber->setsockopt(ZMQ::SOCKOPT_RCVTIMEO, RECV_TIMEOUT); // 接收超时
    $subscriber->setsockopt(ZMQ::SOCKOPT_LINGER, 0); // 关闭时立即释放资源
    $subscriber->setsockopt(ZMQ::SOCKOPT_RECONNECT_IVL, RECONNECT_INTERVAL); // 重连间隔
    $subscriber->setsockopt(ZMQ::SOCKOPT_RECONNECT_IVL_MAX, 10000); // 最大重连间隔
    $subscriber->setsockopt(ZMQ::SOCKOPT_SUBSCRIBE, SUBSCRIBE_TOPIC);
    
    logStep(0, '初始化', "Socket配置成功（订阅主题：" . SUBSCRIBE_TOPIC . "）");
    usleep(200000);

    // 步骤4：连接发布端
    logStep(0, '初始化', "连接发布端：" . ZMQ_ENDPOINT);
    $subscriber->connect(ZMQ_ENDPOINT);
    print_log('success', "✅ 已连接到发布端（支持自动重连）");
    if (ENABLE_BUSINESS_LOG) { // 仅启用业务日志时打印分隔符
        echo "\n==================================================\n\n";
    }
    flush();
    usleep(500000);

    // 步骤5：循环接收消息
    $recvCount = 0;
    $last_message_time = time();
    while (true) {
        $recvCount++;
        logStep($recvCount, '开始', "进入第{$recvCount}条消息接收流程");
        
        // 每次循环重新初始化变量
        $zmq_msg = ''; $full_msg = ''; $topic = ''; $msg_body = ''; $json_data = null; $processed_data = null;
        
        try {
            // 5.1 接收主题
            logStep($recvCount, '接收主题', '调用 $subscriber->recv() 接收主题');
            $zmqTopic = $subscriber->recv();
            if ($zmqTopic === false) {
                logStep($recvCount, '接收主题', '接收超时，跳过当前消息');
                if (ENABLE_BUSINESS_LOG) { // 仅启用业务日志时打印换行
                    echo "\n";
                }
                flush();
                usleep(MSG_DELAY / 2); // 修复：使用已定义的常量
                continue;
            }
            logStep($recvCount, '接收主题', '主题接收完成，长度：' . strlen($zmqTopic));

            // 5.2 复制主题（优化：直接赋值，避免冗余 substr）
            $recvTopic = trim($zmqTopic);
            logStep($recvCount, '复制主题', '主题复制完成：' . $recvTopic);
            
            // 释放ZMQ原始变量（关键：断开ZMQ内存引用）
            unset($zmqTopic);
            gc_collect_cycles(); // 手动触发垃圾回收
            logStep($recvCount, '释放引用', 'ZMQ主题变量已回收');

            // 更新最后消息时间
            $last_message_time = time();

            // 主题验证
            if ($recvTopic !== SUBSCRIBE_TOPIC) {
                logStep($recvCount, '主题验证', '非目标主题，跳过');
                unset($recvTopic);
                gc_collect_cycles();
                if (ENABLE_BUSINESS_LOG) { // 仅启用业务日志时打印换行
                    echo "\n";
                }
                flush();
                usleep(MSG_DELAY / 2); // 修复：使用已定义的常量
                continue;
            }
            logStep($recvCount, '主题验证', '目标主题验证通过');

            // 5.3 接收JSON数据
            logStep($recvCount, '接收JSON', '调用 $subscriber->recv() 接收JSON');
            $zmqJson = $subscriber->recv();
            if ($zmqJson === false) {
                logStep($recvCount, '接收JSON', 'JSON接收失败，跳过');
                unset($recvTopic);
                gc_collect_cycles();
                if (ENABLE_BUSINESS_LOG) { // 仅启用业务日志时打印换行
                    echo "\n";
                }
                flush();
                usleep(MSG_DELAY / 2); // 修复：使用已定义的常量
                continue;
            }
            logStep($recvCount, '接收JSON', 'JSON接收完成，长度：' . strlen($zmqJson));

            // 5.4 复制JSON + 释放引用
            $jsonStr = trim($zmqJson);
            unset($zmqJson);
            gc_collect_cycles();
            logStep($recvCount, '释放引用', 'ZMQ JSON变量已回收');

            // 保持变量名一致
            $topic = $recvTopic;
            $msg_body = $jsonStr;
            
            // 主题验证（冗余检查，确保安全）
            if (trim($topic) !== SUBSCRIBE_TOPIC) {
                logStep($recvCount, '主题验证', '非目标主题，跳过');
                unset($topic, $msg_body);
                gc_collect_cycles();
                if (ENABLE_BUSINESS_LOG) { // 仅启用业务日志时打印换行
                    echo "\n";
                }
                flush();
                usleep(MSG_DELAY / 2); // 修复：使用已定义的常量
                continue;
            }
            logStep($recvCount, '主题验证', '目标主题验证通过');
            
            // 解析JSON
            logStep($recvCount, 'JSON解码', '调用 json_decode 解析消息体');
            $json_data = json_decode($msg_body, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                logStep($recvCount, 'JSON解码', '解码失败，跳过');
                print_log('error', "❌ JSON解析失败：" . json_last_error_msg());
                print_log('error', "原始消息体：" . $msg_body);
                print_log('info', "----------------------------------------\n");
                unset($topic, $msg_body, $json_data);
                gc_collect_cycles();
                continue;
            }
            logStep($recvCount, 'JSON解码', '解码成功');
            
            // 处理不同数据格式（兼容多版本发布端）
            $processed_data = $json_data;
            if (isset($json_data['formatted_data'])) {
                $processed_data = $json_data['formatted_data'];
            } else if (isset($json_data[0]) && is_array($json_data[0])) {
                $processed_data = $json_data[0];
            }
            
            $formatted_json = json_encode($processed_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            
            // 终端打印核心信息（仅启用业务日志时打印）
            print_log('topic', "📥 收到主题：" . $topic);
            print_log('data', "📄 消息内容：");
            if (ENABLE_BUSINESS_LOG) { // 仅启用业务日志时打印JSON内容
                echo $formatted_json . "\n";
            }
            print_log('info', "----------------------------------------\n");
            logStep($recvCount, '打印消息', '打印完成');
            
            // 核心逻辑：处理factory_test_result消息（严格校验数据格式）
            if (isset($processed_data['id']) && $processed_data['id'] === 'factory_test_result') {
                // 校验data字段完整性
                if (isset($processed_data['data']['type']) && isset($processed_data['data']['value'])) {
                    $type = intval($processed_data['data']['type']); // 强制转为整型
                    $value = intval($processed_data['data']['value']); // 强制转为整型
                    
                    logStep($recvCount, '保存结果', "保存接口类型 {$type} ({$type_map[$type]}) 的测试结果：{$value}");
                    saveTestResult($type, $value);
                } else {
                    print_log('error', "消息格式错误：缺少 data.type 或 data.value 字段");
                    print_log('error', "原始数据：" . json_encode($processed_data));
                }
            } 
            // 兼容旧格式消息：直接包含type和value字段
            else if (isset($processed_data['type']) && isset($processed_data['value'])) {
                $type = intval($processed_data['type']); // 强制转为整型
                $value = intval($processed_data['value']); // 强制转为整型
                
                logStep($recvCount, '保存结果', "保存接口类型 {$type} ({$type_map[$type]}) 的测试结果：{$value}");
                saveTestResult($type, $value);
            }
            
            // 彻底释放内存
            logStep($recvCount, '清空变量', '开始彻底释放内存');
            unset($topic, $msg_body, $json_data, $processed_data, $formatted_json);
            gc_collect_cycles();
            logStep($recvCount, '清空变量', '内存释放完成');
            
            // 延迟（修复：使用已定义的常量）
            logStep($recvCount, '延迟回收', '延迟' . (MSG_DELAY/1000000) . '秒');
            usleep(MSG_DELAY);
            logStep($recvCount, '延迟回收', '延迟结束');
            
            if (ENABLE_BUSINESS_LOG) { // 仅启用业务日志时打印分隔符
                echo "==================================================\n\n";
            }
            flush();
            
        } catch (ZMQSocketException $e) {
            // 接收超时（正常情况）
            if (strpos($e->getMessage(), 'Operation timed out') !== false) {
                // 检查是否超过10秒无消息
                if (time() - $last_message_time >= NO_MSG_TIMEOUT / 1000) {
                    print_log('error', '超过10秒未收到消息，网络或发布端异常');
                    // 重置时间戳，避免重复告警
                    $last_message_time = time();
                }
            } else {
                logStep($recvCount, '异常捕获', 'ZMQSocketException: ' . $e->getMessage());
                print_log('error', "ZMQ接收异常：" . $e->getMessage());
                print_log('info', "----------------------------------------\n");
            }
            
            // 释放内存
            unset($zmq_msg, $full_msg, $topic, $msg_body, $json_data, $processed_data);
            gc_collect_cycles();
            continue;
            
        } catch (ZMQException $e) {
            // ZMQ操作异常
            logStep($recvCount, '异常捕获', 'ZMQException: ' . $e->getMessage());
            print_log('error', "ZMQ操作异常：" . $e->getMessage());
            print_log('info', "----------------------------------------\n");
            
            // 释放内存
            unset($zmq_msg, $full_msg, $topic, $msg_body, $json_data, $processed_data);
            gc_collect_cycles();
            usleep(100000);
            continue;
            
        } catch (Exception $e) {
            // 其他异常
            logStep($recvCount, '异常捕获', 'Exception: ' . $e->getMessage());
            print_log('error', "未知异常：" . $e->getMessage() . " | 堆栈：" . $e->getTraceAsString());
            print_log('info', "----------------------------------------\n");
            
            // 释放内存
            unset($zmq_msg, $full_msg, $topic, $msg_body, $json_data, $processed_data);
            gc_collect_cycles();
            sleep(1);
            continue;
        }
    }

} catch (Exception $e) {
    print_log('error', "💥 程序初始化失败：" . $e->getMessage());
    exit(1);
}

// 嵌入式环境兼容：捕获Ctrl+C优雅退出
if (function_exists('pcntl_signal')) {
    pcntl_signal(SIGINT, function() {
        print_log('info', "\n🛑 正在停止程序...");
        print_log('success', "✅ 程序已安全退出！");
        exit(0);
    });
    // 循环处理信号
    while (true) {
        pcntl_signal_dispatch();
        sleep(1);
    }
}
?>