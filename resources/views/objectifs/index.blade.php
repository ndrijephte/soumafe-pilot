@extends('layouts.app')
@section('sousTitre', 'Objectifs')
@section('titre', 'Objectifs')
@push('styles')
@include('admin._ui')
<style>
.ob-filtres{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.ob-filtres select{padding:7px 10px;border:1px solid var(--bord);border-radius:9px;font-size:12.5px;background:#fff;font-family:inherit}
.ob-periode{display:inline-flex;align-items:center;gap:6px;font-size:12.5px;color:var(--gris)}
.ob-periode input{padding:6px 9px;border:1px solid var(--bord);border-radius:9px;font-size:12.5px;background:#fff;font-family:inherit;color:#1e293b}
/* Bandeau de synthèse : chiffres sur une ligne, séparés par un filet */
.ob-synthese{display:flex;flex-wrap:wrap;background:var(--carte);border:1px solid var(--bord);border-radius:12px;margin-bottom:16px}
.ob-synthese>div{padding:12px 18px;border-right:1px solid #eef2f7}
.ob-synthese>div:last-child{border-right:none}
.ob-synthese b{display:block;font-size:20px;font-weight:700;color:var(--bleu);line-height:1.2}
.ob-synthese span{font-size:11.5px;color:var(--gris)}
.ob-synthese .ko b{color:var(--ko)}
/* Groupe par collaborateur */
.ob-groupe{margin-bottom:16px}
.ob-tete{display:flex;align-items:center;gap:12px;padding:12px 2px 8px}
.ob-tete h3{font-size:14px;color:var(--bleu);margin:0}
.ob-tete .sec{font-size:12px;color:var(--gris)}
.ob-tete .espace{flex:1}
/* Avancement : barre fine + source de la mesure */
.ob-av{min-width:150px}
.ob-av .l{display:flex;align-items:center;gap:8px}
.ob-av .barre{flex:1;height:6px;background:#e8eef5;border-radius:4px;overflow:hidden}
.ob-av .barre i{display:block;height:100%;background:var(--accent);border-radius:4px}
.ob-av .barre i.fini{background:var(--ok)}
.ob-av .pct{font-weight:600;font-size:12.5px;color:#1e293b;min-width:36px;text-align:right}
.ob-av .src{display:block;font-size:11px;color:var(--gris);margin-top:3px}
.ob-retard{color:var(--ko)!important}
.ob-alerte{display:block;font-size:11.5px;color:#b45309;margin-top:2px}
.ob-alerte.retard{color:var(--ko)}
.ob-enfant td:first-child{padding-left:26px}
.ob-enfant .rattache{font-size:11px;color:var(--gris)}
.ib.ouvrir svg{transition:transform .15s}
.ib.ouvrir.ouvert svg{transform:rotate(90deg)}
/* Détail d'un objectif */
.ob-detail td{background:#fafcfe;padding:4px 14px 14px!important}
.ob-detail[hidden]{display:none}
.ob-cols{display:grid;grid-template-columns:1fr 1fr;gap:22px}
.ob-cols h4{display:flex;align-items:center;gap:8px;font-size:12px;color:var(--bleu);margin:12px 0 6px}
.ob-cols h4 .espace{flex:1}
.ob-lien{background:none;border:none;color:var(--accent);font-size:12px;font-weight:600;cursor:pointer;padding:2px 4px;display:inline-flex;align-items:center;gap:4px}
.ob-lien:hover{text-decoration:underline}
.ob-liste{list-style:none;margin:0;padding:0}
.ob-liste li{display:flex;align-items:center;gap:10px;padding:7px 0;border-bottom:1px solid #eef2f7;font-size:12.5px}
.ob-liste li:last-child{border-bottom:none}
.ob-liste .lib{flex:1;min-width:0}
.ob-liste .lib small{display:block;font-size:11px;color:var(--gris)}
.ob-liste .mini{width:70px;height:5px;background:#e8eef5;border-radius:3px;overflow:hidden;flex:none}
.ob-liste .mini i{display:block;height:100%;background:var(--accent)}
.ob-liste .termine .lib{color:var(--gris);text-decoration:line-through}
.ob-vide{font-size:12px;color:var(--gris);padding:6px 0}
.ob-mesure{font-size:12px;color:#334155;background:#f1f6fb;border-radius:9px;padding:8px 12px;margin-top:12px}
.ob-mesure b{color:var(--bleu)}
.ob-maj{display:flex;gap:8px;align-items:center;margin-top:8px}
.ob-maj input{width:90px}
/* Choix d'une tâche à lier */
.ob-taches{max-height:300px;overflow-y:auto;border:1px solid var(--bord);border-radius:9px;margin-top:8px}
.ob-taches label{display:flex;gap:10px;align-items:center;padding:7px 11px;font-size:12.5px;border-bottom:1px solid #f1f5f9;cursor:pointer;text-transform:none;font-weight:400;color:#1e293b;margin:0}
.ob-taches label:hover{background:#f6faff}
.ob-taches label small{margin-left:auto;color:var(--gris);font-size:11px;white-space:nowrap}
.ob-taches label[hidden]{display:none}
@media(max-width:800px){.ob-cols{grid-template-columns:1fr}.ob-synthese>div{flex:1 1 40%}}
</style>
@endpush
@section('contenu')
@php
$ic = fn(string $d, int $s = 16) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$d.'</svg>';
$icChevron = $ic('<polyline points="9 18 15 12 9 6"/>');
$icEdit = $ic('<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/>');
$icCheck = $ic('<polyline points="20 6 9 17 4 12"/>');
$icX = $ic('<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>');
$icTrash = $ic('<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/>');
$icPlus = $ic('<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>', 14);
$icLink = $ic('<path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/>', 14);
$icReset = $ic('<polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 102.13-9.36L1 10"/>');
$icCible = $ic('<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>', 18);
$estPilote = auth()->user()->estPilote();
$libSource = \App\Services\AvancementObjectifs::LIBELLES;
$evalEtat = ['atteint' => ['ok', 'Atteint'], 'partiel' => ['warn', 'Partiel'], 'non_atteint' => ['ko', 'Non atteint'], 'en_cours' => ['mut', 'En cours']];
$validEtat = fn($s) => match ($s) { 'valide' => ['ok', 'Validé'], 'rejete' => ['ko', 'Rejeté'], default => ['warn', 'À valider'] };
$liste = $estPilote ? ($tousObjectifs ?? collect()) : ($mesObjectifs ?? collect());
$nbRetard = $liste->filter(fn($o) => $o->date_echeance && $o->date_echeance->lt(today()) && $o->avancement < 100)->count();
$nbAuto = $liste->filter(fn($o) => !$o->avancementManuel())->count();
@endphp

<h2>Objectifs</h2>
<div class="crumb">Suivi &rsaquo; Objectifs individuels et projets</div>

@if(session('succes'))<div class="ad-alerte ok">{{ session('succes') }}</div>@endif
@if(session('erreur'))<div class="ad-alerte ko">{{ session('erreur') }}</div>@endif
@if($errors->any())<div class="ad-alerte ko">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

{{-- Barre d'outils : filtres (appliqués au changement) et actions, en haut --}}
<div class="ad-barre">
    <form class="ob-filtres" method="GET" action="{{ route('objectifs.index') }}">
        <label class="ob-periode">Du <input type="date" name="du" value="{{ $du->toDateString() }}" onchange="this.form.requestSubmit()" aria-label="Début de la période"></label>
        <label class="ob-periode">au <input type="date" name="au" value="{{ $au->toDateString() }}" onchange="this.form.requestSubmit()" aria-label="Fin de la période"></label>
        @if($estPilote && isset($collaborateurs))
        <select name="user_id" onchange="this.form.submit()" aria-label="Collaborateur">
            <option value="">Tous les collaborateurs</option>
            @foreach($collaborateurs as $c)<option value="{{ $c->id }}" @selected(($filtreUser ?? '') == $c->id)>{{ $c->nomComplet() }}</option>@endforeach
        </select>
        <select name="projet_id" onchange="this.form.submit()" aria-label="Projet">
            <option value="">Tous les projets</option>
            @foreach($projets as $p)<option value="{{ $p->id }}" @selected(($filtreProjet ?? '') == $p->id)>{{ $p->libelle }}</option>@endforeach
        </select>
        @endif
    </form>
    <span class="espace"></span>
    @if($estPilote)
    <form method="POST" action="{{ route('objectifs.evaluer') }}" style="margin:0">@csrf
        <input type="hidden" name="du" value="{{ $du->toDateString() }}"><input type="hidden" name="au" value="{{ $au->toDateString() }}">
        <button class="btn-s" data-sans-icone title="Évaluer automatiquement les objectifs de la période du {{ $du->format('d/m/Y') }} au {{ $au->format('d/m/Y') }}">Évaluer la période</button>
    </form>
    <button type="button" class="btn-p" data-sans-icone onclick="obNouveau()">{!! $icPlus !!} Assigner un objectif</button>
    @endif
</div>

{{-- Synthèse --}}
@if($liste->isNotEmpty())
<div class="ob-synthese">
    @if($estPilote)
    <div><b>{{ $scoreEquipe }} %</b><span>Score de l'équipe</span></div>
    @if(isset($monScore) && $monScore !== null)<div><b>{{ $monScore }} %</b><span>Mon score</span></div>@endif
    @else
    <div><b>{{ \App\Models\Objectif::scoreGroupe($liste) }} %</b><span>Mon score</span></div>
    @endif
    <div><b>{{ $liste->count() }}</b><span>objectif{{ $liste->count() > 1 ? 's' : '' }}</span></div>
    <div><b>{{ $nbAuto }}</b><span>suivi{{ $nbAuto > 1 ? 's' : '' }} automatiquement</span></div>
    <div class="{{ $nbRetard ? 'ko' : '' }}"><b>{{ $nbRetard }}</b><span>échéance{{ $nbRetard > 1 ? 's' : '' }} dépassée{{ $nbRetard > 1 ? 's' : '' }}</span></div>
</div>
@endif

@php
    // Groupes : par collaborateur (pilote) ou un seul groupe (collaborateur) ; sous-objectifs placés sous leur parent
    $groupes = $estPilote ? ($parCollab ?? collect()) : collect($liste->isNotEmpty() ? [auth()->id() => $liste] : []);
    $ordonner = function ($objs) {
        $ids = $objs->pluck('id')->all();
        $sortie = collect();
        foreach ($objs->filter(fn($o) => !$o->parent_id || !in_array($o->parent_id, $ids)) as $o) {
            $sortie->push($o);
            foreach ($objs->where('parent_id', $o->id) as $e) $sortie->push($e);
        }
        return $sortie;
    };
    $nbCol = $estPilote ? 6 : 5;
@endphp

@forelse($groupes as $userId => $objs)
@php
    $collab = $objs->first()->user;
    $indiv = $objs->where('type', '!=', 'projet');
    $sommePond = $indiv->sum('ponderation');
@endphp
<div class="ob-groupe">
    @if($estPilote)
    <div class="ob-tete">
        <h3>{{ $collab?->nomComplet() }}</h3>
        <span class="sec">Score {{ \App\Models\Objectif::scoreGroupe($objs) }} %</span>
        <span class="espace"></span>
        @if($indiv->isNotEmpty())<span class="etat {{ $sommePond === 100 ? 'ok' : ($sommePond > 100 ? 'ko' : 'warn') }}" title="Somme des pondérations des objectifs individuels (100 % attendus)">Pondération {{ $sommePond }} %</span>@endif
    </div>
    @endif
    <div class="ad-panneau">
    <table class="ad-table">
        <thead><tr>
            <th>Objectif</th><th>Avancement</th><th>Échéance</th><th>Évaluation</th>@if($estPilote)<th>Validation</th>@endif<th class="act"></th>
        </tr></thead>
        <tbody>
        @foreach($ordonner($objs) as $o)
        @php
            $m = $o->mesure();
            $ev = $evalEtat[$o->evaluation ?? 'en_cours'] ?? $evalEtat['en_cours'];
            $va = $validEtat($o->statut_validation);
            $retard = $o->date_echeance && $o->date_echeance->lt(today()) && $o->avancement < 100;
            $jours = $o->date_echeance ? (int) today()->diffInDays($o->date_echeance, false) : null;
            $estEnfant = $o->parent_id && $objs->contains('id', $o->parent_id);
            $donnees = [
                'id' => $o->id, 'type' => $o->type ?? 'individuel', 'user_id' => $o->user_id, 'libelle' => $o->libelle,
                'projet_id' => $o->projet_id, 'ponderation' => $o->ponderation, 'avancement' => $o->avancement,
                'date_debut' => $o->date_debut?->toDateString(), 'date_echeance' => $o->date_echeance?->toDateString(),
                'statut' => $o->statut_validation, 'commentaire' => $o->commentaire_pilote, 'priorite' => $o->priorite ?? 'moyenne',
                'parent_id' => $o->parent_id, 'manuel' => $o->avancementManuel(), 'source' => $libSource[$m['source']],
            ];
        @endphp
        <tr class="{{ $estEnfant ? 'ob-enfant' : '' }}">
            <td>
                <strong>{{ $o->libelle }}</strong>
                <span class="sec">
                    @if(($o->type ?? 'individuel') === 'projet')<span class="ad-marque">Projet</span>@endif
                    @if($o->projet){{ $o->projet->libelle }} · @endif
                    Pondération {{ $o->ponderation }} %
                    @if(($nbEx = count($o->exercicesCouverts())) > 1) · sur {{ $nbEx }} exercices @endif
                    @if(($o->priorite ?? 'moyenne') !== 'moyenne') · priorité {{ $o->priorite }}@endif
                    @if($o->parent && !$estEnfant) · rattaché à « {{ $o->parent->libelle }} »@endif
                </span>
                @foreach($o->alertes() as $al)
                    @if($al['type'] !== 'retard')<span class="ob-alerte">{{ $al['msg'] }}</span>@endif
                @endforeach
                @if($o->commentaire_pilote)<span class="sec">« {{ $o->commentaire_pilote }} »</span>@endif
            </td>
            <td class="ob-av">
                <div class="l"><span class="barre"><i class="{{ $o->avancement >= 100 ? 'fini' : '' }}" style="width:{{ min(100, (int) $o->avancement) }}%"></i></span><span class="pct">{{ (int) $o->avancement }} %</span></div>
                <span class="src">{{ $libSource[$m['source']] }}@if($m['total']) · {{ $m['faites'] }}/{{ $m['total'] }}@endif</span>
            </td>
            <td style="white-space:nowrap">
                @if($o->date_echeance)
                    {{ $o->date_echeance->translatedFormat('d M Y') }}
                    @if($o->avancement >= 100)<span class="sec">terminé</span>
                    @elseif($retard)<span class="sec ob-retard">dépassée de {{ -$jours }} j</span>
                    @else<span class="sec">{{ $jours === 0 ? "aujourd'hui" : 'dans ' . $jours . ' j' }}</span>@endif
                @else — @endif
            </td>
            <td><span class="etat {{ $ev[0] }}">{{ $ev[1] }}</span></td>
            @if($estPilote)<td><span class="etat {{ $va[0] }}">{{ $va[1] }}</span></td>@endif
            <td class="act">
                <button type="button" class="ib ouvrir" data-sans-icone title="Détail : indicateurs et tâches" aria-label="Détail" aria-expanded="false" onclick="obDetail(this, {{ $o->id }})">{!! $icChevron !!}</button>
                @if($estPilote)
                <button type="button" class="ib" data-sans-icone title="Modifier" aria-label="Modifier" data-obj="{{ json_encode($donnees) }}" onclick="obModifier(JSON.parse(this.dataset.obj))">{!! $icEdit !!}</button>
                @if($o->statut_validation !== 'valide')
                <form method="POST" action="{{ route('objectifs.valider', $o) }}" style="display:inline">@csrf<button class="ib ok" data-sans-icone title="Valider l'objectif" aria-label="Valider">{!! $icCheck !!}</button></form>
                @endif
                <form method="POST" action="{{ route('objectifs.destroy', $o) }}" style="display:inline" onsubmit="return demanderMotifSuppression(this,'cet objectif')">@csrf @method('DELETE')<input type="hidden" name="motif_suppression" class="motif-suppr-input"><button class="ib ko" data-sans-icone title="Supprimer" aria-label="Supprimer">{!! $icTrash !!}</button></form>
                @endif
            </td>
        </tr>
        {{-- Détail : d'où vient l'avancement, indicateurs, tâches liées --}}
        <tr class="ob-detail" id="ob-detail-{{ $o->id }}" hidden><td colspan="{{ $nbCol }}">
            <div class="ob-mesure">
                @switch($m['source'])
                    @case('kr') Avancement calculé sur les <b>indicateurs</b>, pondérés par leur poids. @break
                    @case('taches') Avancement calculé sur les <b>tâches liées</b> : {{ $m['faites'] }} terminée{{ $m['faites'] > 1 ? 's' : '' }} sur {{ $m['total'] }}. @break
                    @case('cascade') Avancement calculé sur les <b>sous-objectifs</b> ({{ $o->enfants->count() }}), pondérés par leur pondération. @break
                    @case('projet') Avancement calculé sur les <b>tâches {{ ($o->type ?? '') === 'projet' ? 'du projet' : 'du collaborateur dans le projet' }} {{ $o->projet?->libelle }}</b> à échéance entre le {{ $o->date_debut->format('d/m/Y') }} et le {{ $o->date_echeance->format('d/m/Y') }} : {{ $m['faites'] }} terminée{{ $m['faites'] > 1 ? 's' : '' }} sur {{ $m['total'] }}. @break
                    @default Aucune mesure automatique : ni indicateur, ni tâche liée{{ $o->projet_id ? ', ni tâche du projet sur la période' : '' }}. L'avancement est saisi à la main.
                @endswitch
                @if($m['source'] === 'manuel' && !$estPilote && (int) $o->user_id === auth()->id())
                <form method="POST" action="{{ route('objectifs.update', $o) }}" class="ob-maj">@csrf @method('PUT')
                    <input type="number" name="avancement" min="0" max="100" value="{{ (int) $o->avancement }}" class="fm-champ" aria-label="Avancement en %"> %
                    <button class="btn-s" data-sans-icone>Mettre à jour</button>
                </form>
                @endif
            </div>
            <div class="ob-cols">
                <div>
                    <h4>Indicateurs <span class="espace"></span>
                        @if($estPilote && $hasKR)<button type="button" class="ob-lien" data-sans-icone onclick="obIndicateur({{ $o->id }})">{!! $icPlus !!} Ajouter</button>@endif
                    </h4>
                    @if($hasKR && $o->resultats->isNotEmpty())
                    <ul class="ob-liste">
                    @foreach($o->resultats as $kr)
                    @php $p = $kr->progression(); $st = $kr->statutValidation(); @endphp
                    <li>
                        <span class="lib">{{ $kr->libelle }}<small>{{ rtrim(rtrim(number_format((float) $kr->valeur_actuelle, 2, ',', ' '), '0'), ',') }} / {{ rtrim(rtrim(number_format((float) $kr->valeur_cible, 2, ',', ' '), '0'), ',') }} {{ $kr->labelUnite() }} · poids {{ $kr->poids }}</small></span>
                        <span class="mini"><i style="width:{{ min(100, $p) }}%"></i></span>
                        <span class="etat {{ $st === 'atteint' ? 'ok' : ($st === 'non_atteint' ? 'ko' : 'mut') }}">{{ $st === 'atteint' ? 'Atteint' : ($st === 'non_atteint' ? 'Non atteint' : $p . ' %') }}</span>
                        @if($estPilote)
                        <span style="white-space:nowrap">
                        @if($st === 'en_attente')
                            <form method="POST" action="{{ route('objectifs.kr.valider', $kr) }}" style="display:inline">@csrf @method('PUT')<input type="hidden" name="valide" value="1"><button class="ib ok" data-sans-icone title="Marquer atteint">{!! $icCheck !!}</button></form>
                            <form method="POST" action="{{ route('objectifs.kr.valider', $kr) }}" style="display:inline">@csrf @method('PUT')<input type="hidden" name="valide" value="0"><button class="ib ko" data-sans-icone title="Marquer non atteint">{!! $icX !!}</button></form>
                        @else
                            <form method="POST" action="{{ route('objectifs.kr.resetValidation', $kr) }}" style="display:inline">@csrf @method('PUT')<button class="ib" data-sans-icone title="Réinitialiser le verdict">{!! $icReset !!}</button></form>
                        @endif
                            <button type="button" class="ib" data-sans-icone title="Modifier" data-kr="{{ json_encode(['id' => $kr->id, 'libelle' => $kr->libelle, 'type' => $kr->type_mesure, 'cible' => (float) $kr->valeur_cible, 'actuelle' => (float) $kr->valeur_actuelle, 'unite' => $kr->unite, 'poids' => $kr->poids]) }}" onclick="obIndicateur(null, JSON.parse(this.dataset.kr))">{!! $icEdit !!}</button>
                            <form method="POST" action="{{ route('objectifs.kr.destroy', $kr) }}" style="display:inline" onsubmit="return demanderMotifSuppression(this,'cet indicateur')">@csrf @method('DELETE')<input type="hidden" name="motif_suppression" class="motif-suppr-input"><button class="ib ko" data-sans-icone title="Supprimer">{!! $icTrash !!}</button></form>
                        </span>
                        @endif
                    </li>
                    @endforeach
                    </ul>
                    @else
                    <div class="ob-vide">Aucun indicateur.@if($estPilote) Ajoutez-en pour une évaluation mesurable.@endif</div>
                    @endif
                </div>
                <div>
                    <h4>Tâches liées <span class="espace"></span>
                        @if($estPilote && $hasPivot)<button type="button" class="ob-lien" data-sans-icone onclick="obLier({{ $o->id }}, {{ (int) $o->user_id }}, {{ (int) $o->projet_id }}, @js($o->tachesLiees->pluck('id')))">{!! $icLink !!} Lier une tâche</button>@endif
                    </h4>
                    @if($hasPivot && $o->tachesLiees->isNotEmpty())
                    <ul class="ob-liste">
                    @foreach($o->tachesLiees as $t)
                    <li class="{{ $t->statut === 'termine' ? 'termine' : '' }}">
                        <span class="lib">{{ $t->intitule }}<small>{{ $t->echeance ? 'échéance ' . $t->echeance->format('d/m/Y') : '' }}</small></span>
                        <span class="etat {{ ['termine' => 'ok', 'en_cours' => 'bleu', 'bloque' => 'ko', 'reporte' => 'mut'][$t->statut] ?? '' }}">{{ ['a_faire' => 'À faire', 'en_cours' => 'En cours', 'bloque' => 'Bloquée', 'termine' => 'Terminée', 'reporte' => 'Reportée'][$t->statut] ?? $t->statut }}</span>
                        @if($estPilote)
                        <form method="POST" action="{{ route('objectifs.taches.delier', [$o, $t]) }}" style="display:inline">@csrf @method('DELETE')<button class="ib ko" data-sans-icone title="Retirer de l'objectif">{!! $icX !!}</button></form>
                        @endif
                    </li>
                    @endforeach
                    </ul>
                    @else
                    <div class="ob-vide">Aucune tâche liée.@if($m['source'] === 'projet') Les tâches du projet sur la période sont comptées.@endif</div>
                    @endif
                </div>
            </div>
        </td></tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
@empty
<div class="ad-panneau"><div class="ad-vide">Aucun objectif sur cette période.</div></div>
@endforelse

{{-- ==================== FENÊTRES ==================== --}}
@if($estPilote)
<dialog id="dlg-obj" class="fm-dlg">
    <div class="fm-tete"><span class="fm-ic">{!! $icCible !!}</span>
        <div><h3 id="obTitre">Assigner un objectif</h3><p>L'avancement est calculé automatiquement dès qu'il existe des indicateurs, des tâches liées, des sous-objectifs ou des tâches du projet sur la période.</p></div>
    </div>
    <form method="POST" id="formObj" action="{{ route('objectifs.store') }}">
        @csrf
        <div class="fm-ligne2">
            <div><label class="fm-lab" for="fType">Type</label>
                <select name="type" id="fType" class="fm-champ" data-pastilles onchange="obType()">
                    <option value="individuel">Individuel</option><option value="projet">Projet</option>
                </select></div>
            <div><label class="fm-lab" for="fUser">Collaborateur</label>
                <select name="user_id" id="fUser" class="fm-champ" required>
                    <option value="">— Choisir —</option>
                    @foreach($collaborateurs as $c)<option value="{{ $c->id }}">{{ $c->nomComplet() }}</option>@endforeach
                </select></div>
        </div>
        <label class="fm-lab" for="fLib">Objectif</label>
        <input name="libelle" id="fLib" class="fm-champ" required maxlength="255" placeholder="Ex. : livrer le module facturation">
        <label class="fm-lab" for="fProjet">Projet <span class="fac" id="fProjetFac">facultatif</span></label>
        <select name="projet_id" id="fProjet" class="fm-champ" onchange="obResume()">
            <option value="">— Aucun —</option>
            @foreach($projets as $p)<option value="{{ $p->id }}">{{ $p->libelle }}</option>@endforeach
        </select>
        {{-- Période d'atteinte libre : l'objectif peut couvrir plusieurs exercices --}}
        <div class="fm-ligne2">
            <div><label class="fm-lab" for="fDebut">Début</label><input type="date" name="date_debut" id="fDebut" class="fm-champ" required onchange="obDates()"></div>
            <div><label class="fm-lab" for="fEcheance">Échéance</label><input type="date" name="date_echeance" id="fEcheance" class="fm-champ" required onchange="obDates()"></div>
        </div>
        <p class="fm-aide" id="obExercices"></p>
        <div class="fm-ligne2">
            <div><label class="fm-lab" for="fPond">Pondération (%)</label><input type="number" name="ponderation" id="fPond" class="fm-champ" min="0" max="100" required value="20"></div>
            <div><label class="fm-lab" for="fPrio">Priorité</label>
                <select name="priorite" id="fPrio" class="fm-champ" data-pastilles>
                    <option value="haute">Haute</option><option value="moyenne">Moyenne</option><option value="basse">Basse</option>
                </select></div>
        </div>
        @if($hasParent && $objectifsParents->isNotEmpty())
        <label class="fm-lab" for="fParent">Rattaché à <span class="fac">facultatif — l'objectif parent suit l'avancement de ses sous-objectifs</span></label>
        <select name="parent_id" id="fParent" class="fm-champ">
            <option value="">— Aucun —</option>
            @foreach($objectifsParents as $op)<option value="{{ $op->id }}">{{ $op->libelle }}</option>@endforeach
        </select>
        @else
        <input type="hidden" name="parent_id" id="fParent" value="">
        @endif
        <div class="fm-resume" id="obResume"></div>
        <div id="obEdition" hidden class="fm-section">
            <div class="fm-ligne2">
                <div><label class="fm-lab" for="fStatut">Validation</label>
                    <select name="statut_validation" id="fStatut" class="fm-champ" data-pastilles>
                        <option value="en_attente">À valider</option><option value="valide">Validé</option><option value="rejete">Rejeté</option>
                    </select></div>
                <div id="obAvancWrap"><label class="fm-lab" for="fAvanc">Avancement (%)</label>
                    <input type="number" name="avancement" id="fAvanc" class="fm-champ" min="0" max="100">
                    <p class="fm-aide" id="obAvancAide"></p></div>
            </div>
            <label class="fm-lab" for="fComm">Commentaire du pilote <span class="fac">facultatif</span></label>
            <textarea name="commentaire_pilote" id="fComm" class="fm-champ" rows="2" maxlength="500"></textarea>
        </div>
        <div class="fm-pied">
            <button type="button" class="btn-s" data-sans-icone onclick="this.closest('dialog').close()">Annuler</button>
            <button class="btn-p" id="obValider">Ajouter</button>
        </div>
    </form>
</dialog>

<dialog id="dlg-kr" class="fm-dlg" style="width:500px">
    <div class="fm-tete"><span class="fm-ic">{!! $icCible !!}</span>
        <div><h3 id="krTitre">Ajouter un indicateur</h3><p>Résultat mesurable de l'objectif. Les indicateurs pondérés font l'avancement de l'objectif.</p></div>
    </div>
    <form method="POST" id="formKR">
        @csrf
        <label class="fm-lab" for="krLib">Libellé</label>
        <input name="libelle" id="krLib" class="fm-champ" required maxlength="255" placeholder="Ex. : nombre de modules livrés">
        <label class="fm-lab" for="krType">Mesure</label>
        <select name="type_mesure" id="krType" class="fm-champ" data-pastilles>
            <option value="pourcentage">Pourcentage</option><option value="nombre">Nombre</option><option value="binaire">Oui / non</option><option value="monnaie">Montant (FCFA)</option>
        </select>
        <div class="fm-ligne3">
            <div><label class="fm-lab" for="krCible">Cible</label><input type="number" name="valeur_cible" id="krCible" class="fm-champ" required min="0" step="0.01" value="100"></div>
            <div><label class="fm-lab" for="krActuelle">Valeur actuelle</label><input type="number" name="valeur_actuelle" id="krActuelle" class="fm-champ" min="0" step="0.01" value="0"></div>
            <div><label class="fm-lab" for="krUnite">Unité <span class="fac">facultatif</span></label><input name="unite" id="krUnite" class="fm-champ" maxlength="30" placeholder="jours, dossiers…"></div>
        </div>
        <label class="fm-lab" for="krPoids">Poids</label>
        <input type="number" name="poids" id="krPoids" class="fm-champ" required min="1" max="100" value="1" style="max-width:120px">
        <p class="fm-aide">Importance relative parmi les indicateurs de cet objectif.</p>
        <div class="fm-pied">
            <button type="button" class="btn-s" data-sans-icone onclick="this.closest('dialog').close()">Annuler</button>
            <button class="btn-p" id="krValider">Ajouter</button>
        </div>
    </form>
</dialog>

@if($hasPivot)
<dialog id="dlg-tache" class="fm-dlg" style="width:560px">
    <div class="fm-tete"><span class="fm-ic">{!! $ic('<path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/>', 18) !!}</span>
        <div><h3>Lier une tâche</h3><p>L'objectif avancera au rythme des tâches liées : une tâche terminée fait progresser l'objectif.</p></div>
    </div>
    <form method="POST" id="formLierTache">
        @csrf
        <div style="display:flex;gap:8px;align-items:center;margin-top:12px">
            <input type="search" id="obTacheCherche" class="fm-champ" placeholder="Rechercher une tâche…" oninput="obFiltrerTaches()" autocomplete="off">
            <label style="display:flex;gap:6px;align-items:center;font-size:12px;color:#475569;white-space:nowrap;text-transform:none;font-weight:400;margin:0"><input type="checkbox" id="obTacheToutes" onchange="obFiltrerTaches()"> Toutes</label>
        </div>
        <p class="fm-aide" id="obTacheAide"></p>
        <div class="ob-taches" id="obTaches">
            @foreach($tachesActives as $ta)
            <label data-user="{{ $ta->user_id }}" data-projet="{{ $ta->projet_id }}" data-id="{{ $ta->id }}"><input type="radio" name="tache_id" value="{{ $ta->id }}" required> <span>{{ $ta->intitule }}</span><small>{{ $ta->projet?->libelle }}</small></label>
            @endforeach
        </div>
        <div class="fm-pied">
            <button type="button" class="btn-s" data-sans-icone onclick="this.closest('dialog').close()">Annuler</button>
            <button class="btn-p">Lier</button>
        </div>
    </form>
</dialog>
@endif
@endif
@endsection

@push('scripts')
<script>
function obDetail(b, id) {
    var l = document.getElementById('ob-detail-' + id);
    l.hidden = !l.hidden; b.classList.toggle('ouvert', !l.hidden); b.setAttribute('aria-expanded', !l.hidden);
}
@if($estPilote)
@php
    // Exercices sur cinq ans autour de l'exercice affiché : nom et bornes, pour annoncer ceux que couvre l'objectif
    $exos = [];
    for ($k = \App\Services\ExerciceParc::decaler($periode, -24); count($exos) < 84; $k = \App\Services\ExerciceParc::decaler($k, 1)) {
        [$bd, $bf] = \App\Services\ExerciceParc::bornes($k);
        $exos[] = [$bd->toDateString(), $bf->toDateString(), \App\Services\ExerciceParc::nom($k)];
    }
    [$exoDeb, $exoFin] = [$du, $au]; // valeurs proposées à la création : la période affichée
@endphp
var EXERCICES = @json($exos);
var PROJETS = @json($projets->pluck('libelle', 'id'));
// Valeurs proposées à la création : de la période affichée (aujourd'hui s'il en fait partie) à sa fin ; librement modifiables
function obDatesParDefaut() {
    var auj = '{{ today()->toDateString() }}', b = ['{{ $exoDeb->toDateString() }}', '{{ $exoFin->toDateString() }}'];
    document.getElementById('fDebut').value = auj >= b[0] && auj <= b[1] ? auj : b[0];
    document.getElementById('fEcheance').value = b[1];
}
// Exercices couverts par la période d'atteinte
function obDates() {
    var d = document.getElementById('fDebut'), e = document.getElementById('fEcheance'), z = document.getElementById('obExercices');
    e.min = d.value || '';
    var couverts = EXERCICES.filter(function (x) { return d.value && e.value && x[0] <= e.value && x[1] >= d.value; });
    if (d.value && e.value && e.value < d.value) z.textContent = "L'échéance doit suivre la date de début.";
    else if (couverts.length > 1) z.textContent = 'Sur ' + couverts.length + ' exercices : ' + couverts[0][2].toLowerCase() + ' → ' + couverts[couverts.length - 1][2].toLowerCase() + '. L\'objectif apparaîtra dans chacun ; il est rattaché à celui de son début.';
    else z.textContent = couverts.length ? 'Exercice ' + couverts[0][2].toLowerCase() + '.' : '';
    obResume();
}
function obType() {
    var projet = document.getElementById('fType').value === 'projet';
    document.getElementById('fProjet').required = projet;
    document.getElementById('fProjetFac').hidden = projet;
    obResume();
}
// Ce que l'objectif mesurera, d'après le projet et les dates choisis
function obResume() {
    var p = document.getElementById('fProjet').value, z = document.getElementById('obResume');
    var d = document.getElementById('fDebut').value, e = document.getElementById('fEcheance').value;
    var fmt = function (s) { return s ? s.split('-').reverse().join('/') : '…'; };
    if (document.getElementById('obEdition').hidden === false && document.getElementById('obAvancWrap').dataset.source) { z.innerHTML = ''; return; }
    z.innerHTML = p
        ? 'Sans indicateur ni tâche liée, l\'avancement suivra les <b>tâches ' + (document.getElementById('fType').value === 'projet' ? 'du projet' : 'du collaborateur dans le projet') + ' ' + PROJETS[p] + '</b> à échéance entre le ' + fmt(d) + ' et le ' + fmt(e) + '.'
        : '';
}
function obOuvrir(o) {
    var f = document.getElementById('formObj'), edition = !!o.id;
    o = Object.assign({type: 'individuel', user_id: '', libelle: '', projet_id: '', ponderation: 20, priorite: 'moyenne', parent_id: '', statut: 'en_attente', commentaire: '', avancement: 0}, o);
    document.getElementById('obTitre').textContent = edition ? "Modifier l'objectif" : 'Assigner un objectif';
    document.getElementById('obValider').textContent = edition ? 'Enregistrer' : 'Ajouter';
    f.action = edition ? '{{ url('objectifs') }}/' + o.id : '{{ route('objectifs.store') }}';
    var mf = f.querySelector('input[name="_method"]');
    if (edition && !mf) { mf = document.createElement('input'); mf.type = 'hidden'; mf.name = '_method'; mf.value = 'PUT'; f.appendChild(mf); }
    if (!edition && mf) mf.remove();
    document.getElementById('fType').value = o.type;
    document.getElementById('fType').disabled = edition; // le type ne change pas après création
    document.getElementById('fUser').value = o.user_id || '';
    document.getElementById('fLib').value = o.libelle;
    document.getElementById('fProjet').value = o.projet_id || '';
    document.getElementById('fPond').value = o.ponderation;
    document.getElementById('fPrio').value = o.priorite || 'moyenne';
    document.getElementById('fParent').value = o.parent_id || '';
    [].forEach.call(document.querySelectorAll('#fParent option'), function (op) { op.hidden = edition && op.value == o.id; });
    if (edition) { document.getElementById('fDebut').value = o.date_debut || ''; document.getElementById('fEcheance').value = o.date_echeance || ''; }
    else obDatesParDefaut();
    obDates();
    document.getElementById('obEdition').hidden = !edition;
    document.getElementById('fStatut').value = ['valide', 'rejete'].indexOf(o.statut) >= 0 ? o.statut : 'en_attente';
    document.getElementById('fComm').value = o.commentaire || '';
    var av = document.getElementById('fAvanc'), wrap = document.getElementById('obAvancWrap');
    av.value = o.avancement; av.disabled = edition && !o.manuel;
    wrap.dataset.source = edition && !o.manuel ? o.source : '';
    document.getElementById('obAvancAide').textContent = edition && !o.manuel ? 'Calculé automatiquement : ' + o.source.toLowerCase() + '.' : 'Saisi à la main : aucune mesure automatique.';
    obType();
    document.getElementById('dlg-obj').showModal();
    document.getElementById(edition ? 'fLib' : 'fUser').focus();
}
function obNouveau() { obOuvrir({}); }
function obModifier(o) { obOuvrir(o); }

function obIndicateur(objectifId, kr) {
    var f = document.getElementById('formKR'), edition = !!kr;
    kr = kr || {libelle: '', type: 'pourcentage', cible: 100, actuelle: 0, unite: '', poids: 1};
    document.getElementById('krTitre').textContent = edition ? "Modifier l'indicateur" : 'Ajouter un indicateur';
    document.getElementById('krValider').textContent = edition ? 'Enregistrer' : 'Ajouter';
    f.action = edition ? '{{ url('kr') }}/' + kr.id : '{{ url('objectifs') }}/' + objectifId + '/kr';
    var mf = f.querySelector('input[name="_method"]');
    if (edition && !mf) { mf = document.createElement('input'); mf.type = 'hidden'; mf.name = '_method'; mf.value = 'PUT'; f.appendChild(mf); }
    if (!edition && mf) mf.remove();
    document.getElementById('krLib').value = kr.libelle;
    document.getElementById('krType').value = kr.type;
    document.getElementById('krCible').value = kr.cible;
    document.getElementById('krActuelle').value = kr.actuelle;
    document.getElementById('krUnite').value = kr.unite || '';
    document.getElementById('krPoids').value = kr.poids;
    document.getElementById('dlg-kr').showModal();
    document.getElementById('krLib').focus();
}

// Tâches proposées : d'abord celles du collaborateur (dans le projet de l'objectif s'il y en a un)
var obLiaison = {};
function obLier(id, user, projet, dejaLiees) {
    obLiaison = {user: user, projet: projet, exclues: dejaLiees.map(String)};
    document.getElementById('formLierTache').action = '{{ url('objectifs') }}/' + id + '/taches';
    document.getElementById('obTacheCherche').value = '';
    document.getElementById('obTacheToutes').checked = false;
    document.querySelectorAll('#obTaches input').forEach(function (i) { i.checked = false; });
    obFiltrerTaches();
    document.getElementById('dlg-tache').showModal();
    document.getElementById('obTacheCherche').focus();
}
function obFiltrerTaches() {
    var q = document.getElementById('obTacheCherche').value.trim().toLowerCase();
    var toutes = document.getElementById('obTacheToutes').checked, n = 0;
    document.querySelectorAll('#obTaches label').forEach(function (l) {
        var ok = obLiaison.exclues.indexOf(l.dataset.id) < 0
            && (toutes || (l.dataset.user == obLiaison.user && (!obLiaison.projet || l.dataset.projet == obLiaison.projet)))
            && (!q || l.textContent.toLowerCase().indexOf(q) >= 0);
        l.hidden = !ok; if (ok) n++;
    });
    document.getElementById('obTacheAide').textContent = n + ' tâche' + (n > 1 ? 's' : '') + ' en cours ou à faire'
        + (toutes ? '' : (obLiaison.projet ? ' du collaborateur dans le projet' : ' du collaborateur')) + (n ? '' : ' — cochez « Toutes » pour élargir');
}
@endif
</script>
@endpush
