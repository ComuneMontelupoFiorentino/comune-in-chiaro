<div id="spinnerLoadService" class="page-loader-overlay"></div>
<section id="main-content">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10"><br>
                <?php if ($useBreadCrumb) { ?>
                <div class="cmp-breadcrumbs " role="navigation">
                    <nav class="breadcrumb-container" aria-label="breadcrumb">
                        <ol class="breadcrumb p-0">
                            <li class="breadcrumb-item trail-begin">
                                <a href="<?= BASE_URL ?>" title="Home">Home</a>
                            </li>
                            <li class="breadcrumb-item active">
                                <span class="separator">/
                                </span>
                            </li>
                            <li class="breadcrumb-item active">
                                <span class="separator"><?= strtoupper(str_replace('-', ' ', $service)) ?></span>
                            </li>
                        </ol>
                    </nav>
                </div><br>
                <?php } ?>
                
                <h1 id="title-head-service" class="fade-in-left delay-2">
			        <span class="visually-hidden">Titolo del servizio</span>
		        </h1>
                <p id="subtitle-head-service" class="fade-in-left delay-2"></p>
                <div id="alertMessageService" class="alert fade-in delay-1" role="alert" style="display:none;"></div>
                <p id="last_update" class="text-muted small mb-3 text-end fade-in-right delay-1"></p>
            </div> 
        </div>
    </div>
</section>
