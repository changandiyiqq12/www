<?php
/**
 * 从JSON文件获取工厂测试状态信息
 * 用于main.php从JSON文件获取信息（value为1则开始测试，结束测试同理）
 */

// 定义JSON文件路径
$json_file_path = 'factory_test_status.json';

// 准备默认响应
$response = array(
    'id' => 'factory_test_switch',
    'data' => array('value' => 0),
    'status' => 'success',
    'message' => '操作成功执行'
);

// 检查JSON文件是否存在
if (file_exists($json_file_path)) {
    // 读取JSON文件内容
    $json_content = file_get_contents($json_file_path);
    
    if ($json_content !== false) {
        // 解析JSON内容
        $json_data = json_decode($json_content, true);
        
        // 检查JSON解析是否成功
        if (json_last_error() === JSON_ERROR_NONE) {
            // 检查JSON数据格式是否正确
            if (isset($json_data['id']) && isset($json_data['data']) && isset($json_data['data']['value'])) {
                // 更新响应数据
                $response['id'] = $json_data['id'];
                $response['data'] = $json_data['data'];
                $response['status'] = 'success';
                $response['message'] = '成功从JSON文件获取测试状态';
            } else {
                // JSON数据格式不正确
                $response['status'] = 'error';
                $response['message'] = 'JSON文件格式不正确';
            }
        } else {
            // JSON解析失败
            $response['status'] = 'error';
            $response['message'] = 'JSON文件解析失败: ' . json_last_error_msg();
        }
    } else {
        // 读取JSON文件失败
        $response['status'] = 'error';
        $response['message'] = '读取JSON文件失败';
    }
} else {
    // JSON文件不存在
    $response['status'] = 'error';
    $response['message'] = 'JSON文件不存在';
}

// 设置响应头
header('Content-Type: application/json');
header('Accept: application/json');
header('Cache-Control: no-cache');

// 返回响应
echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>