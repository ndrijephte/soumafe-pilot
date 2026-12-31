@extends('layouts.app')
@section('sousTitre', 'Projets & Sprints')
@section('titre', 'Points individuels - Sprint ' . $sprint->numero . ' - ' . $sprint->projet->libelle)

@push('styles')
<style>
.pts{display:grid;grid-template-columns:310px minmax(0,1fr);gap:14px;align-items:start}
/* Agrandi : la liste se replie, l'aperçu prend toute la largeur et la hauteur de l'écran */
.pts.grand{grid-template-columns:minmax(0,1fr)}
.pts.grand .pts-liste{display:none}
.pts.grand .pts-apercu .cadre{height:calc(100vh - 140px)}
.pts-liste{background:#fff;border:1px solid var(--bord);border-radius:12px;overflow:hidden;position:sticky;top:12px}
.pts-liste .tete{padding:12px 14px 10px;border-bottom:1px solid var(--bord)}
.pts-liste .tete b{display:block;font-size:13px;font-weight:600;color:var(--bleu)}
.pts-liste .tete span{font-size:11.5px;color:var(--gris)}
.pts-liste .tete input{margin-top:8px;width:100%;box-sizing:border-box;height:32px;padding:5px 10px;border:1px solid var(--bord);border-radius:8px;font:inherit;font-size:12.5px}
.pts-liste .tete input:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px rgba(46,116,181,.12)}
.pts-liste ul{list-style:none;margin:0;padding:4px 0;max-height:calc(100vh - 260px);overflow-y:auto}
.pts-liste li button{display:grid;grid-template-columns:34px minmax(0,1fr) auto;gap:2px 10px;align-items:center;width:100%;text-align:left;background:none;border:none;padding:8px 14px;cursor:pointer;font:inherit;color:#1e293b}
.pts-liste li button:hover{background:#f6f9fc}
.pts-liste li button.sel{background:#eaf2fb}
.pts-liste .av{grid-row:1 / span 2;width:34px;height:34px;border-radius:50%;background:#e2e8f0;color:#334155;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:600}
.pts-liste .sel .av{background:var(--accent);color:#fff}
.pts-liste .nom{font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pts-liste .role{grid-column:2;font-size:11.5px;color:var(--gris);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pts-liste .chiffre{grid-column:3;grid-row:1 / span 2;text-align:right;font-size:11.5px;color:var(--gris);white-space:nowrap}
.pts-liste .chiffre b{display:block;font-size:13px;color:#1e293b;font-weight:600}
.pts-liste .chiffre .ko{color:var(--ko)}
.pts-liste .vide{padding:14px;font-size:12.5px;color:var(--gris)}
.pts-apercu{background:#fff;border:1px solid var(--bord);border-radius:12px;overflow:hidden}
.pts-apercu .barre{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:10px 14px;border-bottom:1px solid var(--bord)}
.pts-apercu .barre .qui{flex:1;min-width:200px}
.pts-apercu .barre .qui b{display:block;font-size:14px;font-weight:600;color:var(--bleu)}
.pts-apercu .barre .qui span{font-size:12px;color:var(--gris)}
.pts-apercu .barre .btn svg{width:15px;height:15px}
.pts-apercu .ico{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:8px;border:1px solid var(--bord);color:#475569;background:#fff}
.pts-apercu .ico:hover{border-color:var(--accent);color:var(--accent)}
.pts-apercu .ico svg{width:16px;height:16px}
.pts-apercu .cadre{position:relative;background:#eef2f7;height:calc(100vh - 230px);min-height:560px}
.pts-apercu iframe{width:100%;height:100%;border:none;display:block}
.pts-apercu .charge{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;gap:10px;font-size:13px;color:#475569;background:#eef2f7}
.pts-apercu .charge i{width:18px;height:18px;border:2px solid #cbd5e1;border-top-color:var(--accent);border-radius:50%;animation:pts-tour .8s linear infinite}
@keyframes pts-tour{to{transform:rotate(360deg)}}
@media(max-width:900px){.pts{grid-template-columns:1fr}.pts-liste{position:static}.pts-liste ul{max-height:260px}}
</style>
@endpush

@section('contenu')
@include('scrum._entete', ['sprint' => $sprint, 'actif' => 'points', 'page' => 'Points individuels'])
@php
    $initiales = fn($u) => mb_strtoupper(mb_substr((string) $u->name, 0, 1) . mb_substr((string) ($u->prenom ?: ''), 0, 1));
    $url = fn($id, $format, $apercu = false) => route('scrum.point', ['sprint' => $sprint, 'user' => $id, 'format' => $format] + ($apercu ? ['apercu' => 1] : []));
@endphp
@if(!$choisi)
<div class="carte" style="color:var(--gris)">Aucun membre sur ce sprint.</div>
@else
<div class="pts">
    <div class="pts-liste" role="navigation" aria-label="Collaborateurs du sprint">
        <div class="tete">
            <b>{{ $tous ? 'Collaborateurs du sprint' : 'Votre point de sprint' }}</b>
            <span>{{ $tous ? $membres->count() . ' membre(s) · tâches terminées sur le sprint' : 'Seul votre point vous est accessible.' }}</span>
            @if($membres->count() > 6)<input type="search" placeholder="Rechercher un collaborateur…" oninput="ptsFiltrer(this.value)" aria-label="Rechercher un collaborateur">@endif
        </div>
        <ul id="pts-ul">
            @foreach($membres as $m)
            @php $taux = $m['taches'] ? (int) round($m['faites'] / $m['taches'] * 100) : null; @endphp
            <li data-nom="{{ mb_strtolower($m['u']->nomComplet()) }}">
                <button type="button" class="{{ $m['u']->id === $choisi['u']->id ? 'sel' : '' }}" data-id="{{ $m['u']->id }}"
                    data-nom="{{ $m['u']->nomComplet() }}" data-role="{{ $m['u']->roleLibelle() }}" onclick="ptsChoisir(this)">
                    <span class="av">{{ $initiales($m['u']) }}</span>
                    <span class="nom">{{ $m['u']->nomComplet() }}</span>
                    <span class="role">{{ $m['u']->roleLibelle() }}</span>
                    <span class="chiffre">@if($m['taches'])<b>{{ $taux }} %</b>{{ $m['faites'] }}/{{ $m['taches'] }}@if($m['bloquees']) · <span class="ko">{{ $m['bloquees'] }} bloq.</span>@endif @else<b>—</b>aucune tâche @endif</span>
                </button>
            </li>
            @endforeach
        </ul>
        <div class="vide" id="pts-aucun" hidden>Aucun collaborateur ne correspond.</div>
    </div>

    <section class="pts-apercu" aria-label="Aperçu du point de sprint">
        <div class="barre">
            <div class="qui"><b id="pts-nom">{{ $choisi['u']->nomComplet() }}</b><span id="pts-role">{{ $choisi['u']->roleLibelle() }}</span> <span>· Sprint {{ $sprint->numero }}</span></div>
            <a class="ico" id="pts-onglet" href="{{ $url($choisi['u']->id, 'pdf', true) }}" onclick="event.preventDefault();ptsAgrandir(this)" title="Agrandir l’aperçu" aria-label="Agrandir l’aperçu" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg></a>
            <a class="btn sec" id="pts-xlsx" href="{{ $url($choisi['u']->id, 'xlsx') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="3" x2="9" y2="21"/></svg>Excel</a>
            <a class="btn" id="pts-pdf" href="{{ $url($choisi['u']->id, 'pdf') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>Télécharger le PDF</a>
        </div>
        <div class="cadre">
            <div class="charge" id="pts-charge"><i></i><span>Préparation du point…</span></div>
            <iframe id="pts-cadre" title="Aperçu du point de sprint" data-id="{{ $choisi['u']->id }}"></iframe>
        </div>
    </section>
</div>
@endif
@endsection

@push('scripts')
<script>
var PTS_URL = @json(route('scrum.point', $sprint));
function ptsLien(id, format, apercu){ return PTS_URL + '?user=' + id + '&format=' + format + (apercu ? '&apercu=1' : ''); }
/** Choix d'un collaborateur : l'aperçu et les liens d'export suivent, sans recharger la page. */
function ptsChoisir(b){
    if (b.classList.contains('sel')) return;
    document.querySelectorAll('#pts-ul button.sel').forEach(function(x){ x.classList.remove('sel'); });
    b.classList.add('sel');
    var id = b.dataset.id;
    document.getElementById('pts-nom').textContent = b.dataset.nom;
    document.getElementById('pts-role').textContent = b.dataset.role;
    document.getElementById('pts-pdf').href = ptsLien(id, 'pdf');
    document.getElementById('pts-xlsx').href = ptsLien(id, 'xlsx');
    document.getElementById('pts-onglet').href = ptsLien(id, 'pdf', true);
    history.replaceState(null, '', location.pathname + '?user=' + id);
    ptsCharger(id);
}
function ptsAgrandir(b){
    var g = document.querySelector('.pts').classList.toggle('grand');
    b.title = g ? 'Réduire l’aperçu' : 'Agrandir l’aperçu'; b.setAttribute('aria-label', b.title); b.setAttribute('aria-pressed', g);
    document.querySelector('.pts-apercu').scrollIntoView({block: 'start', behavior: 'smooth'});
}
/**
 * Aperçu : le PDF est téléchargé puis affiché depuis la mémoire du navigateur. La demande précédente est annulée
 * (un clic rapide sur un autre nom ne peut plus afficher l'ancien point) et le cadre est recréé à chaque fois.
 */
var ptsDemande = null, ptsDeja = {};
function ptsAfficher(id, lien){
    var ancien = document.getElementById('pts-cadre'), cadre = document.createElement('iframe');
    cadre.id = 'pts-cadre'; cadre.title = ancien.title; cadre.dataset.id = id;
    cadre.src = lien + '#view=FitH';
    ancien.replaceWith(cadre);
    document.getElementById('pts-charge').hidden = true;
}
function ptsCharger(id){
    var charge = document.getElementById('pts-charge');
    if (ptsDemande) { ptsDemande.abort(); ptsDemande = null; }
    // Aperçu déjà préparé pendant la visite : affichage immédiat
    if (ptsDeja[id]) { ptsAfficher(id, ptsDeja[id]); return; }
    charge.querySelector('span').textContent = 'Préparation du point…';
    charge.querySelector('i').hidden = false;
    charge.hidden = false;
    var ctl = ptsDemande = new AbortController();
    fetch(ptsLien(id, 'pdf', true), {signal: ctl.signal, credentials: 'same-origin', cache: 'no-store'})
        .then(function(r){ if (!r.ok || (r.headers.get('content-type') || '').indexOf('pdf') < 0) throw new Error(r.status); return r.blob(); })
        .then(function(b){
            ptsDeja[id] = URL.createObjectURL(b);
            if (ctl !== ptsDemande) return;
            ptsDemande = null;
            ptsAfficher(id, ptsDeja[id]);
        })
        .catch(function(e){
            if (e.name === 'AbortError') return;
            charge.querySelector('i').hidden = true;
            charge.querySelector('span').textContent = 'L’aperçu n’a pas pu être préparé. Réessayez ou téléchargez le PDF.';
        });
}
document.addEventListener('DOMContentLoaded', function(){ var c = document.getElementById('pts-cadre'); if (c) ptsCharger(c.dataset.id); });
function ptsFiltrer(q){
    q = q.trim().toLowerCase(); var n = 0;
    document.querySelectorAll('#pts-ul li').forEach(function(li){ var ok = !q || li.dataset.nom.indexOf(q) >= 0; li.hidden = !ok; if (ok) n++; });
    document.getElementById('pts-aucun').hidden = n > 0;
}
</script>
@endpush
