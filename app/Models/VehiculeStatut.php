<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Changement de statut d'un véhicule (date d'effet, motif, retour prévu pour un arrêt temporaire). */
class VehiculeStatut extends Model
{
    protected $table = 'vehicule_statuts';
    protected $fillable = ['vehicule_id', 'ancien', 'nouveau', 'date_effet', 'retour_prevu', 'motif', 'par_id'];
    protected $casts = ['date_effet' => 'date', 'retour_prevu' => 'date'];

    public function vehicule(): BelongsTo { return $this->belongsTo(Vehicule::class); }
    public function par(): BelongsTo { return $this->belongsTo(User::class, 'par_id'); }
}
