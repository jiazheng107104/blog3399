<?php
/**
 * CipherQuill - 轻量加密博客程序
 * bootstrap.php  应用引导文件：加载配置、数据库、函数库，启动安全会话
 */

if (!defined('BLOG3399')) {
    define('BLOG3399', '1.0.0');
}

// 关闭对外错误显示（生产环境，防止信息泄露），仅写日志
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

define('ROOT_PATH', dirname(__DIR__));
define('INC_PATH', ROOT_PATH . '/includes');
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('THEME_PATH', ROOT_PATH . '/themes');
define('CONFIG_FILE', INC_PATH . '/config.php');

require INC_PATH . '/functions.php';

// 是否已安装
$GLOBALS['CONFIG'] = null;
if (is_file(CONFIG_FILE)) {
    $cfg = require CONFIG_FILE;
    if (is_array($cfg) && !empty($cfg['installed'])) {
        $GLOBALS['CONFIG'] = $cfg;
    }
}

// 未安装则跳转安装向导（安装目录内部脚本除外）
if ($GLOBALS['CONFIG'] === null) {
    if (!defined('SKIP_INSTALL_CHECK')) {
        $base = base_url();
        header('Location: ' . $base . 'install/');
        exit;
    }
    return; // 安装向导自行处理
}

// 安全 HTTP 头
send_security_headers();

// 安全会话
start_secure_session();

// 数据库连接
require INC_PATH . '/db.php';
$GLOBALS['DB'] = db_connect($GLOBALS['CONFIG']);

// 载入站点设置缓存
load_settings();
