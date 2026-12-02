// Invio reale dei moduli Domus Real Estate verso l'endpoint WordPress /cms/wp-json/domus/v1/richiesta.
// Su siti statici senza backend (es. anteprima GitHub Pages) fa comunque fallback pulito alla pagina grazie-*.
(function () {
  var ENDPOINT = window.DOMUS_ENDPOINT_MODULI || (
    location.hostname === 'keryxdesign.github.io' || location.hostname === '127.0.0.1' || location.hostname === 'localhost'
      ? ''
      : '/cms/wp-json/domus/v1/richiesta'
  );

  function gestisci(form) {
    if (form.dataset.domusBound) return;
    form.dataset.domusBound = '1';

    // Campo honeypot invisibile anti-spam
    var hp = document.createElement('input');
    hp.type = 'text';
    hp.name = '_sito_web';
    hp.tabIndex = -1;
    hp.autocomplete = 'off';
    hp.setAttribute('aria-hidden', 'true');
    hp.style.cssText = 'position:absolute;left:-9999px;width:1px;height:1px;opacity:0';
    form.appendChild(hp);

    form.addEventListener('submit', function (ev) {
      if (!ENDPOINT) return; // anteprima statica: lascia proseguire il redirect GET verso grazie-*
      ev.preventDefault();

      var btn = form.querySelector('button[type="submit"]');
      var testoOrig = btn ? btn.textContent : '';
      if (btn) { btn.disabled = true; btn.textContent = 'Invio in corso…'; }

      var fd = new FormData(form);
      var payload = {
        _origine: form.getAttribute('data-origine') || document.title.split('·')[0].trim(),
        _pagina: location.href
      };
      fd.forEach(function (v, k) { payload[k] = v; });

      fetch(ENDPOINT, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      })
        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
        .then(function () { location.href = form.getAttribute('action') || '2-18-grazie-contatto.dc.html'; })
        .catch(function () {
          if (btn) { btn.disabled = false; btn.textContent = testoOrig; }
          var err = form.querySelector('.domus-form-err');
          if (!err) {
            err = document.createElement('p');
            err.className = 'small domus-form-err';
            err.style.color = '#9e2b20';
            form.appendChild(err);
          }
          err.textContent = 'Non riesco a inviare il modulo adesso. Scrivici su WhatsApp al 351 706 2449 o riprova tra poco.';
        });
    });
  }

  function avvia() {
    document.querySelectorAll('form.modulo').forEach(gestisci);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', avvia);
  else avvia();
})();
