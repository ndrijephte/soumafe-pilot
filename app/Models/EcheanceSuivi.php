<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EcheanceSuivi extends Model
{
    public const UPDATED_AT = null;
    public const LIBELLES = [
        'creation' => 'Créée', 'urgence' => 'Urgence signalée', 'modification' => 'Modifiée', 'report' => 'Date limite reportée',
        'commentaire' => 'Commentaire', 'faite' => 'Marquée faite', 'abandonnee' => 'Abandonnée', 'reouverture' => 'Rouverte',
    ];
    protected $fillable = ['echeance_id', 'user_id', 'type', 'texte'];
    protected $casts = ['created_at' => 'datetime'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function libelle(): string { return self::LIBELLES[$this->type] ?? ucfirst($this->type); }
}
