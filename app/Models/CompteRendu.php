<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class CompteRendu extends Model
{
    use HasFactory, Concerns\VerrouRessource;

    protected $table = 'comptes_rendus';

    protected $fillable = [
        'type', 'titre', 'sprint_id', 'redacteur_id', 'designe_par', 'president_id',
        'date_reunion', 'heure_debut', 'heure_fin', 'lieu', 'statut',
        'donnees_json', 'fichier_path',
        'format', 'assigne_a', 'fichier_joint', 'modifie_par',
        'acces', 'acces_roles', 'acces_users',
    ];

    protected $casts = [
        'date_reunion' => 'date',
        'acces_roles' => 'array',
        'acces_users' => 'array',
    ];

    /* --- Visibilité (production interne présentée dans les ressources, verrou fixé par le pilote) --- */

    public function categorieRessource(): ?string
    {
        foreach (CategorieProduction::TYPES as $libelle => $types) if (in_array($this->type, $types, true)) return $libelle;
        return null;
    }

    public function auteurRessource(): ?int { return $this->redacteur_id; }

    /**
     * Le verrou ne vaut qu'une fois le compte rendu validé : avant, sa rédaction suit ses propres règles.
     * Rapport de review : tant que le pilote ne l'a pas publié, seuls les pilotes et ses rédacteurs le voient.
     */
    public function lisiblePar(User $u): bool
    {
        if ($this->type === 'demo_sprint' && !$this->estConfirme()) {
            return $u->estPilote() || (int) $this->redacteur_id === (int) $u->id || $this->estCoRedacteur($u);
        }
        return !$this->estConfirme() || !\Illuminate\Support\Facades\Schema::hasColumn('comptes_rendus', 'acces') || $this->verrouPermet($u) || $this->estCoRedacteur($u);
    }

    /** Requête : écarte les comptes rendus validés que le verrou cache à cet utilisateur. */
    public function scopeLisiblesPar($q, User $u)
    {
        if ($u->estPilote() || !\Illuminate\Support\Facades\Schema::hasColumn('comptes_rendus', 'acces')) return $q;
        $typesOuverts = collect(CategorieProduction::TYPES)->filter(function ($types, $libelle) use ($u) {
            $rg = CategorieDocumentaire::regle($libelle);
            return $rg === null || in_array($u->role, $rg['roles'], true) || in_array((int) $u->id, $rg['users'], true);
        })->flatten()->all();
        $typesRegles = collect(CategorieProduction::TYPES)->flatten()->all();
        return $q->where(fn($w) => $w->where(fn($b) => $b->where('type', '!=', 'demo_sprint')->where(fn($s) => $s->where('statut', '!=', 'confirme')->orWhereNull('statut')))
            ->orWhere('redacteur_id', $u->id)
            ->orWhere(fn($x) => $x->where('statut', 'confirme')->where('acces', 'tous'))
            ->orWhere(fn($x) => $x->where('statut', 'confirme')->where('acces', 'restreint')->where(fn($y) => $y->whereJsonContains('acces_roles', $u->role)->orWhereJsonContains('acces_users', (int) $u->id)))
            ->orWhere(fn($x) => $x->where('statut', 'confirme')->where(fn($m) => $m->where('acces', 'herite')->orWhereNull('acces'))->where(fn($t) => $t->whereNotIn('type', $typesRegles)->orWhereIn('type', $typesOuverts ?: ['-'])))
            ->when(\Illuminate\Support\Facades\Schema::hasTable('compte_rendu_contributeurs'), fn($w) => $w->orWhereHas('coRedacteurs', fn($c) => $c->where('users.id', $u->id))));
    }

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
