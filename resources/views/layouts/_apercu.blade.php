{{--
    Aperçu dans la page, pour tout le système : jamais de fenêtre modale ni de nouvel onglet.
    Un lien <a data-apercu-doc="Titre"> ouvre le document dans un panneau inséré dans la page :
    - lien placé dans une ligne de tableau : le panneau se déplie juste sous la ligne ;
    - ailleurs : sous le bloc de la page qui contient le lien (ou dans data-apercu-cible="#id" s'il est précisé).
    Le panneau reste interactif : on fait défiler le document, on l'imprime, on le télécharge, on l'agrandit
    ou on le replie ; un autre lien le remplace, un second clic sur le même lien le referme.
    Options du lien : data-telecharger (lien de téléchargement), data-imprimer="non" (PDF : la visionneuse du navigateur
    a sa propre barre), data-image (le document est une image).
    En JavaScript : apercuDoc(declencheur, url, {titre, telecharger, sansImpression, image}).
--}}
<template id="ap-modele">
    <section class="ap-panneau" aria-label="Aperçu">
        <div class="ap-tete">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            <span class="ap-titre">Aperçu</span>
            <button type="button" class="ap-ib" data-ap="imprimer" data-sans-icone title="Imprimer ou enregistrer en PDF" aria-label="Imprimer"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg></button>
            <a class="ap-ib" data-ap="telecharger" href="#" hidden title="Télécharger" aria-label="Télécharger"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg></a>
            <button type="button" class="ap-ib" data-ap="taille" data-sans-icone title="Agrandir" aria-label="Agrandir l'aperçu"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg></button>
            <button type="button" class="ap-ib" data-ap="fermer" data-sans-icone title="Fermer l'aperçu" aria-label="Fermer l'aperçu"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
        </div>
        <div class="ap-corps">
            <div class="ap-charge"><i></i><span>Préparation de l'aperçu…</span></div>
        </div>
    </section>
</template>
<style>
.ap-panneau{background:#fff;border:1px solid var(--bord,#e2e8f0);border-radius:12px;overflow:hidden;margin:12px 0;animation:ap-ouvre .18s ease-out}
@keyframes ap-ouvre{from{opacity:0;transform:translateY(-4px)}to{opacity:1;transform:none}}
.ap-tete{display:flex;align-items:center;gap:6px;padding:8px 10px 8px 14px;border-bottom:1px solid var(--bord,#e2e8f0);font-size:13px;font-weight:600;color:var(--bleu,#1f4e79);background:#f8fafc}
.ap-tete>svg{width:16px;height:16px;flex:none}
.ap-titre{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;margin-left:4px}
.ap-ib{width:30px;height:30px;display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--bord,#e2e8f0);border-radius:8px;background:#fff;color:#334155;cursor:pointer;padding:0;flex:none}
.ap-ib:hover{border-color:var(--accent,#2e74b5);color:var(--accent,#2e74b5)}
.ap-ib[hidden]{display:none!important}
.ap-ib svg{width:15px;height:15px}
.ap-corps{position:relative;height:min(72vh,760px);min-height:420px;background:#eef2f7;transition:height .2s}
.ap-panneau.grand .ap-corps{height:calc(100vh - 110px)}
.ap-corps iframe,.ap-corps img{display:block;width:100%;height:100%;border:0;background:#eef2f7}
.ap-corps img{object-fit:contain}
.ap-charge{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;gap:10px;font-size:13px;color:#475569;background:#eef2f7}
.ap-charge[hidden]{display:none}
.ap-charge i{width:18px;height:18px;border:2px solid #cbd5e1;border-top-color:var(--accent,#2e74b5);border-radius:50%;animation:ap-tour .8s linear infinite}
@keyframes ap-tour{to{transform:rotate(360deg)}}
/* Dans un tableau : ligne dépliée sous la ligne du document */
tr.ap-ligne>td{padding:0 8px 4px!important;background:#fff!important;border-bottom:1px solid var(--bord,#e2e8f0)}
tr.ap-ligne .ap-panneau{margin:6px 0 8px}
.ap-source{background:#eef5fc!important}
@media(max-width:700px){.ap-corps{height:70vh;min-height:340px}}
</style>
<script>
(function () {
    var actif = null; // {panneau, porteur, declencheur, url}

    function fermer() {
        if (!actif) return;
        actif.porteur.remove();
        if (actif.ligne) actif.ligne.classList.remove('ap-source');
        if (actif.declencheur) actif.declencheur.setAttribute('aria-expanded', 'false');
        actif = null;
    }

    /* Bloc de la page qui contient le déclencheur : enfant direct du contenu principal */
    function blocDe(el) {
        var racine = document.querySelector('main') || document.body, b = el;
        while (b.parentElement && b.parentElement !== racine) b = b.parentElement;
        // la barre d'actions collée en bas de page (éditeur) : le panneau se place juste avant
        return b;
    }

    window.apercuDoc = function (declencheur, url, o) {
        o = o || {};
        var u = new URL(url, location.href); u.searchParams.delete('print');
        // Second clic sur le même lien : l'aperçu se replie
        if (actif && actif.declencheur === declencheur && actif.url === u.toString()) { fermer(); return; }
        fermer();

        var panneau = document.getElementById('ap-modele').content.firstElementChild.cloneNode(true);
        var porteur = panneau, ligne = declencheur && declencheur.closest('tr');
        var cible = declencheur && declencheur.dataset.apercuCible && document.querySelector(declencheur.dataset.apercuCible);
        if (cible) {
            cible.prepend(panneau);
        } else if (ligne && !ligne.closest('thead')) {
            var tr = document.createElement('tr'), td = document.createElement('td');
            tr.className = 'ap-ligne'; td.colSpan = ligne.children.length || 1;
            td.appendChild(panneau); tr.appendChild(td);
            ligne.after(tr); porteur = tr; ligne.classList.add('ap-source');
        } else if (declencheur) {
            var bloc = blocDe(declencheur);
            if (getComputedStyle(bloc).position === 'sticky' || getComputedStyle(bloc).position === 'fixed') bloc.before(panneau);
            else bloc.after(panneau);
        } else {
            (document.querySelector('main') || document.body).appendChild(panneau);
        }

        panneau.querySelector('.ap-titre').textContent = o.titre || 'Aperçu';
        panneau.setAttribute('aria-label', 'Aperçu : ' + (o.titre || 'document'));
        var dl = panneau.querySelector('[data-ap=telecharger]');
        dl.hidden = !o.telecharger; if (o.telecharger) dl.href = o.telecharger;
        panneau.querySelector('[data-ap=imprimer]').hidden = !!(o.sansImpression || o.image);

        var corps = panneau.querySelector('.ap-corps'), charge = corps.querySelector('.ap-charge');
        var vue = document.createElement(o.image ? 'img' : 'iframe');
        if (o.image) vue.alt = o.titre || ''; else vue.title = o.titre || 'Aperçu';
        vue.addEventListener('load', function () {
            charge.hidden = true;
            // Page HTML de la même origine : sa barre « Imprimer / Retour » fait doublon avec celle du panneau
            if (!o.image) try { var d = vue.contentDocument; if (d && d.body) { d.querySelectorAll('.print-bar').forEach(function (el) { el.style.display = 'none'; }); d.body.style.paddingTop = '0'; } } catch (e) {}
        });
        vue.src = u.toString();
        corps.appendChild(vue);

        panneau.addEventListener('click', function (e) {
            var b = e.target.closest('[data-ap]'); if (!b) return;
            if (b.dataset.ap === 'fermer') { var d = actif && actif.declencheur; fermer(); if (d) d.focus({preventScroll: true}); }
            else if (b.dataset.ap === 'taille') {
                var g = panneau.classList.toggle('grand');
                b.title = g ? 'Réduire' : 'Agrandir'; b.setAttribute('aria-label', g ? "Réduire l'aperçu" : "Agrandir l'aperçu");
                panneau.scrollIntoView({block: 'start', behavior: 'smooth'});
            }
            else if (b.dataset.ap === 'imprimer') { try { vue.contentWindow.focus(); vue.contentWindow.print(); } catch (e) {} }
        });

        actif = {panneau: panneau, porteur: porteur, declencheur: declencheur, url: u.toString(), ligne: porteur !== panneau ? ligne : null};
        if (declencheur) declencheur.setAttribute('aria-expanded', 'true');
        setTimeout(function () { panneau.scrollIntoView({block: 'nearest', behavior: 'smooth'}); }, 30);
    };

    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[data-apercu-doc]');
        if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button) return;
        e.preventDefault();
        apercuDoc(a, a.href, {titre: a.dataset.apercuDoc || a.title, telecharger: a.dataset.telecharger || '', sansImpression: a.dataset.imprimer === 'non', image: a.hasAttribute('data-image')});
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && actif && actif.panneau.contains(document.activeElement)) fermer(); });
})();
</script>
