<?php
namespace App\Http\Controllers;

use App\Models\{Absence, ConfirmationTache, Evenement, JourFerie, JourSaisie, Objectif, Observation, Pointage, Projet, Sprint, Tache, User};
use App\Services\{CalendrierTravail, PeriodeExercice};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Reporting & indicateurs : une période Du / Au (par défaut l'exercice en cours), comme le tableau de bord,
 * les échéances et les objectifs. Les flux (créé, terminé, reçu, résolu…) suivent la période ;
 * la « situation à date » (retard ouvert, blocages, cumul) est annoncée comme telle.
 */
class ReportingController extends Controller
{
    public function index(Request $r)
    {
        abort_unless($r->user()->estPilote(), 403);
        [$debut, $fin] = $this->periodeDemandee($r);
        return view('reporting.index', $this->donnees($debut, $fin) + [
            'periodeSel' => $this->selecteur($debut, $fin, route('reporting.index')),
        ]);
    }

    /** Vue imprimable (PDF via navigateur) avec sections et colonnes au choix. */
    public function imprimer(Request $r)
    {
        abort_unless($r->user()->estPilote(), 403);
        [$debut, $fin] = $this->periodeDemandee($r);

        $sections = $r->get('sections', ['kpi', 'collaborateurs', 'projets', 'observations', 'absences', 'evenements']);
        if (is_string($sections)) $sections = explode(',', $sections);
        $colsCollab = $r->get('cols_collab', ['nom', 'pole', 'periode', 'retard', 'bloquees', 'taux', 'objectifs', 'assiduite', 'presence', 'observations']);
        if (is_string($colsCollab)) $colsCollab = explode(',', $colsCollab);

        return view('reporting.imprimer', $this->donnees($debut, $fin) + compact('sections', 'colsCollab'));
    }

    /**
     * Période demandée : du / au (AAAA-MM-JJ), sinon les anciens paramètres (periode, date_debut, date_fin),
     * sinon l'exercice en cours. Une fin antérieure au début est ramenée au début.
     */
    private function periodeDemandee(Request $r): array
    {
        $date = fn($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? Carbon::createFromFormat('Y-m-d', $v) : null;
        $du = $date($r->du) ?? $date($r->date_debut);
        $au = $date($r->au) ?? $date($r->date_fin);
        if (!$du || !$au) {
            [$du, $au] = match ($r->get('periode')) {
                'mois' => [today()->startOfMonth(), today()->endOfMonth()],
                'trimestre' => [today()->firstOfQuarter(), today()->lastOfQuarter()],
                'semaine' => [today()->startOfWeek(), today()->endOfWeek()],
                default => PeriodeExercice::bornes(today()),
            };
        }
        $du = $du->copy()->startOfDay();
        $au = $au->copy()->endOfDay();
        if ($au->lt($du)) $au = $du->copy()->endOfDay();
        return [$du, $au];
    }

    /** Données du sélecteur de période (même composant que le tableau de bord). */
    private function selecteur(Carbon $du, Carbon $au, string $action): array
    {
        $estExercice = $this->estExercice($du, $au);
        return [
            'du' => $du->toDateString(), 'au' => $au->toDateString(),
            'libelle' => $estExercice ? PeriodeExercice::nom($du) . ' (' . PeriodeExercice::libelle($du) . ')' : 'Du ' . $du->format('d/m/Y') . ' au ' . $au->format('d/m/Y'),
            'courante' => $estExercice && $du->isSameDay(PeriodeExercice::bornes(today())[0]),
            'exercices' => collect(range(0, 11))->map(fn($i) => PeriodeExercice::bornes(today()->copy()->subMonthsNoOverflow($i)))
                ->map(fn($b) => ['du' => $b[0]->toDateString(), 'au' => $b[1]->toDateString(), 'nom' => PeriodeExercice::nom($b[0])])->unique('du')->values(),
            'action' => $action,
        ];
    }

    private function estExercice(Carbon $du, Carbon $au): bool
    {
        [$d, $f] = PeriodeExercice::bornes($du);
        return $d->isSameDay($du) && $f->isSameDay($au);
    }

    /** Toutes les données du reporting sur [début, fin], communes à l'écran et à l'impression. */
    private function donnees(Carbon $debut, Carbon $fin): array
    {
        $exercice = $this->estExercice($debut, $fin);

        // ─── Tâches : flux de la période et situation à date ───
        $terminees = $creees = $enRetardClotures = $anticipees = $aTemps = $tauxGlobal = $bloquees = $enRetardOuvert = 0;
        if (Schema::hasTable('taches')) {
            $tachesPeriode = $this->tachesTermineesPeriode($debut, $fin, $exercice);
            $terminees = (clone $tachesPeriode)->count();
            $creees = Tache::whereBetween('created_at', [$debut, $fin])->count();
            if (Schema::hasColumn('taches', 'qualification')) {
                $enRetardClotures = (clone $tachesPeriode)->where('qualification', 'en_retard')->count();
                $anticipees = (clone $tachesPeriode)->where('qualification', 'anticipee')->count();
                $aTemps = (clone $tachesPeriode)->where('qualification', 'a_temps')->count();
            }
            $totalActives = Tache::whereIn('statut', ['a_faire', 'en_cours', 'bloque', 'termine'])->count();
            $tauxGlobal = $totalActives > 0 ? round(Tache::where('statut', 'termine')->count() / $totalActives * 100) : 0;
            $bloquees = Tache::where('statut', 'bloque')->count();
            $enRetardOuvert = Tache::enRetard()->count();
        }

        // ─── Équipe : tâches, objectifs, saisie, présence et observations, une ligne par collaborateur ───
        $joursOuvres = 0;
        for ($c = $debut->copy(), $e = $fin->copy()->min(today()); $c->lte($e); $c->addDay()) {
            if (CalendrierTravail::estJourTravaille($c)) $joursOuvres++;
        }
        $joursSpeciaux = Schema::hasTable('jours_ouvrables_speciaux') ? \App\Models\JourOuvrableSpecial::dansLaPeriode($debut, $fin) : collect();
        $ouvresPointage = 0;
        for ($c = $debut->copy(), $e = $fin->copy()->min(today()); $c->lte($e); $c->addDay()) {
            if (CalendrierTravail::estJourTravaille($c) || $joursSpeciaux->contains($c->toDateString())) $ouvresPointage++;
        }
        $avecObs = Schema::hasTable('observations');
        $pointages = Schema::hasTable('pointages') ? Pointage::whereBetween('date', [$debut, $fin])->get()->groupBy('user_id') : collect();

        $collaborateurs = User::where('actif', true)->whereNotIn('role', ['direction', 'invite'])
            ->with('pole')->orderBy('name')->get()
            ->map(function ($u) use ($debut, $fin, $exercice, $joursOuvres, $ouvresPointage, $pointages, $avecObs) {
                $total = Tache::where('user_id', $u->id)->count();
                $term = Tache::where('user_id', $u->id)->where('statut', 'termine')->count();
                $termPeriode = $this->tachesTermineesPeriode($debut, $fin, $exercice)->where('user_id', $u->id)->count();

                // Objectifs (individuels et projet) qui chevauchent la période
                $scoreObj = null; $nbObjAtteints = 0; $nbObjTotal = 0;
                if (Schema::hasTable('objectifs')) {
                    $objs = Objectif::with('resultats')->where('user_id', $u->id)->entre($debut, $fin)->get();
                    if ($objs->isNotEmpty()) {
                        $scoreObj = Objectif::scoreGroupe($objs);
                        $nbObjTotal = $objs->count();
                        $nbObjAtteints = $objs->where('evaluation', 'atteint')->count();
                    }
                }

                // Présence (pointage) sur la période
                $up = $pointages->get($u->id, collect());
                $presents = $up->where('statut', 'present')->count();
                $retards = $up->where('statut', 'retard')->count();
                $sortisTot = $up->where('statut', 'sorti_tot')->count();
                $venus = $presents + $retards + $sortisTot;

                $u->setAttribute('stats', [
                    'total' => $total, 'terminees' => $term, 'terminees_periode' => $termPeriode,
                    'en_retard' => Tache::where('user_id', $u->id)->enRetard()->count(),
                    'bloquees' => Tache::where('user_id', $u->id)->where('statut', 'bloque')->count(),
                    'taux' => $total > 0 ? round($term / $total * 100) : 0,
                    'score_objectifs' => $scoreObj, 'nb_obj_atteints' => $nbObjAtteints, 'nb_obj_total' => $nbObjTotal,
                    'productivite' => $joursOuvres > 0 ? round($termPeriode / $joursOuvres, 1) : 0,
                    'assiduite' => $this->assiduitePeriode($u->id, $debut, $fin),
                    'pointe' => $up->isNotEmpty(),
                    'presents' => $presents, 'retards' => $retards, 'sortis_tot' => $sortisTot,
                    'absents' => $up->where('statut', 'absent')->count(),
                    'taux_presence' => $ouvresPointage > 0 ? round($venus / $ouvresPointage * 100) : 0,
                    'taux_ponctualite' => $venus > 0 ? round($presents / $venus * 100) : 0,
                    'obs_recues' => $avecObs ? Observation::where('responsable_id', $u->id)->whereBetween('date_reception', [$debut->toDateString(), $fin->toDateString()])->count() : 0,
                    'obs_resolues' => $avecObs ? Observation::where('resolu_par', $u->id)->whereBetween('resolu_le', [$debut, $fin])->count() : 0,
                ]);
                return $u;
            });

        // ─── Projets, avec leur sprint en cours ───
        $sprints = Sprint::where('statut', 'en_cours')->with('projet')->get()->map(function ($s) {
            $total = Tache::where('sprint_id', $s->id)->count();
            $term = Tache::where('sprint_id', $s->id)->where('statut', 'termine')->count();
            $s->stats_total = $total;
            $s->stats_terminees = $term;
            $s->progression = $total > 0 ? round($term / $total * 100) : 0;
            $s->jours_restants = $s->date_fin ? (int) max(0, now()->diffInDays($s->date_fin, false)) : null;
            return $s;
        });
        $projets = Projet::where('statut', 'actif')
            ->where(fn($q) => $q->whereHas('taches')->orWhereIn('id', $sprints->pluck('projet_id')))
            ->withCount([
                'taches',
                'taches as terminees_count' => fn($q) => $q->where('statut', 'termine'),
                'taches as terminees_periode_count' => fn($q) => $q->where('statut', 'termine')->whereBetween('date_fin_reelle', [$debut, $fin]),
                'taches as en_retard_count' => fn($q) => $q->enRetard(),
                'taches as bloquees_count' => fn($q) => $q->where('statut', 'bloque'),
            ])->orderBy('libelle')->get()
            ->each(fn($p) => $p->setRelation('sprintsEnCours', $sprints->where('projet_id', $p->id)->values()));

        // ─── Observations : reçues sur la période, résolues sur la période, encore ouvertes ───
        $observations = collect(); $obsStats = ['recues' => 0, 'resolues' => 0, 'ouvertes' => 0, 'hors_delai' => 0, 'critiques' => 0];
        if ($avecObs) {
            $observations = Observation::with(['projet', 'responsable'])
                ->whereBetween('date_reception', [$debut->toDateString(), $fin->toDateString()])
                ->orderByDesc('date_reception')->orderByDesc('id')->get();
            $ouvertes = fn() => Observation::whereNotIn('statut', ['resolu', 'rejete']);
            $obsStats = [
                'recues' => $observations->count(),
                'resolues' => Observation::whereBetween('resolu_le', [$debut, $fin])->count(),
                'ouvertes' => $ouvertes()->count(),
                'hors_delai' => $ouvertes()->whereNotNull('date_livraison')->whereDate('date_livraison', '<', today())->count(),
                'critiques' => $observations->whereIn('priorite', ['critique', 'haute', 'Critique', 'Haute'])->count(),
            ];
        }

        // ─── Absences et événements de la période ───
        $absences = Schema::hasTable('absences')
            ? Absence::with(['user', 'declarant'])->whereDate('date_debut', '<=', $fin)->whereDate('date_fin', '>=', $debut)->orderByDesc('date_debut')->get()
            : collect();
        $evenements = Schema::hasTable('evenements')
            ? Evenement::with('user')->whereBetween('date', [$debut, $fin])->orderByDesc('date')->get()
            : collect();

        return compact('debut', 'fin', 'exercice',
            'terminees', 'creees', 'enRetardClotures', 'anticipees', 'aTemps', 'tauxGlobal', 'bloquees', 'enRetardOuvert',
            'collaborateurs', 'projets', 'sprints', 'observations', 'obsStats', 'absences', 'evenements');
    }

    /**
     * Tâches terminées imputées à la période. Pour une période d'exercice, une tâche de sprint compte
     * dans la période du sprint (arbitrée s'il est à cheval) ; les autres tâches selon leur date de fin.
     */
    private function tachesTermineesPeriode(Carbon $debut, Carbon $fin, bool $exercice)
    {
        $q = Tache::where('statut', 'termine');
        if (!$exercice) return $q->whereBetween('date_fin_reelle', [$debut, $fin]);
        $sprints = Sprint::whereDate('date_debut', '<=', $fin)->whereDate('date_fin', '>=', $debut)->get()
            ->filter(fn($s) => $s->periodeExercice()?->isSameDay($debut))->pluck('id');
        return $q->where(fn($w) => $w->where(fn($h) => $h->whereNull('sprint_id')->whereBetween('date_fin_reelle', [$debut, $fin]))
            ->orWhereIn('sprint_id', $sprints));
    }

    private function assiduitePeriode(int $userId, Carbon $debut, Carbon $fin): int
    {
        if (!Schema::hasTable('jours_saisie')) return 0;

        $samOuv = Schema::hasTable('jours_ouvrables_speciaux')
            ? \App\Models\JourOuvrableSpecial::dansLaPeriode($debut, $fin) : collect();

        $ouvres = 0; $saisis = 0;
        $c = $debut->copy();
        $endDate = $fin->copy()->min(today());
        while ($c->lte($endDate)) {
            if ((CalendrierTravail::estJourTravaille($c) || $samOuv->contains($c->toDateString())) && !JourFerie::whereDate('date', $c)->exists()) {
                $ouvres++;
                $ok = JourSaisie::where('user_id', $userId)->whereDate('date', $c)
                    ->whereIn('statut', ['saisi', 'justifie'])->exists();

                if (!$ok && Schema::hasTable('confirmation_taches')) {
                    $ok = ConfirmationTache::where('user_id', $userId)->whereDate('date', $c)->exists();
                }

                if (!$ok && Schema::hasTable('absences')) {
                    $ok = Absence::pourDate($userId, $c)->exists();
                }

                if ($ok) $saisis++;
            }
            $c->addDay();
        }
        return $ouvres > 0 ? round(($saisis / $ouvres) * 100) : 100;
    }
}
