/* CipherQuill 前台脚本：全站通知弹窗关闭（记忆） */
(function () {
  var el = document.getElementById('b3-notify');
  if (!el) return;
  try {
    var sig = el.querySelector('.b3-notify-text');
    var key = 'b3_notify_' + (sig ? hash(sig.textContent || '') : '0');
    if (localStorage.getItem(key) === '1') { el.style.display = 'none'; return; }
    window.__b3NotifyKey = key;
  } catch (e) {}
  function hash(s){var h=0,i;for(i=0;i<s.length;i++){h=((h<<5)-h+s.charCodeAt(i))|0;}return h;}
})();

function b3CloseNotify() {
  var el = document.getElementById('b3-notify');
  if (el) el.style.display = 'none';
  try { if (window.__b3NotifyKey) localStorage.setItem(window.__b3NotifyKey, '1'); } catch (e) {}
}
