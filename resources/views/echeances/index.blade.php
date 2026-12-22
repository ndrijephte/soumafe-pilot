@extends('layouts.app')
@section('sousTitre', 'Échéances & urgences')
@section('titre', 'Échéances & urgences')
@push('styles')
<style>
.ech-onglets{display:flex;align-items:center;gap:4px;box-shadow:inset 0 -1px 0 var(--bord);margin-bottom:14px}
.ech-onglets a{border-bottom:2px solid transparent;padding:9px 14px;font-size:13px;font-weight:600;color:var(--gris);text-decoration:none;display:flex;align-items:center;gap:7px;white-space:nowrap}
.ech-onglets a:hover{color:var(--bleu)}
.ech-onglets a.actif{color:var(--accent);border-bottom-color:var(--accent)}
.ech-onglets .n{font-size:10.5px;font-weight:600;padding:1px 7px;border-radius:9px;background:#e2e8f0;color:#475569}
.ech-onglets .n.ko{background:#fee2e2;color:var(--ko)}
.ech-seg{margin-left:auto;margin-bottom:6px;display:inline-flex;padding:3px;background:#eef2f7;border-radius:10px}
.ech-onglets .ech-seg a{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:8px;border:none;font-size:12px;font-weight:600;color:var(--gris)}
.ech-seg a svg{width:14px;height:14px}
.ech-onglets .ech-seg a:hover{color:var(--bleu)}
.ech-onglets .ech-seg a.actif{background:#fff;color:var(--accent);box-shadow:0 1px 2px rgba(15,23,42,.08)}
.ech-zone{display:grid;grid-template-columns:minmax(0,1fr);gap:14px;align-items:start}
.ech-zone.avec-lat{grid-template-columns:minmax(0,1fr) clamp(340px,30vw,400px)}
.ech-zone.avec-lat .ech-grille{grid-template-columns:minmax(0,1fr)}
.ech-zone.avec-lat .ech-bilan :is(th,td):is(:nth-child(5),:nth-child(6)){display:none}
.ech-zone.avec-lat .ech-bilan .taux i{width:40px}
.ech-zone.avec-lat .cache-p{display:none}
.ech-lat{position:sticky;top:12px;background:var(--carte);border:1px solid var(--bord);border-radius:12px;display:flex;flex-direction:column;max-height:calc(100vh - 24px);overflow:hidden}
.ech-lat[hidden]{display:none}
.ech-lat .fi-tete{padding:14px 16px 12px}.ech-lat .fi-corps{padding:12px 16px 14px;overflow-y:auto;flex:1 1 auto;min-height:0}.ech-lat .fi-pied{padding:8px 16px 12px}
.ech-lat .fi-infos{grid-template-columns:1fr 1fr;gap:8px 14px}
.ech-lat .fi-pied form{display:inline}
.ech-lat .fi-commenter{flex-direction:column;align-items:stretch}.ech-lat .fi-commenter textarea{min-height:64px}
.ech-lat .fi-pied .principal{white-space:nowrap}
.ech-table tr.ligne.sel td{background:#eef5fc}
.ech-chiffres{display:grid;grid-template-columns:repeat(auto-fit,minmax(135px,1fr));gap:1px;background:var(--bord);border:1px solid var(--bord);border-radius:10px;overflow:hidden;margin-bottom:16px}
.ech-chiffres>div{padding:10px 14px;background:var(--carte)}
.ech-chiffres strong{display:block;font-size:18px;color:#1e293b;font-weight:700}
.ech-chiffres strong.ko{color:var(--ko)}.ech-chiffres strong.ok{color:var(--ok)}
.ech-chiffres span{font-size:11.5px;color:var(--gris)}
.ech-grille{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,380px),1fr));gap:16px;margin-bottom:8px}
.ech-titre-s{font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.4px;color:var(--gris);margin:4px 0 6px}
.ech-bilan{width:100%;border-collapse:collapse;font-size:12.5px}
.ech-bilan th{font-size:10.5px;font-weight:600;text-transform:uppercase;letter-spacing:.3px;color:var(--gris);padding:6px;border-bottom:1px solid var(--bord);text-align:right;white-space:nowrap;cursor:help}
.ech-bilan th:first-child,.ech-bilan td:first-child{text-align:left}
.ech-bilan td{padding:7px 6px;border-bottom:1px solid #f1f5f9;text-align:right;color:#1e293b}
.ech-bilan td.zero{color:#cbd5e1}.ech-bilan td.ko{color:var(--ko);font-weight:600}
.ech-bilan .taux{display:inline-flex;align-items:center;gap:8px;justify-content:flex-end}
.ech-bilan .taux i{display:block;width:56px;height:5px;border-radius:3px;background:#e2e8f0;overflow:hidden}
.ech-bilan .taux i b{display:block;height:100%;background:var(--ok)}
.ech-bilan .taux i b.moyen{background:#d97706}.ech-bilan .taux i b.faible{background:var(--ko)}
@media(max-width:1100px){.ech-zone.avec-lat{grid-template-columns:minmax(0,1fr)}.ech-lat{display:none!important}}
.ech-panneau{background:var(--carte);border:1px solid var(--bord);border-radius:12px;padding:6px 16px 10px}
.ech-tete{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding:8px 0 10px}
.ech-tete p{font-size:12px;color:var(--gris);margin:0;max-width:640px;line-height:1.45}
.ech-tete .outils{display:flex;gap:8px;align-items:center}
.ech-tete input[type=search]{padding:6px 10px;border:1px solid var(--bord);border-radius:8px;font-size:12.5px;width:200px}
.ech-table{width:100%;border-collapse:collapse;font-size:12.5px}
.ech-table th{text-align:left;font-size:10.5px;font-weight:600;text-transform:uppercase;letter-spacing:.4px;color:var(--gris);padding:8px;border-bottom:1px solid var(--bord)}
.ech-table td{padding:10px 8px;border-bottom:1px solid #f1f5f9;vertical-align:top;color:#1e293b}
.ech-table tr.ligne:hover td{background:#f8fbff}
.ech-table tr.groupe td{padding:14px 8px 6px;border-bottom:none;font-size:11px;font-weight:600;color:var(--gris);text-transform:uppercase;letter-spacing:.4px}
.ech-table tr.groupe:first-child td{padding-top:6px}
.ech-table tr.groupe span{font-weight:400;margin-left:4px}
.ech-table .quand{white-space:nowrap;width:1%}
.ech-table .quand b{display:inline-flex;align-items:center;gap:8px;font-weight:600}
.ech-table .quand b.retard{color:var(--ko)}.ech-table .quand b.proche{color:#c2410c}.ech-table .quand b.semaine{color:#a16207}
.ech-table .sec{display:block;font-size:11.5px;color:var(--gris);margin-top:2px}
.ech-table .titre{font-weight:600}
.ech-table .act{white-space:nowrap;text-align:right;width:1%}
.ech-table .act form{display:inline}
.niv{display:inline-flex;align-items:center;gap:6px;font-size:12px;white-space:nowrap;color:var(--gris)}
.niv:before{content:"";width:7px;height:7px;border-radius:50%;background:#cbd5e1;flex:none}
.niv.important{color:#334155;font-weight:600}.niv.important:before{background:#d97706}
.niv.critique{color:var(--ko);font-weight:600}.niv.critique:before{background:var(--ko)}
.reporte{font-size:11px;color:#a16207;cursor:help}
.ib{display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:8px;border:none;background:none;cursor:pointer;color:var(--accent);vertical-align:middle}
.ib:hover{background:#e6f0fa}
.ib.ok{color:var(--ok)}.ib.ok:hover{background:#dcfce7}
.ib.ko{color:var(--ko)}.ib.ko:hover{background:#fee2e2}
.ib svg{width:16px;height:16px}
.vide{text-align:center;padding:30px 10px;color:var(--gris);font-size:13px}
.vide:before{content:"";display:block;width:8px;height:8px;border-radius:50%;background:var(--ok);margin:0 auto 8px}
.alerte-flash{padding:10px 14px;border-radius:8px;margin-bottom:14px;font-size:13px}
.alerte-flash.ok{background:#f0fdf4;border:1px solid #bbf7d0;color:var(--ok)}
.alerte-flash.ko{background:#fef2f2;border:1px solid #fecaca;color:var(--ko)}
.ech-table tr.ligne{cursor:pointer}
.ech-table .com{display:inline-flex;align-items:center;gap:3px;color:var(--gris);margin-left:6px}
.ech-table .com svg{width:12px;height:12px}
.ech-filtres{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.ech-filtres select,.ech-tete select{padding:6px 10px;border:1px solid var(--bord);border-radius:8px;font-size:12.5px;background:#fff;height:34px;color:#1e293b}
.ech-tete form{display:flex;align-items:center;gap:10px}
.ech-periode{display:inline-flex;align-items:center;gap:6px;font-size:12.5px;color:var(--gris)}
.ech-periode input{padding:5px 8px;border:1px solid var(--bord);border-radius:8px;font-size:12.5px;height:34px;color:#1e293b;background:#fff}
.ech-puces{display:flex;gap:4px}
.ech-puces button{background:#fff;border:1px solid var(--bord);border-radius:8px;padding:5px 11px;font-size:12px;font-weight:600;color:#475569;cursor:pointer;display:inline-flex;align-items:center;gap:6px}
.ech-puces button i{width:7px;height:7px;border-radius:50%;background:#94a3b8}
.ech-puces button.actif{border-color:var(--accent);color:var(--accent);background:#eaf2fb}
.ech-puces b{font-weight:600;color:var(--gris)}
.ech-taux{font-size:12px;color:var(--gris)}
.ech-taux strong{color:#1e293b}
.ech-fiche{width:640px;max-width:96vw}
.ech-dlg.ech-fiche form{padding:0}
.ech-fiche[open]{display:flex;flex-direction:column;max-height:calc(100dvh - min(8vh,64px) - 16px)}
.fi-tete{display:flex;justify-content:space-between;gap:12px;padding:18px 22px 14px;border-bottom:1px solid var(--bord)}
.fi-tete h3{font-size:16px;color:var(--bleu);margin:6px 0 2px;line-height:1.35}
.fi-type{font-size:12px;color:var(--gris)}
.fi-etat{display:inline-flex;align-items:center;gap:7px;font-size:12px;font-weight:600;color:#475569}
.fi-etat i{width:8px;height:8px;border-radius:50%;background:#94a3b8}
.fi-etat.retard{color:var(--ko)}.fi-etat.retard i{background:var(--ko)}
.fi-etat.proche{color:#c2410c}.fi-etat.proche i{background:#ea580c}
.fi-etat.semaine{color:#a16207}.fi-etat.semaine i{background:#ca8a04}
.fi-etat.ok i{background:var(--ok)}.fi-etat.fait{color:var(--accent)}.fi-etat.fait i{background:var(--accent)}
.fi-fermer{border:none;background:none;font-size:22px;line-height:1;color:#94a3b8;cursor:pointer;align-self:flex-start}
.fi-fermer:hover{color:var(--ko)}
.fi-corps{padding:14px 22px 16px;overflow-y:auto;flex:1 1 auto;min-height:0}
.fi-infos{display:grid;grid-template-columns:1fr 1fr;gap:10px 20px;margin:0}
.fi-infos dt{font-size:10.5px;text-transform:uppercase;letter-spacing:.4px;color:var(--gris)}
.fi-infos dd{margin:2px 0 0;font-size:13px;color:#1e293b}
.fi-details{margin-top:14px;padding:10px 12px;background:var(--fond);border-radius:8px;font-size:12.5px;color:#334155;white-space:pre-line;line-height:1.5}
.fi-section{margin:18px 0 8px;font-size:10.5px;font-weight:600;text-transform:uppercase;letter-spacing:.4px;color:var(--gris)}
.fi-fil{list-style:none;margin:0;padding:0;position:relative}
.fi-fil:before{content:"";position:absolute;left:3px;top:6px;bottom:6px;width:1px;background:var(--bord)}
.fi-fil li{display:flex;gap:12px;padding:5px 0;position:relative}
.fi-fil li>i{flex:none;width:7px;height:7px;border-radius:50%;margin-top:6px;background:#94a3b8;box-shadow:0 0 0 3px #fff}
.fi-fil li>i.bleu{background:var(--accent)}.fi-fil li>i.ok{background:var(--ok)}.fi-fil li>i.ko{background:var(--ko)}.fi-fil li>i.warn{background:#d97706}
.fi-fil .qui{font-size:12.5px;color:#1e293b;font-weight:600}
.fi-fil .qui em{font-style:normal;font-weight:400;color:var(--gris)}
.fi-fil time{font-size:11px;font-weight:400;color:var(--gris);margin-left:8px}
.fi-fil p{margin:2px 0 0;font-size:12.5px;color:#475569;white-space:pre-line;line-height:1.45}
.fi-fil li.com>div{flex:1;background:var(--fond);border-radius:8px;padding:7px 11px}
.fi-fil li.com>i{background:#fff;border:2px solid var(--accent);box-shadow:none;width:5px;height:5px}
.fi-fil li.com p{color:#1e293b}
.fi-commenter{display:flex;gap:8px;align-items:flex-end;margin-top:12px}
.fi-commenter textarea{flex:1;padding:8px 10px;border:1px solid var(--bord);border-radius:8px;font-size:13px;font-family:inherit;resize:vertical;min-height:40px}
.fi-commenter textarea:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px rgba(46,116,181,.12)}
.fi-pied{display:flex;align-items:center;gap:4px;padding:10px 22px 14px;border-top:1px solid var(--bord)}
.fi-pied .principal{margin-left:auto}
.fi-pied form{display:inline}
.ech-btn.sec{background:#fff;color:var(--accent)}
@media(max-width:560px){.fi-infos{grid-template-columns:1fr}}
@media(max-width:800px){.ech-table .cache-m{display:none}.ech-tete input[type=search]{width:140px}}
</style>
@endpush
@section('contenu')
@php
    $u = auth()->user();
    $ic = fn($d) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $d . '</svg>';
    $icFait = $ic('<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>');
    $icReport = $ic('<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M12 14v4M10 16h4"/>');
    $icEdit = $ic('<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4z"/>');
    $icAband = $ic('<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/>');
    $icRouvrir = $ic('<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>');
    $icSuppr = $ic('<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>');
    $onglet = in_array(request('tab'), ['bilan', 'closes'], true) ? 'closes' : 'ouvertes';
    $icOeil = $ic('<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>');
    $nbDep = $ouvertes->filter(fn($e) => $e->etat()['niveau'] === 'retard')->count();
    $groupes = $ouvertes->groupBy(fn($e) => $e->groupe());
    $ordre = ['Dépassées', "Aujourd'hui", 'Cette semaine', 'Ce mois-ci', 'Plus tard'];
    $donnees = $ouvertes->mapWithKeys(fn($e) => [$e->id => [
        'titre' => $e->titre, 'type' => $e->type, 'niveau' => $e->niveau, 'details' => $e->details, 'responsable_id' => $e->responsable_id,
        'projet_id' => $e->projet_id, 'commanditaire' => $e->commanditaire, 'source' => $e->source, 'demandeur_id' => $e->demandeur_id, 'cree_par' => $e->cree_par, 'date_limite' => $e->date_limite->toDateString(),
        'heure_limite' => $e->heure_limite ? substr($e->heure_limite, 0, 5) : '', 'date_interne' => $e->date_interne?->toDateString(), 'date_texte' => $e->dateTexte(),
    ]]);
    $lien = fn(array $p) => route('echeances.index', array_filter($p + ['tab' => $onglet === 'closes' ? 'bilan' : null, 'vue' => $mien ? 'miennes' : null, 'du' => $onglet === 'closes' ? $du : null, 'au' => $onglet === 'closes' ? $au : null]));
@endphp

<h2>Échéances &amp; urgences</h2>
<div class="crumb">Pilotage &rsaquo; Échéances</div>

@if(session('succes'))<div class="alerte-flash ok">{{ session('succes') }}</div>@endif
@if($errors->any())<div class="alerte-flash ko">{{ $errors->first() }}</div>@endif

<nav class="ech-onglets">
    <a href="{{ $lien(['tab' => null]) }}" class="{{ $onglet === 'ouvertes' ? 'actif' : '' }}">À tenir <span class="n {{ $nbDep ? 'ko' : '' }}">{{ $ouvertes->count() }}</span></a>
    <a href="{{ $lien(['tab' => 'bilan']) }}" class="{{ $onglet === 'closes' ? 'actif' : '' }}">Bilan</a>
    @if($u->estPilote())
    <div class="ech-seg" role="group" aria-label="Échéances affichées">
        <a href="{{ $lien(['vue' => null]) }}" class="{{ !$mien ? 'actif' : '' }}" title="Toutes les échéances de l'équipe">{!! $ic('<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>') !!}Équipe</a>
        <a href="{{ $lien(['vue' => 'miennes']) }}" class="{{ $mien ? 'actif' : '' }}" title="Celles qui vous sont confiées">{!! $ic('<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>') !!}Moi</a>
    </div>
    @endif
</nav>

<div class="ech-zone" id="ech-zone">
<div class="ech-panneau">
    <div class="ech-tete">
        @if($onglet === 'closes')
        <form method="GET" action="{{ route('echeances.index') }}">
                <input type="hidden" name="tab" value="bilan">@if($mien)<input type="hidden" name="vue" value="miennes">@endif
                <label class="ech-periode">Du <input type="date" name="du" value="{{ $du }}" max="{{ today()->toDateString() }}" onchange="this.form.requestSubmit()" aria-label="Début de la période"></label>
                <label class="ech-periode">au <input type="date" name="au" value="{{ $au }}" max="{{ today()->toDateString() }}" onchange="this.form.requestSubmit()" aria-label="Fin de la période"></label>
            </form>
        @else<span></span>@endif
        <div class="outils">
            <input type="search" placeholder="Rechercher…" oninput="echFiltrer(this.value)" aria-label="Rechercher une échéance">
            @if($u->estPilote() && $onglet === 'ouvertes')
            <button type="button" class="ech-btn" onclick="echNouvelle()">{!! $ic('<path d="M12 5v14M5 12h14"/>') !!} Nouvelle échéance</button>
            @endif
        </div>
    </div>

    @if($onglet === 'ouvertes')
        @if($ouvertes->isEmpty())
        <div class="vide">Aucune échéance à tenir.</div>
        @else
        <table class="ech-table" id="ech-table">
        <thead><tr><th>Échéance</th><th>Action</th><th class="cache-m cache-p">Confiée à</th><th class="cache-m cache-p">Niveau</th><th></th></tr></thead>
        <tbody>
        @foreach($ordre as $g) @if($groupes->has($g))
            <tr class="groupe"><td colspan="5">{{ $g }}<span>{{ $groupes[$g]->count() }}</span></td></tr>
            @foreach($groupes[$g] as $e)
            @php $et = $e->etat(); $nbRep = count($e->reports ?? []); @endphp
            <tr class="ligne" data-id="{{ $e->id }}" onclick="if(!event.target.closest('button,a,form'))echFiche({{ $e->id }})" data-texte="{{ mb_strtolower($e->titre . ' ' . $e->libelleType() . ' ' . $e->libelleSource() . ' ' . $e->demandePar() . ' ' . $e->responsable?->nomComplet() . ' ' . $e->projet?->libelle) }}">
                <td class="quand">
                    <b class="{{ $et['niveau'] }}"><x-voyant :niveau="$et['niveau']" :titre="$et['libelle']" :lignes="array_filter(['Date limite' => $e->dateTexte(), 'Échéance interne' => $e->date_interne?->format('d/m/Y'), 'Signalée par' => $e->createur?->nomComplet()])" />{{ $et['court'] }}</b>
                    <span class="sec">{{ $e->dateTexte() }}</span>
                    @if($e->date_interne && $e->date_interne->lt($e->date_limite))<span class="sec">Interne : {{ $e->date_interne->format('d/m/Y') }}</span>@endif
                </td>
                <td>
                    <span class="titre">{{ $e->titre }}</span>@if($e->nb_commentaires)<span class="com" title="{{ $e->nb_commentaires }} commentaire(s)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>{{ $e->nb_commentaires }}</span>@endif
                    <span class="sec">{{ implode(' · ', array_filter([$e->libelleType(), $e->libelleSource(), $e->demandePar() ? 'demandée par ' . $e->demandePar() : null, $e->projet?->libelle])) }}
                        @if($nbRep)<span class="reporte" title="{{ collect($e->reports)->map(fn($x) => \Carbon\Carbon::parse($x['de'])->format('d/m') . ' → ' . \Carbon\Carbon::parse($x['a'])->format('d/m') . ' : ' . $x['motif'] . ' (' . $x['par'] . ')')->join("\n") }}"> · reportée {{ $nbRep }} fois</span>@endif
                    </span>
                </td>
                <td class="cache-m cache-p">{{ $e->responsable?->nomComplet() }}</td>
                <td class="cache-m cache-p"><span class="niv {{ $e->niveau }}">{{ \App\Models\Echeance::NIVEAUX[$e->niveau] ?? $e->niveau }}</span></td>
                <td class="act">
                    <button type="button" class="ib" title="Détail, suivi et commentaires" aria-label="Voir" onclick="echFiche({{ $e->id }})">{!! $icOeil !!}</button>
                    @if($e->peutTerminer($u))
                    <form method="POST" action="{{ route('echeances.cloturer', $e) }}">@csrf @method('PATCH')<input type="hidden" name="statut" value="faite">
                        <button class="ib ok" title="Marquer comme faite" aria-label="Faite">{!! $icFait !!}</button></form>
                    @endif
                    @if($e->peutModifier($u))
                    <button type="button" class="ib" title="Reporter la date limite" aria-label="Reporter" onclick="echReporter({{ $e->id }})">{!! $icReport !!}</button>
                    <button type="button" class="ib" title="Modifier" aria-label="Modifier" onclick="echModifier({{ $e->id }})">{!! $icEdit !!}</button>
                    <button type="button" class="ib ko" title="Abandonner" aria-label="Abandonner" onclick="echAbandonner({{ $e->id }})">{!! $icAband !!}</button>
                    @endif
                </td>
            </tr>
            @endforeach
        @endif @endforeach
        </tbody>
        </table>
        @endif
    @else
        @php
            $g = $bilan['global'];
            $pct = fn($l) => $l['taux'] === null ? '<td class="zero">—</td>' : '<td><span class="taux">' . $l['taux'] . ' %<i><b class="' . ($l['taux'] >= 80 ? '' : ($l['taux'] >= 50 ? 'moyen' : 'faible')) . '" style="width:' . $l['taux'] . '%"></b></i></span></td>';
            $n = fn($v, $ko = false) => '<td class="' . ($v ? ($ko ? 'ko' : '') : 'zero') . '">' . $v . '</td>';
        @endphp
        <div class="ech-chiffres">
            <div><strong class="{{ $g['taux'] === null ? '' : ($g['taux'] >= 80 ? 'ok' : 'ko') }}">{{ $g['taux'] === null ? '—' : $g['taux'] . ' %' }}</strong><span>tenues dans les temps</span></div>
            <div><strong>{{ $g['total'] }}</strong><span>clôturées · {{ $g['tenues'] }} à temps, {{ $g['apres'] }} en retard</span></div>
            <div><strong class="{{ $g['ecart'] !== null && $g['ecart'] < 0 ? 'ko' : '' }}">{{ $g['ecart'] === null ? '—' : ($g['ecart'] > 0 ? str_replace('.', ',', $g['ecart']) . ' j d’avance' : ($g['ecart'] < 0 ? str_replace('.', ',', abs($g['ecart'])) . ' j de retard' : 'le jour J')) }}</strong><span>en moyenne à la clôture</span></div>
            <div><strong>{{ $g['reportees'] }}</strong><span>reportées{{ $g['reports'] > $g['reportees'] ? ' (' . $g['reports'] . ' reports)' : '' }}</span></div>
            <div><strong>{{ $g['abandonnees'] }}</strong><span>abandonnées</span></div>
            <div><strong class="{{ $g['depassees'] ? 'ko' : 'ok' }}">{{ $g['depassees'] }}</strong><span>encore ouvertes et dépassées</span></div>
        </div>
        @if($bilan['responsables']->isNotEmpty())
        <div class="ech-grille">
            @foreach(['responsables' => 'Par personne en charge', 'types' => 'Par type'] as $cle => $titre)
            <div>
                <div class="ech-titre-s">{{ $titre }}</div>
                <table class="ech-bilan">
                <thead><tr><th>{{ $cle === 'types' ? 'Type' : 'Confiée à' }}</th><th title="Clôturées sur la période">Clôt.</th><th title="Faites au plus tard le jour de la date limite">À temps</th><th title="Faites après la date limite">Retard</th><th title="Reportées au moins une fois">Report.</th><th title="Encore ouvertes et déjà dépassées">Dépassées</th><th>Tenue</th></tr></thead>
                <tbody>
                @foreach($bilan[$cle] as $l)
                <tr><td>{{ $l['nom'] }}</td>{!! $n($l['total']) !!}{!! $n($l['tenues']) !!}{!! $n($l['apres'], true) !!}{!! $n($l['reportees']) !!}{!! $n($l['depassees'], true) !!}{!! $pct($l) !!}</tr>
                @endforeach
                </tbody>
                </table>
            </div>
            @endforeach
        </div>
        @endif
        <div class="ech-filtres" style="margin:16px 0 8px">
            <div class="ech-titre-s" style="margin:0 8px 0 0">Détail</div>
            <div class="ech-puces" role="group" aria-label="Filtrer">
                <button type="button" class="actif" data-f="" onclick="echPuce(this)">Toutes <b>{{ $g['total'] }}</b></button>
                <button type="button" data-f="tenue" onclick="echPuce(this)"><i style="background:var(--ok)"></i>À temps <b>{{ $g['tenues'] }}</b></button>
                <button type="button" data-f="retard" onclick="echPuce(this)"><i style="background:var(--ko)"></i>En retard <b>{{ $g['apres'] }}</b></button>
                <button type="button" data-f="abandonnee" onclick="echPuce(this)"><i></i>Abandonnées <b>{{ $g['abandonnees'] }}</b></button>
            </div>
        </div>
        @if($closes->isEmpty())
        <div class="vide">Aucune échéance clôturée sur cette période.</div>

        @else
        <table class="ech-table" id="ech-table">
        <thead><tr><th>Clôture</th><th>Action</th><th class="cache-m cache-p">Confiée à</th><th class="cache-m cache-p">Date limite</th><th></th></tr></thead>
        <tbody>
        @foreach($closes as $e)
            @php $et = $e->etat(); $cat = $e->statut === 'abandonnee' ? 'abandonnee' : ($e->tenue() ? 'tenue' : 'retard'); @endphp
            <tr class="ligne" data-id="{{ $e->id }}" data-cat="{{ $cat }}" onclick="if(!event.target.closest('button,a,form'))echFiche({{ $e->id }})" data-texte="{{ mb_strtolower($e->titre . ' ' . $e->libelleType() . ' ' . $e->libelleSource() . ' ' . $e->demandePar() . ' ' . $e->responsable?->nomComplet()) }}">
                <td class="quand"><b class="{{ $cat === 'retard' ? 'retard' : '' }}"><x-voyant :niveau="$cat === 'retard' ? 'retard' : $et['niveau']" :titre="$et['libelle']" />{{ $et['court'] }}</b>
                    <span class="sec">{{ $e->cloture_le?->format('d/m/Y') }}@if($e->statut === 'faite') · {{ $cat === 'tenue' ? 'dans les temps' : 'après la date' }}@endif</span></td>
                <td><span class="titre">{{ $e->titre }}</span>@if($e->nb_commentaires)<span class="com" title="{{ $e->nb_commentaires }} commentaire(s)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>{{ $e->nb_commentaires }}</span>@endif
                    <span class="sec">{{ implode(' · ', array_filter([$e->libelleType(), $e->libelleSource(), $e->demandePar() ? 'demandée par ' . $e->demandePar() : null, $e->projet?->libelle, $e->motif_cloture])) }}</span></td>
                <td class="cache-m cache-p">{{ $e->responsable?->nomComplet() }}</td>
                <td class="cache-m cache-p">{{ $e->dateTexte() }}</td>
                <td class="act">
                    <button type="button" class="ib" title="Détail, suivi et commentaires" aria-label="Voir" onclick="echFiche({{ $e->id }})">{!! $icOeil !!}</button>
                    @if($u->estAdmin())
                    <form method="POST" action="{{ route('echeances.destroy', $e) }}" onsubmit="return confirm('Supprimer définitivement cette échéance ?')">@csrf @method('DELETE')<button class="ib ko" title="Supprimer" aria-label="Supprimer">{!! $icSuppr !!}</button></form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
        </table>
        @endif
    @endif
</div>

<div class="ech-lat" id="ech-lat" role="complementary" hidden aria-label="Détail de l'échéance"></div>
</div>

<dialog id="dlg-fiche" class="ech-dlg ech-fiche" aria-label="Échéance"></dialog>

{{-- Création / modification --}}
@if($u->estPilote() || $ouvertes->contains(fn($e) => $e->peutModifier($u)))
<dialog id="dlg-ech" class="ech-dlg" aria-label="Échéance">
<form method="POST" id="form-ech" action="{{ route('echeances.store') }}">
    @csrf <span id="ech-methode"></span>
    <h3 id="ech-titre-dlg">Nouvelle échéance</h3>
    <p class="aide">Qui demande quoi, à qui, pour quand. Celui à qui l’action est confiée reçoit les rappels.</p>
    <label for="ech-titre">Que faut-il faire ?</label>
    <input id="ech-titre" name="titre" required minlength="3" maxlength="200" placeholder="Ex. : proposer un calendrier de formation">
    <div class="deux">
        <div><label for="ech-dem">Demandé par</label>
            <select id="ech-dem" name="demandeur_id" onchange="echMajDemandeur()">
                @foreach($utilisateurs as $uu)<option value="{{ $uu->id }}" @selected($uu->id === $u->id)>{{ $uu->nomComplet() }}</option>@endforeach
                <option value="">Personne externe…</option>
            </select></div>
        <div><label for="ech-resp">Confié à</label>
            <select id="ech-resp" name="responsable_id" required>
                @foreach($utilisateurs as $uu)<option value="{{ $uu->id }}" @selected($uu->id === $u->id)>{{ $uu->nomComplet() }}</option>@endforeach
            </select></div>
    </div>
    <div id="ech-ligne-ext" hidden>
        <label for="ech-cmd">Nom de la personne ou de l’organisme<span class="req-auto" aria-hidden="true">*</span></label>
        <input id="ech-cmd" name="commanditaire" maxlength="150" placeholder="Ex. : client, ministère, partenaire…">
    </div>
    <div class="deux">
        <div><label for="ech-type">Type</label>
            <select id="ech-type" name="type" required onchange="echMajSource()" data-modalite="type_echeance" data-modalite-nom="un type d'échéance">
                @foreach($types as $code => $lib)<option value="{{ $code }}">{{ $lib }}</option>@endforeach
            </select></div>
        <div id="ech-ligne-source" hidden><label for="ech-source">D’où vient l’urgence ?<span class="req-auto" aria-hidden="true">*</span></label>
            <select id="ech-source" name="source" data-modalite="source_urgence" data-modalite-nom="une autre source">
                <option value="">Choisir la source…</option>
                @foreach($sources as $code => $lib)<option value="{{ $code }}">{{ $lib }}</option>@endforeach
            </select></div>
    </div>
    <label>Niveau</label>
    <select data-pastilles name="niveau" id="ech-niveau" required>
        <option value="normal" data-couleur="#cbd5e1" selected>Normal</option>
        <option value="important" data-couleur="#d97706">Important</option>
        <option value="critique" data-couleur="#dc2626">Critique</option>
    </select>
    <div class="trois">
        <div><label for="ech-date">À rendre le</label><input type="date" id="ech-date" name="date_limite" required min="{{ today()->toDateString() }}"></div>
        <div><label for="ech-heure">Heure</label><input type="time" id="ech-heure" name="heure_limite"></div>
        <div><label for="ech-interne" title="Date à laquelle vous voulez être prêt, avant la date de remise">Échéance interne</label><input type="date" id="ech-interne" name="date_interne"></div>
    </div>
    <details class="plus" id="ech-plus">
        <summary>Projet, précisions</summary>
        <label for="ech-projet">Projet</label>
        <select id="ech-projet" name="projet_id"><option value="">—</option>@foreach($projets as $p)<option value="{{ $p->id }}">{{ $p->libelle }}</option>@endforeach</select>
        <label for="ech-details">Précisions</label>
        <textarea id="ech-details" name="details" maxlength="3000" rows="3" placeholder="Attendus, format du livrable, personnes à associer…"></textarea>
    </details>
    <div class="pied">
        <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
        <button class="btn">Enregistrer</button>
    </div>
</form>
</dialog>

<dialog id="dlg-ech-report" class="ech-dlg" aria-label="Reporter la date limite">
<form method="POST" id="form-ech-report">
    @csrf @method('PATCH') <input type="hidden" name="ancienne" id="rep-ancienne">
    <h3>Reporter la date limite</h3>
    <p class="aide" id="rep-aide"></p>
    <div class="deux">
        <div><label for="rep-date">Nouvelle date limite</label><input type="date" id="rep-date" name="date_limite" required min="{{ today()->toDateString() }}"></div>
        <div><label for="rep-heure">Heure</label><input type="time" id="rep-heure" name="heure_limite"></div>
    </div>
    <label for="rep-motif">Motif du report</label>
    <textarea id="rep-motif" name="motif" required minlength="5" maxlength="500" rows="2"></textarea>
    <div class="pied"><button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button><button class="btn">Reporter</button></div>
</form>
</dialog>

<dialog id="dlg-ech-abandon" class="ech-dlg" aria-label="Abandonner l'échéance">
<form method="POST" id="form-ech-abandon">
    @csrf @method('PATCH') <input type="hidden" name="statut" value="abandonnee">
    <h3>Abandonner l'échéance</h3>
    <p class="aide" id="ab-aide"></p>
    <label for="ab-motif">Pourquoi ?</label>
    <textarea id="ab-motif" name="motif" required minlength="3" maxlength="500" rows="2"></textarea>
    <div class="pied"><button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button><button class="btn danger">Abandonner</button></div>
</form>
</dialog>
@endif

<script>
var ECH = @json($donnees);
function echFiltrer(q){
    q = q.toLowerCase().trim();
    document.querySelectorAll('.ech-table tr.ligne').forEach(function(tr){ tr.hidden = q && tr.dataset.texte.indexOf(q) < 0; });
    document.querySelectorAll('#ech-table tr.groupe').forEach(function(g){
        var n = g.nextElementSibling, vu = false;
        while (n && !n.classList.contains('groupe')) { if (!n.hidden) vu = true; n = n.nextElementSibling; }
        g.hidden = !vu;
    });
}
/* Détail d'une échéance : à côté de la liste sur grand écran, en fenêtre sinon */
function echFiche(id){
    var lateral = window.matchMedia('(min-width: 1101px)').matches;
    var cible = lateral ? document.getElementById('ech-lat') : document.getElementById('dlg-fiche');
    fetch(@json(url('echeances')) + '/' + id + '/fiche', {headers: {'X-Requested-With': 'XMLHttpRequest'}})
        .then(function(r){ if (!r.ok) throw r; return r.text(); })
        .then(function(h){
            cible.innerHTML = h;
            if (lateral) { cible.hidden = false; document.getElementById('ech-zone').classList.add('avec-lat'); }
            else if (!cible.open) cible.showModal();
            document.querySelectorAll('.ech-table tr.ligne').forEach(function(tr){ tr.classList.toggle('sel', tr.dataset.id == id); });
            if (location.hash === '#suivi') { var f = cible.querySelector('.fi-corps'); f.scrollTop = f.scrollHeight; }
        })
        .catch(function(){ alert("Cette échéance n'est pas accessible."); });
}
function echFermer(b){
    var d = b.closest('dialog');
    if (d) { d.close(); }
    else { var l = document.getElementById('ech-lat'); l.hidden = true; l.innerHTML = ''; document.getElementById('ech-zone').classList.remove('avec-lat'); }
    document.querySelectorAll('.ech-table tr.sel').forEach(function(tr){ tr.classList.remove('sel'); });
}
function echFermerFiche(){ var d = document.getElementById('dlg-fiche'); if (d && d.open) d.close(); }
function echPuce(b){
    document.querySelectorAll('.ech-puces button').forEach(function(x){ x.classList.toggle('actif', x === b); });
    document.querySelectorAll('.ech-table tr.ligne').forEach(function(tr){ tr.hidden = b.dataset.f && tr.dataset.cat !== b.dataset.f; });
}
(function(){ var id = new URLSearchParams(location.search).get('ouvrir'); if (id) document.addEventListener('DOMContentLoaded', function(){ echFiche(id); }); })();
function echNouvelle(){
    var f = document.getElementById('form-ech'); f.reset();
    f.action = @json(route('echeances.store')); document.getElementById('ech-methode').innerHTML = '';
    document.getElementById('ech-titre-dlg').textContent = 'Nouvelle échéance';
    var d = document.getElementById('ech-date'); d.disabled = false; d.title = '';
    document.getElementById('ech-plus').open = false;
    echMajSource(); echMajDemandeur();
    document.getElementById('dlg-ech').showModal(); document.getElementById('ech-titre').focus();
}
/** « Personne externe » : on demande son nom (champ commanditaire). */
function echMajDemandeur(){
    var ext = document.getElementById('ech-dem').value === '', c = document.getElementById('ech-cmd');
    document.getElementById('ech-ligne-ext').hidden = !ext;
    c.required = ext; c.disabled = !ext;
}
/** Une urgence doit dire d'où elle vient : ligne « Source » visible et obligatoire pour ce type seulement. */
function echMajSource(){
    var urg = document.getElementById('ech-type').value === 'urgence', s = document.getElementById('ech-source');
    document.getElementById('ech-ligne-source').hidden = !urg;
    s.required = urg; s.disabled = !urg;
}
function echModifier(id){
    echFermerFiche();
    var e = ECH[id], f = document.getElementById('form-ech'); f.reset();
    f.action = @json(url('echeances')) + '/' + id; document.getElementById('ech-methode').innerHTML = '<input type="hidden" name="_method" value="PUT">';
    document.getElementById('ech-titre-dlg').textContent = "Modifier l'échéance";
    var sel = document.getElementById('ech-type');
    if (![].some.call(sel.options, function(o){ return o.value === e.type; })) sel.insertBefore(new Option(e.type, e.type), sel.querySelector('option[data-ajout]'));
    var src = document.getElementById('ech-source');
    if (e.source && ![].some.call(src.options, function(o){ return o.value === e.source; })) src.insertBefore(new Option(e.source, e.source), src.querySelector('option[data-ajout]'));
    [['ech-titre', e.titre], ['ech-type', e.type], ['ech-resp', e.responsable_id], ['ech-niveau', e.niveau], ['ech-heure', e.heure_limite],
     ['ech-interne', e.date_interne || ''], ['ech-dem', e.demandeur_id || (e.commanditaire ? '' : e.cree_par)], ['ech-cmd', e.commanditaire || ''], ['ech-source', e.source || ''], ['ech-projet', e.projet_id || ''], ['ech-details', e.details || '']]
        .forEach(function(c){ document.getElementById(c[0]).value = c[1]; });
    // La date limite se reporte (avec un motif), elle ne se modifie pas
    var d = document.getElementById('ech-date'); d.value = e.date_limite; d.disabled = true; d.title = 'Pour changer la date limite, utilisez « Reporter ».';
    echMajSource(); echMajDemandeur();
    document.getElementById('ech-plus').open = !!(e.projet_id || e.details);
    document.getElementById('dlg-ech').showModal();
}
function echReporter(id){
    echFermerFiche();
    var e = ECH[id], f = document.getElementById('form-ech-report'); f.reset();
    f.action = @json(url('echeances')) + '/' + id + '/reporter';
    document.getElementById('rep-ancienne').value = e.date_limite;
    document.getElementById('rep-heure').value = e.heure_limite;
    document.getElementById('rep-aide').textContent = e.titre + ' · ' + e.date_texte;
    document.getElementById('dlg-ech-report').showModal();
}
function echAbandonner(id){
    echFermerFiche();
    var e = ECH[id], f = document.getElementById('form-ech-abandon'); f.reset();
    f.action = @json(url('echeances')) + '/' + id + '/cloturer';
    document.getElementById('ab-aide').textContent = e.titre;
    document.getElementById('dlg-ech-abandon').showModal();
}
</script>
@endsection
