{{--
    Carte des opérations du parc (pannes, maintenances, pénalités) sur la période affichée, liste synchronisée
    et bilan par commune. Données : $carte (App\Services\CarteParc). Leaflet et l'habillage (KitCarte) : parc/_lieu_js.
--}}
@php $nSansLieu = array_sum($carte['sansLieu'] ?? []); @endphp
@push('styles')
<style>
.carte-filtres{display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px;margin:4px 0 12px}
.carte-filtres .cf-types{display:flex;gap:6px;flex-wrap:wrap}
.carte-filtres .cf-type{display:inline-flex;align-items:center;gap:7px;padding:5px 12px 5px 9px;border:1px solid var(--bord);border-radius:999px;background:#fff;font-size:12.5px;cursor:pointer;user-select:none;transition:background .15s,border-color .15s}
.carte-filtres .cf-type input{position:absolute;opacity:0;pointer-events:none}
.carte-filtres .cf-type i{width:9px;height:9px;border-radius:50%;background:var(--c);box-shadow:0 0 0 2px #fff,0 0 0 3px var(--c)}
.carte-filtres .cf-type:has(input:not(:checked)){color:#94a3b8;background:#f8fafc}
.carte-filtres .cf-type:has(input:not(:checked)) i{background:#fff}
.carte-filtres select{padding:6px 10px;border:1px solid var(--bord);border-radius:8px;font-size:12.5px;background:#fff}
.carte-zone{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:14px;align-items:start}
.carte-cadre{position:relative;border-radius:14px;overflow:hidden;box-shadow:0 1px 2px rgba(15,23,42,.06),0 8px 24px rgba(15,23,42,.08);border:1px solid var(--bord)}
#carte-parc{height:580px;z-index:0}
#carte-parc:fullscreen{height:100%}
/* Légende posée sur la carte */
.kc-legende{background:rgba(255,255,255,.94);backdrop-filter:blur(6px);border-radius:12px;padding:9px 12px;box-shadow:0 2px 12px rgba(15,23,42,.16);font-size:12px;color:#334155;line-height:1}
.kc-legende .kl-l{display:flex;gap:14px;align-items:center}
.kc-legende .kl-l+.kl-l{margin-top:7px;padding-top:7px;border-top:1px solid #e2e8f0;color:#64748b;font-size:11.5px}
.kc-legende span{display:inline-flex;align-items:center;gap:5px;white-space:nowrap}
.kc-legende svg{display:block}
.kc-legende .kl-pt{width:9px;height:9px;border-radius:50%;border:2px solid #475569;box-sizing:border-box}
.kc-legende .kl-pt.plein{background:#475569}
.kc-legende .kl-pt.aconf{outline:1.5px dashed #475569;outline-offset:2px;margin:0 3px}
.kc-legende .kl-zone{width:13px;height:13px;border-radius:50%;border:1.2px dashed #64748b;background:rgba(148,163,184,.15)}
.kc-legende .kc-pt-in{border-width:2px;box-shadow:0 1px 2px rgba(15,23,42,.25)}
.kc-legende .kl-sans{color:#b45309}
.kc-compte{position:absolute;top:12px;left:50%;transform:translateX(-50%);z-index:800;pointer-events:none;background:rgba(255,255,255,.94);backdrop-filter:blur(6px);border-radius:999px;padding:6px 12px;box-shadow:0 2px 12px rgba(15,23,42,.16);font-size:12px;color:#334155}
.kc-compte b{font-weight:700;color:#0f172a}
html.nuit .kc-legende,html.nuit .kc-compte{background:rgba(34,39,46,.94);color:#cbd5e1}
html.nuit .kc-legende .kl-l+.kl-l{border-top-color:#2d333b;color:#94a3b8}
html.nuit .kc-compte b{color:#fff}
html.nuit .kc-legende .kl-pt{border-color:#cbd5e1}
html.nuit .kc-legende .kl-pt.plein{background:#cbd5e1}
html.nuit .kc-legende .kl-pt.aconf{outline-color:#cbd5e1}
html.nuit .kc-legende .kl-zone{border-color:#94a3b8}
/* Liste synchronisée */
.carte-liste{border:1px solid var(--bord);border-radius:14px;background:var(--carte);max-height:580px;overflow:auto}
.carte-liste table{width:100%;border-collapse:collapse;font-size:12.5px}
.carte-liste th{position:sticky;top:0;background:var(--carte);text-align:left;font-size:11px;font-weight:600;color:var(--gris);text-transform:uppercase;padding:9px 10px;border-bottom:1px solid var(--bord);z-index:1}
.carte-liste td{padding:8px 10px;border-bottom:1px solid var(--bord);vertical-align:top}
.carte-liste tr{cursor:pointer}
.carte-liste tr:hover td,.carte-liste tr.sel td{background:#f1f5f9}
.carte-liste .cl-t{display:inline-flex;align-items:center;gap:6px}
.carte-liste .cl-t i{width:8px;height:8px;border-radius:50%;background:var(--c);flex:none}
.carte-liste .cl-sub{display:block;font-size:11.5px;color:var(--gris)}
.carte-liste td:last-child{white-space:nowrap}
.carte-vide{padding:30px 16px;text-align:center;color:var(--gris);font-size:13px}
/* Fiche d'une opération */
.cp{min-width:220px}
.cp-tete{display:flex;align-items:center;gap:7px;font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#64748b;margin-bottom:4px;padding-right:20px}
.cp-tete i{width:8px;height:8px;border-radius:50%;background:var(--c)}
.cp-titre{font-size:13.5px;font-weight:600;color:#0f172a}
html.nuit .cp-titre{color:#f8fafc}
.cp-l{color:#475569}
html.nuit .cp-l{color:#cbd5e1}
.cp-lieu{margin-top:8px;padding-top:8px;border-top:1px solid #e2e8f0;color:#475569}
html.nuit .cp-lieu{border-top-color:#2d333b;color:#cbd5e1}
.cp-etat{font-size:11.5px;color:#64748b}
.cp-etat.ok{color:#15803d}
.cp-actions{display:flex;gap:8px;margin-top:10px}
.cp-ouvrir{flex:1 1 0;box-sizing:border-box;height:30px;padding:0 10px;white-space:nowrap;background:#1e293b;border:1px solid #1e293b;color:#fff;border-radius:7px;font-size:12px;font-weight:500;cursor:pointer}
.cp-ouvrir:hover{background:#334155;border-color:#334155}
html.nuit .cp-ouvrir{background:#e2e8f0;border-color:#e2e8f0;color:#0f172a}
.cp-ouvrir.sec{background:#fff;color:#1e293b;border-color:#cbd5e1}
.cp-ouvrir.sec:hover{background:#f1f5f9}
html.nuit .cp-ouvrir.sec{background:#1e293b;color:#e2e8f0;border-color:#475569}
.cp ul{margin:6px 0 0;padding:0;list-style:none;max-height:200px;overflow:auto}
.cp li a{display:flex;align-items:center;gap:7px;padding:4px 0;color:inherit;text-decoration:none}
.cp li a:hover{color:var(--accent)}
.cp li i{width:7px;height:7px;border-radius:50%;background:var(--c);flex:none}
/* Bilan */
.carte-bilan{margin-top:18px}
.carte-bilan h3{font-size:14px;font-weight:600;color:var(--bleu);margin:0 0 8px}
.carte-bilan table{width:100%;border-collapse:collapse;font-size:12.5px;background:var(--carte);border:1px solid var(--bord);border-radius:12px;overflow:hidden}
.carte-bilan th{text-align:left;font-size:11px;font-weight:600;color:var(--gris);text-transform:uppercase;padding:8px 10px;border-bottom:1px solid var(--bord)}
.carte-bilan td{padding:7px 10px;border-bottom:1px solid var(--bord)}
.carte-bilan .num{text-align:right;white-space:nowrap}
@media(max-width:1000px){.carte-zone{grid-template-columns:1fr}#carte-parc{height:460px}.carte-liste{max-height:340px}.kc-legende .kl-l{flex-wrap:wrap;gap:6px 10px}}
</style>
@endpush

<div class="carte-filtres">
    <div class="cf-types">
        <label class="cf-type" style="--c:#e8590c"><input type="checkbox" value="panne" checked data-cf="type"><i></i> Pannes</label>
        <label class="cf-type" style="--c:#1c7ed6"><input type="checkbox" value="maintenance" checked data-cf="type"><i></i> Maintenances</label>
        <label class="cf-type" style="--c:#7048e8"><input type="checkbox" value="penalite" checked data-cf="type"><i></i> Pénalités</label>
    </div>
    <select data-cf="etat" aria-label="État">
        <option value="">Tous les états</option>
        <option value="ouvert">En cours</option>
        <option value="clos">Clôturés</option>
    </select>
    <select data-cf="vehicule" aria-label="Véhicule">
        <option value="">Tous les véhicules</option>
        @foreach($vehicules as $v)<option value="{{ $v->immatriculation }}">{{ $v->immatriculation }}</option>@endforeach
    </select>
    <select data-cf="precision" aria-label="Positions affichées">
        <option value="">Toutes les positions</option>
        <option value="confirme">Confirmées sur le terrain</option>
        <option value="aconfirmer">À confirmer</option>
    </select>
</div>

<div class="carte-zone">
    <div class="carte-cadre"><div id="carte-parc" class="garder-couleurs"></div></div>
    <div class="carte-liste">
        <table>
            <thead><tr><th>Date</th><th>Opération</th><th>Lieu</th></tr></thead>
            <tbody id="carte-lignes"></tbody>
        </table>
    </div>
</div>

<div class="carte-bilan">
    <h3>Bilan par commune</h3>
    <div style="overflow-x:auto">
    <table>
        <thead><tr><th>Commune</th><th class="num">Pannes</th><th class="num">Maintenances</th><th class="num">Pénalités</th><th class="num">Coût total</th><th class="num">Remise en service (moy.)</th></tr></thead>
        <tbody id="carte-bilan"></tbody>
    </table>
    </div>
</div>

@push('scripts')
<script>
window.CarteParc = (function(){
    var POINTS = @json($carte['points']);
    var SANS_LIEU = {{ (int) $nSansLieu }};
    var PEUT_OUVRIR = @json(!auth()->user()->aRole('direction'));
    // Couleurs des types (reprises du kit ; valeurs de secours si la bibliothèque de carte n'a pas pu se charger)
    var T = window.KitCarte ? KitCarte.TYPES : {panne: {lib: 'Panne', c: '#e8590c'}, maintenance: {lib: 'Maintenance', c: '#1c7ed6'}, penalite: {lib: 'Pénalité', c: '#7048e8'}};
    var carte = null, couche = null, halos = null, marques = {}, compteur = null, premierCadrage = true;
    var filtres = {types: ['panne', 'maintenance', 'penalite'], etat: '', vehicule: '', precision: ''};
    var fmt = function(n){ return new Intl.NumberFormat('fr-FR').format(n) + ' F'; };
    var dateFr = function(d){ return d ? d.split('-').reverse().join('/') : '—'; };
    var esc = function(t){ var e = document.createElement('div'); e.textContent = t == null ? '' : t; return e.innerHTML; };
    var cle = function(p){ return p.type + '-' + p.id; };
    var etatLieu = function(p){ return p.confirme ? 'confirmé sur le terrain' : (p.precis ? 'déclaré, à confirmer' : 'commune seulement, à localiser'); };

    function visibles(){
        return POINTS.filter(function(p){
            if (filtres.types.indexOf(p.type) < 0) return false;
            if (filtres.etat === 'ouvert' && !p.ouvert) return false;
            if (filtres.etat === 'clos' && p.ouvert) return false;
            if (filtres.vehicule && p.vehicule !== filtres.vehicule) return false;
            if (filtres.precision === 'confirme' && !p.confirme) return false;
            if (filtres.precision === 'aconfirmer' && p.confirme) return false;
            return true;
        }).sort(function(a, b){ return (b.date || '').localeCompare(a.date || ''); });
    }
    function ouvrir(type, id){
        if (carte) carte.closePopup();
        if (type === 'panne') statuerPanne(id); else if (type === 'maintenance') realiserMaint(id); else statuerPenal(id);
    }
    function fiche(p){
        var lieu = [p.commune, p.repere].filter(Boolean).join(' — ');
        // Statuer / Réaliser tant que l'opération est en cours ; le lieu se confirme quel que soit son état
        var peut = PEUT_OUVRIR && p.ouvert;
        return '<div class="cp"><div class="cp-tete" style="--c:' + T[p.type].c + '"><i></i>' + T[p.type].lib + ' · ' + esc(p.statut) + '</div>'
            + '<div class="cp-titre">' + esc(p.vehicule) + ' <span style="font-weight:400;color:#94a3b8">· ' + dateFr(p.date) + '</span></div>'
            + '<div class="cp-l">' + esc(p.titre) + '</div>'
            + (p.detail ? '<div class="cp-l" style="font-size:12px">' + esc(p.detail) + '</div>' : '')
            + (p.cout ? '<div class="cp-l"><b>' + fmt(p.cout) + '</b></div>' : '')
            + '<div class="cp-lieu">' + esc(lieu || '—') + '<div class="cp-etat' + (p.confirme ? ' ok' : '') + '">Lieu ' + etatLieu(p) + '</div></div>'
            + (PEUT_OUVRIR ? '<div class="cp-actions">'
                + '<button type="button" class="cp-ouvrir' + (peut ? ' sec' : '') + '" onclick="CarteParc.lieu(\'' + p.type + '\',' + p.id + ')">' + (p.confirme ? 'Corriger le lieu' : 'Confirmer le lieu') + '</button>'
                + (peut ? '<button type="button" class="cp-ouvrir" onclick="CarteParc.ouvrir(\'' + p.type + '\',' + p.id + ')">' + (p.type === 'maintenance' ? 'Réaliser' : 'Statuer') + '</button>' : '')
                + '</div>' : '')
            + '</div>';
    }
    function ficheGroupe(g, sousTitre){
        return '<div class="cp"><div class="cp-titre">' + esc(g[0].commune || 'Même lieu') + '</div><div class="cp-etat">' + g.length + ' opération' + (g.length > 1 ? 's' : '') + (sousTitre ? ' · ' + sousTitre : '') + '</div><ul>'
            + g.map(function(p){ return '<li><a href="#" onclick="CarteParc.voir(\'' + cle(p) + '\',true);return false" style="--c:' + T[p.type].c + '"><i></i>' + T[p.type].lib + ' · ' + esc(p.vehicule) + ' · ' + dateFr(p.date) + '</a></li>'; }).join('')
            + '</ul></div>';
    }

    /* Légende et compteur posés sur la carte */
    var Legende = window.L && L.Control.extend({
        options: {position: 'bottomleft'},
        onAdd: function(){
            var d = L.DomUtil.create('div', 'kc-legende');
            var ty = function(t){ return '<span>' + KitCarte.htmlPoint(t, true, false, 16) + T[t].lib + '</span>'; };
            d.innerHTML = '<div class="kl-l">' + ty('panne') + ty('maintenance') + ty('penalite') + '</div>'
                + '<div class="kl-l"><span><i class="kl-pt plein"></i>En cours</span><span><i class="kl-pt"></i>Clôturé</span>'
                + '<span><i class="kl-pt aconf"></i>À confirmer</span><span><i class="kl-zone"></i>Commune seule</span>'
                + (SANS_LIEU ? '<span class="kl-sans" title="Opérations de la période déclarées sans lieu">' + SANS_LIEU + ' sans lieu</span>' : '') + '</div>';
            L.DomEvent.disableClickPropagation(d);
            return d;
        }
    });

    function dessiner(){
        var pts = visibles();
        // Liste
        var corps = document.getElementById('carte-lignes');
        corps.innerHTML = pts.length ? pts.map(function(p){
            return '<tr data-k="' + cle(p) + '"><td style="white-space:nowrap">' + dateFr(p.date) + '</td><td><span class="cl-t" style="--c:' + T[p.type].c + '"><i></i><b>' + T[p.type].lib + '</b></span> · ' + esc(p.vehicule)
                + '<span class="cl-sub">' + esc(p.titre) + '</span></td><td>' + esc(p.commune || '—') + '<span class="cl-sub">' + (p.confirme ? 'confirmé' : (p.precis ? 'à confirmer' : 'à localiser')) + '</span></td></tr>';
        }).join('') : '<tr><td colspan="3" class="carte-vide">Aucune opération localisée pour ces critères.</td></tr>';
        bilan(pts);
        if (!carte) return;
        if (compteur) compteur.innerHTML = '<b>' + pts.length + '</b> opération' + (pts.length > 1 ? 's' : '');
        /*
         * Arbitrage de ce qui s'affiche (une seule position par opération, la plus fiable) :
         * - position confirmée par le gestionnaire : cercle plein, c'est l'information de référence ;
         * - position relevée à la déclaration, pas encore confirmée : cercle cerclé de pointillés ;
         * - commune seule : aucun marqueur individuel (ce serait un faux lieu exact), une zone discrète par commune.
         */
        couche.clearLayers(); halos.clearLayers(); marques = {};
        var bornes = [], groupes = {}, communes = {};
        pts.forEach(function(p){
            if (p.precis) { var k = p.lat.toFixed(5) + ',' + p.lng.toFixed(5); (groupes[k] = groupes[k] || []).push(p); }
            else { var c = p.commune || '?'; (communes[c] = communes[c] || []).push(p); }
        });
        Object.keys(groupes).forEach(function(k){
            var g = groupes[k], p0 = g[0], ll = [p0.lat, p0.lng], m;
            if (g.length === 1) {
                m = L.marker(ll, {icon: KitCarte.point(p0.type, {ouvert: p0.ouvert, aConfirmer: !p0.confirme}), title: T[p0.type].lib + ' ' + p0.vehicule, riseOnHover: true}).bindPopup(fiche(p0), {maxWidth: 300});
            } else {
                m = L.marker(ll, {icon: KitCarte.groupe(g), title: g.length + ' opérations', riseOnHover: true}).bindPopup(ficheGroupe(g), {maxWidth: 300});
            }
            m.addTo(couche);
            g.forEach(function(p){ marques[cle(p)] = {m: m, p: p, seul: g.length === 1}; });
            bornes.push(ll);
        });
        Object.keys(communes).forEach(function(c){
            var g = communes[c], ll = [g[0].lat, g[0].lng];
            KitCarte.zone(ll).addTo(halos);
            var m = L.marker(ll, {icon: KitCarte.etiquetteZone(c, g.length), title: g.length + ' déclaration(s) à localiser', zIndexOffset: -500})
                .bindPopup(ficheGroupe(g, 'À localiser sur le terrain'), {maxWidth: 300}).addTo(couche);
            g.forEach(function(p){ marques[cle(p)] = {m: m, p: p, seul: false}; });
            bornes.push(ll);
        });
        if (bornes.length) carte.flyToBounds(bornes, {paddingTopLeft: [60, 70], paddingBottomRight: [60, 120], maxZoom: 14, duration: premierCadrage ? .01 : .8});
        premierCadrage = false;
    }
    function bilan(pts){
        var parC = {};
        pts.forEach(function(p){
            var c = p.commune || 'Commune non précisée';
            var b = parC[c] = parC[c] || {panne: 0, maintenance: 0, penalite: 0, cout: 0, delais: []};
            b[p.type]++; b.cout += p.cout || 0;
            if (p.type === 'panne' && p.delai != null && !p.ouvert) b.delais.push(p.delai);
        });
        var lignes = Object.keys(parC).map(function(c){ var b = parC[c]; b.nom = c; b.total = b.panne + b.maintenance + b.penalite; return b; })
            .sort(function(a, b){ return b.total - a.total || b.cout - a.cout; });
        var z = function(n){ return n ? n : '<span style="color:#94a3b8">0</span>'; };
        document.getElementById('carte-bilan').innerHTML = lignes.length ? lignes.map(function(b){
            var moy = b.delais.length ? Math.round(b.delais.reduce(function(s, x){ return s + x; }, 0) / b.delais.length) : null;
            return '<tr><td>' + esc(b.nom) + '</td><td class="num">' + z(b.panne) + '</td><td class="num">' + z(b.maintenance) + '</td><td class="num">' + z(b.penalite)
                + '</td><td class="num">' + fmt(b.cout) + '</td><td class="num">' + (moy === null ? '—' : moy + ' j') + '</td></tr>';
        }).join('') : '<tr><td colspan="6" class="carte-vide">Rien à résumer pour ces critères.</td></tr>';
    }
    function voir(k, depuisGroupe){
        var x = marques[k]; if (!x || !carte) return;
        document.querySelectorAll('#carte-lignes tr').forEach(function(tr){ tr.classList.toggle('sel', tr.dataset.k === k); });
        carte.flyTo(x.m.getLatLng(), Math.max(carte.getZoom(), x.p.precis ? 15 : 13), {duration: .6});
        carte.once('moveend', function(){
            if (x.seul) { x.m.openPopup(); var el = x.m.getElement(); if (el) { el.classList.add('sel'); setTimeout(function(){ el.classList.remove('sel'); }, 1300); } }
            else L.popup({maxWidth: 300}).setLatLng(x.m.getLatLng()).setContent(fiche(x.p)).openOn(carte);
        });
    }

    document.querySelectorAll('[data-cf]').forEach(function(el){
        el.addEventListener('change', function(){
            filtres.types = [].filter.call(document.querySelectorAll('[data-cf=type]'), function(c){ return c.checked; }).map(function(c){ return c.value; });
            filtres.etat = document.querySelector('[data-cf=etat]').value;
            filtres.vehicule = document.querySelector('[data-cf=vehicule]').value;
            filtres.precision = document.querySelector('[data-cf=precision]').value;
            dessiner();
        });
    });
    document.getElementById('carte-lignes').addEventListener('click', function(e){ var tr = e.target.closest('tr[data-k]'); if (tr) voir(tr.dataset.k); });

    return {
        ouvrir: ouvrir, voir: voir,
        lieu: function(type, id){ if (carte) carte.closePopup(); confirmerLieu(type, id, 'carte'); },
        /* Appelé quand l'onglet devient visible : la carte a besoin de sa taille réelle */
        afficher: function(){
            if (!window.L || !window.KitCarte) {
                // Bibliothèque de carte non chargée (fichier bloqué ou introuvable sur le serveur) : le dire plutôt qu'un cadre vide
                var el = document.getElementById('carte-parc');
                if (el && !el.dataset.echec) {
                    el.dataset.echec = '1';
                    el.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;padding:24px;text-align:center;color:#64748b;font-size:13px">'
                        + 'La carte n\'a pas pu être chargée : le fichier de la bibliothèque de carte est introuvable ou bloqué par le serveur. Rechargez la page ; si le problème persiste, prévenez l\'administrateur.</div>';
                }
                return;
            }
            var premier = !carte;
            if (premier) {
                carte = KitCarte.creer('carte-parc', {pleinEcran: true});
                halos = L.layerGroup().addTo(carte);
                couche = L.layerGroup().addTo(carte);
                // Compteur centré en haut de la carte
                compteur = L.DomUtil.create('div', 'kc-compte', carte.getContainer());
                new Legende().addTo(carte);
            }
            setTimeout(function(){ carte.invalidateSize(); if (premier) dessiner(); }, 50);
        },
        init: dessiner
    };
})();
CarteParc.init();
</script>
@endpush
