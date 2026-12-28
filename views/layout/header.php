<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="robots" content="index,follow">
    <title><?= NAME_SERVICE ?> | <?= ENTE ?></title>
    <meta name="description" content="Comune in Chiaro è il portale che consente di consultare servizi e informazioni basati sugli opendata comunali">
    <meta name="theme-color" content="black">

    <!-- Favicons -->
    <link rel="shortcut icon" href="<?= SITE ?>assets/dist/favicon/favicon.ico">
    <!-- Apple Touch Icons -->
    <link rel="apple-touch-icon" href="<?= SITE ?>assets/dist/favicon/apple-touch-icon.png">
    <link rel="apple-touch-icon" sizes="57x57" href="<?= SITE ?>assets/dist/favicon/apple-icon-57x57.png">
    <link rel="apple-touch-icon" sizes="60x60" href="<?= SITE ?>assets/dist/favicon/apple-icon-60x60.png">
    <link rel="apple-touch-icon" sizes="72x72" href="<?= SITE ?>assets/dist/favicon/apple-icon-72x72.png">
    <link rel="apple-touch-icon" sizes="76x76" href="<?= SITE ?>assets/dist/favicon/apple-icon-76x76.png">
    <link rel="apple-touch-icon" sizes="114x114" href="<?= SITE ?>assets/dist/favicon/apple-icon-114x114.png">
    <link rel="apple-touch-icon" sizes="120x120" href="<?= SITE ?>assets/dist/favicon/apple-icon-120x120.png">
    <link rel="apple-touch-icon" sizes="144x144" href="<?= SITE ?>assets/dist/favicon/apple-icon-144x144.png">
    <link rel="apple-touch-icon" sizes="152x152" href="<?= SITE ?>assets/dist/favicon/apple-icon-152x152.png">
    <!-- Android / Chrome -->
    <link rel="icon" type="image/png" sizes="192x192" href="<?= SITE ?>assets/dist/favicon/android-chrome-192x192.png">
    <link rel="icon" type="image/png" sizes="512x512" href="<?= SITE ?>assets/dist/favicon/android-chrome-512x512.png">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= SITE ?>assets/dist/favicon/android-icon-192x192.png">
    <!-- Standard favicons -->
    <link rel="icon" type="image/png" sizes="32x32" href="<?= SITE ?>assets/dist/favicon/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="96x96" href="<?= SITE ?>assets/dist/favicon/favicon-96x96.png">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= SITE ?>assets/dist/favicon/favicon-16x16.png">

    <!-- Classi css -->
    <link rel="stylesheet" href="assets/dist/css/bootstrap-italia.min.css">
    <link rel="stylesheet" href="assets/dist/css/bootstrap-italia.min.css.map">
    <link rel="stylesheet" href="assets/dist/css/comune-in-chiaro.css?v=10">

    <?php
    // controllo se includere css per skeleton-loader
    $skeletonFile = ROOT . "/assets/dist/css/loading/skeleton-load-{$customCss}.css";
    if (file_exists($skeletonFile)) { 
    ?>
    <link rel="stylesheet" href="<?= SITE ?>assets/dist/css/loading/skeleton-load-<?= htmlspecialchars($customCss) ?>.css?v=<?= filemtime($skeletonFile) ?>">
    <?php } ?>

    <?php if ($useLeaflet) { ?>
        <link rel="stylesheet" href="<?= SITE ?>assets/dist/leaflet/leaflet.css">
        <script src="<?= SITE ?>assets/dist/leaflet/leaflet.js"></script>
        <script src="<?= SITE ?>assets/dist/turf/turf.js"></script>
    <?php } ?>

    <?php if ($useScan) { ?>
        <script src="<?= SITE ?>assets/dist/html5-qrcode-master/html5-qrcode.min.js"></script>
    <?php } ?>

    <?php if ($isServiceValid || $isSheetValid) { ?>
	<script src="<?= SITE ?>assets/dist/js/loader/head-gate.js?v=2"></script>
    <?php } ?>

    <style>
    
    </style>
</head>
<body data-base-url="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>">

     <a class="visually-hidden-focusable skip-link" href="#main-content">Salta al contenuto principale</a>

    <header class="it-header-wrapper" data-bs-target="#main-navigation">
        
        <div class="it-header-slim-wrapper">
            <div class="container">
                <div class="row">
                    <div class="col-12">
                        <div class="it-header-slim-wrapper-content">
                            <a class="d-none d-md-inline navbar-brand" target="_blank" href="<?= htmlspecialchars(SITE_PA) ?>" > <?= ENTE ?></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    
        <div class="it-nav-wrapper">
            <div class="it-header-center-wrapper custom-header-small">
                <div class="container">
                    <div class="row">
                        <div class="col-12">
                            <div class="it-header-center-content-wrapper d-flex align-items-center justify-content-center justify-content-lg-between">

                                <button class="navbar-toggler burger-menu d-lg-none" type="button" aria-label="Mostra/Nascondi la navigazione" data-bs-toggle="navbarcollapsible" data-bs-target="#main-navigation">
                                    <svg class="icon" aria-hidden="true" focusable="false"><use href="assets/dist/svg/sprites.svg#it-burger"></use></svg>
                                </button>
                                
                                <div class="it-brand-wrapper">
                                    <a href="<?= SITE ?>" class="d-flex align-items-center text-decoration-none" title="<?= ENTE ?>">
                                        <div class="me-2 flex-shrink-0" style="height:64px;">
                                            <img src="<?= SITE ?>assets/dist/logo.png" alt="" class="h-100 img-brand" style="object-fit:contain;">
                                        </div>
                                        <div>
                                            <div class="d-none d-md-block header-block-brand" >
                                                <div class="it-brand-title"><?= NAME_SERVICE ?></div>
                                                <div class="it-brand-tagline"><?= DESC_SERVICE ?></div>
                                            </div>
                                            <div class="d-block d-md-none">
                                                <div class="it-brand-title" style="font-size: 20px; line-height: 1.1;">
                                                    <?= NAME_SERVICE_SH ?>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                </div>

                                <?php if ($main === 'home') { ?>
                                
                                <button class="search-link rounded-icon" data-bs-toggle="modal" data-bs-target="#search-modal" aria-label="Cerca servizio">
                                    <svg class="icon icon-search-home" aria-hidden="true" focusable="false"><use href="assets/dist/svg/sprites.svg#it-search"></use></svg>
                                </button>

                                <?php } ?>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </header>

    <div class="it-header-navbar-wrapper theme-dark-mobile">
        <div class="container-xxl">
            <div class="row">
                <div class="col-12">
                    <nav class="navbar navbar-expand-lg has-megamenu" aria-label="Navigazione principale">
                        
                        <div class="navbar-collapsable" id="main-navigation" tabindex="-1">
                            <div class="close-div">
                                <button class="btn close-menu" type="button">
                                    <span class="visually-hidden">Nascondi la navigazione</span>
                                    <svg class="icon" aria-hidden="true" focusable="false"><use href="assets/dist/svg/sprites.svg#it-close-big"></use></svg>
                                </button>
                            </div>
                            <div class="menu-wrapper">
                                <a class="logo-hamburger d-lg-none" href="<?= htmlspecialchars(SITE_PA) ?>" title="menu">
                                    <div class="it-brand-text">
                                        <div class="it-brand-title-custom"><?= ENTE ?></div>
                                    </div>
                                </a>
                                <ul class="navbar-nav">
                                    <li class="nav-item">
                                        <a class="nav-link <?= isActiveMain('home', $main) ?>" href="<?= SITE ?>" aria-current="page" title="Home"><span>Home</span></a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link <?= isActiveMain('about', $main) ?>" href="<?= SITE ?>?main=about" title="Cos'è"><span>Cos'è</span></a>
                                    </li>
                                </ul>
                            </div>
                        </div>

                    </nav>
                </div>
            </div>
        </div>
    </div>

    <?php if ($main === 'home') { ?>

    <div class="modal it-dialog-scrollable fade" role="dialog" id="search-modal" tabindex="-1" aria-labelledby="modalrightTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-right" role="document">
            <div class="modal-content">
                
                <div class="modal-header">
                    <p class="modal-title h5" id="modalrightTitle">Cerca servizio</p>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Chiudi finestra modale">
                        <svg class="icon" aria-hidden="true" focusable="false"><use href="assets/dist/svg/sprites.svg#it-close"></use></svg>
                    </button>
                </div>
                
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12">
                            
                            <div class="form-group mt-4" role="search" aria-labelledby="modalrightTitle">
                                <div class="input-group">
                                    <div class="input-group-text">
                                        <svg class="icon" aria-hidden="true" focusable="false"><use href="assets/dist/svg/sprites.svg#it-search"></use></svg>
                                    </div>
                                    <label for="searchService" class="active">Parola chiave</label>
                                    <input type="text" class="form-control" id="searchService" autocomplete="off">
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button class="btn btn-primary btn-sm" type="button">Cerca</button>
                </div>

            </div>
        </div>
    </div>

    <?php } ?>

    <div id="service-head" data-service="<?= htmlspecialchars($serviceAllowed ?? '') ?>" data-url="<?= htmlspecialchars($servicesUrl) ?>"></div>
