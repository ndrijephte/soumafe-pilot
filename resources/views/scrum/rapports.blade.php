@extends('layouts.app')
@section('sousTitre', 'Projets & Sprints')
@section('titre', 'Rapports Daily Scrum')

@push('styles')
<style>
.filtre{display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;margin-bottom:14px}
.filtre label{display:block;font-size:11px;font-weight:600;color:var(--gris);text-transform:uppercase;margin-bottom:3px}
.filtre select,.filtre input{height:34px;padding:5px 10px;border:1px solid var(--bord);border-radius:8px;font-size:12.5px;background:#fff;box-sizing:border-box}
.col-dt{width:12%}.col-pj{width:25%}.col-dl{width:13%}.col-sc{width:17%}.col-st{width:13%}.col-pa{width:10%}.col-df{width:8%}
.vide{text-align:center;color:var(--gris);padding:30px}
/* Rapports du jour : mis en avant (fond, liseré, étiquette) */
.sc-tbl tr.auj td{background:#f2f7fc}
.sc-tbl tr.auj td:first-child{box-shadow:inset 3px 0 0 var(--accent)}
.sc-tbl tr.auj:hover td{background:#e6f0fa}
.sc-tbl tr.passe td{color:#64748b}
.etq-auj{display:inline-block;font-size:10px;font-weight:600;letter-spacing:.3px;text-transform:uppercase;background:#dbe8f6;color:var(--bleu);border-radius:6px;padding:1px 7px;margin-bottom:3px}
.sep-jour td{background:#f4f7fb!important;font-size:10.5px;font-weight:600;color:#4b6b8f;text-transform:uppercase;letter-spacing:.4px;padding:6px 10px!important;box-shadow:none!important}
.du-jour{display:grid;grid-template-columns:150px minmax(0,1fr);gap:14px;align-items:center;background:#f2f7fc;border:1px solid #d6e4f3;border-radius:12px;padding:12px 14px;margin-bottom:14px}
.du-jour .titre{display:flex;flex-direction:column;gap:2px;padding-right:12px;border-right:1px solid #d6e4f3}
.du-jour .titre b{font-size:14px;font-weight:600;color:var(--bleu)}
.du-jour .titre span{font-size:12px;color:#4b6b8f}
.du-jour .titre em{font-style:normal;font-size:11px;color:#6b8db3}
.du-jour .cartes{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:8px}
.du-jour a.carte-jour{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:2px 10px;align-items:center;background:#fff;border:1px solid #d6e4f3;border-radius:10px;padding:9px 12px;text-decoration:none;color:#1e293b;transition:border-color .15s,box-shadow .15s}
.du-jour a.carte-jour:hover{border-color:var(--accent);box-shadow:0 2px 8px rgba(46,116,181,.12)}
.du-jour a.carte-jour strong{font-size:12.5px;font-weight:600;color:var(--bleu);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.du-jour a.carte-jour small{grid-column:1;font-size:11px;color:#64748b}
.du-jour a.carte-jour .etats{grid-column:2;grid-row:1 / span 2;display:flex;flex-direction:column;align-items:flex-end;gap:3px}
.du-jour .aucun{font-size:12.5px;color:#4b6b8f}
.sp-cours{display:flex;align-items:center;gap:14px;flex-wrap:wrap;background:#fff;border:1px solid var(--bord);border-radius:12px;padding:10px 14px;margin-bottom:14px}
.sp-cours .sp-info{flex:1;min-width:220px;display:flex;flex-direction:column;gap:2px}
.sp-cours .sp-info b{font-size:13.5px;font-weight:600;color:var(--bleu);display:flex;align-items:center;gap:7px}
.sp-cours .sp-info b i{width:8px;height:8px;border-radius:50%;background:var(--ok,#16a34a);box-shadow:0 0 0 3px #dcfce7}
.sp-cours .sp-info span{font-size:12px;color:var(--gris)}
.sp-cours .sp-act{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.sp-cours .sp-act form{margin:0}
.sp-cours .sp-act .note{font-size:12px;color:var(--gris)}
.sp-cours .btn svg{width:14px;height:14px}
@media(max-width:700px){.du-jour{grid-template-columns:1fr}.du-jour .titre{border-right:none;padding-right:0}}
.type-hs{display:inline-block;font-size:10px;font-weight:600;background:#e6f0fa;color:#1f4e79;border-radius:8px;padding:1px 7px;margin-left:4px}
dialog.dlg{border:none;border-radius:14px;padding:22px;width:620px;max-width:95vw;box-shadow:0 8px 30px rgba(0,0,0,.18);max-height:90vh;overflow-y:auto}
dialog.dlg::backdrop{background:rgba(22,56,92,.35)}
.grille2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:10px}
.parts{max-height:240px;overflow-y:auto;border:1px solid var(--bord);border-radius:8px;padding:6px 10px;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:2px 10px}
.parts label,.champ .parts label{display:flex;align-items:center;gap:6px;font-size:12.5px;cursor:pointer;text-transform:none;font-weight:400;color:#1e293b;margin:0;padding:3px 0}
.parts input,.champ .parts input{width:auto;margin:0}
</style>
@endpush

@section('contenu')
@include('scrum._styles')
<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap">
    <div>
        <h2>Rapports Daily Scrum</h2>
        <div class="crumb" style="margin-bottom:12px">Daily de sprint et hors sprint, tous projets confondus.</div>
    </div>
    @if($peutCreer)<button type="button" class="btn" onclick="document.getElementById('dlg-hs').showModal()">+ Daily hors sprint</button>@endif
</div>
@if(session('succes'))<div class="alerte ok">{{ session('succes') }}</div>@endif
@if(session('erreur'))<div class="alerte ko">{{ session('erreur') }}</div>@endif
@if($errors->any())<div class="alerte ko">{{ $errors->first() }}</div>@endif

<form method="GET" class="filtre">
    <div><label>Projet</label><select name="projet_id" onchange="this.form.submit()">
        <option value="">Tous</option>
        <option value="transversal" @selected(request('projet_id') === 'transversal')>Transversal (sans projet)</option>
        @foreach($projets as $pj)<option value="{{ $pj->id }}" @selected(request('projet_id') == $pj->id)>{{ $pj->libelle }}</option>@endforeach
    </select></div>
    <div><label>Type</label><select name="type" onchange="this.form.submit()">
        <option value="">Tous</option>
        <option value="sprint" @selected(request('type') === 'sprint')>Daily de sprint</option>
        <option value="hors_sprint" @selected(request('type') === 'hors_sprint')>Daily hors sprint</option>
    </select></div>
    <div><label>Du</label><input type="date" name="du" value="{{ request('du') }}"></div>
    <div><label>Au</label><input type="date" name="au" value="{{ request('au') }}"></div>
    <button class="btn sm" style="height:34px">Filtrer</button>
    @if(request()->hasAny(['projet_id', 'type', 'du', 'au']))<a href="{{ route('scrum.rapports') }}" class="btn sm sec" style="height:34px">Réinitialiser</a>@endif
</form>

@if($enCours)
@php
    $spc = $enCours['sprint']; $auj = $enCours['aujourdhui']; $der = $enCours['dernier'];
    $icCal = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>';
    $icCrayon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>';
@endphp
{{-- Projet choisi avec un sprint en cours : le rapport du jour à portée de clic --}}
<div class="sp-cours">
    <div class="sp-info">
        <b><i></i><a href="{{ route('scrum.dailies', $spc) }}" style="color:inherit;text-decoration:none">Sprint {{ $spc->numero }} en cours — {{ $spc->projet->libelle }}</a></b>
        <span>Du {{ $spc->date_debut->format('d/m/Y') }} au {{ $spc->date_fin->format('d/m/Y') }}@if($spc->objectif) · {{ \Illuminate\Support\Str::limit($spc->objectif, 90) }}@endif</span>
    </div>
    <div class="sp-act">
        <a href="{{ route('scrum.dailies', $spc) }}" class="btn sm" title="Calendrier des Daily du sprint : chaque jour ouvre son rapport">{!! $icCal !!}Vue Daily Scrum du sprint</a>
        @if($der)<a href="{{ $der->url() }}" class="btn sm sec" title="{{ ucfirst($der->date_reunion->translatedFormat('l d/m/Y')) }}">Dernier rapport (jour {{ $der->numero_jour }})</a>@endif
        @if($auj)
            <a href="{{ $auj->url() }}" class="btn sm sec">{!! $enCours['editable'] ? $icCrayon . 'Éditer le rapport du jour' : 'Ouvrir le rapport du jour' !!}</a>
        @elseif($enCours['peutCreer'])
            <form method="POST" action="{{ route('scrum.daily.store', $spc) }}">@csrf
                <input type="hidden" name="date_reunion" value="{{ today()->toDateString() }}">
                <button class="btn sm sec">{!! $icCrayon !!}Créer et éditer le rapport du jour</button>
            </form>
        @elseif($enCours['existe'])
            <span class="note">Rapport du jour en cours de rédaction par le scribe.</span>
        @elseif($enCours['depasse'])
            <span class="note">Sprint arrivé à terme le {{ $spc->date_fin->format('d/m/Y') }} : plus de Daily, il reste à le clôturer.</span>
        @elseif(!$enCours['programme'])
            <span class="note">Pas de Daily aujourd’hui (jour non travaillé).</span>
        @else
            <span class="note">Le rapport du jour n’est pas encore créé.</span>
        @endif
    </div>
</div>
@endif

@if($duJour !== null)
<div class="du-jour">
    <div class="titre"><b>Aujourd'hui</b><span>{{ ucfirst(today()->translatedFormat('l j F')) }}</span>@if($duJour->isNotEmpty())<em>{{ $duJour->count() }} Daily</em>@endif</div>
    @if($duJour->isEmpty())
    <span class="aucun">Aucun Daily Scrum tenu aujourd'hui pour l'instant.</span>
    @else
    <div class="cartes">
        @foreach($duJour as $d)
        @php [$libS, $clsS] = $d->statutPublication(); @endphp
        <a href="{{ $d->url() }}" class="carte-jour" title="Ouvrir le Daily">
            <strong>{{ $d->contexte() }}</strong>
            <small>Jour {{ $d->numero_jour }}{{ $d->heure_debut ? ' · ' . substr($d->heure_debut, 0, 5) : '' }} · {{ $d->entrees_count }} participant(s)</small>
            <span class="etats"><span class="pill {{ $clsS }}">{{ $libS }}</span>@if($d->defis_count)<span class="pill p-cours">{{ $d->defis_count }} défi(s)</span>@endif</span>
        </a>
        @endforeach
    </div>
    @endif
</div>
@endif

<div class="panneau">
<h3><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg> Liste des rapports <span class="h3-info">{{ $dailies->total() }} rapport(s)</span></h3>
<table class="sc-tbl">
    <thead><tr><th class="col-dt">Date</th><th class="col-pj">Contexte</th><th class="col-dl">Réunion</th><th class="col-sc">Rédacteur (scribe)</th><th class="col-st ctr">Statut</th><th class="col-pa ctr">Participants</th><th class="col-df ctr">Défis</th></tr></thead>
    <tbody>
    @php $vuAuj = false; $vuAvant = false; @endphp
    @forelse($dailies as $d)
        @php $estAuj = $d->date_reunion->isToday(); @endphp
        @if($estAuj && !$vuAuj)@php $vuAuj = true; @endphp<tr class="sep-jour"><td colspan="7">Aujourd'hui</td></tr>@endif
        @if(!$estAuj && $d->date_reunion->lt(today()) && !$vuAvant)@php $vuAvant = true; @endphp @if($vuAuj)<tr class="sep-jour"><td colspan="7">Jours précédents</td></tr>@endif @endif
        <tr style="cursor:pointer" class="{{ $estAuj ? 'auj' : '' }}" onclick="location.href='{{ $d->url() }}'">
            <td>@if($estAuj)<span class="etq-auj">Aujourd'hui</span><br>@endif{{ ucfirst($d->date_reunion->translatedFormat('D d/m/Y')) }}</td>
            <td class="nom">{{ $d->contexte() }}@if($d->estHorsSprint())<span class="type-hs">Hors sprint</span>@endif
                @if($d->objet)<small>{{ $d->objet }}</small>@endif</td>
            <td><a href="{{ $d->url() }}" style="color:var(--accent);font-weight:600;text-decoration:none">Daily - jour {{ $d->numero_jour }}</a></td>
            <td>{{ $scribes->get($d->roleUserId('scribe'))?->nomComplet() ?? '—' }}</td>
            @php [$libS, $clsS] = $d->statutPublication(); @endphp
            <td class="ctr"><span class="pill {{ $clsS }}" @if($d->estPublie()) title="Publié le {{ $d->publie_le->format('d/m/Y') }}" @endif>{{ $libS }}</span></td>
            <td class="ctr">{{ $d->entrees_count }}</td>
            <td class="ctr">@if($d->defis_count)<span class="pill p-cours">{{ $d->defis_count }}</span>@else - @endif</td>
        </tr>
    @empty
        <tr><td colspan="7" class="vide">Aucun Daily Scrum enregistré.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div style="margin-top:12px">{{ $dailies->links() }}</div>

{{-- Daily hors sprint : rattaché à un projet sans sprint, ou transversal --}}
<dialog id="dlg-hs" class="dlg">
    <h3 style="color:var(--bleu);margin:0 0 4px">Nouveau Daily hors sprint</h3>
    <p style="font-size:12px;color:var(--gris);margin:0 0 12px">Lignes pré-remplies avec les tâches de chaque participant (sprints en cours et hors sprint).</p>
    <form method="POST" action="{{ route('scrum.daily.hors-sprint') }}">@csrf
        <div class="grille2">
            <div class="champ"><label>Date</label><input type="date" name="date_reunion" value="{{ old('date_reunion', today()->toDateString()) }}" required></div>
            <div class="champ"><label>Projet</label>
                <select name="projet_id" id="hs-projet" onchange="preselection(this.value)">
                    <option value="">Aucun (transversal)</option>
                    @foreach($projets as $pj)<option value="{{ $pj->id }}" @selected(old('projet_id') == $pj->id)>{{ $pj->libelle }}</option>@endforeach
                </select></div>
            <div class="champ"><label>Heure début</label><input type="time" name="heure_debut" value="{{ old('heure_debut', $heureDefaut['heure_debut']) }}"></div>
            <div class="champ"><label>Heure fin</label><input type="time" name="heure_fin" value="{{ old('heure_fin', $heureDefaut['heure_fin']) }}"></div>
        </div>
        <div class="champ" style="margin-top:10px"><label>Objet</label><input name="objet" value="{{ old('objet') }}" maxlength="150" placeholder="Ex. Daily équipe opérations"></div>
        <div class="champ" style="margin-top:10px"><label>Participants</label>
            <div class="parts">
                @foreach($collaborateurs as $c)<label><input type="checkbox" name="participants[]" value="{{ $c->id }}" @checked(in_array($c->id, old('participants', [])))> {{ $c->nomComplet() }}</label>@endforeach
            </div>
        </div>
        <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:14px">
            <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
            <button class="btn">Créer et pré-remplir</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
<script>
// Choisir un projet pré-coche son équipe
const equipes = @json($equipes);
function preselection(projet) {
    if (!projet) return;
    const ids = (equipes[projet] || []).map(String);
    document.querySelectorAll('.parts input').forEach(c => { c.checked = ids.includes(c.value); });
}
@if($peutCreer && ($errors->any() || session('erreur')))document.getElementById('dlg-hs').showModal();@endif
</script>
@endpush
