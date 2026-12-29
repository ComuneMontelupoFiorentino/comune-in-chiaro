<?php
// Copiare questo file come config.php e compilarlo.
// config.php non e' versionato: gli aggiornamenti non lo sovrascrivono.
return [
    'name_service'    => 'NOME SERVIZIO',
    'desc_service'    => 'Descrizione del servizio',
    'version_service' => '2.0.0',
    'ente'            => 'Nome Ente',
    'site_pa'         => 'https://www.esempio-ente.it/',

    // Indirizzo del servizio: './' = la cartella di index.php.
    'base'            => './',

    // Indicazione per i motori di ricerca: 'noindex' per un sito di prova.
    'robots'          => 'index,follow',

    // Contatti e link. Se una voce e' vuota, l'elemento non viene mostrato.
    'indirizzo'       => 'Via Esempio, 1 - 00000 Nome Ente (XX)',
    'cf_piva'         => '00000000000',
    'pec'             => 'pec@esempio-ente.it',
    'ufficio'         => 'Nome Ufficio',
    'ufficio_url'     => 'https://www.esempio-ente.it/ufficio/',
    'url_segnalazioni'          => 'https://www.esempio-ente.it/segnalazione-disservizio/',
    'url_accessibilita'         => 'https://www.esempio-ente.it/dichiarazione-accessibilita/',
    'url_accessibilita_segnala' => 'https://www.esempio-ente.it/segnalazione-accessibilita/',
    'url_privacy'               => 'https://www.esempio-ente.it/privacy-policy/',
    'url_github'                => 'https://github.com/ComuneMontelupoFiorentino/comune-in-chiaro',

    // Pagina dell'ente sul portale dei dati aperti.
    'url_opendata'    => 'https://dati.esempio-ente.it/',

    // Centro delle mappe: latitudine, longitudine.
    'mappa_centro'    => [41.9028, 12.4964],

    // Cartella dove PHP salva i dati scaricati. Deve essere scrivibile da PHP
    // e non raggiungibile dal web. Se non esiste, PHP prova a crearla.
    'cache'           => __DIR__ . '/../cache',

    // Siti che possono incorporare i servizi con "allowEmbed": true (vuoto = nessuno).
    'siti_autorizzati' => ['https://www.esempio-ente.it'],

    // Statistiche: cartella scrivibile da PHP e non raggiungibile dal web ('' = spente).
    // Qui va il percorso della cartella, non true: PHP la crea da solo alla prima visita.
    // Un file CSV al mese; quelli piu' vecchi di "statistiche_mesi" vengono eliminati.
    'statistiche'      => __DIR__ . '/../statistiche',
    'statistiche_mesi' => 12,
    // true = registra anche l'IP con le ultime parti azzerate (es. 93.45.0.0).
    // Prima di attivarlo, verificarlo con il responsabile della protezione dei dati.
    'statistiche_ip'   => false,

    // I dataset si riscaricano alla prima visita dopo questi orari: scegliere
    // orari successivi agli aggiornamenti del portale.
    'aggiorna_alle'   => ['04:00'],
];
