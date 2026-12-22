{{--
    Mode nuit (option de l'utilisateur, mémorisée dans le navigateur).
    Les vues ont beaucoup de couleurs claires écrites en dur : plutôt que de les reprendre une à une, la page est inversée
    (clair ↔ sombre, teintes conservées) et ce qui doit garder ses vraies couleurs est ré-inversé :
    barre latérale, photos, aperçus, graphiques, avatars.
--}}
<script>
(function(){
    // Firefox applique le filtre de la page aux fenêtres modales (couche supérieure) : traitement à part, voir plus bas
    if (/firefox/i.test(navigator.userAgent)) document.documentElement.classList.add('ff');
    try { if (localStorage.getItem('mode_nuit') === '1') document.documentElement.classList.add('nuit'); } catch(e){}
})();
function basculerNuit(){
    var on = document.documentElement.classList.toggle('nuit');
    try { localStorage.setItem('mode_nuit', on ? '1' : '0'); } catch(e){}
    if (window.nuitRemarquer) window.nuitRemarquer(); // styles propres au jour ou à la nuit (rares) : nouvelle mesure
    document.querySelectorAll('.bt-nuit').forEach(function(b){ b.title = on ? 'Passer en mode jour' : 'Passer en mode nuit'; b.setAttribute('aria-pressed', on); });
}
</script>
<style>
/* Bouton jour/nuit et cloche : même boîte de 30 px, centrées sur la même ligne */
.bt-nuit,.notif-wrap{width:30px;height:30px;display:inline-flex;align-items:center;justify-content:center;flex:none;border-radius:8px}
.bt-nuit{background:none;border:none;cursor:pointer;color:var(--bleu);padding:0}
.bt-nuit:hover,.notif-wrap:hover{background:#eef4fb}
.bt-nuit svg,.notif-wrap>svg{display:block;width:20px;height:20px}
.notif-wrap #notif-badge{top:0!important;right:0!important}
.bt-nuit .soleil{display:none}
html.nuit .bt-nuit .soleil{display:block}
html.nuit .bt-nuit .lune{display:none}
@media screen{
    html.nuit{filter:invert(.9) hue-rotate(180deg);background:#fff;color-scheme:light}
    /* Ce qui garde ses vraies couleurs */
    html.nuit img,html.nuit video,html.nuit canvas,html.nuit iframe,html.nuit embed,html.nuit object,
    html.nuit .avatar,html.nuit .garder-couleurs,
    html.nuit [style*="background-image"]{filter:invert(1) hue-rotate(180deg) contrast(1.25)}
    html.nuit .avatar img,html.nuit .garder-couleurs img,html.nuit .garder-couleurs canvas,html.nuit .garder-couleurs iframe{filter:none}
    /*
     * Barre latérale : inversée avec le reste de la page, pour avoir exactement la même teinte que le fond.
     * Ses couleurs sont donc écrites « en clair » (comme une barre claire) : l'inversion les rend sombres.
     */
    html.nuit aside{background:var(--fond);color:#1e293b;border-right:1px solid var(--bord)}
    html.nuit aside a,html.nuit aside .lien-off{color:#475569}
    html.nuit aside a:hover{background:#e8eef5}
    html.nuit aside a.actif{background:#dce8f5;color:var(--accent)}
    /* Filet gauche écrit sombre : l'inversion le rend clair sur la barre sombre */
    html.nuit aside a:hover::before,html.nuit aside a.actif::before{background:#1e293b}
    html.nuit .marque,html.nuit .bas-barre{border-color:var(--bord)}
    html.nuit .cercle-logo{background:#e2e8f0;border-color:#94a3b8}
    html.nuit body.reduit aside a:hover::after{background:#334155}
    /* Ombres : une ombre noire inversée deviendrait un halo clair */
    html.nuit *{box-shadow:none!important;text-shadow:none!important}
    /* Les fenêtres modales sont dans la couche supérieure du navigateur : le filtre de la page ne les atteint pas */
    /* fond un peu plus clair que la page (surface surélevée) ; la page derrière est nettement assombrie */
    html.nuit dialog:modal{filter:invert(.9) hue-rotate(180deg);outline:1px solid #cbd5e1;background-color:#eef0f3!important}
    html.nuit dialog::backdrop{background:rgba(0,0,0,.62)!important}
    /*
     * Firefox : le filtre de la page atteint aussi la fenêtre et son voile. La fenêtre ne doit donc pas être inversée
     * une seconde fois (elle redeviendrait claire), et le voile est écrit « en clair » pour ressortir sombre.
     */
    html.nuit.ff dialog:modal{filter:none}
    html.nuit.ff dialog::backdrop{background:rgba(255,255,255,.55)!important}
    html.nuit .overlay{background:rgba(255,255,255,.4)}
    /*
     * Formulaires. Les champs sont marqués par le script ci-dessous (.nf) et gardent leurs vraies couleurs (ré-inversés) :
     * une même teinte sombre pour tous les champs, quelle que soit la vue. Indispensable aussi pour les listes déroulantes
     * et les calendriers, dessinés par le navigateur hors de la page (le filtre ne les atteint pas) : thème sombre natif.
     * Les champs transparents (édition en place) gardent leur fond (.nf-libre).
     */
    /* Champs, cases à cocher et boutons pleins (fond coloré, texte clair : vraies couleurs plutôt qu'un bleu pâle à texte sombre) */
    html.nuit .nf,html.nuit .nf-libre,html.nuit .nb-plein,
    html.nuit input:is([type=checkbox],[type=radio]){filter:invert(1) hue-rotate(180deg) contrast(1.25);color-scheme:dark}
    html.nuit .nf{background-color:#1c1e21!important;color:#e5e7eb!important;border-color:#3b3f46!important}
    html.nuit .nf-libre{color:#e5e7eb!important;background-color:transparent!important}
    html.nuit .nf::placeholder,html.nuit .nf-libre::placeholder{color:#7c838d!important;opacity:1}
    html.nuit .nf:hover{border-color:#4b5059!important}
    html.nuit .nf:focus{border-color:#4f8fd6!important;outline:2px solid rgba(79,143,214,.28)!important;outline-offset:0}
    html.nuit .nf:is(:disabled,[readonly]){background-color:#17181b!important;color:#9aa1ab!important}
    html.nuit .nf.f-ko{border-color:#ef4444!important;outline:2px solid rgba(239,68,68,.22)!important}
    html.nuit select.nf option,html.nuit select.nf optgroup{background:#1f2124;color:#e5e7eb}
    html.nuit input:is([type=checkbox],[type=radio]){accent-color:#3b82f6}
    /* Barres de défilement discrètes */
    html.nuit ::-webkit-scrollbar{width:10px;height:10px}
    html.nuit ::-webkit-scrollbar-thumb{background:#c4ccd6;border-radius:6px}
    html.nuit ::-webkit-scrollbar-track{background:#f1f5f9}
}
@media print{html.nuit{filter:none}}
</style>
<script>
/*
 * Marquage des champs et des boutons pleins, sur toute page et sur tout contenu ajouté ensuite (fenêtres, fragments AJAX).
 * Les styles d'origine sont mesurés avant marquage : la mesure vaut donc en jour comme en nuit.
 */
(function(){
    var CHAMPS = 'input:not([type=checkbox]):not([type=radio]):not([type=range]):not([type=color]):not([type=file]):not([type=hidden]):not([type=submit]):not([type=button]):not([type=reset]):not([type=image]),select,textarea';
    var BOUTONS = 'button,a,input[type=submit],input[type=button],input[type=reset],[role=button],label[class*=btn]';
    // étiquettes et pastilles (dates, statuts…) : même traitement que les boutons quand elles sont pleines
    var ETIQUETTES = 'span,strong,b,small,em,mark,time';
    var EXCLUS = 'aside,.garder-couleurs,.avatar,[data-nuit-ignorer]'; // la barre latérale a ses propres couleurs de nuit
    function rgba(c){ var m = c && c.match(/[\d.]+/g); return m ? [+m[0], +m[1], +m[2], m[3] === undefined ? 1 : +m[3]] : [0, 0, 0, 0]; }
    function lum(c){ return [c[0], c[1], c[2]].map(function(v){ v /= 255; return v <= .03928 ? v / 12.92 : Math.pow((v + .055) / 1.055, 2.4); }).reduce(function(a, v, i){ return a + v * [.2126, .7152, .0722][i]; }, 0); }
    function sat(c){ var mx = Math.max(c[0], c[1], c[2]) / 255, mn = Math.min(c[0], c[1], c[2]) / 255, l = (mx + mn) / 2; return mx === mn ? 0 : (mx - mn) / (1 - Math.abs(2 * l - 1)); }
    function champ(el){
        if (el.classList.contains('nf') || el.classList.contains('nf-libre') || el.closest(EXCLUS)) return;
        // transparent ou sans bordure (posé dans un conteneur qui fait office de champ) : seul le texte change
        var st = getComputedStyle(el), libre = rgba(st.backgroundColor)[3] < .1 || (parseFloat(st.borderTopWidth) === 0 && parseFloat(st.borderBottomWidth) === 0);
        el.classList.add(libre ? 'nf-libre' : 'nf');
    }
    function bouton(el){
        // jamais deux ré-inversions imbriquées (elles s'annuleraient)
        if (el.closest(EXCLUS) || (el.parentElement && el.parentElement.closest('.nb-plein,.nf,.nf-libre'))) { el.classList.remove('nb-plein'); return; }
        var st = getComputedStyle(el), f = rgba(st.backgroundColor), t = rgba(st.color);
        if (f[3] <= .6) { el.classList.remove('nb-plein'); return; }
        var plein = f[3] > .6 && lum(f) > .035 && lum(f) < .3 && sat(f) > .2 && lum(t) > .5;
        el.classList.toggle('nb-plein', plein);
    }
    function parcourir(racine){
        if (!racine.querySelectorAll) return;
        if (racine.matches && racine.matches(CHAMPS)) champ(racine);
        if (racine.matches && racine.matches(BOUTONS)) bouton(racine);
        racine.querySelectorAll(CHAMPS).forEach(champ);
        racine.querySelectorAll(BOUTONS).forEach(bouton);
        racine.querySelectorAll(ETIQUETTES).forEach(etiquette);
    }
    // petite étiquette pleine (pas un bloc de mise en page)
    function etiquette(el){
        if (el.offsetWidth > 320 || el.offsetHeight > 48) return;
        bouton(el);
    }
    var file = new Set(), prevu = false;
    function plus_tard(el){ file.add(el); if (!prevu) { prevu = true; requestAnimationFrame(function(){ prevu = false; var l = Array.from(file); file.clear(); l.forEach(function(e){ if (e.isConnected) parcourir(e); }); }); } }
    window.nuitRemarquer = function(){ document.querySelectorAll(BOUTONS).forEach(bouton); document.querySelectorAll(ETIQUETTES).forEach(etiquette); };
    function demarrer(){
        parcourir(document.body);
        new MutationObserver(function(ms){
            ms.forEach(function(m){
                if (m.type === 'childList') m.addedNodes.forEach(function(n){ if (n.nodeType === 1) plus_tard(n); });
                else if (m.target.matches && m.target.matches(BOUTONS + ',' + ETIQUETTES)) plus_tard(m.target); // onglet ou pastille devenu actif
            });
        }).observe(document.body, {childList: true, subtree: true, attributes: true, attributeFilter: ['class']});
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', demarrer); else demarrer();
})();
</script>
