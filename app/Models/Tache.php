<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne};
use Illuminate\Database\Eloquent\SoftDeletes;

class Tache extends Model
{
    use SoftDeletes, Concerns\JournaliseActivite;

    public function journalModule(): string { return 'taches'; }
    public function journalCible(): string { return "#{$this->id} " . $this->intitule . ($this->projet_id ? ' (' . (Projet::whereKey($this->projet_id)->value('code') ?? '') . ')' : ''); }
    public function journalChamps(): array { return ['statut', 'user_id', 'echeance', 'date_debut', 'intitule']; }
    public function journalStatut(string $s): string { return (new self(['statut' => $s]))->labelStatut(); }
    protected $table = 'taches';
    /** Longueur maximale de l'intitulé (colonne). */
    public const MAX_INTITULE = 1000;
    protected $fillable = ['user_id', 'type', 'intitule', 'projet_id', 'sprint_id', 'ajoutee_en_cours_le', 'activite',
        'priorite', 'date_debut', 'echeance', 'date_fin_reelle', 'points', 'statut',
        'qualification', 'effort_volontaire', 'justification_requise', 'user_story_id', 'teste'];
    protected $casts = ['date_debut' => 'date', 'echeance' => 'date', 'date_fin_reelle' => 'date', 'teste' => 'boolean', 'ajoutee_en_cours_le' => 'datetime'];

    /** Qualification posée à la clôture (ClotureService, SprintController::cloturer). */
    public const QUALIFICATIONS = [
        'a_temps' => 'Réalisée à temps', 'anticipee' => 'Réalisée en avance', 'en_retard' => 'Réalisée en retard',
        'non_termine_sprint' => 'Non terminée au sprint', 'non_planifiee' => 'Non planifiée',
    ];

    /** Libellé d'une qualification ; un texte libre est rendu tel quel. */
    public static function libelleQualification(?string $v): string
    {
        return self::QUALIFICATIONS[$v ?? ''] ?? (string) $v;
    }

    /** Module Scrum : l'avancement des tâches fait progresser la user story (backlog + sprint). */
    /** Sprints qui avaient déjà des tâches au début de l'opération en cours (requête, commande) : id => bool. */
    private static array $planifies = [];

    /**
     * Tâche qui entre dans un sprint en cours dont la planification existait déjà au début de l'opération :
     * c'est un ajout en cours de sprint (un premier import du planning, même après le démarrage, n'en est pas un).
     */
    private static function marquerAjout(Tache $t): void
    {
        if (!$t->sprint_id || $t->ajoutee_en_cours_le) return;
        $sprint = Sprint::find($t->sprint_id, ['id', 'statut']);
        if (!$sprint || $sprint->statut !== 'en_cours') return;
        self::$planifies[$sprint->id] ??= Tache::where('sprint_id', $sprint->id)->exists();
        if (self::$planifies[$sprint->id]) $t->ajoutee_en_cours_le = now();
    }

    /** Ajout en cours de sprint : date, pour l'identifier dans les écrans. */
    public function estAjoutEnCours(): bool { return $this->ajoutee_en_cours_le !== null; }

    protected static function booted(): void
    {
        static::creating(fn(Tache $t) => self::marquerAjout($t));
        static::updating(function (Tache $t) { if ($t->isDirty('sprint_id')) self::marquerAjout($t); });
        // Hiérarchie dynamique : la user story (et donc son epic et son module) suit ses tâches
        static::saved(function (Tache $t) {
            if ($t->wasRecentlyCreated || $t->wasChanged(['statut', 'user_story_id', 'sprint_id'])) {
                \App\Services\AvancementScrum::synchroniser($t->user_story_id);
                if ($t->wasChanged('user_story_id')) \App\Services\AvancementScrum::synchroniser($t->getOriginal('user_story_id'), true);
            }
            // Story points répartis sur les tâches : toute tâche ajoutée, déplacée, redimensionnée ou reportée recompose le partage
            if ($t->sprint_id && ($t->wasRecentlyCreated || $t->wasChanged(['user_story_id', 'sprint_id', 'date_debut', 'echeance', 'statut', 'points']))) {
                \App\Services\RepartitionPoints::story($t->user_story_id);
                if ($t->wasChanged('user_story_id')) \App\Services\RepartitionPoints::story($t->getOriginal('user_story_id'));
            }
            // Objectifs : l'avancement suit les tâches liées et celles du projet
            if ($t->wasRecentlyCreated || $t->wasChanged(['statut', 'projet_id', 'user_id', 'date_debut', 'echeance'])) {
                \App\Services\AvancementObjectifs::apresTache($t);
            }
        });
        static::deleted(function (Tache $t) {
            \App\Services\AvancementObjectifs::apresTache($t);
            \App\Services\AvancementScrum::synchroniser($t->user_story_id, true);
            \App\Services\RepartitionPoints::story($t->user_story_id);
        });
        static::restored(function (Tache $t) {
            \App\Services\AvancementScrum::synchroniser($t->user_story_id);
            \App\Services\RepartitionPoints::story($t->user_story_id);
        });
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function projet(): BelongsTo { return $this->belongsTo(Projet::class); }
    public function sprint(): BelongsTo { return $this->belongsTo(Sprint::class); }
    public function userStory(): BelongsTo { return $this->belongsTo(UserStory::class); }
    public function blocages(): HasMany { return $this->hasMany(Blocage::class); }
    public function commentaires(): HasMany { return $this->hasMany(Commentaire::class); }
    public function arbitrage(): HasOne { return $this->hasOne(ArbitrageT3::class); }

    public function scopeDuJour($q, $date = null) { return $q->whereDate('date_debut', $date ?? today()); }
    /**
     * Tâches en retard : non terminées, échéance dépassée. Une tâche d'un sprint clôturé n'est plus en retard :
     * sa qualité est figée à la clôture (« non terminée au sprint ») et ne pèse pas sur les périodes suivantes.
     */
    /**
     * Tâche archivée : rattachée à un sprint clôturé (sa qualité est figée au sprint), ou tâche hors sprint
     * terminée avant le début de la période d'exercice en cours (05 → 04). Consultable sur demande uniquement.
     */
    public function scopeArchivees($q)
    {
        $debut = \App\Services\PeriodeExercice::debut(today());
        return $q->where(fn ($w) => $w->whereHas('sprint', fn ($s) => $s->where('statut', 'termine'))
            ->orWhere(fn ($h) => $h->whereNull('sprint_id')->where('statut', 'termine')->whereDate('date_fin_reelle', '<', $debut)));
    }

    public function scopeNonArchivees($q)
    {
        $debut = \App\Services\PeriodeExercice::debut(today());
        return $q->whereDoesntHave('sprint', fn ($s) => $s->where('statut', 'termine'))
            ->where(fn ($w) => $w->whereNotNull('sprint_id')
                ->orWhere('statut', '!=', 'termine')
                ->orWhereNull('date_fin_reelle')
                ->orWhereDate('date_fin_reelle', '>=', $debut));
    }

    public function scopeEnRetard($q)
    {
        return $q->whereNull('date_fin_reelle')->whereNotIn('statut', ['termine', 'reporte'])
            ->whereNotNull('echeance')->whereDate('echeance', '<', today())
            ->where(fn($w) => $w->whereNull('sprint_id')->orWhereHas('sprint', fn($s) => $s->where('statut', '!=', 'termine')));
    }

    /** Même règle pour une tâche chargée. */
    public function estEnRetard(): bool
    {
        if (in_array($this->statut, ['termine', 'reporte'], true) || $this->date_fin_reelle || !$this->echeance) return false;
        if ($this->sprint_id && $this->sprint?->statut === 'termine') return false;
        return $this->echeance->lt(today());
    }

    /** Tâche restée non terminée dans un sprint clôturé. */
    public function nonTermineeSprintClos(): bool
    {
        return $this->statut !== 'termine' && $this->sprint_id && $this->sprint?->statut === 'termine';
    }

    /** Nombre de jours travaillés (selon les horaires en vigueur) entre deux dates incluses. */
    public static function joursOuvres($debut, $fin): int
    {
        if (!$debut || !$fin) return 0;
        $d = \Carbon\Carbon::parse($debut)->startOfDay(); $f = \Carbon\Carbon::parse($fin)->startOfDay();
        if ($f->lt($d)) return 0;
        $n = 0;
        for ($j = $d->copy(); $j->lte($f); $j->addDay()) if (\App\Services\CalendrierTravail::estJourTravaille($j)) $n++;
        return $n;
    }

    /** Durée planifiée en jours ouvrés (début → échéance). */
    public function dureeJours(): int { return self::joursOuvres($this->date_debut, $this->echeance); }

    /**
     * Code Scrum affiché dans le Sprint Planning, la Review et le Daily, à partir du statut réel :
     * D Démarré (en cours, 1er jour) · E En cours · T Terminé · TT Terminé testé · ER En retard (n jours).
     * @return array{code: string, libelle: string, classe: string}
     */
    public function codeScrum(): array
    {
        if ($this->statut === 'termine') {
            return $this->teste ? ['code' => 'TT', 'libelle' => 'Terminé testé', 'classe' => 'sc-tt'] : ['code' => 'T', 'libelle' => 'Terminé', 'classe' => 'sc-t'];
        }
        if ($this->nonTermineeSprintClos()) {
            return ['code' => 'NT', 'libelle' => 'Non terminé (sprint clos)', 'classe' => 'sc-autre'];
        }
        if ($this->estEnRetard()) {
            $j = self::joursOuvres($this->echeance->copy()->addDay(), today());
            return ['code' => 'ER', 'libelle' => "En retard de {$j} jour(s)", 'classe' => 'sc-er'];
        }
        return match ($this->statut) {
            'en_cours' => ($this->date_debut && $this->date_debut->isToday())
                ? ['code' => 'D', 'libelle' => 'Démarré', 'classe' => 'sc-d']
                : ['code' => 'E', 'libelle' => 'En cours', 'classe' => 'sc-e'],
            'bloque'  => ['code' => '—', 'libelle' => 'Bloqué', 'classe' => 'sc-bloque'],
            'reporte' => ['code' => '—', 'libelle' => 'Reporté', 'classe' => 'sc-autre'],
            default   => ['code' => '—', 'libelle' => 'Non démarré', 'classe' => 'sc-autre'],
        };
    }

    /** Niveaux du voyant d'urgence, du plus urgent au moins urgent. */
    public const URGENCES = [
        'retard' => 'En retard', 'bloque' => 'Bloquée', 'proche' => '2 jours ou moins', 'semaine' => '3 à 5 jours',
        'ok' => 'Plus de 5 jours', 'aucune' => 'Sans échéance', 'fait' => 'Terminée', 'clos' => 'Sprint clos / reportée',
    ];

    /**
     * Urgence de la tâche pour le voyant (délais en jours ouvrés, comme le code Scrum ER).
     * @return array{niveau: string, libelle: string, court: string}
     */
    public function urgence(): array
    {
        if ($this->statut === 'termine') {
            $fin = $this->date_fin_reelle?->format('d/m/Y');
            return ['niveau' => 'fait', 'libelle' => $fin ? "Terminée le {$fin}" : 'Terminée', 'court' => 'Terminée'];
        }
        if ($this->nonTermineeSprintClos()) return ['niveau' => 'clos', 'libelle' => 'Non terminée (sprint clos)', 'court' => 'Sprint clos'];
        if ($this->statut === 'reporte') return ['niveau' => 'clos', 'libelle' => 'Reportée', 'court' => 'Reportée'];
        if ($this->estEnRetard()) {
            $j = self::joursOuvres($this->echeance->copy()->addDay(), today());
            return ['niveau' => 'retard', 'libelle' => "En retard de {$j} jour(s) ouvré(s)", 'court' => "{$j} j de retard"];
        }
        if ($this->statut === 'bloque') return ['niveau' => 'bloque', 'libelle' => 'Tâche bloquée', 'court' => 'Bloquée'];
        if (!$this->echeance) return ['niveau' => 'aucune', 'libelle' => 'Sans échéance', 'court' => 'Sans échéance'];
        if ($this->echeance->isToday()) return ['niveau' => 'proche', 'libelle' => "Échéance aujourd'hui", 'court' => "Aujourd'hui"];
        $j = self::joursOuvres(today()->addDay(), $this->echeance);
        return [
            'niveau' => $j <= 2 ? 'proche' : ($j <= 5 ? 'semaine' : 'ok'),
            'libelle' => "Échéance dans {$j} jour(s) ouvré(s)",
            'court' => "Dans {$j} j",
        ];
    }

    /** Libellé lisible du statut. */
    public function labelStatut(): string
    {
        return match ($this->statut) {
            'a_faire'    => 'À faire',
            'en_cours'   => 'En cours',
            'bloque'     => 'Bloqué',
            'termine'    => 'Terminé',
            'reporte'    => 'Reporté',
            default      => ucfirst(str_replace('_', ' ', $this->statut)),
        };
    }
}
