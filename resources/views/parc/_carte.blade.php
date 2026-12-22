{{--
    Carte des opérations du parc, en deux usages :
    - « À traiter » : ce qui attend une action (pannes ouvertes, pénalités non soldées, entretiens dus sous 7 jours), le plus ancien d'abord,
      avec l'action du workflow (statuer, réaliser, indiquer / confirmer le lieu) ; les opérations sans lieu restent listées, hors carte ;
    - « Bilan de la période » : un cercle par commune (nombre d'opérations, part de chaque type) et le tableau des communes (coût, délai de remise en service).
    Données : $carte (App\Services\CarteParc). Leaflet et l'habillage (KitCarte) : parc/_lieu_js.
--}}
@push('styles')
<style>
/* Barre : usage de la carte, types, véhicule */
.carte-barre{display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px;margin:4px 0 12px}
.cf-mode{display:inline-flex;background:#f1f5f9;border-radius:10px;padding:3px;gap:2px}
.cf-mode button{border:none;background:none;padding:6px 14px;border-radius:8px;font:inherit;font-size:12.5px;color:#475569;cursor:pointer;display:inline-flex;align-items:center;gap:6px}
.cf-mode button b{font-weight:600;font-size:11px;background:#e2e8f0;color:#334155;border-radius:999px;padding:1px 7px}
.cf-mode button.actif{background:#fff;color:#12355B;font-weight:600;box-shadow:0 1px 3px rgba(15,23,42,.12)}
.cf-mode button.actif b{background:#dbeafe;color:#1d4ed8}
.cf-types{display:flex;gap:6px;flex-wrap:wrap}
.cf-type{position:relative;display:inline-flex;align-items:center;gap:7px;padding:5px 12px 5px 9px;border:1px solid var(--bord);border-radius:999px;background:#fff;font-size:12.5px;cursor:pointer;user-select:none}
.cf-type input{position:absolute;opacity:0;pointer-events:none}
.cf-type i{width:9px;height:9px;border-radius:50%;background:var(--c)}
.cf-type:has(input:not(:checked)){color:#94a3b8;background:#f8fafc}
.cf-type:has(input:not(:checked)) i{background:#cbd5e1}
/* Puce « Lieux à confirmer » : inactive par défaut, s'allume quand on l'active */
.cf-aconf{margin-left:4px}
.cf-aconf i.kl-pt-aconf,.cf-aconf:has(input:not(:checked)) i.kl-pt-aconf{width:8px;height:8px;background:none;border:2px solid currentColor;outline:1.5px dashed currentColor;outline-offset:2px;margin:0 3px}
.cf-aconf b{font-weight:600;font-size:11px;background:#e2e8f0;color:#334155;border-radius:999px;padding:1px 7px}
.cf-aconf:has(input:checked){background:#fff7ed;border-color:#fdba74;color:#9a3412}
.cf-aconf:has(input:checked) b{background:#fed7aa;color:#9a3412}
.carte-barre select[data-cf=etat]{margin-left:0}
.carte-barre select{padding:6px 10px;border:1px solid var(--bord);border-radius:8px;font-size:12.5px;background:#fff;margin-left:auto}
.carte-zone{display:grid;grid-template-columns:minmax(0,1fr) 380px;gap:14px;align-items:start}
.carte-cadre{position:relative;border-radius:14px;overflow:hidden;box-shadow:0 1px 2px rgba(15,23,42,.06),0 8px 24px rgba(15,23,42,.08);border:1px solid var(--bord)}
#carte-parc{height:580px;z-index:0}
#carte-parc:fullscreen{height:100%}
.carte-vide-map{position:absolute;left:0;right:0;top:50%;transform:translateY(-50%);z-index:700;pointer-events:none;text-align:center}
.carte-vide-map span{display:inline-block;background:rgba(255,255,255,.95);border-radius:12px;padding:10px 16px;box-shadow:0 2px 12px rgba(15,23,42,.14);font-size:12.5px;color:#475569;max-width:320px}
/* Légende et compteur posés sur la carte */
.kc-legende{background:rgba(255,255,255,.94);backdrop-filter:blur(6px);border-radius:12px;padding:9px 12px;box-shadow:0 2px 12px rgba(15,23,42,.16);font-size:12px;color:#334155;line-height:1}
.kc-legende .kl-l{display:flex;gap:14px;align-items:center}
.kc-legende .kl-l+.kl-l{margin-top:7px;padding-top:7px;border-top:1px solid #e2e8f0;color:#64748b;font-size:11.5px}
.kc-legende span{display:inline-flex;align-items:center;gap:5px;white-space:nowrap}
.kc-legende svg{display:block}
.kc-legende .kl-pt{width:9px;height:9px;border-radius:50%;border:2px solid #475569;box-sizing:border-box}
.kc-legende .kl-pt.aconf{outline:1.5px dashed #475569;outline-offset:2px;margin:0 3px}
.kc-legende .kl-zone{width:13px;height:13px;border-radius:50%;border:1.2px dashed #64748b;background:rgba(148,163,184,.15)}
.kc-legende .kc-pt-in{border-width:2px;box-shadow:0 1px 2px rgba(15,23,42,.25)}
.kc-compte{position:absolute;top:12px;left:50%;transform:translateX(-50%);z-index:800;pointer-events:none;background:rgba(255,255,255,.94);backdrop-filter:blur(6px);border-radius:999px;padding:6px 12px;box-shadow:0 2px 12px rgba(15,23,42,.16);font-size:12px;color:#334155;white-space:nowrap}
.kc-compte b{font-weight:700;color:#0f172a}
html.nuit .kc-legende,html.nuit .kc-compte,html.nuit .carte-vide-map span{background:rgba(34,39,46,.94);color:#cbd5e1}
html.nuit .kc-legende .kl-l+.kl-l{border-top-color:#2d333b;color:#94a3b8}
html.nuit .kc-compte b{color:#fff}
html.nuit .kc-legende .kl-pt{border-color:#cbd5e1}
html.nuit .kc-legende .kl-pt.aconf{outline-color:#cbd5e1}
html.nuit .kc-legende .kl-zone{border-color:#94a3b8}
/* Panneau latéral */
.carte-cote{border:1px solid var(--bord);border-radius:14px;background:var(--carte);height:580px;display:flex;flex-direction:column;overflow:hidden}
.cc-tete{padding:12px 14px 10px;border-bottom:1px solid var(--bord)}
.cc-tete h4{margin:0;font-size:13.5px;font-weight:600;color:#12355B}
.cc-tete p{margin:2px 0 0;font-size:11.5px;color:var(--gris)}
.cc-corps{overflow:auto;flex:1}
.cc-l{display:flex;gap:10px;align-items:flex-start;padding:9px 12px 9px 14px;border-bottom:1px solid #eef2f7;cursor:pointer}
.cc-l:hover,.cc-l.sel{background:#f5f8fc}
.cc-l .pt{flex:none;width:9px;height:9px;border-radius:50%;background:var(--c);margin-top:5px}
.cc-l .tx{flex:1;min-width:0}
.cc-l .cl1{font-size:12.5px;color:#1e293b;display:flex;gap:5px;align-items:baseline}
.cc-l .cl1 b{font-weight:600}
.cc-l .cl1 .age{margin-left:auto;font-size:11px;color:var(--gris);white-space:nowrap}
.cc-l .cl1 .age.ko{color:#b91c1c}
.cc-l .cl2{font-size:11.5px;color:var(--gris);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cc-l .cl3{font-size:11.5px;color:#475569;margin-top:1px}
.cc-l .cl3 .sans{color:#b45309}
.cc-l .cl3 .conf{color:#15803d}
.cc-l .acts{display:flex;gap:2px;flex:none;align-self:center}
.cc-l .acts button{width:28px;height:28px;border:none;background:none;border-radius:7px;color:#475569;cursor:pointer;display:inline-flex;align-items:center;justify-content:center}
.cc-l .acts button:hover{background:#e8eef6;color:#12355B}
.cc-l .acts button.prim{color:#1d4ed8}
.cc-sec{padding:8px 14px 6px;font-size:11px;font-weight:600;color:var(--gris);text-transform:uppercase;letter-spacing:.04em;background:#fafbfc;border-bottom:1px solid #eef2f7}
.cc-vide{padding:30px 18px;text-align:center;color:var(--gris);font-size:12.5px}
.cc-bilan{width:100%;border-collapse:collapse;font-size:12.5px}
.cc-bilan th{position:sticky;top:0;background:#BFDBFE;color:#12355B;font-weight:600;font-size:11.5px;text-align:left;padding:7px 10px;border-bottom:2px solid #2E74B5}
.cc-bilan td{padding:8px 10px;border-bottom:1px solid #eef2f7;vertical-align:top}
.cc-bilan tr[data-c]{cursor:pointer}
.cc-bilan tr[data-c]:hover td,.cc-bilan tr.sel td{background:#f5f8fc}
.cc-bilan .num{text-align:right;white-space:nowrap}
.cc-bilan .mix{display:flex;flex-wrap:wrap;gap:2px 8px;font-size:11.5px;color:var(--gris);margin-top:2px}
.cc-bilan .mix i{display:inline-block;width:7px;height:7px;border-radius:50%;background:var(--c);margin-right:3px}
.cc-bilan tfoot td{font-weight:600;border-top:2px solid #2E74B5;border-bottom:none}
/* Fiche d'une opération (bulle sur la carte) */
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
@media(max-width:1000px){.carte-zone{grid-template-columns:1fr}#carte-parc{height:440px}.carte-cote{height:auto;max-height:420px}.kc-legende .kl-l{flex-wrap:wrap;gap:6px 10px}}
</style>
@endpush

<div class="carte-barre">
    <div class="cf-mode" aria-label="Usage de la carte">
        <button type="button" data-mode="traiter" class="actif" title="Ce qui demande une action : pannes ouvertes, pénalités non soldées, entretiens dus sous 7 jours">À traiter <b id="cf-n-traiter">0</b></button>
        <button type="button" data-mode="bilan" title="Où se concentrent les opérations de la période, par commune">Bilan de la période</button>
    </div>
    <div class="cf-types">
        <label class="cf-type" style="--c:#e8590c"><input type="checkbox" value="panne" checked data-cf="type"><i></i> Pannes</label>
        <label class="cf-type" style="--c:#1c7ed6"><input type="checkbox" value="maintenance" checked data-cf="type"><i></i> Maintenances</label>
        <label class="cf-type" style="--c:#7048e8"><input type="checkbox" value="penalite" checked data-cf="type"><i></i> Pénalités</label>
        <label class="cf-type cf-aconf" title="Seulement les opérations dont le lieu reste à vérifier sur le terrain (position déclarée ou commune seule)"><input type="checkbox" data-cf="aconf"><i class="kl-pt-aconf"></i> Lieux à confirmer <b id="cf-n-aconf">0</b></label>
    </div>
    <select data-cf="etat" aria-label="État" hidden>
        <option value="">Tous les états</option>
        <option value="ouvert">En cours</option>
        <option value="clos">Clôturées</option>
    </select>
    <select data-cf="vehicule" aria-label="Véhicule">
        <option value="">Tous les véhicules</option>
        @foreach($vehicules as $v)<option value="{{ $v->immatriculation }}">{{ $v->immatriculation }}</option>@endforeach
    </select>
</div>

<div class="carte-zone">
    <div class="carte-cadre"><div id="carte-parc" class="garder-couleurs"></div><div class="carte-vide-map" id="carte-vide-map" hidden><span></span></div></div>
    <div class="carte-cote">
        <div class="cc-tete"><h4 id="cc-titre"></h4><p id="cc-sous"></p></div>
        <div class="cc-corps" id="cc-corps"></div>
    </div>
</div>

@push('scripts')
<script>
window.CarteParc = (function(){
    var POINTS = @json($carte['points']).map(function(p){ p.sansLieu = false; return p; });
    var A_LOCALISER = @json($carte['aLocaliser'] ?? []);
    var CENTRES = @json((object) ($carte['centres'] ?? []));
    var PEUT = @json(!auth()->user()->aRole('direction'));
    var T = window.KitCarte ? KitCarte.TYPES : {panne: {lib: 'Panne', c: '#e8590c'}, maintenance: {lib: 'Maintenance', c: '#1c7ed6'}, penalite: {lib: 'Pénalité', c: '#7048e8'}};
    var TOUS = POINTS.concat(A_LOCALISER);
    var carte = null, couche = null, halos = null, marques = {}, bulles = {}, compteur = null, legende = null, premierCadrage = true;
    var etat = {mode: 'traiter', types: ['panne', 'maintenance', 'penalite'], vehicule: '', etat: '', aconf: false};
    // Lieu à vérifier sur le terrain : position déclarée non confirmée, ou commune seule
    var aConfirmer = function(p){ return !p.sansLieu && !p.confirme; };
    var fmt = function(n){ return new Intl.NumberFormat('fr-FR').format(n || 0).replace(/ /g, ' ') + ' F'; };
    var dateFr = function(d){ return d ? d.split('-').reverse().join('/') : '—'; };
    var esc = function(t){ var e = document.createElement('div'); e.textContent = t == null ? '' : t; return e.innerHTML.replace(/"/g, '&quot;'); };
    var cle = function(p){ return p.type + '-' + p.id; };
    var ic = function(d){ return '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + d + '</svg>'; };
    var IC_ACTION = ic('<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/>');
    var IC_LIEU = ic('<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>');
    var jours = function(d){ if (!d) return null; var a = new Date(d + 'T00:00:00'), b = new Date(); b.setHours(0, 0, 0, 0); return Math.round((b - a) / 864e5); };
    var pluriel = function(n, mot){ return n + ' ' + mot + (n > 1 ? 's' : ''); };

    /* sansAconf : tous les critères sauf « Lieux à confirmer » (pour compter ce que la puce garderait) */
    function filtrer(sansAconf){
        return TOUS.filter(function(p){
            if (etat.types.indexOf(p.type) < 0) return false;
            if (etat.vehicule && p.vehicule !== etat.vehicule) return false;
            if (etat.mode === 'traiter' && !p.aTraiter) return false;
            if (etat.mode === 'bilan' && etat.etat === 'ouvert' && !p.ouvert) return false;
            if (etat.mode === 'bilan' && etat.etat === 'clos' && p.ouvert) return false;
            if (!sansAconf && etat.aconf && !aConfirmer(p)) return false;
            return true;
        });
    }
    /* Lieu selon l'étape du workflow : déclaré, confirmé sur le terrain, ou saisi à la réalisation (entretien planifié) */
    function lieuTexte(p){
        if (p.sansLieu) return p.type === 'maintenance' && p.ouvert ? 'Lieu saisi à la réalisation' : '<span class="sans">Sans lieu</span>';
        return esc(p.commune || 'Position relevée') + ' · ' + (p.confirme ? '<span class="conf">confirmé</span>' : (p.precis ? 'à confirmer' : '<span class="sans">à localiser</span>'));
    }
    function age(p){
        var j = jours(p.date); if (j === null) return '';
        if (p.type === 'maintenance' && p.ouvert) return j > 0 ? '<span class="age ko">en retard de ' + j + ' j</span>' : '<span class="age">' + (j === 0 ? "aujourd'hui" : 'dans ' + (-j) + ' j') + '</span>';
        return '<span class="age' + (j > 7 ? ' ko' : '') + '">' + (j <= 0 ? "aujourd'hui" : 'il y a ' + j + ' j') + '</span>';
    }
    function actions(p){
        if (!PEUT) return '';
        var lib = p.type === 'maintenance' ? 'Réaliser' : 'Statuer';
        var h = p.ouvert ? '<button type="button" class="prim" title="' + lib + '" aria-label="' + lib + '" data-act="ouvrir">' + IC_ACTION + '</button>' : '';
        if (!(p.type === 'maintenance' && p.ouvert && p.sansLieu)) {
            var l = p.sansLieu || !p.precis ? 'Indiquer le lieu' : (p.confirme ? 'Corriger le lieu' : 'Confirmer le lieu');
            h += '<button type="button" title="' + l + '" aria-label="' + l + '" data-act="lieu">' + IC_LIEU + '</button>';
        }
        return '<div class="acts">' + h + '</div>';
    }
    function ligne(p){
        return '<div class="cc-l" data-k="' + cle(p) + '" style="--c:' + T[p.type].c + '"><i class="pt"></i><div class="tx">'
            + '<div class="cl1"><b>' + T[p.type].lib + '</b> · ' + esc(p.vehicule) + age(p) + '</div>'
            + '<div class="cl2" title="' + esc(p.titre) + '">' + esc(p.statut) + ' — ' + esc(p.titre) + '</div>'
            + '<div class="cl3">' + lieuTexte(p) + '</div></div>' + actions(p) + '</div>';
    }

    /* ---------- Panneau latéral ---------- */
    function panneau(pts){
        var corps = document.getElementById('cc-corps'), titre = document.getElementById('cc-titre'), sous = document.getElementById('cc-sous');
        if (etat.mode === 'traiter') {
            // Le plus ancien d'abord : c'est ce qui attend depuis le plus longtemps
            var tri = pts.slice().sort(function(a, b){ return (a.date || '').localeCompare(b.date || ''); });
            var loc = tri.filter(function(p){ return !p.sansLieu; }), sans = tri.filter(function(p){ return p.sansLieu; });
            titre.textContent = pts.length ? pluriel(pts.length, 'opération') + ' à traiter' : 'Rien à traiter';
            var vide0 = etat.aconf ? 'Aucun lieu à confirmer parmi les opérations à traiter.' : 'Aucune panne ouverte, pénalité à solder ni entretien dû pour ces critères.';
            sous.textContent = pts.length ? (etat.aconf ? 'Lieux à vérifier sur le terrain · ' : '') + 'Les plus anciennes en premier' + (sans.length ? ' · ' + sans.length + ' hors carte (sans lieu)' : '') : vide0;
            corps.innerHTML = !pts.length ? '<div class="cc-vide">Tout est à jour.</div>'
                : loc.map(ligne).join('') + (sans.length ? '<div class="cc-sec">Hors carte · ' + sans.length + '</div>' + sans.map(ligne).join('') : '');
        } else {
            var b = bilan(pts), tot = {n: 0, cout: 0};
            b.forEach(function(x){ tot.n += x.total; tot.cout += x.cout; });
            titre.textContent = 'Bilan par commune';
            sous.textContent = pluriel(pts.length, 'opération') + ({ouvert: ' en cours', clos: ' clôturée' + (pts.length > 1 ? 's' : '')}[etat.etat] || '') + (etat.aconf ? ' (lieu à confirmer)' : '') + ' sur la période · ' + pluriel(b.filter(function(x){ return x.cle !== '~'; }).length, 'commune');
            var mix = function(x){ return '<div class="mix">' + ['panne', 'maintenance', 'penalite'].filter(function(t){ return x[t]; }).map(function(t){ return '<span style="--c:' + T[t].c + '"><i></i>' + pluriel(x[t], T[t].lib.toLowerCase()) + '</span>'; }).join('') + '</div>'; };
            corps.innerHTML = !b.length ? '<div class="cc-vide">Aucune opération sur la période pour ces critères.</div>'
                : '<table class="cc-bilan"><thead><tr><th>Commune</th><th class="num">Opér.</th><th class="num">Coût</th></tr></thead><tbody>'
                + b.map(function(x){
                    var moy = x.delais.length ? Math.round(x.delais.reduce(function(s, d){ return s + d; }, 0) / x.delais.length) : null;
                    return '<tr' + (x.carte ? ' data-c="' + esc(x.cle) + '"' : '') + '><td>' + esc(x.nom) + mix(x) + (moy !== null ? '<div class="mix">Remise en service : ' + moy + ' j en moyenne</div>' : '') + '</td><td class="num">' + x.total + '</td><td class="num">' + fmt(x.cout) + '</td></tr>';
                }).join('') + '</tbody><tfoot><tr><td>Total</td><td class="num">' + tot.n + '</td><td class="num">' + fmt(tot.cout) + '</td></tr></tfoot></table>';
        }
    }
    function bilan(pts){
        var parC = {};
        pts.forEach(function(p){
            var k = p.commune ? p.commune.toLowerCase() : '~';
            var b = parC[k] = parC[k] || {cle: k, nom: p.commune || 'Lieu non renseigné', panne: 0, maintenance: 0, penalite: 0, cout: 0, delais: [], pts: [], lat: 0, lng: 0, nPos: 0};
            b[p.type]++; b.cout += p.cout || 0; b.pts.push(p);
            if (p.type === 'panne' && p.delai != null && !p.ouvert) b.delais.push(p.delai);
            if (!p.sansLieu) { b.lat += p.lat; b.lng += p.lng; b.nPos++; }
        });
        return Object.keys(parC).map(function(k){
            var b = parC[k]; b.total = b.pts.length;
            b.centre = CENTRES[k] || (b.nPos ? [b.lat / b.nPos, b.lng / b.nPos] : null);
            b.carte = k !== '~' && !!b.centre;
            return b;
        }).sort(function(a, b){ return (a.cle === '~') - (b.cle === '~') || b.total - a.total || b.cout - a.cout; });
    }

    /* ---------- Carte ---------- */
    function fiche(p){
        var lieu = [p.commune, p.repere].filter(Boolean).join(' — ');
        var lib = p.type === 'maintenance' ? 'Réaliser' : 'Statuer';
        return '<div class="cp"><div class="cp-tete" style="--c:' + T[p.type].c + '"><i></i>' + T[p.type].lib + ' · ' + esc(p.statut) + '</div>'
            + '<div class="cp-titre">' + esc(p.vehicule) + ' <span style="font-weight:400;color:#94a3b8">· ' + dateFr(p.date) + '</span></div>'
            + '<div class="cp-l">' + esc(p.titre) + '</div>'
            + (p.detail ? '<div class="cp-l" style="font-size:12px">' + esc(p.detail) + '</div>' : '')
            + (p.cout ? '<div class="cp-l"><b>' + fmt(p.cout) + '</b></div>' : '')
            + '<div class="cp-lieu">' + esc(lieu || '—') + '<div class="cp-etat' + (p.confirme ? ' ok' : '') + '">' + (p.confirme ? 'Lieu confirmé sur le terrain' : (p.precis ? 'Lieu déclaré, à confirmer' : 'Commune seulement, à localiser')) + '</div></div>'
            + (PEUT ? '<div class="cp-actions">'
                + '<button type="button" class="cp-ouvrir' + (p.ouvert ? ' sec' : '') + '" onclick="CarteParc.lieu(\'' + p.type + '\',' + p.id + ')">' + (p.confirme ? 'Corriger le lieu' : 'Confirmer le lieu') + '</button>'
                + (p.ouvert ? '<button type="button" class="cp-ouvrir" onclick="CarteParc.ouvrir(\'' + p.type + '\',' + p.id + ')">' + lib + '</button>' : '')
                + '</div>' : '')
            + '</div>';
    }
    function ficheListe(titre, sousTitre, g){
        return '<div class="cp"><div class="cp-titre">' + esc(titre) + '</div><div class="cp-etat">' + sousTitre + '</div><ul>'
            + g.map(function(p){ return '<li><a href="#" onclick="CarteParc.fiche(\'' + cle(p) + '\');return false" style="--c:' + T[p.type].c + '"><i></i>' + T[p.type].lib + ' · ' + esc(p.vehicule) + ' · ' + dateFr(p.date) + '</a></li>'; }).join('')
            + '</ul></div>';
    }
    var Legende = window.L && L.Control.extend({
        options: {position: 'bottomleft'},
        onAdd: function(){ var d = L.DomUtil.create('div', 'kc-legende'); L.DomEvent.disableClickPropagation(d); return d; }
    });
    function majLegende(){
        if (!legende) return;
        var ty = function(t){ return '<span>' + KitCarte.htmlPoint(t, true, false, 16) + T[t].lib + '</span>'; };
        legende.getContainer().innerHTML = etat.mode === 'traiter'
            ? '<div class="kl-l">' + ty('panne') + ty('maintenance') + ty('penalite') + '</div><div class="kl-l"><span><i class="kl-pt aconf"></i>Lieu à confirmer</span><span><i class="kl-zone"></i>Commune seule</span></div>'
            : '<div class="kl-l"><span>Un cercle par commune : nombre d\'opérations ; l\'anneau montre la part de chaque type</span></div>';
    }
    function dessinerCarte(pts){
        couche.clearLayers(); halos.clearLayers(); marques = {}; bulles = {};
        var bornes = [], vide = document.getElementById('carte-vide-map');
        if (etat.mode === 'traiter') {
            var groupes = {}, communes = {};
            pts.filter(function(p){ return !p.sansLieu; }).forEach(function(p){
                if (p.precis) { var k = p.lat.toFixed(5) + ',' + p.lng.toFixed(5); (groupes[k] = groupes[k] || []).push(p); }
                else { var c = p.commune || '?'; (communes[c] = communes[c] || []).push(p); }
            });
            Object.keys(groupes).forEach(function(k){
                var g = groupes[k], p0 = g[0], ll = [p0.lat, p0.lng];
                var m = g.length === 1
                    ? L.marker(ll, {icon: KitCarte.point(p0.type, {ouvert: true, aConfirmer: !p0.confirme}), title: T[p0.type].lib + ' ' + p0.vehicule, riseOnHover: true}).bindPopup(fiche(p0), {maxWidth: 300})
                    : L.marker(ll, {icon: KitCarte.groupe(g), title: g.length + ' opérations', riseOnHover: true}).bindPopup(ficheListe(p0.commune || 'Même lieu', g.length + ' opérations', g), {maxWidth: 300});
                m.addTo(couche);
                g.forEach(function(p){ marques[cle(p)] = {m: m, p: p, seul: g.length === 1}; });
                bornes.push(ll);
            });
            Object.keys(communes).forEach(function(c){
                var g = communes[c], ll = [g[0].lat, g[0].lng];
                KitCarte.zone(ll).addTo(halos);
                var m = L.marker(ll, {icon: KitCarte.etiquetteZone(c, g.length), zIndexOffset: -500}).bindPopup(ficheListe(c, 'À localiser sur le terrain', g), {maxWidth: 300}).addTo(couche);
                g.forEach(function(p){ marques[cle(p)] = {m: m, p: p, seul: false}; });
                bornes.push(ll);
            });
            var n = Object.keys(marques).length;
            compteur.innerHTML = '<b>' + n + '</b> sur la carte' + (pts.length > n ? ' · <b>' + (pts.length - n) + '</b> sans lieu' : '');
            vide.firstChild.textContent = pts.length ? 'Les opérations à traiter n\'ont pas encore de lieu : indiquez-le depuis la liste.' : 'Rien à traiter pour ces critères.';
        } else {
            bilan(pts).filter(function(b){ return b.carte; }).forEach(function(b){
                var mix = ['panne', 'maintenance', 'penalite'].filter(function(t){ return b[t]; }).map(function(t){ return pluriel(b[t], T[t].lib.toLowerCase()); }).join(' · ');
                var m = L.marker(b.centre, {icon: KitCarte.groupe(b.pts), title: b.nom + ' : ' + pluriel(b.total, 'opération'), riseOnHover: true})
                    .bindPopup(ficheListe(b.nom, mix + (b.cout ? ' · ' + fmt(b.cout) : ''), b.pts), {maxWidth: 300}).addTo(couche);
                bulles[b.cle] = m; b.pts.forEach(function(p){ marques[cle(p)] = {m: m, p: p, seul: false}; });
                bornes.push(b.centre);
            });
            var nc = Object.keys(bulles).length;
            compteur.innerHTML = '<b>' + pts.length + '</b> opération' + (pts.length > 1 ? 's' : '') + ' · <b>' + nc + '</b> commune' + (nc > 1 ? 's' : '');
            vide.firstChild.textContent = pts.length ? 'Aucune de ces opérations n\'a de lieu renseigné.' : 'Aucune opération sur la période pour ces critères.';
        }
        vide.hidden = bornes.length > 0;
        majLegende();
        if (bornes.length) carte.flyToBounds(bornes, {paddingTopLeft: [60, 70], paddingBottomRight: [60, 110], maxZoom: 14, duration: premierCadrage ? .01 : .7});
        premierCadrage = false;
    }
    function dessiner(){
        var pts = filtrer();
        document.getElementById('cf-n-aconf').textContent = filtrer(true).filter(aConfirmer).length;
        document.querySelector('[data-cf=etat]').hidden = etat.mode !== 'bilan';
        document.getElementById('cf-n-traiter').textContent = TOUS.filter(function(p){ return p.aTraiter && etat.types.indexOf(p.type) >= 0 && (!etat.vehicule || p.vehicule === etat.vehicule); }).length;
        panneau(pts);
        if (carte) dessinerCarte(pts);
    }
    function trouver(k){ return TOUS.filter(function(p){ return cle(p) === k; })[0]; }
    function voir(k){
        document.querySelectorAll('.cc-l').forEach(function(el){ el.classList.toggle('sel', el.dataset.k === k); });
        var x = marques[k]; if (!x || !carte) return;
        carte.flyTo(x.m.getLatLng(), Math.max(carte.getZoom(), x.p.precis ? 15 : 13), {duration: .6});
        carte.once('moveend', function(){ if (x.seul) x.m.openPopup(); else L.popup({maxWidth: 300}).setLatLng(x.m.getLatLng()).setContent(fiche(x.p)).openOn(carte); });
    }
    function ouvrir(type, id){
        if (carte) carte.closePopup();
        if (type === 'panne') statuerPanne(id); else if (type === 'maintenance') realiserMaint(id); else statuerPenal(id);
    }

    document.querySelectorAll('.cf-mode button').forEach(function(b){
        b.addEventListener('click', function(){
            etat.mode = b.dataset.mode;
            document.querySelectorAll('.cf-mode button').forEach(function(x){ x.classList.toggle('actif', x === b); });
            if (carte) carte.closePopup();
            dessiner();
        });
    });
    document.querySelectorAll('[data-cf]').forEach(function(el){
        el.addEventListener('change', function(){
            etat.types = [].filter.call(document.querySelectorAll('[data-cf=type]'), function(c){ return c.checked; }).map(function(c){ return c.value; });
            etat.vehicule = document.querySelector('[data-cf=vehicule]').value;
            etat.etat = document.querySelector('[data-cf=etat]').value;
            etat.aconf = document.querySelector('[data-cf=aconf]').checked;
            dessiner();
        });
    });
    document.getElementById('cc-corps').addEventListener('click', function(e){
        var act = e.target.closest('[data-act]'), l = e.target.closest('.cc-l'), r = e.target.closest('tr[data-c]');
        if (l) {
            var p = trouver(l.dataset.k); if (!p) return;
            if (act && act.dataset.act === 'ouvrir') return ouvrir(p.type, p.id);
            if (act && act.dataset.act === 'lieu') { if (carte) carte.closePopup(); return confirmerLieu(p.type, p.id, 'carte'); }
            voir(l.dataset.k);
        } else if (r && bulles[r.dataset.c] && carte) {
            document.querySelectorAll('.cc-bilan tr').forEach(function(x){ x.classList.toggle('sel', x === r); });
            var m = bulles[r.dataset.c];
            carte.flyTo(m.getLatLng(), Math.max(carte.getZoom(), 13), {duration: .6});
            carte.once('moveend', function(){ m.openPopup(); });
        }
    });

    return {
        ouvrir: ouvrir, voir: voir,
        /* Depuis la liste d'une bulle : la fiche de l'opération à la même place */
        fiche: function(k){ var x = marques[k]; if (x && carte) L.popup({maxWidth: 300}).setLatLng(x.m.getLatLng()).setContent(fiche(x.p)).openOn(carte); },
        lieu: function(type, id){ if (carte) carte.closePopup(); confirmerLieu(type, id, 'carte'); },
        /* Appelé quand l'onglet devient visible : la carte a besoin de sa taille réelle */
        afficher: function(){
            if (!window.L || !window.KitCarte) {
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
                compteur = L.DomUtil.create('div', 'kc-compte', carte.getContainer());
                legende = new Legende().addTo(carte);
            }
            setTimeout(function(){ carte.invalidateSize(); if (premier) dessiner(); }, 50);
        },
        init: dessiner
    };
})();
CarteParc.init();
</script>
@endpush
