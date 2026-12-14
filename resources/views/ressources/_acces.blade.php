{{--
    Choix « Qui peut voir ? » réservé au pilote.
    $modes : options proposées (herite / tous / restreint) ; $rolesAcces, $personnesAcces : cases à cocher (hors pilotes).
    Facultatif : $modeAcces, $rolesCoches, $personnesCochees (choix actuels), $equipeAcces (raccourci « Équipe du sprint »), $noteHerite.
--}}
@php $modes ??= \App\Models\RessourceDocumentaire::MODES; $titreAcces ??= 'Qui peut voir ce document ?'; $modeAcces ??= array_key_first($modes); $rolesCoches ??= []; $personnesCochees ??= []; $equipeAcces ??= []; @endphp
<div class="rs-acces">
    <div class="fm-lab" style="margin-top:0">{{ $titreAcces }}</div>
    <div class="rs-acces-choix" role="radiogroup">
        @foreach($modes as $val => $lib)
        <label><input type="radio" name="acces" value="{{ $val }}" @checked($val === $modeAcces) onchange="rsAcces(this.form)">@if($val === 'restreint') {!! $icVerrou !!}@endif {{ $lib }}</label>
        @endforeach
    </div>
    @if(isset($modes['herite']))<p class="note rs-note-herite" @if($modeAcces !== 'herite') hidden @endif>{{ $noteHerite ?? "Le document suit la règle de sa catégorie, réglée dans « Droits d'accès »." }}</p>@endif
    <div class="rs-qui" @if($modeAcces !== 'restreint') hidden @endif>
        <div class="sous">Rôles autorisés</div>
        <div class="rs-coches">
            @foreach($rolesAcces as $ro)<label><input type="checkbox" name="acces_roles[]" value="{{ $ro->code }}" @checked(in_array($ro->code, $rolesCoches, true))><span>{{ $ro->libelle }}</span></label>@endforeach
        </div>
        <div class="sous">Personnes autorisées @if($equipeAcces)<button type="button" class="rs-equipe" data-sans-icone data-ids="{{ implode(',', $equipeAcces) }}" onclick="rsEquipe(this)">Cocher l'équipe du sprint</button>@endif</div>
        <div class="rs-coches personnes">
            @foreach($personnesAcces as $pe)<label><input type="checkbox" name="acces_users[]" value="{{ $pe->id }}" @checked(in_array((int) $pe->id, $personnesCochees, true))><span>{{ $pe->nomComplet() }}</span></label>@endforeach
        </div>
        <p class="note">Les pilotes (administration, direction, chargé des opérations) et {{ $auteurAcces ?? 'le déposant' }} le voient toujours.</p>
    </div>
</div>
