// Copia il codice e abilita "Continua" verso il modulo di segnalazione.
const campo = document.getElementById('idOBJ');
const continua = document.getElementById('continueToSegn');

document.getElementById('btnCopy')?.addEventListener('click', async () => {
  campo.select();
  try {
    await navigator.clipboard.writeText(campo.value);
  } catch {
    document.execCommand('copy'); // browser vecchi o pagina non HTTPS
  }
  document.getElementById('esitoCopia').textContent = 'Codice copiato';
  continua.disabled = false;
});
continua?.addEventListener('click', () => { location.href = continua.dataset.url; });
