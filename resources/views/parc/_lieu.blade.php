{{--
    Bloc « Où ? » d'une panne, d'une maintenance ou d'une pénalité.
    @include('parc._lieu', ['mode' => 'declaration'|'confirmation', 'requis' => bool, 'aide' => ?string])
    - Déclaration : la commune (et un repère) quand le chauffeur ne sait pas où il est précisément, ou sa position GPS.
    - Confirmation : sur le terrain, le gestionnaire place le point exact (sa position ou un clic sur la carte) et confirme.
    Rempli et vidé par window.Lieu (parc/_lieu_js).
--}}
@php
    $mode ??= 'declaration';
    $requis ??= false;
    $peutAjouter = !auth()->user()->aRole('direction');
@endphp
<div class="lieu" data-lieu="{{ $mode }}">
    <div class="dlg-section">{{ $mode === 'confirmation' ? 'Lieu — confirmation sur le terrain' : 'Où ?' }}</div>
    <input type="hidden" name="loc[etape]" value="{{ $mode }}">
    <input type="hidden" name="loc[lat]" data-l="lat">
    <input type="hidden" name="loc[lng]" data-l="lng">
    <input type="hidden" name="loc[precision]" data-l="precision">
    <input type="hidden" name="loc[source]" data-l="source" value="commune">
    @if($mode === 'confirmation')
    <p class="lieu-declare" data-l="declare" hidden></p>
    @endif
    <div class="form-row">
        <div><label>Commune @if($requis)<span class="req">*</span>@endif</label>
            <select name="loc[commune]" data-l="commune" @if($requis) required @endif
                @if($peutAjouter) data-modalite="commune" data-modalite-url="{{ route('parc.communes.store') }}" data-modalite-nom="une commune" @endif>
                <option value="">— Commune —</option>
                @foreach($communes as $c)<option value="{{ $c->nom }}">{{ $c->nom }}</option>@endforeach
            </select>
        </div>
        <div><label>Repère <span class="lieu-fac">(facultatif)</span></label><input type="text" name="loc[repere]" data-l="repere" maxlength="255" placeholder="Carrefour, station, rue, bâtiment…"></div>
    </div>
    @if($mode === 'confirmation')
    <div class="lieu-carte garder-couleurs" data-l="carte"></div>
    @endif
    <div class="lieu-gps">
        <button type="button" class="btn sm sec" onclick="Lieu.gps(this)">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>
            {{ $mode === 'confirmation' ? 'Ma position actuelle' : 'Utiliser ma position' }}
        </button>
        <span class="lieu-etat" data-l="etat"></span>
        <button type="button" class="lieu-retirer" data-l="retirer" onclick="Lieu.retirerPoint(this)" hidden>Retirer le point</button>
    </div>
    @if($mode === 'confirmation')
    <label class="lieu-confirmer"><input type="checkbox" name="loc[confirmer]" value="1" data-l="confirmer"> Je confirme cet emplacement (constaté sur place)</label>
    @endif
</div>
