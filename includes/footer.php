</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <h3>Kocie Centrum</h3>
            <p>Rozbudowany serwis dla opiekunów kotów: adopcje, wiedza, galeria i produkty w jednym miejscu.</p>
        </div>
        <div>
            <h4>Sekcje</h4>
            <ul>
                <li><a href="cats.php">Baza kotów</a></li>
                <li><a href="blog.php">Poradnik</a></li>
                <li><a href="shop.php">Sklep</a></li>
            </ul>
        </div>
    </div>
</footer>
<?php if (!empty($reactPage)): ?>
    <script type="module" src="assets/react/app.js?v=<?php echo (int)(@filemtime(__DIR__ . '/../assets/react/app.js') ?: time()); ?>"></script>
<?php endif; ?>
<script src="assets/js/app.js?v=<?php echo (int)(@filemtime(__DIR__ . '/../assets/js/app.js') ?: time()); ?>" defer></script>
</body>
</html>
