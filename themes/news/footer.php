<?php if (!defined('BLOG3399')) { http_response_code(403); exit('Forbidden'); } ?>
</div>
<?php if (($context ?? '') === 'home') echo ad_slot(3); ?>
<footer class="b3-footer">
  <p>© <?= date('Y') ?> <?= e(setting('site_name','CipherQuill')) ?> · Powered by <strong>CipherQuill</strong></p>
</footer>
<?= notify_html() ?>
<script src="<?= e(asset_url('js/site.js')) ?>"></script>
<?= analytics_code() ?>
</body>
</html>
