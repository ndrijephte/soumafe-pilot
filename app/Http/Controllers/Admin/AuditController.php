<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AuditLog, User};
use App\Services\{ClasseurXlsx as X, JournalActivite as J};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;

/** Journal d'audit : consultation filtrée et export Excel des mêmes entrées. */
class AuditController extends Controller
{
    /** Au-delà, l'export garde les entrées les plus récentes et le signale en tête du fichier. */
    private const MAX_EXPORT = 20000;

    public function index(Request $r)
    {
        abort_unless($r->user()->estAdmin(), 403);
        if (!Schema::hasTable('audit_logs')) {
            return view('admin.audit', ['logs' => new LengthAwarePaginator([], 0, 50), 'actions' => [], 'personnes' => collect(), 'domaines' => []]);
        }
        $logs = $this->requete($r)->paginate(50)->appends($r->query());
        $actions = AuditLog::select('action')->distinct()->pluck('action')->mapWithKeys(fn($a) => [$a => J::libelleAction($a)])->sort()->all();
        $personnes = User::whereIn('id', AuditLog::whereNotNull('user_id')->distinct()->pluck('user_id'))
            ->get()->mapWithKeys(fn($u) => [$u->id => $u->nomComplet()])->sort();
        $domaines = collect(J::DOMAINES)->map(fn($d) => $d['libelle'])->all();
        return view('admin.audit', compact('logs', 'actions', 'personnes', 'domaines'));
    }

    /** Export Excel : les filtres de l'écran s'appliquent, sans pagination. */
    public function exporter(Request $r)
    {
        abort_unless($r->user()->estAdmin(), 403);
        abort_unless(Schema::hasTable('audit_logs'), 404);
        $total = $this->requete($r)->count();
        $logs = $this->requete($r)->limit(self::MAX_EXPORT)->get();

        $c = new X();
        $f = $c->feuille("Journal d'audit")->largeurs([12, 10, 26, 20, 20, 26, 44, 80, 16]);
        $f->ligne(["JOURNAL D'AUDIT"], X::TITRE)->fusionner(0, 8);
        $f->ligne([$this->criteres($r)], X::SOUS_TITRE)->fusionner(0, 8);
        $f->ligne(['Édité le ' . now()->format('d/m/Y H:i') . ' par ' . $r->user()->nomComplet() . '   ·   ' . number_format($logs->count(), 0, ',', ' ') . ' entrée(s)'
            . ($total > $logs->count() ? ', les plus récentes sur ' . number_format($total, 0, ',', ' ') . ' : filtrez par période pour obtenir les autres' : '')])->fusionner(0, 8);
        $f->ligne(['Date', 'Heure', 'Personne', 'Domaine', 'Objet', 'Action', 'Sur quoi', 'Détail', 'Adresse IP'], X::ENTETE)->figer(4);
        foreach ($logs as $l) {
            [$cible, $detail] = J::cibleDetail($l);
            $f->ligne([
                ['v' => $l->created_at?->format('d/m/Y'), 's' => X::CENTRE], ['v' => $l->created_at?->format('H:i:s'), 's' => X::CENTRE],
                $l->user_name ?: 'Système', J::DOMAINES[J::domaine((string) $l->module)]['libelle'], J::libelleModule((string) $l->module), J::libelleAction((string) $l->action),
                $cible, mb_substr(str_replace(' ; ', "\n", $detail), 0, 32000), ['v' => $l->ip_address, 's' => X::CENTRE],
            ], X::CELLULE);
        }
        if ($logs->isEmpty()) $f->ligne(['Aucune entrée ne correspond à ces critères.'])->fusionner(0, 8);
        else $f->filtrer('A4:I' . ($f->numero() - 1));

        AuditLog::log('export_audit', 'parametres', "Journal d'audit", $this->criteres($r) . ' · ' . $logs->count() . ' entrée(s)');
        return $c->telecharger('JOURNAL_AUDIT_' . now()->format('Ymd_Hi') . '.xlsx');
    }

    private function requete(Request $r): Builder
    {
        $query = AuditLog::query()->orderByDesc('created_at')->orderByDesc('id');
        // Les connexions noient le reste : masquées sauf demande (domaine « Connexions » ou case cochée)
        if ($r->filled('domaine')) $query->whereIn('module', J::modulesDuDomaine($r->domaine) ?: [$r->domaine]);
        elseif (!$r->boolean('connexions')) $query->whereNotIn('action', ['connexion', 'deconnexion']);
        if ($r->filled('action')) $query->where('action', $r->action);
        if ($r->filled('user_id')) $r->user_id === 'systeme' ? $query->whereNull('user_id') : $query->where('user_id', $r->user_id);
        if ($r->filled('q')) $query->where(fn($q) => $q->where('cible', 'like', '%' . $r->q . '%')->orWhere('details', 'like', '%' . $r->q . '%'));
        if ($r->filled('date_debut')) $query->whereDate('created_at', '>=', $r->date_debut);
        if ($r->filled('date_fin'))   $query->whereDate('created_at', '<=', $r->date_fin);
        return $query;
    }

    /** Filtres appliqués, en clair. */
    private function criteres(Request $r): string
    {
        $jour = fn($d) => \Carbon\Carbon::parse($d)->format('d/m/Y');
        return collect([
            $r->filled('date_debut') ? 'Du ' . $jour($r->date_debut) : null,
            $r->filled('date_fin') ? 'Au ' . $jour($r->date_fin) : null,
            $r->filled('domaine') ? 'Domaine : ' . (J::DOMAINES[$r->domaine]['libelle'] ?? $r->domaine) : null,
            $r->filled('user_id') ? 'Personne : ' . ($r->user_id === 'systeme' ? 'Système / anonyme' : (User::find($r->user_id)?->nomComplet() ?? '—')) : null,
            $r->filled('action') ? 'Action : ' . J::libelleAction($r->action) : null,
            $r->filled('q') ? "Recherche : « {$r->q} »" : null,
        ])->filter()->join(' · ') ?: 'Toutes les entrées';
    }
}
