<?php if (!defined('BLOG3399')) { http_response_code(403); exit('Forbidden'); }
$bg = setting('bg_color', '#ffffff');
?><!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#e74c3c">
<?= seo_tags() ?>
<link rel="stylesheet" href="<?= e(theme_style_url()) ?>">
<style>body{background:<?= e($bg) ?>;}</style>
</head>
<body class="b3-minimal">
<header class="b3-top">
  <div class="b3-top-inner">
    <a class="b3-brand" href="<?= e(url('')) ?>"><?= e(setting('site_name','CipherQuill')) ?></a>
    <form class="b3-search" action="<?= e(base_url().'index.php') ?>" method="get">
      <input type="hidden" name="r" value="search">
      <input type="search" name="q" placeholder="搜索…" value="<?= e($search_q ?? '') ?>">
      <button type="submit">搜索</button>
    </form>
  </div>
</header>
<nav class="b3-redbar">
  <div class="b3-redbar-inner">
    <a href="<?= e(url('')) ?>" class="<?= (($context??'')==='home')?'on':'' ?>">首页</a>
    <?php foreach (get_categories() as $c): ?>
      <a href="<?= e(category_url($c)) ?>" class="<?= (!empty($current_cat)&&$current_cat['id']==$c['id'])?'on':'' ?>"><?= e($c['name']) ?></a>
    <?php endforeach; ?>
  </div>
</nav>
<div class="b3-wrap">
  <div class="b3-crumb">首页<?php if(!empty($page_title)):?> › <?= e($page_title) ?><?php endif;?></div>
