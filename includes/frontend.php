<?php
/**
 * 前台渲染辅助函数：主题加载、链接、广告位、通知、统计、评论、分页、SEO
 */
if (!defined('BLOG3399')) { http_response_code(403); exit('Forbidden'); }

function active_theme(): string
{
    $t = (string)setting('active_theme', 'starter');
    $t = preg_replace('/[^a-z0-9_\-]/i', '', $t);
    if (!is_dir(THEME_PATH . '/' . $t)) $t = 'starter';
    return $t;
}

function theme_dir(): string { return THEME_PATH . '/' . active_theme(); }

function theme_style_url(): string
{
    return base_url() . 'themes/' . active_theme() . '/style.css?v=' . BLOG3399;
}

function post_url(array $post): string { return url('post/' . $post['slug']); }
function category_url(array $cat): string { return url('category/' . $cat['slug']); }

function get_categories(): array
{
    static $cats = null;
    if ($cats === null) {
        $cats = db_all('SELECT c.*, (SELECT COUNT(*) FROM posts p WHERE p.category_id=c.id AND p.status="published") AS cnt
                        FROM categories c ORDER BY c.sort_order, c.id');
    }
    return $cats;
}

/* ----------------- SEO 头部 ----------------- */
function seo_tags(): string
{
    $title = $GLOBALS['meta_title'] ?? setting('site_name', 'CipherQuill');
    $desc  = $GLOBALS['meta_desc'] ?? setting('site_description', '');
    $canon = $GLOBALS['canonical'] ?? (base_url() . ltrim(current_route(), '/'));
    $site  = setting('site_name', 'CipherQuill');
    $out  = '<title>' . e($title) . '</title>' . "\n";
    $out .= '<meta name="description" content="' . e($desc) . '">' . "\n";
    $out .= '<link rel="canonical" href="' . e($canon) . '">' . "\n";
    $out .= '<meta property="og:type" content="article">' . "\n";
    $out .= '<meta property="og:title" content="' . e($title) . '">' . "\n";
    $out .= '<meta property="og:description" content="' . e($desc) . '">' . "\n";
    $out .= '<meta property="og:site_name" content="' . e($site) . '">' . "\n";
    $out .= '<meta property="og:url" content="' . e($canon) . '">' . "\n";
    $out .= '<meta name="twitter:card" content="summary">' . "\n";
    $out .= '<link rel="alternate" type="application/rss+xml" title="' . e($site) . '" href="' . e(url('rss')) . '">' . "\n";
    return $out;
}

/* ----------------- 第三方统计代码 ----------------- */
function analytics_code(): string
{
    // 统计代码由管理员设置，仅管理员可信来源，原样输出
    return (string)setting('analytics_code', '');
}

/* ----------------- 全站通知弹窗（仅链接文字，要求12） ----------------- */
function notify_html(): string
{
    if ((int)setting('notify_enabled', 0) !== 1) return '';
    $text = trim((string)setting('notify_text', ''));
    if ($text === '') return '';
    $u = trim((string)setting('notify_url', ''));
    $inner = e($text);
    if ($u !== '' && preg_match('#^https?://#i', $u)) {
        $inner = '<a href="' . e($u) . '" target="_blank" rel="noopener nofollow">' . e($text) . '</a>';
    }
    return '<div id="b3-notify" class="b3-notify" role="dialog" aria-label="通知">
        <span class="b3-notify-text">' . $inner . '</span>
        <button type="button" class="b3-notify-close" aria-label="关闭" onclick="b3CloseNotify()">×</button>
    </div>';
}

/* ----------------- 广告位（要求13） ----------------- */
function ad_slot(int $n): string
{
    $code = (string)setting('ad_slot' . $n, '');
    if (trim($code) === '') return '';
    // 广告代码由管理员设置（可信），包裹容器输出
    return '<div class="b3-ad b3-ad-' . $n . '">' . $code . '</div>';
}

/* ----------------- 分页 ----------------- */
function paginate(int $page, int $perPage, int $total, callable $linkFn): string
{
    $pages = (int)ceil($total / max(1, $perPage));
    if ($pages <= 1) return '';
    $out = '<nav class="b3-pagination" aria-label="分页">';
    if ($page > 1) $out .= '<a class="pg" href="' . e($linkFn($page - 1)) . '">上一页</a>';
    $start = max(1, $page - 2);
    $end   = min($pages, $page + 2);
    if ($start > 1) $out .= '<a class="pg" href="' . e($linkFn(1)) . '">1</a><span class="pg-dots">…</span>';
    for ($i = $start; $i <= $end; $i++) {
        $cls = $i === $page ? 'pg cur' : 'pg';
        $out .= '<a class="' . $cls . '" href="' . e($linkFn($i)) . '">' . $i . '</a>';
    }
    if ($end < $pages) $out .= '<span class="pg-dots">…</span><a class="pg" href="' . e($linkFn($pages)) . '">' . $pages . '</a>';
    if ($page < $pages) $out .= '<a class="pg" href="' . e($linkFn($page + 1)) . '">下一页</a>';
    $out .= '</nav>';
    return $out;
}

/* ----------------- 评论区（要求 必须满足3） ----------------- */
function render_comments(array $post): string
{
    if ((int)setting('comments_enabled', 1) !== 1 || (int)$post['allow_comment'] !== 1) {
        return '<div class="b3-comments"><p class="b3-cc-off">评论功能已关闭。</p></div>';
    }
    $comments = db_all(
        'SELECT nickname, website, content, created_at FROM comments
         WHERE post_id = ? AND status = "approved" ORDER BY created_at DESC LIMIT 200',
        [$post['id']]
    );
    $list = '';
    foreach ($comments as $c) {
        $name = e($c['nickname']);
        if (!empty($c['website']) && preg_match('#^https?://#i', $c['website'])) {
            $name = '<a href="' . e($c['website']) . '" target="_blank" rel="nofollow noopener">' . e($c['nickname']) . '</a>';
        }
        // 评论内容：转义后保留换行，杜绝代码执行
        $body = nl2br(e($c['content']));
        $list .= '<li class="b3-comment"><div class="b3-c-head"><span class="b3-c-name">' . $name . '</span>'
            . '<span class="b3-c-date">' . e(fmt_date($c['created_at'], 'Y-m-d H:i')) . '</span></div>'
            . '<div class="b3-c-body">' . $body . '</div></li>';
    }
    if ($list === '') $list = '<li class="b3-c-empty">暂无评论，快来抢沙发~</li>';

    $review = (int)setting('comment_review', 0) === 1 ? '<p class="b3-c-note">评论提交后需审核通过才会显示。</p>' : '';

    return '<div class="b3-comments" id="comments">
        <h3 class="b3-c-title">评论 (' . count($comments) . ')</h3>
        <form class="b3-c-form" method="post" action="' . e(url('comment')) . '">'
        . csrf_field() . '
        <input type="hidden" name="post_id" value="' . (int)$post['id'] . '">
        <input type="text" name="hp_website" value="" style="display:none" tabindex="-1" autocomplete="off" aria-hidden="true">
        <div class="b3-c-row">
          <input type="text" name="nickname" placeholder="昵称（必填）" maxlength="32" required>
          <input type="text" name="website" placeholder="你的博客/网站（选填，http://）" maxlength="120">
        </div>
        <textarea name="content" placeholder="说点什么…（不支持 HTML，代码不会执行）" maxlength="1000" required></textarea>
        <button type="submit" class="b3-c-submit">发表评论</button>'
        . $review . '
        </form>
        <ul class="b3-c-list">' . $list . '</ul>
    </div>';
}

/* ----------------- 渲染前台页面（套用主题 header/footer） ----------------- */
function render_front(string $view, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    $site = [
        'name' => setting('site_name', 'CipherQuill'),
        'subtitle' => setting('site_subtitle', ''),
        'description' => setting('site_description', ''),
    ];
    $categories = get_categories();
    $dir = theme_dir();

    include $dir . '/header.php';
    if ($view === 'post') {
        include INC_PATH . '/view_post.php';
    } else {
        include $dir . '/list.php';
    }
    include $dir . '/footer.php';
}
