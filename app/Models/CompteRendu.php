<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class CompteRendu extends Model
{
    use HasFactory;

    protected $table = 'comptes_rendus';

    protected $fillable = [
        'type', 'titre', 'sprint_id', 'redacteur_id', 'designe_par', 'president_id',
        'date_reunion', 'heure_debut', 'heure_fin', 'lieu', 'statut',
        'donnees_json', 'fichier_path',
        'format', 'assigne_a', 'fichier_joint', 'modifie_par',
    ];

    protected $casts = [
        'date_reunion' => 'date',
    ];

    /* --- Relations --- */

    public function redacteur(): BelongsTo { return $this->belongsTo(User::class, 'redacteur_id'); }
    public function designePar(): BelongsTo { return $this->belongsTo(User::class, 'designe_par'); }
    public function president(): BelongsTo { return $this->belongsTo(User::class, 'president_id'); }
    public function sprint(): BelongsTo { return $this->belongsTo(Sprint::class); }
    public function assigneA(): BelongsTo { return $this->belongsTo(User::class, 'assigne_a'); }
    public function userStories() { return $this->hasMany(UserStory::class, 'source_cr_id'); }
    public function modifiePar(): BelongsTo { return $this->belongsTo(User::class, 'modifie_par'); }
    /** Co-rédacteurs autorisés par le pilote : ils rédigent comme le rédacteur, sans valider. */
    public function coRedacteurs() { return $this->belongsToMany(User::class, 'compte_rendu_contributeurs')->withPivot('ajoute_par')->withTimestamps(); }

    public function estCoRedacteur(User $u): bool
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('compte_rendu_contributeurs')) return false;
        return $this->relationLoaded('coRedacteurs') ? $this->coRedacteurs->contains('id', $u->id) : $this->coRedacteurs()->where('users.id', $u->id)->exists();
    }

    /** Rédaction ouverte à plusieurs : réunions et rapport de review (les CR Scrum ont leurs propres écrans). */
    public function accepteCoRedaction(): bool { return !$this->estScrum() && !$this->estReviewV1(); }

    /* --- Helpers --- */

    /** CR du module Scrum (Review, Rétrospective saisies dans le sprint) : exclut le CR formel de Review (review_v1). */
    public function scopeDuModuleScrum($q)
    {
        return $q->where(fn ($w) => $w->whereNull('format')->orWhere('format', '!=', 'review_v1'));
    }

    public function estEnRevision(): bool { return $this->statut === 'en_revision'; }
    /** CR Review Sprint au format wizard structuré. */
    public function estReviewV1(): bool { return $this->type === 'review_sprint' && $this->format === 'review_v1'; }

    public function estBrouillon(): bool { return $this->statut === 'brouillon'; }
    public function estConfirme(): bool { return $this->statut === 'confirme'; }
    /** Review / Rétrospective : saisies dans le module Scrum du sprint. */
    public function estScrum(): bool { return in_array($this->type, ['review_sprint', 'retrospective']); }
    public function lienScrum(): ?string
    {
        if (!$this->estScrum() || !$this->sprint_id) return null;
        return route($this->type === 'review_sprint' ? 'scrum.review' : 'scrum.retro', $this->sprint_id);
    }
    public function estReunion(): bool { return in_array($this->type, ['reunion_ordinaire', 'reunion_extraordinaire']); }

    public function typeLibelle(): string
    {
        return match ($this->type) {
            'reunion_ordinaire'      => 'Réunion ordinaire (hebdomadaire)',
            'reunion_extraordinaire' => 'Réunion extraordinaire (stratégique)',
            'demo_sprint'            => 'Rapport de Review Sprint',
            'review_sprint'          => 'Review de sprint',
            'retrospective'          => 'Rétrospective de sprint',
            default                  => ucfirst(str_replace('_', ' ', $this->type)),
        };
    }

    public function typeCourt(): string
    {
        return match ($this->type) {
            'reunion_ordinaire'      => 'Réunion ordinaire',
            'reunion_extraordinaire' => 'Réunion extraordinaire',
            'demo_sprint'            => 'Rapport de review',
            'review_sprint'          => 'Review sprint',
            'retrospective'          => 'Rétrospective',
            default                  => ucfirst(str_replace('_', ' ', $this->type)),
        };
    }

    public function getDonnees(): array
    {
        $d = json_decode($this->donnees_json ?? '{}', true) ?: [];

        // Anciens CR : la fonction n'était pas enregistrée dans la liste de présence
        if (!empty($d['presences']) && collect($d['presences'])->contains(fn($p) => !array_key_exists('fonction', $p))) {
            $fonctions = User::all()->mapWithKeys(fn($u) => [$u->nomComplet() => $u->roleLibelle()]);
            foreach ($d['presences'] as &$p) {
                $p['fonction'] ??= $fonctions[$p['nom'] ?? ''] ?? '';
            }
            unset($p);
        }

        return $d;
    }

    public function setDonnees(array $data): void
    {
        $this->donnees_json = json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
