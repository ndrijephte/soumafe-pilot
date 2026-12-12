<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, BelongsToMany, HasMany};
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'prenom', 'email', 'password', 'pole_id', 'profil_mesure', 'role', 'titre_poste', 'actif', 'date_depart', 'delegation_parc', 'acces_ressources'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['email_verified_at' => 'datetime', 'password' => 'hashed', 'actif' => 'boolean', 'date_depart' => 'date', 'delegation_parc' => 'boolean', 'acces_ressources' => 'boolean'];

    /** Désactiver un compte date le départ du collaborateur ; le réactiver l'efface. */
    protected static function booted(): void
    {
        static::saving(function (User $u) {
            if (!$u->isDirty('actif')) return;
            $u->date_depart = $u->actif ? null : ($u->date_depart ?? today());
        });
    }

    /**
     * Présent dans l'entreprise à cette date : compte actif, ou parti après. Un collaborateur parti reste membre
     * de ses sprints et Daily Scrum passés, sans être proposé pour ceux d'après son départ.
     */
    public function presentLe($date): bool
    {
        if ($this->actif) return true;
        return $this->date_depart !== null && \Carbon\Carbon::parse($date)->startOfDay()->lt($this->date_depart);
    }

    public function pole(): BelongsTo { return $this->belongsTo(Pole::class); }
    public function taches(): HasMany { return $this->hasMany(Tache::class); }
    public function objectifs(): HasMany { return $this->hasMany(Objectif::class); }
    public function joursSaisie(): HasMany { return $this->hasMany(JourSaisie::class); }
    public function projets(): BelongsToMany { return $this->belongsToMany(Projet::class); }

    public function projetsResponsable(): HasMany { return $this->hasMany(Projet::class, 'responsable_projet_id'); }

    public function nomComplet(): string { return trim("{$this->name} {$this->prenom}"); }

    public static function libelleRole(string $code): string
    {
        // libellé paramétré (Administration > Rôles et profils), sinon libellé par défaut
        static $parametres = null;
        $parametres ??= \Illuminate\Support\Facades\Schema::hasTable('roles') ? \App\Models\Role::pluck('libelle', 'code')->all() : [];
        if (!empty($parametres[$code])) return $parametres[$code];
        return match ($code) {
            'administrateur'     => 'Administrateur',
            'direction'          => 'Direction Générale',
            'charge_operations'  => 'Chargé des Opérations et Projets',
            'collaborateur'      => 'Collaborateur',
            'invite'             => 'Invité',
            default              => ucfirst(str_replace('_', ' ', $code)),
        };
    }

    public function roleLibelle(): string { return $this->titre_poste ?: self::libelleRole($this->role); }
    public function estAdmin(): bool { return in_array($this->role, ['administrateur', 'charge_operations'], true); }
    public function aRole(string ...$roles): bool { return in_array($this->role, $roles, true); }
    public function estPilote(): bool { return $this->aRole('administrateur', 'direction', 'charge_operations'); }

    /**
     * Accès au centre de ressources, réglé par le pilote : exception de la personne, sinon droit de son rôle.
     * Les pilotes y ont toujours accès (ils en gèrent les droits).
     */
    public function accesRessources(): bool
    {
        if ($this->estPilote()) return true;
        if ($this->acces_ressources !== null) return (bool) $this->acces_ressources;
        return Role::accesRessources($this->role);
    }

    /** Vérifie si l'utilisateur est responsable d'un projet donné. */
    public function estResponsableProjet(?int $projetId = null): bool
    {
        if ($projetId === null) return $this->projetsResponsable()->exists();
        return Projet::where('id', $projetId)->where('responsable_projet_id', $this->id)->exists();
    }

    /** Peut gérer les sprints/tâches d'un projet (pilote toujours, responsable si délégation active). */
    public function peutGererProjet(?int $projetId = null): bool
    {
        if ($this->estPilote()) return true;
        if ($projetId === null) {
            // Sans argument : vérifie si responsable d'au moins un projet avec délégation
            return Projet::where('responsable_projet_id', $this->id)
                ->where('delegation_sprint', true)->exists();
        }
        $projet = Projet::find($projetId);
        if (!$projet) return false;
        return $projet->delegation_sprint && $projet->responsable_projet_id === $this->id;
    }

    /**
     * Actions rétrospectives sur un projet (rouvrir un sprint clôturé pour en rectifier l'historique) :
     * pilote (administrateur, chargé des opérations) ; responsable du projet si le pilote lui a délégué la gestion
     * des sprints et les actions rétrospectives.
     */
    public function peutRectifier(Projet $projet): bool
    {
        if ($this->estAdmin()) return true;
        return $projet->delegation_sprint && ($projet->delegation_historique ?? false) && (int) $projet->responsable_projet_id === (int) $this->id;
    }

    /** Peut accéder au module parc automobile (pilote ou collaborateur délégué). */
    public function peutGererParc(): bool
    {
        return $this->estPilote() || ($this->delegation_parc ?? false);
    }

    /** Retourne les projets que l'utilisateur peut gérer (pour filtrer les selects). */
    public function projetsGerables()
    {
        if ($this->estPilote()) return Projet::orderBy('libelle')->get();
        return Projet::where('responsable_projet_id', $this->id)
            ->where('delegation_sprint', true)
            ->orderBy('libelle')->get();
    }
}
