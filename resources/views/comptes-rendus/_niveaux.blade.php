{{-- Rapport de review : les deux niveaux de rédaction (1. évaluation rapide, qui fait foi ; 2. mise en forme, facultative) --}}
@php $evPubliee = \App\Services\EvaluationReview::publiee($cr); @endphp
@once
<style>
.nv{display:inline-flex;align-items:center;gap:0;font-size:12.5px;background:#fff;border:1px solid var(--bord,#e2e8f0);border-radius:10px;padding:4px}
.nv a{display:inline-flex;align-items:center;gap:7px;padding:6px 11px;border-radius:7px;color:#64748b;text-decoration:none;font-weight:600;white-space:nowrap}
.nv a:hover{background:#f5f9fe;color:#1f4e79}
.nv a b{display:inline-flex;align-items:center;justify-content:center;width:19px;height:19px;border-radius:50%;border:1.5px solid #cbd5e1;font-size:11px;font-weight:600}
.nv a.cours{background:#e6f0fa;color:#1f4e79}
.nv a.cours b{border-color:#2e74b5;background:#2e74b5;color:#fff}
.nv a.fait b{border-color:#16a34a;background:#16a34a;color:#fff}
.nv .nv-etat{font-weight:400;font-size:11.5px;color:#94a3b8}
.nv .nv-etat.ok{color:#15803d}
.nv .sep{width:18px;height:1.5px;background:#e2e8f0;margin:0 2px}
</style>
@endonce
<nav class="nv" aria-label="Niveaux de rédaction du rapport">
    <a href="{{ route('comptes-rendus.evaluation', $cr) }}" class="{{ $niveau === 1 ? 'cours' : ($evPubliee ? 'fait' : '') }}" @if($niveau === 1) aria-current="page" @endif>
        <b>{!! $evPubliee && $niveau !== 1 ? '&#10003;' : '1' !!}</b> Évaluation rapide <span class="nv-etat {{ $evPubliee ? 'ok' : '' }}">{{ $evPubliee ? 'publiée' : 'à publier' }}</span></a>
    <span class="sep"></span>
    <a href="{{ route('comptes-rendus.edit', $cr) }}" class="{{ $niveau === 2 ? 'cours' : '' }}" @if($niveau === 2) aria-current="page" @endif>
        <b>2</b> Mise en forme <span class="nv-etat">facultative</span></a>
</nav>
