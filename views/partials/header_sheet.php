
<div id="spinnerLoadService" class="page-loader-overlay"></div>
<br>
<section class="py-4" id="main-content">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10">
                <div id="alertMessageService" class="alert fade-in-left delay-2" role="alert" style="display:none;"></div>
                <p id="last_update" class="text-muted small mb-3 text-end fade-in-right delay-1"></p>

                <section class="it-hero-wrapper it-dark it-overlay it-bottom-overlapping-content fade-in delay-1">
                    <div class="img-responsive-wrapper">
                        <div class="img-responsive">
                            <div class="img-wrapper"><img src="<?= SITE . htmlspecialchars($sheetHeroimage) ?>" alt=""></div>
                        </div>
                    </div>
                    <div class="container">
                        <div class="row">
                            <div class="col-12">
                                <div class="it-hero-text-wrapper bg-dark">
                                <span class="it-category" id="categoryOBJ"></span>
                                <h1 id="title-head-service" class="h2">
                                    <span class="visually-hidden">Titolo del servizio</span>
                                </h1>
                                <p id="subtitle-head-service" ></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                <div class="container" id="infoGroup">
                    <div class="row">
                        <div class="col-12">
                            <div class="it-carousel-wrapper it-carousel-landscape-abstract-three-cols-arrow-visible">
                                <div class="splide__track">
                                    <ul class="splide__list">

                                        <?php for($i=0;$i<3;$i++): ?>

                                        <li class="splide__slide lined_slide" style="min-height: 1600px; width: 300px;">
                                            <div class="it-single-slide-wrapper h-100 p-2">
                                                <article class="it-card rounded shadow border px-5 py-4">
                                                    <h3 class="it-card-title">
                                                        <span class="skeleton skeleton-text w-75"></span>
                                                    </h3>
                                                    <div class="it-card-body">
                                                        <table class="table">
                                                            <tbody>
                                                                <?php for($j=0;$j<6;$j++): ?>
                                                                <tr>
                                                                    <th scope="row">
                                                                        <div class="skeleton" style="height:18px;width:80%;"></div>
                                                                    </th>
                                                                    <td>
                                                                        <div class="skeleton" style="height:18px;width:100%;"></div>
                                                                    </td>
                                                                </tr>

                                                                <?php endfor; ?>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </article>
                                            </div>
                                        </li>
                                        <?php endfor; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="container">
                    <div class="row justify-content-center">
                        <div class="col-12 col-lg-10"><br><br>
                            <div class="accordion" id="accordingStoricoInt">
                                <div class="accordion-item">
                                    <h2 class="accordion-header " id="headingSegnalazioni">
                                    <button class="accordion-button collapsed according-sheet-costum" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSegnalazioni" aria-expanded="false" aria-controls="collapseSegnalazioni">
                                        Segnalazioni
                                    </button>
                                    </h2>
                                    <div id="collapseSegnalazioni" class="accordion-collapse collapse" data-bs-parent="#accordingStoricoInt" role="region" aria-labelledby="headingSegnalazioni">
                                        <div class="accordion-body" id="segnOBJid" data-url="<?= htmlspecialchars(URL_SEGNALAZIONI_DATASET) ?>" data-value="<?= htmlspecialchars(strtoupper($obj_id)) ?>">
                                            
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
