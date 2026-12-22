<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsToMany, HasMany};

class Vehicule extends Model
{
    protected $fillable = [
        'immatriculation', 'categorie', 'marque', 'modele', 'numero_chassis',
        'nombre_places', 'proprietaire', 'photo', 'date_mise_en_service',
        'chauffeur_affecte', 'kilometrage', 'statut', 'observations', 'objectif_recette',
    ];

    protected $casts = ['date_mise_en_service' => 'date'];

    public function pannes(): HasMany { return $this->hasMany(Panne::class); }
    public function recettes(): HasMany { return $this->hasMany(RecetteVehicule::class); }
    public function maintenances(): HasMany { return $this->hasMany(MaintenancePreventive::class); }
    public function penalites(): HasMany { return $this->hasMany(Penalite::class); }
    public function planning(): HasMany { return $this->hasMany(PlanningJournalier::class); }
    public function chauffeurs(): BelongsToMany
    {
        return $this->belongsToMany(Chauffeur::class, 'chauffeur_vehicule')
            ->withPivot('role', 'actif')
            ->withTimestamps();
    }

    public function categorieLabel(): string
    {
        return match ($this->categorie) {
            'vtc'  => 'VTC',
            'taxi' => 'Taxi',
            default => ucfirst($this->categorie),
        };
    }

    /** Statuts : code => [libellé court (pastilles, listes), libellé complet (choix), explication]. */
    public const STATUTS = [
        'en_service' => ['En service', 'En service', 'Le véhicule roule : objectifs de recette et affectations en vigueur.'],
        'immobilise' => ['Immobilisé', 'Immobilisé / hors service temporaire', 'Arrêt provisoire (panne, accident, saisie, papiers…) : le véhicule reprendra du service.'],
        'reforme'    => ['Hors service définitif', 'Hors service définitif', 'Sortie définitive du parc (épave, vente, restitution…) : les chauffeurs affectés sont libérés.'],
    ];

    public function statutLabel(): string
    {
        return self::STATUTS[$this->statut][0] ?? ucfirst(str_replace('_', ' ', (string) $this->statut));
    }

    /** Classe de pastille du statut. */
    public function statutClasse(): string
    {
        return ['en_service' => 'p-ok', 'immobilise' => 'p-warn'][$this->statut] ?? 'p-ko';
    }

    public function historiqueStatuts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(VehiculeStatut::class)->orderByDesc('date_effet')->orderByDesc('id');
    }
}
