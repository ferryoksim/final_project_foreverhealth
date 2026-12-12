<?php
declare(strict_types=1);
$extraScripts = $extraScripts ?? [];
?>
        </main>

        <footer class="app-footer">
            <p class="footer-meta">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?></p>
        </footer>
    </div>
</div>

<script src="script/main.js"></script>
<?php foreach ($extraScripts as $scriptPath): ?>
    <script src="<?= e($scriptPath) ?>"></script>
<?php endforeach; ?>
</body>
</html>
