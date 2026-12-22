{{--
    Tableaux sur tablette et mobile, pour tout le système.
    Chaque tableau sans conteneur défilant est enveloppé dans .defil-x, qui défile horizontalement
    au lieu d'écraser les colonnes ou d'être coupé par <main>.
    Sous 1180 px : en-têtes sur une ligne et largeur minimale selon le nombre de colonnes (--tmin).
    data-sans-defil sur un tableau l'exclut du traitement.
--}}
<style>
.defil-x{overflow-x:auto;overflow-y:hidden;max-width:100%;-webkit-overflow-scrolling:touch;overscroll-behavior-x:contain}
.defil-x>table{margin-bottom:0}
.defil-x::-webkit-scrollbar{height:6px}
.defil-x::-webkit-scrollbar-thumb{background:#cbd5e1;border-radius:3px}
@media(max-width:1180px){
    /* Les anciens « table{display:block;overflow-x:auto} » de chaque page cèdent la place au conteneur */
    table.tbl-r,.defil-x>table{display:table!important;overflow:visible!important}
    table.tbl-r{min-width:var(--tmin,0)}
    table.tbl-r th{white-space:nowrap}
}
/* Mobile : un bloc de grille ou de flex ne s'élargit plus au-delà de l'écran à cause de son contenu */
@media(max-width:900px){
    main div,main section,main form,main nav,main article,main fieldset,main label,main dl,main ul{min-width:0}
    main input:not([type=checkbox]):not([type=radio]),main select,main textarea{max-width:100%;box-sizing:border-box}
}
</style>
<script>
(function(){
    var LARG_COL = 96; // largeur minimale moyenne d'une colonne (px)

    function nbColonnes(t){
        var tr = t.querySelector('thead tr') || t.querySelector('tr');
        if(!tr) return 0;
        var n = 0;
        tr.querySelectorAll(':scope > th, :scope > td').forEach(function(c){
            if(getComputedStyle(c).display === 'none') return; // colonne masquée sur petit écran
            n += parseInt(c.getAttribute('colspan')) || 1;
        });
        return n;
    }

    // Un ancêtre (jusqu'à main / dialog) défile-t-il déjà horizontalement ?
    function defileDeja(t){
        for(var p = t.parentElement; p && p !== document.body; p = p.parentElement){
            var s = getComputedStyle(p).overflowX;
            if(s === 'auto' || s === 'scroll') return true;
            if(p.tagName === 'MAIN' || p.tagName === 'DIALOG') return false;
        }
        return false;
    }

    function traiter(t){
        if(t.dataset.defil || t.hasAttribute('data-sans-defil') || t.closest('aside')) return;
        t.dataset.defil = '1';
        var n = nbColonnes(t);
        if(n >= 3){
            t.classList.add('tbl-r');
            t.style.setProperty('--tmin', (n * LARG_COL) + 'px');
        }
        if(defileDeja(t)) return;
        var w = document.createElement('div');
        w.className = 'defil-x';
        // Les marges du tableau passent sur le conteneur
        var cs = getComputedStyle(t);
        if(parseFloat(cs.marginTop)) { w.style.marginTop = cs.marginTop; t.style.marginTop = '0'; }
        if(parseFloat(cs.marginBottom)) { w.style.marginBottom = cs.marginBottom; t.style.marginBottom = '0'; }
        t.parentNode.insertBefore(w, t);
        w.appendChild(t);
    }

    function tout(racine){ (racine || document).querySelectorAll('table').forEach(traiter); }
    window.tableauxDefilants = tout;

    if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function(){ tout(); });
    else tout();

    // Tableaux construits ou remplacés en JavaScript
    var attente = null;
    new MutationObserver(function(muts){
        for(var i = 0; i < muts.length; i++){
            if(muts[i].addedNodes.length){
                clearTimeout(attente);
                attente = setTimeout(tout, 60);
                return;
            }
        }
    }).observe(document.body, {childList: true, subtree: true});
})();
</script>
