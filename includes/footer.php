<?php
/**
 * includes/footer.php
 * Rodapé unificado Dynamo SaaS (Bootstrap 5.3 Bundle JS via CDN)
 * Projeto: Copa Interclasse Handebol ("Dynamo")
 */
$isAreaInternaFooter = str_contains(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/admin/')
    || str_contains(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/mesario/');
?>
        </main>
<?php if ($isAreaInternaFooter): ?>
    </div>
<?php endif; ?>

    <footer class="py-3 mt-auto border-top" style="background-color: var(--dynamo-bg-surface);">
        <div class="container text-center">
            <p class="mb-1 small text-body-secondary">
                &copy; <?= date('Y') ?> <strong class="text-body">Dynamo &bull; Copa Interclasse Handebol</strong> &mdash; Sistema de Gestão Esportiva e Súmula Eletrônica
            </p>
            <p class="mb-0 text-body-secondary" style="font-size: 0.78rem;">
                PHP 8 &bull; PDO &bull; MariaDB &bull; Bootstrap 5.3
            </p>
        </div>
    </footer>

    <!-- Bootstrap 5.3 Bundle JS (com Popper) via CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>
