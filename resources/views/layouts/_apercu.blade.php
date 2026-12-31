{{--
    Aperçu dans la page : aucun aperçu n'ouvre d'onglet. Tout lien portant data-apercu s'affiche ici, dans une fenêtre
    (PDF généré ou version imprimable). data-apercu = titre affiché ; data-telecharger = lien de téléchargement facultatif.
--}}
<dialog class="ap-fenetre" id="ap-fenetre" aria-labelledby="ap-titre">
    <div class="ap-tete">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        <span id="ap-titre">Aperçu</span>
        <button type="button" class="ap-ib" id="ap-imprimer" data-sans-icone title="Imprimer ou enregistrer en PDF" aria-label="Imprimer"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg></button>
        <a class="ap-ib" id="ap-telecharger" href="#" hidden title="Télécharger" aria-label="Télécharger"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg></a>
        <button type="button" class="ap-ib" data-sans-icone title="Fermer" aria-label="Fermer" onclick="document.getElementById('ap-fenetre').close()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
    </div>
    <div class="ap-corps">
        <div class="ap-charge" id="ap-charge"><i></i><span>Préparation de l'aperçu…</span></div>
        <iframe id="ap-cadre" title="Aperçu"></iframe>
    </div>
</dialog>
<style>
.ap-fenetre{width:min(1180px,96vw);height:92vh;max-height:92vh;padding:0;border:none;border-radius:12px;overflow:hidden;background:#fff}
.ap-fenetre[open]{display:flex;flex-direction:column}
.ap-fenetre::backdrop{background:rgba(15,23,42,.6)}
.ap-tete{display:flex;align-items:center;gap:6px;padding:9px 12px 9px 16px;border-bottom:1px solid var(--bord,#e2e8f0);font-size:13.5px;font-weight:600;color:var(--bleu,#1f4e79)}
.ap-tete>svg{width:17px;height:17px;flex:none}
.ap-tete span{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;margin-left:4px}
.ap-ib{width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--bord,#e2e8f0);border-radius:8px;background:#fff;color:#334155;cursor:pointer;padding:0;flex:none}
.ap-ib:hover{border-color:var(--accent,#2e74b5);color:var(--accent,#2e74b5)}
.ap-ib[hidden]{display:none!important}
.ap-ib svg{width:16px;height:16px}
.ap-corps{position:relative;flex:1;min-height:0;background:#eef2f7}
.ap-corps iframe{display:block;width:100%;height:100%;border:0;background:#eef2f7}
.ap-charge{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;gap:10px;font-size:13px;color:#475569;background:#eef2f7}
.ap-charge[hidden]{display:none}
.ap-charge i{width:18px;height:18px;border:2px solid #cbd5e1;border-top-color:var(--accent,#2e74b5);border-radius:50%;animation:ap-tour .8s linear infinite}
@keyframes ap-tour{to{transform:rotate(360deg)}}
@media(max-width:700px){.ap-fenetre{width:100vw;height:100vh;max-height:100vh;max-width:100vw;border-radius:0}}
</style>
<script>
(function () {
    var dlg = document.getElementById('ap-fenetre'), cadre = document.getElementById('ap-cadre'), charge = document.getElementById('ap-charge');
    window.ouvrirApercu = function (url, titre, telecharger, sansImpression) {
        // Une page d'impression ne se lance pas d'elle-même : l'impression passe par le bouton de la fenêtre
        var u = new URL(url, location.href); u.searchParams.delete('print');
        document.getElementById('ap-titre').textContent = titre || 'Aperçu';
        cadre.title = titre || 'Aperçu';
        var dl = document.getElementById('ap-telecharger');
        dl.hidden = !telecharger; if (telecharger) dl.href = telecharger;
        // Un PDF a déjà sa propre barre (impression, téléchargement) dans la visionneuse du navigateur
        document.getElementById('ap-imprimer').hidden = !!sansImpression;
        charge.hidden = false;
        cadre.src = u.toString();
        dlg.showModal();
    };
    cadre.addEventListener('load', function () {
        if (!cadre.src || cadre.src === 'about:blank') return;
        charge.hidden = true;
        // Page HTML de la même origine : sa barre « Imprimer / Retour » fait doublon avec la fenêtre
        try { var d = cadre.contentDocument; if (d && d.body) d.querySelectorAll('.print-bar,.no-print-cadre').forEach(function (el) { el.style.display = 'none'; }), d.body.style.paddingTop = '0'; } catch (e) {}
    });
    dlg.addEventListener('close', function () { cadre.src = 'about:blank'; });
    document.getElementById('ap-imprimer').addEventListener('click', function () {
        try { cadre.contentWindow.focus(); cadre.contentWindow.print(); } catch (e) {}
    });
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[data-apercu]');
        if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button) return;
        e.preventDefault();
        ouvrirApercu(a.href, a.dataset.apercu || a.title, a.dataset.telecharger || '', a.dataset.imprimer === 'non');
    });
})();
</script>
