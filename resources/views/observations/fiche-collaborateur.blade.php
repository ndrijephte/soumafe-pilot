@extends('layouts.app')
@section('sousTitre', 'Fiche collaborateur')
@section('titre', 'Fiche collaborateur')
@push('styles')
<style>
.fc-entete{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:12px}
.fc-entete h2{display:flex;align-items:center;gap:8px;margin:0}
.btn{background:var(--accent);color:#fff;border:none;padding:8px 16px;border-radius:8px;font-size:13px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:6px;font-family:inherit;font-weight:600}
.btn.sec{background:#fff;color:var(--accent);border:1px solid var(--accent)}
.btn.sm{padding:6px 12px;font-size:12px}
.panneau{background:var(--carte);border:1px solid var(--bord);border-radius:12px;padding:14px 16px}
.panneau>h3{font-size:13.5px;color:var(--bleu);margin:0 0 12px;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.panneau>h3 svg{color:#2e74b5;flex:none}
.panneau>h3 .nb{margin-left:auto;font-size:11.5px;font-weight:400;color:var(--gris)}
.vide{color:var(--gris);font-size:12.5px;text-align:center;padding:14px 0;margin:0}

/* Barre de sélection : collaborateur et période */
.fc-barre{display:flex;align-items:center;gap:8px;flex-wrap:wrap;background:var(--carte);border:1px solid var(--bord);border-radius:12px;padding:10px 12px;margin-bottom:14px}
.fc-barre select,.fc-barre input{height:34px;padding:0 10px;border:1px solid var(--bord);border-radius:8px;font-size:12.5px;background:#fff;color:#334155;font-family:inherit;box-sizing:border-box}
.fc-barre .qui{flex:1 1 260px;min-width:0}
.fc-barre label{display:inline-flex;align-items:center;gap:6px;font-size:12.5px;color:var(--gris)}

/* Bandeau d'identité : qui, chiffres clés, score */
.fc-tete{display:grid;grid-template-columns:minmax(220px,1.1fr) minmax(0,2fr) auto;gap:18px;align-items:center;margin-bottom:12px}
.fc-qui{display:flex;align-items:center;gap:14px;min-width:0}
.fc-avatar{width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,#1f4e79,#2e74b5);color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;font-weight:700;flex:none}
.fc-qui h3{margin:0;font-size:16.5px;color:var(--bleu)}
.fc-qui .sous{font-size:12px;color:var(--gris);margin-top:1px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.etiquettes{display:flex;gap:5px;flex-wrap:wrap;margin-top:6px}
.etq{font-size:10.5px;font-weight:600;border-radius:12px;padding:2px 8px;background:#e2e8f0;color:#475569}
.etq.parc{background:#ccfbf1;color:#0f766e}.etq.ancien{background:#fee2e2;color:#b91c1c}.etq.pilote{background:#dbeafe;color:#1d4ed8}
.etq.projet{background:#f1f5f9;color:#334155;font-family:ui-monospace,monospace}.etq.projet.resp{background:#1f4e79;color:#fff}
.fc-cles{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));border-left:1px solid var(--bord)}
.fc-cle{padding:2px 14px;border-right:1px solid var(--bord);min-width:0}
.fc-cle:last-child{border-right:none}
.fc-cle b{display:block;font-size:21px;font-weight:700;color:var(--bleu);line-height:1.15;white-space:nowrap}
.fc-cle b small{font-size:12px;font-weight:400;color:var(--gris)}
.fc-cle span{font-size:11.5px;color:#475569}
.fc-cle em{display:block;font-style:normal;font-size:10.5px;color:var(--gris);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ok{color:var(--ok)!important}.wa{color:#b45309!important}.ko{color:var(--ko)!important}
.fc-score{display:flex;align-items:center;gap:12px}
.anneau{--v:0;--c:var(--ok);width:76px;height:76px;border-radius:50%;background:conic-gradient(var(--c) calc(var(--v)*1%),#e2e8f0 0);display:flex;align-items:center;justify-content:center;flex:none}
.anneau span{width:60px;height:60px;border-radius:50%;background:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;font-size:18px;font-weight:700;color:var(--bleu);line-height:1}
.anneau small{font-size:8.5px;font-weight:600;color:var(--gris);text-transform:uppercase;letter-spacing:.3px;margin-top:3px}
.fc-score .acts{display:flex;flex-direction:column;gap:6px}
.ico-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:32px;padding:0 11px;border-radius:8px;border:1px solid var(--bord);background:#fff;color:#334155;font-size:12px;font-weight:600;cursor:pointer;font-family:inherit;text-decoration:none;white-space:nowrap}
.ico-btn:hover{border-color:var(--accent);color:var(--accent)}
.ico-btn.prim{background:var(--accent);border-color:var(--accent);color:#fff}
@media(max-width:1180px){.fc-tete{grid-template-columns:1fr auto}.fc-cles{grid-column:1/-1;grid-row:2;border-left:none;border-top:1px solid var(--bord);padding-top:10px}.fc-cle:first-child{padding-left:0}}
@media(max-width:640px){.fc-cles{grid-template-columns:repeat(2,minmax(0,1fr));row-gap:10px}.fc-cle:nth-child(2){border-right:none}}

/* Onglets */
.onglets{display:flex;gap:2px;border-bottom:2px solid var(--bord);margin:0 0 14px;overflow-x:auto;overflow-y:hidden;scrollbar-width:none}
.onglets button{background:none;border:none;border-bottom:2px solid transparent;margin-bottom:-2px;padding:9px 13px;font-size:13px;font-weight:600;color:var(--gris);cursor:pointer;white-space:nowrap;display:inline-flex;align-items:center;gap:6px;font-family:inherit}
.onglets button .c{font-size:10.5px;background:#eef2f7;color:#475569;border-radius:10px;padding:1px 7px}
.onglets button.actif{color:var(--bleu);border-bottom-color:var(--accent)}
.onglets button.actif .c{background:var(--accent);color:#fff}
.onglets .doc{margin-left:auto;color:var(--accent)}
.onglets .doc svg{width:15px;height:15px}
.vue{display:none}.vue.actif{display:block}

/* Tableau de bord : rangées de panneaux de même hauteur */
.tdb-rang{display:grid;gap:12px;margin-bottom:12px;align-items:stretch}
.tdb-rang.r1{grid-template-columns:minmax(0,1.6fr) minmax(0,1fr)}
.tdb-rang.r2{grid-template-columns:repeat(3,minmax(0,1fr))}
.tdb-rang.r3{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}
.tdb-rang.r3.seul{grid-template-columns:1fr}
@media(max-width:1180px){.tdb-rang.r1,.tdb-rang.r3{grid-template-columns:1fr}.tdb-rang.r2{grid-template-columns:1fr 1fr}.tdb-rang.r2>:last-child{grid-column:1/-1}}
@media(max-width:700px){.tdb-rang.r2{grid-template-columns:1fr}}

/* Graphe d'activité (deux petits multiples, même axe des temps) */
.gr{display:block;width:100%;height:auto;overflow:visible}
.gr text{font-family:inherit;fill:#64748b;font-size:10px}
.gr .t-serie{font-size:10.5px;font-weight:600;fill:#334155}
.gr .zone:hover+.marque,.gr .zone:hover~.marque-a{opacity:.75}
.gr .zone{fill:transparent;cursor:default}
.gr .zone:hover{fill:rgba(46,116,181,.06)}

/* Composantes du score */
.comp{display:grid;grid-template-columns:132px minmax(0,1fr) 62px;gap:10px;align-items:center;font-size:12.5px;padding:6px 0;border-bottom:1px dashed #edf1f6}
.comp:last-of-type{border-bottom:none}
.comp em{font-style:normal;font-size:11px;color:var(--gris);margin-left:3px}
.comp b{text-align:right;font-weight:600;color:#334155}
.comp.na{opacity:.5}.comp.na b{font-weight:400;font-size:11.5px;color:var(--gris)}
.piste{display:block;height:8px;border-radius:4px;background:#eef2f7;overflow:hidden}
.piste i{display:block;height:100%;border-radius:4px;background:var(--accent)}
.note{font-size:11px;color:var(--gris);margin:10px 0 0}

/* Tâches : anneau des statuts */
.donut-zone{display:flex;align-items:center;gap:16px;flex-wrap:wrap}
.donut-zone svg{flex:none}
.legende{display:flex;flex-direction:column;gap:7px;flex:1;min-width:130px;font-size:12.5px}
.legende div{display:flex;align-items:center;gap:8px}
.legende i{width:10px;height:10px;border-radius:3px;flex:none}
.legende b{margin-left:auto;font-weight:600;color:#334155}
.pied{display:flex;gap:16px;flex-wrap:wrap;border-top:1px solid var(--bord);margin-top:12px;padding-top:10px;font-size:12px;color:var(--gris)}
.pied b{color:#334155;font-weight:600}
.tdb-rang.r2>.panneau{display:flex;flex-direction:column}
.tdb-rang.r2 .pied{margin-top:auto}
.reperes{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-top:auto;padding-top:14px}
.reperes div{background:#f8fafc;border:1px solid var(--bord);border-radius:9px;padding:8px 10px;display:flex;flex-direction:column;gap:1px;min-width:0}
.reperes b{font-size:17px;font-weight:700;color:#1f4e79}
.reperes span{font-size:11.5px;color:#334155}
.reperes em{font-style:normal;font-size:10.5px;color:var(--gris);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.donut-zone{flex:1}

/* Présence : calendrier */
.cal{display:flex;gap:var(--g);justify-content:center;margin:2px 0 4px}
.cal .sem{display:flex;flex-direction:column;gap:var(--g)}
.cal .j{width:var(--t);height:var(--t);border-radius:4px;box-sizing:border-box;display:flex;align-items:center;justify-content:center;font-size:calc(var(--t) * .42);color:rgba(255,255,255,.95);font-variant-numeric:tabular-nums}
.cal .j.clair{color:#64748b}
.cal .j.avenir{border:1px dashed #cbd5e1}
.cal .j.hors{visibility:hidden}
.cal-jours{display:flex;flex-direction:column;gap:var(--g);margin-right:4px}
.cal-jours span{height:var(--t);font-size:10px;color:#94a3b8;display:flex;align-items:center}
.cal-leg{display:flex;gap:6px 12px;flex-wrap:wrap;justify-content:center;font-size:11px;color:var(--gris);margin-top:8px}
.cal-leg span{display:inline-flex;align-items:center;gap:5px}
.cal-leg i{width:9px;height:9px;border-radius:2px}

/* Engagements */
.eng{display:flex;flex-direction:column;gap:12px}
.eng-l{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:4px 10px;align-items:baseline;font-size:12.5px}
.eng-l b{font-weight:600;color:#334155;font-size:13px}
.eng-l .piste{grid-column:1/-1}
.eng-l small{grid-column:1/-1;font-size:11px;color:var(--gris)}
.dom{display:grid;grid-template-columns:110px minmax(0,1fr) 30px;gap:8px;align-items:center;font-size:12px;padding:3px 0}
.dom b{text-align:right;font-weight:600;color:#334155}

/* Points d'attention et dernières actions */
.mini-table{width:100%;border-collapse:collapse;font-size:12.5px}
.mini-table th{text-align:left;padding:7px 10px;background:var(--fond);color:var(--gris);font-weight:600;font-size:10.5px;text-transform:uppercase;letter-spacing:.3px;white-space:nowrap}
.mini-table td{padding:7px 10px;border-bottom:1px solid var(--bord);vertical-align:top}
.mini-table tr:hover td{background:#f8fafc}
.badge{padding:2px 8px;border-radius:8px;font-size:10.5px;font-weight:600;display:inline-block;white-space:nowrap}
.b-ok{background:#dcfce7;color:var(--ok)}.b-warn{background:#fef3c7;color:#b45309}.b-ko{background:#fee2e2;color:var(--ko)}.b-info{background:#dbeafe;color:#1d4ed8}.b-gris{background:#e2e8f0;color:#475569}
.code{font-family:ui-monospace,monospace;font-size:11.5px;color:var(--accent);font-weight:600}
.attenue{color:var(--gris);font-size:11.5px}
.act{display:grid;grid-template-columns:78px minmax(0,1fr);gap:10px;padding:7px 0;border-bottom:1px dashed #edf1f6;font-size:12.5px}
.act:last-child{border-bottom:none}
.act .q{font-size:11px;color:var(--gris);font-variant-numeric:tabular-nums}
.act strong{font-weight:600;color:#1e293b}
.act .c{color:#475569}
.lien-tout{font-size:12px;font-weight:600;color:var(--accent);text-decoration:none}

/* Journal (vue détaillée) */
.jr-outils{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.jr-puce{border:1px solid var(--bord);background:#fff;border-radius:20px;padding:4px 11px;font-size:11.5px;font-weight:600;color:#475569;cursor:pointer;display:inline-flex;align-items:center;gap:6px}
.jr-puce i{width:8px;height:8px;border-radius:50%;display:inline-block}
.jr-puce.actif{background:var(--bleu);border-color:var(--bleu);color:#fff}
.jr-recherche{margin-left:auto;padding:6px 10px;border:1px solid var(--bord);border-radius:8px;font-size:12.5px;min-width:220px}
.jr-jour{font-size:11.5px;font-weight:700;color:var(--bleu);padding:12px 0 6px;border-bottom:1px solid var(--bord);display:flex;justify-content:space-between}
.jr-jour span{font-weight:600;color:var(--gris)}
.jr-ligne{display:grid;grid-template-columns:48px 128px 1fr;gap:10px;padding:7px 0;border-bottom:1px dashed #edf1f6;font-size:12.5px;align-items:start}
.jr-ligne .h{color:var(--gris);font-variant-numeric:tabular-nums;font-size:11.5px;padding-top:1px}
.jr-dom{font-size:10.5px;font-weight:600;border-radius:10px;padding:2px 8px;text-align:center;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.jr-quoi strong{font-weight:600;color:#1e293b}
.jr-quoi .cible{color:#334155}
.jr-quoi .det{display:block;color:var(--gris);font-size:11.5px;margin-top:2px;white-space:pre-line;max-height:3.2em;overflow:hidden}
.jr-plus{display:block;margin:12px auto 0}
.deux{display:grid;grid-template-columns:1fr 1fr;gap:12px}
@media(max-width:900px){.deux{grid-template-columns:1fr}.jr-ligne{grid-template-columns:44px 1fr}.jr-ligne .jr-dom{display:none}}

/* Aperçu et export */
.doc-zone{display:grid;grid-template-columns:270px minmax(0,1fr);gap:12px;align-items:start}
.doc-opts{position:sticky;top:12px}
.doc-opts h4{margin:0 0 8px;font-size:11px;font-weight:600;color:var(--gris);text-transform:uppercase;letter-spacing:.4px}
.doc-opts .grp+.grp{margin-top:16px;padding-top:14px;border-top:1px solid var(--bord)}
.formats{display:grid;grid-template-columns:1fr 1fr;gap:6px}
.formats label{display:flex;align-items:center;justify-content:center;gap:6px;height:36px;border:1px solid var(--bord);border-radius:8px;font-size:12.5px;font-weight:600;color:#475569;cursor:pointer}
.formats input{position:absolute;opacity:0;pointer-events:none}
.formats label:has(input:checked){border-color:var(--accent);background:#eef4fb;color:var(--accent)}
.formats svg{width:16px;height:16px}
.secs label{display:flex;align-items:center;gap:8px;padding:6px 2px;font-size:12.5px;color:#334155;cursor:pointer}
.secs label input{accent-color:var(--accent);width:15px;height:15px;flex:none}
.secs label span{margin-left:auto;font-size:11px;color:var(--gris)}
.secs .tout{font-size:11.5px;color:var(--accent);background:none;border:none;cursor:pointer;padding:0;font-family:inherit;font-weight:600}
.doc-opts .btn{width:100%;justify-content:center;margin-top:16px;height:38px}
.doc-opts .aide{font-size:11px;color:var(--gris);margin:8px 0 0;line-height:1.45}
.apercu{background:#e8edf3;border:1px solid var(--bord);border-radius:12px;overflow:hidden;position:relative}
.apercu iframe{display:block;width:100%;height:calc(100vh - 190px);min-height:620px;border:0;background:#e8edf3}
.apercu .charge{position:absolute;inset:0;display:none;align-items:center;justify-content:center;background:rgba(232,237,243,.75);font-size:12.5px;color:#475569;font-weight:600}
.apercu.encours .charge{display:flex}
@media(max-width:900px){.doc-zone{grid-template-columns:1fr}.doc-opts{position:static}.apercu iframe{height:70vh;min-height:420px}}
</style>
@endpush
@section('contenu')
@php
    $ic = fn(string $d, int $s = 16) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$d.'</svg>';
    $badgeStatut = fn($s) => match($s) { 'a_faire' => 'b-info', 'en_cours' => 'b-warn', 'termine' => 'b-ok', 'bloque' => 'b-ko', default => 'b-gris' };
    $ton = fn($v) => $v === null ? '' : ($v >= 80 ? 'ok' : ($v >= 50 ? 'wa' : 'ko'));
    $DOM = \App\Services\JournalActivite::DOMAINES;
    $J = \App\Services\JournalActivite::class;
@endphp

<div class="fc-entete">
    <h2>{!! $ic('<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>', 20) !!} Fiche collaborateur</h2>
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('reporting.index') }}" class="btn sec sm">{!! $ic('<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>', 14) !!} Retour</a>
</div>

{{-- Collaborateur et période (même logique que le tableau de bord et le reporting) --}}
<form class="fc-barre" method="GET" action="{{ route('observations.fiche-collaborateur') }}" id="fc-form">
    <select name="collaborateur_id" class="qui" required onchange="this.form.submit()" aria-label="Collaborateur">
        <option value="">Choisir un collaborateur…</option>
        <optgroup label="En activité">
        @foreach($collaborateurs->where('actif', true) as $c)
        <option value="{{ $c->id }}" @selected(request('collaborateur_id') == $c->id)>{{ $c->nomComplet() }} · {{ $c->roleLibelle() }}</option>
        @endforeach
        </optgroup>
        @if($collaborateurs->where('actif', false)->isNotEmpty())
        <optgroup label="Anciens collaborateurs">
        @foreach($collaborateurs->where('actif', false) as $c)
        <option value="{{ $c->id }}" @selected(request('collaborateur_id') == $c->id)>{{ $c->nomComplet() }} · {{ $c->roleLibelle() }}</option>
        @endforeach
        </optgroup>
        @endif
    </select>
    <select aria-label="Exercice" onchange="if(this.value){const o=this.selectedOptions[0];this.form.du.value=o.dataset.du;this.form.au.value=o.dataset.au;this.form.submit();}">
        <option value="">Exercice…</option>
        @foreach($exercices as $ex)
        <option value="{{ $ex['du'] }}" data-du="{{ $ex['du'] }}" data-au="{{ $ex['au'] }}" @selected($ex['du'] === $debut && $ex['au'] === $fin)>{{ $ex['nom'] }}</option>
        @endforeach
    </select>
    <label>Du <input type="date" name="du" value="{{ $debut }}" onchange="this.form.collaborateur_id.value && this.form.submit()" aria-label="Date de début"></label>
    <label>Au <input type="date" name="au" value="{{ $fin }}" onchange="this.form.collaborateur_id.value && this.form.submit()" aria-label="Date de fin"></label>
    <input type="hidden" name="onglet" value="{{ request('onglet', 'tdb') }}" id="fc-onglet">
</form>

@if(!$collab)
<div class="panneau"><p class="vide">Choisissez un collaborateur pour afficher sa fiche sur la période.</p></div>
@else
@php
    $s = $data['stats']; $p = $data['parc']; $g = $data['scoreGlobal'];
    $couleur = fn($v) => $v >= 80 ? 'var(--ok)' : ($v >= 50 ? '#d97706' : 'var(--ko)');
    $periodeTxt = 'Du ' . $data['du']->format('d/m/Y') . ' au ' . $data['au']->format('d/m/Y');
    $onglets = [
        'tdb' => ['Tableau de bord', null],
        'journal' => ["Journal d'activité", $data['journal']->count()],
        'taches' => ['Tâches', $data['taches']->count()],
        'objectifs' => ['Objectifs', $data['objectifs']->count()],
        'observations' => ['Observations', $data['obsToutes']->count()],
        'presence' => ['Présence & réunions', $data['pointages']->count() + $data['reunions']->count()],
    ];
    if ($p) $onglets['parc'] = ['Parc auto', $p['actions']->count()];
@endphp

{{-- ═══ Bandeau : identité, chiffres clés, score ═══ --}}
<div class="panneau fc-tete">
    <div class="fc-qui">
        <div class="fc-avatar">{{ mb_strtoupper(mb_substr($collab->prenom ?: $collab->name, 0, 1) . mb_substr($collab->name, 0, 1)) }}</div>
        <div style="min-width:0">
            <h3>{{ $collab->nomComplet() }}</h3>
            <div class="sous" title="{{ $collab->email }}">{{ $collab->roleLibelle() }} · {{ $collab->email }}</div>
            <div class="etiquettes">
                @if(!$collab->actif)<span class="etq ancien">Ancien collaborateur</span>@endif
                @if($collab->estPilote())<span class="etq pilote">Pilote</span>@endif
                @if($p && $p['delegue'])<span class="etq parc">Gestionnaire du parc</span>@endif
                @foreach($data['projets'] as $pr)
                <span class="etq projet {{ $pr->responsable_projet_id === $collab->id ? 'resp' : '' }}" title="{{ $pr->libelle }}{{ $pr->responsable_projet_id === $collab->id ? ' (responsable du projet)' : '' }}">{{ $pr->code }}</span>
                @endforeach
            </div>
        </div>
    </div>
    <div class="fc-cles">
        <div class="fc-cle"><b>{{ $s['achevees_periode'] }}<small> / {{ $s['taches_total'] }}</small></b><span>tâches achevées</span><em>{{ $s['productivite'] }} par jour ouvré</em></div>
        <div class="fc-cle"><b class="{{ $ton($s['respect_delais']) }}">{{ $s['respect_delais'] !== null ? $s['respect_delais'] . ' %' : '—' }}</b><span>dans les délais</span><em>{{ $s['taches_retard'] }} en retard · {{ $s['taches_bloquees'] }} bloquée(s)</em></div>
        <div class="fc-cle"><b class="{{ $s['jours_ouvres'] ? $ton($s['assiduite']) : '' }}">{{ $s['jours_ouvres'] ? $s['assiduite'] . ' %' : '—' }}</b><span>assiduité</span><em>{{ $s['jours_presents'] }} / {{ $s['jours_ouvres'] }} jours présents</em></div>
        <div class="fc-cle"><b class="{{ $s['obj_total'] ? $ton($s['obj_score']) : '' }}">{{ $s['obj_total'] ? $s['obj_score'] . ' %' : '—' }}</b><span>objectifs</span><em>{{ $s['obj_total'] ? $s['kr_atteints'] . ' / ' . $s['kr_total'] . ' résultats clés' : 'aucun sur la période' }}</em></div>
    </div>
    <div class="fc-score">
        <div class="anneau" style="--v:{{ $g ?? 0 }};--c:{{ $couleur($g ?? 0) }}" title="Score pondéré des composantes applicables sur la période"><span>{{ $g !== null ? $g . '%' : '—' }}<small>Score</small></span></div>
        <div class="acts">
            <button type="button" class="ico-btn prim" onclick="fcOnglet('document')" title="Prévisualiser et exporter la fiche (PDF ou Excel)">{!! $ic('<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/>', 15) !!} Exporter</button>
            @if(auth()->user()->estPilote())
            <button type="button" class="ico-btn" onclick="document.getElementById('dlg-notif').showModal()" title="Envoyer un message à {{ $collab->prenom ?: $collab->nomComplet() }}">{!! $ic('<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>', 15) !!} Notifier</button>
            @endif
        </div>
    </div>
</div>

<nav class="onglets" id="fc-onglets">
    @foreach($onglets as $cle => [$lib, $n])
    <button type="button" data-onglet="{{ $cle }}">{{ $lib }}@if($n !== null)<span class="c">{{ $n }}</span>@endif</button>
    @endforeach
    <button type="button" data-onglet="document" class="doc">{!! $ic('<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>', 15) !!} Aperçu et export</button>
</nav>

{{-- ════════════ Tableau de bord ════════════ --}}
<section class="vue" data-vue="tdb">
@php
    // ─── Graphe d'activité : deux petits multiples (tâches achevées, actions tracées) sur le même axe des temps ───
    $pts = $data['serie']['points']; $n = max(1, count($pts));
    $W = 640; $gx = 26; $pw = $W - $gx - 6;
    $h1 = 120; $y1 = 22; $h2 = 40; $y2 = $y1 + $h1 + 34;
    $Hsvg = $y2 + $h2 + 20;
    $slot = $pw / $n; $bw = max(3, min(18, $slot * .62));
    $maxT = max(1, collect($pts)->max('taches')); $maxA = max(1, collect($pts)->max('actions'));
    $pas = $maxT <= 4 ? 1 : (int) ceil($maxT / 4); $topT = $pas * (int) ceil($maxT / $pas);
    $pasLib = (int) max(1, ceil($n / 16));
    $barre = function ($x, $yBas, $h, $w) { // barre à bout arrondi (4 px), ancrée sur la ligne de base
        if ($h <= 0) return '';
        $r = min(3, $w / 2, $h);
        return "M{$x},{$yBas} V" . ($yBas - $h + $r) . " Q{$x}," . ($yBas - $h) . ' ' . ($x + $r) . ',' . ($yBas - $h) . ' H' . ($x + $w - $r) . ' Q' . ($x + $w) . ',' . ($yBas - $h) . ' ' . ($x + $w) . ',' . ($yBas - $h + $r) . " V{$yBas} Z";
    };
    $libPas = ['jour' => 'par jour', 'semaine' => 'par semaine', 'mois' => 'par mois'][$data['serie']['pas']];
@endphp
    <div class="tdb-rang r1">
        <div class="panneau">
            <h3>{!! $ic('<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>') !!} Activité {{ $libPas }} <span class="nb">{{ $periodeTxt }}</span></h3>
            <svg class="gr" viewBox="0 0 {{ $W }} {{ $Hsvg }}" role="img" aria-label="Tâches achevées et actions tracées {{ $libPas }}">
                @foreach($pts as $i => $pt)
                @if($pt['repos'])<rect x="{{ $gx + $i * $slot }}" y="{{ $y1 }}" width="{{ $slot }}" height="{{ $y2 + $h2 - $y1 }}" fill="#f8fafc"/>@endif
                @endforeach
                <text x="{{ $gx }}" y="12" class="t-serie">Tâches achevées · {{ $s['achevees_periode'] }}</text>
                @for($v = 0; $v <= $topT; $v += $pas)
                @php $yy = $y1 + $h1 - $v / $topT * $h1; @endphp
                <line x1="{{ $gx }}" x2="{{ $W - 6 }}" y1="{{ $yy }}" y2="{{ $yy }}" stroke="{{ $v ? '#eef2f7' : '#cbd5e1' }}" stroke-width="1"/>
                <text x="{{ $gx - 6 }}" y="{{ $yy + 3.5 }}" text-anchor="end">{{ $v }}</text>
                @endfor
                <text x="{{ $gx }}" y="{{ $y2 - 10 }}" class="t-serie">Actions tracées · {{ $s['actions'] }}</text>
                <line x1="{{ $gx }}" x2="{{ $W - 6 }}" y1="{{ $y2 + $h2 }}" y2="{{ $y2 + $h2 }}" stroke="#cbd5e1"/>
                @foreach($pts as $i => $pt)
                @php
                    $x0 = $gx + $i * $slot; $xb = $x0 + ($slot - $bw) / 2;
                    $ht = $pt['taches'] / $topT * $h1; $ha = $pt['actions'] / $maxA * $h2;
                @endphp
                <path d="{{ $barre($xb, $y1 + $h1, $ht, $bw) }}" fill="#2e74b5"/>
                <path d="{{ $barre($xb, $y2 + $h2, $ha, $bw) }}" fill="#94a3b8"/>
                @if($i % $pasLib === 0)<text x="{{ $x0 + $slot / 2 }}" y="{{ $y2 + $h2 + 14 }}" text-anchor="middle">{{ $pt['court'] }}</text>@endif
                <rect class="zone" x="{{ $x0 }}" y="0" width="{{ $slot }}" height="{{ $y2 + $h2 }}"><title>{{ $pt['long'] }} — {{ $pt['taches'] }} tâche(s) achevée(s), {{ $pt['actions'] }} action(s) tracée(s){{ $pt['repos'] ? ' · jour non ouvré' : '' }}</title></rect>
                @endforeach
            </svg>
        </div>
        <div class="panneau">
            <h3>{!! $ic('<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>') !!} Composantes du score <span class="nb">score global {{ $g !== null ? $g . ' %' : '—' }}</span></h3>
            @foreach($data['composantes'] as $c)
            <div class="comp {{ $c['na'] ? 'na' : '' }}" @if($c['na']) title="Rien à évaluer sur la période : composante écartée du score" @endif>
                <span>{{ $c['label'] }}<em>{{ $c['poids'] }} %</em></span>
                <span class="piste"><i style="width:{{ $c['na'] ? 0 : $c['score'] }}%;background:{{ $c['na'] ? 'transparent' : $couleur($c['score']) }}"></i></span>
                <b class="{{ $c['na'] ? '' : $ton($c['score']) }}">{{ $c['na'] ? 'sans objet' : $c['score'] . ' %' }}</b>
            </div>
            @endforeach
            <p class="note">Le score global pondère les composantes applicables ; une composante sans objet sur la période est écartée et les poids des autres ramenés à 100 %.</p>
        </div>
    </div>

@php
    // ─── Anneau des statuts de tâches ───
    $tot = array_sum($data['statuts']); $R = 50; $C = 2 * M_PI * $R; $acc = 0;
    // ─── Calendrier de présence : colonnes = semaines, lignes = jours ───
    $cal = collect($data['calendrier']);
    $semaines = $cal->groupBy(fn($j) => $j['date']->copy()->startOfWeek()->toDateString());
    $nbSem = $semaines->count();
    $taille = $nbSem <= 6 ? 26 : ($nbSem <= 10 ? 20 : ($nbSem <= 18 ? 14 : 9));
    $ecart = $taille >= 20 ? 4 : ($taille >= 14 ? 3 : 2);
    $voirSamedi = $cal->contains(fn($j) => $j['date']->dayOfWeekIso >= 6 && !in_array($j['etat'], ['repos', 'avenir']));
    $joursAffiches = $voirSamedi ? 7 : 5;
    $etatsVus = $cal->pluck('etat')->unique();
@endphp
    <div class="tdb-rang r2">
        <div class="panneau">
            <h3>{!! $ic('<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>') !!} Tâches <span class="nb">{{ $tot }} sur la période</span></h3>
            @if(!$tot)
            <p class="vide">Aucune tâche sur la période.</p>
            @else
            <div class="donut-zone">
                <svg width="132" height="132" viewBox="0 0 132 132" role="img" aria-label="Répartition des tâches par statut">
                    <circle cx="66" cy="66" r="{{ $R }}" fill="none" stroke="#eef2f7" stroke-width="16"/>
                    @foreach(\App\Services\FicheCollaborateur::STATUTS_TACHE as $k => [$lib, $coul])
                    @php $v = $data['statuts'][$k]; $long = $v / $tot * $C; @endphp
                    @if($v)
                    <circle cx="66" cy="66" r="{{ $R }}" fill="none" stroke="{{ $coul }}" stroke-width="16"
                        stroke-dasharray="{{ max(0, $long - ($v < $tot ? 2 : 0)) }} {{ $C }}" stroke-dashoffset="{{ -$acc }}" transform="rotate(-90 66 66)"><title>{{ $lib }} : {{ $v }}</title></circle>
                    @php $acc += $long; @endphp
                    @endif
                    @endforeach
                    <text x="66" y="64" text-anchor="middle" style="font-size:24px;font-weight:700;fill:#1f4e79">{{ $s['taux_completion'] }}%</text>
                    <text x="66" y="82" text-anchor="middle" style="font-size:10px;fill:#64748b">terminées</text>
                </svg>
                <div class="legende">
                    @foreach(\App\Services\FicheCollaborateur::STATUTS_TACHE as $k => [$lib, $coul])
                    <div @if(!$data['statuts'][$k]) style="opacity:.45" @endif><i style="background:{{ $coul }}"></i>{{ $lib }}<b>{{ $data['statuts'][$k] }}</b></div>
                    @endforeach
                </div>
            </div>
            <div class="reperes">
                <div><b class="{{ $s['respect_delais'] === null ? '' : $ton($s['respect_delais']) }}">{{ $s['respect_delais'] === null ? '—' : $s['respect_delais'] . ' %' }}</b><span>dans les délais</span><em>{{ $s['a_temps'] }} / {{ $s['achevees_periode'] }} à temps</em></div>
                <div><b>{{ str_replace('.', ',', (string) $s['productivite']) }}</b><span>par jour ouvré</span><em>{{ $s['achevees_periode'] }} achevée(s)</em></div>
                <div><b class="{{ $s['taches_retard'] + $s['taches_bloquees'] ? 'ko' : '' }}">{{ $s['taches_retard'] }}</b><span>en retard</span><em>{{ $s['taches_bloquees'] }} bloquée(s)</em></div>
            </div>
            @endif
        </div>

        <div class="panneau">
            <h3>{!! $ic('<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>') !!} Présence <span class="nb">{{ $s['jours_ouvres'] }} jour(s) ouvré(s)</span></h3>
            <div class="cal" style="--t:{{ $taille }}px;--g:{{ $ecart }}px">
                @if($taille >= 14)
                <div class="cal-jours">@foreach(array_slice(['L', 'M', 'M', 'J', 'V', 'S', 'D'], 0, $joursAffiches) as $lj)<span>{{ $lj }}</span>@endforeach</div>
                @endif
                @foreach($semaines as $lundi => $jours)
                <div class="sem">
                    @for($k = 1; $k <= $joursAffiches; $k++)
                    @php $j = $jours->first(fn($x) => $x['date']->dayOfWeekIso === $k); @endphp
                    @if(!$j)
                    <span class="j hors"></span>
                    @else
                    @php [$libE, $coulE] = \App\Services\FicheCollaborateur::JOURS[$j['etat']]; $clair = in_array($j['etat'], ['repos', 'avenir', 'non_pointe']); @endphp
                    <span class="j {{ $clair ? 'clair' : '' }} {{ $j['etat'] === 'avenir' ? 'avenir' : '' }}" style="background:{{ $coulE }}" title="{{ ucfirst($j['date']->translatedFormat('l j F')) }} : {{ $libE }}">@if($taille >= 20){{ $j['date']->day }}@endif</span>
                    @endif
                    @endfor
                </div>
                @endforeach
            </div>
            <div class="cal-leg">
                @foreach(\App\Services\FicheCollaborateur::JOURS as $k => [$libE, $coulE])
                @if($etatsVus->contains($k))<span><i style="background:{{ $coulE }};{{ $k === 'avenir' ? 'border:1px dashed #cbd5e1' : '' }}"></i>{{ $libE }}</span>@endif
                @endforeach
            </div>
            <div class="pied">
                <span>Assiduité <b class="{{ $s['jours_ouvres'] ? $ton($s['assiduite']) : '' }}">{{ $s['jours_ouvres'] ? $s['assiduite'] . ' %' : '—' }}</b></span>
                <span>Ponctualité <b class="{{ $ton($s['ponctualite']) }}">{{ $s['ponctualite'] !== null ? $s['ponctualite'] . ' %' : '—' }}</b></span>
                <span>Absences <b class="{{ $s['jours_absents'] ? 'ko' : '' }}">{{ $s['jours_absents'] }}</b></span>
            </div>
        </div>

        <div class="panneau">
            <h3>{!! $ic('<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>') !!} Engagements</h3>
            <div class="eng">
                <div class="eng-l"><span>Objectifs (score pondéré)</span><b class="{{ $s['obj_total'] ? $ton($s['obj_score']) : '' }}">{{ $s['obj_total'] ? $s['obj_score'] . ' %' : '—' }}</b>
                    <span class="piste"><i style="width:{{ $s['obj_total'] ? $s['obj_score'] : 0 }}%"></i></span>
                    <small>{{ $s['obj_total'] ? $s['obj_total'] . ' objectif(s) · ' . $s['kr_atteints'] . ' / ' . $s['kr_total'] . ' résultats clés atteints' : 'Aucun objectif sur la période' }}</small></div>
                <div class="eng-l"><span>Observations résolues</span><b>{{ $s['obs_resolus'] }} / {{ $s['obs_total'] }}</b>
                    <span class="piste"><i style="width:{{ $s['obs_total'] ? round($s['obs_resolus'] / $s['obs_total'] * 100) : 0 }}%"></i></span></div>
                <div class="eng-l"><span>Réunions honorées</span><b>{{ $s['reunions_honorees'] }} / {{ $s['reunions_total'] }}</b>
                    <span class="piste"><i style="width:{{ $s['reunions_total'] ? round($s['reunions_honorees'] / $s['reunions_total'] * 100) : 0 }}%"></i></span></div>
                @if($data['parDomaine'])
                @php $maxD = max($data['parDomaine']); @endphp
                <div>
                    <div class="eng-l" style="margin-bottom:4px"><span>Actions par domaine</span><b>{{ $s['actions'] }}</b><small>{{ $s['jours_actifs'] }} jour(s) d'activité</small></div>
                    @foreach(array_slice($data['parDomaine'], 0, 4, true) as $k => $nb)
                    <div class="dom"><span>{{ $DOM[$k]['libelle'] ?? $k }}</span><span class="piste"><i style="width:{{ round($nb / $maxD * 100) }}%;background:#94a3b8"></i></span><b>{{ $nb }}</b></div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>

    @php $att = $data['attention']; $dernieres = $data['actions']->take(7); @endphp
    <div class="tdb-rang r3 {{ $att->isEmpty() || $dernieres->isEmpty() ? 'seul' : '' }}">
        @if($att->isNotEmpty())
        <div class="panneau">
            <h3>{!! $ic('<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>') !!} Points d'attention <span class="nb">{{ $att->count() }} tâche(s) en retard ou bloquée(s)</span></h3>
            <table class="mini-table">
                <thead><tr><th>Tâche</th><th>Projet</th><th>Échéance</th><th>État</th></tr></thead>
                <tbody>
                @foreach($att->take(7) as $t)
                <tr>
                    <td>{{ \Illuminate\Support\Str::limit($t->intitule, 90) }}</td>
                    <td style="white-space:nowrap"><span class="code">{{ $t->projet?->code ?? '—' }}</span></td>
                    <td style="white-space:nowrap">{{ $t->echeance?->format('d/m/Y') ?? '—' }}</td>
                    <td>@if($t->estEnRetard())<span class="badge b-ko">{{ $t->echeance->diffInDays(today()) }} j de retard</span>@else<span class="badge b-warn">Bloquée</span>@endif</td>
                </tr>
                @endforeach
                </tbody>
            </table>
            @if($att->count() > 7)<p class="note"><a href="#" class="lien-tout" onclick="fcOnglet('taches');return false">Voir les {{ $att->count() }} tâches →</a></p>@endif
        </div>
        @endif
        <div class="panneau">
            <h3>{!! $ic('<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>') !!} Dernières actions <span class="nb"><a href="#" class="lien-tout" onclick="fcOnglet('journal');return false">Tout le journal →</a></span></h3>
            @forelse($dernieres as $l)
            <div class="act">
                <span class="q">{{ $l['quand']->format('d/m') }}@if($l['heure']) · {{ $l['quand']->format('H:i') }}@endif</span>
                <span><strong>{{ $J::libelleModule($l['module']) }} · {{ $J::libelleAction($l['action']) }}</strong>@if($l['cible'])<span class="c"> : {{ \Illuminate\Support\Str::limit($l['cible'], 110) }}</span>@endif</span>
            </div>
            @empty
            <p class="vide">Aucune action tracée sur la période.</p>
            @endforelse
        </div>
    </div>
</section>

{{-- ════════════ Journal ════════════ --}}
<section class="vue" data-vue="journal">
    <div class="panneau">
        @include('observations._journal', ['lignes' => $data['journal'], 'filtres' => true, 'idJournal' => 'jr-complet'])
    </div>
</section>

{{-- ════════════ Tâches ════════════ --}}
<section class="vue" data-vue="taches">
    <div class="panneau">
        <h3>{!! $ic('<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>') !!} Tâches de la période <span class="nb">débutées, à échéance ou achevées sur la période</span></h3>
        @if($data['taches']->isEmpty())
        <p class="vide">Aucune tâche sur cette période.</p>
        @else
        <table class="mini-table">
            <thead><tr><th>Intitulé</th><th>Projet</th><th>Date de début</th><th>Échéance</th><th>Achevée le</th><th>Statut</th></tr></thead>
            <tbody>
            @foreach($data['taches'] as $t)
            @php $retard = $t->estEnRetard() || ($t->date_fin_reelle && $t->echeance && $t->date_fin_reelle->gt($t->echeance->copy()->endOfDay())); @endphp
            <tr>
                <td>{{ $t->intitule }}@if($t->trashed()) <span class="badge b-gris">supprimée</span>@endif</td>
                <td style="white-space:nowrap"><span class="code">{{ $t->projet?->code ?? '—' }}</span>@if($t->sprint) <span class="attenue">· S{{ $t->sprint->numero }}</span>@endif</td>
                <td class="attenue" style="white-space:nowrap">{{ $t->date_debut?->format('d/m/Y') ?? '—' }}</td>
                <td style="white-space:nowrap;{{ $retard ? 'color:var(--ko);font-weight:600' : '' }}">{{ $t->echeance?->format('d/m/Y') ?? '—' }}</td>
                <td class="attenue" style="white-space:nowrap">{{ $t->date_fin_reelle?->format('d/m/Y') ?? '—' }}</td>
                <td><span class="badge {{ $badgeStatut($t->statut) }}">{{ $t->labelStatut() }}</span></td>
            </tr>
            @endforeach
            </tbody>
        </table>
        @endif
    </div>
</section>

{{-- ════════════ Objectifs ════════════ --}}
<section class="vue" data-vue="objectifs">
    <div class="panneau">
        <h3>{!! $ic('<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>') !!} Objectifs <span class="nb">score pondéré {{ $s['obj_total'] ? $s['obj_score'] . ' %' : '—' }}</span></h3>
        @if($data['objectifs']->isEmpty())
        <p class="vide">Aucun objectif sur cette période.</p>
        @else
        <table class="mini-table">
            <thead><tr><th>Objectif</th><th>Projet</th><th>Date de début</th><th>Échéance</th><th style="text-align:center">Pondération</th><th style="text-align:center">Résultats clés</th><th>Verdict</th></tr></thead>
            <tbody>
            @foreach($data['objectifs'] as $obj)
            @php [$bv, $lv] = match($obj->evaluerAuto()) { 'atteint' => ['b-ok', 'Atteint'], 'partiel' => ['b-warn', 'Partiel'], 'non_atteint' => ['b-ko', 'Non atteint'], default => ['b-gris', 'En cours'] }; $kr = $obj->resultats->count(); @endphp
            <tr>
                <td>{{ $obj->libelle }}</td>
                <td><span class="code">{{ $obj->projet?->code ?? '—' }}</span></td>
                <td class="attenue" style="white-space:nowrap">{{ $obj->date_debut?->format('d/m/Y') ?? '—' }}</td>
                <td class="attenue" style="white-space:nowrap">{{ $obj->date_echeance?->format('d/m/Y') ?? '—' }}</td>
                <td style="text-align:center;font-weight:600">{{ $obj->ponderation }} %</td>
                <td style="text-align:center">{{ $kr ? $obj->resultats->where('valide', true)->count() . ' / ' . $kr : '—' }}</td>
                <td><span class="badge {{ $bv }}">{{ $lv }}</span></td>
            </tr>
            @endforeach
            </tbody>
        </table>
        @endif
    </div>
</section>

{{-- ════════════ Observations ════════════ --}}
<section class="vue" data-vue="observations">
    <div class="panneau">
        <h3>{!! $ic('<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>') !!} Observations <span class="nb">confiées ou dont le suivi est délégué</span></h3>
        @if($data['obsToutes']->isEmpty())
        <p class="vide">Aucune observation sur cette période.</p>
        @else
        <table class="mini-table">
            <thead><tr><th>Code</th><th>Reçue le</th><th>Projet</th><th>Description</th><th>Rôle</th><th>Statut</th></tr></thead>
            <tbody>
            @foreach($data['obsToutes'] as $l)
            @php $obs = $l['obs']; @endphp
            <tr>
                <td class="code">{{ $obs->code }}</td>
                <td class="attenue" style="white-space:nowrap">{{ $obs->date_reception?->format('d/m/Y') ?? '—' }}</td>
                <td><span class="code">{{ $obs->projet?->code ?? '—' }}</span></td>
                <td>{{ \Illuminate\Support\Str::limit($obs->description, 160) }}</td>
                <td class="attenue">{{ $l['role'] }}</td>
                <td><span class="badge {{ match($obs->statut) { 'resolu' => 'b-ok', 'en_cours' => 'b-warn', 'bloque' => 'b-ko', default => 'b-info' } }}">{{ $obs->statutLibelle() }}</span></td>
            </tr>
            @endforeach
            </tbody>
        </table>
        @endif
    </div>
</section>

{{-- ════════════ Présence & réunions ════════════ --}}
<section class="vue" data-vue="presence">
    <div class="deux">
        <div class="panneau">
            <h3>{!! $ic('<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>') !!} Pointage <span class="nb">{{ $s['jours_presents'] }} présent(s) · {{ $s['retards'] }} retard(s) · {{ $s['jours_absents'] }} absence(s)</span></h3>
            @if($data['pointages']->isEmpty())
            <p class="vide">Aucun pointage sur cette période.</p>
            @else
            <table class="mini-table">
                <thead><tr><th>Date</th><th>Arrivée</th><th>Départ</th><th>Statut</th></tr></thead>
                <tbody>
                @foreach($data['pointages'] as $pt)
                <tr>
                    <td style="white-space:nowrap">{{ \Carbon\Carbon::parse($pt->date)->translatedFormat('D d/m/Y') }}</td>
                    <td>{{ $pt->heure_arrivee ? substr($pt->heure_arrivee, 0, 5) : '—' }}</td>
                    <td>{{ $pt->heure_depart ? substr($pt->heure_depart, 0, 5) : '—' }}</td>
                    <td><span class="badge {{ match($pt->statut) { 'present', 'sorti_tot' => 'b-ok', 'retard' => 'b-warn', 'absent' => 'b-ko', default => 'b-gris' } }}">{{ \App\Services\FicheCollaborateur::JOURS[$pt->statut][0] ?? ucfirst(str_replace('_', ' ', $pt->statut)) }}</span></td>
                </tr>
                @endforeach
                </tbody>
            </table>
            @endif
        </div>
        <div class="panneau">
            <h3>{!! $ic('<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>') !!} Réunions <span class="nb">{{ $s['reunions_honorees'] }} / {{ $s['reunions_total'] }} honorée(s)</span></h3>
            @if($data['reunions']->isEmpty())
            <p class="vide">Aucune réunion sur cette période.</p>
            @else
            <table class="mini-table">
                <thead><tr><th>Date</th><th>Réunion</th><th>Rôle</th><th>Statut</th></tr></thead>
                <tbody>
                @foreach($data['reunions'] as $reu)
                <tr>
                    <td style="white-space:nowrap">{{ $reu->date_reunion->format('d/m/Y') }}</td>
                    <td>{{ $reu->typeReunion?->libelle ?? '—' }}</td>
                    <td class="attenue">{{ $reu->role?->libelle ?? '—' }}</td>
                    <td><span class="badge {{ match($reu->statut) { 'present' => 'b-ok', 'absent' => 'b-ko', 'remplace' => 'b-warn', default => 'b-info' } }}">{{ $reu->statutLabel() }}</span></td>
                </tr>
                @endforeach
                </tbody>
            </table>
            @endif
        </div>
    </div>
</section>

{{-- ════════════ Parc auto ════════════ --}}
@if($p)
<section class="vue" data-vue="parc">
    @if($p['actions']->isEmpty())
    <div class="panneau"><p class="vide">Aucune action sur le parc auto tracée sur cette période{{ $p['delegue'] ? ', bien que ce collaborateur soit gestionnaire du parc' : '' }}.</p></div>
    @else
    <div class="deux" style="margin-bottom:12px">
        <div class="panneau">
            <h3>{!! $ic('<rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h2a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H7"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>') !!} Répartition des actions <span class="nb">{{ $p['actions']->count() }} action(s) · {{ $p['jours'] }} jour(s)</span></h3>
            @php $maxP = max(1, $p['par_module']->max('n')); @endphp
            @foreach($p['par_module'] as $m)
            <div class="comp" title="{{ $m['detail'] }}"><span>{{ $m['libelle'] }}</span><span class="piste"><i style="width:{{ round($m['n'] / $maxP * 100) }}%;background:#0d9488"></i></span><b>{{ $m['n'] }}</b></div>
            @endforeach
        </div>
        <div class="panneau">
            <h3>Détail par objet</h3>
            <table class="mini-table">
                <thead><tr><th>Objet</th><th>Détail</th></tr></thead>
                <tbody>@foreach($p['par_module'] as $m)<tr><td style="font-weight:600">{{ $m['libelle'] }}</td><td class="attenue">{{ $m['detail'] }}</td></tr>@endforeach</tbody>
            </table>
        </div>
    </div>
    <div class="panneau">
        <h3>Journal du parc auto</h3>
        @include('observations._journal', ['lignes' => $p['actions'], 'filtres' => false, 'idJournal' => 'jr-parc', 'recherche' => true])
    </div>
    @endif
</section>
@endif

{{-- ════════════ Aperçu et export ════════════ --}}
@php
    $nbSection = ['synthese' => null, 'activite' => count($data['serie']['points']), 'taches' => $data['taches']->count(), 'objectifs' => $data['objectifs']->count(),
        'observations' => $data['obsToutes']->count(), 'presence' => $data['pointages']->count() + $data['reunions']->count(), 'parc' => $p ? $p['actions']->count() : 0, 'journal' => $data['actions']->count()];
    $parDefaut = \App\Services\FicheCollaborateur::sections($data, null);
@endphp
<section class="vue" data-vue="document">
    <div class="doc-zone">
        <form class="panneau doc-opts" id="doc-form" onsubmit="return false">
            <div class="grp">
                <h4>Format</h4>
                <div class="formats">
                    <label>{!! $ic('<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>') !!}<input type="radio" name="format" value="pdf" checked> PDF</label>
                    <label>{!! $ic('<rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="3" y1="15" x2="21" y2="15"/><line x1="9" y1="3" x2="9" y2="21"/>') !!}<input type="radio" name="format" value="xlsx"> Excel</label>
                </div>
            </div>
            <div class="grp secs">
                <h4 style="display:flex;justify-content:space-between;align-items:center">Contenu <button type="button" class="tout" onclick="docTout()">Tout cocher</button></h4>
                @foreach(\App\Services\FicheCollaborateur::SECTIONS as $k => $lib)
                @if($k !== 'parc' || $p)
                <label><input type="checkbox" name="sections[]" value="{{ $k }}" @checked(in_array($k, $parDefaut))> {{ $lib }}@if($nbSection[$k] !== null)<span>{{ $nbSection[$k] }}</span>@endif</label>
                @endif
                @endforeach
            </div>
            <a class="btn" id="doc-telecharger" href="#">{!! $ic('<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>', 15) !!} <span>Télécharger le PDF</span></a>
            <p class="aide">L'aperçu se met à jour à chaque changement. Le classeur Excel reprend les mêmes sections, une feuille par section.</p>
        </form>
        <div class="apercu" id="doc-apercu">
            <iframe id="doc-cadre" title="Aperçu de la fiche"></iframe>
            <div class="charge">Mise à jour de l'aperçu…</div>
        </div>
    </div>
</section>

<script>
(function(){
    const BASE = @json(route('observations.fiche-collaborateur.export'));
    const COMMUN = {collaborateur_id: @json($collab->id), du: @json($debut), au: @json($fin)};
    const form = document.getElementById('doc-form'), cadre = document.getElementById('doc-cadre'), zone = document.getElementById('doc-apercu');
    const lien = document.getElementById('doc-telecharger');
    let charge = false, minuteur = null;
    function url(format, apercu){
        const q = new URLSearchParams(COMMUN); q.set('format', format);
        form.querySelectorAll('input[name="sections[]"]:checked').forEach(c => q.append('sections[]', c.value));
        if (apercu) q.set('apercu', '1');
        return BASE + '?' + q.toString();
    }
    function maj(){
        const f = form.querySelector('input[name=format]:checked').value;
        lien.href = url(f, false);
        lien.querySelector('span').textContent = f === 'pdf' ? 'Télécharger le PDF' : 'Télécharger le classeur Excel';
        if (!charge) return;
        clearTimeout(minuteur);
        minuteur = setTimeout(() => { zone.classList.add('encours'); cadre.src = url('pdf', true) + '#view=FitH&toolbar=0'; }, 350);
    }
    cadre.addEventListener('load', () => zone.classList.remove('encours'));
    form.addEventListener('change', maj);
    window.docTout = function(){ const cs = form.querySelectorAll('input[name="sections[]"]'); const tout = [...cs].every(c => c.checked); cs.forEach(c => c.checked = !tout); maj(); };
    // L'aperçu n'est produit qu'à l'ouverture de l'onglet
    window.docOuvert = function(){ if (!charge) { charge = true; maj(); } };
    maj();
})();

function fcOnglet(cle){
    const btn = document.querySelector('#fc-onglets [data-onglet="'+cle+'"]') || document.querySelector('#fc-onglets [data-onglet]');
    cle = btn.dataset.onglet;
    document.querySelectorAll('#fc-onglets [data-onglet]').forEach(b => b.classList.toggle('actif', b === btn));
    document.querySelectorAll('.vue[data-vue]').forEach(v => v.classList.toggle('actif', v.dataset.vue === cle));
    document.getElementById('fc-onglet').value = cle;
    const u = new URL(location.href); u.searchParams.set('onglet', cle); history.replaceState(null, '', u);
    if (cle === 'document') window.docOuvert();
}
document.querySelectorAll('#fc-onglets [data-onglet]').forEach(b => b.addEventListener('click', () => fcOnglet(b.dataset.onglet)));
fcOnglet(@json(request('onglet', 'tdb')));
</script>
@endif

{{-- Dialog Notification collaborateur --}}
@if(auth()->user()->estPilote() && $collab)
<dialog id="dlg-notif" style="width:95%;max-width:560px;border:none;border-radius:14px;padding:0;box-shadow:0 12px 40px rgba(0,0,0,.2)">
<div style="padding:20px 24px">
    <h3 style="margin:0 0 14px;display:flex;align-items:center;gap:6px;font-size:15px;color:var(--bleu)">{!! $ic('<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>') !!} Notifier {{ $collab->prenom ?? $collab->name }}</h3>
    <form method="POST" action="{{ route('notifications.envoyer') }}" id="form-notif" onsubmit="return prepNotif()">
        @csrf
        <input type="hidden" name="user_id" value="{{ $collab->id }}">
        <input type="hidden" name="contenu" id="notif-contenu-hidden">
        <div style="margin-bottom:10px">
            <label style="font-size:12px;font-weight:600;color:var(--gris);display:block;margin-bottom:3px">Sujet <span style="color:var(--ko)">*</span></label>
            <input type="text" name="sujet" required maxlength="200" placeholder="Objet du message" style="width:100%;padding:8px 12px;border:1px solid var(--bord);border-radius:8px;font-size:13px;box-sizing:border-box">
        </div>
        <div style="margin-bottom:10px">
            <label style="font-size:12px;font-weight:600;color:var(--gris);display:block;margin-bottom:3px">Canal</label>
            <select name="canal" style="padding:7px 10px;border:1px solid var(--bord);border-radius:8px;font-size:12px">
                <option value="in_app">In-app uniquement</option>
                <option value="email">Email uniquement</option>
                <option value="les_deux" selected>In-app + Email</option>
            </select>
        </div>
        <div style="margin-bottom:10px">
            <label style="font-size:12px;font-weight:600;color:var(--gris);display:block;margin-bottom:3px">Message <span style="color:var(--ko)">*</span></label>
            <div class="rte-toolbar">
                <button type="button" onmousedown="event.preventDefault()" onclick="rteCmd('bold')" title="Gras"><strong>G</strong></button>
                <button type="button" onmousedown="event.preventDefault()" onclick="rteCmd('underline')" title="Souligné"><u>S</u></button>
                <button type="button" onmousedown="event.preventDefault()" onclick="rteCmd('italic')" title="Italique"><em>I</em></button>
                <span style="width:1px;background:var(--bord);margin:2px 4px"></span>
                <button type="button" onmousedown="event.preventDefault()" onclick="rteCmd('insertUnorderedList')" title="Liste à puces">{!! $ic('<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>', 14) !!}</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="rteCmd('insertOrderedList')" title="Liste numérotée">{!! $ic('<line x1="10" y1="6" x2="21" y2="6"/><line x1="10" y1="12" x2="21" y2="12"/><line x1="10" y1="18" x2="21" y2="18"/><path d="M4 6h1v4M4 10h2M6 18H4c0-1 2-2 2-3s-1-1.5-2-1"/>', 14) !!}</button>
            </div>
            <div contenteditable="true" id="notif-contenu" style="min-height:120px;max-height:250px;overflow-y:auto;padding:10px 12px;border:1px solid var(--bord);border-top:none;border-radius:0 0 8px 8px;font-size:13px;line-height:1.6;outline:none" placeholder="Votre message..."></div>
        </div>
        <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:14px">
            <button type="button" class="btn sec" onclick="this.closest('dialog').close()">Annuler</button>
            <button class="btn">Envoyer</button>
        </div>
    </form>
</div>
</dialog>
<style>
.rte-toolbar{display:flex;gap:2px;padding:4px 6px;background:#f8fafc;border:1px solid var(--bord);border-bottom:none;border-radius:8px 8px 0 0}
.rte-toolbar button{background:none;border:1px solid transparent;border-radius:4px;padding:3px 8px;cursor:pointer;font-size:13px;color:var(--bleu)}
.rte-toolbar button:hover{background:#e2e8f0;border-color:var(--bord)}
#notif-contenu:empty:before{content:attr(placeholder);color:#94a3b8;pointer-events:none}
#notif-contenu ul,#notif-contenu ol{margin:4px 0;padding-left:20px}
</style>
<script>
function rteCmd(c){document.execCommand(c,false,null);document.getElementById('notif-contenu').focus()}
function prepNotif(){var c=document.getElementById('notif-contenu').innerHTML.trim();if(!c||c==='<br>'){alert('Veuillez saisir un message.');return false}document.getElementById('notif-contenu-hidden').value=c;return true}
</script>
@endif
@endsection
