<?php
/**
 * HadirQu — Template Footer Web UI
 */
$user = current_user();
$year = date('Y');
?>
        </div>
        <footer class="foot">
            &copy; <?= $year ?> <?= e(APP_NAME) ?> — <?= e(APP_TAGLINE) ?>
        </footer>
    </main>
</div>
<script src="<?= e(ASSETS_URL) ?>/js/app.js"></script>
</body>
</html>
