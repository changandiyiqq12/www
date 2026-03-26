<?php
/**
 * 清除工厂测试结果文件
 * 用于在每次界面刷新时重置factory_test_results.json文件
 */

// 定义文件路径
$filePath = 'factory_test_results.json';

// 创建空的测试结果结构
$emptyResults = [
    "can1" => ["value" => -1, "timestamp" => null],
    "can2" => ["value" => -1, "timestamp" => null],
    "can3" => ["value" => -1, "timestamp" => null],
    "can4" => ["value" => -1, "timestamp" => null],
    "4851" => ["value" => -1, "timestamp" => null],
    "4852" => ["value" => -1, "timestamp" => null],
    "4853" => ["value" => -1, "timestamp" => null],
    "4854" => ["value" => -1, "timestamp" => null],
    "di1" => ["value" => -1, "timestamp" => null],
    "di2" => ["value" => -1, "timestamp" => null],
    "di3" => ["value" => -1, "timestamp" => null]
];

try {
    // 将空结果写入文件
    $result = file_put_contents($filePath, json_encode($emptyResults, JSON_PRETTY_PRINT));
    
    if ($result === false) {
        throw new Exception('无法写入文件');
    }
    
    // 返回成功响应
    echo json_encode([
        'status' => 'success',
        'message' => '工厂测试结果已成功清除',
        'timestamp' => time()
    ]);
} catch (Exception $e) {
    // 返回错误响应
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'timestamp' => time()
    ]);
    http_response_code(500);
}
?>