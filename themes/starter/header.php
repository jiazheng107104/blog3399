<?php if (!defined('BLOG3399')) { http_response_code(403); exit('Forbidden'); }
$bg = setting('bg_color', '#f5f0e8');
?><!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="<?= e($bg) ?>">
<?= seo_tags() ?>
<link rel="stylesheet" href="<?= e(theme_style_url()) ?>">
<style>body{background:<?= e($bg) ?>;}</style>
</head>
<body class="b3-starter">
<header class="b3-top">
  <div class="b3-top-inner">
    <a class="b3-brand" href="<?= e(url('')) ?>"><span class="dot"></span><?= e(setting('site_name','CipherQuill')) ?></a>
    <form class="b3-search" action="<?= e(base_url().'index.php') ?>" method="get">
      <input type="hidden" name="r" value="search">
      <input type="search" name="q" placeholder="搜索文章…" value="<?= e($search_q ?? '') ?>">
      <button type="submit" aria-label="搜索">🔍</button>
    </form>
  </div>
</header>
<main class="b3-main">
