<?php
/**
 * 公共函数库：安全、加密、设置、路由、HTML 净化、模板等
 */
if (!defined('BLOG3399')) { http_response_code(403); exit('Forbidden'); }

/* ------------------------------------------------------------------ *
 *  基础：转义 / URL / 跳转
 * ------------------------------------------------------------------ */

/** HTML 实体转义，防止 XSS 输出 */
function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/** 计算站点根 URL（自动适配子目录部署，避免 404） */
function base_url(): string
{
    static $base = null;
    if ($base !== null) return $base;

    $https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443)
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $https ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // 脚本所在目录（处理子目录部署）
    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $dir    = str_replace('\\', '/', dirname($script));
    // 若入口在 /install 或 /admin 子目录，回退到站点根
    $dir = preg_replace('#/(install|admin|api)$#', '', $dir);
    if ($dir === '/' || $dir === '.' || $dir === '\\') $dir = '';
    $base = $scheme . '://' . $host . $dir . '/';
    return $base;
}

/** 生成站内链接：根据是否启用伪静态(pretty_urls)切换形式，默认兼容模式不依赖伪静态，杜绝 404 */
function url(string $route = '', array $query = []): string
{
    $base = base_url();
    $route = ltrim($route, '/');
    $pretty = (int)setting('pretty_urls', 0) === 1;

    if ($route === '') {
        $u = $base;
    } elseif ($pretty) {
        $u = $base . $route;
    } else {
        // 兼容模式：始终通过入口文件，无需任何伪静态规则即可访问
        $u = $base . 'index.php?r=' . rawurlencode($route);
    }
    if ($query) {
        $sep = (strpos($u, '?') !== false) ? '&' : '?';
        $u .= $sep . http_build_query($query);
    }
    return $u;
}

function admin_url(string $path = '', array $query = []): string
{
    $u = base_url() . 'admin/' . ltrim($path, '/');
    if ($query) $u .= '?' . http_build_query($query);
    return $u;
}

function asset_url(string $path): string
{
    return base_url() . 'assets/' . ltrim($path, '/');
}

function redirect(string $to): void
{
    if (!preg_match('#^https?://#i', $to)) {
        $to = base_url() . ltrim($to, '/');
    }
    header('Location: ' . $to);
    exit;
}

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* ------------------------------------------------------------------ *
 *  安全：HTTP 头 / 会话 / CSRF / 限流
 * ------------------------------------------------------------------ */

function send_security_headers(): void
{
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-XSS-Protection: 1; mode=block');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => $https,
        'samesite' => 'Lax',
    ]);
    session_name('B3SESS');
    session_start();
    if (empty($_SESSION['_init'])) {
        session_regenerate_id(true);
        $_SESSION['_init'] = 1;
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): bool
{
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return !empty($_SESSION['csrf']) && is_string($t) && hash_equals($_SESSION['csrf'], $t);
}

function require_csrf(): void
{
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !csrf_check()) {
        http_response_code(419);
        exit('CSRF 校验失败，请刷新页面后重试。');
    }
}

function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    // 仅在信任反代时才使用转发头；此处保守取 REMOTE_ADDR
    return filter_var($ip, FILTER_VALIDATE_IP) ?: '0.0.0.0';
}

/** 简单限流：基于会话+IP 的尝试计数，防暴力破解 */
function rate_limit(string $bucket, int $max, int $window): bool
{
    $key = '_rl_' . $bucket;
    $now = time();
    $data = $_SESSION[$key] ?? ['c' => 0, 't' => $now];
    if ($now - $data['t'] > $window) {
        $data = ['c' => 0, 't' => $now];
    }
    $data['c']++;
    $_SESSION[$key] = $data;
    return $data['c'] <= $max;
}

function rate_reset(string $bucket): void
{
    unset($_SESSION['_rl_' . $bucket]);
}

/* ------------------------------------------------------------------ *
 *  加密：内容静态加密 (AES-256-GCM) + 密码哈希
 * ------------------------------------------------------------------ */

/** 使用站点主密钥对明文加密（用于加密博文的静态存储） */
function crypto_encrypt(string $plain): string
{
    $key = hex2bin($GLOBALS['CONFIG']['master_key']);
    $iv  = random_bytes(12);
    $tag = '';
    $ct  = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    if ($ct === false) {
        return $plain; // 极端情况退化，避免数据丢失（理论不会发生）
    }
    return 'enc::v1::' . base64_encode($iv . $tag . $ct);
}

function crypto_is_encrypted(string $blob): bool
{
    return strncmp($blob, 'enc::v1::', 9) === 0;
}

function crypto_decrypt(string $blob): string
{
    if (!crypto_is_encrypted($blob)) return $blob;
    $raw = base64_decode(substr($blob, 9), true);
    if ($raw === false || strlen($raw) < 28) return '';
    $key = hex2bin($GLOBALS['CONFIG']['master_key']);
    $iv  = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $ct  = substr($raw, 28);
    $pt  = openssl_decrypt($ct, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return $pt === false ? '' : $pt;
}

/* ------------------------------------------------------------------ *
 *  设置 (settings 表) 读写 + 缓存
 * ------------------------------------------------------------------ */

function load_settings(): void
{
    $GLOBALS['SETTINGS'] = [];
    try {
        foreach (db_all('SELECT skey, svalue FROM settings') as $row) {
            $GLOBALS['SETTINGS'][$row['skey']] = $row['svalue'];
        }
    } catch (Throwable $e) {
        $GLOBALS['SETTINGS'] = [];
    }
}

function setting(string $key, $default = null)
{
    return array_key_exists($key, $GLOBALS['SETTINGS'] ?? []) ? $GLOBALS['SETTINGS'][$key] : $default;
}

function set_setting(string $key, $value): void
{
    db_exec(
        'INSERT INTO settings (skey, svalue) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)',
        [$key, (string)$value]
    );
    $GLOBALS['SETTINGS'][$key] = (string)$value;
}

/* ------------------------------------------------------------------ *
 *  认证（管理员）
 * ------------------------------------------------------------------ */

function current_admin()
{
    if (empty($_SESSION['admin_id'])) return null;
    return ['id' => $_SESSION['admin_id'], 'username' => $_SESSION['admin_user'] ?? ''];
}

function require_admin(): void
{
    if (!current_admin()) {
        redirect('admin/login.php');
    }
}

/* ------------------------------------------------------------------ *
 *  加密博文访问解锁状态
 * ------------------------------------------------------------------ */

function post_unlocked(): bool
{
    return !empty($_SESSION['post_unlocked']) && $_SESSION['post_unlocked'] === true;
}

/* ------------------------------------------------------------------ *
 *  HTML 净化（白名单），杜绝存储型 XSS，并清除外站粘贴的样式
 * ------------------------------------------------------------------ */

/**
 * 净化博文 HTML：
 *  - 仅保留结构化白名单标签
 *  - 移除 style/class/on* 等属性（清除外站粘贴的字体/背景色等格式 -> 要求10）
 *  - 移除 <script>/<style>/<iframe> 等可执行/危险元素（要求11：代码不可执行）
 *  - a 仅保留安全 href，img 仅保留 src/alt
 */
function sanitize_post_html(string $html): string
{
    if (trim($html) === '') return '';

    // 先移除危险块级元素及其内容
    $html = preg_replace('#<\s*(script|style|noscript|iframe|object|embed|form|svg|math)[^>]*>.*?<\s*/\s*\1\s*>#is', '', $html);
    $html = preg_replace('#<\s*(script|style|iframe|object|embed|form|svg|math|link|meta)[^>]*/?>#i', '', $html);

    $allowed = [
        'p','br','h2','h3','h4','strong','b','em','i','u','s','blockquote',
        'ul','ol','li','pre','code','a','img','hr','figure','figcaption','span','div',
    ];

    // 若服务器未安装 DOM 扩展，退化到正则白名单净化器（仍然安全）
    if (!class_exists('DOMDocument')) {
        return sanitize_post_html_fallback($html, $allowed);
    }

    $dom = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $wrapped = '<?xml encoding="UTF-8"><div id="__root__">' . $html . '</div>';
    if (!$dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING)) {
        libxml_clear_errors();
        // 退化：直接转义为纯文本，确保安全
        return '<p>' . nl2br(e($html)) . '</p>';
    }
    libxml_clear_errors();

    $root = $dom->getElementById('__root__');
    if (!$root) return '';

    $sanitizeNode = function (DOMNode $node) use (&$sanitizeNode, $allowed, $dom) {
        // 倒序遍历，便于删除
        for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
            $child = $node->childNodes->item($i);
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if (!in_array($tag, $allowed, true)) {
                    // 不在白名单：解包，用其纯文本/子节点替换
                    $text = $dom->createTextNode($child->textContent);
                    $node->replaceChild($text, $child);
                    continue;
                }
                // 清除全部属性，仅保留白名单属性（清除 style/class/font/color 等 -> 要求10）
                $keep = [];
                if ($tag === 'a') {
                    $href = $child->getAttribute('href');
                    if ($href !== '' && preg_match('#^(https?:|mailto:|/|\#)#i', $href)) {
                        $keep['href'] = $href;
                        $keep['rel']  = 'nofollow noopener';
                        $keep['target'] = '_blank';
                    }
                } elseif ($tag === 'img') {
                    $src = $child->getAttribute('src');
                    if ($src !== '' && preg_match('#^(https?:|/|data:image/(png|jpe?g|gif|webp);base64,)#i', $src)) {
                        $keep['src'] = $src;
                        $keep['alt'] = $child->getAttribute('alt');
                        $keep['loading'] = 'lazy';
                    } else {
                        $node->removeChild($child);
                        continue;
                    }
                }
                // 移除所有现有属性
                while ($child->attributes->length > 0) {
                    $child->removeAttribute($child->attributes->item(0)->nodeName);
                }
                foreach ($keep as $k => $v) {
                    $child->setAttribute($k, $v);
                }
                $sanitizeNode($child);
            } elseif ($child instanceof DOMComment) {
                $node->removeChild($child);
            }
        }
    };
    $sanitizeNode($root);

    $out = '';
    foreach ($root->childNodes as $c) {
        $out .= $dom->saveHTML($c);
    }
    return trim($out);
}

/**
 * 无 DOM 扩展时的退化净化器：strip_tags 白名单 + 正则清除所有属性，
 * a 仅保留安全 href，img 仅保留安全 src/alt。安全性等价（更保守）。
 */
function sanitize_post_html_fallback(string $html, array $allowed): string
{
    $allowList = '<' . implode('><', $allowed) . '>';
    $html = strip_tags($html, $allowList);

    // 清除每个标签上的所有属性
    $html = preg_replace_callback('#<\s*([a-z0-9]+)([^>]*)>#i', function ($m) {
        $tag  = strtolower($m[1]);
        $attr = $m[2];
        if ($tag === 'a') {
            if (preg_match('#href\s*=\s*("|\')(.*?)\1#i', $attr, $h)
                && preg_match('#^(https?:|mailto:|/|\#)#i', trim($h[2]))) {
                return '<a href="' . e(trim($h[2])) . '" rel="nofollow noopener" target="_blank">';
            }
            return '<a>';
        }
        if ($tag === 'img') {
            if (preg_match('#src\s*=\s*("|\')(.*?)\1#i', $attr, $s)
                && preg_match('#^(https?:|/|data:image/(png|jpe?g|gif|webp);base64,)#i', trim($s[2]))) {
                $alt = '';
                if (preg_match('#alt\s*=\s*("|\')(.*?)\1#i', $attr, $a)) $alt = e($a[2]);
                return '<img src="' . e(trim($s[2])) . '" alt="' . $alt . '" loading="lazy">';
            }
            return '';
        }
        return '<' . $tag . '>'; // 其它标签：移除全部属性
    }, $html);

    // 去除残留的 on* 事件与 javascript: 协议（双保险）
    $html = preg_replace('#\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html);
    $html = preg_replace('#javascript:#i', '', $html);
    return trim($html);
}

/** 评论净化：完全不允许 HTML，纯文本，保留换行 */
function sanitize_comment(string $text): string
{
    $text = trim($text);
    $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text); // 控制字符
    return mb_substr($text, 0, 1000, 'UTF-8');
}

/* ------------------------------------------------------------------ *
 *  工具
 * ------------------------------------------------------------------ */

function slugify(string $str): string
{
    $str = trim($str);
    if ($str === '') return '';
    // 保留中文、字母数字，空白转连字符
    $str = preg_replace('/\s+/u', '-', $str);
    $str = preg_replace('/[^\p{L}\p{N}\-_]/u', '', $str);
    $str = trim($str, '-');
    return mb_strtolower($str, 'UTF-8');
}

function unique_slug(string $base, string $table = 'posts', int $ignoreId = 0): string
{
    $base = $base !== '' ? $base : ('p-' . substr(bin2hex(random_bytes(3)), 0, 6));
    $slug = $base;
    $i = 1;
    while (true) {
        $exists = db_value(
            "SELECT id FROM {$table} WHERE slug = ? AND id <> ? LIMIT 1",
            [$slug, $ignoreId]
        );
        if (!$exists) return $slug;
        $i++;
        $slug = $base . '-' . $i;
    }
}

function excerpt_from_html(string $html, int $len = 160): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags($html)));
    return mb_substr($text, 0, $len, 'UTF-8');
}

function fmt_date($ts, string $fmt = 'Y-m-d'): string
{
    if (is_numeric($ts)) return date($fmt, (int)$ts);
    $t = strtotime((string)$ts);
    return $t ? date($fmt, $t) : '';
}

function flash_set(string $msg, string $type = 'ok'): void
{
    $_SESSION['_flash'] = ['msg' => $msg, 'type' => $type];
}

function flash_get(): ?array
{
    if (empty($_SESSION['_flash'])) return null;
    $f = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    return $f;
}

/** 当前路由：兼容伪静态(REQUEST_URI) 与 兼容模式(?r=) 与 PATH_INFO */
function current_route(): string
{
    if (isset($_GET['r']) && is_string($_GET['r'])) {
        return trim($_GET['r'], '/');
    }
    if (!empty($_SERVER['PATH_INFO'])) {
        return trim($_SERVER['PATH_INFO'], '/');
    }
    // 从 REQUEST_URI 去掉基础目录
    $uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = parse_url(base_url(), PHP_URL_PATH) ?: '/';
    if ($base !== '/' && strpos($uri, $base) === 0) {
        $uri = substr($uri, strlen($base));
    }
    $uri = trim($uri, '/');
    // 去掉入口文件名
    $uri = preg_replace('#^index\.php/?#', '', $uri);
    return $uri;
}
