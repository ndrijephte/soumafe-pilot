{{--
    Sélection multiple dans les longues listes du parc (administrateur et chargé des opérations).
    Sans toucher aux tableaux : un bouton « Sélection multiple » s'ajoute à la barre de filtres de chaque liste
    dont les lignes portent une suppression ; une case apparaît alors en tête de chaque ligne, et une barre
    d'action en bas de l'écran propose de supprimer la sélection (motif unique, journalisé pour chaque élément).
    Le serveur supprime chaque élément par sa suppression habituelle (ParcController::supprimerSelection).
--}}
@push('styles')
<style>
.sel-bouton{margin-left:auto}
.sel-bouton.actif{background:var(--bleu);color:#fff;border-color:var(--bleu)}
.sel-case{display:none;position:absolute;left:12px;top:50%;transform:translateY(-50%);width:16px;height:16px;margin:0;accent-color:var(--accent);cursor:pointer}
.sel-mode .sel-case{display:block}
.sel-mode [data-sel-ligne] > td:first-child{position:relative;padding-left:38px}
.sel-mode [data-sel-ligne]{cursor:pointer}
.sel-mode [data-sel-ligne].sel-coche > td{background:#eef5fc}
.sel-barre{position:fixed;left:50%;bottom:18px;transform:translateX(-50%);z-index:60;display:none;align-items:center;gap:10px;
    background:#0f172a;color:#e2e8f0;border-radius:12px;padding:8px 10px 8px 16px;box-shadow:0 10px 30px rgba(15,23,42,.3);font-size:13px;white-space:nowrap}
.sel-barre.ouverte{display:flex}
.sel-barre b{color:#fff}
.sel-barre button{border:none;border-radius:8px;padding:6px 12px;font-size:12.5px;cursor:pointer;background:transparent;color:#cbd5e1}
.sel-barre button:hover{background:rgba(255,255,255,.08);color:#fff}
.sel-barre .sel-suppr{background:#dc2626;color:#fff;font-weight:600}
.sel-barre .sel-suppr:hover{background:#b91c1c}
.sel-barre .sel-suppr:disabled{opacity:.45;cursor:default}
#dlg-sel-suppr ul{margin:8px 0 0;padding-left:18px;max-height:160px;overflow:auto;font-size:12.5px;color:var(--gris)}
</style>
@endpush

<div class="sel-barre" id="sel-barre" role="toolbar" aria-label="Sélection multiple">
    <span><b id="sel-n">0</b> <span id="sel-lib">sélectionné</span></span>
    <button type="button" onclick="Selection.tout()">Tout sélectionner</button>
    <button type="button" onclick="Selection.vider()">Désélectionner</button>
    <button type="button" class="sel-suppr" id="sel-suppr" onclick="Selection.demander()" disabled>Supprimer</button>
    <button type="button" onclick="Selection.quitter()" aria-label="Quitter la sélection">Terminer</button>
</div>

<dialog id="dlg-sel-suppr">
<h3 id="sel-titre">Supprimer la sélection</h3>
<form method="POST" action="{{ route('parc.suppression.groupee') }}" id="form-sel-suppr">
    @csrf
    <input type="hidden" name="type" id="sel-type">
    <div id="sel-ids"></div>
    <p style="margin:0;font-size:12.5px;color:var(--gris)">Chaque élément est supprimé comme s'il l'était seul (contrôles, journal d'audit, écritures liées). L'opération est définitive.</p>
    <ul id="sel-apercu"></ul>
    <div style="margin-top:12px"><label>Motif de la suppression <span class="req">*</span></label>
        <textarea name="motif_suppression" rows="2" minlength="5" maxlength="400" required placeholder="Ex. : doublons saisis par erreur"></textarea></div>
    <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end">
        <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
        <button class="btn" style="background:var(--ko);border-color:var(--ko)" id="sel-valider">Supprimer</button>
    </div>
</form>
</dialog>

@push('scripts')
<script>
window.Selection = (function(){
    // Listes prises en charge (segment de l'URL de suppression) et leur libellé
    // [singulier, pluriel, féminin]
    var TYPES = {pannes: ['panne', 'pannes', 1], recettes: ['recette', 'recettes', 1], maintenances: ['échéance', 'échéances', 1],
        penalites: ['pénalité', 'pénalités', 1], recouvrements: ['recouvrement', 'recouvrements', 0], depenses: ['dépense', 'dépenses', 1],
        emprunts: ['emprunt', 'emprunts', 0], prets: ['prêt', 'prêts', 0], ressources: ['ressource', 'ressources', 1]};
    var MIN_LIGNES = 2;            // en dessous, la suppression ligne par ligne suffit
    var actif = null;              // conteneur de la liste en cours de sélection
    var barre = document.getElementById('sel-barre');

    /* Ligne supprimable : un formulaire DELETE vers /parc/<type>/<id> */
    function infoLigne(tr){
        var f = tr.querySelector('form input[name="_method"][value="DELETE"]'); f = f && f.form; if (!f) return null;
        var m = (f.getAttribute('action') || '').match(/\/parc\/([a-z]+)\/(\d+)(?:[?#]|$)/); if (!m || !TYPES[m[1]]) return null;
        return {type: m[1], id: m[2]};
    }
    function lignes(cont){ return [].slice.call(cont.querySelectorAll('[data-sel-ligne]')); }
    function visibles(cont){ return lignes(cont).filter(function(tr){ return tr.offsetParent !== null; }); }
    function cochees(cont){ return lignes(cont).filter(function(tr){ return tr.classList.contains('sel-coche'); }); }
    function libelle(tr){
        var t = [].slice.call(tr.cells || []).slice(0, 3).map(function(td){ return td.innerText.trim().split('\n')[0]; }).filter(Boolean).join(' · ');
        return t.length > 90 ? t.slice(0, 89) + '…' : t;
    }

    function preparer(cont){
        var trouvees = 0, type = null;
        cont.querySelectorAll('tr').forEach(function(tr){
            var i = infoLigne(tr); if (!i) return;
            if (type && type !== i.type) return;          // une seule nature d'élément par liste
            type = i.type; trouvees++;
            tr.dataset.selLigne = i.id;
            var td = tr.cells[0]; if (!td || td.querySelector('.sel-case')) return;
            var c = document.createElement('input'); c.type = 'checkbox'; c.className = 'sel-case'; c.setAttribute('aria-label', 'Sélectionner');
            c.addEventListener('click', function(e){ e.stopPropagation(); basculer(tr, c.checked); });
            td.insertBefore(c, td.firstChild);
        });
        if (trouvees < MIN_LIGNES) { lignes(cont).forEach(function(tr){ delete tr.dataset.selLigne; var c = tr.querySelector('.sel-case'); if (c) c.remove(); }); return null; }
        cont.dataset.selType = type;
        return type;
    }
    function basculer(tr, oui){
        tr.classList.toggle('sel-coche', oui);
        var c = tr.querySelector('.sel-case'); if (c) c.checked = oui;
        maj();
    }
    function maj(){
        if (!actif) return;
        var n = cochees(actif).length, t = TYPES[actif.dataset.selType];
        document.getElementById('sel-n').textContent = n;
        document.getElementById('sel-lib').textContent = (n > 1 ? t[1] : t[0]) + ' sélectionné' + (t[2] ? 'e' : '') + (n > 1 ? 's' : '');
        document.getElementById('sel-suppr').disabled = !n;
    }
    function entrer(cont, btn){
        if (actif && actif !== cont) quitter();
        // Liste dans une fenêtre (historique des recettes) : la barre doit être dans la fenêtre pour rester cliquable
        var dlg = cont.closest('dialog');
        (dlg || document.body).appendChild(barre);
        if (dlg) dlg.addEventListener('close', function(){ if (actif === cont) quitter(); }, {once: true});
        actif = cont; cont.classList.add('sel-mode'); btn.classList.add('actif'); btn.textContent = 'Sélection en cours';
        barre.classList.add('ouverte'); maj();
    }
    function quitter(){
        if (!actif) return;
        lignes(actif).forEach(function(tr){ tr.classList.remove('sel-coche'); var c = tr.querySelector('.sel-case'); if (c) c.checked = false; });
        actif.classList.remove('sel-mode');
        var b = document.querySelector('.sel-bouton[data-cible="' + actif.id + '"]'); if (b) { b.classList.remove('actif'); b.textContent = 'Sélection multiple'; }
        actif = null; barre.classList.remove('ouverte');
    }

    // Un clic sur une ligne la coche (hors boutons, liens et champs)
    document.addEventListener('click', function(e){
        if (!actif) return;
        var tr = e.target.closest('[data-sel-ligne]'); if (!tr || !actif.contains(tr)) return;
        if (e.target.closest('a,button,input,select,textarea,label,form')) return;
        e.preventDefault(); e.stopPropagation();
        basculer(tr, !tr.classList.contains('sel-coche'));
    }, true);
    document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && actif && !document.querySelector('dialog[open]')) quitter(); });

    // Bouton « Sélection multiple » dans la barre de filtres des listes concernées
    document.querySelectorAll('.filtre-bar[data-cible]').forEach(function(bar){
        var cont = document.getElementById(bar.dataset.cible); if (!cont || !preparer(cont)) return;
        var b = document.createElement('button'); b.type = 'button'; b.className = 'btn sm sec sel-bouton'; b.dataset.cible = cont.id;
        b.textContent = 'Sélection multiple'; b.title = 'Cocher plusieurs lignes pour les supprimer en une fois';
        b.addEventListener('click', function(){ actif === cont ? quitter() : entrer(cont, b); });
        bar.appendChild(b);
    });

    return {
        tout: function(){ if (actif) visibles(actif).forEach(function(tr){ basculer(tr, true); }); },
        vider: function(){ if (actif) lignes(actif).forEach(function(tr){ basculer(tr, false); }); },
        quitter: quitter,
        demander: function(){
            if (!actif) return;
            var sel = cochees(actif), t = TYPES[actif.dataset.selType]; if (!sel.length) return;
            document.getElementById('sel-type').value = actif.dataset.selType;
            document.getElementById('sel-ids').innerHTML = sel.map(function(tr){ return '<input type="hidden" name="ids[]" value="' + tr.dataset.selLigne + '">'; }).join('');
            document.getElementById('sel-titre').textContent = 'Supprimer ' + sel.length + ' ' + (sel.length > 1 ? t[1] : t[0]) + ' ?';
            document.getElementById('sel-valider').textContent = 'Supprimer ' + sel.length + ' ' + (sel.length > 1 ? t[1] : t[0]);
            var ap = document.getElementById('sel-apercu'); ap.innerHTML = '';
            sel.slice(0, 12).forEach(function(tr){ var li = document.createElement('li'); li.textContent = libelle(tr); ap.appendChild(li); });
            if (sel.length > 12) { var li = document.createElement('li'); li.textContent = '… et ' + (sel.length - 12) + ' autre(s)'; ap.appendChild(li); }
            var d = document.getElementById('dlg-sel-suppr'); d.querySelector('textarea').value = ''; d.showModal();
        }
    };
})();
</script>
@endpush
