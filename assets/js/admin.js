/* CipherQuill 后台脚本：富文本编辑器 + 图片库弹窗 + 上传 + 粘贴净化 */
(function () {
  'use strict';

  var editor = document.getElementById('editor');
  var form = document.getElementById('postForm');
  var contentField = document.getElementById('contentField');

  /* ---------- 富文本编辑器 ---------- */
  if (editor && form) {
    var toolbar = document.getElementById('edToolbar');

    toolbar.addEventListener('click', function (e) {
      var btn = e.target.closest('button');
      if (!btn) return;
      editor.focus();
      if (btn.dataset.cmd) {
        document.execCommand(btn.dataset.cmd, false, null);
      } else if (btn.dataset.block) {
        document.execCommand('formatBlock', false, btn.dataset.block);
      }
    });

    document.getElementById('edLink').addEventListener('click', function () {
      var url = prompt('请输入链接地址（http:// 或 https://）：', 'https://');
      if (url && /^https?:\/\//i.test(url)) {
        editor.focus();
        document.execCommand('createLink', false, url);
      }
    });

    document.getElementById('edCode').addEventListener('click', function () {
      editor.focus();
      var sel = window.getSelection();
      var text = sel && sel.toString() ? sel.toString() : '在此输入代码';
      var pre = document.createElement('pre');
      var code = document.createElement('code');
      code.textContent = text;
      pre.appendChild(code);
      insertNode(pre);
    });

    document.getElementById('edClear').addEventListener('click', function () {
      editor.focus();
      document.execCommand('removeFormat', false, null);
      document.execCommand('formatBlock', false, 'p');
    });

    document.getElementById('edImage').addEventListener('click', function () {
      b3Media.open('insert');
    });

    /* 粘贴净化：清除外站字体/颜色/背景等所有格式，仅保留段落与换行（要求10/11） */
    editor.addEventListener('paste', function (e) {
      e.preventDefault();
      var text = (e.clipboardData || window.clipboardData).getData('text/plain');
      if (!text) return;
      var blocks = text.replace(/\r\n/g, '\n').split(/\n{2,}/);
      var html = blocks.map(function (b) {
        return '<p>' + escapeHtml(b).replace(/\n/g, '<br>') + '</p>';
      }).join('');
      document.execCommand('insertHTML', false, html);
    });

    /* 提交前把正文同步到隐藏字段 */
    form.addEventListener('submit', function () {
      contentField.value = editor.innerHTML;
    });

    /* 封面图选择 */
    var pickCover = document.getElementById('pickCover');
    if (pickCover) pickCover.addEventListener('click', function () { b3Media.open('cover'); });
  }

  function insertNode(node) {
    var sel = window.getSelection();
    if (!sel || !sel.rangeCount) { editor.appendChild(node); return; }
    var range = sel.getRangeAt(0);
    range.deleteContents();
    range.insertNode(node);
    range.setStartAfter(node);
    sel.removeAllRanges();
    sel.addRange(range);
  }

  function escapeHtml(s) {
    return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  /* ---------- 图片库弹窗 ---------- */
  window.b3Media = {
    mode: 'insert',
    open: function (mode) {
      this.mode = mode || 'insert';
      var modal = document.getElementById('mediaModal');
      if (!modal) return;
      modal.classList.add('show');
      this.load();
    },
    close: function () {
      var modal = document.getElementById('mediaModal');
      if (modal) modal.classList.remove('show');
    },
    load: function () {
      var grid = document.getElementById('mediaGrid');
      grid.innerHTML = '<div class="adm-mini">加载中…</div>';
      fetch(window.B3_MEDIA_URL + '?ajax=list', { headers: { 'X-CSRF-Token': window.B3_CSRF } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!d.ok || !d.items.length) { grid.innerHTML = '<div class="adm-mini">图片库为空，请先上传</div>'; return; }
          grid.innerHTML = '';
          d.items.forEach(function (it) {
            var div = document.createElement('div');
            div.className = 'adm-media-pick';
            div.style.backgroundImage = "url('" + it.url + "')";
            div.title = it.filename;
            div.onclick = function () { b3Media.choose(it.url); };
            grid.appendChild(div);
          });
        });
    },
    choose: function (url) {
      if (this.mode === 'cover') {
        var cf = document.getElementById('coverField');
        if (cf) cf.value = url;
      } else {
        editor.focus();
        var img = document.createElement('img');
        img.src = url;
        insertNode(img);
      }
      this.close();
    }
  };

  /* ---------- 上传（编辑器弹窗 + 图片库页面） ---------- */
  function bindUpload(inputId, statusId, onDone) {
    var input = document.getElementById(inputId);
    if (!input) return;
    input.addEventListener('change', function () {
      var files = Array.prototype.slice.call(input.files);
      var status = statusId ? document.getElementById(statusId) : null;
      var done = 0;
      files.forEach(function (file) {
        var fd = new FormData();
        fd.append('file', file);
        if (status) status.textContent = '上传中… (' + (done + 1) + '/' + files.length + ')';
        fetch(window.B3_UPLOAD_URL, {
          method: 'POST',
          headers: { 'X-CSRF-Token': window.B3_CSRF },
          body: fd
        }).then(function (r) { return r.json(); }).then(function (d) {
          done++;
          if (!d.ok) { if (status) status.textContent = '失败：' + (d.msg || ''); return; }
          if (status) status.textContent = '已上传 ' + done + '/' + files.length;
          if (onDone) onDone(d);
          if (done === files.length && status) setTimeout(function () { status.textContent = ''; }, 2000);
        }).catch(function () { if (status) status.textContent = '上传失败'; });
      });
      input.value = '';
    });
  }

  // 编辑器弹窗内上传 -> 刷新列表
  bindUpload('mediaUpload', 'uploadStatus', function () { b3Media.load(); });
  // 图片库页面上传 -> 重新加载页面
  bindUpload('pageUpload', 'pageUploadStatus', function () {
    setTimeout(function () { location.reload(); }, 600);
  });

  // 点击弹窗遮罩关闭
  var modal = document.getElementById('mediaModal');
  if (modal) modal.addEventListener('click', function (e) { if (e.target === modal) b3Media.close(); });
})();
