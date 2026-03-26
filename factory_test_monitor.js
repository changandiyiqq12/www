/**
 * 工厂测试监控脚本
 * 用于定期获取并更新接口测试状态
 * 注意：不再自动初始化，需要从外部调用相关方法
 */

// 宏定义开关：控制控制台日志打印
// 注释掉或设置为false则关闭日志，设置为true则开启日志
var FACTORY_TEST_MONITOR_DEBUG = false;

// 工厂测试状态监控对象
const FactoryTestMonitor = window.FactoryTestMonitor = {
    // 配置参数（核心：开启日志、调整超时为5秒更合理）
    config: {
        apiUrl: 'factory_test_results.json', // 确保该文件由zmq_subscriber.php正确生成
        updateInterval: 1000, // 1秒更新一次
        maxRetries: 3,
        useMockData: false, // 调试时可临时开启
        enableLogging: FACTORY_TEST_MONITOR_DEBUG, // 默认关闭日志，可通过宏定义开启
        timeoutThreshold: 5000, // 5秒超时（原10秒过长）
        // 接口名称到DOM元素ID的映射
        interfaceMapping: {
            can1: 'factory_test_can1',
            can2: 'factory_test_can2',
            can3: 'factory_test_can3',
            can4: 'factory_test_can4',
            '4851': 'factory_test_4851',
            '4852': 'factory_test_4852',
            '4853': 'factory_test_4853',
            '4854': 'factory_test_4854',
            di1: 'factory_test_di1',
            di2: 'factory_test_di2',
            di3: 'factory_test_di3'
        }
    },
    
    // 接口状态缓存
    statusCache: {},
    
    // 定时更新的定时器ID
    updateTimer: null,
    
    // 日志函数
    log: function() {
        if (this.config.enableLogging) {
            console.log.apply(console, ['[FactoryTestMonitor]', ...arguments]);
        }
    },
    
    // 错误日志函数
    error: function() {
        if (this.config.enableLogging) {
            console.error.apply(console, ['[FactoryTestMonitor]', ...arguments]);
        }
    },
    
    // 初始化（仅初始化缓存）
    init: function() {
        this.log('初始化工厂测试监控缓存...');
        this.resetStatusCache();
        this.log('初始化完成，状态缓存:', JSON.stringify(this.statusCache));
        this.updateDOM();
    },
    
    // 重置状态缓存为初始未知状态
    resetStatusCache: function() {
        this.statusCache = {
            can1: { status: -1, timestamp: null },
            can2: { status: -1, timestamp: null },
            can3: { status: -1, timestamp: null },
            can4: { status: -1, timestamp: null },
            '4851': { status: -1, timestamp: null },
            '4852': { status: -1, timestamp: null },
            '4853': { status: -1, timestamp: null },
            '4854': { status: -1, timestamp: null },
            di1: { status: -1, timestamp: null },
            di2: { status: -1, timestamp: null },
            di3: { status: -1, timestamp: null }
        };
    },
    
    // 清除测试结果文件（优化：无论成败都返回Promise）
    clearTestResults: async function() {
        try {
            this.log('正在清除工厂测试结果...');
            const response = await fetch('clear_factory_test_results.php', {
                method: 'GET',
                cache: 'no-cache' // 强制不缓存
            });
            if (!response.ok) throw new Error(`HTTP错误：${response.status}`);
            const result = await response.json();
            this.log('清除工厂测试结果成功:', result);
            return result;
        } catch (error) {
            this.error('清除工厂测试结果失败:', error);
            return { code: -1, msg: '清除失败', error: error.message }; // 兜底返回
        }
    },
    
    // 启动监控（核心优化：防重复、立即更新、容错）
    startMonitoring: function() {
        this.log('启动工厂测试监控...');
        
        // 防止重复启动定时器
        if (this.updateTimer) {
            this.stopMonitoring();
        }
        
        // 重置缓存为未知状态
        this.resetStatusCache();
        this.log('状态缓存已重置:', JSON.stringify(this.statusCache));
        
        // 立即更新一次状态（解决首次延迟）
        this.updateStatus().then(() => {
            this.log('首次状态更新完成');
        }).catch(err => {
            this.error('首次状态更新失败:', err);
        });
        
        // 设置定时器（绑定this，避免上下文丢失）
        this.updateTimer = setInterval(() => {
            this.updateStatus().catch(err => {
                this.error('定时状态更新失败:', err);
            });
        }, this.config.updateInterval);
        
        this.log('监控已启动，定时器ID:', this.updateTimer);
    },
    
    // 停止监控
    stopMonitoring: function() {
        if (this.updateTimer) {
            clearInterval(this.updateTimer);
            this.updateTimer = null;
            this.log('监控已停止，定时器已清除');
        }
        this.resetStatusCache();
        this.updateDOM();
    },
    
    // 获取测试结果（修复：Promise重试逻辑，增加调试信息）
    fetchTestResults: function(retryCount = 0) {
        return new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            const apiUrl = this.config.apiUrl;
            const timestamp = new Date().getTime();
            
            this.log(`尝试第${retryCount + 1}次请求API: ${apiUrl}?t=${timestamp}`);
            
            xhr.open('GET', `${apiUrl}?t=${timestamp}`, true);
            xhr.setRequestHeader('Cache-Control', 'no-cache');
            xhr.setRequestHeader('Pragma', 'no-cache');
            xhr.timeout = 1000; // 缩短超时时间
            
            xhr.onload = () => {
                this.log(`请求完成，状态码: ${xhr.status}`);
                this.log(`响应内容: ${xhr.responseText}`);
                
                if (xhr.status >= 200 && xhr.status < 300) {
                    try {
                        const responseData = JSON.parse(xhr.responseText);
                        this.log('解析响应成功:', responseData);
                        
                        // 处理两种可能的数据结构：
                        // 1. 包含data字段的API响应格式 {data: {can1: {...}}}
                        // 2. 直接的测试结果数据格式 {can1: {...}}
                        let testData = {};
                        if (responseData && typeof responseData === 'object') {
                            if (responseData.hasOwnProperty('data') && typeof responseData.data === 'object') {
                                // 格式1：包含data字段的API响应
                                testData = responseData.data;
                            } else {
                                // 格式2：直接的测试结果数据
                                testData = responseData;
                            }
                        }
                        this.log('提取测试数据:', testData);
                        resolve({ status: 'success', data: testData });
                    } catch (e) {
                        this.error('解析响应失败:', e);
                        this.error('响应内容:', xhr.responseText);
                        // 即使解析失败，也尝试返回空数据，避免监控中断
                        resolve({ 
                            status: 'success', 
                            data: {} 
                        });
                    }
                } else {
                    reject(new Error(`请求失败，状态码: ${xhr.status}`));
                }
            };
            
            xhr.onerror = (e) => {
                this.error('网络请求错误:', e);
                reject(new Error('网络请求错误'));
            };
            
            xhr.ontimeout = () => {
                this.error('请求超时');
                reject(new Error('请求超时'));
            };
            
            // 添加加载开始日志
            this.log('发送请求...');
            xhr.send();
        }).catch(error => {
            this.error(`第${retryCount + 1}次请求失败:`, error);
            // 重试逻辑（修复：重试时返回新的Promise）
            if (retryCount < this.config.maxRetries) {
                this.log(`重试第${retryCount + 1}次...`);
                return this.fetchTestResults(retryCount + 1);
            }
            // 最终失败兜底
            this.log('重试次数耗尽，使用兜底数据');
            return Promise.resolve({ 
                status: 'success', 
                data: {} 
            });
        });
    },
    
    // 获取模拟数据
    getMockData: function() {
        this.log('生成模拟测试数据');
        const currentTimestamp = Math.floor(Date.now() / 1000);
        return {
            can1: { value: 1, timestamp: currentTimestamp },
            can2: { value: 1, timestamp: currentTimestamp },
            can3: { value: 0, timestamp: currentTimestamp },
            can4: { value: 0, timestamp: currentTimestamp },
            '4851': { value: 0, timestamp: currentTimestamp },
            '4852': { value: 0, timestamp: currentTimestamp },
            '4853': { value: 0, timestamp: currentTimestamp },
            '4854': { value: 0, timestamp: currentTimestamp },
            di1: { value: 0, timestamp: currentTimestamp },
            di2: { value: 0, timestamp: currentTimestamp },
            di3: { value: 0, timestamp: currentTimestamp }
        };
    },
    
    // 更新状态（异步优化：确保this指向正确）
    updateStatus: async function() {
        this.log('=== 开始更新接口状态 ===');
        try {
            // 修复：确保fetchTestResults的this绑定
            const response = await this.fetchTestResults.call(this);
            const testData = response?.data || {};
            
            // 更新缓存和DOM
            this.updateStatusCache(testData);
            this.updateDOM();
        } catch (error) {
            this.error('获取测试结果失败:', error);
            this.updateDOM(); // 即使失败也更新DOM
        }
        this.log('=== 接口状态更新完成 ===');
    },
    
    // 更新状态缓存（优化：类型校验）
    updateStatusCache: function(newData) {
        this.log('更新状态缓存，新数据:', newData);
        
        if (!newData || typeof newData !== 'object') return;
        
        Object.entries(newData).forEach(([interfaceName, interfaceData]) => {
            if (!this.statusCache.hasOwnProperty(interfaceName)) return;
            
            let status = -1;
            let timestamp = Date.now();
            
            if (typeof interfaceData === 'object' && interfaceData !== null) {
                // 类型校验：避免非数字值
                status = Number.isFinite(Number(interfaceData.value)) ? Number(interfaceData.value) : -1;
                // 时间戳兼容
                if (interfaceData.timestamp) {
                    timestamp = typeof interfaceData.timestamp === 'number' 
                        ? (interfaceData.timestamp.toString().length === 10 
                            ? interfaceData.timestamp * 1000 
                            : interfaceData.timestamp)
                        : (Date.parse(interfaceData.timestamp) || Date.now());
                }
            } else {
                status = Number.isFinite(Number(interfaceData)) ? Number(interfaceData) : -1;
            }
            
            this.statusCache[interfaceName] = { status, timestamp };
            this.log(`接口 ${interfaceName} 状态更新为: ${status}`);
        });
    },
    
    // 更新DOM显示（优化：移除时间戳超时判断，直接根据实际值更新）
    updateDOM: function() {
        this.log('=== 开始更新DOM显示 ===');
        
        Object.entries(this.statusCache).forEach(([interfaceName, { status }]) => {
            const elementId = this.config.interfaceMapping[interfaceName] || `factory_test_${interfaceName}`;
            const element = document.getElementById(elementId);
            
            if (!element) {
                this.error(`未找到DOM元素: ${elementId}`);
                return;
            }
            
            // 直接使用获取到的状态值，不考虑时间戳超时
            let displayStatus = status;
            
            // 重置样式
            element.classList.remove('status-unknown', 'status-success', 'status-error', 'status-updated');
            
            // 设置样式和文本
            switch(displayStatus) {
                case 1:
                    element.classList.add('status-success');
                    element.textContent = '正常';
                    break;
                case 0:
                    element.classList.add('status-error');
                    element.textContent = '异常';
                    break;
                default:
                    element.classList.add('status-unknown');
                    element.textContent = '未知';
            }
            
            // 触发更新动画
            setTimeout(() => {
                element.classList.add('status-updated');
                setTimeout(() => element.classList.remove('status-updated'), 300);
            }, 0);
        });
        
        this.log('=== DOM显示更新完成 ===');
    },
    
    // 开始测试监控（核心：异步容错，finally确保启动）
    startTestMonitoring: function() {
        this.log('开始测试监控流程');
        // 直接启动监控，不清除历史结果
        this.startMonitoring();
    },
    
    // 停止测试监控
    stopTestMonitoring: function() {
        this.log('停止测试监控流程');
        this.stopMonitoring();
        this.clearTestResults().catch(err => this.error('清除测试结果失败:', err));
    }
};