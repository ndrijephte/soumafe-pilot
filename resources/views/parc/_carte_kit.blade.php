{{--
    Habillage commun des cartes du parc (carte des opérations, carte de confirmation du lieu) :
    fonds de carte (plan, satellite ; plan sombre en mode nuit), rose des vents, échelle, plein écran, épingles et légende.
    Inclus par parc/_lieu_js, juste après Leaflet. Expose window.KitCarte.
--}}
<script>
window.KitCarte = !window.L ? null : (function(){
    // Fonds Esri (sans clé d'accès) : « Épuré » met les opérations en valeur, « Rues » détaille la voirie
    var ESRI = 'https://server.arcgisonline.com/ArcGIS/rest/services/';
    var A_ESRI = 'Fond &copy; <a href="https://www.esri.com">Esri</a>, HERE, Garmin, &copy; contributeurs OpenStreetMap';
    var FONDS = {
        epure:     {lib: 'Épuré', url: ESRI + 'Canvas/World_Light_Gray_Base/MapServer/tile/{z}/{y}/{x}', noms: ESRI + 'Canvas/World_Light_Gray_Reference/MapServer/tile/{z}/{y}/{x}', attr: A_ESRI, natif: 16},
        nuit:      {url: ESRI + 'Canvas/World_Dark_Gray_Base/MapServer/tile/{z}/{y}/{x}', noms: ESRI + 'Canvas/World_Dark_Gray_Reference/MapServer/tile/{z}/{y}/{x}', attr: A_ESRI, natif: 16},
        // Rues : OpenStreetMap standard (voirie, lieux, commerces ; données de la communauté)
        rues:      {lib: 'Rues', url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', attr: '&copy; <a href="https://www.openstreetmap.org/copyright">contributeurs OpenStreetMap</a>', natif: 19},
        satellite: {lib: 'Satellite', url: ESRI + 'World_Imagery/MapServer/tile/{z}/{y}/{x}', noms: ESRI + 'Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}',
            attr: 'Imagerie &copy; Esri, Maxar, Earthstar Geographics', natif: 19}
    };
    var NOMS_FONDS = ['epure', 'rues', 'satellite'];
    var TYPES = {
        panne:       {lib: 'Panne', c: '#e8590c', ic: '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/>'},
        maintenance: {lib: 'Maintenance', c: '#1c7ed6', ic: '<path d="M4 7h16M4 12h16M4 17h10"/><circle cx="18" cy="17" r="2"/>'},
        penalite:    {lib: 'Pénalité', c: '#7048e8', ic: '<path d="M12 4 2.5 20h19L12 4z"/><path d="M12 10v4M12 17v.5"/>'},
        lieu:        {lib: 'Lieu', c: '#2e74b5', ic: '<circle cx="12" cy="12" r="3" stroke-width="4"/>'}
    };
    var cartes = [];
    var nuit = function(){ return document.documentElement.classList.contains('nuit'); };
    var choix = function(){ try { var f = localStorage.getItem('carte-fond'); return NOMS_FONDS.indexOf(f) >= 0 ? f : 'epure'; } catch (e) { return 'epure'; } };

    function poserFond(c, nom){
        (c._kcCouches || []).forEach(function(l){ c.removeLayer(l); });
        var f = nom === 'epure' && nuit() ? FONDS.nuit : FONDS[nom];
        c._kcCouches = [L.tileLayer(f.url, {maxZoom: 19, maxNativeZoom: f.natif, attribution: f.attr}).addTo(c)];
        // Noms des lieux au-dessus du fond, sous les épingles
        if (f.noms) c._kcCouches.push(L.tileLayer(f.noms, {maxZoom: 19, maxNativeZoom: f.natif, pane: 'shadowPane'}).addTo(c));
        c._kcFond = nom; c._kcNuit = nuit();
        var z = c.getContainer().querySelector('.kc-fonds');
        if (z) z.querySelectorAll('button').forEach(function(b){ b.classList.toggle('actif', b.dataset.fond === nom); });
        c.getContainer().classList.toggle('kc-satellite', nom === 'satellite');
    }

    /* Rose des vents : le nord géographique est en haut (projection Web Mercator, carte non pivotée) */
    var Nord = L.Control.extend({
        options: {position: 'topright'},
        onAdd: function(){
            var d = L.DomUtil.create('div', 'kc-nord');
            d.title = 'Nord géographique';
            d.innerHTML = '<svg viewBox="0 0 64 64" width="46" height="46" aria-label="Nord">'
                + '<circle cx="32" cy="34" r="22" class="kc-n-fond"/>'
                + '<circle cx="32" cy="34" r="17.5" class="kc-n-cercle"/>'
                + '<path d="M32 18v2M32 48v2M16 34h2M46 34h2" class="kc-n-graduation"/>'
                + '<path d="M32 15 37 34h-10z" class="kc-n-nord"/><path d="M32 53 27 34h10z" class="kc-n-sud"/>'
                + '<circle cx="32" cy="34" r="2.2" class="kc-n-axe"/>'
                + '<text x="32" y="10" text-anchor="middle" class="kc-n-lettre">N</text></svg>';
            return d;
        }
    });

    /* Choix du fond de carte */
    var Fonds = L.Control.extend({
        options: {position: 'topright'},
        onAdd: function(c){
            var d = L.DomUtil.create('div', 'kc-fonds');
            NOMS_FONDS.forEach(function(n){
                var b = L.DomUtil.create('button', '', d); b.type = 'button'; b.dataset.fond = n; b.textContent = FONDS[n].lib;
                L.DomEvent.on(b, 'click', function(e){ L.DomEvent.stop(e); try { localStorage.setItem('carte-fond', n); } catch (x) {} poserFond(c, n); });
            });
            L.DomEvent.disableClickPropagation(d);
            return d;
        }
    });

    /* Plein écran (salle de réunion, présentation à la direction) */
    var PleinEcran = L.Control.extend({
        options: {position: 'topleft'},
        onAdd: function(c){
            var d = L.DomUtil.create('div', 'leaflet-bar kc-plein');
            var a = L.DomUtil.create('a', '', d); a.href = '#'; a.title = 'Plein écran'; a.setAttribute('role', 'button');
            a.innerHTML = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>';
            L.DomEvent.on(a, 'click', function(e){
                L.DomEvent.stop(e);
                var el = c.getContainer();
                if (document.fullscreenElement) document.exitFullscreen(); else if (el.requestFullscreen) el.requestFullscreen();
            });
            document.addEventListener('fullscreenchange', function(){ setTimeout(function(){ c.invalidateSize(); }, 120); });
            return d;
        }
    });

    function creer(el, opts){
        opts = opts || {};
        var c = L.map(el, {zoomControl: false, attributionControl: true, zoomSnap: .5, wheelPxPerZoomLevel: 90}).setView(opts.centre || [5.34, -4.02], opts.zoom || 11);
        c.attributionControl.setPrefix(false);
        L.control.zoom({position: 'topleft', zoomInTitle: 'Rapprocher', zoomOutTitle: 'Éloigner'}).addTo(c);
        if (opts.pleinEcran) new PleinEcran().addTo(c);
        new Fonds().addTo(c);
        new Nord().addTo(c);
        L.control.scale({imperial: false, position: 'bottomright', maxWidth: 110}).addTo(c);
        c.getContainer().classList.add('kc');
        poserFond(c, choix());
        cartes.push(c);
        return c;
    }

    /*
     * Marqueur rond : la couleur et le pictogramme disent le type ; plein = en cours, blanc cerclé = clôturé.
     * Position relevée mais pas encore confirmée sur le terrain : anneau pointillé autour du cercle.
     */
    function htmlPoint(type, ouvert, aConfirmer, taille){
        var t = TYPES[type], s = taille || 24;
        return '<span class="kc-pt-in' + (ouvert ? '' : ' clos') + (aConfirmer ? ' aconf' : '') + '" style="--c:' + t.c + ';width:' + s + 'px;height:' + s + 'px">'
            + '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">' + t.ic + '</svg></span>';
    }
    function point(type, o){
        o = o || {};
        return L.divIcon({className: 'kc-pt', iconSize: [24, 24], iconAnchor: [12, 12], popupAnchor: [0, -12],
            html: htmlPoint(type, o.ouvert !== false, !!o.aConfirmer)});
    }
    /* Regroupement d'opérations au même endroit : anneau aux couleurs des types présents, nombre au centre */
    function groupe(pts){
        var n = pts.length, parts = {panne: 0, maintenance: 0, penalite: 0}, deg = 0, segs = [];
        pts.forEach(function(p){ parts[p.type]++; });
        Object.keys(parts).forEach(function(k){ if (!parts[k]) return; var a = parts[k] / n * 360; segs.push(TYPES[k].c + ' ' + deg + 'deg ' + (deg + a) + 'deg'); deg += a; });
        var s = n < 5 ? 30 : (n < 15 ? 36 : 42);
        return L.divIcon({className: 'kc-groupe', iconSize: [s, s], iconAnchor: [s / 2, s / 2], popupAnchor: [0, -s / 2],
            html: '<div style="width:' + s + 'px;height:' + s + 'px;background:conic-gradient(' + segs.join(',') + ')"><b>' + n + '</b></div>'});
    }
    /*
     * Déclarations sans position (commune seule) : pas de marqueur par opération, une zone discrète par commune
     * (contour pointillé et étiquette « Commune · n »), pour ne pas faire passer une approximation pour un lieu exact.
     */
    function zone(latlng){
        return L.circle(latlng, {radius: 1300, color: '#64748b', weight: 1.2, dashArray: '3 6', fillColor: '#94a3b8', fillOpacity: .06, interactive: false});
    }
    function etiquetteZone(commune, n){
        var txt = (commune || 'Commune') + ' · ' + n;
        return L.divIcon({className: 'kc-zone', iconSize: null, iconAnchor: [0, 0], popupAnchor: [0, -12],
            html: '<span title="' + n + ' déclaration(s) à localiser sur le terrain">' + txt.replace(/</g, '&lt;') + '</span>'});
    }

    // Mode nuit : le plan bascule sur un fond sombre (la carte garde ses vraies couleurs, hors inversion)
    new MutationObserver(function(){ cartes.forEach(function(c){ if (c._kcFond === 'epure' && c._kcNuit !== nuit()) poserFond(c, 'epure'); }); })
        .observe(document.documentElement, {attributes: true, attributeFilter: ['class']});

    return {creer: creer, point: point, htmlPoint: htmlPoint, groupe: groupe, zone: zone, etiquetteZone: etiquetteZone, TYPES: TYPES};
})();
</script>
