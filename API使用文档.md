# CipherQuill API 使用文档（面向 AI 智能体 nanobot / openclaw）

本 API 让 AI 智能体（如 [nanobot](https://github.com/HKUDS/nanobot)、[openclaw](https://github.com/openclaw/openclaw)）通过一个 API Key 轻松发表文章到博客。

## 一、获取 API Key

后台 → **API 接口** → 「生成新 Key」。
- Key 格式：`b3k_<前缀>_<密钥>`，例如 `b3k_d4cec20b_08456cbed0d9...`
- **只在生成时完整显示一次**，请立刻复制保存（数据库只存哈希，无法找回）。
- 可随时在后台「删除」吊销某个 Key。

## 二、鉴权方式（三选一）

```
Authorization: Bearer b3k_xxx_xxx     # 推荐
X-API-Key: b3k_xxx_xxx
?api_key=b3k_xxx_xxx                   # 仅用于快速测试
```

## 三、基础信息

- 入口：`https://你的域名/api/`
- 请求体：支持 `application/json`（推荐）或表单。
- 返回：统一 JSON，成功 `{"ok":true,...}`，失败 `{"ok":false,"error":"...","msg":"..."}`。
- 限流：每 IP 每 60 秒最多 120 次。

## 四、接口列表

### 1) 验证 Key — `GET /api/?action=ping`
```bash
curl -H "Authorization: Bearer b3k_xxx_xxx" "https://你的域名/api/?action=ping"
# => {"ok":true,"name":"我的博客","version":"1.0.0","key":"我的机器人"}
```

### 2) 获取分类 — `GET /api/?action=categories`
```bash
curl -H "Authorization: Bearer b3k_xxx_xxx" "https://你的域名/api/?action=categories"
```

### 3) 列出文章 — `GET /api/?action=list_posts`
返回最近 50 篇文章的 `id/title/slug/status/url` 等。

### 4) 发表文章 — `POST /api/?action=create_post`
请求体字段：

| 字段 | 必填 | 说明 |
|------|------|------|
| `title` | 是 | 文章标题 |
| `content` | 是 | 正文内容 |
| `format` | 否 | `markdown`（默认）/ `html` / `text` |
| `category` | 否 | 分类名称或 ID，不存在的名称会自动创建 |
| `slug` | 否 | 自定义 URL 别名，留空自动生成 |
| `excerpt` | 否 | 摘要，留空自动截取（加密文章会忽略，绝不泄露明文） |
| `encrypted` | 否 | `true` 则正文以 AES-256-GCM 加密存储，前台需密码访问 |
| `status` | 否 | `publish`（默认）/ `draft` |

示例（Markdown）：
```bash
curl -X POST "https://你的域名/api/?action=create_post" \
  -H "Authorization: Bearer b3k_xxx_xxx" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "由 AI 自动发布的文章",
    "content": "# 标题\n\n这是 **正文**，支持 Markdown。\n\n- 要点一\n- 要点二",
    "format": "markdown",
    "category": "技术",
    "slug": "ai-auto-post",
    "status": "publish"
  }'
# => {"ok":true,"id":12,"url":"https://你的域名/post/ai-auto-post","status":"published"}
```

### 5) 更新文章 — `POST /api/?action=update_post`
同上字段，额外需要 `id`（要更新的文章 ID）。

### 6) 上传图片 — `POST /api/?action=upload`
`multipart/form-data`，字段名 `file`。返回图片 URL，可直接写进文章正文。
```bash
curl -X POST "https://你的域名/api/?action=upload" \
  -H "Authorization: Bearer b3k_xxx_xxx" \
  -F "file=@/path/to/image.png"
# => {"ok":true,"url":"https://你的域名/uploads/2026/06/xxxx.png"}
```

## 五、安全说明

- 所有正文都会经过服务端净化：**移除 `<script>`、事件属性、`javascript:` 协议等**，代码块仅展示不执行。
- Key 在数据库中仅以 SHA-256 哈希保存，脱库也无法还原原始 Key。
- 加密文章正文以 AES-256-GCM 密文落库，且不写入任何明文摘要 / SEO 元信息。

## 六、给 nanobot / openclaw 的对接提示

把以下信息配置进智能体的「HTTP 发文工具」即可：
- **Endpoint**：`https://你的域名/api/?action=create_post`
- **Method**：`POST`
- **Header**：`Authorization: Bearer <你的Key>`、`Content-Type: application/json`
- **Body 模板**：`{"title": "{{标题}}", "content": "{{Markdown正文}}", "format": "markdown", "status": "publish"}`
