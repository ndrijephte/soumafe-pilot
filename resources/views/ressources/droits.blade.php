@extends('layouts.app')
@section('sousTitre', 'Ressources documentaires')
@section('titre', "Droits d'accès aux ressources")
@push('styles')
@include('admin._ui')
@include('ressources._acces_styles')
<style>
.dr-grille{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:16px;align-items:start}
@media(max-width:1100px){.dr-grille{grid-template-columns:1fr}}
.dr-bloc h3{font-size:14px;color:var(--bleu);margin:10px 0 2px}
.dr-bloc .aide{font-size:12px;color:var(--gris);margin:0 0 8px;line-height:1.45}
.dr-bloc .ad-table td{vertical-align:middle}
.dr-bloc select{padding:5px 8px;border:1px solid var(--bord);border-radius:8px;font-size:12.5px;background:#fff;font-family:inherit}
.dr-sous{font-size:11px;font-weight:600;color:var(--gris);text-transform:uppercase;letter-spacing:.03em;margin:14px 0 2px}
.dr-bloc .inter{display:inline-block;vertical-align:middle}
.dr-toujours{font-size:12px;color:var(--gris)}
.dr-qui{font-size:12.5px;color:#334155}
.dr-qui.ouvert{color:var(--gris)}
.dr-nb{font-size:12px;color:var(--gris);white-space:nowrap}
.dr-pied{display:flex;justify-content:flex-end;margin-top:12px}
.dr-groupe td{padding-top:14px !important;font-size:11px;font-weight:600;color:var(--gris);text-transform:uppercase;letter-spacing:.03em;border-bottom:1px solid var(--bord)}
.dr-groupe td span{text-transform:none;letter-spacing:0;font-weight:400;margin-left:6px}
.dr-retour{font-size:12.5px;color:var(--accent);text-decoration:none;font-weight:600}
.dr-retour:hover{text-decoration:underline}
</style>
@endpush
@section('contenu')
@php
$ic = fn(string $d, int $s = 16) => '<svg viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$d.'</svg>';
$icVerrou = $ic('<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>', 14);
$icEdit = $ic('<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/>');
$pilotes = \App\Http\Controllers\RessourceController::ROLES_PILOTES;
@endphp

<h2>Droits d'accès aux ressources</h2>
<div class="crumb"><a class="dr-retour" href="{{ route('ressources.index') }}">← Ressources documentaires</a> · Qui accède au module et qui voit chaque catégorie de documents</div>

@if(session('succes'))<div class="ad-alerte ok">{{ session('succes') }}</div>@endif
@if(session('erreur'))<div class="ad-alerte ko">{{ session('erreur') }}</div>@endif
@if($errors->any())<div class="ad-alerte ko">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

<div class="dr-grille">
    {{-- 1. Accès au module --}}
    <form class="ad-panneau dr-bloc" method="POST" action="{{ route('ressources.droits.module') }}">
        @csrf @method('PUT')
        <h3>1. Accès au module</h3>
        <p class="aide">Sans accès, le menu « Ressources » est masqué et aucun document n'est consultable. Les pilotes y ont toujours accès.</p>
        <div class="dr-sous">Par rôle</div>
        <table class="ad-table">
            <tbody>
            @foreach($roles as $ro)
            <tr>
                <td>{{ $ro->libelle }}</td>
                <td style="text-align:right">
                    @if(in_array($ro->code, $pilotes, true))<span class="dr-toujours">Toujours (pilote)</span>
                    @else<label class="inter" title="Accès au module"><input type="checkbox" name="roles[]" value="{{ $ro->code }}" @checked($ro->acces_ressources ?? true)><i></i></label>@endif
                </td>
            </tr>
            @endforeach
            </tbody>
        </table>
        <div class="dr-sous">Exceptions par personne</div>
        <table class="ad-table">
            <tbody>
            @foreach($personnes as $pe)
            @php $pil = in_array($pe->role, $pilotes, true); $duRole = \App\Models\Role::accesRessources($pe->role); @endphp
            <tr>
                <td>{{ $pe->nomComplet() }}<div style="font-size:11px;color:var(--gris)">{{ \App\Models\User::libelleRole($pe->role) }}</div></td>
                <td style="text-align:right">
                    @if($pil)<span class="dr-toujours">Toujours (pilote)</span>
                    @else
                    <select name="personnes[{{ $pe->id }}]" aria-label="Accès de {{ $pe->nomComplet() }}">
                        <option value="role" @selected($pe->acces_ressources === null)>Selon le rôle ({{ $duRole ? 'oui' : 'non' }})</option>
                        <option value="oui" @selected($pe->acces_ressources === true)>Autorisé</option>
                        <option value="non" @selected($pe->acces_ressources === false)>Refusé</option>
                    </select>
                    @endif
                </td>
            </tr>
            @endforeach
            </tbody>
        </table>
        <div class="dr-pied"><button class="btn-p">Enregistrer l'accès</button></div>
    </form>

    {{-- 2. Visibilité par catégorie --}}
    <div class="ad-panneau dr-bloc">
        <h3>2. Visibilité par catégorie</h3>
        <p class="aide">Chaque document, déposé ou produit dans la solution, suit la règle de sa catégorie. Pour un cas particulier, changez le verrou du document dans la liste (case à cocher, puis {!! $icVerrou !!}).
            @if($verrouilles) <b>{{ $verrouilles }}</b> document(s) ont aujourd'hui un verrou propre.@endif</p>
        <table class="ad-table">
            <thead><tr><th>Catégorie</th><th>Qui la voit</th><th>Documents</th><th class="act"></th></tr></thead>
            <tbody>
            <tr class="dr-groupe"><td colspan="4">Documents déposés</td></tr>
            @forelse($categories as $c)
            <tr>
                <td>{{ $c->libelle }}</td>
                <td><span class="dr-qui {{ $c->estRestreinte() ? '' : 'ouvert' }}">@if($c->estRestreinte()){!! $icVerrou !!} @endif{{ $c->libelleAcces() }}</span></td>
                <td class="dr-nb">{{ $nbParCategorie[$c->libelle] ?? 0 }}</td>
                <td class="act"><button type="button" class="ib" data-sans-icone title="Changer qui voit cette catégorie" aria-label="Changer la visibilité de {{ $c->libelle }}"
                    data-cat="{{ json_encode(['url' => route('ressources.droits.categorie', $c), 'libelle' => $c->libelle, 'roles' => $c->acces_roles ?? [], 'users' => $c->acces_users ?? []]) }}"
                    onclick="drCategorie(JSON.parse(this.dataset.cat))">{!! $icEdit !!}</button></td>
            </tr>
            @empty
            <tr><td colspan="4"><div class="ad-vide">Aucune catégorie : elles se créent au dépôt d'un document ou dans Administration › Listes.</div></td></tr>
            @endforelse
            <tr class="dr-groupe"><td colspan="4">Productions internes <span>comptes rendus validés, aussi verrouillés dans le module Comptes rendus</span></td></tr>
            @foreach($productions as $c)
            <tr>
                <td>{{ $c->libelle }}</td>
                <td><span class="dr-qui {{ $c->estRestreinte() ? '' : 'ouvert' }}">@if($c->estRestreinte()){!! $icVerrou !!} @endif{{ $c->libelleAcces() }}</span></td>
                <td class="dr-nb">{{ $nbParCategorie[$c->libelle] ?? 0 }}</td>
                <td class="act"><button type="button" class="ib" data-sans-icone title="Changer qui voit cette catégorie" aria-label="Changer la visibilité de {{ $c->libelle }}"
                    data-cat="{{ json_encode(['url' => route('ressources.droits.production', $c), 'libelle' => $c->libelle, 'roles' => $c->acces_roles ?? [], 'users' => $c->acces_users ?? []]) }}"
                    onclick="drCategorie(JSON.parse(this.dataset.cat))">{!! $icEdit !!}</button></td>
            </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<dialog id="dlg-cat" class="fm-dlg">
    <div class="fm-tete"><span class="fm-ic">{!! $ic('<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>', 18) !!}</span>
        <div><h3 id="dr-cat-titre">Visibilité de la catégorie</h3><p>S'applique à tous ses documents, sauf ceux qui ont un verrou propre.</p></div>
    </div>
    <form method="POST" id="dr-cat-form">
        @csrf @method('PUT')
        @include('ressources._acces', ['modes' => ['tous' => 'Tous les collaborateurs', 'restreint' => 'Accès restreint'], 'titreAcces' => 'Qui peut voir les documents de cette catégorie ?'])
        <div class="fm-pied">
            <button type="button" class="btn-s" data-sans-icone onclick="this.closest('dialog').close()">Annuler</button>
            <button class="btn-p">Enregistrer</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
<script>
function rsAcces(f) {
    f.querySelector('.rs-qui').hidden = !f.querySelector('input[name=acces][value=restreint]').checked;
}
function drCategorie(c) {
    var f = document.getElementById('dr-cat-form'), roles = (c.roles || []).map(String), users = (c.users || []).map(String);
    f.action = c.url;
    document.getElementById('dr-cat-titre').textContent = 'Visibilité : ' + c.libelle;
    f.querySelector('input[name=acces][value=' + (roles.length || users.length ? 'restreint' : 'tous') + ']').checked = true;
    f.querySelectorAll('input[name="acces_roles[]"]').forEach(function (x) { x.checked = roles.indexOf(x.value) >= 0; });
    f.querySelectorAll('input[name="acces_users[]"]').forEach(function (x) { x.checked = users.indexOf(x.value) >= 0; });
    rsAcces(f);
    document.getElementById('dlg-cat').showModal();
}
</script>
@endpush
