<?php
namespace App\Services;

use App\Models\{Objectif, Tache};
use Illuminate\Support\Facades\Schema;

/**
 * Avancement des objectifs, calculé à partir de ce qui existe déjà dans la solution.
 * Ordre de priorité de la mesure :
 *   1. indicateurs (résultats clés) pondérés ;
 *   2. tâches liées explicitement à l'objectif ;
 *   3. sous-objectifs (cascade), moyenne pondérée ;
 *   4. tâches du projet rattaché, sur la période de l'objectif (toutes pour un objectif « projet »,
 *      celles du collaborateur pour un objectif individuel) ;
 *   5. sinon, saisie manuelle.
 * Les tâches reportées ne comptent pas.
 */
final class AvancementObjectifs
{
    public const LIBELLES = [
        'kr' => 'Indicateurs',
        'taches' => 'Tâches liées',
        'cascade' => 'Sous-objectifs',
        'projet' => 'Tâches du projet',
        'manuel' => 'Saisie manuelle',
    ];

    /** @return array{source:string, valeur:?int, faites:int, total:int} */
    public static function mesure(Objectif $o): array
    {
        if (Schema::hasTable('resultats_cles') && $o->resultats->isNotEmpty()) {
            return ['source' => 'kr', 'valeur' => $o->recalculerDepuisKR(), 'faites' => $o->resultats->where('valide', true)->count(), 'total' => $o->resultats->count()];
        }
        if (Schema::hasTable('objectif_tache')) {
            $liees = $o->tachesLiees->where('statut', '!=', 'reporte');
            if ($liees->isNotEmpty()) return self::ratio('taches', $liees->where('statut', 'termine')->count(), $liees->count());
        }
        if (Schema::hasColumn('objectifs', 'parent_id') && $o->enfants->isNotEmpty()) {
            $poids = $o->enfants->sum(fn($e) => max(1, (int) $e->ponderation));
            $valeur = (int) round($o->enfants->sum(fn($e) => (int) $e->avancement * max(1, (int) $e->ponderation)) / $poids);
            return ['source' => 'cascade', 'valeur' => $valeur, 'faites' => $o->enfants->where('avancement', '>=', 100)->count(), 'total' => $o->enfants->count()];
        }
        if ($o->projet_id && $o->date_debut && $o->date_echeance) {
            $q = self::tachesProjet($o);
            $total = (clone $q)->count();
            if ($total > 0) return self::ratio('projet', (clone $q)->where('statut', 'termine')->count(), $total);
        }
        return ['source' => 'manuel', 'valeur' => null, 'faites' => 0, 'total' => 0];
    }

    /** Tâches du projet dont l'échéance (à défaut le début) tombe dans la période de l'objectif. */
    public static function tachesProjet(Objectif $o)
    {
        $q = Tache::where('projet_id', $o->projet_id)->where('statut', '!=', 'reporte')
            ->whereRaw('COALESCE(echeance, date_debut) BETWEEN ? AND ?', [$o->date_debut->toDateString(), $o->date_echeance->toDateString()]);
        if (($o->type ?? 'individuel') !== 'projet') $q->where('user_id', $o->user_id);
        return $q;
    }

    private static function ratio(string $source, int $faites, int $total): array
    {
        return ['source' => $source, 'valeur' => (int) round($faites / $total * 100), 'faites' => $faites, 'total' => $total];
    }

    /** Enregistre l'avancement calculé (historique, évaluation), puis remonte à l'objectif parent. */
    public static function actualiser(Objectif $o, int $profondeur = 0): void
    {
        $m = self::mesure($o);
        $change = $m['valeur'] !== null && (int) $o->avancement !== $m['valeur'];
        if ($change) {
            $o->update(['avancement' => $m['valeur']]);
            $o->snapshotHistorique($m['source']);
        }
        // Une évaluation déjà tranchée (par le pilote) n'est revue que si l'avancement bouge
        if (Schema::hasColumn('objectifs', 'evaluation') && ($change || in_array($o->evaluation, [null, 'en_cours'], true) || $m['source'] === 'kr')) {
            $eval = $o->evaluerAuto();
            if ($o->evaluation !== $eval) $o->update(['evaluation' => $eval]);
        }
        if ($o->parent_id && $profondeur < 5 && ($parent = Objectif::find($o->parent_id))) self::actualiser($parent, $profondeur + 1);
    }

    /** Une tâche a changé (statut, projet, dates, responsable) : les objectifs qui la comptent suivent. */
    public static function apresTache(Tache $t): void
    {
        try {
            $ids = Schema::hasTable('objectif_tache')
                ? \DB::table('objectif_tache')->where('tache_id', $t->id)->pluck('objectif_id')->all() : [];
            $projets = array_filter(array_unique([$t->projet_id, $t->getOriginal('projet_id')]));
            if ($projets) {
                $ids = array_merge($ids, Objectif::whereIn('projet_id', $projets)
                    ->whereNotNull('date_debut')->whereNotNull('date_echeance')
                    ->where('date_echeance', '>=', now()->subYear())->pluck('id')->all());
            }
            foreach (Objectif::whereIn('id', array_unique($ids))->get() as $o) self::actualiser($o);
        } catch (\Throwable $e) {
            report($e); // le suivi des objectifs ne doit jamais bloquer l'enregistrement d'une tâche
        }
    }
}
