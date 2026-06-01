<?php if (!defined('BLOG3399')) { http_response_code(403); exit('Forbidden'); }
$bg = setting('bg_color', '#f7f8fa');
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
<body class="b3-classic">
<header class="b3-top">
  <div class="b3-top-inner">
    <a class="b3-brand" href="<?= e(url('')) ?>"><?= e(setting('site_name','CipherQuill')) ?></a>
    <nav class="b3-nav">
      <a href="<?= e(url('')) ?>">首页</a>
      <?php foreach (array_slice(get_categories(),0,6) as $c): ?>
        <a href="<?= e(category_url($c)) ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</header>
<div class="b3-wrap">
