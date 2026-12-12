<?php
declare(strict_types=1);
$extraScripts = $extraScripts ?? [];
?>
        </main>

        <footer class="app-footer">
            <p class="disclaimer-text">
                <strong>Disclaimer Medis:</strong> Informasi pada website ini bersifat edukatif dan bukan pengganti saran, diagnosis, atau perawatan medis. Konsultasikan dengan tenaga kesehatan untuk kondisi tertentu.
            </p>
            <p class="footer-meta">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> · Mendukung SDGs 3 (Good Health and Well-being)</p>
        </footer>
    </div>
</div>

<script src="script/main.js"></script>
<?php foreach ($extraScripts as $scriptPath): ?>
    <script src="<?= e($scriptPath) ?>"></script>
<?php endforeach; ?>
</body>
</html>
