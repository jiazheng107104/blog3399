<?php
/**
 * CipherQuill REST API —— 面向 AI 智能体（nanobot / openclaw 等）的发文接口
 * 鉴权：Authorization: Bearer <API_KEY> 或 X-API-Key: <API_KEY>
 * 入口：/api/?action=ping|categories|list_posts|create_post|update_post|upload
 */
define('BLOG3399', '1.0.0');
require dirname(__DIR__) . '/includes/bootstrap.php';
require INC_PATH . '/frontend.php';
require INC_PATH . '/markdown.php';

header('Content-Type: application/json; charset=utf-8');
// CORS：允许智能体跨域调用
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, X-API-Key, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') { http_response_code(204); exit; }

/* ---------- 解析请求体（兼容 JSON 与表单） ---------- */
function api_input(): array
{
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($ct, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $j = json_decode($raw, true);
        return is_array($j) ? $j : [];
    }
    return $_POST;
}

/* ---------- 鉴权 ---------- */
function api_key_from_request(): string
{
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if ($h && stripos($h, 'Bearer ') === 0) return trim(substr($h, 7));
    if (!empty($_SERVER['HTTP_X_API_KEY'])) return trim($_SERVER['HTTP_X_API_KEY']);
    if (!empty($_GET['api_key'])) return trim((string)$_GET['api_key']);
    return '';
}

function api_auth(): array
{
    $key = api_key_from_request();
    if ($key === '' || strpos($key, '_') === false) {
        json_out(['ok' => false, 'error' => 'unauthorized', 'msg' => '缺少或非法的 API Key'], 401);
    }
    $prefix = substr($key, 0, strpos($key, '_', 4)); // b3k_xxxx
    $row = db_one('SELECT * FROM api_keys WHERE key_prefix = ? AND revoked = 0', [$prefix]);
    if (!$row || !hash_equals($row['key_hash'], hash('sha256', $key))) {
        json_out(['ok' => false, 'error' => 'unauthorized', 'msg' => 'API Key 无效或已删除'], 401);
    }
    db_exec('UPDATE api_keys SET last_used = ? WHERE id = ?', [date('Y-m-d H:i:s'), $row['id']]);
    return $row;
}

/* ---------- 限流（按 IP，防滥用） ---------- */
if (!rate_limit('api', 120, 60)) {
    json_out(['ok' => false, 'error' => 'rate_limited', 'msg' => '请求过于频繁'], 429);
}

$action = $_GET['action'] ?? ($_POST['action'] ?? 'ping');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

/* ping 也要求鉴权，便于智能体验证 Key 是否有效 */
$auth = api_auth();

switch ($action) {

    case 'ping':
        json_out(['ok' => true, 'name' => setting('site_name', 'CipherQuill'), 'version' => BLOG3399, 'key' => $auth['name']]);
        break;

    case 'categories':
        $cats = db_all('SELECT id, name, slug FROM categories ORDER BY sort_order, id');
        json_out(['ok' => true, 'categories' => $cats]);
        break;

    case 'list_posts':
        $rows = db_all('SELECT id, title, slug, status, created_at, views FROM posts ORDER BY created_at DESC LIMIT 50');
        foreach ($rows as &$r) { $r['url'] = url('post/' . $r['slug']); }
        json_out(['ok' => true, 'posts' => $rows]);
        break;

    case 'create_post':
    case 'update_post':
        if ($method !== 'POST') json_out(['ok' => false, 'error' => 'method', 'msg' => '请使用 POST'], 405);
        $in = api_input();

        $title = trim((string)($in['title'] ?? ''));
        if ($action === 'create_post' && $title === '') {
            json_out(['ok' => false, 'error' => 'invalid', 'msg' => 'title 必填'], 422);
        }
        $format  = strtolower((string)($in['format'] ?? 'markdown'));
        $rawBody = (string)($in['content'] ?? '');
        if ($format === 'markdown') $bodyHtml = markdown_to_html($rawBody);
        elseif ($format === 'text') $bodyHtml = '<p>' . nl2br(htmlspecialchars($rawBody, ENT_QUOTES, 'UTF-8')) . '</p>';
        else $bodyHtml = $rawBody; // html
        $clean = sanitize_post_html($bodyHtml);

        $status  = (($in['status'] ?? 'publish') === 'draft') ? 'draft' : 'published';
        $encrypt = !empty($in['encrypted']) ? 1 : 0;
        // 加密文章不保存任何明文摘要，避免经摘要/SEO 泄露
        $excerpt = $encrypt ? '' : (trim((string)($in['excerpt'] ?? '')) ?: excerpt_from_html($clean, 180));
        $excerpt = mb_substr($excerpt, 0, 480, 'UTF-8');

        // 分类：支持 id 或 名称（不存在则创建）
        $catId = null;
        if (!empty($in['category'])) {
            $cat = $in['category'];
            if (is_numeric($cat)) {
                $catId = (int)db_value('SELECT id FROM categories WHERE id=?', [(int)$cat]) ?: null;
            } else {
                $catId = (int)db_value('SELECT id FROM categories WHERE name=?', [(string)$cat]);
                if (!$catId) {
                    $catId = db_insert('INSERT INTO categories (name, slug, sort_order) VALUES (?,?,?)',
                        [(string)$cat, unique_slug(slugify((string)$cat), 'categories', 0),
                         (int)db_value('SELECT COALESCE(MAX(sort_order),0)+1 FROM categories')]);
                }
            }
        }

        $stored = $encrypt ? crypto_encrypt($clean) : $clean;
        $now = date('Y-m-d H:i:s');

        if ($action === 'update_post') {
            $id = (int)($in['id'] ?? 0);
            if (!$id || !db_value('SELECT id FROM posts WHERE id=?', [$id])) {
                json_out(['ok' => false, 'error' => 'not_found', 'msg' => '文章不存在'], 404);
            }
            $slugBase = slugify((string)($in['slug'] ?? '') ?: $title);
            $slug = unique_slug($slugBase ?: ('post-' . $id), 'posts', $id);
            $sets = 'content=?, excerpt=?, status=?, is_encrypted=?, updated_at=?';
            $params = [$stored, $excerpt, $status, $encrypt, $now];
            if ($title !== '') { $sets = 'title=?, ' . $sets . ', slug=?'; array_unshift($params, $title); $params[] = $slug; }
            if ($catId !== null) { $sets .= ', category_id=?'; $params[] = $catId; }
            $params[] = $id;
            db_exec("UPDATE posts SET $sets WHERE id=?", $params);
            json_out(['ok' => true, 'id' => $id, 'url' => url('post/' . $slug)]);
        } else {
            $slug = unique_slug(slugify((string)($in['slug'] ?? '') ?: $title), 'posts', 0);
            $id = db_insert('INSERT INTO posts (title,slug,content,excerpt,category_id,status,is_encrypted,allow_comment,created_at,updated_at)
                             VALUES (?,?,?,?,?,?,?,1,?,?)',
                [$title, $slug, $stored, $excerpt, $catId, $status, $encrypt, $now, $now]);
            json_out(['ok' => true, 'id' => $id, 'url' => url('post/' . $slug), 'status' => $status]);
        }
        break;

    case 'upload':
        if ($method !== 'POST') json_out(['ok' => false, 'error' => 'method'], 405);
        if (empty($_FILES['file'])) json_out(['ok' => false, 'error' => 'no_file', 'msg' => '未收到文件 (field: file)'], 400);
        $f = $_FILES['file'];
        if ($f['error'] !== UPLOAD_ERR_OK) json_out(['ok' => false, 'error' => 'upload', 'msg' => '上传出错'], 400);
        if ($f['size'] > 8 * 1024 * 1024) json_out(['ok' => false, 'error' => 'too_large', 'msg' => '超过 8MB'], 400);
        $info = @getimagesize($f['tmp_name']);
        $map = [IMAGETYPE_JPEG=>'jpg', IMAGETYPE_PNG=>'png', IMAGETYPE_GIF=>'gif', IMAGETYPE_WEBP=>'webp'];
        if ($info === false || !isset($map[$info[2]])) json_out(['ok' => false, 'error' => 'bad_image', 'msg' => '仅支持 JPG/PNG/GIF/WEBP'], 400);
        $sub = date('Y') . '/' . date('m');
        $dir = UPLOAD_PATH . '/' . $sub;
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $name = date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $map[$info[2]];
        if (!@move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) json_out(['ok' => false, 'error' => 'save', 'msg' => '保存失败'], 500);
        @chmod($dir . '/' . $name, 0644);
        $mid = db_insert('INSERT INTO media (filename, stored, mime, size, width, height, created_at) VALUES (?,?,?,?,?,?,?)',
            [mb_substr(preg_replace('/[\x00-\x1F\/\\\\]/','',(string)$f['name']),0,200,'UTF-8'), $sub.'/'.$name, image_type_to_mime_type($info[2]), (int)$f['size'], (int)$info[0], (int)$info[1], date('Y-m-d H:i:s')]);
        json_out(['ok' => true, 'id' => $mid, 'url' => base_url() . 'uploads/' . $sub . '/' . $name]);
        break;

    default:
        json_out(['ok' => false, 'error' => 'unknown_action', 'msg' => '未知 action：' . $action], 400);
}
