
    <a href="#" aria-label="Torna su" data-bs-toggle="backtotop" title="Torna su" class="back-to-top" id="example">
        <svg class="icon icon-light" aria-hidden="true" focusable="false"><use href="assets/dist/svg/sprites.svg#it-arrow-up"></use></svg>
    </a>

    <!-- Footer -->
    <footer class="it-footer">
        <div class="it-footer-main">
            <div class="container">
            <section>
                <div class="row clearfix">
                <div class="col-sm-12">
                    <div class="it-brand-wrapper">
                    <a title="<?= NAME_SERVICE ?>" href="<?= SITE ?>">
                        <svg width="82" height="82" class="icon" aria-hidden="true" focusable="false">       
                            <image xlink:href="<?= BASE_URL ?>assets/dist/logo.png" width="50" height="50"></image>    
                        </svg>
                        <div class="it-brand-text">
                        <h2 class="no_toc"><?= NAME_SERVICE ?></h2>
                        <h3 class="no_toc d-none d-md-block"><?= DESC_SERVICE ?></h3>
                        </div>
                    </a>
                    </div>
                </div>
                </div>
            </section>
            <section class="py-4 border-white border-top">
                <div class="row">
                <div class="col-lg-8 col-md-8 pb-2">
                    <h3 class="no_toc">Contatti</h3>
                    <?php if (CONTATTI['indirizzo'] !== '') { ?>
                    <p><?= htmlspecialchars(CONTATTI['indirizzo']) ?></p>
                    <?php } ?>
                    <?php if (CONTATTI['cf_piva'] !== '') { ?>
                    <p>Codice fiscale / P. IVA: <?= htmlspecialchars(CONTATTI['cf_piva']) ?></p>
                    <?php } ?>
                    <?php if (CONTATTI['pec'] !== '') { ?>
                    <p>PEC: <?= htmlspecialchars(CONTATTI['pec']) ?></p>
                    <?php } ?>
                    <?php if (CONTATTI['ufficio'] !== '' && CONTATTI['ufficio_url'] !== '') { ?>
                    <div class="link-list-wrapper">
                    <ul class="footer-list link-list clearfix">
                        <li>
                        <a class="list-item" href="<?= htmlspecialchars(CONTATTI['ufficio_url']) ?>" title="Vai alla pagina: <?= htmlspecialchars(CONTATTI['ufficio']) ?>">
                            <?= htmlspecialchars(CONTATTI['ufficio']) ?></a>
                        </li>
                    </ul>
                    </div>
                    <?php } ?>
                </div>
                <div class="col-lg-4 col-md-4 pb-2">
                    <div class="pb-2">
                    <h3 class="no_toc">Progetto</h3>
                    <ul class="footer-list link-list clearfix">
                        <li>
                            <a class="p-2 text-white" href="<?= BASE_URL ?>?main=about" title="Cos'è" target="_blank">About</a>
                        </li>
                        <li>
                            <a class="p-2 text-white" href="https://github.com/ComuneMontelupoFiorentino/comune-in-chiaro" title="Repository GitHub" target="_blank">GitHub</a>
                        </li>
                        <?php if (URL_ACCESSIBILITA !== '') { ?>
                        <li>
                            <a class="p-2 text-white" href="<?= htmlspecialchars(URL_ACCESSIBILITA) ?>" title="Dichiarazione accessibilità" target="_blank">Dichiarazione di Accessibilità</a>
                        </li>
                        <?php } ?>
                        <?php if (URL_ACCESSIBILITA_SEGNALA !== '') { ?>
                        <li>
                            <a class="p-2 text-white" href="<?= htmlspecialchars(URL_ACCESSIBILITA_SEGNALA) ?>" title="Segnalazione accessibilità" target="_blank">Segnalazione problemi accessibilità</a>
                        </li>
                        <?php } ?>
                    </ul>
                    </div>
                </div>
                </div>
            </section>
            </div>
        </div>
        <div class="it-footer-small-prints clearfix">
            <div class="container">
            <ul class="it-footer-small-prints-list list-inline mb-0 d-flex flex-column flex-md-row">
                <li class="list-inline-item"><a href="<?= htmlspecialchars(SITE_PA) ?>" title="<?= ENTE ?>" target="_blank">© 2026 <?= ENTE ?></a></li>
                <li class="list-inline-item"><a href="https://creativecommons.org/licenses/by/4.0/deed.it" title="CC-BY 4.0" target="_blank">Contenuti CC-BY 4.0</a></li>
                <li class="list-inline-item"><a href="https://interoperable-europe.ec.europa.eu/licence/gnu-affero-general-public-license-v30" title="AGPL-3.0" target="_blank">Codice AGPL-3.0</a></li>
                <?php if (URL_PRIVACY !== '') { ?>
                <li class="list-inline-item"><a href="<?= htmlspecialchars(URL_PRIVACY) ?>" title="Privacy Policy GDPR" target="_blank">Privacy Policy</a></li>
                <?php } ?>
            </ul>
            </div>
        </div>
    </footer>

    <!-- Bootstrap Italia JS Bundle -->
    <script src="<?= BASE_URL ?>assets/dist/js/bootstrap-italia.bundle.min.js"></script>

    <!-- Dichiaro una volta BASE_URL -->
    <script src="<?= BASE_URL ?>assets/dist/js/utilities.js" defer></script>

    <!-- Loader skeleton -->
    <script src="<?= BASE_URL ?>assets/dist/js/loader/loader.js?v=10" defer></script>

    <!-- JS per main -->
    <?php if ($main === 'home') { ?>
    <script src="<?= BASE_URL ?>assets/dist/js/loader/renderers.js?v=34" defer></script>
    <?php   }   ?>

    <?php if ($isServiceValid || $isSheetValid) { ?>
    <!-- carico js se è un servizio -->

    <script src="<?= BASE_URL ?>assets/dist/js/loader/service-renderer.js?v=45" defer></script>

        <?php if ($isServiceValid) { ?>

            <?php if ($serviceAllowsEmbed) { ?> 
                <script src="<?= BASE_URL ?>assets/dist/js/services/services/embed.js?v=1" defer></script>
            <?php } ?>

        <?php   } else { ?>

            <script src="<?= BASE_URL ?>assets/dist/js/services/sheets/copy-obj-id.js?v=2" defer></script> 
            <script src="<?= BASE_URL ?>assets/dist/js/services/sheets/info-group.js?v=10" defer></script>
            <script src="<?= BASE_URL ?>assets/dist/js/services/sheets/rekla-obj.js?v=0" defer></script>  

        <?php } ?>
        
    <?php   }   ?>

    <?php

        $jsFile = ROOT . "/assets/dist/js/services/{$folder}/{$folder}-{$customJs}.js";

        if (file_exists($jsFile)) {
    ?>
    <!-- costum js per pagina -->
    <script src="<?= BASE_URL ?>assets/dist/js/services/<?= htmlspecialchars($folder) ?>/<?= htmlspecialchars($folder) ?>-<?= htmlspecialchars($customJs) ?>.js?v=34"></script>
    <?php   }   ?>



</body>
</html>
