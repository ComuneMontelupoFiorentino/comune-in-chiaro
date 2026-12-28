/**
 * head-gate.js
 * -----------------------------------------------------------------------
 * Script SINCRONO (niente defer/async) da caricare in <head>, SOLO sulle
 * pagine servizio (stessa condizione server-side che include
 * service-renderer.js).
 *
 * Aggiunge subito la classe "js-gate" a <html>, prima che il browser
 * parsi il <body> e quindi prima che dipinga elementi con classi
 * "fade-in*" gia' presenti nel markup statico (es. l'hero).
 *
 * Il CSS (comune-in-chiaro.css) usa questa classe per sospendere
 * l'animazione (animation: none) finche' non arriva anche "is-ready",
 * classe che service-renderer.js aggiunge a <html> quando lo spinner
 * globale viene nascosto (dati caricati). Solo allora l'animazione parte
 * davvero, visibile all'utente.
 *
 * Le pagine statiche (senza #service-head / senza service-renderer.js)
 * non includono questo script: "js-gate" non c'e' mai, quindi il CSS
 * applica solo la regola base e l'animazione parte come sempre.
 */
document.documentElement.classList.add('js-gate');
