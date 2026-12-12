{{--
    Choix « Qui peut voir ? » réservé au pilote.
    $modes : options proposées (herite / tous / restreint) ; $rolesAcces, $personnesAcces : cases à cocher (hors pilotes).
--}}
@php $modes ??= \App\Models\RessourceDocumentaire::MODES; $titreAcces ??= 'Qui peut voir ce document ?'; @endphp
<div class="rs-acces">
    <div class="fm-lab" style="margin-top:0">{{ $titreAcces }}</div>
    <div class="rs-acces-choix" role="radiogroup">
        @foreach($modes as $val => $lib)
        <label><input type="radio" name="acces" value="{{ $val }}" @checked($loop->first) onchange="rsAcces(this.form)">@if($val === 'restreint') {!! $icVerrou !!}@endif {{ $lib }}</label>
        @endforeach
    </div>
    @if(isset($modes['herite']))<p class="note rs-note-herite">Le document suit la règle de sa catégorie, réglée dans « Droits d'accès ».</p>@endif
    <div class="rs-qui" hidden>
        <div class="sous">Rôles autorisés</div>
        <div class="rs-coches">
            @foreach($rolesAcces as $ro)<label><input type="checkbox" name="acces_roles[]" value="{{ $ro->code }}"><span>{{ $ro->libelle }}</span></label>@endforeach
        </div>
        <div class="sous">Personnes autorisées</div>
        <div class="rs-coches personnes">
            @foreach($personnesAcces as $pe)<label><input type="checkbox" name="acces_users[]" value="{{ $pe->id }}"><span>{{ $pe->nomComplet() }}</span></label>@endforeach
        </div>
        <p class="note">Les pilotes (administration, direction, chargé des opérations) et le déposant le voient toujours.</p>
    </div>
</div>
