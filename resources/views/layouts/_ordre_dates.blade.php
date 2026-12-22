{{--
    Ordre des dates, pour tout le système (aucune vue à modifier) : une date de fin ou d'échéance ne précède jamais sa date de début.
    - Dans le calendrier, les jours interdits sont grisés avant toute validation : la fin reçoit min = date de début,
      la date de début reçoit max = date de fin (déjà saisie).
    - Une fin antérieure au début (début modifié après coup) est signalée sur le champ et bloque l'envoi.
    Les couples sont reconnus par le nom des champs (même formulaire, ou même fenêtre) ; un champ peut aussi déclarer
    son début avec data-debut="nom_du_champ" (plusieurs noms séparés par des virgules), ou une borne fixe avec data-min="AAAA-MM-JJ".
    Exclure un champ : data-sans-ordre.
--}}
<script>
(function(){
    /* fin → débuts possibles (le plus tardif renseigné fait foi) */
    var APRES = {
        date_fin: ['date_debut'], date_fin_reelle: ['date_debut'], date_cible: ['date_debut'],
        date_echeance: ['date_debut', 'date_pret', 'date_emprunt'], date_limite: ['date_debut'],
        echeance: ['date_debut', 'date_reunion'],
        fin: ['debut'], au: ['du'], date_au: ['date_du'],
        retour_prevu: ['date_effet'],
        date_debut_intervention: ['date_declaration'], date_cloture: ['date_debut_intervention', 'date_declaration'],
        prochaine_echeance: ['derniere_realisation'], prochaine_echeance_suivante: ['date_realisation'],
        date_echeance_emprunt: ['date_realisation', 'date_cloture', 'date_debut_intervention', 'date_declaration', 'date_paiement'],
        date_paiement: ['date_infraction'], date_expiration: ['date_document']
    };
    /* bornes hautes : un jalon intermédiaire ne dépasse pas l'échéance finale */
    var AVANT = {date_interne: ['date_limite']};

    var cle = function(el){ var n = el.name || ''; var m = n.match(/\[([^\[\]]+)\]$/); return m ? m[1] : n; };
    var portee = function(el){ return el.form || el.closest('dialog') || document; };
    var dates = function(racine){ return racine.querySelectorAll('input[type=date]:not([data-sans-ordre])'); };
    var fr = function(v){ return v.split('-').reverse().join('/'); };
    var ISO = /^\d{4}-\d{2}-\d{2}$/;
    /* Champs de date portant ces noms ; une date de début peut aussi être un champ caché (déjà saisie, rappelée dans la fenêtre) */
    function trouver(racine, noms, avecCaches){
        var r = [];
        racine.querySelectorAll(avecCaches ? 'input[type=date]:not([data-sans-ordre]),input[type=hidden][name]' : 'input[type=date]:not([data-sans-ordre])').forEach(function(x){
            if (x.disabled || noms.indexOf(cle(x)) < 0) return;
            if (x.type === 'hidden' && !ISO.test(x.value)) return;
            r.push(x);
        });
        return r;
    }
    function etiquette(el){
        var l = el.id && document.querySelector('label[for="' + CSS.escape(el.id) + '"]') || el.closest('label') || (el.parentElement && el.parentElement.querySelector('label'));
        return l ? l.textContent.replace(/\*/g, '').trim() : 'date de début';
    }
    /* Date de début d'une fin : le plus tardif des débuts renseignés, et la borne fixe éventuelle */
    function debutDe(el){
        var noms = el.dataset.debut ? el.dataset.debut.split(',') : APRES[cle(el)];
        var meilleur = null, src = null;
        if (noms) trouver(portee(el), noms, true).forEach(function(d){ if (d !== el && d.value && (!meilleur || d.value > meilleur)) { meilleur = d.value; src = d; } });
        if (el.dataset.min && (!meilleur || el.dataset.min > meilleur)) { meilleur = el.dataset.min; src = null; }
        return {v: meilleur, src: src};
    }
    function finDe(el){
        var noms = AVANT[cle(el)]; if (!noms) return null;
        var v = null; trouver(portee(el), noms).forEach(function(d){ if (d.value && (!v || d.value < v)) v = d.value; });
        return v;
    }
    /* Pose min / max (en gardant la borne d'origine du champ) et signale une fin antérieure au début */
    function borner(el){
        if (el.dataset.min0 === undefined) { el.dataset.min0 = el.getAttribute('min') || ''; el.dataset.max0 = el.getAttribute('max') || ''; }
        var d = debutDe(el), mn = el.dataset.min0;
        if (d.v && (!mn || d.v > mn)) mn = d.v;
        if (mn) el.min = mn; else el.removeAttribute('min');
        var mx = el.dataset.max0, f = finDe(el);
        // date de début : ne pas dépasser la fin déjà saisie
        var k = cle(el);
        Object.keys(APRES).forEach(function(fin){
            if (APRES[fin].indexOf(k) < 0) return;
            trouver(portee(el), [fin]).forEach(function(x){ if (x !== el && x.value && (!mx || x.value < mx) && (!x.dataset.debut || x.dataset.debut.split(',').indexOf(k) >= 0)) mx = x.value; });
        });
        if (f && (!mx || f < mx)) mx = f;
        if (mx && (!mn || mx >= mn)) el.max = mx; else if (el.dataset.max0) el.max = el.dataset.max0; else el.removeAttribute('max');
        var msg = '';
        if (el.value && d.v && el.value < d.v) msg = 'Ne peut pas précéder le ' + fr(d.v) + (d.src && d.src.type !== 'hidden' ? ' (' + etiquette(d.src).toLowerCase() + ')' : '') + '.';
        else if (el.value && f && el.value > f) msg = 'Ne peut pas dépasser le ' + fr(f) + ' (échéance).';
        el.setCustomValidity(msg);
        return !msg;
    }
    function bornerTout(racine){ var ok = true; dates(racine).forEach(function(x){ if (!borner(x)) ok = false; }); return ok; }

    // Avant l'ouverture du calendrier (focus, clic) : jours interdits grisés
    document.addEventListener('focusin', function(e){ if (e.target.matches && e.target.matches('input[type=date]:not([data-sans-ordre])')) borner(e.target); });
    document.addEventListener('pointerdown', function(e){ if (e.target.matches && e.target.matches('input[type=date]:not([data-sans-ordre])')) borner(e.target); }, true);
    // Une date change : ses partenaires sont recalculés, l'erreur s'affiche aussitôt
    document.addEventListener('change', function(e){
        var el = e.target; if (!el.matches || !el.matches('input[type=date]:not([data-sans-ordre])')) return;
        bornerTout(portee(el));
        var x = el.validationMessage ? el : [].filter.call(dates(portee(el)), function(d){ return d.value && d.validationMessage; })[0];
        if (x) x.reportValidity();
    });
    // À l'envoi : contrôle de tous les couples (y compris ceux remplis par le code)
    document.addEventListener('submit', function(e){
        var f = e.target; if (!f.querySelectorAll) return;
        if (!bornerTout(f)) {
            e.preventDefault(); e.stopImmediatePropagation();
            var x = [].filter.call(dates(f), function(d){ return d.validationMessage; })[0];
            if (x) x.reportValidity();
        }
    }, true);
    // Fenêtre ouverte (champs remplis par le code) : bornes posées tout de suite
    document.addEventListener('DOMContentLoaded', function(){
        bornerTout(document);
        new MutationObserver(function(ms){ ms.forEach(function(m){ if (m.target.open) bornerTout(m.target); }); })
            .observe(document.body, {subtree: true, attributes: true, attributeFilter: ['open']});
    });
    window.OrdreDates = {borner: borner, bornerTout: bornerTout};
})();
</script>
