<?php
require __DIR__ . '/_common.php';

if (current_admin()) { redirect('admin/index.php'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $error = '会话已过期，请重试。';
    } elseif (!rate_limit('login', 8, 300)) {
        $error = '登录尝试过多，请 5 分钟后再试。';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $user = db_one('SELECT * FROM users WHERE username = ?', [$username]);
        if ($user && password_verify($password, $user['password_hash'])) {
            // 防会话固定
            session_regenerate_id(true);
            $_SESSION['admin_id']   = (int)$user['id'];
            $_SESSION['admin_user'] = $user['username'];
            rate_reset('login');
            db_exec('UPDATE users SET last_login = ? WHERE id = ?', [date('Y-m-d H:i:s'), $user['id']]);
            redirect('admin/index.php');
        } else {
            // 恒定时间反馈，避免用户枚举
            $error = '用户名或密码错误。';
        }
    }
}
?><!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>登录 - CipherQuill 后台</title>
<style>
*{box-sizing:border-box;}
body{margin:0;font-family:-apple-system,"Microsoft YaHei",sans-serif;background:linear-gradient(135deg,#1e293b,#0f172a);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}
.box{background:#fff;border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,.4);width:100%;max-width:380px;padding:38px 34px;}
.logo{display:flex;align-items:center;gap:8px;font-size:20px;font-weight:900;color:#0f172a;margin-bottom:6px;}
.dot{width:12px;height:12px;border-radius:50%;background:#e11d48;}
.sub{color:#94a3b8;font-size:13px;margin-bottom:26px;}
label{display:block;font-size:13px;font-weight:600;color:#334155;margin:14px 0 6px;}
input{width:100%;padding:11px 13px;border:1px solid #cbd5e1;border-radius:8px;font-size:14px;outline:none;}
input:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.15);}
button{width:100%;margin-top:22px;padding:12px;background:#4f46e5;color:#fff;border:0;border-radius:8px;font-size:15px;font-weight:700;cursor:pointer;}
button:hover{background:#4338ca;}
.err{background:#fee2e2;color:#991b1b;padding:10px 12px;border-radius:8px;font-size:13px;margin-top:14px;}
</style>
</head>
<body>
<form class="box" method="post" autocomplete="off">
  <div class="logo"><span class="dot"></span>CipherQuill</div>
  <div class="sub">管理员登录</div>
  <?php if ($error): ?><div class="err"><?= e($error) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <label>用户名</label>
  <input type="text" name="username" autofocus required>
  <label>密码</label>
  <input type="password" name="password" required>
  <button type="submit">登 录</button>
</form>
</body>
</html>
