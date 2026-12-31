{{--
    Blocs et tableaux translucides (« verre ») : le filigrane SOUMAFÊ de l'application se devine à travers eux.
    Les fonds sont écrits page par page (plus de 250 styles) : plutôt que de les reprendre un à un, chaque élément
    de la zone de travail au fond clair et opaque reçoit, une fois, la même teinte rendue translucide :
    - bloc de premier niveau : 65 % ;
    - posé dans un bloc déjà translucide : blanc → transparent (les épaisseurs ne s'additionnent pas), teinte → 50 % ;
    - cellules et lignes de tableau : même règle, sauf la ligne survolée, qui garde son surlignage d'origine.
    Un bloc survolé retrouve aussi son fond d'origine (effets de survol conservés).
    Restent opaques : champs, listes, éditeurs, boutons, fenêtres, menus et infobulles (positionnés), graphiques, images,
    aperçus, fonds foncés ou colorés (en-têtes bleus, pastilles), éléments marqués data-opaque ou .garder-couleurs.
--}}
<style>
.vr:not(:hover){background-color:rgba(var(--vr))!important}
tr:not(:hover)>.vr-c,tr.vr-r:not(:hover){background-color:rgba(var(--vr))!important}
</style>
<script>
(function () {
    var OPAC = 0.65, OPAC_DEDANS = 0.5;
    var EXCLUS = 'input,select,textarea,button,option,label,dialog,img,svg,canvas,iframe,video,embed,object,a,[contenteditable],.rich-editor,.garder-couleurs,[data-opaque]';
    var DEDANS = 'dialog,[contenteditable],.rich-editor,.garder-couleurs,[data-opaque],.ap-panneau .ap-corps,#notif-panel';
    var CELLULES = {TD: 1, TH: 1};

    /* Fond clair et opaque : [r, g, b], sinon null */
    function clair(bg) {
        var m = bg.match(/^rgba?\((\d+), (\d+), (\d+)(?:, ([\d.]+))?\)$/);
        if (!m || (m[4] !== undefined && +m[4] < 1)) return null;
        var c = [+m[1], +m[2], +m[3]];
        return Math.min(c[0], c[1], c[2]) >= 225 ? c : null;
    }
    function flottant(el) {
        for (var p = el; p && p.tagName !== 'MAIN'; p = p.parentElement) {
            var pos = getComputedStyle(p).position;
            if (pos === 'absolute' || pos === 'fixed') return true;
        }
        return false;
    }
    function dansVerre(el) {
        for (var p = el.parentElement; p && p.tagName !== 'MAIN'; p = p.parentElement) if (p.dataset.verre) return true;
        return false;
    }
    function traiter(el) {
        if (el.dataset.verreVu) return;
        el.dataset.verreVu = '1';
        if (el.matches(EXCLUS) || el.closest(DEDANS)) return;
        var c = clair(getComputedStyle(el).backgroundColor);
        if (!c || flottant(el)) return;
        var dedans = dansVerre(el), blanc = c[0] === 255 && c[1] === 255 && c[2] === 255;
        var a = dedans ? (blanc ? 0 : OPAC_DEDANS) : OPAC;
        el.style.setProperty('--vr', c.join(',') + ',' + a);
        el.classList.add(CELLULES[el.tagName] ? 'vr-c' : (el.tagName === 'TR' ? 'vr-r' : 'vr'));
        el.dataset.verre = '1';
    }
    function tout(racine) {
        var main = document.querySelector('main'); if (!main) return;
        var r = racine && racine.nodeType === 1 ? racine : main;
        if (r !== main && !main.contains(r)) return;
        if (r !== main) traiter(r);
        r.querySelectorAll('*').forEach(traiter);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { tout(); });
    else tout();
    // Contenu ajouté par le code (listes rechargées, aperçus, onglets) : traité à son arrivée
    var file = [], minuterie = null;
    new MutationObserver(function (ms) {
        ms.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1) file.push(n); }); });
        if (file.length && !minuterie) minuterie = setTimeout(function () { var f = file; file = []; minuterie = null; f.forEach(function (n) { if (n.isConnected) tout(n); }); }, 80);
    }).observe(document.body, {childList: true, subtree: true});
})();
</script>
