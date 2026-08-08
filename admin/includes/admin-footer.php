    </main>

    <footer class="ad-footer">
        <span>© <?= date('Y') ?> <?= htmlspecialchars(SITE_NAME) ?>. Admin panel.</span>
        <span class="ad-footer-meta">PHP <?= PHP_VERSION ?> · <?= date('M j, Y') ?></span>
    </footer>

</div><!-- /.ad-main -->

<script src="<?= htmlspecialchars(asset_url('/admin/assets/admin.js')) ?>" defer></script>
</body>
</html>
