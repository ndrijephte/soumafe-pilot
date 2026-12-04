{{-- Leaflet (servi par l'application) et outils du bloc « Où ? » — inclus une fois dans la page du parc --}}
@push('styles')
<link rel="stylesheet" href="{{ parse_url(route('parc.carte.bibliotheque', 'style'), PHP_URL_PATH) }}?v=1.9.4">
<style>
.lieu .lieu-fac{font-weight:400;color:var(--gris);text-transform:none}
.lieu-gps{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:2px 0 4px}
.lieu-gps .btn svg{vertical-align:-2px}
.lieu-etat{font-size:12px;color:var(--gris)}
.lieu-etat.ok{color:#15803d}
.lieu-etat.ko{color:#b91c1c}
.lieu-retirer{background:none;border:none;padding:0;font-size:12px;color:var(--accent);cursor:pointer;text-decoration:underline}
.lieu-declare{font-size:12.5px;color:#334155;background:#f8fafc;border:1px solid var(--bord);border-radius:8px;padding:7px 10px;margin:0 0 10px}
.lieu-carte{height:230px;border:1px solid var(--bord);border-radius:8px;margin:4px 0 8px;z-index:0}
.lieu .lieu-confirmer{display:flex;justify-content:flex-start;align-items:center;gap:8px;font-size:13px;font-weight:500;color:var(--texte);text-transform:none;margin:6px 0 0;cursor:pointer}
.lieu .lieu-confirmer input{width:auto;flex:none;margin:0}
.leaflet-container{font-family:inherit}
/* ── Habillage des cartes (parc/_carte_kit) ── */
.kc{background:#eef2f5}
.kc .leaflet-bar{border:none;border-radius:10px;overflow:hidden;box-shadow:0 2px 10px rgba(15,23,42,.16)}
.kc .leaflet-bar a{width:32px;height:32px;line-height:32px;color:#334155;border-bottom-color:#eef2f7;display:flex;align-items:center;justify-content:center;font-weight:500}
.kc .leaflet-bar a:hover{background:#f1f5f9;color:#0f172a}
.kc .kc-plein{margin-top:8px}
.kc-fonds{display:flex;background:rgba(255,255,255,.94);border-radius:10px;padding:3px;box-shadow:0 2px 10px rgba(15,23,42,.16);backdrop-filter:blur(6px)}
.kc-fonds button{border:none;background:none;padding:5px 11px;border-radius:7px;font:500 12px/1 inherit;font-family:inherit;color:#475569;cursor:pointer}
.kc-fonds button.actif{background:#1e293b;color:#fff}
.kc-nord{margin-top:8px!important;filter:drop-shadow(0 2px 5px rgba(15,23,42,.25));cursor:default}
.kc-nord svg{display:block}
.kc-n-fond{fill:rgba(255,255,255,.94)}
.kc-n-cercle{fill:none;stroke:#cbd5e1;stroke-width:1}
.kc-n-graduation{stroke:#94a3b8;stroke-width:1.4}
.kc-n-nord{fill:#dc2626}
.kc-n-sud{fill:#94a3b8}
.kc-n-axe{fill:#fff;stroke:#475569;stroke-width:1}
.kc-n-lettre{font:700 11px/1 inherit;font-family:inherit;fill:#0f172a;paint-order:stroke;stroke:rgba(255,255,255,.95);stroke-width:3px}
.kc .leaflet-control-scale-line{border:1.5px solid #475569;border-top:none;background:rgba(255,255,255,.85);color:#1e293b;font-size:10.5px;font-weight:500;padding:1px 6px;border-radius:0 0 3px 3px}
.kc .leaflet-control-attribution{background:rgba(255,255,255,.72);font-size:10px;color:#64748b;border-radius:6px 0 0 0;padding:1px 6px}
.kc .leaflet-control-attribution a{color:#475569}
/* Marqueurs ronds */
.kc-pt{background:none;border:none}
.kc-pt-in{position:relative;box-sizing:border-box;display:flex;align-items:center;justify-content:center;border-radius:50%;background:var(--c);color:#fff;border:2.5px solid #fff;box-shadow:0 1px 2px rgba(15,23,42,.25),0 3px 8px rgba(15,23,42,.22);transition:transform .15s ease}
.kc-pt-in svg{width:56%;height:56%}
.kc-pt-in.clos{background:#fff;color:var(--c);border-color:var(--c)}
.kc-pt-in.aconf::after{content:'';position:absolute;inset:-6px;border-radius:50%;border:1.5px dashed var(--c);opacity:.9}
.kc-pt:hover .kc-pt-in,.kc-pt.sel .kc-pt-in{transform:scale(1.18)}
.kc-pt.sel .kc-pt-in{animation:kc-pulse 1s ease-out 2}
@keyframes kc-pulse{0%{box-shadow:0 0 0 0 color-mix(in srgb,var(--c) 55%,transparent)}100%{box-shadow:0 0 0 16px transparent}}
/* Zone d'une commune (déclarations sans position) */
.kc-zone{background:none;border:none}
.kc-zone span{display:inline-block;transform:translate(-50%,-50%);white-space:nowrap;font-size:11.5px;font-weight:500;color:#475569;background:rgba(255,255,255,.9);border:1px dashed #94a3b8;border-radius:999px;padding:3px 9px;box-shadow:0 1px 4px rgba(15,23,42,.12);cursor:pointer}
.kc-zone span:hover{color:#0f172a;border-color:#64748b}
html.nuit .kc-zone span{background:rgba(34,39,46,.9);color:#cbd5e1;border-color:#64748b}
.kc-groupe{background:none;border:none}
.kc-groupe div{border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 3px 10px rgba(15,23,42,.3);transition:transform .15s}
.kc-groupe div:hover{transform:scale(1.08)}
.kc-groupe b{width:calc(100% - 9px);height:calc(100% - 9px);border-radius:50%;background:#fff;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;color:#0f172a}
/* Fiches (bulles) */
.kc .leaflet-popup-content-wrapper{border-radius:12px;box-shadow:0 10px 30px rgba(15,23,42,.22);padding:12px 14px}
.kc .leaflet-popup-content{margin:0;font-size:12.5px;line-height:1.5}
.kc .leaflet-popup-tip{box-shadow:none}
.kc a.leaflet-popup-close-button{top:6px;right:6px;color:#94a3b8}
/* Mode nuit : la carte garde ses vraies couleurs, ses habillages passent en sombre */
html.nuit .kc{background:#1b1f24}
html.nuit .kc .leaflet-bar a{background:#22272e;color:#cbd5e1;border-bottom-color:#2d333b}
html.nuit .kc .leaflet-bar a:hover{background:#2d333b;color:#fff}
html.nuit .kc-fonds{background:rgba(34,39,46,.94)}
html.nuit .kc-fonds button{color:#cbd5e1}
html.nuit .kc-fonds button.actif{background:#e2e8f0;color:#0f172a}
html.nuit .kc-n-fond{fill:rgba(34,39,46,.94)}
html.nuit .kc-n-cercle{stroke:#475569}
html.nuit .kc-n-lettre{fill:#f8fafc;stroke:rgba(34,39,46,.95)}
html.nuit .kc-n-axe{fill:#22272e;stroke:#cbd5e1}
html.nuit .kc .leaflet-control-scale-line{background:rgba(34,39,46,.85);color:#e2e8f0;border-color:#94a3b8}
html.nuit .kc .leaflet-control-attribution{background:rgba(34,39,46,.7);color:#94a3b8}
html.nuit .kc .leaflet-control-attribution a{color:#cbd5e1}
html.nuit .kc .leaflet-popup-content-wrapper,html.nuit .kc .leaflet-popup-tip{background:#22272e;color:#e5e7eb}
html.nuit .kc-groupe b{background:#22272e;color:#f8fafc}
.kc.kc-satellite .kc-n-lettre{fill:#0f172a}
</style>
@endpush
@push('scripts')
<script src="{{ parse_url(route('parc.carte.bibliotheque', 'script'), PHP_URL_PATH) }}?v=1.9.4"></script>
@include('parc._carte_kit')
<script>
(function(){
    var CENTRES = @json($communes->filter(fn($c) => $c->latitude !== null)->mapWithKeys(fn($c) => [$c->nom => [$c->latitude, $c->longitude]]));
    var ABIDJAN = [5.34, -4.02];

    function bloc(el){ return el.closest('.lieu'); }
    function champ(b, nom){ return b.querySelector('[data-l="' + nom + '"]'); }
    function distanceKm(a, b){
        var R = 6371, dLat = (b[0]-a[0])*Math.PI/180, dLng = (b[1]-a[1])*Math.PI/180;
        var x = Math.sin(dLat/2)*Math.sin(dLat/2) + Math.cos(a[0]*Math.PI/180)*Math.cos(b[0]*Math.PI/180)*Math.sin(dLng/2)*Math.sin(dLng/2);
        return 2*R*Math.asin(Math.sqrt(x));
    }
    function communeProche(pt){
        var mieux = null, d = 1e9;
        Object.keys(CENTRES).forEach(function(n){ var k = distanceKm(pt, CENTRES[n]); if (k < d) { d = k; mieux = n; } });
        return d <= 12 ? mieux : null;
    }
    function assurerOption(sel, val){
        if (!val || [].some.call(sel.options, function(o){ return o.value === val; })) return;
        var o = new Option(val, val); var ajout = sel.querySelector('option[data-ajout]');
        sel.insertBefore(o, ajout || null);
    }

    /* État affiché sous les champs */
    function majEtat(b){
        var lat = champ(b, 'lat').value, src = champ(b, 'source').value, prec = champ(b, 'precision').value;
        var etat = champ(b, 'etat'), ret = champ(b, 'retirer');
        etat.classList.remove('ok', 'ko');
        if (lat) {
            etat.textContent = (src === 'gps' ? 'Position GPS relevée' : 'Point placé sur la carte') + (prec ? ' (± ' + prec + ' m)' : '') + '.';
            etat.classList.add('ok'); ret.hidden = false;
        } else {
            etat.textContent = b.dataset.lieu === 'confirmation'
                ? 'Placez le point : votre position, ou un clic sur la carte.'
                : 'Sans position, la commune suffit : le gestionnaire confirmera l’emplacement sur le terrain.';
            ret.hidden = true;
        }
        dessiner(b);
    }

    /* Petite carte de la confirmation */
    function dessiner(b){
        var div = champ(b, 'carte'); if (!div || !window.L) return;
        if (!div._carte) {
            var c = KitCarte.creer(div, {centre: ABIDJAN, zoom: 11});
            c.on('click', function(e){ poser(b, e.latlng.lat, e.latlng.lng, 'carte', null); });
            div._carte = c;
        }
        var carte = div._carte, lat = parseFloat(champ(b, 'lat').value), lng = parseFloat(champ(b, 'lng').value);
        if (div._marque) { carte.removeLayer(div._marque); div._marque = null; }
        if (!isNaN(lat)) {
            div._marque = L.marker([lat, lng], {draggable: true, icon: KitCarte.point('lieu'), title: 'Faites glisser pour ajuster'}).addTo(carte);
            div._marque.on('dragend', function(e){ var p = e.target.getLatLng(); poser(b, p.lat, p.lng, 'carte', null); });
            carte.setView([lat, lng], Math.max(carte.getZoom(), 15));
        } else {
            var centre = CENTRES[champ(b, 'commune').value];
            if (centre) {
                div._marque = KitCarte.zone(centre).addTo(carte);
                carte.setView(centre, 13);
            }
        }
    }
    function poser(b, lat, lng, source, precision){
        champ(b, 'lat').value = (+lat).toFixed(7);
        champ(b, 'lng').value = (+lng).toFixed(7);
        champ(b, 'source').value = source;
        champ(b, 'precision').value = precision || '';
        var sel = champ(b, 'commune');
        if (!sel.value) { var n = communeProche([+lat, +lng]); if (n) sel.value = n; }
        var conf = champ(b, 'confirmer'); if (conf) conf.checked = true;
        majEtat(b);
    }

    window.Lieu = {
        gps: function(btn){
            var b = bloc(btn), etat = champ(b, 'etat');
            var repli = b.dataset.lieu === 'confirmation' ? ' Indiquez la commune ou cliquez sur la carte.' : ' Indiquez la commune.';
            var echec = function(t){ btn.disabled = false; etat.classList.remove('ok'); etat.classList.add('ko'); etat.textContent = t + repli; };
            // Le navigateur ne donne la position qu'aux pages sécurisées (adresse en https://)
            if (!window.isSecureContext) return echec('Position GPS indisponible : le navigateur ne la fournit qu\'aux pages sécurisées (adresse en https://), ce qui n\'est pas le cas de ' + location.host + '.');
            if (!navigator.geolocation) return echec('Cet appareil ou ce navigateur ne fournit pas sa position.');
            btn.disabled = true; etat.classList.remove('ok', 'ko'); etat.textContent = 'Recherche de la position…';
            var essai = function(precis){
                navigator.geolocation.getCurrentPosition(function(p){
                    btn.disabled = false;
                    poser(b, p.coords.latitude, p.coords.longitude, 'gps', Math.round(p.coords.accuracy));
                }, function(err){
                    // GPS lent ou sans signal (intérieur) : second essai avec la position approchée (Wi-Fi, réseau)
                    if (precis && err.code !== 1) { etat.textContent = 'GPS lent, position approchée en cours…'; return essai(false); }
                    if (err.code === 1) return echec('Accès à la position refusé : autorisez la localisation pour ce site (icône à gauche de l\'adresse, ou réglages du téléphone), puis réessayez.');
                    echec('Position introuvable pour le moment (signal GPS faible).');
                }, precis ? {enableHighAccuracy: true, timeout: 15000, maximumAge: 0} : {enableHighAccuracy: false, timeout: 20000, maximumAge: 60000});
            };
            essai(true);
        },
        retirerPoint: function(btn){
            var b = bloc(btn);
            ['lat', 'lng', 'precision'].forEach(function(n){ champ(b, n).value = ''; });
            champ(b, 'source').value = 'commune';
            var conf = champ(b, 'confirmer'); if (conf) conf.checked = false;
            majEtat(b);
        },
        /* Remplit le bloc d'une fenêtre ; loc = données enregistrées (ou null pour une nouvelle saisie) */
        remplir: function(dlgId, loc){
            var dlg = document.getElementById(dlgId); if (!dlg) return;
            var b = dlg.querySelector('.lieu'); if (!b) return;
            loc = loc || {};
            var sel = champ(b, 'commune'); assurerOption(sel, loc.commune); sel.value = loc.commune || '';
            champ(b, 'repere').value = loc.repere || '';
            champ(b, 'lat').value = loc.lat != null ? loc.lat : '';
            champ(b, 'lng').value = loc.lng != null ? loc.lng : '';
            champ(b, 'precision').value = loc.precision || '';
            champ(b, 'source').value = loc.source || 'commune';
            var conf = champ(b, 'confirmer'); if (conf) conf.checked = !!loc.confirmee;
            var dec = champ(b, 'declare');
            if (dec) {
                var t = [];
                if (loc.commune || loc.repere) t.push('Déclaré : ' + [loc.commune, loc.repere].filter(Boolean).join(' — ') + (loc.declare ? ' (' + loc.declare + ')' : ''));
                if (loc.confirme) t.push('Confirmé par ' + loc.confirme + '.');
                dec.textContent = t.join(' '); dec.hidden = !t.length;
            }
            majEtat(b);
            // Déclaration modifiée après confirmation : le point confirmé ne change pas ici, le dire
            if (b.dataset.lieu === 'declaration' && loc.confirmee) {
                var et = champ(b, 'etat'); et.classList.remove('ko'); et.classList.add('ok');
                et.textContent = 'Lieu confirmé sur le terrain' + (loc.confirme ? ' par ' + loc.confirme : '') + ' : pour le corriger, utilisez le bouton « Lieu » de la liste.';
            }
            // La carte ne se dimensionne qu'une fois la fenêtre ouverte
            var div = champ(b, 'carte');
            if (div) setTimeout(function(){ if (div._carte) { div._carte.invalidateSize(); dessiner(b); } }, 60);
        },
        centres: CENTRES
    };

    document.addEventListener('change', function(e){
        if (e.target.matches('.lieu [data-l="commune"]')) { var b = bloc(e.target); if (!champ(b, 'lat').value) dessiner(b); }
    });
    // Commune ajoutée à la main : connue des listes, sans centre (elle se placera à la première confirmation)
    document.addEventListener('modalite-ajoutee', function(e){ if (e.detail.categorie === 'commune') document.querySelectorAll('.lieu').forEach(majEtat); });
    document.querySelectorAll('.lieu').forEach(majEtat);
})();
</script>
@endpush
