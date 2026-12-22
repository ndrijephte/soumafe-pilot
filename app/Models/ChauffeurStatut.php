<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Changement de statut d'un chauffeur (entrée, mise en inactivité, retour en activité). */
class ChauffeurStatut extends Model
{
    protected $table = 'chauffeur_statuts';

    protected $fillable = ['chauffeur_id', 'ancien', 'nouveau', 'date_effet', 'motif_type', 'vehicule_id', 'motif', 'affectations', 'par_id'];

    protected $casts = ['date_effet' => 'date'];

    public function chauffeur(): BelongsTo { return $this->belongsTo(Chauffeur::class); }
    public function vehicule(): BelongsTo { return $this->belongsTo(Vehicule::class); }
    public function par(): BelongsTo { return $this->belongsTo(User::class, 'par_id'); }

    public function motifLabel(): ?string
    {
        return $this->motif_type ? (Chauffeur::MOTIFS_FIN[$this->motif_type] ?? $this->motif_type) : null;
    }
}
