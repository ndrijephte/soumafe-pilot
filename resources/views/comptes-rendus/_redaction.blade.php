{{--
    Rédaction à plusieurs : rédacteur, co-rédacteurs autorisés par le pilote, et qui tient la plume.
    $redaction (contrôleur), $editeur : true dans l'éditeur (signal toutes les 30 s, lecture seule si un autre rédige).
--}}
@php
    $co = $redaction['co'];
    $plume = $redaction['plume'];
    $estPiloteR = auth()->user()->estPilote();
    $autre = $plume['detenteur'] && (int) $plume['detenteur']['user_id'] !== (int) auth()->id() ? $plume['detenteur'] : null;
@endphp
<style>
.rd{display:flex;align-items:center;gap:10px;flex-wrap:wrap;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:9px 14px;margin-bottom:12px;font-size:.82rem;color:#475569}
.rd .lib{font-weight:600;color:#1F4E79}
.rd .pers{display:inline-flex;align-items:center;gap:4px;background:#f1f5f9;border-radius:999px;padding:2px 4px 2px 10px;color:#1e293b}
.rd .pers.seul{padding-right:10px}
.rd .pers button{border:none;background:none;color:#94a3b8;cursor:pointer;width:20px;height:20px;border-radius:50%;line-height:1;font-size:15px;padding:0}
.rd .pers button:hover{background:#fee2e2;color:#b91c1c}
.rd .ajout{border:none;background:none;color:var(--accent,#2E74B5);font-weight:600;cursor:pointer;font-size:.8rem;padding:2px 4px;font-family:inherit}
.rd .ajout:hover{text-decoration:underline}
.rd form.choix{display:inline-flex;gap:6px;align-items:center;margin:0}
.rd form.choix[hidden]{display:none}
.rd form.choix select{padding:4px 8px;border:1px solid #cbd5e1;border-radius:7px;font-size:.8rem;font-family:inherit}
.rd form.choix button{border:none;background:var(--accent,#2E74B5);color:#fff;border-radius:7px;padding:5px 11px;font-size:.78rem;font-weight:600;cursor:pointer}
.rd .espace{flex:1}
.rd .plume{display:inline-flex;align-items:center;gap:6px;color:#475569}
.rd .plume:before{content:"";width:7px;height:7px;border-radius:50%;background:#94a3b8}
.rd .plume.moi:before{background:#16a34a}
.rd .plume.autre{color:#b45309;font-weight:600}
.rd .plume.autre:before{background:#d97706}
.cr-lecture #cr-form{pointer-events:none;opacity:.6}
.cr-lecture .rd-info{display:block}
.rd-info{display:none;background:#fffbeb;border:1px solid #fde68a;color:#92400e;border-radius:10px;padding:9px 14px;margin-bottom:12px;font-size:.83rem}
</style>
<div class="rd" id="rd">
    <span class="lib">Rédaction</span>
    <span class="pers seul" title="Rédacteur">{{ $cr->redacteur?->nomComplet() ?? '—' }}</span>
    @foreach($co as $c)
    <span class="pers {{ $estPiloteR && !$cr->estConfirme() ? '' : 'seul' }}" title="Co-rédacteur">{{ $c->nomComplet() }}
        @if($estPiloteR && !$cr->estConfirme())
        <form method="POST" action="{{ route('comptes-rendus.co.retirer', [$cr, $c]) }}" style="display:inline;margin:0" onsubmit="return confirm('Retirer {{ addslashes($c->nomComplet()) }} de la rédaction ?')">@csrf @method('DELETE')<button title="Retirer de la rédaction" aria-label="Retirer" data-sans-icone>&times;</button></form>
        @endif
    </span>
    @endforeach
    @if($redaction['candidats']->isNotEmpty())
    <button type="button" class="ajout" data-sans-icone onclick="this.hidden=true;document.getElementById('rd-choix').hidden=false;document.querySelector('#rd-choix select').focus()">+ Autoriser un co-rédacteur</button>
    <form method="POST" action="{{ route('comptes-rendus.co.ajouter', $cr) }}" class="choix" id="rd-choix" hidden>@csrf
        <select name="user_id" required aria-label="Collaborateur">
            <option value="">— Collaborateur —</option>
            @foreach($redaction['candidats'] as $u)<option value="{{ $u->id }}">{{ $u->nomComplet() }}</option>@endforeach
        </select>
        <button data-sans-icone>Autoriser</button>
    </form>
    @endif
    <span class="espace"></span>
    @if(!$cr->estConfirme())
    <span class="plume {{ $autre ? 'autre' : ($editeur && $plume['plume'] ? 'moi' : '') }}" id="rd-plume">
        @if($autre){{ $autre['nom'] }} rédige depuis {{ $autre['depuis'] }}
        @elseif($editeur && $plume['plume'])Vous tenez la plume
        @else Personne ne rédige en ce moment @endif
    </span>
    @endif
    @if($cr->modifiePar && $cr->updated_at)
    <span style="color:#94a3b8">· modifié par {{ $cr->modifiePar->nomComplet() }} le {{ $cr->updated_at->format('d/m à H:i') }}</span>
    @endif
</div>

@if($editeur && !$cr->estConfirme())
<div class="rd-info" id="rd-info">
    <b id="rd-info-nom">{{ $autre['nom'] ?? '' }}</b> rédige ce compte rendu en ce moment : vous le consultez en lecture seule.
    L'éditeur s'ouvrira de lui-même dès que la plume sera libre, avec son travail à jour.
</div>
<script>
/*
 * Plume de rédaction : un signal toutes les 30 s la garde (ou la prend dès qu'elle se libère).
 * Inactif depuis 4 min avec des modifications : enregistrement automatique, la plume peut alors passer à un autre.
 */
(function () {
    var url = @json(route('comptes-rendus.plume', $cr)), urlLiberer = @json(route('comptes-rendus.plume.liberer', $cr));
    var jeton = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    var racine = document.querySelector('.cr-edit');
    var tenue = @json((bool) $plume['plume']);
    var actif = false, modifie = false, derniereSaisie = Date.now(), enregistreAuto = false;
    if (!tenue) racine.classList.add('cr-lecture');
    ['input', 'keydown', 'click'].forEach(function (ev) { document.addEventListener(ev, function () { actif = true; derniereSaisie = Date.now(); if (ev === 'input') { modifie = true; enregistreAuto = false; } }, true); });
    function etiquette(d) {
        var p = document.getElementById('rd-plume'); if (!p) return;
        var autre = d.detenteur && !d.plume;
        p.className = 'plume ' + (autre ? 'autre' : 'moi');
        p.textContent = autre ? d.detenteur.nom + ' rédige depuis ' + d.detenteur.depuis : 'Vous tenez la plume';
        if (autre) document.getElementById('rd-info-nom').textContent = d.detenteur.nom;
    }
    function signal() {
        var corps = new FormData(); corps.append('_token', jeton); corps.append('actif', actif ? 1 : 0); actif = false;
        fetch(url, {method: 'POST', body: corps, headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}})
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d) return;
                if (!tenue && d.plume) { location.reload(); return; } // plume libérée : contenu à jour, éditeur ouvert
                if (tenue && !d.plume) { tenue = false; racine.classList.add('cr-lecture'); window.scrollTo({top: 0, behavior: 'smooth'}); }
                etiquette(d);
            }).catch(function () {});
    }
    setInterval(signal, 30000);
    // Inactivité prolongée : le travail est enregistré avant que la plume puisse passer à un autre
    setInterval(function () {
        if (!tenue || !modifie || enregistreAuto || Date.now() - derniereSaisie < 240000) return;
        if (typeof syncBeforeSubmit === 'function') syncBeforeSubmit();
        var f = document.getElementById('cr-form');
        var fd = new FormData(f); fd.append('auto', '1'); // n'est pas une activité : la plume reste cessible
        fetch(f.action, {method: 'POST', body: fd, headers: {'X-Requested-With': 'XMLHttpRequest'}, redirect: 'manual'})
            .then(function () { enregistreAuto = true; modifie = false; var p = document.getElementById('rd-plume'); if (p) p.textContent = 'Enregistré automatiquement (inactivité)'; });
    }, 20000);
    // Page quittée : la plume est rendue tout de suite
    window.addEventListener('pagehide', function () {
        if (!tenue) return;
        var corps = new FormData(); corps.append('_token', jeton);
        navigator.sendBeacon(urlLiberer, corps);
    });
    // Enregistrement normal : pas d'alerte d'inactivité ensuite
    document.getElementById('cr-form').addEventListener('submit', function () { modifie = false; });
})();
</script>
@endif
