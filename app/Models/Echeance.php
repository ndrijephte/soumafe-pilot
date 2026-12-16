<?php
namespace App\Models;

use App\Services\MailService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

/** Action à mener avant une date limite : soumission d'appel d'offres, proposition, urgence… */
class Echeance extends Model
{
    public const TYPES = [
        'appel_offres' => "Appel d'offres", 'proposition' => 'Proposition', 'urgence' => 'Urgence',
        'contrat' => 'Contrat', 'administratif' => 'Administratif', 'autre' => 'Autre',
    ];
    public const NIVEAUX = ['normal' => 'Normal', 'important' => 'Important', 'critique' => 'Critique'];
    /** Sources d'une urgence proposées par défaut ; une autre source peut être saisie librement. */
    public const SOURCES = [
        'client' => 'Client', 'direction' => 'Direction générale', 'administration' => 'Administration / organisme public',
        'partenaire' => 'Partenaire / fournisseur', 'equipe' => 'Équipe interne', 'incident' => 'Incident technique',
    ];

    protected $fillable = ['titre', 'type', 'niveau', 'details', 'responsable_id', 'projet_id', 'commanditaire', 'source', 'demandeur_id',
        'date_limite', 'heure_limite', 'date_interne', 'statut', 'motif_cloture', 'cloture_le', 'cloture_par',
        'reports', 'rappels', 'cree_par'];
    protected $casts = ['date_limite' => 'date', 'date_interne' => 'date', 'cloture_le' => 'datetime', 'reports' => 'array', 'rappels' => 'array'];

    public function responsable(): BelongsTo { return $this->belongsTo(User::class, 'responsable_id'); }
    public function createur(): BelongsTo { return $this->belongsTo(User::class, 'cree_par'); }
    public function demandeur(): BelongsTo { return $this->belongsTo(User::class, 'demandeur_id'); }

    /** Qui a demandé l'action : un collègue, sinon la personne externe saisie en clair. */
    public function demandePar(): ?string { return $this->demandeur?->nomComplet() ?? ($this->commanditaire ?: null); }
    public function projet(): BelongsTo { return $this->belongsTo(Projet::class); }
    public function cloturePar(): BelongsTo { return $this->belongsTo(User::class, 'cloture_par'); }
    public function suivis(): HasMany { return $this->hasMany(EcheanceSuivi::class)->orderBy('created_at')->orderBy('id'); }

    /** Ajoute une ligne au fil de suivi. */
    public function tracer(string $type, ?string $texte = null, ?User $par = null): EcheanceSuivi
    {
        return $this->suivis()->create(['type' => $type, 'texte' => $texte, 'user_id' => $par?->id ?? auth()->id()]);
    }

    public function lien(): string { return route('echeances.index', ['ouvrir' => $this->id]); }

    /** Faite au plus tard le jour de la date limite. */
    public function tenue(): bool
    {
        return $this->statut === 'faite' && $this->cloture_le && $this->cloture_le->toDateString() <= $this->date_limite->toDateString();
    }

    public function scopeOuvertes(Builder $q): Builder { return $q->where('statut', 'ouverte'); }

    /** Le pilote voit tout ; les autres, ce dont ils ont la charge ou qu'ils ont signalé. */
    public function scopeVisiblesPar(Builder $q, User $u): Builder
    {
        return $u->estPilote() ? $q : $q->where(fn($w) => $w->where('responsable_id', $u->id)->orWhere('cree_par', $u->id)->orWhere('demandeur_id', $u->id));
    }

    public function estOuverte(): bool { return $this->statut === 'ouverte'; }
    public function peutModifier(User $u): bool { return $u->estPilote() || (int) $this->cree_par === (int) $u->id; }
    public function peutTerminer(User $u): bool { return $this->peutModifier($u) || (int) $this->responsable_id === (int) $u->id; }
    public function peutCommenter(User $u): bool { return $this->peutTerminer($u) || (int) $this->demandeur_id === (int) $u->id; }

    /** Date à tenir : l'échéance interne s'il précède la date limite officielle. */
    public function cible(): Carbon
    {
        return $this->date_interne && $this->date_interne->lt($this->date_limite) ? $this->date_interne : $this->date_limite;
    }

    public function libelleType(): string { return self::TYPES[$this->type] ?? $this->type; }
    public function libelleSource(): ?string { return $this->source ? (self::SOURCES[$this->source] ?? $this->source) : null; }

    /** Sources proposées : celles par défaut puis celles déjà saisies. */
    public static function sources(): \Illuminate\Support\Collection
    {
        return collect(self::SOURCES)->merge(self::whereNotNull('source')->distinct()->pluck('source')->diff(array_keys(self::SOURCES))->mapWithKeys(fn($s) => [$s => $s]));
    }

    /** Jours calendaires restants (négatif : dépassée). */
    public function joursRestants(?Carbon $date = null): int { return (int) today()->diffInDays($date ?? $this->cible(), false); }

    /** Voyant : niveau (couleurs du voyant des tâches) et libellés. */
    public function etat(): array
    {
        if ($this->statut === 'faite') return ['niveau' => 'fait', 'court' => 'Faite', 'libelle' => 'Faite' . ($this->cloture_le ? ' le ' . $this->cloture_le->format('d/m/Y') : '')];
        if ($this->statut === 'abandonnee') return ['niveau' => 'clos', 'court' => 'Abandonnée', 'libelle' => 'Abandonnée'];
        $officielle = $this->joursRestants($this->date_limite);
        if ($officielle < 0) return ['niveau' => 'retard', 'court' => 'Dépassée de ' . -$officielle . ' j', 'libelle' => 'Date limite dépassée de ' . -$officielle . ' jour(s)'];
        $j = $this->joursRestants();
        $interne = $this->cible()->ne($this->date_limite) ? ' (échéance interne)' : '';
        if ($j < 0) return ['niveau' => 'proche', 'court' => 'Interne dépassée', 'libelle' => 'Échéance interne dépassée, date limite dans ' . $officielle . ' j'];
        if ($j === 0) return ['niveau' => 'proche', 'court' => "Aujourd'hui", 'libelle' => "À rendre aujourd'hui" . $interne];
        if ($j === 1) return ['niveau' => 'proche', 'court' => 'Demain', 'libelle' => 'À rendre demain' . $interne];
        if ($j <= 7) return ['niveau' => 'semaine', 'court' => 'Dans ' . $j . ' j', 'libelle' => 'À rendre dans ' . $j . ' jours' . $interne];
        return ['niveau' => 'ok', 'court' => 'Dans ' . $j . ' j', 'libelle' => 'À rendre dans ' . $j . ' jours' . $interne];
    }

    /** Groupe d'affichage de la liste. */
    public function groupe(): string
    {
        $j = $this->joursRestants();
        return match (true) {
            $this->joursRestants($this->date_limite) < 0 => 'Dépassées',
            $j <= 0 => "Aujourd'hui",
            $j <= 7 => 'Cette semaine',
            $j <= 31 => 'Ce mois-ci',
            default => 'Plus tard',
        };
    }

    public function dateTexte(): string
    {
        return $this->date_limite->format('d/m/Y') . ($this->heure_limite ? ' à ' . substr($this->heure_limite, 0, 5) : '');
    }

    /** Cloche et, au besoin, e-mail ; chacun une seule fois. */
    public static function notifier($destinataires, string $message, bool $mail = false, ?string $sujet = null, ?string $lien = null): void
    {
        foreach (collect($destinataires)->filter()->unique('id') as $u) {
            if (!$u->actif) continue;
            $lien ??= route('echeances.index');
            NotificationApp::create(['user_id' => $u->id, 'type' => 'echeance', 'contenu' => $message, 'lien' => $lien]);
            if ($mail) MailService::notifier($u, $sujet ?? 'Échéance', $message, $lien);
        }
    }

    public static function pilotes(bool $avecDirection = false)
    {
        return User::where('actif', true)->whereIn('role', $avecDirection ? ['administrateur', 'charge_operations', 'direction'] : ['administrateur', 'charge_operations'])->get();
    }
}
