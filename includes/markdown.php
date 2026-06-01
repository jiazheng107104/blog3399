<?php
/**
 * 极简 Markdown -> HTML 转换器（供 API 发文使用，输出仍会经过 sanitize_post_html 净化）
 * 支持：标题 # ## ###、加粗 **、斜体 *、行内代码 `、代码块 ```、
 *       链接 [t](u)、图片 ![alt](u)、无序列表 -、有序列表 1.、引用 >、段落与换行
 */
if (!defined('BLOG3399')) { http_response_code(403); exit('Forbidden'); }

function markdown_to_html(string $md): string
{
    $md = str_replace(["\r\n", "\r"], "\n", $md);
    $lines = explode("\n", $md);
    $html = '';
    $i = 0; $n = count($lines);
    $listType = null; // ul / ol

    $closeList = function () use (&$listType, &$html) {
        if ($listType) { $html .= "</{$listType}>\n"; $listType = null; }
    };

    $inline = function (string $t): string {
        // 先转义，再恢复内联语法（防注入）
        $t = htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
        // 图片 ![alt](url)
        $t = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/', function ($m) {
            return '<img src="' . $m[2] . '" alt="' . $m[1] . '">';
        }, $t);
        // 链接 [text](url)
        $t = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) {
            return '<a href="' . $m[2] . '">' . $m[1] . '</a>';
        }, $t);
        // 行内代码
        $t = preg_replace('/`([^`]+)`/', '<code>$1</code>', $t);
        // 加粗
        $t = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $t);
        // 斜体
        $t = preg_replace('/(?<!\*)\*([^*\n]+)\*(?!\*)/', '<em>$1</em>', $t);
        return $t;
    };

    while ($i < $n) {
        $line = $lines[$i];

        // 代码块 ```
        if (preg_match('/^```/', $line)) {
            $closeList();
            $code = '';
            $i++;
            while ($i < $n && !preg_match('/^```/', $lines[$i])) {
                $code .= $lines[$i] . "\n"; $i++;
            }
            $i++; // 跳过结束 ```
            $html .= '<pre><code>' . htmlspecialchars(rtrim($code, "\n"), ENT_QUOTES, 'UTF-8') . '</code></pre>' . "\n";
            continue;
        }

        // 空行
        if (trim($line) === '') { $closeList(); $i++; continue; }

        // 标题
        if (preg_match('/^(#{1,4})\s+(.*)$/', $line, $m)) {
            $closeList();
            $level = min(4, strlen($m[1]));
            $tag = $level <= 1 ? 'h2' : ($level === 2 ? 'h2' : ($level === 3 ? 'h3' : 'h4'));
            $html .= "<{$tag}>" . $inline(trim($m[2])) . "</{$tag}>\n";
            $i++; continue;
        }

        // 引用
        if (preg_match('/^>\s?(.*)$/', $line, $m)) {
            $closeList();
            $quote = $inline($m[1]);
            $i++;
            while ($i < $n && preg_match('/^>\s?(.*)$/', $lines[$i], $mm)) {
                $quote .= '<br>' . $inline($mm[1]); $i++;
            }
            $html .= '<blockquote>' . $quote . "</blockquote>\n";
            continue;
        }

        // 无序列表
        if (preg_match('/^[\-\*\+]\s+(.*)$/', $line, $m)) {
            if ($listType !== 'ul') { $closeList(); $html .= "<ul>\n"; $listType = 'ul'; }
            $html .= '<li>' . $inline($m[1]) . "</li>\n";
            $i++; continue;
        }
        // 有序列表
        if (preg_match('/^\d+\.\s+(.*)$/', $line, $m)) {
            if ($listType !== 'ol') { $closeList(); $html .= "<ol>\n"; $listType = 'ol'; }
            $html .= '<li>' . $inline($m[1]) . "</li>\n";
            $i++; continue;
        }

        // 普通段落（合并连续非空行）
        $closeList();
        $para = $line;
        $i++;
        while ($i < $n && trim($lines[$i]) !== ''
            && !preg_match('/^(#{1,4}\s|>|```|[\-\*\+]\s|\d+\.\s)/', $lines[$i])) {
            $para .= "\n" . $lines[$i]; $i++;
        }
        $html .= '<p>' . nl2br($inline($para)) . "</p>\n";
    }
    $closeList();
    return $html;
}
