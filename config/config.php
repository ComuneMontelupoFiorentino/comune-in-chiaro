<?php
// config/config.example.php — TEMPLATE: copiare come config/config.php
// e valorizzare per QUESTA installazione. Non committare config.php
// reale se contiene dati che non devono essere pubblici.
declare(strict_types=1);

return [
    'base_url'              => '/comune-in-chiaro/',
    'name_service'          => 'NOME SERVIZIO',
    'name_service_sh'       => 'NOME SERVIZIO (breve)',
    'desc_service'          => 'Descrizione del servizio',
    'version_service'       => '1.2.0 (beta)',
    'ente'                  => 'Nome Ente',

    // URL pubblico assoluto del servizio (con / finale), es.
    // 'https://www.esempio-ente.it/comune-in-chiaro/'.
    // Vuoto = si usa base_url: va bene per provare in locale.
    'site'                  => '',
    'site_pa'               => 'https://www.esempio-ente.it/',

    // Contatti e link dell'ente. Tutti facoltativi: se un valore e'
    // vuoto, l'elemento corrispondente non viene mostrato.
    'indirizzo'                 => 'Via Esempio, 1 - 00000 Nome Ente (XX)',
    'cf_piva'                   => '00000000000',
    'pec'                       => 'pec@esempio-ente.it',
    'ufficio'                   => 'Nome Ufficio',
    'ufficio_url'               => 'https://www.esempio-ente.it/ufficio/',
    'url_privacy'               => 'https://www.esempio-ente.it/privacy-policy/',
    'url_accessibilita'         => 'https://www.esempio-ente.it/dichiarazione-accessibilita/',
    'url_accessibilita_segnala' => 'https://www.esempio-ente.it/segnalazione-accessibilita/',
    'url_segnalazioni'          => 'https://www.esempio-ente.it/segnalazione-disservizio/',

    // Pagina dell'ente sul portale opendata (vuoto = dati.gov.it).
    'url_opendata'              => 'https://dati.esempio-ente.it/',

    // JSON delle segnalazioni mostrate nelle schede "sheet" (campi: id,
    // tema, stato, valore_localizzazione). Vuoto = nessuna richiesta.
    'url_segnalazioni_dataset'  => '',

    // Origine pubblica autorizzata a incorporare l'iframe embed
    // (usata in frame-ancestors). Sovrascrivibile in locale con la
    // variabile d'ambiente EMBED_PARENT_ORIGIN.
    'embed_parent_origin'   => 'https://www.esempio-ente.it/',

    // Dominio(i) extra da aggiungere a img-src nella CSP, oltre a
    // 'self' e ai tile OpenStreetMap gia' previsti nel codice.
    'csp_img_src_extra'     => 'https://www.esempio-ente.it/',

    // Dominio(i) extra da aggiungere a connect-src nella CSP.
    // Opzionale: se non serve, lasciare stringa vuota.
    'csp_connect_src_extra' => 'https://dati.esempio-ente.it',
];
