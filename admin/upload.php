<?php
require __DIR__ . '/_common.php'; // 已含 require_admin + require_csrf(POST)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'msg' => 'method'], 405);
if (empty($_FILES['file'])) json_out(['ok' => false, 'msg' => '未收到文件'], 400);

$f = $_FILES['file'];
if ($f['error'] !== UPLOAD_ERR_OK) json_out(['ok' => false, 'msg' => '上传出错（错误码 ' . $f['error'] . '）'], 400);

$maxBytes = 8 * 1024 * 1024; // 8MB
if ($f['size'] > $maxBytes) json_out(['ok' => false, 'msg' => '图片不能超过 8MB'], 400);

// 真实图片校验（不信任客户端 MIME）
$info = @getimagesize($f['tmp_name']);
if ($info === false) json_out(['ok' => false, 'msg' => '不是有效的图片文件'], 400);

$allowed = [
    IMAGETYPE_JPEG => 'jpg',
    IMAGETYPE_PNG  => 'png',
    IMAGETYPE_GIF  => 'gif',
    IMAGETYPE_WEBP => 'webp',
];
if (!isset($allowed[$info[2]])) json_out(['ok' => false, 'msg' => '仅支持 JPG/PNG/GIF/WEBP'], 400);

$ext  = $allowed[$info[2]];
$mime = image_type_to_mime_type($info[2]);

$subdir = date('Y') . '/' . date('m');
$dir = UPLOAD_PATH . '/' . $subdir;
if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
    json_out(['ok' => false, 'msg' => 'uploads 目录不可写'], 500);
}

$name = date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext; // 随机文件名，避免覆盖/猜测
$stored = $subdir . '/' . $name;
$dest = $dir . '/' . $name;
if (!@move_uploaded_file($f['tmp_name'], $dest)) {
    json_out(['ok' => false, 'msg' => '保存文件失败'], 500);
}
@chmod($dest, 0644);

$orig = preg_replace('/[\x00-\x1F\/\\\\]/', '', (string)$f['name']);
$orig = mb_substr($orig, 0, 200, 'UTF-8');

$mediaId = db_insert(
    'INSERT INTO media (filename, stored, mime, size, width, height, created_at) VALUES (?,?,?,?,?,?,?)',
    [$orig, $stored, $mime, (int)$f['size'], (int)$info[0], (int)$info[1], date('Y-m-d H:i:s')]
);

json_out([
    'ok'  => true,
    'id'  => $mediaId,
    'url' => base_url() . 'uploads/' . $stored,
    'filename' => $orig,
]);
