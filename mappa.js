// Mappa unica della pagina: ogni pulsante che la apre dice cosa mostrare.
//   data-punti="[[lat, lon, etichetta], ...]"   punti gia' nella pagina
//   data-geojson="indirizzo"                    zone da scaricare
//   data-campo + data-link + data-popup         zone cliccabili: link + valore del campo
const finestra = document.getElementById('mappa');
const area = document.getElementById('mappa-area');
const stato = document.getElementById('mappa-stato');
const attesa = document.getElementById('mappa-attesa');
let mappa, livello, richiesta = 0;

// Etichetta come testo, mai come HTML
function testo(contenuto, link) {
  const el = document.createElement(link ? 'a' : 'span');
  el.textContent = contenuto;
  if (link) el.href = link;
  return el;
}

finestra?.addEventListener('shown.bs.modal', async (evento) => {
  const { titolo, punti, geojson, campo, link, popup, colore = '#0059b3' } = evento.relatedTarget.dataset;
  const questa = ++richiesta;
  document.getElementById('mappa-titolo').textContent = titolo;
  document.getElementById('mappa-aiuto').hidden = !campo;
  stato.textContent = '';
  attesa.hidden = Boolean(punti);

  if (!mappa) {
    mappa = L.map(area, { renderer: L.canvas({ tolerance: 8 }) }).setView(JSON.parse(area.dataset.centro), 13);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(mappa);
    mappa.on('locationfound', (e) => L.popup().setLatLng(e.latlng).setContent('Sei qui').openOn(mappa));
    mappa.on('locationerror', () => { stato.textContent = 'Posizione non disponibile.'; });
  }
  mappa.invalidateSize();
  mappa.closePopup();
  livello?.remove();

  if (punti) {
    livello = L.featureGroup(JSON.parse(punti).map(([lat, lon, nome]) => L.marker([lat, lon], { alt: nome }).bindPopup(testo(nome))));
  } else {
    try {
      const risposta = await fetch(geojson);
      if (!risposta.ok) throw new Error(risposta.status);
      const dati = await risposta.json();
      if (questa !== richiesta) return; // nel frattempo e' stata aperta un'altra mappa
      attesa.hidden = true;
      livello = L.geoJSON(dati, {
        style: { color: colore, weight: 3, fillOpacity: 0.25 },
        onEachFeature: (zona, forma) => {
          const nome = zona.properties?.[campo];
          if (nome) forma.bindPopup(testo(`${nome}: ${popup}`, link + encodeURIComponent(nome)));
        },
      });
    } catch {
      if (questa !== richiesta) return;
      attesa.hidden = true;
      stato.textContent = 'Dati della mappa non disponibili. Riprova più tardi.';
      return;
    }
  }
  livello.addTo(mappa);
  if (livello.getBounds().isValid()) mappa.fitBounds(livello.getBounds(), { padding: [30, 30], maxZoom: 17 });
});

document.getElementById('mappa-posizione')?.addEventListener('click', () => mappa.locate({ setView: true, maxZoom: 16 }));

// Se dopo un aggiornamento il link premuto non c'e' piu' o e' nascosto, il focus riparte dai
// risultati. offsetParent e' null sia per <body> (focus perso) sia per gli elementi nascosti.
document.body.addEventListener('htmx:afterSettle', () => {
  if (!document.activeElement?.offsetParent) document.getElementById('calendario')?.focus({ preventScroll: true });
});
