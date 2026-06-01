<?php
/**
 * CipherQuill 前台入口 / 路由控制器
 */
define('BLOG3399', '1.0.0');
require __DIR__ . '/includes/bootstrap.php';
require INC_PATH . '/frontend.php';

$route = current_route();
$perPage = max(1, (int)setting('posts_per_page', 9));

/* ============ POST 动作：评论 / 解锁加密博文 ============ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    // 提交评论
    if ($route === 'comment') {
        handle_comment();
        exit;
    }
    // 解锁加密博文
    if ($route === 'unlock') {
        handle_unlock();
        exit;
    }
}

/* ============ 特殊路由：RSS / Sitemap / robots ============ */
if ($route === 'rss' || $route === 'feed') { render_rss(); exit; }
if ($route === 'sitemap.xml' || $route === 'sitemap') { render_sitemap(); exit; }
if ($route === 'robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nAllow: /\nSitemap: " . url('sitemap.xml') . "\n";
    exit;
}

/* ============ 单篇文章 ============ */
if (preg_match('#^post/(.+)$#', $route, $m)) {
    show_post(rawurldecode($m[1]));
    exit;
}

/* ============ 分类 ============ */
if (preg_match('#^category/([^/]+)(?:/page/(\d+))?$#', $route, $m)) {
    show_category(rawurldecode($m[1]), isset($m[2]) ? (int)$m[2] : 1);
    exit;
}

/* ============ 搜索 ============ */
if ($route === 'search') {
    show_search(trim((string)($_GET['q'] ?? '')), max(1, (int)($_GET['page'] ?? 1)));
    exit;
}

/* ============ 首页分页 ============ */
if (preg_match('#^page/(\d+)$#', $route, $m)) {
    show_home((int)$m[1]);
    exit;
}

/* ============ 首页 ============ */
if ($route === '' || $route === 'index.php') {
    show_home(1);
    exit;
}

/* ============ 404 ============ */
not_found();


/* ====================================================================== *
 *  控制器函数
 * ====================================================================== */

function show_home(int $page): void
{
    global $perPage;
    $page = max(1, $page);
    $offset = ($page - 1) * $perPage;
    $total = (int)db_value('SELECT COUNT(*) FROM posts WHERE status="published"');
    $posts = db_all(
        'SELECT p.*, c.name AS cat_name, c.slug AS cat_slug
         FROM posts p LEFT JOIN categories c ON c.id=p.category_id
         WHERE p.status="published"
         ORDER BY p.is_pinned DESC, p.created_at DESC
         LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset,
        []
    );
    $GLOBALS['meta_title'] = setting('site_name', 'CipherQuill') . ' - ' . setting('site_subtitle', '');
    $GLOBALS['meta_desc']  = setting('site_description', '');
    render_front('list', [
        'context'    => 'home',
        'posts'      => $posts,
        'page'       => $page,
        'total'      => $total,
        'perPage'    => $perPage,
        'page_title' => '',
        'pagination' => paginate($page, $perPage, $total, fn($p) => $p <= 1 ? url('') : url('page/' . $p)),
    ]);
}

function show_category(string $slug, int $page): void
{
    global $perPage;
    $cat = db_one('SELECT * FROM categories WHERE slug = ?', [$slug]);
    if (!$cat) { not_found(); return; }
    $page = max(1, $page);
    $offset = ($page - 1) * $perPage;
    $total = (int)db_value('SELECT COUNT(*) FROM posts WHERE status="published" AND category_id=?', [$cat['id']]);
    $posts = db_all(
        'SELECT p.*, c.name AS cat_name, c.slug AS cat_slug
         FROM posts p LEFT JOIN categories c ON c.id=p.category_id
         WHERE p.status="published" AND p.category_id=?
         ORDER BY p.is_pinned DESC, p.created_at DESC
         LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset,
        [$cat['id']]
    );
    $GLOBALS['meta_title'] = $cat['name'] . ' - ' . setting('site_name', 'CipherQuill');
    $GLOBALS['meta_desc']  = '分类：' . $cat['name'];
    render_front('list', [
        'context'     => 'category',
        'posts'       => $posts,
        'page'        => $page,
        'total'       => $total,
        'perPage'     => $perPage,
        'current_cat' => $cat,
        'page_title'  => $cat['name'],
        'pagination'  => paginate($page, $perPage, $total, fn($p) => url('category/' . $cat['slug'] . ($p > 1 ? '/page/' . $p : ''))),
    ]);
}

function show_search(string $q, int $page): void
{
    global $perPage;
    $posts = []; $total = 0;
    if ($q !== '') {
        $like = '%' . $q . '%';
        $offset = ($page - 1) * $perPage;
        $total = (int)db_value(
            'SELECT COUNT(*) FROM posts WHERE status="published" AND (title LIKE ? OR excerpt LIKE ?)',
            [$like, $like]
        );
        $posts = db_all(
            'SELECT p.*, c.name AS cat_name, c.slug AS cat_slug
             FROM posts p LEFT JOIN categories c ON c.id=p.category_id
             WHERE p.status="published" AND (p.title LIKE ? OR p.excerpt LIKE ?)
             ORDER BY p.created_at DESC LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset,
            [$like, $like]
        );
    }
    $GLOBALS['meta_title'] = '搜索：' . $q . ' - ' . setting('site_name', 'CipherQuill');
    $GLOBALS['meta_desc']  = '搜索结果';
    render_front('list', [
        'context'    => 'search',
        'posts'      => $posts,
        'page'       => $page,
        'total'      => $total,
        'perPage'    => $perPage,
        'search_q'   => $q,
        'page_title' => '搜索：' . $q,
        'pagination' => paginate($page, $perPage, $total, fn($p) => url('search', ['q' => $q, 'page' => $p])),
    ]);
}

function show_post(string $slug): void
{
    $post = db_one(
        'SELECT p.*, c.name AS cat_name, c.slug AS cat_slug
         FROM posts p LEFT JOIN categories c ON c.id=p.category_id
         WHERE p.slug = ? AND p.status="published"',
        [$slug]
    );
    if (!$post) { not_found(); return; }

    // 浏览量 +1（简单，不做去重以保持轻量）
    db_exec('UPDATE posts SET views = views + 1 WHERE id = ?', [$post['id']]);
    $post['views']++;

    $locked = false;
    $plain  = $post['content'];
    if ((int)$post['is_encrypted'] === 1) {
        if (post_unlocked()) {
            $plain = crypto_decrypt($post['content']);
        } else {
            $locked = true;
            $plain = '';
        }
    }
    $post['rendered'] = $plain;

    $GLOBALS['meta_title'] = $post['title'] . ' - ' . setting('site_name', 'CipherQuill');
    // 加密文章不泄露任何正文/摘要到 SEO 元信息
    $GLOBALS['meta_desc']  = (int)$post['is_encrypted'] === 1
        ? '该文章已加密，需输入访问密码后阅读。'
        : ($post['excerpt'] ?: excerpt_from_html($plain, 150));
    $GLOBALS['canonical']  = post_url($post);

    render_front('post', ['post' => $post, 'locked' => $locked]);
}

function handle_comment(): void
{
    if ((int)setting('comments_enabled', 1) !== 1) {
        flash_set('评论功能已关闭', 'err'); back();
    }
    // 蜜罐反垃圾
    if (!empty($_POST['hp_website'])) { back(); }
    if (!rate_limit('comment', 5, 120)) {
        flash_set('评论过于频繁，请稍后再试', 'err'); back();
    }
    $postId = (int)($_POST['post_id'] ?? 0);
    $post = db_one('SELECT id, allow_comment, slug FROM posts WHERE id=? AND status="published"', [$postId]);
    if (!$post || (int)$post['allow_comment'] !== 1) { flash_set('无法评论该文章', 'err'); back(); }

    $nickname = sanitize_comment((string)($_POST['nickname'] ?? ''));
    $website  = trim((string)($_POST['website'] ?? ''));
    $content  = sanitize_comment((string)($_POST['content'] ?? ''));
    $nickname = mb_substr($nickname, 0, 32, 'UTF-8');
    if ($website !== '' && !preg_match('#^https?://[^\s]+$#i', $website)) $website = '';
    if ($nickname === '' || $content === '') { flash_set('昵称和内容不能为空', 'err'); back(); }

    $status = (int)setting('comment_review', 0) === 1 ? 'pending' : 'approved';
    db_insert(
        'INSERT INTO comments (post_id, nickname, website, content, ip, ua, status, created_at)
         VALUES (?,?,?,?,?,?,?,?)',
        [$postId, $nickname, $website, $content, client_ip(),
         mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255), $status, date('Y-m-d H:i:s')]
    );
    flash_set($status === 'pending' ? '评论已提交，待审核' : '评论成功', 'ok');
    redirect(url('post/' . $post['slug']) . '#comments');
}

function handle_unlock(): void
{
    if (!rate_limit('unlock', 6, 300)) {
        flash_set('尝试次数过多，请 5 分钟后再试', 'err');
        back();
    }
    $slug = (string)($_POST['slug'] ?? '');
    $pwd  = (string)($_POST['password'] ?? '');
    $hash = (string)setting('encrypted_password_hash', '');
    if ($hash !== '' && password_verify($pwd, $hash)) {
        $_SESSION['post_unlocked'] = true;
        rate_reset('unlock');
        flash_set('解锁成功', 'ok');
    } else {
        flash_set('访问密码错误', 'err');
    }
    redirect(url('post/' . $slug));
}

function back(): void
{
    $ref = $_SERVER['HTTP_REFERER'] ?? url('');
    redirect($ref);
}

function not_found(): void
{
    http_response_code(404);
    $GLOBALS['meta_title'] = '404 页面不存在 - ' . setting('site_name', 'CipherQuill');
    render_front('list', [
        'context' => 'notfound', 'posts' => [], 'page' => 1, 'total' => 0,
        'perPage' => 1, 'page_title' => '404 页面不存在', 'pagination' => '',
    ]);
}

function render_rss(): void
{
    $posts = db_all('SELECT title, slug, excerpt, created_at FROM posts WHERE status="published" AND is_encrypted=0 ORDER BY created_at DESC LIMIT 20');
    header('Content-Type: application/rss+xml; charset=utf-8');
    $site = setting('site_name', 'CipherQuill');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<rss version="2.0"><channel>';
    echo '<title>' . e($site) . '</title><link>' . e(base_url()) . '</link>';
    echo '<description>' . e(setting('site_description', '')) . '</description>';
    foreach ($posts as $p) {
        echo '<item><title>' . e($p['title']) . '</title>';
        echo '<link>' . e(url('post/' . $p['slug'])) . '</link>';
        echo '<description>' . e($p['excerpt']) . '</description>';
        echo '<pubDate>' . e(date(DATE_RSS, strtotime($p['created_at']))) . '</pubDate>';
        echo '<guid>' . e(url('post/' . $p['slug'])) . '</guid></item>';
    }
    echo '</channel></rss>';
}

function render_sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    echo '<url><loc>' . e(base_url()) . '</loc><changefreq>daily</changefreq><priority>1.0</priority></url>';
    foreach (get_categories() as $c) {
        echo '<url><loc>' . e(url('category/' . $c['slug'])) . '</loc><changefreq>daily</changefreq></url>';
    }
    foreach (db_all('SELECT slug, updated_at FROM posts WHERE status="published" ORDER BY created_at DESC LIMIT 1000') as $p) {
        echo '<url><loc>' . e(url('post/' . $p['slug'])) . '</loc><lastmod>' . e(date('Y-m-d', strtotime($p['updated_at']))) . '</lastmod></url>';
    }
    echo '</urlset>';
}
