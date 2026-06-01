<?php
/**
 * 数据库连接层 - 使用 PDO + 预处理语句（彻底防止 SQL 注入）
 */
if (!defined('BLOG3399')) { http_response_code(403); exit('Forbidden'); }

function db_connect(array $cfg): PDO
{
    $host    = $cfg['db_host'] ?? '127.0.0.1';
    $port    = $cfg['db_port'] ?? '3306';
    $name    = $cfg['db_name'] ?? '';
    $user    = $cfg['db_user'] ?? '';
    $pass    = $cfg['db_pass'] ?? '';
    $charset = $cfg['db_charset'] ?? 'utf8mb4';

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false, // 真正的预处理
        PDO::ATTR_PERSISTENT         => false,
    ];

    try {
        return new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        error_log('DB connect failed: ' . $e->getMessage());
        http_response_code(500);
        exit('数据库连接失败，请检查配置。');
    }
}

/** 查询多行 */
function db_all(string $sql, array $params = []): array
{
    $stmt = $GLOBALS['DB']->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** 查询单行 */
function db_one(string $sql, array $params = [])
{
    $stmt = $GLOBALS['DB']->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

/** 查询单值 */
function db_value(string $sql, array $params = [])
{
    $stmt = $GLOBALS['DB']->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

/** 执行写入，返回受影响行数 */
function db_exec(string $sql, array $params = []): int
{
    $stmt = $GLOBALS['DB']->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

/** 插入并返回自增 ID */
function db_insert(string $sql, array $params = []): int
{
    $stmt = $GLOBALS['DB']->prepare($sql);
    $stmt->execute($params);
    return (int)$GLOBALS['DB']->lastInsertId();
}
