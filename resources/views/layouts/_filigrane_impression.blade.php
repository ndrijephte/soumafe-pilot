{{--
    Filigrane des versions imprimables (comptes rendus, reporting) : la marque SOUMAFÊ au centre de chaque page,
    au premier plan et très légère. En position fixe, le navigateur la répète sur chaque page imprimée
    et la garde au centre de l'aperçu à l'écran. À inclure juste avant </body>.
--}}
@php $filigraneImp = \App\Services\Filigrane::dataUri(); @endphp
@if($filigraneImp)
<div class="filigrane-imp" aria-hidden="true"><img src="{{ $filigraneImp }}" alt=""></div>
<style>
.filigrane-imp{position:fixed;inset:0;display:flex;align-items:center;justify-content:center;pointer-events:none;z-index:900}
.filigrane-imp img{width:min(46vw,340px);height:auto;-webkit-print-color-adjust:exact;print-color-adjust:exact}
@media print{.filigrane-imp img{width:10.5cm}}
</style>
@endif
