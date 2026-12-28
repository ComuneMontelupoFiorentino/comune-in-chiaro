<?php if (URL_SEGNALAZIONI === '') { return; } // nessun servizio di segnalazione configurato ?>
<!-- Segnalazione -->
<section class="hero-search py-4">
    <div class="container">
        <div class="row d-flex justify-content-center">
            <div class="col-12 col-lg-6 p-lg-0 px-3">
                <div id="rating" class="card card-costum w-100">
                    <div class="card-body">
                        <h2 class="title-medium-2-semi-bold mb-0">Problemi?</h2>
                        <ul class="contact-list p-0">
                            <li>
                                <a class="list-item" type="button" href="<?= htmlspecialchars(URL_SEGNALAZIONI) ?>" title="segnala un disservizio" target="_blank">
                                    <svg class="icon" aria-hidden="true" focusable="false"><use href="assets/dist/svg/sprites.svg#it-map-marker-circle"></use></svg>
                                    <span class="span-custom">Segnala un disservizio</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
