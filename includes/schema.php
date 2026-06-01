<?php
/**
 * 数据库表结构定义（安装时执行）
 */
if (!defined('BLOG3399')) { http_response_code(403); exit('Forbidden'); }

function schema_statements(): array
{
    return [
        // 设置表
        "CREATE TABLE IF NOT EXISTS settings (
            skey   VARCHAR(64) NOT NULL PRIMARY KEY,
            svalue MEDIUMTEXT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 管理员
        "CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(64) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL,
            last_login DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 分类
        "CREATE TABLE IF NOT EXISTS categories (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(80) NOT NULL,
            slug VARCHAR(120) NOT NULL UNIQUE,
            sort_order INT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 文章
        "CREATE TABLE IF NOT EXISTS posts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            slug VARCHAR(190) NOT NULL UNIQUE,
            content MEDIUMTEXT NULL,
            excerpt VARCHAR(500) NULL,
            cover VARCHAR(255) NULL,
            category_id INT UNSIGNED NULL,
            status ENUM('draft','published') NOT NULL DEFAULT 'draft',
            is_encrypted TINYINT(1) NOT NULL DEFAULT 0,
            is_pinned TINYINT(1) NOT NULL DEFAULT 0,
            allow_comment TINYINT(1) NOT NULL DEFAULT 1,
            views INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            INDEX idx_status_created (status, created_at),
            INDEX idx_category (category_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 媒体库
        "CREATE TABLE IF NOT EXISTS media (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            filename VARCHAR(255) NOT NULL,
            stored VARCHAR(255) NOT NULL,
            mime VARCHAR(80) NOT NULL,
            size INT UNSIGNED NOT NULL DEFAULT 0,
            width INT UNSIGNED NULL,
            height INT UNSIGNED NULL,
            created_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // 评论
        "CREATE TABLE IF NOT EXISTS comments (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            post_id INT UNSIGNED NOT NULL,
            nickname VARCHAR(64) NOT NULL,
            website VARCHAR(255) NULL,
            content VARCHAR(1000) NOT NULL,
            ip VARCHAR(45) NULL,
            ua VARCHAR(255) NULL,
            status ENUM('approved','pending','spam') NOT NULL DEFAULT 'approved',
            created_at DATETIME NOT NULL,
            INDEX idx_post (post_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // API 密钥（仅存哈希）
        "CREATE TABLE IF NOT EXISTS api_keys (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(80) NOT NULL,
            key_prefix VARCHAR(16) NOT NULL,
            key_hash VARCHAR(255) NOT NULL,
            scopes VARCHAR(255) NOT NULL DEFAULT 'posts:write',
            created_at DATETIME NOT NULL,
            last_used DATETIME NULL,
            revoked TINYINT(1) NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];
}
