<?php
namespace App\Http\Controllers;

use App\Models\{AuditLog, Echeance, EcheanceSuivi, Projet, User};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EcheanceController extends Controller
{
    public function index(Request $r)
    {
        $u = $r->user();
        $base = fn() => Echeance::with(['responsable', 'createur', 'demandeur', 'projet', 'cloturePar'])->visiblesPar($u);
        $mien = $r->get('vue') === 'miennes';
        $ouvertes = $base()->ouvertes()->when($mien, fn($q) => $q->where('responsable_id', $u->id))
            ->withCount(['suivis as nb_commentaires' => fn($q) => $q->where('type', 'commentaire')])->get()
            ->sortBy(fn($e) => [$e->cible()->toDateString(), ['critique' => 0, 'important' => 1, 'normal' => 2][$e->niveau] ?? 3]);
        // Période du bilan : toujours une date de début et une date de fin (par défaut, les 3 derniers mois)
        $jour = fn($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? \Carbon\Carbon::parse($v) : null;
        $du = ($jour($r->get('du')) ?? now()->subMonths(3))->startOfDay();
        $au = ($jour($r->get('au')) ?? now())->endOfDay();
        if ($au->lt($du)) $au = $du->copy()->endOfDay();
        $closes = $base()->where('statut', '!=', 'ouverte')->when($mien, fn($q) => $q->where('responsable_id', $u->id))
            ->whereBetween('cloture_le', [$du, $au])->withCount(['suivis as nb_commentaires' => fn($q) => $q->where('type', 'commentaire')])
            ->orderByDesc('cloture_le')->get();
        $bilan = $this->bilan($closes, $base()->ouvertes()->when($mien, fn($q) => $q->where('responsable_id', $u->id))->whereDate('date_limite', '<', today())->get());
        $types = collect(Echeance::TYPES)->merge(Echeance::distinct()->pluck('type')->diff(array_keys(Echeance::TYPES))->mapWithKeys(fn($t) => [$t => $t]));
        return view('echeances.index', [
            'ouvertes' => $ouvertes, 'closes' => $closes, 'mien' => $mien, 'types' => $types, 'sources' => Echeance::sources(), 'du' => $du->toDateString(), 'au' => $au->toDateString(), 'bilan' => $bilan,
            'utilisateurs' => User::where('actif', true)->orderBy('name')->get(),
            'projets' => Projet::where('statut', '!=', 'termine')->orderBy('libelle')->get(['id', 'libelle']),
        ]);
    }

    /**
     * Bilan de la période : tenue des échéances clôturées (dans les temps, après la date, abandonnées), écart moyen à la date limite,
     * reports, et échéances encore ouvertes déjà dépassées ; le tout par responsable et par type.
     */
    private function bilan($closes, $depassees): array
    {
        $calcul = function ($lot, $dep) {
            $faites = $lot->where('statut', 'faite');
            $tenues = $faites->filter(fn($e) => $e->tenue())->count();
            $ecarts = $faites->filter(fn($e) => $e->cloture_le)->map(fn($e) => (int) $e->cloture_le->copy()->startOfDay()->diffInDays($e->date_limite, false));
            return [
                'total' => $lot->count(), 'faites' => $faites->count(), 'tenues' => $tenues, 'apres' => $faites->count() - $tenues,
                'abandonnees' => $lot->where('statut', 'abandonnee')->count(),
                'taux' => $faites->count() ? (int) round($tenues / $faites->count() * 100) : null,
                'ecart' => $ecarts->count() ? round($ecarts->avg(), 1) : null,
                'reportees' => $lot->filter(fn($e) => count($e->reports ?? []))->count(),
                'reports' => $lot->sum(fn($e) => count($e->reports ?? [])),
                'depassees' => $dep->count(),
            ];
        };
        $grouper = function (callable $cle, callable $nom) use ($closes, $depassees, $calcul) {
            return $closes->concat($depassees)->groupBy($cle)->map(fn($lot, $k) => ['nom' => $nom($lot->first())]
                + $calcul($closes->filter(fn($e) => $cle($e) == $k), $depassees->filter(fn($e) => $cle($e) == $k)))
                ->sortByDesc(fn($l) => [$l['depassees'], $l['total']])->values();
        };
        return [
            'global' => $calcul($closes, $depassees),
            'responsables' => $grouper(fn($e) => $e->responsable_id, fn($e) => $e->responsable?->nomComplet() ?? '—'),
            'types' => $grouper(fn($e) => $e->type, fn($e) => $e->libelleType()),
        ];
    }

    /** Fiche d'une échéance (fenêtre) : tous ses éléments et son fil de suivi. */
    public function fiche(Request $r, Echeance $echeance)
    {
        abort_unless(Echeance::visiblesPar($r->user())->whereKey($echeance->id)->exists(), 403);
        $echeance->load(['responsable', 'createur', 'projet', 'cloturePar', 'suivis.user']);
        return view('echeances._fiche', ['e' => $echeance, 'u' => $r->user()]);
    }

    public function commenter(Request $r, Echeance $echeance)
    {
        abort_unless($echeance->peutCommenter($r->user()), 403);
        $d = $r->validate(['texte' => 'required|string|min:2|max:2000']);
        $echeance->tracer('commentaire', trim($d['texte']), $r->user());
        // Le responsable, le créateur et, si le responsable écrit, les pilotes qui suivent l'échéance
        $qui = collect([$echeance->responsable, $echeance->createur]);
        Echeance::notifier($qui->reject(fn($x) => $x?->id === $r->user()->id),
            $r->user()->nomComplet() . " sur « {$echeance->titre} » : " . \Illuminate\Support\Str::limit(trim($d['texte']), 160), false, null, $echeance->lien());
        return redirect()->to(route('echeances.index', array_filter(['ouvrir' => $echeance->id, 'tab' => $echeance->estOuverte() ? null : 'closes'])) . '#suivi');
    }

    private function regles(): array
    {
        return [
            'titre' => 'required|string|min:3|max:200',
            'type' => 'required|string|max:60',
            'niveau' => ['required', Rule::in(array_keys(Echeance::NIVEAUX))],
            'details' => 'nullable|string|max:3000',
            'responsable_id' => ['required', Rule::exists('users', 'id')->where('actif', true)],
            'projet_id' => 'nullable|exists:projets,id',
            'demandeur_id' => ['nullable', Rule::exists('users', 'id')],
            'commanditaire' => 'nullable|string|max:150',
            'source' => 'nullable|required_if:type,urgence|string|max:80',
            'date_limite' => 'required|date',
            'heure_limite' => 'nullable|date_format:H:i',
            'date_interne' => 'nullable|date|before_or_equal:date_limite',
        ];
    }

    public function store(Request $r)
    {
        abort_unless($r->user()->estPilote(), 403);
        $d = $r->validate(array_merge($this->regles(), ['date_limite' => 'required|date|after_or_equal:today']), $this->messages() + ['source.required_if' => 'Indiquez d’où vient l’urgence.', 'date_interne.before_or_equal' => 'L’échéance interne doit précéder la date limite.', 'date_limite.after_or_equal' => 'La date limite est déjà passée.']);
        $e = Echeance::create($this->demande($d) + ['cree_par' => $r->user()->id, 'statut' => 'ouverte']);
        $e->tracer('creation', null, $r->user());
        $this->annoncer($e, $r->user());
        // Le collègue qui a demandé l'action (si quelqu'un d'autre l'a consignée) sait qu'elle est prise en charge
        if ($e->demandeur && !in_array($e->demandeur_id, [$r->user()->id, $e->responsable_id]))
            Echeance::notifier([$e->demandeur], "Votre demande « {$e->titre} » est consignée par " . $r->user()->nomComplet() . ' : confiée à ' . $e->responsable->nomComplet() . ', à rendre le ' . $e->dateTexte() . '.', false, null, $e->lien());
        AuditLog::log('creation', 'echeance', $e->titre, $e->libelleType() . ' — demandée par ' . ($e->demandePar() ?? '—') . ', confiée à ' . $e->responsable->nomComplet() . ', à rendre le ' . $e->dateTexte());
        return redirect()->route('echeances.index')->with('succes', 'Échéance enregistrée : les rappels partiront automatiquement.');
    }

    /** Urgence en un clic, depuis n'importe quel écran : les pilotes sont prévenus tout de suite. */
    public function urgence(Request $r)
    {
        $d = $r->validate([
            'titre' => 'required|string|min:3|max:200', 'details' => 'nullable|string|max:3000',
            'responsable_id' => ['required', Rule::exists('users', 'id')->where('actif', true)],
            'date_limite' => 'required|date|after_or_equal:today', 'heure_limite' => 'nullable|date_format:H:i',
            'source' => 'required|string|max:80', 'commanditaire' => 'nullable|string|max:150',
        ], ['date_limite.after_or_equal' => 'La date limite est déjà passée.', 'source.required' => 'Indiquez d’où vient l’urgence.']);
        $e = Echeance::create($d + ['type' => 'urgence', 'niveau' => 'critique', 'cree_par' => $r->user()->id, 'statut' => 'ouverte']);
        $origine = implode(' — ', array_filter([$e->libelleSource(), $e->commanditaire]));
        $msg = 'Urgence signalée par ' . $r->user()->nomComplet() . " : « {$e->titre} » (source : {$origine}), à traiter par " . $e->responsable->nomComplet() . ' avant le ' . $e->dateTexte() . '.';
        $e->tracer('urgence', $e->details, $r->user());
        Echeance::notifier(Echeance::pilotes(true)->push($e->responsable)->reject(fn($x) => $x->id === $r->user()->id), $msg, true, 'URGENT - ' . $e->titre, $e->lien());
        AuditLog::log('creation', 'echeance', $e->titre, 'Urgence signalée (source : ' . $origine . ') — à traiter par ' . $e->responsable->nomComplet() . ' avant le ' . $e->dateTexte());
        return redirect()->route('echeances.index')->with('succes', 'Urgence signalée : les pilotes et le responsable sont prévenus.');
    }

    public function update(Request $r, Echeance $echeance)
    {
        abort_unless($echeance->peutModifier($r->user()) && $echeance->estOuverte(), 403);
        // La date limite ne se change pas ici : elle se reporte, avec un motif
        $regles = $this->regles();
        unset($regles['date_limite']);
        $regles['date_interne'] = 'nullable|date|before_or_equal:' . $echeance->date_limite->toDateString();
        $d = $r->validate($regles, $this->messages() + ['source.required_if' => 'Indiquez d’où vient l’urgence.', 'date_interne.before_or_equal' => 'L’échéance interne doit précéder la date limite.']);
        $ancienResp = $echeance->responsable_id;
        // « 10:00 » saisi et « 10:00:00 » enregistré : même heure, pas de modification
        if (!empty($d['heure_limite']) && substr((string) $echeance->heure_limite, 0, 5) === $d['heure_limite']) $d['heure_limite'] = $echeance->heure_limite;
        $echeance->update($this->demande($d));
        if ((int) $ancienResp !== (int) $echeance->responsable_id) $this->annoncer($echeance->fresh('responsable'), $r->user());
        $changes = $this->changements($echeance);
        if ($changes) $echeance->tracer('modification', $changes, $r->user());
        AuditLog::log('modification', 'echeance', $echeance->titre, $changes ?: 'Fiche mise à jour');
        return redirect()->route('echeances.index')->with('succes', 'Échéance mise à jour.');
    }

    public function reporter(Request $r, Echeance $echeance)
    {
        abort_unless($echeance->peutModifier($r->user()) && $echeance->estOuverte(), 403);
        $d = $r->validate([
            'date_limite' => 'required|date|after_or_equal:today|different:ancienne', 'heure_limite' => 'nullable|date_format:H:i',
            'motif' => 'required|string|min:5|max:500', 'ancienne' => 'nullable',
        ], ['date_limite.different' => 'Choisissez une nouvelle date.', 'date_limite.after_or_equal' => 'La nouvelle date est déjà passée.']);
        $avant = $echeance->dateTexte();
        $reports = $echeance->reports ?? [];
        $reports[] = ['de' => $echeance->date_limite->toDateString(), 'a' => $d['date_limite'], 'motif' => $d['motif'], 'par' => $r->user()->nomComplet(), 'le' => now()->toDateTimeString()];
        $echeance->update(['date_limite' => $d['date_limite'], 'heure_limite' => $d['heure_limite'] ?? $echeance->heure_limite, 'reports' => $reports,
            'date_interne' => $echeance->date_interne && $echeance->date_interne->toDateString() > $d['date_limite'] ? null : $echeance->date_interne]);
        $msg = "Échéance reportée : « {$echeance->titre} », du {$avant} au " . $echeance->dateTexte() . ' — ' . $d['motif'];
        $echeance->tracer('report', "Du {$avant} au " . $echeance->dateTexte() . ' — ' . $d['motif'], $r->user());
        Echeance::notifier(collect([$echeance->responsable, $echeance->createur, $echeance->demandeur])->reject(fn($x) => $x?->id === $r->user()->id), $msg, false, null, $echeance->lien());
        AuditLog::log('modification', 'echeance', $echeance->titre, "Date limite reportée : {$avant} → " . $echeance->dateTexte() . ' — motif : ' . $d['motif']);
        return redirect()->route('echeances.index')->with('succes', 'Date limite reportée.');
    }

    public function cloturer(Request $r, Echeance $echeance)
    {
        $d = $r->validate(['statut' => 'required|in:faite,abandonnee', 'motif' => 'required_if:statut,abandonnee|nullable|string|max:500'],
            ['motif.required_if' => "Indiquez pourquoi l'action est abandonnée."]);
        abort_unless($echeance->estOuverte() && ($d['statut'] === 'faite' ? $echeance->peutTerminer($r->user()) : $echeance->peutModifier($r->user())), 403);
        $echeance->update(['statut' => $d['statut'], 'motif_cloture' => $d['motif'] ?? null, 'cloture_le' => now(), 'cloture_par' => $r->user()->id]);
        $quoi = $d['statut'] === 'faite' ? 'faite' : 'abandonnée';
        $msg = "« {$echeance->titre} » marquée {$quoi} par " . $r->user()->nomComplet() . (!empty($d['motif']) ? ' — ' . $d['motif'] : '') . '.';
        $echeance->tracer($d['statut'], $d['motif'] ?? null, $r->user());
        Echeance::notifier(collect([$echeance->responsable, $echeance->createur, $echeance->demandeur])->reject(fn($x) => $x?->id === $r->user()->id), $msg, false, null, $echeance->lien());
        AuditLog::log($d['statut'] === 'faite' ? 'validation' : 'annulation', 'echeance', $echeance->titre, ucfirst($quoi) . (!empty($d['motif']) ? ' — ' . $d['motif'] : ''));
        return redirect()->route('echeances.index')->with('succes', $d['statut'] === 'faite' ? 'Bien joué : échéance tenue.' : 'Échéance abandonnée.');
    }

    public function rouvrir(Request $r, Echeance $echeance)
    {
        abort_unless($echeance->peutModifier($r->user()) && !$echeance->estOuverte(), 403);
        $echeance->update(['statut' => 'ouverte', 'motif_cloture' => null, 'cloture_le' => null, 'cloture_par' => null]);
        $echeance->tracer('reouverture', null, $r->user());
        AuditLog::log('modification', 'echeance', $echeance->titre, 'Rouverte');
        return redirect()->route('echeances.index')->with('succes', 'Échéance rouverte.');
    }

    public function destroy(Request $r, Echeance $echeance)
    {
        abort_unless($r->user()->estAdmin(), 403);
        AuditLog::log('suppression', 'echeance', $echeance->titre, 'Date limite ' . $echeance->dateTexte());
        $echeance->delete();
        return redirect()->route('echeances.index')->with('succes', 'Échéance supprimée.');
    }

    /** Demandeur : un collègue (demandeur_id) ou une personne externe (commanditaire), jamais les deux. */
    private function demande(array $d): array
    {
        if (!empty($d['demandeur_id'])) $d['commanditaire'] = null;
        return $d;
    }

    private function messages(): array
    {
        return ['commanditaire.required_without' => 'Indiquez qui a demandé cette action.'];
    }

    private function annoncer(Echeance $e, User $par): void
    {
        if ((int) $e->responsable_id === (int) $par->id) return;
        $demande = $e->demandePar() && $e->demandePar() !== $par->nomComplet() ? ' à la demande de ' . $e->demandePar() : '';
        Echeance::notifier([$e->responsable], $par->nomComplet() . " vous confie « {$e->titre} »{$demande} : à rendre le " . $e->dateTexte() . '.', true, $e->titre, $e->lien());
    }

    /** Changements lisibles d'une modification, pour le fil de suivi. */
    private function changements(Echeance $e): string
    {
        $libelles = ['titre' => 'Action', 'type' => 'Type', 'niveau' => 'Niveau', 'demandeur_id' => 'Demandée par', 'responsable_id' => 'Confiée à', 'heure_limite' => 'Heure',
            'date_interne' => 'Échéance interne', 'source' => 'Source', 'commanditaire' => 'Demandeur externe', 'projet_id' => 'Projet', 'details' => 'Détails'];
        $val = function (string $champ, $v) {
            if ($v === null || $v === '') return '—';
            return match ($champ) {
                'responsable_id', 'demandeur_id' => User::find($v)?->nomComplet() ?? '—',
                'projet_id' => Projet::find($v)?->libelle ?? '—',
                'niveau' => Echeance::NIVEAUX[$v] ?? $v,
                'type' => Echeance::TYPES[$v] ?? $v,
                'source' => Echeance::SOURCES[$v] ?? $v,
                'date_interne' => \Carbon\Carbon::parse($v)->format('d/m/Y'),
                'heure_limite' => substr((string) $v, 0, 5),
                default => \Illuminate\Support\Str::limit((string) $v, 80),
            };
        };
        $lignes = [];
        foreach ($libelles as $champ => $lib) {
            if (!$e->wasChanged($champ)) continue;
            $lignes[] = $champ === 'details' ? 'Détails mis à jour' : $lib . ' : ' . $val($champ, $e->getPrevious()[$champ] ?? null) . ' → ' . $val($champ, $e->$champ);
        }
        return implode("\n", $lignes);
    }
}
