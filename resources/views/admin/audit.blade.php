@extends('layouts.app')
@section('sousTitre', 'Journal d\'audit')
@section('titre', 'Journal d\'audit')
@push('styles')
<style>
.audit-filtres{display:grid;grid-template-columns:repeat(3,minmax(0,1fr)) minmax(0,1.4fr) 140px 140px;gap:10px 12px;align-items:end;margin-bottom:10px;padding:14px;background:var(--carte);border:1px solid var(--bord);border-radius:12px}
.audit-filtres label{display:block;font-size:11px;font-weight:600;color:var(--gris);text-transform:uppercase;margin-bottom:3px}
.audit-filtres select,.audit-filtres input[type=date],.audit-filtres input[type=search]{width:100%;box-sizing:border-box;padding:7px 10px;border:1px solid var(--bord);border-radius:8px;font-size:13px;min-width:0;background:#fff}
.audit-filtres select:focus,.audit-filtres input:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px rgba(46,116,181,.12)}
.audit-bas{grid-column:1/-1;display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.audit-bas .cnx{display:flex;align-items:center;gap:6px;font-size:12.5px;color:var(--texte);text-transform:none;font-weight:400;margin:0;cursor:pointer}
.audit-bas .cnx input{margin:0}
.audit-bas .btn{background:var(--accent);color:#fff;border:none;padding:7px 16px;border-radius:8px;font-size:13px;cursor:pointer;text-decoration:none;white-space:nowrap}
.audit-bas .btn.sec{background:#fff;color:var(--accent);border:1px solid var(--accent)}
.audit-bas .exp{display:inline-flex;align-items:center;gap:6px}
.audit-bas .compte{margin-left:auto;font-size:12px;color:var(--gris)}
.audit-tbl{width:100%;border-collapse:collapse;font-size:13px}
.audit-tbl th{text-align:left;color:var(--gris);font-weight:600;padding:8px 10px;border-bottom:1px solid var(--bord);font-size:11px;text-transform:uppercase;white-space:nowrap}
.audit-tbl td{padding:8px 10px;border-bottom:1px solid var(--bord);vertical-align:top}
.audit-tbl tr:hover td{background:#f8fafc}
.audit-tbl .quand{white-space:nowrap;font-size:12px;color:var(--gris)}
.audit-tbl .quand b{display:block;color:var(--texte);font-weight:600}
.audit-tbl .qui{white-space:nowrap}
.audit-tbl .qui.sys{color:var(--gris);font-style:italic}
.act{display:inline-flex;align-items:center;gap:6px;white-space:nowrap;font-size:12.5px}
.act i{width:7px;height:7px;border-radius:50%;background:#94a3b8;flex:none}
.act.ajout i{background:#16a34a}.act.modif i{background:#2563eb}.act.retrait i{background:#dc2626}.act.alerte i{background:#d97706}
.audit-tbl .objet small{display:block;font-size:11px;color:var(--gris);text-transform:uppercase;letter-spacing:.02em}
.audit-tbl .detail{max-width:420px;font-size:12.5px;color:#475569;word-break:break-word}
.audit-tbl .detail ul{margin:0;padding-left:16px}
.audit-tbl .detail li{margin:1px 0}
.audit-tbl .detail details summary{cursor:pointer;list-style:none}
.audit-tbl .detail details summary u{color:var(--accent);font-size:12px;text-decoration:none;white-space:nowrap}
.audit-tbl .detail details[open] summary .court{display:none}
.audit-tbl .detail details summary u::after{content:"Tout afficher"}.audit-tbl .detail details[open] summary u::after{content:"Réduire"}
.audit-tbl .detail details summary::-webkit-details-marker{display:none}
.audit-tbl .detail .pre{white-space:pre-line}
.audit-tbl .col-ip{font-size:11px;color:var(--gris);white-space:nowrap}
.audit-pag{display:flex;justify-content:center;gap:4px;margin-top:16px}
.audit-vide{text-align:center;padding:40px;color:var(--gris);font-size:14px}
@media(max-width:1100px){.audit-filtres{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:700px){
    .audit-filtres{grid-template-columns:repeat(2,minmax(0,1fr))}
    .audit-tbl .col-ip{display:none}
    .audit-tbl td,.audit-tbl th{padding:6px;font-size:12px}
    .audit-tbl .detail{max-width:200px}
}
</style>
@endpush
@section('contenu')
@php
    $J = \App\Services\JournalActivite::class;
    // Famille d'action : un point de couleur discret, le libellé porte le sens
    $famille = fn(string $a) => match (true) {
        in_array($a, ['suppression', 'annulation', 'desactivation', 'suppression_cr', 'suppression_user_story', 'retrait_collaborateur', 'retrait_equipe_sprint', 'exclusion_sprint'], true) => 'retrait',
        in_array($a, ['echec_connexion', 'invalidation', 'levee', 'corriger_pointage', 'marquer_absent', 'motif_retard', 'cloture_oubli_depart', 'rectification_ouverte'], true) => 'alerte',
        str_starts_with($a, 'creation') || in_array($a, ['ajout_collaborateur', 'reactivation', 'validation', 'realisation', 'jointure', 'renouvellement'], true) => 'ajout',
        str_starts_with($a, 'modification') || in_array($a, ['changement_statut', 'attribution', 'statut_user_story', 'avancement_user_story', 'mot_de_passe', 'delegation_parc'], true) => 'modif',
        default => '',
    };
    $filtre = request()->hasAny(['domaine', 'action', 'user_id', 'q', 'date_debut', 'date_fin', 'connexions']);
@endphp

<form method="GET" action="{{ route('admin.audit.index') }}" class="audit-filtres">
    <div>
        <label for="f-domaine">Domaine</label>
        <select name="domaine" id="f-domaine">
            <option value="">Tous</option>
            @foreach($domaines as $cle => $lib)
            <option value="{{ $cle }}" @selected(request('domaine') === $cle)>{{ $lib }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="f-user">Personne</label>
        <select name="user_id" id="f-user">
            <option value="">Toutes</option>
            @foreach($personnes as $id => $nom)
            <option value="{{ $id }}" @selected((string) request('user_id') === (string) $id)>{{ $nom }}</option>
            @endforeach
            <option value="systeme" @selected(request('user_id') === 'systeme')>Système / anonyme</option>
        </select>
    </div>
    <div>
        <label for="f-action">Action</label>
        <select name="action" id="f-action">
            <option value="">Toutes</option>
            @foreach($actions as $code => $lib)
            <option value="{{ $code }}" @selected(request('action') === $code)>{{ $lib }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="f-q">Rechercher</label>
        <input type="search" name="q" id="f-q" value="{{ request('q') }}" placeholder="Immatriculation, chauffeur, motif, montant…">
    </div>
    <div>
        <label for="f-du">Du</label>
        <input type="date" name="date_debut" id="f-du" value="{{ request('date_debut') }}">
    </div>
    <div>
        <label for="f-au">Au</label>
        <input type="date" name="date_fin" id="f-au" value="{{ request('date_fin') }}">
    </div>
    <div class="audit-bas">
        <button type="submit" class="btn">Filtrer</button>
        @if($filtre)<a href="{{ route('admin.audit.index') }}" class="btn sec">Effacer</a>@endif
        <label class="cnx"><input type="checkbox" name="connexions" value="1" @checked(request()->boolean('connexions')) onchange="this.form.submit()"> Afficher aussi les connexions et déconnexions</label>
        <span class="compte">{{ number_format($logs->total(), 0, ',', ' ') }} entrée(s)</span>
        @if($logs->total())<a href="{{ route('admin.audit.export', request()->except('page')) }}" class="btn sec exp" title="Exporter les {{ number_format($logs->total(), 0, ',', ' ') }} entrées affichées, avec les filtres appliqués (.xlsx)"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg> Exporter</a>@endif
    </div>
</form>

@if($logs->isEmpty())
<div class="audit-vide">Aucune entrée ne correspond à ces critères.</div>
@else
<div style="overflow-x:auto">
<table class="audit-tbl">
    <thead>
        <tr>
            <th>Quand</th>
            <th>Qui</th>
            <th>Action</th>
            <th>Sur quoi</th>
            <th>Détail</th>
            <th class="col-ip">Adresse IP</th>
        </tr>
    </thead>
    <tbody>
        @foreach($logs as $log)
        @php
            [$cible, $d] = $J::cibleDetail($log);
            // Une modification « A : x → y ; B : … » se lit mieux en liste
            $parts = str_contains($d, ' → ') && str_contains($d, ' ; ') ? array_map('trim', explode(' ; ', $d)) : null;
            $long = !$parts && mb_strlen($d) > 180;
        @endphp
        <tr>
            <td class="quand"><b>{{ $log->created_at?->format('d/m/Y') }}</b>{{ $log->created_at?->format('H:i:s') }}</td>
            <td class="qui {{ $log->user_id ? '' : 'sys' }}">{{ $log->user_name ?: 'Système' }}</td>
            <td><span class="act {{ $famille($log->action) }}"><i></i>{{ $J::libelleAction($log->action) }}</span></td>
            <td class="objet"><small>{{ $J::libelleModule($log->module) }}</small>{{ $cible !== '' ? $cible : '—' }}</td>
            <td class="detail">
                @if($d === '')
                    <span style="color:var(--gris)">—</span>
                @elseif($parts)
                    <ul>@foreach($parts as $p)<li>{{ $p }}</li>@endforeach</ul>
                @elseif($long)
                    <details><summary><span class="pre court">{{ mb_strimwidth($d, 0, 180, '…') }}</span> <u></u></summary><div class="pre">{{ $d }}</div></details>
                @else
                    <span class="pre">{{ $d }}</span>
                @endif
            </td>
            <td class="col-ip">{{ $log->ip_address }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
</div>

<div class="audit-pag">{{ $logs->links() }}</div>
@endif
@endsection
