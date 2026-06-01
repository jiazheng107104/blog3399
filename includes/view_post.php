<?php
/**
 * 通用文章详情视图（所有主题统一）：纯白背景、宋体衬线正文，类似新华网新闻正文。
 * 由 render_front('post', ...) 在主题 header/footer 之间引入。
 * 可用变量：$post, $locked
 */
if (!defined('BLOG3399')) { http_response_code(403); exit('Forbidden'); }

$fontFamilyMap = [
    'serif'      => '"Noto Serif SC", "SimSun", "宋体", Georgia, "Times New Roman", serif',
    'sans'       => '"Microsoft YaHei", "Noto Sans SC", -apple-system, sans-serif',
    'kai'        => '"Kaiti SC", "楷体", "STKaiti", serif',
];
$ff = $fontFamilyMap[setting('article_font_family', 'serif')] ?? $fontFamilyMap['serif'];
$fs = (int)setting('article_font_size', 18);
if ($fs < 12 || $fs > 30) $fs = 18;
$bold = (int)setting('article_bold', 0) === 1 ? '700' : '400';
$flash = flash_get();
?>
<style>
.b3-article-wrap{background:#fff;}
.b3-article{max-width:820px;margin:0 auto;padding:28px 20px 60px;background:#fff;}
.b3-art-head h1{font-family:"Microsoft YaHei","Noto Sans SC",sans-serif;font-size:28px;font-weight:900;line-height:1.4;color:#1a1a1a;margin:0 0 14px;}
.b3-art-meta{color:#999;font-size:13px;border-bottom:1px solid #eee;padding-bottom:16px;margin-bottom:24px;display:flex;flex-wrap:wrap;gap:14px;}
.b3-art-meta a{color:#888;text-decoration:none;}
.b3-art-meta a:hover{color:#c0392b;}
.b3-content{
    font-family:<?= $ff ?>;
    font-size:<?= $fs ?>px;
    font-weight:<?= $bold ?>;
    line-height:1.9;
    color:#333;
    word-wrap:break-word;
}
.b3-content p{margin:0 0 1.2em;text-align:justify;}
.b3-content h2{font-family:"Microsoft YaHei",sans-serif;font-size:23px;font-weight:800;margin:1.4em 0 .6em;color:#1a1a1a;}
.b3-content h3{font-family:"Microsoft YaHei",sans-serif;font-size:20px;font-weight:700;margin:1.2em 0 .5em;color:#1a1a1a;}
.b3-content h4{font-family:"Microsoft YaHei",sans-serif;font-size:18px;font-weight:700;margin:1em 0 .5em;}
.b3-content img{max-width:100%;height:auto;border-radius:6px;display:block;margin:1em auto;}
.b3-content a{color:#1a6dd0;text-decoration:none;}
.b3-content a:hover{text-decoration:underline;}
.b3-content ul,.b3-content ol{padding-left:1.8em;margin:0 0 1.2em;}
.b3-content li{margin:.4em 0;}
.b3-content blockquote{border-left:4px solid #c0392b;background:#fafafa;margin:1.2em 0;padding:.8em 1.2em;color:#555;}
.b3-content pre{background:#f6f8fa;border:1px solid #eaecef;border-radius:6px;padding:14px 16px;overflow:auto;margin:1.2em 0;}
.b3-content pre code{font-family:"Fira Code","Consolas","Courier New",monospace;font-size:14px;color:#24292e;background:none;white-space:pre;}
.b3-content code{font-family:"Fira Code","Consolas",monospace;background:#f3f4f6;padding:2px 6px;border-radius:4px;font-size:.92em;}
.b3-content hr{border:0;border-top:1px solid #eee;margin:1.6em 0;}
.b3-lock{max-width:520px;margin:40px auto;background:#fff;border:1px solid #eee;border-radius:12px;padding:36px;text-align:center;box-shadow:0 8px 30px rgba(0,0,0,.05);}
.b3-lock .ico{font-size:42px;}
.b3-lock h2{font-size:20px;margin:12px 0 6px;font-family:"Microsoft YaHei",sans-serif;}
.b3-lock p{color:#888;font-size:14px;margin:0 0 20px;}
.b3-lock input{width:100%;padding:12px 14px;border:1px solid #ddd;border-radius:8px;font-size:15px;margin-bottom:14px;box-sizing:border-box;}
.b3-lock button{width:100%;padding:12px;background:#c0392b;color:#fff;border:0;border-radius:8px;font-size:15px;font-weight:700;cursor:pointer;}
.b3-lock button:hover{background:#a93226;}
.b3-flash{max-width:820px;margin:14px auto 0;padding:10px 16px;border-radius:8px;font-size:14px;}
.b3-flash.ok{background:#dcfce7;color:#166534;}
.b3-flash.err{background:#fee2e2;color:#991b1b;}
.b3-back{display:inline-block;margin-top:30px;color:#888;text-decoration:none;font-size:14px;}
.b3-back:hover{color:#c0392b;}
/* 评论 */
.b3-comments{max-width:820px;margin:30px auto 0;padding:0 20px 40px;}
.b3-c-title{font-family:"Microsoft YaHei",sans-serif;font-size:19px;font-weight:800;margin:0 0 18px;padding-bottom:10px;border-bottom:2px solid #f0f0f0;}
.b3-c-form{background:#fafafa;border:1px solid #eee;border-radius:10px;padding:18px;margin-bottom:24px;}
.b3-c-row{display:flex;gap:12px;margin-bottom:12px;}
.b3-c-row input{flex:1;padding:10px 12px;border:1px solid #ddd;border-radius:6px;font-size:14px;}
.b3-c-form textarea{width:100%;min-height:90px;padding:10px 12px;border:1px solid #ddd;border-radius:6px;font-size:14px;box-sizing:border-box;resize:vertical;font-family:inherit;}
.b3-c-submit{margin-top:12px;padding:10px 24px;background:#1a6dd0;color:#fff;border:0;border-radius:6px;font-size:14px;font-weight:700;cursor:pointer;}
.b3-c-submit:hover{background:#155bb0;}
.b3-c-note{color:#999;font-size:12px;margin:8px 0 0;}
.b3-c-list{list-style:none;padding:0;margin:0;}
.b3-comment{padding:14px 0;border-bottom:1px solid #f2f2f2;}
.b3-c-head{display:flex;justify-content:space-between;margin-bottom:6px;}
.b3-c-name{font-weight:700;font-size:14px;color:#333;}
.b3-c-name a{color:#1a6dd0;text-decoration:none;}
.b3-c-date{color:#bbb;font-size:12px;}
.b3-c-body{color:#444;font-size:14px;line-height:1.7;word-break:break-word;}
.b3-c-empty,.b3-c-off{color:#aaa;font-size:14px;text-align:center;padding:20px;}
@media(max-width:600px){.b3-c-row{flex-direction:column;}.b3-art-head h1{font-size:23px;}}
</style>

<div class="b3-article-wrap">
<?php if ($flash): ?>
    <div class="b3-flash <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
<?php endif; ?>

<article class="b3-article">
    <header class="b3-art-head">
        <h1><?= e($post['title']) ?></h1>
        <div class="b3-art-meta">
            <span>📅 <?= e(fmt_date($post['created_at'], 'Y-m-d')) ?></span>
            <?php if (!empty($post['cat_name'])): ?>
                <a href="<?= e(url('category/' . $post['cat_slug'])) ?>">📁 <?= e($post['cat_name']) ?></a>
            <?php endif; ?>
            <span>👁 <?= (int)$post['views'] ?> 阅读</span>
            <?php if ((int)$post['is_encrypted'] === 1): ?><span style="color:#c0392b">🔒 加密文章</span><?php endif; ?>
        </div>
    </header>

    <?= ad_slot(2) // 广告位2：博文开头 ?>

    <?php if ($locked): ?>
        <div class="b3-lock">
            <div class="ico">🔒</div>
            <h2>此文章已加密</h2>
            <p>请输入访问密码以阅读全文</p>
            <form method="post" action="<?= e(url('unlock')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="slug" value="<?= e($post['slug']) ?>">
                <input type="password" name="password" placeholder="访问密码" autofocus required>
                <button type="submit">解锁阅读</button>
            </form>
        </div>
    <?php else: ?>
        <div class="b3-content"><?= sanitize_post_html($post['rendered']) ?></div>
        <?= ad_slot(1) // 广告位1：博文底部 ?>
        <a class="b3-back" href="<?= e(url('')) ?>">← 返回首页</a>
    <?php endif; ?>
</article>

<?php if (!$locked): ?>
    <?= render_comments($post) ?>
<?php endif; ?>
</div>
