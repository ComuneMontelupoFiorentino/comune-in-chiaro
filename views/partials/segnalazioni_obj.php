<?php if (URL_SEGNALAZIONI === '') { return; } // nessun servizio di segnalazione configurato ?>
<!-- Modal -->
<div class="modal fade" tabindex="-1" role="dialog" id="modalSegnalazione" aria-labelledby="confermaSegnalazione">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <svg class="icon" aria-hidden="true" focusable="false" aria-labelledby="titolo-svg" role="img"><title id="titolo-svg">Testo alternativo per la svg</title><use href="assets/dist/svg/sprites.svg#it-info-circle"></use></svg>
                
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Chiudi finestra modale">
                    <svg class="icon" aria-hidden="true" focusable="false"><use href="assets/dist/svg/sprites.svg#it-close"></use></svg>
                </button>
            </div>
            <div class="modal-body">
                <p>Ricordati di inserire l'ID nel titolo o nei dettagli della segnalazione in modo da favorire l'identificazione</p>
                <div class="input-group mb-3">
                    <input type="text" class="form-control" id="idOBJ" value="<?= htmlspecialchars(strtoupper($obj_id)) ?>" readonly>
                    <button id="btnCopy" class="btn btn-primary" type="button" >
                        <svg class="icon icon-copy-costum" aria-hidden="true" focusable="false"><use href="assets/dist/svg/sprites.svg#it-copy"></use></svg>
                    </button>
                </div>
            </div>
            <div class="modal-footer modal-footer-shadow">
    		<button class="btn btn-outline-primary btn-sm" type="button" data-bs-dismiss="modal">Annulla</button>
    		<button class="btn btn-primary btn-sm" id="continueToSegn" type="button" data-url="<?= htmlspecialchars(URL_SEGNALAZIONI) ?>" disabled>Continua</button>
	    </div>
        </div>
    </div>
</div>

<!-- Segnalazione -->
<section class="hero-search py-4">
    <div class="container">
        <div class="row d-flex justify-content-center">
            <div class="col-12 col-lg-6 p-lg-0 px-3">
                <div id="rating" class="card w-100">
                    <div class="card-body">
                        <h2 class="title-medium-2-semi-bold mb-0">Problemi?</h2>
                        <ul class="contact-list p-0">
                            <li>
                                <a class="list-item" type="button" data-bs-toggle="modal" data-bs-target="#modalSegnalazione">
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
